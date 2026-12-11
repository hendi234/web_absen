<?php

namespace App\Services;

use App\Models\Employe;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OvertimeService
{
    /**
     * Hitung durasi lembur (raw & calculated) sesuai aturan perusahaan:
     * - Minimal lembur mulai dari 30 menit (>= 30 menit). Jika < 30 menit -> 0 jam.
     * - Pembulatan ke bawah per 0.5 jam (kelipatan 30 menit).
     */
    public function calculateOvertimeDuration(array $data): array
    {
        $shiftType = $data['shift_type'] ?? 'workday';
        $totalNetMinutes = 0;

        if ($shiftType === 'dayoff') {
            // Lembur Hari Libur: berdasarkan Schedule In dan Schedule Out dikurangi istirahat
            $timeStart = trim((string) ($data['time_start'] ?? ''));
            $timeEnd = trim((string) ($data['time_end'] ?? ''));
            $breakMinutes = max(0, (int) ($data['break_duration_minutes'] ?? 0));

            if ($timeStart !== '' && $timeEnd !== '') {
                $start = Carbon::createFromFormat('H:i', substr($timeStart, 0, 5));
                $end = Carbon::createFromFormat('H:i', substr($timeEnd, 0, 5));

                $startMin = ($start->hour * 60) + $start->minute;
                $endMin = ($end->hour * 60) + $end->minute;

                if ($endMin < $startMin) {
                    $endMin += 24 * 60; // Lintas hari
                }

                $grossMinutes = max(0, $endMin - $startMin);
                $totalNetMinutes = max(0, $grossMinutes - $breakMinutes);
            }
        } else {
            // Lembur Hari Kerja: Before shift + After shift + Break hours
            $before = max(0, (int) ($data['overtime_before_minutes'] ?? 0));
            $beforeBreak = max(0, (int) ($data['overtime_before_break_minutes'] ?? 0));
            $beforeNet = max(0, $before - $beforeBreak);

            $after = max(0, (int) ($data['overtime_after_minutes'] ?? 0));
            $afterBreak = max(0, (int) ($data['overtime_after_break_minutes'] ?? 0));
            $afterNet = max(0, $after - $afterBreak);

            $breakHours = max(0, (int) ($data['overtime_break_minutes'] ?? 0));

            $totalNetMinutes = $beforeNet + $afterNet + $breakHours;
        }

        $rawHours = round($totalNetMinutes / 60, 2);

        // Mulai dari 30 menit (>= 30) dan pembulatan ke bawah per 30 menit (0.5 jam)
        if ($totalNetMinutes < 30) {
            $calculatedHours = 0.0;
        } else {
            $halfHours = intdiv($totalNetMinutes, 30);
            $calculatedHours = round($halfHours * 0.5, 1);
        }

        return [
            'total_net_minutes' => $totalNetMinutes,
            'raw_duration_hours' => $rawHours,
            'calculated_hours' => $calculatedHours,
            'formatted_text' => $this->formatDurationText($calculatedHours),
        ];
    }

    /**
     * Hitung durasi jam desimal (helper kompatibilitas lama).
     */
    public function calculateDurationHours(string $timeStart, string $timeEnd): float
    {
        $start = Carbon::createFromFormat('H:i', substr(trim($timeStart), 0, 5));
        $end = Carbon::createFromFormat('H:i', substr(trim($timeEnd), 0, 5));

        $startMinutes = ($start->hour * 60) + $start->minute;
        $endMinutes = ($end->hour * 60) + $end->minute;

        if ($endMinutes < $startMinutes) {
            $endMinutes += 24 * 60;
        }

        $diffMinutes = $endMinutes - $startMinutes;

        return round($diffMinutes / 60, 2);
    }

    /**
     * Format durasi jam desimal menjadi teks yang mudah dibaca.
     */
    public function formatDurationText(float $durationHours): string
    {
        if ($durationHours <= 0) {
            return '0 jam';
        }

        $totalMinutes = (int) round($durationHours * 60);
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} jam {$minutes} menit";
        }
        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$minutes} menit";
    }

    /**
     * Proses efek persetujuan lembur (Approved Final):
     * - Jika compensation_type === 'leave' (3.5.7):
     *   Konversi: setiap 6 jam lembur = 1 day off cuti pengganti (GH), berlaku 3 bulan.
     */
    public function applyApprovedOvertime(OvertimeRequest $overtimeRequest): void
    {
        if ($overtimeRequest->compensation_type !== 'leave') {
            return;
        }

        $hours = (float) ($overtimeRequest->calculated_hours ?? $overtimeRequest->overtime_duration ?? 0);
        if ($hours < 6.0) {
            return;
        }

        // 6 Jam = 1 Day Off
        $daysEarned = (float) floor($hours / 6.0);
        if ($daysEarned <= 0) {
            return;
        }

        $ghType = LeaveType::where('code', 'GH')->first();
        if (!$ghType) {
            return;
        }

        DB::transaction(function () use ($overtimeRequest, $hours, $daysEarned, $ghType) {
            /** @var OvertimeRequest|null $freshRequest */
            $freshRequest = OvertimeRequest::lockForUpdate()->find($overtimeRequest->id);
            if (!$freshRequest || $freshRequest->compensation_type !== 'leave') {
                return;
            }

            if ($freshRequest->leave_balance_id) {
                return;
            }

            $overtimeDate = $freshRequest->overtime_date
                ? Carbon::parse($freshRequest->overtime_date)
                : now();
            $expiredDate = $overtimeDate->copy()->addMonths(3)->toDateString();

            $balance = LeaveBalance::create([
                'employes_id' => $freshRequest->employes_id,
                'leave_type_id' => $ghType->id,
                'period_year' => (int) $overtimeDate->format('Y'),
                'initial_quota' => $daysEarned,
                'used_days' => 0,
                'remaining_days' => $daysEarned,
                'emerge_date' => $overtimeDate->toDateString(),
                'expired_date' => $expiredDate,
                'extended_expired_date' => null,
                'is_manual_first_year' => false,
                'notes' => "Kompensasi Lembur {$overtimeDate->format('d/m/Y')} ({$hours} jam konversi {$daysEarned} hari)",
            ]);

            $freshRequest->update(['leave_balance_id' => $balance->id]);
            $overtimeRequest->leave_balance_id = $balance->id;
        });
    }

    /**
     * Batalkan atau tarik kembali saldo cuti pengganti (GH) jika lembur ditolak atau di-reset.
     */
    public function restoreOvertime(OvertimeRequest $overtimeRequest): void
    {
        DB::transaction(function () use ($overtimeRequest) {
            /** @var OvertimeRequest|null $freshRequest */
            $freshRequest = OvertimeRequest::lockForUpdate()->find($overtimeRequest->id);
            $balanceId = $freshRequest?->leave_balance_id ?? $overtimeRequest->leave_balance_id;

            if (!$balanceId) {
                return;
            }

            $balance = LeaveBalance::lockForUpdate()->find($balanceId);
            if ($balance) {
                $usedDays = max(0.0, (float) $balance->used_days);
                if ($usedDays <= 0.0) {
                    $balance->delete();
                } else {
                    // Jika sebagian hari GH sudah terpakai, tahan record saldo agar riwayat pemakaian aman
                    $newInitial = $usedDays;
                    $balance->initial_quota = $newInitial;
                    $balance->remaining_days = 0.0;
                    $balance->notes = trim(
                        ($balance->notes ? $balance->notes . ' | ' : '') .
                            'Disesuaikan otomatis saat reset lembur (sisa ' . $usedDays . ' hari terpakai)'
                    );
                    $balance->save();
                }
            }

            if ($freshRequest) {
                $freshRequest->update(['leave_balance_id' => null]);
            }
            $overtimeRequest->leave_balance_id = null;
        });
    }

    /**
     * Hitung nilai rupiah lembur sesuai rumus 3.5.1:
     * ((Basic Salary + Tunjangan Makan + Tunjangan Transport) / hari kerja / 8) x total jam lembur
     * Multiplier: 1x flat rate (3.5.2)
     */
    public function calculateOvertimePay(
        float $basicSalary,
        float $mealAllowance,
        float $transportAllowance,
        float $totalOvertimeHours,
        int $workDays = 21
    ): float {
        if ($totalOvertimeHours <= 0 || $workDays <= 0) {
            return 0.0;
        }

        $totalBase = $basicSalary + $mealAllowance + $transportAllowance;
        $ratePerHour = ($totalBase / $workDays) / 8;
        $multiplier = 1.0; // 3.5.2 Multiplier 1 - 99 = 1

        return round($ratePerHour * $multiplier * $totalOvertimeHours, 2);
    }

    /**
     * Rekap daftar & total durasi lembur yang disetujui untuk karyawan dalam rentang tanggal.
     */
    public function summarizeApprovedOvertime(
        Employe $employe,
        string|Carbon $startDate,
        string|Carbon $endDate
    ): array {
        $start = Carbon::parse($startDate)->startOfDay()->toDateString();
        $end = Carbon::parse($endDate)->endOfDay()->toDateString();

        /** @var Collection<int, OvertimeRequest> $items */
        $items = OvertimeRequest::where('employes_id', $employe->id)
            ->where('status', 'approved')
            ->whereBetween('overtime_date', [$start, $end])
            ->orderBy('overtime_date')
            ->get();

        $totalHours = round((float) $items->sum(function ($req) {
            return (float) ($req->calculated_hours > 0 ? $req->calculated_hours : $req->overtime_duration);
        }), 2);

        return [
            'items' => $items,
            'count' => $items->count(),
            'total_hours' => $totalHours,
            'total_text' => $this->formatDurationText($totalHours),
        ];
    }
}

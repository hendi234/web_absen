<?php

namespace App\Services;

use App\Models\AbsenKeluar;
use App\Models\AbsenMasuk;
use App\Models\AbsensiHarian;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AttendanceService
{
    public const OVERNIGHT_RESET_SHIFT_HOURS = 11;
    public const OVERNIGHT_RESET_LAPANGAN_HOURS = 18;

    public const SOURCE_WEB_GPS = 'web_gps';
    public const SOURCE_FINGERSPOT = 'fingerspot';

    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_REJECTED = 'rejected';

    public function isFieldEmployee(User $user): bool
    {
        return (bool) ($user->employe?->division?->is_lapangan ?? false);
    }

    /**
     * Hitung rentang shift (jam mulai & jam pulang) mengacu pada tanggal mulai Check-In.
     * Jika jam_pulang < jam_masuk (shift malam lintas tengah malam), shift_end maju ke hari berikutnya.
     *
     * @return array{shift_start: Carbon, shift_end: Carbon}
     */
    public function calculateShiftBounds(Carbon $checkInTime, Shift $shift, string $timezone): array
    {
        $checkInLocal = $checkInTime->copy()->timezone($timezone);
        $shiftDate = $checkInLocal->format('Y-m-d');

        $shiftStart = Carbon::parse($shiftDate . ' ' . $shift->jam_masuk, $timezone);
        $shiftEnd = Carbon::parse($shiftDate . ' ' . $shift->jam_pulang, $timezone);

        if ($shiftEnd->lessThan($shiftStart)) {
            $shiftEnd->addDay();
        }

        return [
            'shift_start' => $shiftStart,
            'shift_end'   => $shiftEnd,
        ];
    }

    /**
     * Hitung batas waktu Overnight Reset untuk sesi aktif:
     * - Non-Lapangan (punya shift): 11 jam setelah jadwal jam pulang shift.
     * - Karyawan Lapangan (atau tanpa shift): 18 jam sejak waktu Check-In.
     */
    public function calculateOvernightDeadline(Carbon $checkInTime, ?Shift $shift, bool $isLapangan, string $timezone): Carbon
    {
        $checkInLocal = $checkInTime->copy()->timezone($timezone);

        if ($isLapangan || !$shift || !$shift->jam_masuk || !$shift->jam_pulang) {
            return $checkInLocal->copy()->addHours(self::OVERNIGHT_RESET_LAPANGAN_HOURS);
        }

        $bounds = $this->calculateShiftBounds($checkInLocal, $shift, $timezone);

        return $bounds['shift_end']->copy()->addHours(self::OVERNIGHT_RESET_SHIFT_HOURS);
    }

    public function isSessionExpired(Carbon $checkInTime, Carbon $now, ?Shift $shift, bool $isLapangan, string $timezone): bool
    {
        $deadline = $this->calculateOvernightDeadline($checkInTime, $shift, $isLapangan, $timezone);

        return $now->copy()->timezone($timezone)->greaterThan($deadline);
    }

    /**
     * Hitung status & menit keterlambatan saat Check-In.
     *
     * @return array{is_terlambat: bool, menit_terlambat: int}
     */
    public function calculateLateness(Carbon $checkInTime, ?Shift $shift, bool $isLapangan, string $timezone): array
    {
        if ($isLapangan || !$shift || !$shift->jam_masuk) {
            return ['is_terlambat' => false, 'menit_terlambat' => 0];
        }

        $checkInLocal = $checkInTime->copy()->timezone($timezone);
        $shiftStart = Carbon::parse($checkInLocal->format('Y-m-d') . ' ' . $shift->jam_masuk, $timezone);
        $batasMasuk = $shiftStart->copy()->addMinutes((int) ($shift->toleransi_menit ?? 0));

        if ($checkInLocal->greaterThan($batasMasuk)) {
            return [
                'is_terlambat'    => true,
                'menit_terlambat' => (int) abs($checkInLocal->diffInMinutes($shiftStart)),
            ];
        }

        return ['is_terlambat' => false, 'menit_terlambat' => 0];
    }

    /**
     * Hitung status & menit pulang cepat saat Check-Out (mendukung shift malam lintas tanggal).
     *
     * @return array{is_pulang_cepat: bool, menit_pulang_cepat: int}
     */
    public function calculateEarlyReturn(Carbon $checkInTime, Carbon $checkOutTime, ?Shift $shift, bool $isLapangan, string $timezone): array
    {
        if ($isLapangan || !$shift || !$shift->jam_masuk || !$shift->jam_pulang) {
            return ['is_pulang_cepat' => false, 'menit_pulang_cepat' => 0];
        }

        $bounds = $this->calculateShiftBounds($checkInTime, $shift, $timezone);
        $checkOutLocal = $checkOutTime->copy()->timezone($timezone);

        if ($checkOutLocal->lessThan($bounds['shift_end'])) {
            return [
                'is_pulang_cepat'    => true,
                'menit_pulang_cepat' => (int) abs($checkOutLocal->diffInMinutes($bounds['shift_end'])),
            ];
        }

        return ['is_pulang_cepat' => false, 'menit_pulang_cepat' => 0];
    }

    /**
     * Hitung durasi kerja bersih (dalam detik) untuk satu sesi Check-In -> Check-Out,
     * dikurangi irisan jam istirahat shift (jika ada).
     */
    public function calculateSessionNetSeconds(Carbon $checkInTime, Carbon $checkOutTime, ?Shift $shift, string $timezone): int
    {
        $inLocal = $checkInTime->copy()->timezone($timezone);
        $outLocal = $checkOutTime->copy()->timezone($timezone);

        $totalSeconds = (int) $inLocal->diffInSeconds($outLocal, false);
        if ($totalSeconds <= 0) {
            return 0;
        }

        if ($shift && $shift->jam_istirahat_mulai && $shift->jam_istirahat_selesai && $shift->jam_masuk) {
            $shiftDate = $inLocal->format('Y-m-d');
            $shiftStart = Carbon::parse($shiftDate . ' ' . $shift->jam_masuk, $timezone);
            $breakStart = Carbon::parse($shiftDate . ' ' . $shift->jam_istirahat_mulai, $timezone);
            $breakEnd = Carbon::parse($shiftDate . ' ' . $shift->jam_istirahat_selesai, $timezone);

            if ($breakEnd->lessThan($breakStart)) {
                $breakEnd->addDay();
            }
            if ($breakStart->lessThan($shiftStart)) {
                $breakStart->addDay();
                $breakEnd->addDay();
            }

            $overlapStart = $inLocal->greaterThan($breakStart) ? $inLocal : $breakStart;
            $overlapEnd = $outLocal->lessThan($breakEnd) ? $outLocal : $breakEnd;

            if ($overlapEnd->greaterThan($overlapStart)) {
                $totalSeconds -= (int) $overlapStart->diffInSeconds($overlapEnd);
            }
        }

        return max(0, $totalSeconds);
    }

    public function parseTimeToSeconds(?string $timeStr): int
    {
        if (!$timeStr || !str_contains($timeStr, ':')) {
            return 0;
        }

        $parts = explode(':', trim($timeStr));
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $s = (int) ($parts[2] ?? 0);

        return max(0, ($h * 3600) + ($m * 60) + $s);
    }

    public function formatSecondsToTime(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }

    public function accumulateWorkTime(?string $existingWorkTime, int $addedSeconds): string
    {
        $baseSeconds = $this->parseTimeToSeconds($existingWorkTime);

        return $this->formatSecondsToTime($baseSeconds + max(0, $addedSeconds));
    }

    /**
     * Cari sesi aktif milik user; jika sesi terbuka sudah melewati batas Overnight Reset,
     * tutup otomatis (auto-close) di dalam transaksi database.
     *
     * @return array{
     *     active_in: ?AbsenMasuk,
     *     daily: ?AbsensiHarian,
     *     auto_closed: bool,
     *     auto_closed_date: ?string
     * }
     */
    public function resolveActiveSession(User $user, Carbon $now, string $timezone): array
    {
        $lastMasuk = AbsenMasuk::where('user_id', $user->id)
            ->latest('time_attendance')
            ->latest('id')
            ->first();

        if (!$lastMasuk || !$lastMasuk->time_attendance) {
            return [
                'active_in'        => null,
                'daily'            => null,
                'auto_closed'      => false,
                'auto_closed_date' => null,
            ];
        }

        $lastKeluar = AbsenKeluar::where('user_id', $user->id)
            ->latest('time_attendance')
            ->latest('id')
            ->first();

        $checkInTime = Carbon::parse($lastMasuk->time_attendance)->timezone($timezone);

        if ($lastKeluar && $lastKeluar->time_attendance) {
            $checkOutTime = Carbon::parse($lastKeluar->time_attendance)->timezone($timezone);
            if ($checkOutTime->greaterThanOrEqualTo($checkInTime)) {
                return [
                    'active_in'        => null,
                    'daily'            => null,
                    'auto_closed'      => false,
                    'auto_closed_date' => null,
                ];
            }
        }

        $shiftDate = $checkInTime->format('Y-m-d');
        $daily = AbsensiHarian::where('user_id', $user->id)
            ->whereDate('tanggal', $shiftDate)
            ->first()
            ?? AbsensiHarian::where('id_attendance_in', $lastMasuk->id)->first();

        // Jika daily_attendance sudah pernah ditutup (status = false), sesi tidak lagi aktif
        if ($daily && !$daily->status) {
            return [
                'active_in'        => null,
                'daily'            => $daily,
                'auto_closed'      => false,
                'auto_closed_date' => null,
            ];
        }

        $isLapangan = $this->isFieldEmployee($user);
        $shift = $user->employe?->shift;

        if ($this->isSessionExpired($checkInTime, $now, $shift, $isLapangan, $timezone)) {
            $this->autoCloseSession($lastMasuk, $daily);

            return [
                'active_in'        => null,
                'daily'            => $daily?->fresh(),
                'auto_closed'      => true,
                'auto_closed_date' => $shiftDate,
            ];
        }

        return [
            'active_in'        => $lastMasuk,
            'daily'            => $daily,
            'auto_closed'      => false,
            'auto_closed_date' => null,
        ];
    }

    /**
     * Tutup otomatis sesi terbuka yang sudah melewati batas Overnight Reset.
     */
    public function autoCloseSession(AbsenMasuk $absenMasuk, ?AbsensiHarian $absensiHarian = null): void
    {
        DB::transaction(function () use ($absenMasuk, $absensiHarian) {
            $daily = $absensiHarian ?? AbsensiHarian::where('id_attendance_in', $absenMasuk->id)->first();

            if (!$daily) {
                return;
            }

            $updateData = ['status' => false];

            // Jika belum pernah ada absen keluar di hari tersebut, tandai tidak absen pulang
            if (is_null($daily->id_attendance_out)) {
                $updateData['work_time'] = null;
                $updateData['desc'] = 'Belum absen pulang - Dicatat otomatis oleh sistem';
            }

            $daily->update($updateData);
            Log::info("Auto close (overnight reset) untuk user ID: {$absenMasuk->user_id} pada tanggal {$daily->tanggal}");
        });
    }

    /**
     * Catat Check-In + sinkronisasi 1 baris per (user_id, tanggal_shift) di daily_attendance
     * dalam satu DB::transaction().
     *
     * @param  array{
     *     latitude?: float|string|null,
     *     longitude?: float|string|null,
     *     location_name?: ?string,
     *     foto?: ?string,
     *     desc?: ?string,
     *     source?: string,
     *     is_out_of_radius?: bool,
     *     approval_status?: string
     * } $payload
     * @return array{absen_masuk: AbsenMasuk, absensi_harian: AbsensiHarian}
     */
    public function recordCheckIn(User $user, array $payload, Carbon $now, string $timezone): array
    {
        return DB::transaction(function () use ($user, $payload, $now, $timezone) {
            $session = $this->resolveActiveSession($user, $now, $timezone);
            if ($session['active_in'] !== null) {
                throw new \DomainException('Anda masih memiliki sesi absen masuk yang aktif. Silakan absen keluar terlebih dahulu.');
            }

            $isLapangan = $this->isFieldEmployee($user);
            $shift = $user->employe?->shift;
            $cabangId = $this->resolveValidBranchId($user);

            $checkInLocal = $now->copy()->timezone($timezone);
            $shiftDate = $checkInLocal->format('Y-m-d');

            $lateness = $this->calculateLateness($checkInLocal, $shift, $isLapangan, $timezone);
            $isOutOfRadius = (bool) ($payload['is_out_of_radius'] ?? false);
            $approvalStatus = $payload['approval_status'] ?? self::APPROVAL_APPROVED;

            $absenMasuk = AbsenMasuk::create([
                'user_id'          => $user->id,
                'branch_id'        => $cabangId,
                'latitude'         => $payload['latitude'] ?? null,
                'longitude'        => $payload['longitude'] ?? null,
                'location_name'    => $payload['location_name'] ?? null,
                'foto'             => $payload['foto'] ?? null,
                'desc'             => $payload['desc'] ?? null,
                'time_attendance'  => $checkInLocal,
                'source'           => $payload['source'] ?? self::SOURCE_WEB_GPS,
                'is_out_of_radius' => $isOutOfRadius,
                'approval_status'  => $approvalStatus,
            ]);

            $daily = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $shiftDate)
                ->lockForUpdate()
                ->first();

            if (!$daily) {
                $daily = AbsensiHarian::create([
                    'user_id'          => $user->id,
                    'tanggal'          => $shiftDate,
                    'id_attendance_in' => $absenMasuk->id,
                    'branch_id'        => $cabangId,
                    'status'           => true,
                    'desc'             => $payload['desc'] ?? null,
                    'is_terlambat'     => $lateness['is_terlambat'],
                    'menit_terlambat'  => $lateness['menit_terlambat'],
                    'is_out_of_radius' => $isOutOfRadius,
                    'approval_status'  => $approvalStatus,
                ]);
            } else {
                // Multi-sesi pada tanggal yang sama: pertahankan id_attendance_in pertama & work_time sebelumnya
                $updateDaily = [
                    'status' => true,
                ];

                if (is_null($daily->id_attendance_in)) {
                    $updateDaily['id_attendance_in'] = $absenMasuk->id;
                }
                if (!empty($payload['desc'])) {
                    $updateDaily['desc'] = $payload['desc'];
                }
                if ($isOutOfRadius) {
                    $updateDaily['is_out_of_radius'] = true;
                }
                if ($approvalStatus === self::APPROVAL_PENDING) {
                    $updateDaily['approval_status'] = self::APPROVAL_PENDING;
                }

                $daily->update($updateDaily);
            }

            return [
                'absen_masuk'    => $absenMasuk,
                'absensi_harian' => $daily->fresh(),
            ];
        });
    }

    /**
     * Catat Check-Out untuk sesi aktif (mendukung shift malam lintas tanggal & akumulasi durasi multi-sesi)
     * dalam satu DB::transaction().
     *
     * @param  array{
     *     latitude?: float|string|null,
     *     longitude?: float|string|null,
     *     location_name?: ?string,
     *     foto?: ?string,
     *     desc?: ?string,
     *     source?: string,
     *     is_out_of_radius?: bool,
     *     approval_status?: string
     * } $payload
     * @return array{absen_keluar: AbsenKeluar, absensi_harian: ?AbsensiHarian, durasi_kerja: string}
     */
    public function recordCheckOut(User $user, array $payload, Carbon $now, string $timezone): array
    {
        return DB::transaction(function () use ($user, $payload, $now, $timezone) {
            $session = $this->resolveActiveSession($user, $now, $timezone);

            if ($session['auto_closed']) {
                throw new \DomainException('Sesi absen masuk sebelumnya telah melewati batas waktu dan ditutup otomatis oleh sistem.');
            }

            /** @var AbsenMasuk|null $activeIn */
            $activeIn = $session['active_in'];
            if (!$activeIn) {
                throw new \DomainException('Anda belum memiliki sesi absen masuk yang aktif.');
            }

            $isLapangan = $this->isFieldEmployee($user);
            $shift = $user->employe?->shift;
            $cabangId = $this->resolveValidBranchId($user);

            $checkInLocal = Carbon::parse($activeIn->time_attendance)->timezone($timezone);
            $checkOutLocal = $now->copy()->timezone($timezone);
            $shiftDate = $checkInLocal->format('Y-m-d');

            $earlyReturn = $this->calculateEarlyReturn($checkInLocal, $checkOutLocal, $shift, $isLapangan, $timezone);
            $isOutOfRadius = (bool) ($payload['is_out_of_radius'] ?? false);
            $approvalStatus = $payload['approval_status'] ?? self::APPROVAL_APPROVED;

            $absenKeluar = AbsenKeluar::create([
                'user_id'          => $user->id,
                'branch_id'        => $cabangId,
                'latitude'         => $payload['latitude'] ?? null,
                'longitude'        => $payload['longitude'] ?? null,
                'location_name'    => $payload['location_name'] ?? null,
                'foto'             => $payload['foto'] ?? null,
                'desc'             => $payload['desc'] ?? null,
                'time_attendance'  => $checkOutLocal,
                'source'           => $payload['source'] ?? self::SOURCE_WEB_GPS,
                'is_out_of_radius' => $isOutOfRadius,
                'approval_status'  => $approvalStatus,
            ]);

            $daily = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $shiftDate)
                ->lockForUpdate()
                ->first()
                ?? AbsensiHarian::where('id_attendance_in', $activeIn->id)->lockForUpdate()->first();

            $sessionSeconds = $this->calculateSessionNetSeconds($checkInLocal, $checkOutLocal, $shift, $timezone);
            $durasiFormat = $this->formatSecondsToTime($sessionSeconds);

            if ($daily) {
                $durasiFormat = $this->accumulateWorkTime($daily->work_time, $sessionSeconds);

                $daily->id_attendance_out = $absenKeluar->id;
                $daily->desc = $payload['desc'] ?? $daily->desc;
                $daily->status = false;
                $daily->is_pulang_cepat = $earlyReturn['is_pulang_cepat'];
                $daily->menit_pulang_cepat = $earlyReturn['menit_pulang_cepat'];
                $daily->work_time = $durasiFormat;

                if ($isOutOfRadius) {
                    $daily->is_out_of_radius = true;
                }
                if ($approvalStatus === self::APPROVAL_PENDING) {
                    $daily->approval_status = self::APPROVAL_PENDING;
                }

                $daily->save();
            }

            return [
                'absen_keluar'   => $absenKeluar,
                'absensi_harian' => $daily?->fresh(),
                'durasi_kerja'   => $durasiFormat,
            ];
        });
    }

    /**
     * Setujui pengajuan absensi di luar radius GPS (sinkron ke daily_attendance, attendance_in, attendance_out).
     */
    public function approveOutOfRadius(AbsensiHarian $daily, User $approver): AbsensiHarian
    {
        return DB::transaction(function () use ($daily, $approver) {
            $daily->update([
                'approval_status'  => self::APPROVAL_APPROVED,
                'approved_by'      => $approver->id,
                'approved_at'      => now(),
                'rejection_reason' => null,
            ]);

            if ($daily->id_attendance_in) {
                AbsenMasuk::where('id', $daily->id_attendance_in)
                    ->update(['approval_status' => self::APPROVAL_APPROVED]);
            }
            if ($daily->id_attendance_out) {
                AbsenKeluar::where('id', $daily->id_attendance_out)
                    ->update(['approval_status' => self::APPROVAL_APPROVED]);
            }

            return $daily->fresh();
        });
    }

    /**
     * Tolak pengajuan absensi di luar radius GPS dengan alasan penolakan.
     */
    public function rejectOutOfRadius(AbsensiHarian $daily, User $approver, string $reason): AbsensiHarian
    {
        return DB::transaction(function () use ($daily, $approver, $reason) {
            $daily->update([
                'approval_status'  => self::APPROVAL_REJECTED,
                'approved_by'      => $approver->id,
                'approved_at'      => now(),
                'rejection_reason' => trim($reason),
            ]);

            if ($daily->id_attendance_in) {
                AbsenMasuk::where('id', $daily->id_attendance_in)
                    ->update(['approval_status' => self::APPROVAL_REJECTED]);
            }
            if ($daily->id_attendance_out) {
                AbsenKeluar::where('id', $daily->id_attendance_out)
                    ->update(['approval_status' => self::APPROVAL_REJECTED]);
            }

            return $daily->fresh();
        });
    }

    /**
     * Pastikan branch_id yang ditulis ke attendance_in/out valid terhadap FK tabel branches (legacy).
     */
    private function resolveValidBranchId(User $user): ?int
    {
        $candidate = $user->employe?->branch_id ?? $user->employe?->cabang_id;
        if (!$candidate) {
            return null;
        }

        return DB::table('branches')->where('id', $candidate)->exists() ? (int) $candidate : null;
    }
}

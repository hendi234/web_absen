<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\AbsenKeluar;
use App\Models\AbsenMasuk;
use App\Models\AbsensiHarian;
use App\Models\Employe;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\Pengumuman;
use App\Models\TimeOffRequest;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\TimeOffService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function __construct(
        protected ?TimeOffService $timeOffService = null,
        protected ?AttendanceService $attendanceService = null
    ) {
        $this->timeOffService = $timeOffService ?? app(TimeOffService::class);
        $this->attendanceService = $attendanceService ?? app(AttendanceService::class);
    }

    private function hitungIzinDisetujui(int $employeId, string $monthStart, string $monthEnd): array
    {
        if (!$employeId) {
            return ['approved' => 0, 'pending' => 0];
        }

        try {
            $row = TimeOffRequest::where('employes_id', $employeId)
                ->whereBetween('start_date', [$monthStart, $monthEnd])
                ->selectRaw(
                    "SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count, " .
                        "SUM(CASE WHEN manager_status = 'pending' THEN 1 ELSE 0 END) as pending_count"
                )
                ->first();

            return [
                'approved' => (int) ($row->approved_count ?? 0),
                'pending'  => (int) ($row->pending_count ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['approved' => 0, 'pending' => 0];
        }
    }

    private function hitungLemburBulanIni(int $employeId, string $monthStart, string $monthEnd): array
    {
        if (!$employeId) {
            return ['approved' => 0, 'pending' => 0];
        }

        try {
            $row = OvertimeRequest::where('employes_id', $employeId)
                ->whereBetween('overtime_date', [$monthStart, $monthEnd])
                ->selectRaw(
                    "SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count, " .
                        "SUM(CASE WHEN manager_status = 'pending' THEN 1 ELSE 0 END) as pending_count"
                )
                ->first();

            return [
                'approved' => (int) ($row->approved_count ?? 0),
                'pending'  => (int) ($row->pending_count ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['approved' => 0, 'pending' => 0];
        }
    }

    private function hitungSisaCuti(?Employe $employe, int $employeId): int
    {
        if ($employe) {
            try {
                $ctType = Cache::remember('leave_type_ct', 600, fn () => LeaveType::where('code', 'CT')->first());
                if ($ctType && $this->timeOffService) {
                    $balance = $this->timeOffService->getActiveBalance($employe, $ctType);
                    if ($balance !== null) {
                        return (int) floor((float) $balance->remaining_days);
                    }
                }
            } catch (\Throwable $e) {
                // Lanjut ke fallback di bawah
            }

            if (isset($employe->sisa_cuti) && $employe->sisa_cuti !== null) {
                return (int) $employe->sisa_cuti;
            }
        }

        if (!$employeId) {
            return 0;
        }

        try {
            $latestSisa = TimeOffRequest::where('employes_id', $employeId)
                ->whereNotNull('sisa_cuti')
                ->orderByDesc('created_at')
                ->value('sisa_cuti');

            return $latestSisa !== null ? (int) $latestSisa : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function index()
    {
        /** @var ?User $user */
        $user = Auth::user();
        $user?->loadMissing(['employe.cabang', 'employe.shift', 'employe.division']);

        /** @var ?Employe $employe */
        $employe = $user?->employe;
        $employeId = (int) ($employe?->id ?? $user?->id_employes ?? 0);
        $shift = $employe?->shift ?? null;
        $timezone = $employe && $employe->cabang
            ? ($employe->cabang->timezone ?? config('app.timezone'))
            : config('app.timezone');

        $nowTz = Carbon::now($timezone);
        $currentYear = $nowTz->year;
        $today = Carbon::today($timezone);
        $todayStr = $today->format('Y-m-d');
        $monthStart = $nowTz->copy()->startOfMonth()->format('Y-m-d');
        $monthEnd = $nowTz->copy()->endOfMonth()->format('Y-m-d');

        $isLapangan = $user ? $this->attendanceService->isMultiSessionAllowed($user->employe) : false;
        $isCrossDay = false;
        $absenDate = $today;

        // ========== LOGIKA UTAMA ABSEN HARI INI (VIA AttendanceService) ==========
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        $session = $user
            ? $this->attendanceService->resolveActiveSession($user, $nowTz, $timezone)
            : ['active_in' => null, 'daily' => null, 'auto_closed' => false, 'auto_closed_date' => null];
        $isSedangBekerja = $session['active_in'] !== null;
        $checkInWindowStatus = $user
            ? $this->attendanceService->getCheckInWindowStatus($nowTz, $shift, $isLapangan, $timezone, $user)
            : [
                'is_open'                  => true,
                'opens_at'                 => null,
                'opens_at_formatted'       => null,
                'effective_date'           => $todayStr,
                'effective_date_formatted' => $today->locale('id')->translatedFormat('d M Y'),
                'is_cross_day_tail'        => false,
                'message'                  => null,
            ];

        // Ambil 30 riwayat presensi terbaru lebih awal agar hari kerja efektif bisa langsung dipakai ulang tanpa query ganda
        $rawHistory = $user
            ? AbsensiHarian::where('user_id', $user->id)
                ->where('tanggal', '<=', $todayStr)
                ->with(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars'])
                ->orderBy('tanggal', 'desc')
                ->orderBy('id', 'desc')
                ->limit(30)
                ->get()
            : collect();

        if ($isSedangBekerja) {
            $absenMasukToday = $session['active_in'];
            $absenKeluarToday = null;
            $activeDaily = $session['daily'];
            if ($activeDaily) {
                $activeDaily->loadMissing(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars']);
            }
            $checkInDateStr = Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->toDateString();
            $isCrossDay = ($checkInDateStr !== $todayStr);
            $absenDate = Carbon::parse($checkInDateStr, $timezone);
        } else {
            $targetDateStr = $checkInWindowStatus['effective_date'] ?? $todayStr;
            $targetStart = Carbon::parse($targetDateStr, $timezone)->startOfDay();

            $activeDaily = $rawHistory->first(function ($item) use ($targetDateStr) {
                return Carbon::parse($item->tanggal)->format('Y-m-d') === $targetDateStr;
            });

            if ($activeDaily) {
                $absenMasukToday = $activeDaily->absenMasuk;
                $absenKeluarToday = ($activeDaily->absenKeluar && !($activeDaily->absenKeluar->is_auto_closed ?? false))
                    ? $activeDaily->absenKeluar
                    : null;
            } else {
                // Hanya baca AbsenKeluar jika ada AbsenMasuk pada tanggal kerja efektif yang mendahuluinya
                $absenMasukToday = AbsenMasuk::where('user_id', $user?->id)
                    ->whereBetween('time_attendance', [$targetStart, $todayEnd])
                    ->latest('time_attendance')
                    ->first();

                $absenKeluarToday = $absenMasukToday
                    ? AbsenKeluar::where('user_id', $user?->id)
                        ->where('is_auto_closed', false)
                        ->where('time_attendance', '>=', $absenMasukToday->time_attendance)
                        ->where('time_attendance', '<=', $todayEnd)
                        ->latest('time_attendance')
                        ->first()
                    : null;
            }
        }

        $clockIn = $absenMasukToday
            ? Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')
            : '--:--';
        $clockOut = $absenKeluarToday
            ? Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i')
            : '--:--';

        $statusMasuk = (bool) $absenMasukToday;
        $statusPulang = !$isSedangBekerja && (bool) $absenKeluarToday;
        $todayApprovalStatus = $activeDaily?->approval_status ?? ($absenMasukToday?->approval_status ?? null);
        $todayIsOutOfRadius = (bool) ($activeDaily?->is_out_of_radius ?? $absenMasukToday?->is_out_of_radius ?? false);

        // ========== DATA ABSENSI HARI INI (TERLAMBAT & PULANG CEPAT DENGAN TOLERANSI SHIFT) ==========
        $todayAbsensi = null;
        $isTerlambatHariIni = false;
        $menitTerlambatHariIni = 0;
        $isPulangCepatHariIni = false;
        $menitPulangCepatHariIni = 0;

        if ($activeDaily || $absenMasukToday || $absenKeluarToday) {
            $todayAbsensi = new \stdClass();
            $todayAbsensi->absenMasuk = $absenMasukToday ?? $activeDaily?->absenMasuk;
            $todayAbsensi->absenKeluar = $absenKeluarToday ?? ($isSedangBekerja ? null : $activeDaily?->absenKeluar);
            $todayAbsensi->is_out_of_radius = $todayIsOutOfRadius;
            $todayAbsensi->approval_status = $todayApprovalStatus;
            $todayAbsensi->rejection_reason = $activeDaily?->rejection_reason ?? null;

            if ($shift) {
                $firstInForLate = $activeDaily?->absenMasuk ?? $absenMasukToday;
                if ($firstInForLate?->time_attendance) {
                    $lateCalc = $this->attendanceService->calculateLateness(
                        Carbon::parse($firstInForLate->time_attendance)->timezone($timezone),
                        $shift,
                        false,
                        $timezone
                    );
                    $isTerlambatHariIni = $lateCalc['is_terlambat'];
                    $menitTerlambatHariIni = $lateCalc['menit_terlambat'];
                }

                if ($firstInForLate?->time_attendance && $todayAbsensi->absenKeluar?->time_attendance) {
                    $earlyCalc = $this->attendanceService->calculateEarlyReturn(
                        Carbon::parse($firstInForLate->time_attendance)->timezone($timezone),
                        Carbon::parse($todayAbsensi->absenKeluar->time_attendance)->timezone($timezone),
                        $shift,
                        false,
                        $timezone
                    );
                    $isPulangCepatHariIni = $earlyCalc['is_pulang_cepat'];
                    $menitPulangCepatHariIni = $earlyCalc['menit_pulang_cepat'];
                }
            } elseif ($activeDaily) {
                // Tanpa Shift: tidak ada status TL/PC, dan bersihkan data stale di daily_attendance hari berjalan
                if ($activeDaily instanceof AbsensiHarian && (
                    $activeDaily->is_terlambat
                    || (int) ($activeDaily->menit_terlambat ?? 0) > 0
                    || $activeDaily->is_pulang_cepat
                    || (int) ($activeDaily->menit_pulang_cepat ?? 0) > 0
                )) {
                    $activeDaily->update([
                        'is_terlambat'       => false,
                        'menit_terlambat'    => 0,
                        'is_pulang_cepat'    => false,
                        'menit_pulang_cepat' => 0,
                    ]);
                }
                $isTerlambatHariIni = false;
                $menitTerlambatHariIni = 0;
                $isPulangCepatHariIni = false;
                $menitPulangCepatHariIni = 0;
            }

            $todayAbsensi->is_terlambat = $isTerlambatHariIni;
            $todayAbsensi->menit_terlambat = $menitTerlambatHariIni;
            $todayAbsensi->is_pulang_cepat = $isPulangCepatHariIni;
            $todayAbsensi->menit_pulang_cepat = $menitPulangCepatHariIni;
        }

        // ========== PENGAJUAN CUTI/IZIN DISETUJUI (UNTUK STATUS RIWAYAT) ==========
        $approvedTimeOffs = collect();
        if ($employeId) {
            try {
                $minLeaveDate = $nowTz->copy()->subDays(120)->format('Y-m-d');
                $approvedTimeOffs = TimeOffRequest::with('leaveType')
                    ->where('employes_id', $employeId)
                    ->whereIn('status', ['approved', 'disetujui'])
                    ->where(function ($q) use ($minLeaveDate) {
                        $q->where('end_date', '>=', $minLeaveDate)
                            ->orWhere('start_date', '>=', $minLeaveDate);
                    })
                    ->orderByDesc('start_date')
                    ->get();
            } catch (\Throwable $e) {
                $approvedTimeOffs = collect();
            }
        }

        // ========== RIWAYAT PRESENSI TERBARU (TERMASUK HARI INI & CUTI/IZIN) ==========
        $groupedHistory = $rawHistory->groupBy(function ($item) {
            return Carbon::parse($item->tanggal)->format('Y-m-d');
        });

        // Pastikan tanggal hari ini ($todayStr) selalu ada di daftar presensi terbaru
        if (!$groupedHistory->has($todayStr)) {
            $todayPlaceholder = new \stdClass();
            $todayPlaceholder->id = null;
            $todayPlaceholder->tanggal = $todayStr;
            $todayPlaceholder->status = $isSedangBekerja;
            $todayPlaceholder->work_time = null;
            $todayPlaceholder->absenMasuk = $absenMasukToday;
            $todayPlaceholder->absenKeluar = $absenKeluarToday;
            $todayPlaceholder->is_terlambat = $isTerlambatHariIni;
            $todayPlaceholder->menit_terlambat = $menitTerlambatHariIni;
            $todayPlaceholder->is_pulang_cepat = $isPulangCepatHariIni;
            $todayPlaceholder->menit_pulang_cepat = $menitPulangCepatHariIni;
            $groupedHistory = collect([$todayStr => collect([$todayPlaceholder])])->merge($groupedHistory);
        }

        $historyAbsensi = $groupedHistory->sortKeysDesc()->map(function ($group, $rowDateStr) use ($shift, $isLapangan, $timezone, $approvedTimeOffs, $todayStr) {
            $sorted = $group->sortBy('id');
            $first = $sorted->first();

            $merged = new \stdClass();
            $merged->id = $first->id ?? null;
            $merged->tanggal = $first->tanggal ?? $rowDateStr;
            $merged->is_today = ($rowDateStr === $todayStr);
            $merged->status = $sorted->contains(fn ($r) => (bool) ($r->status ?? false));
            $merged->work_time = $first->work_time ?? null;
            $merged->is_out_of_radius = (bool) ($first->is_out_of_radius ?? false);
            $merged->approval_status = $first->approval_status ?? null;

            $inRecord = $sorted->first(function ($r) {
                return ($r->absenMasuk ?? null) != null;
            });
            $outRecord = $sorted->first(function ($r) {
                return ($r->absenKeluar ?? null) != null;
            });

            $merged->absenMasuk = $inRecord ? $inRecord->absenMasuk : ($first->absenMasuk ?? null);
            $merged->absenKeluar = $outRecord ? $outRecord->absenKeluar : null;

            $sessions = [];
            if ($first instanceof AbsensiHarian) {
                $sessions = $this->attendanceService->buildSessionsForDaily($first, $timezone, $shift);
            }
            $merged->sessions = $sessions;
            $merged->session_count = count($sessions);

            $activeSession = collect($sessions)->firstWhere('is_active', true);
            $merged->active_session_jam_masuk = $activeSession['jam_masuk_short'] ?? null;

            $merged->is_cross_day_out = false;
            $merged->keluar_date_label = null;
            if (!$merged->status && $merged->absenKeluar?->time_attendance && !($merged->absenKeluar->is_auto_closed ?? false)) {
                $outCarbon = Carbon::parse($merged->absenKeluar->time_attendance)->timezone($timezone);
                if ($outCarbon->format('Y-m-d') !== $rowDateStr) {
                    $merged->is_cross_day_out = true;
                    $merged->keluar_date_label = $outCarbon->copy()->locale('id')->translatedFormat('d M');
                }
            } elseif (collect($sessions)->contains('is_cross_day', true)) {
                $merged->is_cross_day_out = true;
                $crossSesi = collect($sessions)->last(fn ($s) => !empty($s['is_cross_day']));
                $merged->keluar_date_label = $crossSesi['out_date_label'] ?? null;
            }

            $merged->is_terlambat = false;
            $merged->menit_terlambat = 0;
            $merged->is_pulang_cepat = false;
            $merged->menit_pulang_cepat = 0;

            if ($shift) {
                if ($merged->absenMasuk?->time_attendance) {
                    $lateCalc = $this->attendanceService->calculateLateness(
                        Carbon::parse($merged->absenMasuk->time_attendance)->timezone($timezone),
                        $shift,
                        false,
                        $timezone
                    );
                    $merged->is_terlambat = $lateCalc['is_terlambat'];
                    $merged->menit_terlambat = $lateCalc['menit_terlambat'];
                }

                if ($merged->absenMasuk?->time_attendance && $merged->absenKeluar?->time_attendance && !$merged->status) {
                    $earlyCalc = $this->attendanceService->calculateEarlyReturn(
                        Carbon::parse($merged->absenMasuk->time_attendance)->timezone($timezone),
                        Carbon::parse($merged->absenKeluar->time_attendance)->timezone($timezone),
                        $shift,
                        false,
                        $timezone
                    );
                    $merged->is_pulang_cepat = $earlyCalc['is_pulang_cepat'];
                    $merged->menit_pulang_cepat = $earlyCalc['menit_pulang_cepat'];
                }
            }

            // Cocokkan tanggal dengan pengajuan cuti/izin yang disetujui
            $matchedLeave = $approvedTimeOffs->first(function ($leave) use ($rowDateStr) {
                $startStr = Carbon::parse($leave->start_date)->format('Y-m-d');
                $endStr = Carbon::parse($leave->end_date ?? $leave->start_date)->format('Y-m-d');
                return $rowDateStr >= $startStr && $rowDateStr <= $endStr;
            });

            $merged->leave_label = null;
            $merged->leave_type_kind = null;
            $merged->leave_full_name = null;

            if ($matchedLeave) {
                $leaveName = (string) ($matchedLeave->leaveType?->name ?? 'Cuti / Izin');
                $leaveCode = strtoupper(trim((string) ($matchedLeave->leaveType?->code ?? '')));
                $isIzin = str_starts_with(strtolower($leaveName), 'izin') || in_array($leaveCode, ['IDT', 'IPC', 'IZIN'], true);

                $merged->leave_type_kind = $isIzin ? 'izin' : 'cuti';
                $merged->leave_full_name = $leaveName;
                $merged->leave_label = ($isIzin ? 'Izin' : 'Cuti') . ($leaveCode !== '' ? " ({$leaveCode})" : '');
            }

            return $merged;
        })->values();

        $availableYears = $historyAbsensi->map(function ($item) {
            return (int) Carbon::parse($item->tanggal)->format('Y');
        })->push((int) $currentYear)->unique()->sortDesc()->values();

        $historyAbsensi = $historyAbsensi->take(10)->values();

        // ========== TOTAL KEHADIRAN BULAN INI ==========
        $totalHadirBulanIni = AbsensiHarian::approvedAttendance()
            ->where('user_id', $user?->id)
            ->whereBetween('tanggal', [$monthStart, $monthEnd])
            ->distinct('tanggal')
            ->count('tanggal');

        $totalHadirPendingBulanIni = AbsensiHarian::where('user_id', $user?->id)
            ->where('approval_status', AttendanceService::APPROVAL_PENDING)
            ->whereBetween('tanggal', [$monthStart, $monthEnd])
            ->distinct('tanggal')
            ->count('tanggal');

        // ========== RINGKASAN IZIN, LEMBUR & SISA CUTI (MODE SELAIN HP) ==========
        $izinStats = $this->hitungIzinDisetujui($employeId, $monthStart, $monthEnd);
        $lemburStats = $this->hitungLemburBulanIni($employeId, $monthStart, $monthEnd);
        $totalIzinBulanIni = $izinStats['approved'];
        $totalIzinPending = $izinStats['pending'];
        $totalLemburBulanIni = $lemburStats['approved'];
        $totalLemburPending = $lemburStats['pending'];
        $sisaCuti = $this->hitungSisaCuti($employe, $employeId);
        $periodeBulanLabel = $nowTz->locale('id')->translatedFormat('F Y');
        $namaBulanLabel = $nowTz->locale('id')->translatedFormat('F');

        // ========== PENGUMUMAN AKTIF ==========
        $pengumuman = Cache::remember('dashboard_pengumuman_aktif', 60, function () {
            return Pengumuman::query()
                ->select(['id', 'judul', 'isi', 'kategori', 'gambar', 'tanggal_publikasi', 'created_at'])
                ->where('status_aktif', true)
                ->where(function ($query) {
                    $query->whereNull('tanggal_publikasi')->orWhere('tanggal_publikasi', '<=', now());
                })
                ->orderByRaw('COALESCE(tanggal_publikasi, created_at) DESC')
                ->take(5)
                ->get();
        });

        // ========== ROUTE MENU ==========
        $cutiIzinUrl = Route::has('shared.time-off.index')
            ? route('shared.time-off.index')
            : (Route::has('shared.cuti.index')
                ? route('shared.cuti.index')
                : route('shared.request.index', ['type' => 'cuti-izin']));

        $lemburUrl = Route::has('shared.lembur.index')
            ? route('shared.lembur.index')
            : (Route::has('shared.overtime.index')
                ? route('shared.overtime.index')
                : route('shared.request.index', ['type' => 'lembur']));

        return view('karyawan.dashboard', compact(
            'user',
            'pengumuman',
            'timezone',
            'statusMasuk',
            'statusPulang',
            'isSedangBekerja',
            'todayApprovalStatus',
            'todayIsOutOfRadius',
            'clockIn',
            'clockOut',
            'isCrossDay',
            'absenDate',
            'checkInWindowStatus',
            'isLapangan',
            'totalHadirBulanIni',
            'totalHadirPendingBulanIni',
            'totalIzinBulanIni',
            'totalIzinPending',
            'totalLemburBulanIni',
            'totalLemburPending',
            'sisaCuti',
            'currentYear',
            'availableYears',
            'periodeBulanLabel',
            'namaBulanLabel',
            'historyAbsensi',
            'shift',
            'todayAbsensi',
            'isTerlambatHariIni',
            'menitTerlambatHariIni',
            'isPulangCepatHariIni',
            'menitPulangCepatHariIni',
            'absenMasukToday',
            'absenKeluarToday',
            'cutiIzinUrl',
            'lemburUrl'
        ));
    }
}

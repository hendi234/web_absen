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
use App\Services\TimeOffService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function __construct(protected ?TimeOffService $timeOffService = null)
    {
        $this->timeOffService = $timeOffService ?? app(TimeOffService::class);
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

        $isLapangan = $employe && $employe->division ? (bool) ($employe->division->is_lapangan ?? false) : false;
        $isCrossDay = false;
        $absenDate = $today;

        // ========== LOGIKA UTAMA ABSEN HARI INI ==========
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        $absenMasukToday = AbsenMasuk::where('user_id', $user?->id)
            ->whereBetween('time_attendance', [$todayStart, $todayEnd])
            ->latest('time_attendance')
            ->first();

        $absenKeluarToday = AbsenKeluar::where('user_id', $user?->id)
            ->whereBetween('time_attendance', [$todayStart, $todayEnd])
            ->latest('time_attendance')
            ->first();

        $clockIn = $absenMasukToday
            ? Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')
            : '--:--';
        $clockOut = $absenKeluarToday
            ? Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i')
            : '--:--';

        $statusMasuk = (bool) $absenMasukToday;
        $statusPulang = (bool) $absenKeluarToday;

        // ========== DATA ABSENSI HARI INI (GABUNGAN) ==========
        $todayRecords = AbsensiHarian::where('tanggal', $todayStr)
            ->where(function ($query) use ($user, $absenMasukToday) {
                $query->where('user_id', $user?->id);
                if ($absenMasukToday) {
                    $query->orWhere('id_attendance_in', $absenMasukToday->id);
                }
            })
            ->with(['absenMasuk', 'absenKeluar'])
            ->get();

        $todayAbsensi = null;
        $isTerlambatHariIni = false;
        $menitTerlambatHariIni = 0;
        $isPulangCepatHariIni = false;
        $menitPulangCepatHariIni = 0;

        if ($todayRecords->isNotEmpty()) {
            $todayAbsensi = new \stdClass();

            $inRec = $todayRecords->first(function ($r) {
                return $r->absenMasuk != null;
            });
            $outRec = $todayRecords->first(function ($r) {
                return $r->absenKeluar != null;
            });

            $todayAbsensi->absenMasuk = $inRec ? $inRec->absenMasuk : null;
            $todayAbsensi->absenKeluar = $outRec ? $outRec->absenKeluar : null;

            if ($shift) {
                if ($absenMasukToday) {
                    $shiftIn = Carbon::parse($today->format('Y-m-d') . ' ' . $shift->jam_masuk)->timezone($timezone)->setSecond(0);
                    $actualIn = Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->setSecond(0);
                    $diffIn = $shiftIn->diffInMinutes($actualIn, false);
                    if ($diffIn > 0) {
                        $isTerlambatHariIni = true;
                        $menitTerlambatHariIni = $diffIn;
                    }
                }

                if ($absenKeluarToday) {
                    $shiftOut = Carbon::parse($today->format('Y-m-d') . ' ' . $shift->jam_pulang)->timezone($timezone)->setSecond(0);
                    $actualOut = Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->setSecond(0);
                    $diffOut = $actualOut->diffInMinutes($shiftOut, false);
                    if ($diffOut > 0) {
                        $isPulangCepatHariIni = true;
                        $menitPulangCepatHariIni = $diffOut;
                    }
                }
            } else {
                $isTerlambatHariIni = $todayRecords->contains(function ($r) {
                    return (bool) ($r->is_terlambat ?? false) || ((int) ($r->menit_terlambat ?? 0) > 0);
                });
                $menitTerlambatHariIni = $todayRecords->max('menit_terlambat') ?? 0;

                $isPulangCepatHariIni = $todayRecords->contains(function ($r) {
                    return (bool) ($r->is_pulang_cepat ?? false) || ((int) ($r->menit_pulang_cepat ?? 0) > 0);
                });
                $menitPulangCepatHariIni = $todayRecords->max('menit_pulang_cepat') ?? 0;
            }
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
        $rawHistory = AbsensiHarian::where('user_id', $user?->id)
            ->where('tanggal', '<=', $todayStr)
            ->with(['absenMasuk', 'absenKeluar'])
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        $groupedHistory = $rawHistory->groupBy(function ($item) {
            return Carbon::parse($item->tanggal)->format('Y-m-d');
        });

        // Pastikan tanggal hari ini ($todayStr) selalu ada di daftar presensi terbaru
        if (!$groupedHistory->has($todayStr)) {
            $todayPlaceholder = new \stdClass();
            $todayPlaceholder->tanggal = $todayStr;
            $todayPlaceholder->absenMasuk = $absenMasukToday;
            $todayPlaceholder->absenKeluar = $absenKeluarToday;
            $todayPlaceholder->is_terlambat = $isTerlambatHariIni;
            $todayPlaceholder->menit_terlambat = $menitTerlambatHariIni;
            $todayPlaceholder->is_pulang_cepat = $isPulangCepatHariIni;
            $todayPlaceholder->menit_pulang_cepat = $menitPulangCepatHariIni;
            $groupedHistory = collect([$todayStr => collect([$todayPlaceholder])])->merge($groupedHistory);
        }

        $historyAbsensi = $groupedHistory->sortKeysDesc()->map(function ($group, $rowDateStr) use ($shift, $timezone, $approvedTimeOffs, $todayStr) {
            $sorted = $group->sortBy('id');
            $first = $sorted->first();

            $merged = new \stdClass();
            $merged->tanggal = $first->tanggal ?? $rowDateStr;
            $merged->is_today = ($rowDateStr === $todayStr);

            $inRecord = $sorted->first(function ($r) {
                return ($r->absenMasuk ?? null) != null;
            });
            $outRecord = $sorted->first(function ($r) {
                return ($r->absenKeluar ?? null) != null;
            });

            $merged->absenMasuk = $inRecord ? $inRecord->absenMasuk : ($first->absenMasuk ?? null);
            $merged->absenKeluar = $outRecord ? $outRecord->absenKeluar : null;

            $merged->is_terlambat = false;
            $merged->menit_terlambat = 0;
            $merged->is_pulang_cepat = false;
            $merged->menit_pulang_cepat = 0;

            if ($shift) {
                if ($merged->absenMasuk) {
                    $shiftIn = Carbon::parse(Carbon::parse($merged->tanggal)->format('Y-m-d') . ' ' . $shift->jam_masuk)->timezone($timezone)->setSecond(0);
                    $actualIn = Carbon::parse($merged->absenMasuk->time_attendance)->timezone($timezone)->setSecond(0);
                    $diffIn = $shiftIn->diffInMinutes($actualIn, false);
                    if ($diffIn > 0) {
                        $merged->is_terlambat = true;
                        $merged->menit_terlambat = $diffIn;
                    }
                }

                if ($merged->absenKeluar) {
                    $shiftOut = Carbon::parse(Carbon::parse($merged->tanggal)->format('Y-m-d') . ' ' . $shift->jam_pulang)->timezone($timezone)->setSecond(0);
                    $actualOut = Carbon::parse($merged->absenKeluar->time_attendance)->timezone($timezone)->setSecond(0);
                    $diffOut = $actualOut->diffInMinutes($shiftOut, false);
                    if ($diffOut > 0) {
                        $merged->is_pulang_cepat = true;
                        $merged->menit_pulang_cepat = $diffOut;
                    }
                }
            } else {
                $merged->is_terlambat = $sorted->contains(function ($r) {
                    return (bool) ($r->is_terlambat ?? false) || ((int) ($r->menit_terlambat ?? 0) > 0);
                });
                $merged->menit_terlambat = $sorted->max('menit_terlambat') ?? 0;

                $merged->is_pulang_cepat = $sorted->contains(function ($r) {
                    return (bool) ($r->is_pulang_cepat ?? false) || ((int) ($r->menit_pulang_cepat ?? 0) > 0);
                });
                $merged->menit_pulang_cepat = $sorted->max('menit_pulang_cepat') ?? 0;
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
            'clockIn',
            'clockOut',
            'isCrossDay',
            'absenDate',
            'isLapangan',
            'totalHadirBulanIni',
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

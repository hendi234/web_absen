<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FingerSpotTemplateExport;
use App\Http\Controllers\Controller;
use App\Services\FingerSpotImportService;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\AbsensiHarian;
use App\Models\Division;
use App\Models\TimeOffRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Services\AbsensiReportService;
use App\Services\AbsensiExportService;
use App\Services\AttendanceService;
use App\Services\LocationService;

class RekapAbsensiController extends Controller
{
    protected $reportService;
    protected $exportService;
    protected AttendanceService $attendanceService;
    protected LocationService $locationService;

    public function __construct(
        AbsensiReportService $reportService,
        AbsensiExportService $exportService,
        ?AttendanceService $attendanceService = null,
        ?LocationService $locationService = null
    ) {
        $this->reportService = $reportService;
        $this->exportService = $exportService;
        $this->attendanceService = $attendanceService ?? app(AttendanceService::class);
        $this->locationService = $locationService ?? app(LocationService::class);
    }

    private function getDivisionOptions()
    {
        return Cache::remember('rekap_division_options', 300, function () {
            return Division::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get();
        });
    }

    private function isApprovedTimeOff(?TimeOffRequest $req): bool
    {
        if (!$req) {
            return false;
        }

        $status        = strtolower((string) $req->status);
        $ownerStatus   = strtolower((string) $req->owner_status);
        $managerStatus = strtolower((string) $req->manager_status);

        if ($status === 'pending' || $status === 'rejected') {
            return false;
        }

        return $status === 'approved'
            || $ownerStatus === 'approved'
            || $managerStatus === 'approved';
    }

    private function resolveApproverName(?TimeOffRequest $req): string
    {
        if (!$req) {
            return '-';
        }

        $approver = $req->ownerApprover
            ?? $req->managerApprover
            ?? $req->adminApprover
            ?? null;

        if ($approver?->name) {
            return $approver->name;
        }

        if (strtolower((string) $req->owner_status) === 'approved') {
            return 'Owner';
        }
        if (strtolower((string) $req->manager_status) === 'approved') {
            return 'Manager';
        }
        if (strtolower((string) $req->status) === 'approved') {
            return 'Admin / HRD';
        }

        return '-';
    }

    private function findApprovedTimeOff(?object $user, ?string $tanggalStr): ?TimeOffRequest
    {
        if (!$user || !$tanggalStr) {
            return null;
        }

        $employeId = $user->employe?->id ?? $user->id_employes ?? null;

        if (!$employeId) {
            return null;
        }

        $req = TimeOffRequest::with([
            'leaveType',
            'employes',
            'managerApprover',
            'adminApprover',
            'ownerApprover',
        ])
            ->where('employes_id', $employeId)
            ->whereDate('start_date', '<=', $tanggalStr)
            ->whereDate('end_date', '>=', $tanggalStr)
            ->where('status', '!=', 'pending')
            ->where('status', '!=', 'rejected')
            ->where(function ($q) {
                $q->where('status', 'approved')
                    ->orWhere('owner_status', 'approved')
                    ->orWhere('manager_status', 'approved');
            })
            ->latest('id')
            ->first();

        return $this->isApprovedTimeOff($req) ? $req : null;
    }

    private function isPartialTimeOff(?string $label, ?string $code = null): bool
    {
        $text = strtolower(trim(($code ?? '') . ' ' . ($label ?? '')));

        return str_contains($text, 'terlambat')
            || str_contains($text, 'pulang cepat')
            || str_contains($text, 'idt')
            || str_contains($text, 'ipc');
    }

    private function resolveTimeOffInfo(AbsensiHarian $item, ?object $user, ?string $tanggalStr): array
    {
        $approvedRequest = $this->findApprovedTimeOff($user, $tanggalStr);
        $desc = is_string($item->desc) ? $item->desc : '';
        $hasTimeOffTag = str_contains($desc, '[Time Off:');

        if (!$approvedRequest) {
            return [
                'is_time_off'          => false,
                'is_full_day_time_off' => false,
                'is_partial_izin'      => false,
                'time_off_label'       => null,
                'time_off_note'        => null,
                'time_off_status'      => null,
                'approved_by_name'     => null,
                'time_off_periode'     => null,
            ];
        }

        $label = $approvedRequest->leaveType?->name;
        $code  = $approvedRequest->leaveType?->code;
        $note  = $approvedRequest->reason;

        if ($hasTimeOffTag && preg_match('/\[Time Off:\s*([^\]]+)\]\s*(.*)/s', $desc, $matches)) {
            $parsedLabel = trim($matches[1]);
            $parsedNote  = trim($matches[2]);

            if (!$label && $parsedLabel !== '') {
                $label = $parsedLabel;
            }
            if (!$note && $parsedNote !== '') {
                $note = $parsedNote;
            }
        }

        $finalLabel = $label ?: 'Time Off';
        $isPartial  = $this->isPartialTimeOff($finalLabel, $code);
        $isFullDay  = !$isPartial && empty($item->id_attendance_in);

        $periode = null;
        if ($approvedRequest->start_date && $approvedRequest->end_date) {
            $startFmt = Carbon::parse($approvedRequest->start_date)->translatedFormat('d M Y');
            $endFmt   = Carbon::parse($approvedRequest->end_date)->translatedFormat('d M Y');
            $periode  = $startFmt === $endFmt ? $startFmt : "{$startFmt} s/d {$endFmt}";
        }

        return [
            'is_time_off'          => true,
            'is_full_day_time_off' => $isFullDay,
            'is_partial_izin'      => $isPartial,
            'time_off_label'       => $finalLabel,
            'time_off_note'        => $note ?: '-',
            'time_off_status'      => 'approved',
            'approved_by_name'     => $this->resolveApproverName($approvedRequest),
            'time_off_periode'     => $periode,
        ];
    }

    private function enrichAbsensiRecord(AbsensiHarian $item): AbsensiHarian
    {
        $user     = $item->user ?? $item->absenMasuk?->user ?? $item->absenKeluar?->user;
        $timezone = $user?->employe?->cabang?->timezone ?? config('app.timezone');

        $tanggalCarbon = $item->tanggal ? Carbon::parse($item->tanggal)->timezone($timezone) : null;
        $tanggalRaw    = $tanggalCarbon ? $tanggalCarbon->format('Y-m-d') : null;
        $timeOffInfo   = $this->resolveTimeOffInfo($item, $user, $tanggalRaw);

        $isTimeOff    = $timeOffInfo['is_time_off'];
        $isFullDay    = $timeOffInfo['is_full_day_time_off'];
        $isPartial    = $timeOffInfo['is_partial_izin'];
        $timeOffLabel = $timeOffInfo['time_off_label'];
        $timeOffNote  = $timeOffInfo['time_off_note'];

        $item->is_time_off          = $isTimeOff;
        $item->is_full_day_time_off = $isFullDay;
        $item->is_partial_izin      = $isPartial;
        $item->time_off_label       = $timeOffLabel;
        $item->time_off_note        = $timeOffNote;
        $item->time_off_status      = $timeOffInfo['time_off_status'];
        $item->approved_by_name     = $timeOffInfo['approved_by_name'];
        $item->time_off_periode     = $timeOffInfo['time_off_periode'];

        $item->user          = $user;
        $item->nip           = $user?->nip ?? '-';
        $item->nama_karyawan = $user?->name ?? '-';
        $item->jabatan       = $user?->employe?->position ?? '-';
        $item->cabang_name   = $user?->employe?->cabang?->name ?? '-';
        $item->divisi_name   = $user?->employe?->division?->name ?? '-';
        $item->shift_name    = $user?->employe?->shift?->nama_shift ?? '-';

        $item->tanggal_absen = $tanggalCarbon ? $tanggalCarbon->translatedFormat('d M Y') : '-';

        if ($item->absenMasuk?->time_attendance) {
            $item->waktu_masuk = Carbon::parse($item->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s');
        } elseif ($isFullDay) {
            $item->waktu_masuk = '-';
        } else {
            $item->waktu_masuk = 'Belum absen masuk';
        }

        $hasShift = $user?->employe?->shift !== null;
        $item->has_shift = $hasShift;
        $isActive = !$isFullDay && (bool) $item->status;
        $isKeluarAutoClosed = !$isFullDay && !$isActive && (bool) ($item->absenKeluar?->is_auto_closed ?? false);

        $item->is_active_session     = $isActive;
        $item->is_keluar_auto_closed = $isKeluarAutoClosed;
        $item->is_cross_day          = false;
        $item->keluar_date_label     = null;

        $item->ket_masuk        = $item->absenMasuk?->desc ?? ($timeOffNote ?? ($item->desc ?? '-'));
        $item->status_terlambat = ($isFullDay || !$hasShift) ? '-' : $this->reportService->getLatenessData($item, $user)['teks'];

        if ($isFullDay) {
            $item->waktu_keluar        = '-';
            $item->ket_keluar          = '-';
            $item->status_pulang_cepat = '-';
            $item->durasi_kerja        = '-';
        } elseif ($isActive) {
            $item->waktu_keluar        = 'Sedang Bekerja';
            $item->ket_keluar          = '-';
            $item->status_pulang_cepat = '-';
            $item->durasi_kerja        = $item->work_time ? "{$item->work_time} (Sesi aktif)" : 'Sedang Bekerja';
        } elseif ($isKeluarAutoClosed) {
            $hasPriorWork              = !empty($item->work_time) && trim((string) $item->work_time) !== '00:00:00';
            $item->waktu_keluar        = $hasPriorWork ? 'Auto-Close (Sesi Terakhir)' : 'Auto-Close (Lupa Pulang)';
            $item->ket_keluar          = $item->absenKeluar?->desc ?: 'Auto-Close (Lupa Absen Pulang)';
            $item->status_pulang_cepat = '-';
            $item->durasi_kerja        = $item->work_time ?: '00:00:00';
        } elseif ($item->absenKeluar?->time_attendance) {
            $outCarbon = Carbon::parse($item->absenKeluar->time_attendance)->timezone($timezone);
            $item->waktu_keluar = $outCarbon->format('H:i:s');
            if ($tanggalRaw && $outCarbon->format('Y-m-d') !== $tanggalRaw) {
                $item->is_cross_day      = true;
                $item->keluar_date_label = $outCarbon->locale('id')->translatedFormat('d M');
                $item->waktu_keluar     .= " ({$item->keluar_date_label})";
            }
            $item->ket_keluar          = $item->absenKeluar->desc ?? '-';
            $item->status_pulang_cepat = $hasShift ? $this->reportService->getEarlyReturnData($item, $user, $timezone)['teks'] : '-';
            $item->durasi_kerja        = $this->reportService->calculateWorkDuration($item, $user, $timezone);
        } else {
            $item->waktu_keluar        = 'Belum absen pulang';
            $item->ket_keluar          = '-';
            $item->status_pulang_cepat = '-';
            $item->durasi_kerja        = $this->reportService->calculateWorkDuration($item, $user, $timezone);
        }

        $item->sessions = $isFullDay
            ? []
            : $this->attendanceService->buildSessionsForDaily(
                $item,
                $timezone,
                $user?->employe?->shift,
                $user?->employe?->cabang,
                $this->locationService
            );
        $item->session_count = count($item->sessions);

        if (!$item->is_cross_day && collect($item->sessions)->contains('is_cross_day', true)) {
            $item->is_cross_day = true;
        }

        if ($isFullDay) {
            $item->status_ringkas = $timeOffLabel ?: 'Time Off';
            $item->status_tipe    = 'time_off';
        } elseif ($isPartial) {
            $item->status_ringkas = $timeOffLabel ?: 'Izin';
            $item->status_tipe    = 'izin';
        } elseif ($isActive) {
            $item->status_ringkas = 'Sedang Bekerja';
            $item->status_tipe    = 'sedang_bekerja';
        } elseif ($isKeluarAutoClosed && (!$item->work_time || $item->work_time === '00:00:00')) {
            $item->status_ringkas = 'Auto-Close';
            $item->status_tipe    = 'auto_close';
        } elseif ($item->status_terlambat !== 'Tepat Waktu' && $item->status_terlambat !== '-') {
            $item->status_ringkas = $item->status_terlambat;
            $item->status_tipe    = 'terlambat';
        } elseif ($item->status_pulang_cepat !== 'Normal' && $item->status_pulang_cepat !== '-') {
            $item->status_ringkas = 'Pulang Cepat';
            $item->status_tipe    = 'pulang_cepat';
        } elseif ($item->absenMasuk?->time_attendance) {
            $item->status_ringkas = 'Tepat Waktu';
            $item->status_tipe    = 'tepat_waktu';
        } else {
            $item->status_ringkas = 'Belum Absen';
            $item->status_tipe    = 'kosong';
        }

        $item->lokasi_masuk  = $item->absenMasuk && $item->absenMasuk->latitude && $item->absenMasuk->longitude
            ? "https://www.google.com/maps?q={$item->absenMasuk->latitude},{$item->absenMasuk->longitude}"
            : null;
        $item->lokasi_keluar = (!$isActive && !$isKeluarAutoClosed && $item->absenKeluar && $item->absenKeluar->latitude && $item->absenKeluar->longitude)
            ? "https://www.google.com/maps?q={$item->absenKeluar->latitude},{$item->absenKeluar->longitude}"
            : null;

        $item->foto_masuk  = $item->absenMasuk?->foto ? asset('storage/' . $item->absenMasuk->foto) : null;
        $item->foto_keluar = (!$isActive && !$isKeluarAutoClosed && $item->absenKeluar?->foto) ? asset('storage/' . $item->absenKeluar->foto) : null;

        return $item;
    }

    protected function buildRekapSessionRows($absensis): \Illuminate\Support\Collection
    {
        $rows = collect();

        foreach ($absensis as $absensi) {
            $sessions = is_array($absensi->sessions ?? null) ? $absensi->sessions : [];
            $sessionCount = count($sessions);
            $hasShift = (bool) ($absensi->has_shift ?? false);

            if ($absensi->is_full_day_time_off || $sessionCount === 0) {
                $rows->push((object) [
                    'daily_id'              => $absensi->id,
                    'daily'                 => $absensi,
                    'is_time_off'           => (bool) $absensi->is_time_off,
                    'is_full_day_time_off'  => (bool) $absensi->is_full_day_time_off,
                    'is_partial_izin'       => (bool) $absensi->is_partial_izin,
                    'time_off_label'        => $absensi->time_off_label,
                    'nip'                   => $absensi->nip,
                    'nama_karyawan'         => $absensi->nama_karyawan,
                    'jabatan'               => $absensi->jabatan,
                    'cabang_name'           => $absensi->cabang_name,
                    'divisi_name'           => $absensi->divisi_name,
                    'shift_name'            => $absensi->shift_name,
                    'has_shift'             => $hasShift,
                    'tanggal_absen'         => $absensi->tanggal_absen,
                    'sesi_ke'               => null,
                    'session_count'         => 0,
                    'is_multi_session_day'  => false,
                    'waktu_masuk'           => $absensi->waktu_masuk,
                    'waktu_keluar'          => $absensi->waktu_keluar,
                    'durasi_sesi'           => $absensi->durasi_kerja,
                    'total_durasi_hari'     => $absensi->durasi_kerja,
                    'is_active_session'     => (bool) $absensi->is_active_session,
                    'is_auto_closed'        => (bool) $absensi->is_keluar_auto_closed,
                    'is_cross_day'          => (bool) $absensi->is_cross_day,
                    'out_date_label'        => $absensi->keluar_date_label,
                    'status_ringkas'        => $absensi->status_ringkas,
                    'status_tipe'           => $absensi->status_tipe,
                    'is_out_of_radius'      => (bool) ($absensi->is_out_of_radius ?? false),
                    'approval_status'       => $absensi->approval_status ?? 'approved',
                    'rejection_reason'      => $absensi->rejection_reason ?? null,
                    'in_foto'               => null,
                    'in_foto_exists'        => false,
                    'in_foto_url'           => null,
                    'out_foto'              => null,
                    'out_foto_exists'       => false,
                    'out_foto_url'          => null,
                    'ket_masuk'             => $absensi->ket_masuk ?: '-',
                    'ket_keluar'            => $absensi->ket_keluar ?: '-',
                    'in_distance_meters'    => null,
                    'out_distance_meters'   => null,
                ]);
                continue;
            }

            $isMultiSessionDay = $sessionCount > 1;
            $hasPriorWork = !empty($absensi->work_time) && trim((string) $absensi->work_time) !== '00:00:00';

            foreach ($sessions as $idx => $sesi) {
                $isFirst = ($idx === 0);
                $isLast = ($idx === $sessionCount - 1);
                $isSesiActive = (bool) ($sesi['is_active'] ?? false);
                $isSesiAutoClosed = (bool) ($sesi['is_auto_closed'] ?? false);
                $isSesiCrossDay = (bool) ($sesi['is_cross_day'] ?? false);

                if ($isSesiActive) {
                    $waktuKeluar = 'Sedang Bekerja';
                } elseif ($isSesiAutoClosed) {
                    $waktuKeluar = ($isMultiSessionDay && $isLast && $hasPriorWork)
                        ? 'Auto-Close (Sesi Terakhir)'
                        : 'Auto-Close (Lupa Pulang)';
                } else {
                    $waktuKeluar = $sesi['jam_keluar'] ?? 'Belum absen pulang';
                }

                if ($absensi->is_partial_izin && $isFirst) {
                    $statusRingkas = $absensi->time_off_label ?: 'Izin';
                    $statusTipe = 'izin';
                } elseif ($isSesiActive) {
                    $statusRingkas = 'Sedang Bekerja';
                    $statusTipe = 'sedang_bekerja';
                } elseif ($isSesiAutoClosed) {
                    $statusRingkas = 'Auto-Close';
                    $statusTipe = 'auto_close';
                } elseif ($isFirst && $hasShift && $absensi->status_terlambat !== 'Tepat Waktu' && $absensi->status_terlambat !== '-') {
                    $statusRingkas = $absensi->status_terlambat;
                    $statusTipe = 'terlambat';
                } elseif ($isLast && $hasShift && $absensi->status_pulang_cepat !== 'Normal' && $absensi->status_pulang_cepat !== '-') {
                    $statusRingkas = 'Pulang Cepat';
                    $statusTipe = 'pulang_cepat';
                } else {
                    $statusRingkas = $hasShift ? 'Tepat Waktu' : 'Selesai';
                    $statusTipe = 'tepat_waktu';
                }

                $rows->push((object) [
                    'daily_id'              => $absensi->id,
                    'daily'                 => $absensi,
                    'is_time_off'           => (bool) $absensi->is_time_off,
                    'is_full_day_time_off'  => false,
                    'is_partial_izin'       => (bool) $absensi->is_partial_izin,
                    'time_off_label'        => $absensi->time_off_label,
                    'nip'                   => $absensi->nip,
                    'nama_karyawan'         => $absensi->nama_karyawan,
                    'jabatan'               => $absensi->jabatan,
                    'cabang_name'           => $absensi->cabang_name,
                    'divisi_name'           => $absensi->divisi_name,
                    'shift_name'            => $absensi->shift_name,
                    'has_shift'             => $hasShift,
                    'tanggal_absen'         => $absensi->tanggal_absen,
                    'sesi_ke'               => (int) $sesi['sesi_ke'],
                    'session_count'         => $sessionCount,
                    'is_multi_session_day'  => $isMultiSessionDay,
                    'waktu_masuk'           => $sesi['jam_masuk'] ?? '-',
                    'waktu_keluar'          => $waktuKeluar,
                    'durasi_sesi'           => $sesi['duration_formatted'] ?? '-',
                    'total_durasi_hari'     => $absensi->durasi_kerja,
                    'is_active_session'     => $isSesiActive,
                    'is_auto_closed'        => $isSesiAutoClosed,
                    'is_cross_day'          => $isSesiCrossDay,
                    'out_date_label'        => $sesi['out_date_label'] ?? null,
                    'status_ringkas'        => $statusRingkas,
                    'status_tipe'           => $statusTipe,
                    'is_out_of_radius'      => (bool) ($sesi['is_out_of_radius'] ?? false),
                    'approval_status'       => $sesi['approval_status'] ?? 'approved',
                    'rejection_reason'      => $absensi->rejection_reason ?? null,
                    'in_foto'               => $sesi['in_foto'] ?? null,
                    'in_foto_exists'        => (bool) ($sesi['in_foto_exists'] ?? false),
                    'in_foto_url'           => $sesi['in_foto_url'] ?? null,
                    'out_foto'              => $sesi['out_foto'] ?? null,
                    'out_foto_exists'       => (bool) ($sesi['out_foto_exists'] ?? false),
                    'out_foto_url'          => $sesi['out_foto_url'] ?? null,
                    'ket_masuk'             => $sesi['in_desc'] ?: '-',
                    'ket_keluar'            => $isSesiActive ? '-' : ($sesi['out_desc'] ?: ($isSesiAutoClosed ? 'Auto-Close (Lupa Absen Pulang)' : '-')),
                    'in_distance_meters'    => $sesi['in_distance_meters'] ?? null,
                    'out_distance_meters'   => $sesi['out_distance_meters'] ?? null,
                ]);
            }
        }

        return $rows;
    }

    public function index(Request $request)
    {
        /** @var \App\Models\User $authUser */
        $authUser = Auth::user();
        $isManagement = $authUser->isManagement();

        $query = AbsensiHarian::with([
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'absenKeluar.user.employe.division',
            'absenKeluar.user.employe.cabang',
            'absenMasuks',
            'absenKeluars',
            'updatedBy'
        ]);

        $from = $request->filled('from') ? $request->from : ($isManagement ? null : Carbon::today()->toDateString());
        $to   = $request->filled('to') ? $request->to : ($isManagement ? null : Carbon::today()->toDateString());

        if ($from || $to) {
            $fromStart = $from ? Carbon::parse($from)->startOfDay()->format('Y-m-d H:i:s') : null;
            $toEnd     = $to ? Carbon::parse($to)->endOfDay()->format('Y-m-d H:i:s') : null;

            $query->where(function ($dateQuery) use ($from, $to, $fromStart, $toEnd) {
                $dateQuery->where(function ($qTanggal) use ($from, $to) {
                    if ($from) $qTanggal->whereDate('daily_attendance.tanggal', '>=', $from);
                    if ($to)   $qTanggal->whereDate('daily_attendance.tanggal', '<=', $to);
                })->orWhereHas('absenKeluars', function ($qOut) use ($fromStart, $toEnd) {
                    $qOut->where('is_auto_closed', false);
                    if ($fromStart) $qOut->where('time_attendance', '>=', $fromStart);
                    if ($toEnd)     $qOut->where('time_attendance', '<=', $toEnd);
                })->orWhereHas('absenKeluar', function ($qOutSingle) use ($fromStart, $toEnd) {
                    $qOutSingle->where('is_auto_closed', false);
                    if ($fromStart) $qOutSingle->where('time_attendance', '>=', $fromStart);
                    if ($toEnd)     $qOutSingle->where('time_attendance', '<=', $toEnd);
                });
            });
        }

        $jenis = $request->input('jenis', 'all');
        if ($jenis === 'hadir') {
            $query->whereNotNull('daily_attendance.id_attendance_in');
        } elseif ($jenis === 'time_off') {
            $query->whereNull('daily_attendance.id_attendance_in')
                ->where(function ($q) {
                    $q->where('daily_attendance.desc', 'LIKE', '%[Time Off:%')
                        ->orWhereNotNull('daily_attendance.user_id');
                });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn($q0) => $q0->where('nip', 'LIKE', "%{$search}%")->orWhere('name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('absenMasuk.user', fn($q2) => $q2->where('nip', 'LIKE', "%{$search}%")->orWhere('name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('absenKeluar.user', fn($q2) => $q2->where('nip', 'LIKE', "%{$search}%")->orWhere('name', 'LIKE', "%{$search}%"));
            });
        }

        $inCountsSub = DB::table('attendance_in')
            ->selectRaw('daily_attendance_id, COUNT(*) as cnt')
            ->whereNotNull('daily_attendance_id')
            ->groupBy('daily_attendance_id');

        $countBaseQuery = (clone $query)
            ->setEagerLoads([])
            ->leftJoinSub($inCountsSub, 'in_cnt', function ($join) {
                $join->on('daily_attendance.id', '=', 'in_cnt.daily_attendance_id');
            });

        $totalSessionRows = (int) ($countBaseQuery->toBase()->selectRaw(
            'SUM(CASE WHEN daily_attendance.id_attendance_in IS NOT NULL AND COALESCE(in_cnt.cnt, 0) > 1 THEN in_cnt.cnt ELSE 1 END) as total_rows'
        )->value('total_rows') ?? 0);

        $sortBy    = $request->input('sort_by', 'nama');
        $sortOrder = $request->input('sort_order', 'asc');

        $query->leftJoin('users as u_direct', 'daily_attendance.user_id', '=', 'u_direct.id')
            ->leftJoin('attendance_in as am', 'daily_attendance.id_attendance_in', '=', 'am.id')
            ->leftJoin('users as u1', 'am.user_id', '=', 'u1.id')
            ->leftJoin('attendance_out as ak', 'daily_attendance.id_attendance_out', '=', 'ak.id')
            ->leftJoin('users as u2', 'ak.user_id', '=', 'u2.id')
            ->select('daily_attendance.*');

        if ($sortBy === 'created_at') {
            $query->orderBy('daily_attendance.created_at', $sortOrder);
        } else {
            $query->orderBy(DB::raw('COALESCE(u_direct.name, u1.name, u2.name)'), $sortOrder)
                ->orderBy('daily_attendance.created_at', 'desc');
        }

        $absensis = $query->paginate(15);
        $absensis->getCollection()->transform(fn($item) => $this->enrichAbsensiRecord($item));
        $sessionRows = $this->buildRekapSessionRows($absensis);

        $divisions = $this->getDivisionOptions();

        $viewPath = ($isManagement && view()->exists('management.absensi.index'))
            ? 'management.absensi.index'
            : 'admin.rekap-absensi.index';

        return view($viewPath, [
            'absensis'         => $absensis,
            'sessionRows'      => $sessionRows,
            'totalSessionRows' => max($totalSessionRows, $sessionRows->count()),
            'from'             => $from,
            'to'               => $to,
            'jenis'            => $jenis,
            'sort_by'          => $sortBy,
            'sort_order'       => $sortOrder,
            'divisions'        => $divisions,
        ]);
    }

    public function show(mixed $id)
    {
        /** @var \App\Models\User $authUser */
        $authUser = Auth::user();
        $isManagement = $authUser->isManagement();

        $absensi = AbsensiHarian::with([
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'absenKeluar.user.employe.division',
            'absenKeluar.user.employe.cabang',
            'absenMasuks',
            'absenKeluars',
            'updatedBy'
        ])->findOrFail($id);

        $this->enrichAbsensiRecord($absensi);

        $user   = $absensi->user;
        $cabang = $user?->employe?->cabang;
        $radius = $cabang?->radius_meter ?? 100;

        $latMasuk = $absensi->absenMasuk?->latitude;
        $lngMasuk = $absensi->absenMasuk?->longitude;
        $absensi->alamat_masuk = $absensi->absenMasuk?->location_name;

        if ($latMasuk && $lngMasuk && $cabang?->latitude && $cabang?->longitude) {
            $distance = $this->reportService->calculateDistance((float)$latMasuk, (float)$lngMasuk, (float)$cabang->latitude, (float)$cabang->longitude);
            if ($distance <= $radius && $cabang?->address) {
                $absensi->alamat_masuk = $cabang->address;
            }
        }
        if (!$absensi->alamat_masuk && $latMasuk && $lngMasuk) {
            $absensi->alamat_masuk = "Lat: {$latMasuk}, Long: {$lngMasuk}";
        }

        if ($absensi->is_active_session || $absensi->is_keluar_auto_closed) {
            $absensi->alamat_keluar = null;
        } else {
            $latKeluar = $absensi->absenKeluar?->latitude;
            $lngKeluar = $absensi->absenKeluar?->longitude;
            $absensi->alamat_keluar = $absensi->absenKeluar?->location_name;

            if ($latKeluar && $lngKeluar && $cabang?->latitude && $cabang?->longitude) {
                $distance = $this->reportService->calculateDistance((float)$latKeluar, (float)$lngKeluar, (float)$cabang->latitude, (float)$cabang->longitude);
                if ($distance <= $radius && $cabang?->address) {
                    $absensi->alamat_keluar = $cabang->address;
                }
            }
            if (!$absensi->alamat_keluar && $latKeluar && $lngKeluar) {
                $absensi->alamat_keluar = "Lat: {$latKeluar}, Long: {$lngKeluar}";
            }
        }

        $viewPath = ($isManagement && view()->exists('management.absensi.show'))
            ? 'management.absensi.show'
            : 'admin.rekap-absensi.show';

        return view($viewPath, compact('absensi'));
    }

    public function destroy(mixed $id)
    {
        $absensi = AbsensiHarian::findOrFail($id);
        $absensi->delete();

        /** @var \App\Models\User $authUser */
        $authUser = Auth::user();

        if ($authUser->isSuperAdmin()) {
            $routePrefix = 'superadmin.';
        } elseif ($authUser->isManagement()) {
            $routePrefix = 'management.';
        } else {
            $routePrefix = 'admin.';
        }

        return redirect()->route($routePrefix . 'absensi.index')->with('success', '✅ Data absensi berhasil dihapus');
    }

    public function export(Request $request)
    {
        try {
            /** @var \App\Models\User $authUser */
            $authUser = Auth::user();
            $isManagement = $authUser->isManagement();

            $tempFile = $this->exportService->generate($authUser, $request->all());

            $roleName = $isManagement ? 'Management' : 'Admin';
            $fileName = 'Absensi_Harian_' . $roleName . '_' . date('Y-m-d_H-i-s') . '.xlsx';

            return response()->download($tempFile, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            return back()->with('error', '❌ Export gagal: ' . $e->getMessage());
        }
    }

    public function downloadFingerSpotTemplate()
    {
        $binary = Excel::raw(new FingerSpotTemplateExport(), \Maatwebsite\Excel\Excel::XLSX);

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Import_FingerSpot.xlsx"',
        ]);
    }

    public function importFingerSpot(Request $request, FingerSpotImportService $importService)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'file.required' => 'Pilih file Excel (.xlsx, .xls, atau .csv) terlebih dahulu.',
            'file.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max'      => 'Ukuran file maksimal 10 MB.',
        ]);

        try {
            $summary = $importService->importFile($request->file('file'));

            /** @var \App\Models\User $authUser */
            $authUser = Auth::user();
            $routePrefix = $authUser->isSuperAdmin() ? 'superadmin.' : 'admin.';

            $msg = "Import Finger Spot selesai: {$summary['success_total']} log berhasil "
                . "({$summary['success_in']} Masuk, {$summary['success_out']} Pulang), "
                . "{$summary['skipped_total']} dilewati, {$summary['failed_count']} gagal.";

            return redirect()
                ->route($routePrefix . 'absensi.index')
                ->with('success', $msg)
                ->with('fingerspot_import_summary', $summary);
        } catch (\Throwable $e) {
            return back()->with('error', 'Import Finger Spot gagal: ' . $e->getMessage());
        }
    }
}

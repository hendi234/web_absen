<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FingerSpotTemplateExport;
use App\Http\Controllers\Controller;
use App\Services\FingerSpotImportService;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\AbsensiHarian;
use App\Models\TimeOffRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Services\AbsensiReportService;
use App\Services\AbsensiExportService;

class RekapAbsensiController extends Controller
{
    protected $reportService;
    protected $exportService;

    public function __construct(
        AbsensiReportService $reportService,
        AbsensiExportService $exportService
    ) {
        $this->reportService = $reportService;
        $this->exportService = $exportService;
    }

    private function getDivisionOptions()
    {
        $candidateTables = ['divisions', 'divisi', 'departments'];

        foreach ($candidateTables as $table) {
            if (Schema::hasTable($table)) {
                $nameCol = Schema::hasColumn($table, 'name')
                    ? 'name'
                    : (Schema::hasColumn($table, 'nama_divisi')
                        ? 'nama_divisi'
                        : (Schema::hasColumn($table, 'nama') ? 'nama' : null));

                if ($nameCol && Schema::hasColumn($table, 'id')) {
                    $rows = DB::table($table)
                        ->selectRaw("id, {$nameCol} as name")
                        ->orderBy($nameCol)
                        ->get();

                    if ($rows->isNotEmpty()) {
                        return $rows;
                    }
                }
            }
        }

        // Fallback: ambil dari relasi division pada data karyawan/absensi
        $fromEmploye = AbsensiHarian::with([
            'user.employe.division',
            'absenMasuk.user.employe.division',
            'absenKeluar.user.employe.division',
        ])
            ->latest('id')
            ->limit(500)
            ->get()
            ->map(function ($item) {
                $u = $item->user ?? $item->absenMasuk?->user ?? $item->absenKeluar?->user;
                return $u?->employe?->division;
            })
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        return $fromEmploye;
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

        $employeId = $user->employe?->id;
        $hasEmployeUserCol = Schema::hasColumn('employes', 'user_id');

        if (!$employeId && !$hasEmployeUserCol) {
            return null;
        }

        $req = TimeOffRequest::with([
            'leaveType',
            'employes',
            'managerApprover',
            'adminApprover',
            'ownerApprover',
        ])
            ->whereDate('start_date', '<=', $tanggalStr)
            ->whereDate('end_date', '>=', $tanggalStr)
            ->whereHas('employes', function ($q) use ($employeId, $hasEmployeUserCol, $user) {
                if ($employeId && $hasEmployeUserCol) {
                    $q->where(function ($sub) use ($employeId, $user) {
                        $sub->where('employes.id', $employeId)
                            ->orWhere('employes.user_id', $user->id);
                    });
                } elseif ($employeId) {
                    $q->where('employes.id', $employeId);
                } else {
                    $q->where('employes.user_id', $user->id);
                }
            })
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

        $item->ket_masuk        = $item->absenMasuk?->desc ?? ($timeOffNote ?? ($item->desc ?? '-'));
        $item->status_terlambat = $isFullDay ? '-' : $this->reportService->getLatenessData($item, $user)['teks'];

        if ($item->absenKeluar?->time_attendance) {
            $item->waktu_keluar = Carbon::parse($item->absenKeluar->time_attendance)->timezone($timezone)->format('H:i:s');
        } elseif ($isFullDay) {
            $item->waktu_keluar = '-';
        } else {
            $item->waktu_keluar = 'Belum absen pulang';
        }

        $item->ket_keluar          = $item->absenKeluar?->desc ?? '-';
        $item->status_pulang_cepat = $isFullDay ? '-' : $this->reportService->getEarlyReturnData($item, $user, $timezone)['teks'];
        $item->durasi_kerja        = $isFullDay ? '-' : $this->reportService->calculateWorkDuration($item, $user, $timezone);

        if ($isFullDay) {
            $item->status_ringkas = $timeOffLabel ?: 'Time Off';
            $item->status_tipe    = 'time_off';
        } elseif ($isPartial) {
            $item->status_ringkas = $timeOffLabel ?: 'Izin';
            $item->status_tipe    = 'izin';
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
        $item->lokasi_keluar = $item->absenKeluar && $item->absenKeluar->latitude && $item->absenKeluar->longitude
            ? "https://www.google.com/maps?q={$item->absenKeluar->latitude},{$item->absenKeluar->longitude}"
            : null;

        $item->foto_masuk  = $item->absenMasuk?->foto ? asset('storage/' . $item->absenMasuk->foto) : null;
        $item->foto_keluar = $item->absenKeluar?->foto ? asset('storage/' . $item->absenKeluar->foto) : null;

        return $item;
    }

    public function index(Request $request)
    {
        /** @var \App\Models\User $authUser */
        $authUser = Auth::user();
        $isManagement = $authUser->id_roles == 3;

        $query = AbsensiHarian::with([
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'absenKeluar.user.employe.division',
            'absenKeluar.user.employe.cabang',
            'updatedBy'
        ]);

        $from = $request->filled('from') ? $request->from : ($isManagement ? null : Carbon::today()->toDateString());
        $to   = $request->filled('to') ? $request->to : ($isManagement ? null : Carbon::today()->toDateString());

        if ($from) $query->whereDate('daily_attendance.tanggal', '>=', $from);
        if ($to)   $query->whereDate('daily_attendance.tanggal', '<=', $to);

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

        $absensis = $query->paginate(10);
        $absensis->getCollection()->transform(fn($item) => $this->enrichAbsensiRecord($item));

        $divisions = $this->getDivisionOptions();

        $viewPath = $isManagement ? 'management.absensi.index' : 'admin.rekap-absensi.index';

        return view($viewPath, [
            'absensis'   => $absensis,
            'from'       => $from,
            'to'         => $to,
            'jenis'      => $jenis,
            'sort_by'    => $sortBy,
            'sort_order' => $sortOrder,
            'divisions'  => $divisions,
        ]);
    }

    public function show(mixed $id)
    {
        /** @var \App\Models\User $authUser */
        $authUser = Auth::user();
        $isManagement = $authUser->id_roles == 3;

        $absensi = AbsensiHarian::with([
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'absenKeluar.user.employe.division',
            'absenKeluar.user.employe.cabang',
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

        $viewPath = $isManagement ? 'management.absensi.show' : 'admin.rekap-absensi.show';

        return view($viewPath, compact('absensi'));
    }

    public function destroy(mixed $id)
    {
        $absensi = AbsensiHarian::findOrFail($id);
        $absensi->delete();

        /** @var \App\Models\User $authUser */
        $authUser = Auth::user();

        if ($authUser->id_roles == 1) {
            $routePrefix = 'superadmin.';
        } elseif ($authUser->id_roles == 3) {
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
            $isManagement = $authUser->id_roles == 3;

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

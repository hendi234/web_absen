<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Models\AbsensiHarian;
use App\Models\AbsenMasuk;
use App\Models\AbsenKeluar;

// Panggil Service
use App\Services\AbsensiReportService;
use App\Services\AttendanceService;
use App\Services\LocationService;
use App\Services\ImageService;
use App\Services\TimeOffService;

// Panggil Class untuk Type Hinting
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AbsensiController extends Controller
{
    const BLOKIR_ABSEN_TENGAH_MALAM = true;

    protected AbsensiReportService $reportService;
    protected AttendanceService $attendanceService;
    protected LocationService $locationService;
    protected ImageService $imageService;
    protected TimeOffService $timeOffService;

    public function __construct(
        AbsensiReportService $reportService,
        AttendanceService $attendanceService,
        LocationService $locationService,
        ImageService $imageService,
        TimeOffService $timeOffService
    ) {
        $this->reportService = $reportService;
        $this->attendanceService = $attendanceService;
        $this->locationService = $locationService;
        $this->imageService = $imageService;
        $this->timeOffService = $timeOffService;
    }

    private function getBranchTimezone(): string
    {
        return Auth::user()->employe?->cabang?->timezone ?? config('app.timezone');
    }

    private function isDivisiLapangan(): bool
    {
        $employe = Auth::user()->employe;
        if (!$employe) return false;
        return (bool) ($employe->division?->is_lapangan ?? false);
    }

    private function getBlockedTimeOffMessage(string|Carbon $date, string $timezone): ?string
    {
        $employe = Auth::user()?->employe;
        $approvedLeave = $this->timeOffService->getApprovedTimeOffForDate($employe, $date, $timezone);

        if ($approvedLeave && $this->timeOffService->isFullDayApprovedTimeOff($approvedLeave)) {
            $label = $approvedLeave->leaveType?->name
                ?? ($approvedLeave->leave_type ? strtoupper((string) $approvedLeave->leave_type) : 'Cuti / Izin');

            $start = Carbon::parse($approvedLeave->start_date, $timezone)->translatedFormat('d M Y');
            $endRaw = $approvedLeave->end_date ?: $approvedLeave->start_date;
            $end = Carbon::parse($endRaw, $timezone)->translatedFormat('d M Y');

            $periode = $start === $end
                ? "tanggal {$start}"
                : "mulai {$start} s.d. {$end}";

            return "Tanggal ini tercatat {$label} yang sudah disetujui ({$periode}), sehingga Anda tidak perlu melakukan absensi.";
        }

        return null;
    }

    public function index(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);

        $isLapangan = $this->isDivisiLapangan();

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        $isSedangBekerja = $session['active_in'] !== null;

        if ($isSedangBekerja) {
            $absenMasukToday = $session['active_in'];
            $absenKeluarToday = null;
            $absensiHarian = $session['daily'];
        } else {
            $absenMasukToday = AbsenMasuk::where('user_id', $user->id)
                ->whereDate('time_attendance', $today)
                ->latest('time_attendance')
                ->first();
            $absenKeluarToday = AbsenKeluar::where('user_id', $user->id)
                ->whereDate('time_attendance', $today)
                ->latest('time_attendance')
                ->first();
            $absensiHarian = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $today)
                ->first();
        }

        if ($absensiHarian) {
            $latenessData = $this->reportService->getLatenessData($absensiHarian, $user);
            $absensiHarian->status_terlambat_teks = $latenessData['teks'];
            $absensiHarian->status_terlambat_boolean = $latenessData['is_terlambat'];

            $earlyReturnData = $this->reportService->getEarlyReturnData($absensiHarian, $user, $timezone);
            $absensiHarian->status_pulang_cepat_teks = $earlyReturnData['teks'];
            $absensiHarian->status_pulang_cepat_boolean = $earlyReturnData['is_pulang_cepat'];

            $absensiHarian->durasi_kerja_teks = $absensiHarian->work_time
                ?: $this->reportService->calculateWorkDuration($absensiHarian, $user, $timezone);
        }

        $historyAbsensi = AbsensiHarian::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereHas('absenMasuk', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
        })
            ->with(['absenMasuk', 'absenKeluar', 'updatedBy', 'user'])
            ->orderBy('tanggal', 'desc')
            ->limit(30)
            ->get();

        $historyAbsensi->transform(function ($item) use ($user, $timezone) {
            $latenessData = $this->reportService->getLatenessData($item, $user);
            $item->status_terlambat_teks = $latenessData['teks'];
            $item->status_terlambat_boolean = $latenessData['is_terlambat'];

            $earlyReturnData = $this->reportService->getEarlyReturnData($item, $user, $timezone);
            $item->status_pulang_cepat_teks = $earlyReturnData['teks'];
            $item->status_pulang_cepat_boolean = $earlyReturnData['is_pulang_cepat'];

            $item->durasi_kerja_teks = $item->work_time
                ?: $this->reportService->calculateWorkDuration($item, $user, $timezone);

            return $item;
        });

        $warningMessage = null;
        if ($session['auto_closed'] && $session['auto_closed_date']) {
            $warningMessage = "Perhatian! Anda belum absen pulang pada "
                . Carbon::parse($session['auto_closed_date'])->translatedFormat('l, d F Y')
                . ". Sistem telah menutup sesi secara otomatis sebagai 'TIDAK ABSEN PULANG'.";
        }

        $approvedLeaveHariIni = $this->timeOffService->getApprovedTimeOffForDate($user->employe, $today, $timezone);
        $isBlockedByTimeOffHariIni = $approvedLeaveHariIni
            ? $this->timeOffService->isFullDayApprovedTimeOff($approvedLeaveHariIni)
            : false;

        return view('shared.absensi.index', compact(
            'absenMasukToday',
            'absenKeluarToday',
            'absensiHarian',
            'historyAbsensi',
            'warningMessage',
            'isSedangBekerja',
            'isLapangan',
            'approvedLeaveHariIni',
            'isBlockedByTimeOffHariIni'
        ));
    }

    public function scan(): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);
        $isLapangan = $this->isDivisiLapangan();

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        if ($session['active_in'] !== null) {
            return redirect()->route('shared.absensi.form-keluar');
        }

        if ($blockedMsg = $this->getBlockedTimeOffMessage($today, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        if ($isLapangan) {
            return redirect()->route('shared.absensi.form-masuk');
        }

        $absenMasukToday = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
        if (!$absenMasukToday) {
            return redirect()->route('shared.absensi.form-masuk');
        }

        return redirect()->route('shared.absensi.index')->with('info', 'Anda sudah menyelesaikan absensi masuk dan pulang hari ini.');
    }

    public function formAbsenMasuk(): View|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);
        $isLapangan = $this->isDivisiLapangan();

        if (!$user->employe?->face_descriptor) {
            return redirect()->route('shared.absensi.index')->with('error', 'Wajah Anda belum terdaftar di sistem. Silakan hubungi Admin/HRD untuk melakukan pendaftaran wajah.');
        }

        if ($blockedMsg = $this->getBlockedTimeOffMessage($today, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        if ($session['auto_closed']) {
            session()->flash('warning', 'Sesi absen sebelumnya belum ditutup dan telah dicatat otomatis oleh sistem.');
        }
        if ($session['active_in'] !== null) {
            return redirect()->route('shared.absensi.index')->with('error', 'Anda masih memiliki sesi absen masuk yang aktif. Silakan absen keluar terlebih dahulu.');
        }

        if (!$isLapangan) {
            $sudahAbsenMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->exists();
            if ($sudahAbsenMasuk) {
                return redirect()->route('shared.absensi.index')->with('error', 'Anda sudah melakukan absen masuk hari ini.');
            }

            $shift = $user->employe?->shift;
            if (!$shift) {
                return redirect()->route('shared.absensi.index')->with('error', 'Shift kerja Anda belum diatur. Hubungi Admin/HRD.');
            }

            $hariIni = $now->copy()->locale('id')->dayName;
            $polaKerja = $shift->pola_kerja;

            if (!is_array($polaKerja) || !in_array($hariIni, $polaKerja)) {
                return redirect()->route('shared.absensi.index')->with('error', "Hari ini ($hariIni) bukan jadwal kerja Anda.");
            }

            if (self::BLOKIR_ABSEN_TENGAH_MALAM && $now->hour >= 0 && $now->hour < 4) {
                return redirect()->route('shared.absensi.index')->with('error', 'Absen masuk tidak diizinkan antara jam 00:00 - 04:00.');
            }
        }

        return view('shared.absensi.absen-masuk');
    }

    public function absenMasuk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude'      => 'required|numeric',
            'longitude'     => 'required|numeric',
            'foto'          => 'required|string',
            'desc'          => 'nullable|string|max:500',
            'location_name' => 'nullable|string|max:500',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->employe?->face_descriptor) {
            return response()->json(['success' => false, 'message' => 'Wajah Anda belum terdaftar di sistem. Hubungi Admin.'], 422);
        }

        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);

        if ($blockedMsg = $this->getBlockedTimeOffMessage($today, $timezone)) {
            return response()->json(['success' => false, 'message' => $blockedMsg], 422);
        }

        $locEval = $this->locationService->evaluateOfficeLocation($user, $validated['latitude'], $validated['longitude']);
        $isOutOfRadius = $locEval['is_out_of_radius'];
        $approvalStatus = $isOutOfRadius ? AttendanceService::APPROVAL_PENDING : AttendanceService::APPROVAL_APPROVED;

        if ($isOutOfRadius && mb_strlen(trim((string) ($validated['desc'] ?? ''))) < 5) {
            $jarakM = round((float) $locEval['distance_meters']);
            $maxM = round((float) $locEval['max_radius']);
            return response()->json([
                'success' => false,
                'message' => "Anda berada di luar radius kantor (Jarak {$jarakM}m / Maks {$maxM}m). Wajib mengisi alasan/keterangan dinas luar (minimal 5 karakter) untuk mengajukan absensi.",
            ], 422);
        }

        $isLapangan = $this->isDivisiLapangan();

        if (!$isLapangan) {
            $sudahMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->exists();
            if ($sudahMasuk) {
                return response()->json(['success' => false, 'message' => 'Anda sudah melakukan absen masuk hari ini.'], 422);
            }
            if (self::BLOKIR_ABSEN_TENGAH_MALAM && $now->hour >= 0 && $now->hour < 4) {
                return response()->json(['success' => false, 'message' => 'Absen masuk tidak diizinkan antara jam 00:00 - 04:00.'], 422);
            }
        }

        $fotoPath = $this->imageService->processBase64Image($validated['foto'], 'masuk', $user->id, $timezone);
        $locationName = $this->resolveLocationName(
            $user,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['location_name'] ?? null
        );

        try {
            $result = $this->attendanceService->recordCheckIn($user, [
                'latitude'         => $validated['latitude'],
                'longitude'        => $validated['longitude'],
                'location_name'    => $locationName,
                'foto'             => $fotoPath,
                'desc'             => $validated['desc'] ?? null,
                'source'           => AttendanceService::SOURCE_WEB_GPS,
                'is_out_of_radius' => $isOutOfRadius,
                'approval_status'  => $approvalStatus,
            ], $now, $timezone);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $msg = $isOutOfRadius
            ? 'Absen masuk di luar radius berhasil dicatat dan menunggu persetujuan Atasan/Admin.'
            : 'Absen masuk berhasil!';

        return response()->json(['success' => true, 'message' => $msg, 'data' => $result['absen_masuk']]);
    }

    public function formAbsenKeluar(): View|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);

        if (!$user->employe?->face_descriptor) {
            return redirect()->route('shared.absensi.index')->with('error', 'Wajah Anda belum terdaftar di sistem. Silakan hubungi Admin/HRD.');
        }

        // Sesi aktif lintas tanggal (shift malam / lapangan) tidak diblokir BLOKIR_ABSEN_TENGAH_MALAM
        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        if ($session['auto_closed']) {
            return redirect()->route('shared.absensi.index')->with('warning', 'Sesi absen masuk sebelumnya telah melewati batas waktu dan ditutup otomatis oleh sistem.');
        }

        $absenMasuk = $session['active_in'];
        if (!$absenMasuk) {
            return redirect()->route('shared.absensi.index')->with('error', 'Anda belum memiliki sesi absen masuk yang aktif.');
        }

        return view('shared.absensi.absen-keluar', compact('absenMasuk'));
    }

    public function absenKeluar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude'      => 'required|numeric',
            'longitude'     => 'required|numeric',
            'foto'          => 'required|string',
            'desc'          => 'nullable|string|max:500',
            'location_name' => 'nullable|string|max:500',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->employe?->face_descriptor) {
            return response()->json(['success' => false, 'message' => 'Wajah Anda belum terdaftar di sistem. Hubungi Admin.'], 422);
        }

        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);

        $locEval = $this->locationService->evaluateOfficeLocation($user, $validated['latitude'], $validated['longitude']);
        $isOutOfRadius = $locEval['is_out_of_radius'];
        $approvalStatus = $isOutOfRadius ? AttendanceService::APPROVAL_PENDING : AttendanceService::APPROVAL_APPROVED;

        if ($isOutOfRadius && mb_strlen(trim((string) ($validated['desc'] ?? ''))) < 5) {
            $jarakM = round((float) $locEval['distance_meters']);
            $maxM = round((float) $locEval['max_radius']);
            return response()->json([
                'success' => false,
                'message' => "Anda berada di luar radius kantor (Jarak {$jarakM}m / Maks {$maxM}m). Wajib mengisi alasan/keterangan dinas luar (minimal 5 karakter) untuk mengajukan absensi pulang.",
            ], 422);
        }

        $fotoPath = $this->imageService->processBase64Image($validated['foto'], 'keluar', $user->id, $timezone);
        $locationName = $this->resolveLocationName(
            $user,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['location_name'] ?? null
        );

        try {
            $result = $this->attendanceService->recordCheckOut($user, [
                'latitude'         => $validated['latitude'],
                'longitude'        => $validated['longitude'],
                'location_name'    => $locationName,
                'foto'             => $fotoPath,
                'desc'             => $validated['desc'] ?? null,
                'source'           => AttendanceService::SOURCE_WEB_GPS,
                'is_out_of_radius' => $isOutOfRadius,
                'approval_status'  => $approvalStatus,
            ], $now, $timezone);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $msg = $isOutOfRadius
            ? 'Absen keluar di luar radius berhasil dicatat dan menunggu persetujuan Atasan/Admin.'
            : 'Absen keluar berhasil!';

        return response()->json([
            'success' => true,
            'message' => $msg,
            'data'    => [
                'absen_keluar' => $result['absen_keluar'],
                'durasi_kerja' => $result['durasi_kerja'],
            ],
        ]);
    }

    public function cekStatusAbsen(): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);
        $isLapangan = $this->isDivisiLapangan();

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        $isSedangBekerja = $session['active_in'] !== null;

        if ($isSedangBekerja) {
            $absenMasuk = $session['active_in'];
            $absenKeluar = null;
            $absensiHarian = $session['daily'];
        } else {
            $absenMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->latest('time_attendance')->first();
            $absenKeluar = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $today)->latest('time_attendance')->first();
            $absensiHarian = AbsensiHarian::where('user_id', $user->id)->whereDate('tanggal', $today)->first();
        }

        return response()->json([
            'tipe_karyawan'   => $isLapangan ? 'lapangan' : 'official',
            'has_absen_masuk' => !is_null($absenMasuk),
            'has_absen_keluar' => !is_null($absenKeluar),
            'absen_masuk' => $absenMasuk ? [
                'id' => $absenMasuk->id,
                'time_attendance' => $absenMasuk->time_attendance,
                'latitude' => $absenMasuk->latitude,
                'longitude' => $absenMasuk->longitude,
                'location_name' => $absenMasuk->location_name ?? null,
                'foto' => $absenMasuk->foto,
                'desc' => $absenMasuk->desc,
            ] : null,
            'absen_keluar' => $absenKeluar ? [
                'id' => $absenKeluar->id,
                'time_attendance' => $absenKeluar->time_attendance,
                'latitude' => $absenKeluar->latitude,
                'longitude' => $absenKeluar->longitude,
                'location_name' => $absenKeluar->location_name ?? null,
                'foto' => $absenKeluar->foto,
                'desc' => $absenKeluar->desc,
            ] : null,
            'durasi_kerja' => $absensiHarian ? $absensiHarian->work_time : null,
            'status' => $isSedangBekerja ? 'sedang_bekerja' : ($isLapangan ? 'standby' : ($absenMasuk ? 'selesai' : 'belum_absen')),
        ]);
    }

    public function history(Request $request): View|JsonResponse
    {
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $startDate = $request->get('start_date', Carbon::now($timezone)->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now($timezone)->format('Y-m-d'));

        $history = AbsensiHarian::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereHas('absenMasuk', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
        })->with(['absenMasuk', 'absenKeluar', 'updatedBy', 'user'])->whereBetween('tanggal', [$startDate, $endDate])->orderBy('tanggal', 'desc')->paginate(10);

        $history->getCollection()->transform(function ($item) use ($user, $timezone) {
            $latenessData = $this->reportService->getLatenessData($item, $user);
            $item->status_terlambat_teks = $latenessData['teks'];
            $item->status_terlambat_boolean = $latenessData['is_terlambat'];

            $earlyReturnData = $this->reportService->getEarlyReturnData($item, $user, $timezone);
            $item->status_pulang_cepat_teks = $earlyReturnData['teks'];
            $item->status_pulang_cepat_boolean = $earlyReturnData['is_pulang_cepat'];

            $item->durasi_kerja_teks = $this->reportService->calculateWorkDuration($item, $user, $timezone);

            return $item;
        });

        if ($request->ajax()) return response()->json($history);

        return view('shared.absensi.history', compact('history', 'startDate', 'endDate'));
    }

    public function detail(int $id): View
    {
        $absensi = AbsensiHarian::with(['absenMasuk', 'absenKeluar', 'updatedBy', 'user'])->where(function ($query) {
            $query->where('user_id', Auth::id())
                ->orWhereHas('absenMasuk', function ($q) {
                    $q->where('user_id', Auth::id());
                });
        })->findOrFail($id);

        $user = Auth::user();
        $timezone = $this->getBranchTimezone();

        $latenessData = $this->reportService->getLatenessData($absensi, $user);
        $absensi->status_terlambat_teks = $latenessData['teks'];
        $absensi->status_terlambat_boolean = $latenessData['is_terlambat'];

        $earlyReturnData = $this->reportService->getEarlyReturnData($absensi, $user, $timezone);
        $absensi->status_pulang_cepat_teks = $earlyReturnData['teks'];
        $absensi->status_pulang_cepat_boolean = $earlyReturnData['is_pulang_cepat'];

        $absensi->durasi_kerja_teks = $this->reportService->calculateWorkDuration($absensi, $user, $timezone);

        return view('shared.absensi.detail', compact('absensi'));
    }

    public function export(Request $request): Response
    {
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $startDate = $request->get('start_date', Carbon::now($timezone)->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now($timezone)->format('Y-m-d'));

        $history = AbsensiHarian::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereHas('absenMasuk', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
        })->with(['absenMasuk', 'absenKeluar'])->whereBetween('tanggal', [$startDate, $endDate])->orderBy('tanggal', 'desc')->get();

        $filename = "absensi_history_{$startDate}_to_{$endDate}.csv";
        $handle = fopen('php://temp', 'w+');

        fputcsv($handle, ['Tanggal', 'Jam Masuk', 'Jam Keluar', 'Durasi Kerja', 'Alamat Masuk', 'Alamat Keluar', 'Keterangan Masuk', 'Keterangan Keluar', 'Status']);

        foreach ($history as $item) {
            $durasi = $this->reportService->calculateWorkDuration($item, $user, $timezone);

            fputcsv($handle, [
                $item->tanggal,
                $item->absenMasuk?->time_attendance ? Carbon::parse($item->absenMasuk->time_attendance)->format('H:i:s') : '-',
                $item->absenKeluar?->time_attendance ? Carbon::parse($item->absenKeluar->time_attendance)->format('H:i:s') : '-',
                $durasi,
                $item->absenMasuk?->location_name ?? ($item->absenMasuk?->latitude ? "Lat: {$item->absenMasuk->latitude}, Long: {$item->absenMasuk->longitude}" : '-'),
                $item->absenKeluar?->location_name ?? ($item->absenKeluar?->latitude ? "Lat: {$item->absenKeluar->latitude}, Long: {$item->absenKeluar->longitude}" : '-'),
                $item->absenMasuk?->desc ?? '-',
                $item->absenKeluar?->desc ?? '-',
                $item->status ? 'Sedang Bekerja' : 'Selesai'
            ]);
        }

        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        return response($csvContent, 200)->header('Content-Type', 'text/csv')->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    private function resolveLocationName($user, float $latitude, float $longitude, ?string $clientLocationName): string
    {
        $cabang = $user->employe?->cabang;
        if ($cabang && $cabang->latitude && $cabang->longitude && $cabang->address) {
            $jarak = $this->locationService->calculateDistance($latitude, $longitude, $cabang->latitude, $cabang->longitude);
            if ($jarak <= ($cabang->radius_meter ?? 100)) {
                return $cabang->address;
            }
        }

        if (!empty($clientLocationName)) {
            return trim($clientLocationName);
        }

        $cacheKey = 'geo_addr_' . md5("{$latitude}_{$longitude}");
        $cachedAddress = Cache::get($cacheKey);
        if (!empty($cachedAddress)) {
            return $cachedAddress;
        }

        return "Lat: {$latitude}, Long: {$longitude}";
    }
}

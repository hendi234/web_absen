<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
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

    private function isMultiSessionEmployee(\App\Models\User $user): bool
    {
        return $this->attendanceService->isMultiSessionAllowed($user->employe);
    }

    /**
     * Tahap 2 Validasi Check-In:
     * - Jika shift === null (Tanpa Shift / Jadwal Fleksibel): diizinkan untuk mode single maupun multi tanpa blokir tengah malam.
     * - Jika memiliki shift: validasi pola_kerja mengacu pada hari dari effectiveShiftDate,
     *   blokir 00:00-04:00 hanya berlaku di luar jam aktif shift lintas malam (mode single),
     *   dan terapkan early check-in window 3 jam sebelum jam_masuk pada mode single.
     */
    private function validateShiftAndWorkdayForCheckIn(
        \App\Models\User $user,
        Carbon $now,
        bool $isMultiSession,
        string $timezone,
        string $effectiveShiftDate
    ): ?string {
        $shift = $user->employe?->shift;

        if (!$shift) {
            return null;
        }

        $hariEfektif = Carbon::parse($effectiveShiftDate, $timezone)->locale('id')->dayName;
        $polaKerja = $shift->pola_kerja;

        if (!is_array($polaKerja) || !in_array($hariEfektif, $polaKerja, true)) {
            return "Hari ini ({$hariEfektif}) bukan jadwal kerja Anda.";
        }

        if (!$isMultiSession) {
            $isOvernightTail = $this->attendanceService->isWithinOvernightShiftTail($now, $shift, $timezone);

            if (!$isOvernightTail && self::BLOKIR_ABSEN_TENGAH_MALAM && $now->hour >= 0 && $now->hour < 4) {
                return 'Absen masuk tidak diizinkan antara jam 00:00 - 04:00.';
            }

            if (!$isOvernightTail) {
                $window = $this->attendanceService->getCheckInWindowStatus($now, $shift, $isMultiSession, $timezone, $user);
                if (!$window['is_open']) {
                    return $window['message'];
                }
            }
        }

        return null;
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
        $user->loadMissing(['employe.cabang', 'employe.division', 'employe.shift']);
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);
        $shift = $user->employe?->shift;

        $isLapangan = $this->isMultiSessionEmployee($user);

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        $isSedangBekerja = $session['active_in'] !== null;
        $effectiveShiftDate = $this->attendanceService->resolveEffectiveShiftDate($now, $shift, $user, $timezone);
        $checkInWindowStatus = $this->attendanceService->getCheckInWindowStatus($now, $shift, $isLapangan, $timezone, $user);
        $isCrossDay = false;

        if ($isSedangBekerja) {
            $absenMasukToday = $session['active_in'];
            $absenKeluarToday = null;
            $absensiHarian = $session['daily'];
            $isCrossDay = Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->toDateString() !== $today->toDateString();
        } else {
            $targetDateStr = $checkInWindowStatus['effective_date'] ?? $effectiveShiftDate;
            $targetStart = Carbon::parse($targetDateStr, $timezone)->startOfDay();
            $targetEnd = $today->copy()->endOfDay();

            $absensiHarian = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $targetDateStr)
                ->with(['absenMasuk', 'absenKeluar'])
                ->first();

            if ($absensiHarian) {
                $absenMasukToday = $absensiHarian->absenMasuk;
                $absenKeluarToday = ($absensiHarian->absenKeluar && !($absensiHarian->absenKeluar->is_auto_closed ?? false))
                    ? $absensiHarian->absenKeluar
                    : null;
            } else {
                // Hanya baca AbsenKeluar jika ada AbsenMasuk pada tanggal kerja efektif yang mendahuluinya
                $absenMasukToday = AbsenMasuk::where('user_id', $user->id)
                    ->whereBetween('time_attendance', [$targetStart, $targetEnd])
                    ->latest('time_attendance')
                    ->first();
                $absenKeluarToday = $absenMasukToday
                    ? AbsenKeluar::where('user_id', $user->id)
                        ->where('is_auto_closed', false)
                        ->where('time_attendance', '>=', $absenMasukToday->time_attendance)
                        ->where('time_attendance', '<=', $targetEnd)
                        ->latest('time_attendance')
                        ->first()
                    : null;
            }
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

        $historyAbsensi = AbsensiHarian::where('user_id', $user->id)
            ->with(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars', 'updatedBy', 'user'])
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

            $item->durasi_kerja_teks = (bool) $item->status
                ? ($item->work_time ? "{$item->work_time} (Sesi aktif)" : 'Sedang Bekerja')
                : $this->reportService->calculateWorkDuration($item, $user, $timezone);
            $item->sessions = $this->attendanceService->buildSessionsForDaily(
                $item,
                $timezone,
                $user->employe?->shift,
                $user->employe?->cabang,
                $this->locationService
            );
            $item->session_count = count($item->sessions);

            $item->is_cross_day_out = false;
            $item->keluar_date_label = null;
            if (!(bool) $item->status && $item->absenKeluar && !($item->absenKeluar->is_auto_closed ?? false)) {
                $outCarbon = Carbon::parse($item->absenKeluar->time_attendance)->timezone($timezone);
                $shiftDate = $item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null;
                if ($shiftDate && $outCarbon->format('Y-m-d') !== $shiftDate) {
                    $item->is_cross_day_out = true;
                    $item->keluar_date_label = $outCarbon->locale('id')->translatedFormat('d M');
                }
            }

            return $item;
        });

        $warningMessage = null;
        if ($session['auto_closed'] && $session['auto_closed_date']) {
            $warningMessage = "Perhatian! Anda belum absen pulang pada "
                . Carbon::parse($session['auto_closed_date'])->translatedFormat('l, d F Y')
                . ". Sistem telah menutup sesi secara otomatis sebagai 'TIDAK ABSEN PULANG'.";
        }

        $leaveRefDate = $isSedangBekerja
            ? Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->toDateString()
            : ($checkInWindowStatus['effective_date'] ?? $effectiveShiftDate);
        $approvedLeaveHariIni = $this->timeOffService->getApprovedTimeOffForDate($user->employe, $leaveRefDate, $timezone);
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
            'isCrossDay',
            'effectiveShiftDate',
            'checkInWindowStatus',
            'approvedLeaveHariIni',
            'isBlockedByTimeOffHariIni'
        ));
    }

    public function scan(): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->loadMissing(['employe.cabang', 'employe.division', 'employe.shift']);
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $isMultiSession = $this->isMultiSessionEmployee($user);

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        if ($session['active_in'] !== null) {
            return redirect()->route('shared.absensi.form-keluar');
        }

        $effectiveShiftDate = $this->attendanceService->resolveEffectiveShiftDate($now, $user->employe?->shift, $user, $timezone);

        if ($blockedMsg = $this->getBlockedTimeOffMessage($effectiveShiftDate, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        if ($isMultiSession) {
            return redirect()->route('shared.absensi.form-masuk');
        }

        $sudahMasukEfektif = AbsensiHarian::where('user_id', $user->id)
            ->whereDate('tanggal', $effectiveShiftDate)
            ->whereNotNull('id_attendance_in')
            ->exists();

        if (!$sudahMasukEfektif) {
            return redirect()->route('shared.absensi.form-masuk');
        }

        return redirect()->route('shared.absensi.index')->with('info', 'Anda sudah menyelesaikan absensi masuk dan pulang hari ini.');
    }

    public function formAbsenMasuk(): View|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->loadMissing(['employe.cabang', 'employe.division', 'employe.shift']);
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);
        $isMultiSession = $this->isMultiSessionEmployee($user);

        // 1. Validasi Dasar
        if (!$user->employe?->face_descriptor) {
            return redirect()->route('shared.absensi.index')->with('error', 'Wajah Anda belum terdaftar di sistem. Silakan hubungi Admin/HRD untuk melakukan pendaftaran wajah.');
        }

        // Bersihkan sesi kadaluwarsa terlebih dahulu sebelum menentukan effectiveShiftDate
        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        if ($session['auto_closed']) {
            session()->flash('warning', 'Sesi absen sebelumnya belum ditutup dan telah dicatat otomatis oleh sistem.');
        }

        $effectiveShiftDate = $this->attendanceService->resolveEffectiveShiftDate($now, $user->employe?->shift, $user, $timezone);

        if ($blockedMsg = $this->getBlockedTimeOffMessage($effectiveShiftDate, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        // 2. Validasi Shift, Hari Kerja Efektif, & Early Check-In Window
        if ($shiftError = $this->validateShiftAndWorkdayForCheckIn($user, $now, $isMultiSession, $timezone, $effectiveShiftDate)) {
            return redirect()->route('shared.absensi.index')->with('error', $shiftError);
        }

        // 4. Validasi Batas Sesi Absen
        $hasOpenPreviousSession = false;
        $openPreviousCheckInTime = null;
        if ($session['active_in'] !== null) {
            if (!$isMultiSession) {
                return redirect()->route('shared.absensi.index')->with('error', 'Anda masih memiliki sesi absen masuk yang aktif. Silakan absen keluar terlebih dahulu.');
            }
            $hasOpenPreviousSession = true;
            $openPreviousCheckInTime = Carbon::parse($session['active_in']->time_attendance)
                ->timezone($timezone)
                ->format('H:i');
        }

        if (!$isMultiSession) {
            $sudahAbsenMasuk = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $effectiveShiftDate)
                ->whereNotNull('id_attendance_in')
                ->exists();
            if ($sudahAbsenMasuk) {
                return redirect()->route('shared.absensi.index')->with('error', 'Anda sudah melakukan absen masuk hari ini.');
            }
        }

        $isEffectiveYesterday = ($effectiveShiftDate !== $today->toDateString());
        $effectiveDateFormatted = Carbon::parse($effectiveShiftDate, $timezone)->locale('id')->translatedFormat('l, d F Y');

        return view('shared.absensi.absen-masuk', compact(
            'hasOpenPreviousSession',
            'openPreviousCheckInTime',
            'effectiveShiftDate',
            'isEffectiveYesterday',
            'effectiveDateFormatted'
        ));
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
        $user->loadMissing(['employe.cabang', 'employe.division', 'employe.shift']);

        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $isMultiSession = $this->isMultiSessionEmployee($user);

        // 1. Validasi Dasar
        if (!$user->employe?->face_descriptor) {
            return response()->json(['success' => false, 'message' => 'Wajah Anda belum terdaftar di sistem. Hubungi Admin.'], 422);
        }

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        $effectiveShiftDate = $this->attendanceService->resolveEffectiveShiftDate($now, $user->employe?->shift, $user, $timezone);

        if ($blockedMsg = $this->getBlockedTimeOffMessage($effectiveShiftDate, $timezone)) {
            return response()->json(['success' => false, 'message' => $blockedMsg], 422);
        }

        // 2. Validasi Shift, Hari Kerja Efektif, & Early Check-In Window
        if ($shiftError = $this->validateShiftAndWorkdayForCheckIn($user, $now, $isMultiSession, $timezone, $effectiveShiftDate)) {
            return response()->json(['success' => false, 'message' => $shiftError], 422);
        }

        // 3. Validasi Lokasi GPS (murni mengikuti employes.is_office_bound)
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

        // 4. Validasi Batas Sesi Absen (pra-foto; diverifikasi ulang secara atomik di dalam DB::transaction)
        if ($session['active_in'] !== null && !$isMultiSession) {
            return response()->json([
                'success' => false,
                'message' => 'Anda masih memiliki sesi absen masuk yang aktif. Silakan absen keluar terlebih dahulu.',
            ], 422);
        }

        if (!$isMultiSession) {
            $sudahMasuk = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $effectiveShiftDate)
                ->whereNotNull('id_attendance_in')
                ->exists();
            if ($sudahMasuk) {
                return response()->json(['success' => false, 'message' => 'Anda sudah melakukan absen masuk hari ini.'], 422);
            }
        }

        $fotoPath = null;
        try {
            $fotoPath = $this->imageService->processBase64Image($validated['foto'], 'masuk', $user->id, $timezone);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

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
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
            throw $e;
        }

        $wasAutoClosedPrev = !empty($result['auto_closed_previous']);
        $msg = $isOutOfRadius
            ? 'Absen masuk di luar radius berhasil dicatat dan menunggu persetujuan Atasan/Admin.'
            : ($wasAutoClosedPrev
                ? 'Sesi sebelumnya ditutup otomatis (Lupa Pulang) dan absen masuk baru berhasil dicatat!'
                : 'Absen masuk berhasil!');

        return response()->json([
            'success'              => true,
            'message'              => $msg,
            'auto_closed_previous' => $wasAutoClosedPrev,
            'data'                 => $result['absen_masuk'],
        ]);
    }

    public function formAbsenKeluar(): View|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->loadMissing(['employe.cabang', 'employe.division', 'employe.shift']);
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);

        // 1. Validasi Dasar & Cuti
        if (!$user->employe?->face_descriptor) {
            return redirect()->route('shared.absensi.index')->with('error', 'Wajah Anda belum terdaftar di sistem. Silakan hubungi Admin/HRD.');
        }

        // Sesi aktif lintas tanggal (shift malam / lapangan) tidak diblokir BLOKIR_ABSEN_TENGAH_MALAM
        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        $leaveCheckDate = $session['active_in']
            ? Carbon::parse($session['active_in']->time_attendance)->timezone($timezone)
            : $today;

        if ($blockedMsg = $this->getBlockedTimeOffMessage($leaveCheckDate, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        // 4. Validasi Batas Sesi Absen
        if ($session['auto_closed']) {
            return redirect()->route('shared.absensi.index')->with('warning', 'Sesi absen masuk sebelumnya telah melewati batas waktu dan ditutup otomatis oleh sistem.');
        }

        $absenMasuk = $session['active_in'];
        if (!$absenMasuk) {
            return redirect()->route('shared.absensi.index')->with('error', 'Anda belum memiliki sesi absen masuk yang aktif.');
        }

        $checkInCarbon = Carbon::parse($absenMasuk->time_attendance)->timezone($timezone);
        $isCrossDayCheckOut = ($checkInCarbon->toDateString() !== $today->toDateString());
        $checkInDateFormatted = $checkInCarbon->copy()->locale('id')->translatedFormat('d M Y');

        return view('shared.absensi.absen-keluar', compact('absenMasuk', 'isCrossDayCheckOut', 'checkInDateFormatted'));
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
        $user->loadMissing(['employe.cabang', 'employe.division', 'employe.shift']);

        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);

        // 1. Validasi Dasar & Cuti
        if (!$user->employe?->face_descriptor) {
            return response()->json(['success' => false, 'message' => 'Wajah Anda belum terdaftar di sistem. Hubungi Admin.'], 422);
        }

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        $leaveCheckDate = $session['active_in']
            ? Carbon::parse($session['active_in']->time_attendance)->timezone($timezone)
            : $today;

        if ($blockedMsg = $this->getBlockedTimeOffMessage($leaveCheckDate, $timezone)) {
            return response()->json(['success' => false, 'message' => $blockedMsg], 422);
        }

        // 3. Validasi Lokasi GPS (murni mengikuti employes.is_office_bound)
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

        // 4. Validasi Batas Sesi Absen (pra-foto; diverifikasi ulang secara atomik di dalam DB::transaction)
        if ($session['auto_closed']) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi absen masuk sebelumnya telah melewati batas waktu dan ditutup otomatis oleh sistem.',
            ], 422);
        }

        if (!$session['active_in']) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum memiliki sesi absen masuk yang aktif.',
            ], 422);
        }

        $fotoPath = null;
        try {
            $fotoPath = $this->imageService->processBase64Image($validated['foto'], 'keluar', $user->id, $timezone);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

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
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
            throw $e;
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
        $user->loadMissing(['employe.cabang', 'employe.division', 'employe.shift']);
        $timezone = $this->getBranchTimezone();
        $now = Carbon::now($timezone);
        $today = Carbon::today($timezone);
        $shift = $user->employe?->shift;
        $isLapangan = $this->isMultiSessionEmployee($user);

        $session = $this->attendanceService->resolveActiveSession($user, $now, $timezone);
        $isSedangBekerja = $session['active_in'] !== null;
        $effectiveShiftDate = $this->attendanceService->resolveEffectiveShiftDate($now, $shift, $user, $timezone);
        $checkInWindowStatus = $this->attendanceService->getCheckInWindowStatus($now, $shift, $isLapangan, $timezone, $user);

        if ($isSedangBekerja) {
            $absenMasuk = $session['active_in'];
            $absenKeluar = null;
            $absensiHarian = $session['daily'];
        } else {
            $targetDateStr = $checkInWindowStatus['effective_date'] ?? $effectiveShiftDate;
            $targetStart = Carbon::parse($targetDateStr, $timezone)->startOfDay();
            $targetEnd = $today->copy()->endOfDay();

            $absensiHarian = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $targetDateStr)
                ->with(['absenMasuk', 'absenKeluar'])
                ->first();

            if ($absensiHarian) {
                $absenMasuk = $absensiHarian->absenMasuk;
                $absenKeluar = ($absensiHarian->absenKeluar && !($absensiHarian->absenKeluar->is_auto_closed ?? false))
                    ? $absensiHarian->absenKeluar
                    : null;
            } else {
                $absenMasuk = AbsenMasuk::where('user_id', $user->id)
                    ->whereBetween('time_attendance', [$targetStart, $targetEnd])
                    ->latest('time_attendance')
                    ->first();
                $absenKeluar = $absenMasuk
                    ? AbsenKeluar::where('user_id', $user->id)
                        ->where('is_auto_closed', false)
                        ->where('time_attendance', '>=', $absenMasuk->time_attendance)
                        ->where('time_attendance', '<=', $targetEnd)
                        ->latest('time_attendance')
                        ->first()
                    : null;
            }
        }

        return response()->json([
            'tipe_karyawan'        => $isLapangan ? 'lapangan' : 'official',
            'effective_shift_date' => $checkInWindowStatus['effective_date'] ?? $effectiveShiftDate,
            'checkin_window'       => [
                'is_open'            => $checkInWindowStatus['is_open'],
                'opens_at_formatted' => $checkInWindowStatus['opens_at_formatted'],
                'message'            => $checkInWindowStatus['message'],
            ],
            'has_absen_masuk'  => !is_null($absenMasuk),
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
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->loadMissing(['employe.cabang', 'employe.shift']);
        $timezone = $this->getBranchTimezone();
        $hasShift = $user->employe?->shift !== null;
        $startDate = $request->get('start_date', Carbon::now($timezone)->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now($timezone)->format('Y-m-d'));

        $history = AbsensiHarian::where('user_id', $user->id)
            ->with(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars', 'updatedBy', 'user'])
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->orderBy('tanggal', 'desc')
            ->paginate(10);

        $history->getCollection()->transform(function ($item) use ($user, $timezone, $hasShift) {
            $latenessData = $this->reportService->getLatenessData($item, $user);
            $item->status_terlambat_teks = $hasShift ? $latenessData['teks'] : '-';
            $item->status_terlambat_boolean = $hasShift ? $latenessData['is_terlambat'] : false;

            $earlyReturnData = $this->reportService->getEarlyReturnData($item, $user, $timezone);
            $item->status_pulang_cepat_teks = $hasShift ? $earlyReturnData['teks'] : '-';
            $item->status_pulang_cepat_boolean = $hasShift ? $earlyReturnData['is_pulang_cepat'] : false;

            $isActive = (bool) $item->status;
            $item->durasi_kerja_teks = $isActive
                ? ($item->work_time ? "{$item->work_time} (Sesi aktif)" : 'Sedang Bekerja')
                : $this->reportService->calculateWorkDuration($item, $user, $timezone);
            $item->has_shift = $hasShift;
            $item->sessions = $this->attendanceService->buildSessionsForDaily(
                $item,
                $timezone,
                $user->employe?->shift,
                $user->employe?->cabang,
                $this->locationService
            );
            $item->session_count = count($item->sessions);

            $activeSession = collect($item->sessions)->firstWhere('is_active', true);
            $item->active_session_jam_masuk = $activeSession['jam_masuk_short'] ?? null;

            $item->is_cross_day_out = false;
            $item->keluar_date_label = null;
            if (!$isActive && $item->absenKeluar && !($item->absenKeluar->is_auto_closed ?? false)) {
                $outCarbon = Carbon::parse($item->absenKeluar->time_attendance)->timezone($timezone);
                $shiftDate = $item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null;
                if ($shiftDate && $outCarbon->format('Y-m-d') !== $shiftDate) {
                    $item->is_cross_day_out = true;
                    $item->keluar_date_label = $outCarbon->locale('id')->translatedFormat('d M');
                }
            }

            return $item;
        });

        if ($request->ajax()) return response()->json($history);

        return view('shared.absensi.history', compact('history', 'startDate', 'endDate'));
    }

    public function detail(Request $request, int $id): View
    {
        $absensi = AbsensiHarian::with(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars', 'updatedBy', 'user'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->loadMissing(['employe.cabang', 'employe.shift']);
        $timezone = $this->getBranchTimezone();
        $hasShift = $user->employe?->shift !== null;

        $latenessData = $this->reportService->getLatenessData($absensi, $user);
        $absensi->status_terlambat_teks = $hasShift ? $latenessData['teks'] : '-';
        $absensi->status_terlambat_boolean = $hasShift ? $latenessData['is_terlambat'] : false;

        $earlyReturnData = $this->reportService->getEarlyReturnData($absensi, $user, $timezone);
        $absensi->status_pulang_cepat_teks = $hasShift ? $earlyReturnData['teks'] : '-';
        $absensi->status_pulang_cepat_boolean = $hasShift ? $earlyReturnData['is_pulang_cepat'] : false;

        $isActive = (bool) $absensi->status;
        $absensi->durasi_kerja_teks = $isActive
            ? ($absensi->work_time ? "{$absensi->work_time} (Sesi aktif)" : 'Sedang Bekerja')
            : $this->reportService->calculateWorkDuration($absensi, $user, $timezone);
        $absensi->has_shift = $hasShift;
        $absensi->sessions = $this->attendanceService->buildSessionsForDaily(
            $absensi,
            $timezone,
            $user->employe?->shift,
            $user->employe?->cabang,
            $this->locationService
        );
        $absensi->session_count = count($absensi->sessions);

        $absensi->is_cross_day_out = false;
        $absensi->keluar_date_label = null;
        if (!$isActive && $absensi->absenKeluar && !($absensi->absenKeluar->is_auto_closed ?? false)) {
            $outCarbon = Carbon::parse($absensi->absenKeluar->time_attendance)->timezone($timezone);
            $shiftDate = $absensi->tanggal ? Carbon::parse($absensi->tanggal)->format('Y-m-d') : null;
            if ($shiftDate && $outCarbon->format('Y-m-d') !== $shiftDate) {
                $absensi->is_cross_day_out = true;
                $absensi->keluar_date_label = $outCarbon->locale('id')->translatedFormat('d M');
            }
        }

        if ($request->boolean('modal')) {
            return view('shared.absensi.partials.detail-content', compact('absensi', 'timezone'));
        }

        return view('shared.absensi.detail', compact('absensi', 'timezone'));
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

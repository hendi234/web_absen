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
    protected LocationService $locationService;
    protected ImageService $imageService;
    protected TimeOffService $timeOffService;

    public function __construct(
        AbsensiReportService $reportService,
        LocationService $locationService,
        ImageService $imageService,
        TimeOffService $timeOffService
    ) {
        $this->reportService = $reportService;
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
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $today = Carbon::today($timezone);

        $isLapangan = $this->isDivisiLapangan();

        if ($isLapangan) {
            $lastMasuk = AbsenMasuk::where('user_id', $user->id)->latest('time_attendance')->first();
            $lastKeluar = AbsenKeluar::where('user_id', $user->id)->latest('time_attendance')->first();

            $isSedangBekerja = false;
            if ($lastMasuk && (!$lastKeluar || $lastMasuk->time_attendance > $lastKeluar->time_attendance)) {
                $isSedangBekerja = true;
            }

            if ($isSedangBekerja) {
                $absenMasukToday = $lastMasuk;
                $absenKeluarToday = null;
            } else {
                $absenMasukToday = AbsenMasuk::where('user_id', $user->id)
                    ->whereDate('time_attendance', $today)
                    ->latest('time_attendance')
                    ->first();
                $absenKeluarToday = AbsenKeluar::where('user_id', $user->id)
                    ->whereDate('time_attendance', $today)
                    ->latest('time_attendance')
                    ->first();
            }
        } else {
            $absenMasukToday = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
            $absenKeluarToday = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
            $isSedangBekerja = ($absenMasukToday && !$absenKeluarToday);
        }

        $yesterday = Carbon::yesterday($timezone);
        $absenMasukYesterday = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $yesterday)->first();
        $absenKeluarYesterday = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $yesterday)->first();

        $absensiHarianYesterday = null;
        if ($absenMasukYesterday && !$absenKeluarYesterday) {
            $absensiHarianYesterday = AbsensiHarian::where('id_attendance_in', $absenMasukYesterday->id)->whereDate('tanggal', $yesterday)->first();
            if ($absensiHarianYesterday && $absensiHarianYesterday->status == true) {
                if (!$isLapangan) {
                    $this->autoCloseAbsent($absenMasukYesterday, $absensiHarianYesterday);
                    $absenKeluarYesterday = null;
                }
            }
        }

        $absensiHarian = null;
        if ($absenMasukToday) {
            $absensiHarian = AbsensiHarian::where('id_attendance_in', $absenMasukToday->id)->first();
            if ($absensiHarian) {
                $latenessData = $this->reportService->getLatenessData($absensiHarian, $user);
                $absensiHarian->status_terlambat_teks = $latenessData['teks'];
                $absensiHarian->status_terlambat_boolean = $latenessData['is_terlambat'];

                $earlyReturnData = $this->reportService->getEarlyReturnData($absensiHarian, $user, $timezone);
                $absensiHarian->status_pulang_cepat_teks = $earlyReturnData['teks'];
                $absensiHarian->status_pulang_cepat_boolean = $earlyReturnData['is_pulang_cepat'];

                $absensiHarian->durasi_kerja_teks = $this->reportService->calculateWorkDuration($absensiHarian, $user, $timezone);
            }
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

            $item->durasi_kerja_teks = $this->reportService->calculateWorkDuration($item, $user, $timezone);

            return $item;
        });

        $warningMessage = null;
        if ($absenMasukYesterday && !$absenKeluarYesterday && $absensiHarianYesterday && !$isLapangan) {
            $warningMessage = "Perhatian! Anda belum absen pulang pada " . Carbon::parse($yesterday)->translatedFormat('l, d F Y') . ". Sistem telah mencatat sebagai 'TIDAK ABSEN PULANG'.";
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

    private function autoCloseAbsent(AbsenMasuk $absenMasuk, AbsensiHarian $absensiHarian): void
    {
        try {
            $absensiHarian->update([
                'id_attendance_out' => null,
                'work_time'         => null,
                'desc'              => 'Belum absen pulang - Dicatat otomatis oleh sistem',
                'status'            => false,
            ]);
            Log::info("Auto close untuk user ID: {$absenMasuk->user_id} pada tanggal " . $absensiHarian->tanggal);
        } catch (\Exception $e) {
            Log::error("Gagal auto close absen: " . $e->getMessage());
        }
    }

    public function scan(): RedirectResponse
    {
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $today = Carbon::today($timezone);
        $isLapangan = $this->isDivisiLapangan();

        if ($blockedMsg = $this->getBlockedTimeOffMessage($today, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        if ($isLapangan) {
            $lastMasuk = AbsenMasuk::where('user_id', $user->id)->latest('time_attendance')->first();
            $lastKeluar = AbsenKeluar::where('user_id', $user->id)->latest('time_attendance')->first();
            $isSedangBekerja = ($lastMasuk && (!$lastKeluar || $lastMasuk->time_attendance > $lastKeluar->time_attendance));

            if ($isSedangBekerja) return redirect()->route('shared.absensi.form-keluar');
            return redirect()->route('shared.absensi.form-masuk');
        }

        $absenMasukToday = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
        $absenKeluarToday = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();

        if (!$absenMasukToday) return redirect()->route('shared.absensi.form-masuk');
        if (!$absenKeluarToday) return redirect()->route('shared.absensi.form-keluar');

        return redirect()->route('shared.absensi.index')->with('info', 'Anda sudah menyelesaikan absensi masuk dan pulang hari ini.');
    }

    public function formAbsenMasuk(): View|RedirectResponse
    {
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $today = Carbon::today($timezone);
        $isLapangan = $this->isDivisiLapangan();

        if (!$user->employe?->face_descriptor) {
            return redirect()->route('shared.absensi.index')->with('error', 'Wajah Anda belum terdaftar di sistem. Silakan hubungi Admin/HRD untuk melakukan pendaftaran wajah.');
        }

        if ($blockedMsg = $this->getBlockedTimeOffMessage($today, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        if ($isLapangan) {
            // Karyawan lapangan bebas absen masuk kapan saja
        } else {
            $sudahAbsenMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->exists();
            if ($sudahAbsenMasuk) {
                return redirect()->route('shared.absensi.index')->with('error', 'Anda sudah melakukan absen masuk hari ini.');
            }

            $shift = $user->employe?->shift;
            if (!$shift) {
                return redirect()->route('shared.absensi.index')->with('error', 'Shift kerja Anda belum diatur. Hubungi Admin/HRD.');
            }

            $hariIni = Carbon::now($timezone)->locale('id')->dayName;
            $polaKerja = $shift->pola_kerja;

            if (!is_array($polaKerja) || !in_array($hariIni, $polaKerja)) {
                return redirect()->route('shared.absensi.index')->with('error', "Hari ini ($hariIni) bukan jadwal kerja Anda.");
            }

            $now = Carbon::now($timezone);
            if (self::BLOKIR_ABSEN_TENGAH_MALAM && $now->hour >= 0 && $now->hour < 4) {
                return redirect()->route('shared.absensi.index')->with('error', 'Absen masuk tidak diizinkan antara jam 00:00 - 04:00.');
            }
        }

        $yesterday = Carbon::yesterday($timezone);
        $absenMasukYesterday = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $yesterday)->first();

        if ($absenMasukYesterday && $isLapangan === false) {
            $absensiHarianYesterday = AbsensiHarian::where('id_attendance_in', $absenMasukYesterday->id)->whereDate('tanggal', $yesterday)->first();
            if ($absensiHarianYesterday && $absensiHarianYesterday->status == true) {
                $absenKeluarYesterday = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $yesterday)->exists();
                if (!$absenKeluarYesterday) {
                    $this->autoCloseAbsent($absenMasukYesterday, $absensiHarianYesterday);
                    session()->flash('warning', 'Absen kemarin belum ditutup. Sistem mencatat otomatis sebagai tidak absen pulang.');
                }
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

        $validasiLokasi = $this->locationService->validateOfficeLocation($user, $validated['latitude'], $validated['longitude']);
        if ($validasiLokasi !== true) {
            return response()->json(['success' => false, 'message' => $validasiLokasi], 422);
        }

        $isLapangan = $this->isDivisiLapangan();

        $isTerlambat = false;
        $menitTerlambat = 0;

        if ($isLapangan) {
            // Karyawan lapangan bebas absen masuk kapan saja
        } else {
            $sudahMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->exists();
            if ($sudahMasuk) {
                return response()->json(['success' => false, 'message' => 'Anda sudah melakukan absen masuk hari ini.'], 422);
            }
            if (self::BLOKIR_ABSEN_TENGAH_MALAM && $now->hour >= 0 && $now->hour < 4) {
                return response()->json(['success' => false, 'message' => 'Absen masuk tidak diizinkan antara jam 00:00 - 04:00.'], 422);
            }

            $shift = $user->employe?->shift;
            if ($shift) {
                $jamMasukStandar = Carbon::parse($today->format('Y-m-d') . ' ' . $shift->jam_masuk, $timezone);
                $batasMasuk = $jamMasukStandar->copy()->addMinutes($shift->toleransi_menit ?? 0);

                if ($now->greaterThan($batasMasuk)) {
                    $isTerlambat = true;
                    $menitTerlambat = abs($now->diffInMinutes($jamMasukStandar));
                }
            }
        }

        $fotoPath = $this->imageService->processBase64Image($validated['foto'], 'masuk', $user->id, $timezone);
        $cabangId = $user->employe?->cabang_id;

        $locationName = $this->resolveLocationName(
            $user,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['location_name'] ?? null
        );

        $absenMasuk = AbsenMasuk::withoutEvents(function () use ($user, $cabangId, $validated, $locationName, $fotoPath, $now) {
            return AbsenMasuk::create([
                'user_id'         => $user->id,
                'branch_id'       => $cabangId,
                'latitude'        => $validated['latitude'],
                'longitude'       => $validated['longitude'],
                'location_name'   => $locationName,
                'foto'            => $fotoPath,
                'desc'            => $validated['desc'] ?? null,
                'time_attendance' => $now,
            ]);
        });

        AbsensiHarian::updateOrCreate(
            [
                'user_id' => $user->id,
                'tanggal' => $today->format('Y-m-d'),
            ],
            [
                'id_attendance_in'   => $absenMasuk->id,
                'branch_id'          => $cabangId,
                'status'             => true,
                'desc'               => $validated['desc'] ?? null,
                'is_terlambat'       => $isTerlambat,
                'menit_terlambat'    => $menitTerlambat,
            ]
        );

        return response()->json(['success' => true, 'message' => 'Absen masuk berhasil!', 'data' => $absenMasuk]);
    }

    public function formAbsenKeluar(): View|RedirectResponse
    {
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $today = Carbon::today($timezone);
        $isLapangan = $this->isDivisiLapangan();
        $now = Carbon::now($timezone);

        if (!$user->employe?->face_descriptor) {
            return redirect()->route('shared.absensi.index')->with('error', 'Wajah Anda belum terdaftar di sistem. Silakan hubungi Admin/HRD.');
        }

        if ($blockedMsg = $this->getBlockedTimeOffMessage($today, $timezone)) {
            return redirect()->route('shared.absensi.index')->with('error', $blockedMsg);
        }

        if ($isLapangan) {
            $lastMasuk = AbsenMasuk::where('user_id', $user->id)->latest('time_attendance')->first();
            $lastKeluar = AbsenKeluar::where('user_id', $user->id)->latest('time_attendance')->first();
            if (!$lastMasuk) return redirect()->route('shared.absensi.index')->with('error', 'Anda belum melakukan absen masuk.');
            if ($lastKeluar && $lastKeluar->time_attendance >= $lastMasuk->time_attendance) return redirect()->route('shared.absensi.index')->with('error', 'Anda sudah absen keluar untuk sesi ini.');
            $absenMasuk = $lastMasuk;
        } else {
            $absenMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
            $sudahAbsenKeluar = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $today)->exists();

            if (!$absenMasuk) return redirect()->route('shared.absensi.index')->with('error', 'Anda belum melakukan absen masuk hari ini.');
            if ($sudahAbsenKeluar) return redirect()->route('shared.absensi.index')->with('error', 'Anda sudah melakukan absen keluar hari ini.');
            if (self::BLOKIR_ABSEN_TENGAH_MALAM && $now->hour >= 0 && $now->hour < 4) {
                return redirect()->route('shared.absensi.index')->with('warning', 'Sudah melewati tengah malam. Absen pulang tidak diizinkan pada jam ini.');
            }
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

        $validasiLokasi = $this->locationService->validateOfficeLocation($user, $validated['latitude'], $validated['longitude']);
        if ($validasiLokasi !== true) {
            return response()->json(['success' => false, 'message' => $validasiLokasi], 422);
        }

        $isLapangan = $this->isDivisiLapangan();

        if ($isLapangan) {
            $absenMasuk = AbsenMasuk::where('user_id', $user->id)->latest('time_attendance')->first();
            $lastKeluar = AbsenKeluar::where('user_id', $user->id)->latest('time_attendance')->first();
            if (!$absenMasuk) return response()->json(['success' => false, 'message' => 'Anda belum melakukan absen masuk.'], 422);
            if ($lastKeluar && $lastKeluar->time_attendance >= $absenMasuk->time_attendance) return response()->json(['success' => false, 'message' => 'Anda sudah absen keluar untuk sesi ini.'], 422);
        } else {
            $absenMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
            $sudahKeluar = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $today)->exists();

            if (!$absenMasuk) return response()->json(['success' => false, 'message' => 'Anda belum melakukan absen masuk hari ini.'], 422);
            if ($sudahKeluar) return response()->json(['success' => false, 'message' => 'Anda sudah melakukan absen keluar hari ini.'], 422);
            if (self::BLOKIR_ABSEN_TENGAH_MALAM && $now->hour >= 0 && $now->hour < 4) {
                return response()->json(['success' => false, 'message' => 'Absen pulang tidak diizinkan antara jam 00:00 - 04:00.'], 422);
            }
        }

        $isPulangCepat = false;
        $menitPulangCepat = 0;

        if (!$isLapangan) {
            $shift = $user->employe?->shift;
            if ($shift && $shift->jam_pulang) {
                $jamPulangStandar = Carbon::parse($today->format('Y-m-d') . ' ' . $shift->jam_pulang, $timezone);
                $jamMasukStandar = Carbon::parse($today->format('Y-m-d') . ' ' . $shift->jam_masuk, $timezone);

                if ($jamPulangStandar->lt($jamMasukStandar)) {
                    $jamPulangStandar->addDay();
                }

                if ($now->lessThan($jamPulangStandar)) {
                    $isPulangCepat = true;
                    $menitPulangCepat = abs($now->diffInMinutes($jamPulangStandar));
                }
            }
        }

        $fotoPath = $this->imageService->processBase64Image($validated['foto'], 'keluar', $user->id, $timezone);
        $cabangId = $user->employe?->cabang_id;

        $locationName = $this->resolveLocationName(
            $user,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['location_name'] ?? null
        );

        $absenKeluar = AbsenKeluar::withoutEvents(function () use ($user, $cabangId, $validated, $locationName, $fotoPath, $now) {
            return AbsenKeluar::create([
                'user_id'         => $user->id,
                'branch_id'       => $cabangId,
                'latitude'        => $validated['latitude'],
                'longitude'       => $validated['longitude'],
                'location_name'   => $locationName,
                'foto'            => $fotoPath,
                'desc'            => $validated['desc'] ?? null,
                'time_attendance' => $now,
            ]);
        });

        $absensiHarian = AbsensiHarian::where('id_attendance_in', $absenMasuk->id)->first();
        $durasiFormat = '00:00:00';

        if ($absensiHarian) {
            $absensiHarian->id_attendance_out = $absenKeluar->id;
            $absensiHarian->desc = $validated['desc'] ?? $absensiHarian->desc;
            $absensiHarian->status = false;
            $absensiHarian->is_pulang_cepat = $isPulangCepat;
            $absensiHarian->menit_pulang_cepat = $menitPulangCepat;

            $durasiFormat = $this->reportService->calculateWorkDuration($absensiHarian, $user, $timezone);
            $absensiHarian->work_time = $durasiFormat;

            $absensiHarian->save();
        }

        return response()->json(['success' => true, 'message' => 'Absen keluar berhasil!', 'data' => ['absen_keluar' => $absenKeluar, 'durasi_kerja' => $durasiFormat]]);
    }

    public function cekStatusAbsen(): JsonResponse
    {
        $user = Auth::user();
        $timezone = $this->getBranchTimezone();
        $today = Carbon::today($timezone);
        $isLapangan = $this->isDivisiLapangan();

        if ($isLapangan) {
            $lastMasuk = AbsenMasuk::where('user_id', $user->id)->latest('time_attendance')->first();
            $lastKeluar = AbsenKeluar::where('user_id', $user->id)->latest('time_attendance')->first();
            $isSedangBekerja = ($lastMasuk && (!$lastKeluar || $lastMasuk->time_attendance > $lastKeluar->time_attendance));
            $absenMasuk = $lastMasuk;
            $absenKeluar = $isSedangBekerja ? null : $lastKeluar;
        } else {
            $absenMasuk = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
            $absenKeluar = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $today)->first();
            $isSedangBekerja = ($absenMasuk && !$absenKeluar);
        }

        $absensiHarian = null;
        if ($absenMasuk) {
            $absensiHarian = AbsensiHarian::where('id_attendance_in', $absenMasuk->id)->first();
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

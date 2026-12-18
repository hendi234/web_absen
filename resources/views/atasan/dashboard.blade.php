@extends('layouts.app')

@section('title', 'Dashboard Atasan')

@section('content')

@php
$user = auth()->user();
$employe = $user?->employe;
$shift = $shift ?? $employe?->shift ?? null;
$timezone = $employe?->cabang?->timezone ?? ($timezone ?? config('app.timezone'));
$today = \Carbon\Carbon::today($timezone);
$totalHadir = $totalHadirBulanIni ?? 0;

$hasShift = !empty($shift) || !empty($employe?->shift_id) || !empty($employe?->shift);
$isLapangan = (bool) ($isLapangan ?? app(\App\Services\AttendanceService::class)->isMultiSessionAllowed($employe));
$isDivisiLapangan = (bool) ($employe?->division?->is_lapangan ?? false);
$atasanIsOor = (bool) ($todayIsOutOfRadius ?? ($todayAbsensi->is_out_of_radius ?? false));
$atasanApprovalStatus = $todayApprovalStatus ?? ($todayAbsensi->approval_status ?? null);
$atasanIsCrossDay = (bool) ($isCrossDay ?? false);

$displayMasuk = $absenMasukToday ?? $lastSessionMasuk ?? null;
$displayKeluar = $absenKeluarToday ?? $lastSessionKeluar ?? null;
$clockIn = $displayMasuk
? \Carbon\Carbon::parse($displayMasuk->time_attendance)->timezone($timezone)->format('H:i')
: '--:--';
$clockOut = $displayKeluar
? \Carbon\Carbon::parse($displayKeluar->time_attendance)->timezone($timezone)->format('H:i')
: '--:--';

$serverTimeIso = \Carbon\Carbon::now($timezone)->toIso8601String();
$chartJson = json_encode(
$chartData ?? ['labels' => [], 'data' => [], 'totals' => []],
JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
$selfChartJson = json_encode(
$selfChartData ?? ['labels' => [], 'data' => [], 'totals' => []],
JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

$menuCutiIzinUrl = $cutiIzinUrl ?? (
\Illuminate\Support\Facades\Route::has('shared.time-off.index')
? route('shared.time-off.index')
: route('shared.request.index', ['type' => 'cuti-izin'])
);

$menuLemburUrl = $lemburUrl ?? (
\Illuminate\Support\Facades\Route::has('shared.overtime.index')
? route('shared.overtime.index')
: (
\Illuminate\Support\Facades\Route::has('shared.lembur.index')
? route('shared.lembur.index')
: route('shared.request.index', ['type' => 'lembur'])
)
);

$menuKlaimUrl = \Illuminate\Support\Facades\Route::has('shared.reimbursement.index')
? route('shared.reimbursement.index')
: route('shared.request.index');

$menuKasbonUrl = \Illuminate\Support\Facades\Route::has('shared.kasbon.index')
? route('shared.kasbon.index')
: route('shared.request.index');

$menuSlipGajiUrl = \Illuminate\Support\Facades\Route::has('shared.slip-gaji.index')
? route('shared.slip-gaji.index')
: route('profile.index');

$approvalRoute = \Illuminate\Support\Facades\Route::has('atasan.time-off-approval.index')
? route('atasan.time-off-approval.index')
: (
\Illuminate\Support\Facades\Route::has('atasan.approval.index')
? route('atasan.approval.index')
: route('shared.request.index')
);

$approveTimeOffUrl = \Illuminate\Support\Facades\Route::has('atasan.time-off-approval.index')
? route('atasan.time-off-approval.index')
: (
\Illuminate\Support\Facades\Route::has('atasan.approve-time-off.index')
? route('atasan.approve-time-off.index')
: $approvalRoute
);

$approveLemburUrl = \Illuminate\Support\Facades\Route::has('atasan.lembur-approval.index')
? route('atasan.lembur-approval.index')
: (
\Illuminate\Support\Facades\Route::has('atasan.overtime-approval.index')
? route('atasan.overtime-approval.index')
: (
\Illuminate\Support\Facades\Route::has('atasan.approve-lembur.index')
? route('atasan.approve-lembur.index')
: $approvalRoute
)
);

$formatDurasiMenit = function ($menit) {
$totalMenit = abs((int) $menit);
$jam = floor($totalMenit / 60);
$sisaMenit = $totalMenit % 60;
return $jam > 0 ? "{$jam}j {$sisaMenit}m" : "{$sisaMenit}m";
};

$statusTerlambatHariIni = ($isTerlambatHariIni ?? false)
|| ((bool) ($todayAbsensi->is_terlambat ?? false))
|| ((int) ($todayAbsensi->menit_terlambat ?? 0) > 0);

$durasiTerlambatHariIni = $formatDurasiMenit(
($menitTerlambatHariIni ?? 0) > 0
? $menitTerlambatHariIni
: ($todayAbsensi->menit_terlambat ?? 0)
);

$filterPresensiCollection = function ($collection) use ($timezone, $today) {
return collect($collection ?? [])->filter(function ($absen) use ($timezone, $today) {
$rowTanggal = $absen->tanggal ?? $absen->date ?? $absen->created_at ?? null;
$rowCarbon = $rowTanggal ? \Carbon\Carbon::parse($rowTanggal)->timezone($timezone) : null;
$rowMasukTime = $absen->absenMasuk?->time_attendance ?? $absen->jam_masuk ?? null;
$rowKeluarTime = $absen->absenKeluar?->time_attendance ?? $absen->jam_pulang ?? null;
$rowStatusRaw = strtolower(trim((string) ($absen->status ?? '')));
$hasLeaveLabel = !empty($absen->leave_label ?? null);
$hasOvertimeMarker = (bool) ($absen->is_lembur ?? false)
|| !empty($absen->lembur_id ?? null)
|| !empty($absen->overtime_id ?? null)
|| str_contains($rowStatusRaw, 'lembur');

$hasAttendanceRecord = !empty($rowMasukTime)
|| !empty($rowKeluarTime)
|| $hasLeaveLabel
|| $hasOvertimeMarker
|| in_array($rowStatusRaw, ['hadir', 'terlambat', 'pulang cepat', 'selesai', 'belum pulang', 'cuti', 'izin', 'sakit',
'lembur'], true)
|| str_contains($rowStatusRaw, 'cuti')
|| str_contains($rowStatusRaw, 'izin');

$isFutureDate = $rowCarbon ? $rowCarbon->copy()->startOfDay()->gt($today->copy()->startOfDay()) : false;

return $hasAttendanceRecord && !$isFutureDate;
})->values();
};

$presensiRows = $filterPresensiCollection($historyAbsensi ?? ($recentAttendances ?? []));
$selfPresensiRows = $filterPresensiCollection($selfHistoryAbsensi ?? []);

$availableYears = $presensiRows
->concat($selfPresensiRows)
->map(function ($row) use ($timezone) {
$tgl = $row->tanggal ?? $row->date ?? $row->created_at ?? null;
return $tgl ? \Carbon\Carbon::parse($tgl)->timezone($timezone)->year : null;
})
->filter()
->push((int) now($timezone)->year)
->unique()
->sortDesc()
->values();
@endphp

<div id="atasan-dashboard-root" data-chart="{{ $chartJson }}" data-self-chart="{{ $selfChartJson }}">

    {{-- Toast Notification Modern (Kompak di HP, aman dari notch, & dukung Dark Mode) --}}
    <div id="dashboardToast"
        class="fixed top-[max(12px,env(safe-area-inset-top))] inset-x-3 sm:inset-x-auto sm:top-5 sm:right-5 z-[100000] hidden sm:max-w-sm items-center gap-2.5 px-3 py-2.5 sm:px-3.5 sm:py-3 rounded-xl sm:rounded-2xl shadow-lg border transition-opacity duration-200"
        role="status" aria-live="polite">
        <span id="dashboardToastIcon" class="material-symbols-outlined text-[18px] sm:text-xl shrink-0">check_circle</span>
        <p id="dashboardToastMessage" class="flex-1 min-w-0 text-xs sm:text-[13px] font-semibold leading-snug break-words"></p>
        <button type="button" onclick="document.getElementById('dashboardToast')?.classList.add('hidden'); document.getElementById('dashboardToast')?.classList.remove('flex');"
            class="shrink-0 p-0.5 rounded-lg opacity-70 hover:opacity-100 transition-opacity cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>

    {{-- ============================================================== --}}
    {{-- MOBILE (< md) — MENU UTAMA SEPERTI KARYAWAN + FULL MENU LAIN --}}
    {{-- ============================================================== --}}
    <div class="md:hidden -mx-3 -mt-3 pb-6 relative bg-slate-50 text-slate-800">

        {{-- Bagian Atas: Background Hijau Solid --}}
        <div
            class="bg-[#0F6A3A] text-white rounded-b-[2rem] pt-5 {{ $isDivisiLapangan ? 'pb-5' : 'pb-6' }} px-4 shadow-lg relative z-10 isolate"
            style="background-color: #0F6A3A;">

            {{-- Header Bar: Logo App & User Profile --}}
            <div class="flex justify-between items-center {{ $isDivisiLapangan ? '' : 'mb-4' }}">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center p-1 shadow-sm shrink-0">
                        <img src="{{ asset('images/LOGO_A.png') }}" alt="Logo PT" class="w-full h-full object-contain"
                            loading="eager" decoding="async" width="32" height="32">
                    </div>
                    <h1 class="text-[9px] font-bold text-white tracking-wide leading-tight">PT ARTHUR
                        TEKNIK<br>INDOPRIMA</h1>
                </div>

                <div class="flex items-center gap-2">
                    <div class="text-right">
                        <h2
                            class="text-[10px] font-bold text-white leading-tight uppercase tracking-wider drop-shadow-sm">
                            {{ strtoupper(explode(' ', $user->name ?? 'ATASAN')[0]) }}
                        </h2>
                        <p class="text-[9px] text-white/80 font-medium mt-0.5">
                            {{ $employe?->position && $employe->position !== '-' ? $employe->position
                            : 'Atasan' }}
                        </p>
                    </div>
                    <div
                        class="w-10 h-10 rounded-full bg-white/20 border border-white flex items-center justify-center overflow-hidden shadow-md shrink-0">
                        @if($user && $user->avatar_url)
                        <img class="w-full h-full object-cover"
                            src="{{ asset('storage/karyawan/' . $user->avatar_url) }}" alt="{{ $user->name }}"
                            loading="lazy" decoding="async" width="40" height="40"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        <span class="material-symbols-outlined text-[24px] text-white"
                            style="display: none;">person</span>
                        @else
                        <span class="material-symbols-outlined text-[24px] text-white">person</span>
                        @endif
                    </div>
                </div>
            </div>

            @if(!$isDivisiLapangan)
            {{-- Kartu Absen Hari Ini — Tampil untuk Atasan non-Divisi Lapangan --}}
            <div class="bg-white rounded-2xl shadow-lg text-center text-slate-800 overflow-hidden">
                <div class="p-5 pb-4">
                    <div class="flex flex-wrap justify-center gap-1.5 mb-2">
                        @if($shift)
                            @php
                                $isAtasanShiftCrossDay = \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i:s') < \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i:s');
                            @endphp
                            <span
                                class="px-2.5 py-1 bg-emerald-50 text-[#0F6A3A] text-[10px] font-bold rounded-lg border border-emerald-200/80">
                                Shift: {{ $shift->nama_shift }} ({{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')
                                }} -
                                {{ \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') }})
                            </span>
                            @if($isAtasanShiftCrossDay)
                            <span class="px-2 py-1 bg-indigo-50 text-indigo-700 text-[10px] font-bold rounded-lg border border-indigo-200/80">
                                Lintas Hari
                            </span>
                            @endif
                        @else
                            <span
                                class="px-2.5 py-1 bg-sky-50 text-sky-800 text-[10px] font-bold rounded-lg border border-sky-200/80">
                                Jadwal Fleksibel (Tanpa Shift)
                            </span>
                        @endif
                    </div>

                    @if($atasanIsCrossDay && ($isSedangBekerja ?? false) && ($absenMasukToday ?? null))
                    <h3 class="text-[15px] font-bold text-slate-800">Absen Berjalan (Lintas Hari)</h3>
                    <div class="mt-1.5 mb-2 mx-auto inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[10.5px] font-bold">
                        <span class="material-symbols-outlined text-[13px]">nightlight</span>
                        <span>Sesi aktif sejak kemarin ({{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->locale('id')->translatedFormat('d M • H:i') }})</span>
                    </div>
                    @else
                    <h3 class="text-[15px] font-bold text-slate-800 mb-2">Absen Hari Ini</h3>
                    @endif

                    <div class="mb-2 flex flex-wrap items-center justify-center gap-1.5">
                        @if($isPulangCepatHariIni ?? false)
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-lg border border-amber-200 shadow-2xs">
                            <span class="material-symbols-outlined text-[12px]">warning</span>
                            Pulang Cepat
                        </span>
                        @elseif($statusTerlambatHariIni)
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-lg border border-rose-200 shadow-2xs">
                            <span class="material-symbols-outlined text-[12px]">error</span>
                            Terlambat ({{ $durasiTerlambatHariIni }})
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 {{ ($isSedangBekerja ?? false) || ($hasAbsenMasuk ?? false) ? 'bg-emerald-100 text-[#0F6A3A] border-emerald-200' : 'bg-amber-100 text-amber-800 border-amber-200' }} text-[10px] font-bold rounded-lg border shadow-2xs">
                            <span class="material-symbols-outlined text-[12px]">{{ $statusIcon ?? 'info' }}</span>
                            {{ $statusText ?? 'Belum Absen' }}
                        </span>
                        @endif

                        @if($atasanIsOor && $atasanApprovalStatus === 'pending')
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-lg border border-amber-300 shadow-2xs">
                            <span class="material-symbols-outlined text-[12px]">pending_actions</span>
                            Menunggu ACC Luar Radius
                        </span>
                        @elseif($atasanIsOor && $atasanApprovalStatus === 'rejected')
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-lg border border-rose-200 shadow-2xs">
                            <span class="material-symbols-outlined text-[12px]">cancel</span>
                            Luar Radius Ditolak
                        </span>
                        @endif
                    </div>

                    @php
                        $isWorkingHome = (bool) ($isSedangBekerja ?? ((bool) ($hasAbsenMasuk ?? false) && !(bool) ($hasAbsenKeluar ?? false)));
                        $isWindowOpenAtasan = (bool) ($checkInWindowStatus['is_open'] ?? true);
                        $windowOpensAtAtasan = $checkInWindowStatus['opens_at_formatted'] ?? null;
                        $canClockInAtasan = $isLapangan ? true : (!(bool) ($hasAbsenMasuk ?? false) && $isWindowOpenAtasan);
                        $canClockOutAtasan = $isWorkingHome;
                    @endphp
                    <div class="flex items-center justify-between px-1 mt-4">
                        <div class="flex flex-col items-center w-[42%]">
                            <div
                                class="flex items-center justify-center text-slate-800 font-extrabold text-[18px] mb-3 gap-1">
                                <span class="material-symbols-outlined text-[24px] {{ $canClockInAtasan ? 'text-[#0F6A3A]' : 'text-slate-400' }}">login</span>
                                <span
                                    class="text-[10px] font-bold text-[#0F6A3A] bg-emerald-100 px-1.5 py-0.5 rounded-md border border-emerald-200 text-center leading-tight">
                                    {{ $clockIn }}
                                </span>
                            </div>
                            @if($canClockInAtasan)
                            <a href="{{ route('shared.absensi.form-masuk') }}"
                                class="bg-[#0F6A3A] hover:bg-[#0c552e] text-white text-[11px] font-semibold py-2.5 w-full rounded-lg shadow-sm text-center transition-colors duration-150 block">
                                {{ $isLapangan && ($hasAbsenMasuk ?? false) ? 'Sesi Baru' : 'Absen Masuk' }}
                            </a>
                            @elseif(!($hasAbsenMasuk ?? false) && !$isWindowOpenAtasan && $windowOpensAtAtasan)
                            <span
                                class="bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold py-2 px-1.5 w-full rounded-lg text-center block cursor-not-allowed select-none leading-tight">
                                Absen Masuk Dibuka Pukul {{ $windowOpensAtAtasan }}
                            </span>
                            @else
                            <span
                                class="bg-slate-100 text-slate-400 border border-slate-200 text-[11px] font-semibold py-2.5 w-full rounded-lg text-center block cursor-not-allowed select-none">
                                {{ ($hasAbsenKeluar ?? false) ? 'Selesai' : 'Sudah Masuk' }}
                            </span>
                            @endif
                        </div>

                        <div class="flex gap-1 mb-5">
                            <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                            <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                            <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                        </div>

                        <div class="flex flex-col items-center w-[42%]">
                            <div
                                class="flex items-center justify-center text-slate-800 font-extrabold text-[18px] mb-3 gap-1">
                                <span class="material-symbols-outlined text-[24px] {{ $canClockOutAtasan ? 'text-teal-700' : 'text-slate-400' }}">logout</span>
                                <span
                                    class="text-[10px] font-bold text-teal-800 bg-teal-100 px-1.5 py-0.5 rounded-md border border-teal-200 text-center leading-tight">
                                    {{ $clockOut }}
                                </span>
                            </div>
                            @if($canClockOutAtasan)
                            <a href="{{ route('shared.absensi.form-keluar') }}"
                                class="bg-teal-700 hover:bg-teal-800 text-white text-[11px] font-semibold py-2.5 w-full rounded-lg shadow-sm text-center transition-colors duration-150 block">
                                Absen Pulang
                            </a>
                            @else
                            <span
                                class="bg-slate-100 text-slate-400 border border-slate-200 text-[11px] font-semibold py-2.5 w-full rounded-lg text-center block cursor-not-allowed select-none">
                                {{ ($hasAbsenKeluar ?? false) ? 'Sudah Pulang' : 'Belum Masuk' }}
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-center gap-1 text-[10px] text-white bg-[#0F6A3A] py-2.5">
                    <span class="material-symbols-outlined text-[14px]">history</span>
                    <span>Presensi: {{ $today->translatedFormat('d M Y') }} ({{
                        \Carbon\Carbon::now($timezone)->format('H:i') }})</span>
                </div>
            </div>
            @endif
        </div>

        {{-- Bagian Bawah: Menu Utama & Kabar Pengumuman --}}
        <div class="px-4 pb-2 pt-6 relative z-10">
            {{-- MENU UTAMA --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-4 mb-6">
                <div class="flex items-center justify-between mb-4 px-1">
                    <div class="flex items-center gap-2">
                        <div
                            class="w-7 h-7 rounded-lg bg-[#0F6A3A] text-white flex items-center justify-center shadow-sm">
                            <span class="material-symbols-outlined text-base">grid_view</span>
                        </div>
                        <h2 class="text-sm font-bold text-slate-800">Menu Utama</h2>
                    </div>
                    <span class="text-[10px] font-semibold text-slate-400">Akses Cepat</span>
                </div>

                <div class="grid grid-cols-4 gap-y-3.5 gap-x-1.5 text-center">
                    <a href="{{ route('shared.absensi.index') }}"
                        class="flex flex-col items-center group py-0.5 min-w-0">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-emerald-100/90 border border-emerald-200/80 transition-transform">
                            <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                                <circle cx="18" cy="18" r="14" fill="#0F6A3A" />
                                <path d="m12 18.2 4 4 8.5-8.5" stroke="#ffffff" stroke-width="3.4"
                                    stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Presensi</span>
                    </a>

                    <a href="{{ route('shared.absensi.history') }}"
                        class="flex flex-col items-center group py-0.5 min-w-0">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-lime-100/90 border border-lime-200/80 transition-transform">
                            <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                                <circle cx="18" cy="18" r="14" fill="#65a30d" />
                                <path d="M18 11v7l4.8 2.8" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Riwayat</span>
                    </a>

                    <a href="{{ $menuCutiIzinUrl }}" class="flex flex-col items-center group py-0.5 min-w-0">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-emerald-100/90 border border-emerald-200/80 transition-transform">
                            <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                                <rect x="6" y="7" width="24" height="23" rx="4.5" fill="#0F6A3A" />
                                <path d="M12.5 4.5v4.5M23.5 4.5v4.5M6 14h24" stroke="#ffffff" stroke-width="2.8"
                                    stroke-linecap="round" />
                                <path d="m13 21.5 3 3 7-6.5" stroke="#ffffff" stroke-width="2.8" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Cuti
                            &amp; Izin</span>
                    </a>

                    <a href="{{ $menuLemburUrl }}" class="flex flex-col items-center group py-0.5 min-w-0">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-amber-100/90 border border-amber-200/80 transition-transform">
                            <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                                <circle cx="18" cy="19.5" r="12" fill="#d97706" />
                                <path d="M18 13v6.5l4.5 2.7" stroke="#ffffff" stroke-width="3" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M14.5 5h7" stroke="#b45309" stroke-width="3" stroke-linecap="round" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Lembur</span>
                    </a>

                    <a href="{{ $menuKlaimUrl }}" class="flex flex-col items-center group py-0.5 min-w-0">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-teal-100/90 border border-teal-200/80 transition-transform">
                            <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                                <rect x="6" y="9.5" width="17" height="20" rx="3.5" fill="#99f6e4" stroke="#0f766e"
                                    stroke-width="2.2" />
                                <rect x="12" y="6" width="18" height="20" rx="3.5" fill="#0d9488" />
                                <path d="M16.5 12.5h9M16.5 17.5h6" stroke="#ffffff" stroke-width="2.4"
                                    stroke-linecap="round" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Klaim</span>
                    </a>

                    <a href="{{ $menuKasbonUrl }}" class="flex flex-col items-center group py-0.5 min-w-0">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-amber-100/90 border border-amber-200/80 transition-transform">
                            <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                                <rect x="5" y="9" width="26" height="19" rx="4" fill="#d97706" />
                                <path d="M22.5 16.5h8.5v4.5h-8.5a2.25 2.25 0 0 1 0-4.5Z" fill="#ffffff" />
                                <circle cx="23.5" cy="18.75" r="1.3" fill="#d97706" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Kasbon</span>
                    </a>

                    <a href="{{ $menuSlipGajiUrl }}" class="flex flex-col items-center group py-0.5 min-w-0">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-emerald-100/90 border border-emerald-200/80 transition-transform">
                            <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                                <rect x="7" y="5.5" width="22" height="25" rx="4" fill="#15803d" />
                                <rect x="11.5" y="11" width="13" height="3" rx="1.2" fill="#ffffff" />
                                <rect x="11.5" y="16.5" width="8" height="3" rx="1.2" fill="#ffffff" />
                                <circle cx="18" cy="24.5" r="2.8" fill="#ffffff" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Slip
                            Gaji</span>
                    </a>

                    <button type="button" onclick="openOtherMenusModal()"
                        class="flex flex-col items-center group py-0.5 min-w-0 relative cursor-pointer">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-slate-200/80 border border-slate-300/80 transition-transform">
                            <svg class="w-5 h-5 text-slate-600" viewBox="0 0 28 28" fill="currentColor">
                                <circle cx="8.5" cy="8.5" r="3.6" />
                                <rect x="15.8" y="4.9" width="7.2" height="7.2" rx="2.2" />
                                <rect x="4.9" y="15.8" width="7.2" height="7.2" rx="2.2" />
                                <circle cx="19.5" cy="19.5" r="3.6" />
                            </svg>
                        </div>
                        <span
                            class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Menu
                            Lain</span>
                        @if(isset($pendingCount) && $pendingCount > 0)
                        <span
                            class="absolute -top-0.5 right-1 bg-rose-600 text-white text-[9px] rounded-full min-w-[16px] h-4 px-1 flex items-center justify-center font-bold shadow-2xs">
                            {{ $pendingCount > 9 ? '9+' : $pendingCount }}
                        </span>
                        @endif
                    </button>
                </div>
            </div>

            {{-- Kabar & Pengumuman Perusahaan --}}
            <div class="mt-2 w-full min-w-0 mb-4">
                <div class="flex items-center justify-between gap-3 mb-3 px-1">
                    <h2 class="flex min-w-0 items-center gap-1.5 text-sm font-bold text-slate-800">
                        <span class="material-symbols-outlined text-lg text-[#0F6A3A]">campaign</span>
                        <span class="truncate">Kabar &amp; Pengumuman Perusahaan</span>
                    </h2>
                    <a href="{{ route('shared.pengumuman.index') }}"
                        class="shrink-0 text-xs font-bold text-[#0F6A3A] hover:underline">Lihat Semua &gt;</a>
                </div>

                <div class="relative w-full">
                    <div id="pengumuman-carousel"
                        class="flex w-full snap-x snap-mandatory gap-3 overflow-x-auto pb-3 scrollbar-hide scroll-smooth">
                        @forelse(($pengumuman ?? []) as $item)
                        @php
                        $kategori = strtoupper($item->kategori ?? 'INFO');
                        $warnaBadge = match ($kategori) {
                        'MOTIVASI' => 'bg-amber-600',
                        'PENGUMUMAN' => 'bg-teal-700',
                        default => 'bg-[#0F6A3A]',
                        };
                        $gambarUrl = $item->gambar
                        ? asset('storage/' . ltrim($item->gambar, '/'))
                        : null;
                        @endphp

                        <a href="{{ route('shared.pengumuman.show', $item->id) }}"
                            class="group block w-[88vw] sm:w-[400px] shrink-0 snap-center overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-md transition">
                            <div
                                class="relative h-48 w-full overflow-hidden bg-gradient-to-br from-[#0F6A3A] to-teal-600">
                                @if($gambarUrl)
                                <img src="{{ $gambarUrl }}" alt="{{ $item->judul }}"
                                    class="absolute inset-0 h-full w-full object-cover" loading="lazy"
                                    onerror="this.style.display='none';">
                                @else
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-white">
                                    <span class="material-symbols-outlined text-5xl">campaign</span>
                                    <span class="mt-2 text-xs font-semibold">Informasi Perusahaan</span>
                                </div>
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-black/20">
                                </div>
                                <div class="absolute left-3 top-3">
                                    <span
                                        class="{{ $warnaBadge }} inline-flex rounded-md px-2.5 py-1 text-[10px] font-bold tracking-wide text-white shadow">
                                        {{ $kategori }}
                                    </span>
                                </div>
                                <div class="absolute inset-x-0 bottom-0 p-4">
                                    <h3 class="line-clamp-2 text-base font-bold leading-snug text-white drop-shadow">{{
                                        $item->judul }}</h3>
                                    <div class="mt-2 flex items-center gap-1 text-[11px] text-white/90">
                                        <span class="material-symbols-outlined text-sm">calendar_month</span>
                                        <span>{{ ($item->tanggal_publikasi ?? $item->created_at)?->translatedFormat('d M
                                            Y') ?? 'Informasi terbaru' }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4">
                                <p class="line-clamp-3 text-xs leading-relaxed text-slate-600">{{
                                    \Illuminate\Support\Str::limit(strip_tags($item->isi), 160) }}</p>
                                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                                    <span class="text-[11px] text-slate-400">PT Arthur Teknik Indoprima</span>
                                    <span class="inline-flex items-center gap-1 text-xs font-bold text-[#0F6A3A]">
                                        Baca selengkapnya <span
                                            class="material-symbols-outlined text-base">arrow_forward</span>
                                    </span>
                                </div>
                            </div>
                        </a>
                        @empty
                        <div
                            class="w-full rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center shrink-0">
                            <span class="material-symbols-outlined text-4xl text-slate-400">campaign</span>
                            <p class="mt-2 text-sm font-bold text-slate-700">Belum ada pengumuman</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">Informasi terbaru dari perusahaan
                                akan ditampilkan di sini.</p>
                        </div>
                        @endforelse
                    </div>

                    @if(isset($pengumuman) && count($pengumuman) > 1)
                    <div class="flex justify-center gap-1.5 mt-2" id="pengumuman-dots">
                        @foreach($pengumuman as $index => $item)
                        <button type="button"
                            class="h-1.5 rounded-full transition-colors duration-200 {{ $index === 0 ? 'w-4 bg-[#0F6A3A]' : 'w-1.5 bg-slate-300' }}"
                            data-index="{{ $index }}"></button>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- FULL-SCREEN MENU LAINNYA --}}
        <div id="otherMenusModal"
            class="fixed inset-0 z-[70] hidden flex-col bg-gradient-to-b from-emerald-50/95 via-slate-50 to-slate-100 text-slate-800 overflow-y-auto">
            <div
                class="sticky top-0 z-10 flex items-center justify-between bg-[#0F6A3A] text-white px-4 py-3.5 shadow-md">
                <button type="button" onclick="closeOtherMenusModal()"
                    class="inline-flex items-center gap-1.5 text-sm font-bold text-white hover:text-emerald-100 transition py-1 pr-2 cursor-pointer">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                    <span>Kembali</span>
                </button>

                <h3 class="text-sm font-extrabold tracking-wide">Menu Lainnya</h3>

                <button type="button" onclick="closeOtherMenusModal()"
                    class="inline-flex items-center gap-1 text-xs font-bold text-white hover:bg-white/25 bg-white/15 border border-white/25 px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                    <span>Tutup</span>
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
            </div>

            <div class="p-4 pb-10 space-y-4">
                <div class="bg-white/95 rounded-3xl border border-emerald-100/90 shadow-sm p-4">
                    <div class="flex items-center justify-between mb-4 px-0.5">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-7 h-7 rounded-lg bg-emerald-100 text-[#0F6A3A] flex items-center justify-center">
                                <span class="material-symbols-outlined text-base">apps</span>
                            </div>
                            <span class="text-xs font-extrabold text-slate-700">Fitur Tambahan &amp; Tim</span>
                        </div>
                        <span
                            class="text-[10px] font-semibold text-[#0F6A3A] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200/80">
                            PT Arthur Teknik
                        </span>
                    </div>

                    <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
                        <button type="button" onclick="openMobileTeamAnalyticsModal()"
                            class="flex flex-col items-center py-1 relative group cursor-pointer">
                            <div
                                class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-[#0F6A3A] flex items-center justify-center mb-1.5 transition">
                                <span class="material-symbols-outlined text-2xl">monitoring</span>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Grafik &amp;
                                Tim</span>
                        </button>

                        @if($isOperational ?? false)
                        <a href="{{ $approveTimeOffUrl }}" class="flex flex-col items-center py-1 relative group">
                            <div
                                class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 text-[#0F6A3A] flex items-center justify-center mb-1.5 transition">
                                <span class="material-symbols-outlined text-2xl">event_available</span>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Approve Time
                                Off</span>
                            @if(isset($pendingCount) && $pendingCount > 0)
                            <span
                                class="absolute top-0 right-1 bg-rose-600 text-white text-[9px] rounded-full min-w-[16px] h-4 px-1 flex items-center justify-center font-bold shadow-2xs">
                                {{ $pendingCount > 9 ? '9+' : $pendingCount }}
                            </span>
                            @endif
                        </a>

                        <a href="{{ $approveLemburUrl }}" class="flex flex-col items-center py-1 group">
                            <div
                                class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 text-amber-700 flex items-center justify-center mb-1.5 transition">
                                <span class="material-symbols-outlined text-2xl">more_time</span>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Approve Lembur</span>
                        </a>

                        <div aria-disabled="true" title="Fitur Kehadiran Tim sedang dalam pengembangan"
                            class="flex flex-col items-center py-1 relative opacity-55 cursor-not-allowed select-none">
                            <div
                                class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center mb-1.5">
                                <span class="material-symbols-outlined text-2xl">groups</span>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-500 leading-tight">Kehadiran Tim</span>
                            <span
                                class="mt-0.5 px-1.5 py-0.2 rounded bg-slate-200/80 text-[8.5px] font-bold text-slate-600">Segera</span>
                        </div>
                        @endif

                        <a href="{{ route('profile.index') }}" class="flex flex-col items-center py-1 group">
                            <div
                                class="w-12 h-12 rounded-2xl bg-teal-50 border border-teal-100 text-teal-700 flex items-center justify-center mb-1.5 transition">
                                <span class="material-symbols-outlined text-2xl">person</span>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Profil</span>
                        </a>

                        <a href="{{ route('shared.kalender.index') }}" class="flex flex-col items-center py-1 group">
                            <div
                                class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-700 flex items-center justify-center mb-1.5 transition">
                                <span class="material-symbols-outlined text-2xl">calendar_month</span>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Kalender</span>
                        </a>

                        <a href="{{ route('shared.pengumuman.index') }}" class="flex flex-col items-center py-1 group">
                            <div
                                class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 text-amber-700 flex items-center justify-center mb-1.5 transition">
                                <span class="material-symbols-outlined text-2xl">campaign</span>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Pengumuman</span>
                        </a>
                    </div>
                </div>

                <button type="button" onclick="closeOtherMenusModal()"
                    class="w-full py-3 rounded-2xl bg-white border border-emerald-200/80 text-[#0F6A3A] text-xs font-bold shadow-2xs hover:bg-emerald-50 transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">arrow_back</span>
                    <span>Kembali ke Dashboard</span>
                </button>
            </div>
        </div>

        {{-- FULL-SCREEN GRAFIK & TIM (KHUSUS MOBILE) --}}
        <div id="mobileTeamAnalyticsModal"
            class="fixed inset-0 z-[75] hidden flex-col bg-slate-50 text-slate-800 overflow-y-auto">
            <div
                class="sticky top-0 z-10 flex items-center justify-between bg-[#0F6A3A] text-white px-4 py-3.5 shadow-md">
                <button type="button" onclick="closeMobileTeamAnalyticsModal()"
                    class="inline-flex items-center gap-1.5 text-sm font-bold text-white hover:text-emerald-100 transition py-1 pr-2 cursor-pointer">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                    <span>Kembali</span>
                </button>

                <h3 class="text-sm font-extrabold tracking-wide">Grafik &amp; Tim</h3>

                <button type="button" onclick="closeMobileTeamAnalyticsModal()"
                    class="inline-flex items-center gap-1 text-xs font-bold text-white hover:bg-white/25 bg-white/15 border border-white/25 px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                    <span>Tutup</span>
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
            </div>

            <div class="p-4 pb-10 space-y-4">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
                    <div class="mb-3">
                        <h4 class="font-bold text-sm text-slate-800" id="mobileChartTitle">{{ $chartTitle ?? 'Grafik
                            Performa Tim' }}</h4>
                        <p class="text-slate-500 text-[11px]" id="mobileChartSubtitle">Data anggota divisi Anda</p>
                    </div>

                    <div class="flex bg-slate-100 p-1 rounded-xl mb-3 gap-1">
                        <button type="button" data-filter="attendance" onclick="changeChartFilter('attendance', this)"
                            class="chart-filter-btn flex-1 py-1.5 rounded-lg text-[11px] font-bold {{ ($filterType ?? 'attendance') === 'attendance' ? 'bg-white text-[#0F6A3A] shadow-sm' : 'text-slate-500' }}">Kehadiran</button>
                        <button type="button" data-filter="izin" onclick="changeChartFilter('izin', this)"
                            class="chart-filter-btn flex-1 py-1.5 rounded-lg text-[11px] font-bold {{ ($filterType ?? '') === 'izin' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-500' }}">Izin</button>
                        <button type="button" data-filter="lembur" onclick="changeChartFilter('lembur', this)"
                            class="chart-filter-btn flex-1 py-1.5 rounded-lg text-[11px] font-bold {{ ($filterType ?? '') === 'lembur' ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-500' }}">Lembur</button>
                    </div>

                    <div class="bg-slate-50 rounded-xl p-2.5 space-y-2 mb-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-[10px] text-slate-500 font-semibold block mb-0.5">Dari</label>
                                <input type="date" id="mobileStartDate"
                                    class="w-full px-2 py-1 text-xs border border-slate-200 rounded-lg bg-white">
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-500 font-semibold block mb-0.5">Sampai</label>
                                <input type="date" id="mobileEndDate"
                                    class="w-full px-2 py-1 text-xs border border-slate-200 rounded-lg bg-white">
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="updateMobileChartWithDateRange()"
                                class="flex-1 py-1.5 bg-[#0F6A3A] text-white rounded-lg text-xs font-bold">Tampilkan</button>
                            <button type="button" onclick="resetMobileDateFilter()"
                                class="px-3 py-1.5 bg-slate-500 text-white rounded-lg text-xs font-bold">Reset</button>
                        </div>
                    </div>

                    <div class="h-56 relative">
                        <canvas id="mobileAttendanceChart" class="w-full h-full"></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
                    <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-600 text-lg">assignment_late</span>
                        Paling Sering Izin (Bulan Ini)
                    </h3>
                    <div class="space-y-2.5">
                        @forelse($topIzin ?? [] as $index => $item)
                        <div
                            class="flex items-center justify-between p-3 bg-amber-50/50 rounded-xl border border-amber-100">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="w-6 h-6 rounded-full bg-amber-200 text-amber-900 text-xs font-bold flex items-center justify-center">{{
                                    $index + 1 }}</span>
                                <p class="text-xs font-semibold text-slate-800">{{ $item->employes->name ?? 'Karyawan'
                                    }}</p>
                            </div>
                            <span class="text-xs font-bold text-amber-800 bg-white px-2.5 py-1 rounded-md shadow-2xs">{{
                                (int) $item->total }} Kali</span>
                        </div>
                        @empty
                        <p class="text-xs text-slate-500 text-center py-3">Belum ada data izin yang disetujui bulan ini.
                        </p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
                    <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined text-teal-700 text-lg">timer</span>
                        Paling Sering Lembur (Bulan Ini)
                    </h3>
                    <div class="space-y-2.5">
                        @forelse($topLembur ?? [] as $index => $item)
                        <div
                            class="flex items-center justify-between p-3 bg-teal-50/50 rounded-xl border border-teal-100">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="w-6 h-6 rounded-full bg-teal-200 text-teal-900 text-xs font-bold flex items-center justify-center">{{
                                    $index + 1 }}</span>
                                <p class="text-xs font-semibold text-slate-800">{{ $item->employes->name ?? 'Karyawan'
                                    }}</p>
                            </div>
                            <span class="text-xs font-bold text-teal-800 bg-white px-2.5 py-1 rounded-md shadow-2xs">{{
                                (int) $item->total }} Kali</span>
                        </div>
                        @empty
                        <p class="text-xs text-slate-500 text-center py-3">Belum ada data lembur yang disetujui bulan
                            ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
</div>


{{-- ============================================================== --}}
{{-- TABLET & LAPTOP (>= md) — HIJAU EMERALD SELARAS KARYAWAN --}}
{{-- ============================================================== --}}
<div class="hidden md:block pb-10 text-slate-800" style="content-visibility: auto; contain-intrinsic-size: 600px;">
    <div class="space-y-6 max-w-[1400px] mx-auto px-1 md:px-2">

        {{-- BANNER PERINGATAN REGISTRASI WAJAH (DESKTOP) --}}
        @if($employe && !$employe->face_descriptor)
        <div
            class="p-5 rounded-2xl bg-rose-50 border border-rose-200 flex flex-row items-center justify-between gap-4 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-rose-100 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-rose-600 text-2xl">warning</span>
                </div>
                <div>
                    <p class="font-bold text-base text-rose-900">Registrasi Wajah Diperlukan!</p>
                    <p class="text-sm text-rose-700 mt-0.5">Wajah Anda belum terdaftar. Anda tidak akan bisa
                        melakukan absensi sebelum mendaftarkan wajah.</p>
                </div>
            </div>
            <a href="{{ route('profile.register-face') }}"
                class="px-6 py-2.5 bg-rose-600 text-white text-sm font-bold rounded-xl hover:bg-rose-700 transition shadow-sm whitespace-nowrap shrink-0">
                Daftarkan Wajah
            </a>
        </div>
        @endif

        {{-- HEADER BANNER HIJAU SELARAS KARYAWAN + SWITCHER MODE & SCOPE --}}
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
            </div>
            <div
                class="pointer-events-none absolute right-36 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
            </div>

            <div class="relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                        Selamat Datang, {{ $user->name ?? 'Atasan' }} 👋
                    </h1>
                    <span
                        class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-50 border border-white/20">
                        Dashboard Atasan
                    </span>
                </div>
                <p class="text-xs lg:text-sm text-emerald-50/90 mt-1.5">
                    <span id="live-date-d">{{ $today->translatedFormat('l, d F Y') }}</span>
                    &bull; Pukul <span class="font-bold text-white" id="live-clock-d">{{
                        \Carbon\Carbon::now($timezone)->format('H:i') }}</span>
                </p>

                @if($shift)
                <div
                    class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 bg-white/15 border border-white/20 text-white rounded-xl text-xs font-semibold">
                    <span class="material-symbols-outlined text-sm">schedule</span>
                    Shift Anda: {{ $shift->nama_shift }} ({{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')
                    }} - {{ \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') }})
                </div>
                @endif
            </div>

            <div class="relative z-10 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full xl:w-auto">
                {{-- Switcher Tampilan: Semua | Grafik | Tabel --}}
                <div
                    class="flex items-center bg-black/20 p-1 rounded-xl border border-white/20 shrink-0 justify-center">
                    <button type="button" onclick="switchDashboardView('all')" id="btn-view-all"
                        class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base">dashboard</span>
                        <span>Semua</span>
                    </button>
                    <button type="button" onclick="switchDashboardView('chart')" id="btn-view-chart"
                        class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base">show_chart</span>
                        <span>Grafik</span>
                    </button>
                    <button type="button" onclick="switchDashboardView('table')" id="btn-view-table"
                        class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base">table_chart</span>
                        <span>Tabel</span>
                    </button>
                </div>

                {{-- Switcher Scope Data: Tim | Diri Sendiri --}}
                <div
                    class="flex items-center bg-black/20 p-1 rounded-xl border border-white/20 shrink-0 justify-center">
                    <button type="button" onclick="switchDashboardScope('team')" id="btn-scope-team"
                        class="scope-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base">groups</span>
                        <span>Tim</span>
                    </button>
                    <button type="button" onclick="switchDashboardScope('self')" id="btn-scope-self"
                        class="scope-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base">person</span>
                        <span>Diri Sendiri</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- KARTU ABSEN MASUK, PULANG & HADIR BULAN INI --}}
        @php
            $isWorkingAtasanDesk = (bool) ($isSedangBekerja ?? ((bool) ($hasAbsenMasuk ?? false) && !(bool) ($hasAbsenKeluar ?? false)));
            $isWindowOpenAtasanDesk = (bool) ($checkInWindowStatus['is_open'] ?? true);
            $windowOpensAtAtasanDesk = $checkInWindowStatus['opens_at_formatted'] ?? null;
            $canClockInAtasanDesk = $isLapangan ? true : (!(bool) ($hasAbsenMasuk ?? false) && $isWindowOpenAtasanDesk);
            $canClockOutAtasanDesk = $isWorkingAtasanDesk;
        @endphp
        @if($atasanIsCrossDay && $isWorkingAtasanDesk && ($absenMasukToday ?? null))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900 shadow-2xs">
            <div class="flex items-center gap-2 font-bold">
                <span class="material-symbols-outlined text-amber-600 text-lg">nightlight</span>
                <span>Sesi Aktif Sejak Kemarin ({{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->locale('id')->translatedFormat('d M Y • H:i') }}) — Klik Absen Pulang untuk Menyelesaikan</span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10.5px] font-extrabold">Lintas Hari</span>
        </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 lg:gap-5">
            @if($canClockInAtasanDesk)
            <a href="{{ route('shared.absensi.form-masuk') }}"
                class="group rounded-2xl bg-gradient-to-br from-[#0F6A3A] to-emerald-700 text-white p-5 shadow-md hover:shadow-lg transition-colors duration-150 block relative overflow-hidden">
                <div class="flex items-start justify-between relative z-10">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-100">Absen Masuk</p>
                        <p class="text-2xl lg:text-3xl font-black mt-1">{{ $isLapangan && ($hasAbsenMasuk ?? false) ? 'Sesi Baru' : 'Klik Disini' }}</p>
                        <p class="text-[11px] text-emerald-100/90 mt-1.5">{{ $isLapangan && ($hasAbsenMasuk ?? false) ? 'Mulai sesi lapangan berikutnya' : 'Belum absen masuk' }}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1.5">
                        @if($displayMasuk)
                        <span
                            class="text-[10px] font-bold text-white bg-black/25 px-2 py-1 rounded-md shadow-2xs text-center leading-tight">
                            {{ $clockIn }}
                        </span>
                        @endif
                        <div
                            class="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0 group-hover:bg-white/25 transition-colors">
                            <span class="material-symbols-outlined text-lg">login</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-1 text-[11px] mt-3.5 text-emerald-50 font-medium relative z-10">
                    <span class="material-symbols-outlined text-xs">schedule</span>
                    <span>{{ $isLapangan && ($hasAbsenMasuk ?? false) ? 'Sesi sebelumnya: ' . $clockIn : 'Belum absen' }}</span>
                </div>
            </a>
            @elseif(!($hasAbsenMasuk ?? false) && !$isWindowOpenAtasanDesk && $windowOpensAtAtasanDesk)
            <div
                class="rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-900 p-5 shadow-xs block relative overflow-hidden cursor-not-allowed select-none">
                <div class="flex items-start justify-between relative z-10">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Absen Masuk</p>
                        <p class="text-xl lg:text-2xl font-black text-amber-900 mt-1">Absen Masuk Dibuka Pukul {{ $windowOpensAtAtasanDesk }}</p>
                        <p class="text-[11px] text-amber-700 mt-1.5">Dibuka otomatis 3 jam sebelum jadwal shift dimulai.</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-200 flex items-center justify-center shrink-0 text-amber-700">
                        <span class="material-symbols-outlined text-lg">schedule</span>
                    </div>
                </div>
                <div class="flex items-center gap-1 text-[11px] mt-3.5 text-amber-800 font-semibold relative z-10">
                    <span class="material-symbols-outlined text-xs">info</span>
                    <span>Menunggu jadwal shift berikutnya</span>
                </div>
            </div>
            @else
            <div
                class="rounded-2xl bg-slate-100 border border-slate-200 text-slate-500 p-5 shadow-xs block relative overflow-hidden cursor-not-allowed select-none">
                <div class="flex items-start justify-between relative z-10">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Absen Masuk</p>
                        <p class="text-2xl lg:text-3xl font-black text-slate-600 mt-1">{{ ($hasAbsenKeluar ?? false) ? 'Selesai' : 'Sudah Masuk' }}</p>
                        @if($statusTerlambatHariIni)
                        <p class="text-[11px] font-bold text-rose-600 mt-1.5 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">error</span>
                            Terlambat {{ $durasiTerlambatHariIni }}
                        </p>
                        @else
                        <p class="text-[11px] font-bold text-emerald-700 mt-1.5 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">check_circle</span>
                            Sudah Absen
                        </p>
                        @endif
                        @if($atasanIsOor && $atasanApprovalStatus === 'pending')
                        <span class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 border border-amber-300 text-amber-800 text-[10px] font-bold">
                            <span class="material-symbols-outlined text-[12px]">pending_actions</span>
                            Menunggu ACC Luar Radius
                        </span>
                        @elseif($atasanIsOor && $atasanApprovalStatus === 'rejected')
                        <span class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-100 border border-rose-200 text-rose-700 text-[10px] font-bold">
                            <span class="material-symbols-outlined text-[12px]">cancel</span>
                            Luar Radius Ditolak
                        </span>
                        @endif
                    </div>
                    <div class="flex flex-col items-end gap-1.5">
                        @if($displayMasuk)
                        <span
                            class="text-[10px] font-bold text-emerald-800 bg-emerald-100 border border-emerald-200 px-2 py-1 rounded-md shadow-2xs text-center leading-tight">
                            {{ $clockIn }}
                        </span>
                        @endif
                        <div
                            class="w-10 h-10 rounded-xl bg-slate-200/80 border border-slate-300/60 flex items-center justify-center shrink-0 text-slate-400">
                            <span class="material-symbols-outlined text-lg">login</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-1 text-[11px] mt-3.5 text-slate-500 font-medium relative z-10">
                    <span class="material-symbols-outlined text-xs text-emerald-600">check_circle</span>
                    <span>Sudah absen ({{ $clockIn }})</span>
                </div>
            </div>
            @endif

            @if($canClockOutAtasanDesk)
            <a href="{{ route('shared.absensi.form-keluar') }}"
                class="group rounded-2xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white p-5 shadow-md hover:shadow-lg transition-colors duration-150 block relative overflow-hidden">
                <div class="flex items-start justify-between relative z-10">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-teal-100">Absen Pulang</p>
                        <p class="text-2xl lg:text-3xl font-black mt-1">Klik Disini</p>
                        <p class="text-[11px] text-teal-50/90 mt-1.5">{{ $atasanIsCrossDay ? 'Sesi shift berjalan (lintas hari)' : 'Sesi aktif — klik untuk absen pulang' }}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1.5">
                        <div
                            class="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0 group-hover:bg-white/25 transition-colors">
                            <span class="material-symbols-outlined text-lg">logout</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-1 text-[11px] mt-3.5 text-teal-50 font-medium relative z-10">
                    <span class="material-symbols-outlined text-xs">schedule</span>
                    <span>Masuk pukul {{ $clockIn }}</span>
                </div>
            </a>
            @else
            <div
                class="rounded-2xl bg-slate-100 border border-slate-200 text-slate-500 p-5 shadow-xs block relative overflow-hidden cursor-not-allowed select-none">
                <div class="flex items-start justify-between relative z-10">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Absen Pulang</p>
                        <p class="text-2xl lg:text-3xl font-black text-slate-600 mt-1">{{ ($hasAbsenKeluar ?? false) ? 'Sudah Pulang' : 'Belum Masuk' }}</p>
                        <p class="text-[11px] text-slate-500 mt-1.5">{{ ($hasAbsenKeluar ?? false) ? 'Sudah absen (' . $clockOut . ')' : 'Silakan absen masuk terlebih dahulu' }}</p>
                        @if($isPulangCepatHariIni ?? false)
                        <p class="text-[11px] font-bold text-amber-600 mt-1 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">warning</span>
                            Pulang Cepat
                        </p>
                        @endif
                    </div>
                    <div class="flex flex-col items-end gap-1.5">
                        @if($displayKeluar)
                        <span
                            class="text-[10px] font-bold text-teal-800 bg-teal-100 border border-teal-200 px-2 py-1 rounded-md shadow-2xs text-center leading-tight">
                            {{ $clockOut }}
                        </span>
                        @endif
                        <div
                            class="w-10 h-10 rounded-xl bg-slate-200/80 border border-slate-300/60 flex items-center justify-center shrink-0 text-slate-400">
                            <span class="material-symbols-outlined text-lg">logout</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-1 text-[11px] mt-3.5 text-slate-500 font-medium relative z-10">
                    <span class="material-symbols-outlined text-xs {{ ($hasAbsenKeluar ?? false) ? 'text-emerald-600' : 'text-slate-400' }}">{{ ($hasAbsenKeluar ?? false) ? 'check_circle' : 'schedule' }}</span>
                    <span>{{ ($hasAbsenKeluar ?? false) ? 'Sudah pulang' : 'Belum ada sesi aktif' }}</span>
                </div>
            </div>
            @endif
        </div>

        {{-- STATISTIK RINGKASAN PRIBADI --}}
        @if(!empty($stats))
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" id="statsCardsContainer">
            @foreach($stats as $stat)
            <div
                class="rounded-2xl bg-white p-5 shadow-sm border border-emerald-100/80 hover:border-emerald-200 hover:shadow-md flex items-center gap-4 transition-colors duration-200">
                <div
                    class="w-12 h-12 rounded-xl {{ $stat['bg'] }} {{ $stat['text'] }} flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">{{ $stat['icon'] }}</span>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-500">{{ $stat['label'] }}</p>
                    <p class="text-xl font-black text-slate-800 mt-0.5">{{ $stat['value'] }}</p>
                    <p class="text-[11px] {{ $stat['subtitle_class'] ?? 'text-slate-400' }} mt-1">{{ $stat['subtitle'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        {{-- GRAFIK DAN PERSETUJUAN --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5" id="section-chart">
            <div id="chartCardWrapper"
                class="chart-section lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 transition-colors">
                <div class="flex flex-col gap-3 mb-4">
                    <div class="flex justify-between items-center flex-wrap gap-2">
                        <div>
                            <h4 class="font-bold text-sm text-slate-800" id="chartTitle">{{ $chartTitle ?? 'Grafik
                                Kehadiran Tim' }}</h4>
                            <p class="text-slate-500 text-xs" id="chartSubtitle">Data anggota divisi Anda</p>
                        </div>

                        <div class="flex bg-slate-100 p-1 rounded-lg" id="chartFilterTabs">
                            <button type="button" data-filter="attendance"
                                onclick="changeChartFilter('attendance', this)"
                                class="chart-filter-btn px-3 py-1.5 rounded-md text-xs font-semibold {{ ($filterType ?? 'attendance') === 'attendance' ? 'bg-white text-[#0F6A3A] shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">Kehadiran</button>
                            <button type="button" data-filter="izin" onclick="changeChartFilter('izin', this)"
                                class="chart-filter-btn px-3 py-1.5 rounded-md text-xs font-semibold {{ ($filterType ?? '') === 'izin' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">Izin</button>
                            <button type="button" data-filter="lembur" onclick="changeChartFilter('lembur', this)"
                                class="chart-filter-btn px-3 py-1.5 rounded-md text-xs font-semibold {{ ($filterType ?? '') === 'lembur' ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">Lembur</button>
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-xl p-3 flex flex-wrap gap-3 items-end border border-slate-100">
                        <div class="flex flex-col gap-1">
                            <label class="text-[10px] text-slate-500 font-semibold">Dari Tanggal</label>
                            <input type="date" id="startDate"
                                class="px-3 py-1.5 text-sm border border-slate-200 rounded-lg bg-white focus:ring-2 focus:ring-[#0F6A3A]">
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-[10px] text-slate-500 font-semibold">Sampai Tanggal</label>
                            <input type="date" id="endDate"
                                class="px-3 py-1.5 text-sm border border-slate-200 rounded-lg bg-white focus:ring-2 focus:ring-[#0F6A3A]">
                        </div>
                        <button type="button" onclick="updateChartWithDateRange()"
                            class="px-4 py-1.5 bg-[#0F6A3A] hover:bg-[#0c552e] text-white rounded-lg text-sm font-semibold transition flex items-center gap-1 cursor-pointer">
                            <span class="material-symbols-outlined text-sm">search</span> Tampilkan
                        </button>
                        <button type="button" onclick="resetDateFilter()"
                            class="px-4 py-1.5 bg-slate-500 hover:bg-slate-600 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1 cursor-pointer">
                            <span class="material-symbols-outlined text-sm">refresh</span> Reset
                        </button>
                    </div>
                </div>
                <div class="h-64 relative">
                    <canvas id="attendanceChart" class="w-full h-full"></canvas>
                </div>
            </div>

            <div id="approvalPanelCard"
                class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col h-full">
                <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                    <h3 id="approvalPanelTitle" class="text-sm font-bold text-slate-800">Butuh Persetujuan ({{
                        $pendingCount ?? 0 }})</h3>
                    <a href="{{ $approvalRoute }}" class="text-xs font-bold text-[#0F6A3A] hover:underline">Lihat
                        Semua</a>
                </div>
                <div id="approvalPanelList" class="flex-1 overflow-y-auto space-y-3 max-h-[300px] pr-1">
                    @forelse($pendingApprovals ?? [] as $req)
                    @php
                    $reqSourceType = $req->source_type ?? 'time_off';
                    $reqKey = $reqSourceType . '-' . $req->id;
                    $empName = $req->employes->name ?? 'Karyawan';
                    $empPosition = trim((string) ($req->employes?->position ?? $req->employes?->jabatan ?? ''));
                    $empDivision = trim((string) ($req->employes?->division?->name ?? ''));
                    $reqDetailText = ($req->type_label ?? 'Pengajuan') . ' • ' . ($req->display_date ??
                    \Carbon\Carbon::parse($req->created_at)->format('d M Y'));
                    @endphp
                    <div data-approval-key="{{ $reqKey }}"
                        class="approval-item-card border border-slate-100 hover:border-emerald-200/80 rounded-xl p-3 flex justify-between items-center bg-slate-50/90 transition">
                        <div class="min-w-0 pr-2">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ $empName }}</p>
                            @if(($empPosition !== '' && $empPosition !== '-') || $empDivision !== '')
                            <div class="mt-0.5 flex items-center gap-1 flex-wrap">
                                @if($empPosition !== '' && $empPosition !== '-')
                                <span
                                    class="inline-flex items-center px-1.5 py-0.2 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[10px] font-bold">
                                    {{ $empPosition }}
                                </span>
                                @endif
                                @if($empDivision !== '')
                                <span
                                    class="inline-flex items-center px-1.5 py-0.2 rounded-md bg-slate-200/75 text-slate-600 text-[10px] font-semibold">
                                    {{ $empDivision }}
                                </span>
                                @endif
                            </div>
                            @endif
                            <p class="text-[10px] text-slate-500 truncate mt-1">
                                {{ $reqDetailText }}
                            </p>
                        </div>
                        <div class="flex gap-1.5 shrink-0">
                            <button type="button" title="Setujui Pengajuan"
                                class="btn-approve-req w-8 h-8 rounded-full bg-emerald-100 text-[#0F6A3A] flex items-center justify-center hover:bg-[#0F6A3A] hover:text-white transition cursor-pointer"
                                data-id="{{ $req->id }}" data-key="{{ $reqKey }}" data-name="{{ $empName }}"
                                data-position="{{ $empPosition !== '-' ? $empPosition : '' }}"
                                data-division="{{ $empDivision }}" data-detail="{{ $reqDetailText }}"
                                data-type="{{ $reqSourceType }}">
                                <span class="material-symbols-outlined text-[16px]">check</span>
                            </button>
                            <button type="button" title="Tolak Pengajuan"
                                class="btn-reject-req w-8 h-8 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center hover:bg-rose-600 hover:text-white transition cursor-pointer"
                                data-id="{{ $req->id }}" data-key="{{ $reqKey }}" data-name="{{ $empName }}"
                                data-position="{{ $empPosition !== '-' ? $empPosition : '' }}"
                                data-division="{{ $empDivision }}" data-type="{{ $reqSourceType }}">
                                <span class="material-symbols-outlined text-[16px]">close</span>
                            </button>
                        </div>
                    </div>
                    @empty
                    <div id="approvalPanelEmpty" class="text-center py-6">
                        <span class="material-symbols-outlined text-4xl text-slate-300">check_circle</span>
                        <p class="text-xs text-slate-500 mt-2">Tidak ada antrian persetujuan</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- TOP IZIN & LEMBUR (KHUSUS MODE TIM — HILANG SAAT DIRI SENDIRI) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5" id="section-top">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
                <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-amber-600">assignment_late</span>
                    Paling Sering Izin (Bulan Ini)
                </h3>
                <div class="space-y-3">
                    @forelse($topIzin ?? [] as $index => $item)
                    <div
                        class="flex items-center justify-between p-3 bg-amber-50/50 rounded-xl border border-amber-100">
                        <div class="flex items-center gap-3">
                            <span
                                class="w-6 h-6 rounded-full bg-amber-200 text-amber-900 text-xs font-bold flex items-center justify-center">{{
                                $index + 1 }}</span>
                            <p class="text-sm font-semibold text-slate-800">{{ $item->employes->name ?? 'Karyawan'
                                }}
                            </p>
                        </div>
                        <span class="text-xs font-bold text-amber-800 bg-white px-2 py-1 rounded-md shadow-2xs">{{
                            (int) $item->total }} Kali</span>
                    </div>
                    @empty
                    <p class="text-xs text-slate-500 text-center py-4">Belum ada data izin yang disetujui bulan ini.
                    </p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
                <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-teal-700">timer</span>
                    Paling Sering Lembur (Bulan Ini)
                </h3>
                <div class="space-y-3">
                    @forelse($topLembur ?? [] as $index => $item)
                    <div class="flex items-center justify-between p-3 bg-teal-50/50 rounded-xl border border-teal-100">
                        <div class="flex items-center gap-3">
                            <span
                                class="w-6 h-6 rounded-full bg-teal-200 text-teal-900 text-xs font-bold flex items-center justify-center">{{
                                $index + 1 }}</span>
                            <p class="text-sm font-semibold text-slate-800">{{ $item->employes->name ?? 'Karyawan'
                                }}
                            </p>
                        </div>
                        <span class="text-xs font-bold text-teal-800 bg-white px-2 py-1 rounded-md shadow-2xs">{{
                            (int) $item->total }} Kali</span>
                    </div>
                    @empty
                    <p class="text-xs text-slate-500 text-center py-4">Belum ada data lembur yang disetujui bulan
                        ini.
                    </p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- TABEL PRESENSI TERBARU (MAX 10 / HALAMAN, TERPISAH PER KATEGORI & SCOPE) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden" id="section-table">
            <div
                class="px-5 py-4 border-b border-emerald-100 bg-gradient-to-r from-emerald-50/70 via-slate-50/50 to-white flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center gap-2.5">
                    <span
                        class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#0F6A3A] to-emerald-600 text-white flex items-center justify-center shadow-2xs">
                        <span class="material-symbols-outlined text-[18px]">schedule</span>
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-800 leading-tight" id="presensiTableTitle">
                            Presensi Terbaru</h3>
                        <p class="text-[11px] text-slate-500" id="presensiTableSubtitle">Menampilkan data sesuai tab
                            aktif</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <select id="presensiYearFilter"
                        class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl px-3 py-1.5 focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 cursor-pointer">
                        <option value="">Semua Tahun</option>
                        @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" {{ (int) $yr===(int) now($timezone)->year ? 'selected' : '' }}>{{
                            $yr
                            }}</option>
                        @endforeach
                    </select>
                    <div class="relative">
                        <input type="text" id="presensiSearchInput" placeholder="Cari nama / tanggal..."
                            class="text-xs bg-white border border-slate-200 rounded-xl pl-3 pr-7 py-1.5 focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 w-48">
                        <span
                            class="material-symbols-outlined text-[16px] text-slate-400 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs" id="presensiTerbaruTable">
                        <thead>
                            <tr
                                class="text-left text-slate-500 font-bold border-b border-slate-200/80 uppercase tracking-wider text-[11px] bg-slate-50/70">
                                <th class="py-2.5 px-3">No</th>
                                <th class="py-2.5 px-3">Nama Pegawai</th>
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">Jam Masuk</th>
                                <th class="py-2.5 px-3">Jam Pulang</th>
                                <th class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($presensiRows as $index => $absen)
                            @php
                            $rowTanggal = $absen->tanggal ?? $absen->date ?? $absen->created_at ?? null;
                            $rowCarbon = $rowTanggal ? \Carbon\Carbon::parse($rowTanggal)->timezone($timezone) :
                            null;
                            $rowYear = $rowCarbon ? $rowCarbon->year : now($timezone)->year;
                            $rowPegawai = $absen->pegawai_nama ?? $absen->employe->name ?? $absen->employes->name ??
                            $absen->user->name ?? '-';
                            $rowMasukTime = $absen->absenMasuk?->time_attendance ?? $absen->jam_masuk ?? null;
                            $rowKeluarTime = $absen->absenKeluar?->time_attendance ?? $absen->jam_pulang ?? null;
                            $rowStatusRaw = is_bool($absen->status ?? null) ? '' : strtolower(trim((string) ($absen->status ?? '')));
                            $isRowActive = (bool) ($absen->is_active_session ?? (is_bool($absen->status ?? null) ? $absen->status : false));
                            $isRowAutoClosed = (bool) ($absen->is_auto_closed_last ?? ($absen->absenKeluar?->is_auto_closed ?? false));
                            $rowSessions = is_array($absen->sessions ?? null) ? $absen->sessions : [];
                            $rowSessionCount = (int) ($absen->session_count ?? count($rowSessions));
                            $rowHasShift = (bool) ($absen->has_shift ?? ($absen->user?->employe?->shift !== null));
                            $rowActiveJamMasuk = $absen->active_session_jam_masuk ?? null;
                            $leaveLabel = $absen->leave_label ?? null;
                            $leaveKind = $absen->leave_type_kind ?? 'cuti';
                            $leaveFullName = $absen->leave_full_name ?? $leaveLabel;

                            $isLeaveRow = !empty($leaveLabel)
                            || in_array($rowStatusRaw, ['cuti', 'izin', 'sakit', 'cuti (ct)', 'time_off', 'time
                            off'],
                            true)
                            || str_contains($rowStatusRaw, 'cuti')
                            || str_contains($rowStatusRaw, 'izin');

                            $isOvertimeRow = !$isLeaveRow && (
                            (bool) ($absen->is_lembur ?? false)
                            || !empty($absen->lembur_id ?? null)
                            || !empty($absen->overtime_id ?? null)
                            || str_contains($rowStatusRaw, 'lembur')
                            );

                            $rowCategory = $isLeaveRow ? 'izin' : ($isOvertimeRow ? 'lembur' : 'attendance');
                            $displayLeaveBadge = $leaveLabel ?: ($rowStatusRaw ? ucwords($rowStatusRaw) : 'Izin');

                            $rowTerlambat = $rowHasShift && ((bool) ($absen->is_terlambat ?? false) || ((int) ($absen->menit_terlambat ?? 0) > 0));
                            $rowPulangCepat = $rowHasShift && !$isRowActive && !$isRowAutoClosed && ((bool) ($absen->is_pulang_cepat ?? false) || ((int) ($absen->menit_pulang_cepat ?? 0) > 0));
                            @endphp
                            <tr class="hover:bg-emerald-50/30 presensi-row transition" data-scope="team"
                                data-category="{{ $rowCategory }}" data-year="{{ $rowYear }}"
                                data-search="{{ strtolower($rowPegawai . ' ' . ($rowCarbon ? $rowCarbon->format('d-m-Y') : '') . ' ' . ($displayLeaveBadge ?? '') . ' ' . ($isRowActive ? 'sedang bekerja' : $rowStatusRaw)) }}">
                                <td class="py-2.5 px-3 text-slate-500 font-semibold presensi-row-no align-top">{{ $index + 1 }}
                                </td>
                                <td class="py-2.5 px-3 font-bold text-slate-700 align-top">
                                    <div>{{ $rowPegawai }}</div>
                                    @if($rowCategory === 'attendance' && $rowSessionCount > 0 && ($rowSessionCount > 1 || collect($rowSessions)->contains('is_auto_closed', true)))
                                    <div class="mt-1 space-y-0.5">
                                        @foreach($rowSessions as $sesi)
                                        <div class="flex flex-wrap items-center gap-1 text-[10px] font-medium text-slate-500">
                                            <span class="font-bold text-slate-600">Sesi {{ $sesi['sesi_ke'] }}:</span>
                                            <span>{{ $sesi['jam_masuk_short'] }} – {{ $sesi['jam_keluar_short'] }}</span>
                                            @if($sesi['is_auto_closed'])
                                            <span class="inline-flex items-center px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 text-[9px] font-bold">Auto-Close (Lupa Pulang)</span>
                                            @elseif($sesi['is_active'])
                                            <span class="inline-flex items-center px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">Aktif</span>
                                            @endif
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                    {{ $rowCarbon ? $rowCarbon->format('d-m-Y') : '-' }}
                                    @if($rowCategory === 'attendance' && $rowSessionCount > 1)
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-sky-100 text-sky-800">{{ $rowSessionCount }} Sesi</span>
                                    @endif
                                    @if($absen->is_cross_day_out ?? false)
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-indigo-100 text-indigo-800">Lintas Hari</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                    @if($isRowActive && $rowActiveJamMasuk)
                                    <span>{{ $rowActiveJamMasuk }}</span>
                                    <span class="block text-[9px] text-amber-700 font-bold">Sesi Aktif</span>
                                    @else
                                    {{ $rowMasukTime ? \Carbon\Carbon::parse($rowMasukTime)->timezone($timezone)->format('H:i') : '--:--' }}
                                    @endif
                                    @if($rowTerlambat)
                                    <span class="block text-[9px] text-rose-600 font-bold">TL ({{ $formatDurasiMenit($absen->menit_terlambat ?? 0) }})</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                    @if($isRowActive)
                                    <span class="text-amber-700">--:--</span>
                                    @elseif($isRowAutoClosed && empty($absen->work_time))
                                    <span class="text-rose-600 text-[10px] font-bold">Auto-Close</span>
                                    @else
                                    {{ $rowKeluarTime && !$isRowAutoClosed ? \Carbon\Carbon::parse($rowKeluarTime)->timezone($timezone)->format('H:i') : '--:--' }}
                                    @if(($absen->is_cross_day_out ?? false) && !empty($absen->keluar_date_label))
                                    <span class="block text-[9px] text-indigo-600 font-bold">({{ $absen->keluar_date_label }})</span>
                                    @endif
                                    @endif
                                    @if($rowPulangCepat)
                                    <span class="block text-[9px] text-amber-600 font-bold">PC ({{ $formatDurasiMenit($absen->menit_pulang_cepat ?? 0) }})</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap align-top">
                                    @if($rowCategory === 'izin')
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $leaveKind === 'izin' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-2xs' : 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-2xs' }}"
                                        title="{{ $leaveFullName }}">{{ $displayLeaveBadge }}</span>
                                    @elseif($rowCategory === 'lembur')
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800">{{ ucfirst($rowStatusRaw ?: 'Lembur') }}</span>
                                    @elseif($isRowActive)
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Sedang Bekerja</span>
                                    @elseif($isRowAutoClosed && empty($absen->work_time))
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Auto-Close (Lupa Pulang)</span>
                                    @elseif($rowMasukTime && $rowKeluarTime)
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-[#0F6A3A]">Selesai</span>
                                    @elseif($rowMasukTime && !$rowKeluarTime)
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum Pulang</span>
                                    @else
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">{{ ucfirst($rowStatusRaw ?: 'Hadir') }}</span>
                                    @endif
                                    @if($rowCategory === 'attendance' && ($absen->is_out_of_radius ?? false) && ($absen->approval_status ?? null) === 'pending')
                                    <span class="block mt-1 text-[9.5px] font-bold text-amber-600">Menunggu ACC Luar Radius</span>
                                    @elseif($rowCategory === 'attendance' && ($absen->is_out_of_radius ?? false) && ($absen->approval_status ?? null) === 'rejected')
                                    <span class="block mt-1 text-[9.5px] font-bold text-rose-600">Luar Radius Ditolak</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr class="presensi-row" data-scope="team" data-category="attendance" data-year=""
                                data-search="">
                                <td colspan="6" class="py-4 text-center text-slate-400 italic">Belum ada data
                                    presensi
                                    tim
                                </td>
                            </tr>
                            @endforelse

                            @forelse($selfPresensiRows as $index => $absen)
                            @php
                            $rowTanggal = $absen->tanggal ?? $absen->date ?? $absen->created_at ?? null;
                            $rowCarbon = $rowTanggal ? \Carbon\Carbon::parse($rowTanggal)->timezone($timezone) :
                            null;
                            $rowYear = $rowCarbon ? $rowCarbon->year : now($timezone)->year;
                            $rowPegawai = $absen->pegawai_nama ?? ($user->name ?? 'Saya');
                            $rowMasukTime = $absen->absenMasuk?->time_attendance ?? $absen->jam_masuk ?? null;
                            $rowKeluarTime = $absen->absenKeluar?->time_attendance ?? $absen->jam_pulang ?? null;
                            $rowStatusRaw = is_bool($absen->status ?? null) ? '' : strtolower(trim((string) ($absen->status ?? '')));
                            $isRowActive = (bool) ($absen->is_active_session ?? (is_bool($absen->status ?? null) ? $absen->status : false));
                            $isRowAutoClosed = (bool) ($absen->is_auto_closed_last ?? ($absen->absenKeluar?->is_auto_closed ?? false));
                            $rowSessions = is_array($absen->sessions ?? null) ? $absen->sessions : [];
                            $rowSessionCount = (int) ($absen->session_count ?? count($rowSessions));
                            $rowHasShift = (bool) ($absen->has_shift ?? ($shift !== null));
                            $rowActiveJamMasuk = $absen->active_session_jam_masuk ?? null;
                            $leaveLabel = $absen->leave_label ?? null;
                            $leaveKind = $absen->leave_type_kind ?? 'cuti';
                            $leaveFullName = $absen->leave_full_name ?? $leaveLabel;

                            $isLeaveRow = !empty($leaveLabel)
                            || in_array($rowStatusRaw, ['cuti', 'izin', 'sakit', 'cuti (ct)', 'time_off', 'time
                            off'],
                            true)
                            || str_contains($rowStatusRaw, 'cuti')
                            || str_contains($rowStatusRaw, 'izin');

                            $isOvertimeRow = !$isLeaveRow && (
                            (bool) ($absen->is_lembur ?? false)
                            || !empty($absen->lembur_id ?? null)
                            || !empty($absen->overtime_id ?? null)
                            || str_contains($rowStatusRaw, 'lembur')
                            );

                            $rowCategory = $isLeaveRow ? 'izin' : ($isOvertimeRow ? 'lembur' : 'attendance');
                            $displayLeaveBadge = $leaveLabel ?: ($rowStatusRaw ? ucwords($rowStatusRaw) : 'Izin');

                            $rowTerlambat = $rowHasShift && ((bool) ($absen->is_terlambat ?? false) || ((int) ($absen->menit_terlambat ?? 0) > 0));
                            $rowPulangCepat = $rowHasShift && !$isRowActive && !$isRowAutoClosed && ((bool) ($absen->is_pulang_cepat ?? false) || ((int) ($absen->menit_pulang_cepat ?? 0) > 0));
                            @endphp
                            <tr class="hover:bg-emerald-50/30 presensi-row transition" data-scope="self"
                                data-category="{{ $rowCategory }}" data-year="{{ $rowYear }}"
                                data-search="{{ strtolower($rowPegawai . ' ' . ($rowCarbon ? $rowCarbon->format('d-m-Y') : '') . ' ' . ($displayLeaveBadge ?? '') . ' ' . ($isRowActive ? 'sedang bekerja' : $rowStatusRaw)) }}"
                                style="display: none;">
                                <td class="py-2.5 px-3 text-slate-500 font-semibold presensi-row-no align-top">{{ $index + 1 }}
                                </td>
                                <td class="py-2.5 px-3 font-bold text-slate-700 align-top">
                                    <div>{{ $rowPegawai }}</div>
                                    @if($rowCategory === 'attendance' && $rowSessionCount > 0 && ($rowSessionCount > 1 || collect($rowSessions)->contains('is_auto_closed', true)))
                                    <div class="mt-1 space-y-0.5">
                                        @foreach($rowSessions as $sesi)
                                        <div class="flex flex-wrap items-center gap-1 text-[10px] font-medium text-slate-500">
                                            <span class="font-bold text-slate-600">Sesi {{ $sesi['sesi_ke'] }}:</span>
                                            <span>{{ $sesi['jam_masuk_short'] }} – {{ $sesi['jam_keluar_short'] }}</span>
                                            @if($sesi['is_auto_closed'])
                                            <span class="inline-flex items-center px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 text-[9px] font-bold">Auto-Close (Lupa Pulang)</span>
                                            @elseif($sesi['is_active'])
                                            <span class="inline-flex items-center px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">Aktif</span>
                                            @endif
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                    {{ $rowCarbon ? $rowCarbon->format('d-m-Y') : '-' }}
                                    @if($rowCategory === 'attendance' && $rowSessionCount > 1)
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-sky-100 text-sky-800">{{ $rowSessionCount }} Sesi</span>
                                    @endif
                                    @if($absen->is_cross_day_out ?? false)
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-indigo-100 text-indigo-800">Lintas Hari</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                    @if($isRowActive && $rowActiveJamMasuk)
                                    <span>{{ $rowActiveJamMasuk }}</span>
                                    <span class="block text-[9px] text-amber-700 font-bold">Sesi Aktif</span>
                                    @else
                                    {{ $rowMasukTime ? \Carbon\Carbon::parse($rowMasukTime)->timezone($timezone)->format('H:i') : '--:--' }}
                                    @endif
                                    @if($rowTerlambat)
                                    <span class="block text-[9px] text-rose-600 font-bold">TL ({{ $formatDurasiMenit($absen->menit_terlambat ?? 0) }})</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                    @if($isRowActive)
                                    <span class="text-amber-700">--:--</span>
                                    @elseif($isRowAutoClosed && empty($absen->work_time))
                                    <span class="text-rose-600 text-[10px] font-bold">Auto-Close</span>
                                    @else
                                    {{ $rowKeluarTime && !$isRowAutoClosed ? \Carbon\Carbon::parse($rowKeluarTime)->timezone($timezone)->format('H:i') : '--:--' }}
                                    @if(($absen->is_cross_day_out ?? false) && !empty($absen->keluar_date_label))
                                    <span class="block text-[9px] text-indigo-600 font-bold">({{ $absen->keluar_date_label }})</span>
                                    @endif
                                    @endif
                                    @if($rowPulangCepat)
                                    <span class="block text-[9px] text-amber-600 font-bold">PC ({{ $formatDurasiMenit($absen->menit_pulang_cepat ?? 0) }})</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap align-top">
                                    @if($rowCategory === 'izin')
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $leaveKind === 'izin' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-2xs' : 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-2xs' }}"
                                        title="{{ $leaveFullName }}">{{ $displayLeaveBadge }}</span>
                                    @elseif($rowCategory === 'lembur')
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800">{{ ucfirst($rowStatusRaw ?: 'Lembur') }}</span>
                                    @elseif($isRowActive)
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Sedang Bekerja</span>
                                    @elseif($isRowAutoClosed && empty($absen->work_time))
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Auto-Close (Lupa Pulang)</span>
                                    @elseif($rowMasukTime && $rowKeluarTime)
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-[#0F6A3A]">Selesai</span>
                                    @elseif($rowMasukTime && !$rowKeluarTime)
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum Pulang</span>
                                    @else
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">{{ ucfirst($rowStatusRaw ?: 'Hadir') }}</span>
                                    @endif
                                    @if($rowCategory === 'attendance' && ($absen->is_out_of_radius ?? false) && ($absen->approval_status ?? null) === 'pending')
                                    <span class="block mt-1 text-[9.5px] font-bold text-amber-600">Menunggu ACC Luar Radius</span>
                                    @elseif($rowCategory === 'attendance' && ($absen->is_out_of_radius ?? false) && ($absen->approval_status ?? null) === 'rejected')
                                    <span class="block mt-1 text-[9.5px] font-bold text-rose-600">Luar Radius Ditolak</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr class="presensi-row" data-scope="self" data-category="attendance" data-year=""
                                data-search="" style="display: none;">
                                <td colspan="6" class="py-4 text-center text-slate-400 italic">Belum ada data
                                    presensi
                                    pribadi
                                </td>
                            </tr>
                            @endforelse

                            <tr id="presensiEmptyFilteredRow" class="hidden">
                                <td colspan="6" id="presensiEmptyFilteredText"
                                    class="py-4 text-center text-slate-400 italic">Belum ada data presensi</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between mt-4 pt-4 border-t border-slate-100 flex-wrap gap-2">
                    <p class="text-[11px] text-slate-500 font-medium" id="presensiPaginationInfo">Menampilkan data
                        presensi (maks. 10 /
                        halaman)</p>
                    <div class="flex items-center gap-1" id="presensiPaginationControls">
                        <button type="button" id="presensiPrevBtn"
                            class="px-2.5 py-1 rounded text-[11px] font-semibold text-slate-500 hover:bg-slate-100 disabled:opacity-40 cursor-pointer">Previous</button>
                        <div id="presensiPageNumbers" class="flex items-center gap-1"></div>
                        <button type="button" id="presensiNextBtn"
                            class="px-2.5 py-1 rounded text-[11px] font-semibold text-slate-500 hover:bg-slate-100 disabled:opacity-40 cursor-pointer">Next</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Approve --}}
<div id="approveModal"
    class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center z-[80] p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform transition-colors">
        <div class="flex justify-between items-start mb-4">
            <div class="flex items-center gap-3">
                <div
                    class="w-11 h-11 rounded-2xl bg-emerald-100 text-[#0F6A3A] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">verified</span>
                </div>
                <div>
                    <h3 class="font-bold text-base text-slate-800">Setujui Pengajuan</h3>
                    <p class="text-xs text-slate-500">Konfirmasi persetujuan tim Anda</p>
                </div>
            </div>
            <button type="button" onclick="closeApproveModal()"
                class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="bg-emerald-50/70 border border-emerald-100 rounded-2xl p-3.5 mb-5">
            <p id="approveEmployeeName" class="text-sm font-bold text-slate-800"></p>
            <p id="approveEmployeeMeta" class="text-[11px] font-semibold text-slate-600 mt-0.5 hidden"></p>
            <p id="approveRequestDetail" class="text-xs text-emerald-800 font-medium mt-1"></p>
        </div>

        <div class="flex gap-3">
            <button type="button" onclick="closeApproveModal()" id="btnCancelApprove"
                class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="confirmApprove()" id="btnConfirmApprove"
                class="flex-1 py-2.5 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base">check_circle</span>
                <span>Ya, Setujui</span>
            </button>
        </div>
    </div>
</div>

{{-- Modal Reject --}}
<div id="rejectModal"
    class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center z-[80] p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-bold text-lg text-slate-800 flex items-center gap-2">
                <span class="material-symbols-outlined text-rose-500">cancel</span> Tolak Pengajuan
            </h3>
            <button type="button" onclick="closeRejectModal()"
                class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <p class="text-slate-600 text-sm mb-4">Berikan alasan penolakan untuk <span id="rejectEmployeeName"
                class="font-semibold text-slate-800"></span><span id="rejectEmployeeMeta"
                class="text-xs text-slate-500 font-medium"></span>:</p>
        <textarea id="rejectReason" rows="3"
            class="w-full border border-slate-200 rounded-xl p-3 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"
            placeholder="Alasan penolakan..."></textarea>
        <div class="flex gap-3 mt-4">
            <button type="button" onclick="closeRejectModal()" id="btnCancelReject"
                class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="confirmReject()" id="btnConfirmReject"
                class="flex-1 py-2.5 rounded-xl bg-rose-600 text-white text-xs font-bold hover:bg-rose-700 transition flex items-center justify-center gap-1.5 shadow-md shadow-rose-600/20 cursor-pointer">
                <span class="material-symbols-outlined text-base">cancel</span>
                <span>Tolak</span>
            </button>
        </div>
    </div>
</div>

</div>

<style>
    .scrollbar-hide::-webkit-scrollbar {
        display: none;
    }

    .scrollbar-hide {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    const atasanRootEl = document.getElementById('atasan-dashboard-root');
    const branchTimezone = "{{ $timezone }}";
    const serverBaseTimeStr = "{{ $serverTimeIso }}";
    const csrfToken = "{{ csrf_token() }}";
    const approveBaseUrl = "{{ url('/atasan/approve') }}";
    const rejectBaseUrl = "{{ url('/atasan/reject') }}";
    const chartDataUrl = "{{ route('atasan.chart-data') }}";
    const defaultStartDate = "{{ $startDate ?? \Carbon\Carbon::now()->subDays(6)->format('Y-m-d') }}";
    const defaultEndDate = "{{ $endDate ?? \Carbon\Carbon::now()->format('Y-m-d') }}";
    const initialFilterType = "{{ $filterType ?? 'attendance' }}";

    let initialChartData = { labels: [], data: [], totals: [] };
    let initialSelfChartData = { labels: [], data: [], totals: [] };
    try {
        initialChartData = JSON.parse(atasanRootEl?.getAttribute('data-chart') || '{"labels":[],"data":[],"totals":[]}');
    } catch (e) {
        initialChartData = { labels: [], data: [], totals: [] };
    }
    try {
        initialSelfChartData = JSON.parse(atasanRootEl?.getAttribute('data-self-chart') || '{"labels":[],"data":[],"totals":[]}');
    } catch (e) {
        initialSelfChartData = { labels: [], data: [], totals: [] };
    }

    let serverBaseTime = new Date(serverBaseTimeStr).getTime();
    let clientBaseTime = new Date().getTime();
    const timeOffset = clientBaseTime - serverBaseTime;
    let chartInstance = null;
    let mobileChartInstance = null;
    let currentActiveFilter = initialFilterType; // 'attendance' | 'izin' | 'lembur'
    let currentDataScope = 'team'; // 'team' | 'self'
    let toastTimer = null;
    let chartRefreshTimer = null;

    const PRESENSI_PER_PAGE = 10;
    let presensiCurrentPage = 1;

    function getPresensiCategoryLabel(filter) {
        if (filter === 'izin') return 'Cuti & Izin';
        if (filter === 'lembur') return 'Lembur';
        return 'Kehadiran';
    }

    function updatePresensiHeaderMeta() {
        const isSelf = currentDataScope === 'self';
        const catLabel = getPresensiCategoryLabel(currentActiveFilter);
        const titleEl = document.getElementById('presensiTableTitle');
        if (titleEl) {
            titleEl.textContent = isSelf
                ? `Presensi Terbaru Saya (${catLabel})`
                : `Presensi Terbaru (${catLabel})`;
        }

        const subEl = document.getElementById('presensiTableSubtitle');
        if (subEl) {
            if (currentActiveFilter === 'izin') {
                subEl.textContent = 'Menampilkan khusus data Cuti & Izin';
            } else if (currentActiveFilter === 'lembur') {
                subEl.textContent = 'Menampilkan khusus data Lembur';
            } else {
                subEl.textContent = 'Menampilkan khusus data absensi kehadiran';
            }
        }
    }

    function showToast(message, type = 'success', reloadAfterMs = 0) {
        const toast = document.getElementById('dashboardToast');
        const icon = document.getElementById('dashboardToastIcon');
        const msg = document.getElementById('dashboardToastMessage');
        if (!toast || !icon || !msg) return;

        if (toastTimer) clearTimeout(toastTimer);

        toast.classList.remove(
            'hidden',
            'bg-emerald-50/95', 'border-emerald-200', 'text-emerald-900',
            'dark:bg-emerald-950/95', 'dark:border-emerald-700', 'dark:text-emerald-100',
            'bg-rose-50/95', 'border-rose-200', 'text-rose-900',
            'dark:bg-rose-950/95', 'dark:border-rose-700', 'dark:text-rose-100'
        );
        toast.classList.add('flex');

        if (type === 'error') {
            toast.classList.add('bg-rose-50/95', 'border-rose-200', 'text-rose-900', 'dark:bg-rose-950/95', 'dark:border-rose-700', 'dark:text-rose-100');
            icon.textContent = 'error';
            icon.className = 'material-symbols-outlined text-[18px] sm:text-xl shrink-0 text-rose-600 dark:text-rose-400';
        } else {
            toast.classList.add('bg-emerald-50/95', 'border-emerald-200', 'text-emerald-900', 'dark:bg-emerald-950/95', 'dark:border-emerald-700', 'dark:text-emerald-100');
            icon.textContent = 'check_circle';
            icon.className = 'material-symbols-outlined text-[18px] sm:text-xl shrink-0 text-emerald-600 dark:text-emerald-400';
        }

        msg.textContent = message;

        toastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
            if (reloadAfterMs > 0) {
                window.location.reload();
            }
        }, reloadAfterMs > 0 ? reloadAfterMs : 3200);
    }

    function removeApprovalItemFromDom(key) {
        if (!key) return;
        const card = document.querySelector(`.approval-item-card[data-approval-key="${CSS.escape(key)}"]`);
        if (card) {
            card.remove();
        }

        const remainingCards = document.querySelectorAll('#approvalPanelList .approval-item-card');
        const remainingCount = remainingCards.length;

        const titleEl = document.getElementById('approvalPanelTitle');
        if (titleEl) {
            titleEl.textContent = `Butuh Persetujuan (${remainingCount})`;
        }

        const listEl = document.getElementById('approvalPanelList');
        if (remainingCount === 0 && listEl && !document.getElementById('approvalPanelEmpty')) {
            listEl.innerHTML = `
                <div id="approvalPanelEmpty" class="text-center py-6">
                    <span class="material-symbols-outlined text-4xl text-slate-300">check_circle</span>
                    <p class="text-xs text-slate-500 mt-2">Tidak ada antrian persetujuan</p>
                </div>
            `;
        }
    }

    window.openOtherMenusModal = function () {
        const modal = document.getElementById('otherMenusModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    };

    window.closeOtherMenusModal = function () {
        const modal = document.getElementById('otherMenusModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    };

    window.openMobileTeamAnalyticsModal = function () {
        const modal = document.getElementById('mobileTeamAnalyticsModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            if (mobileChartInstance) {
                mobileChartInstance.resize();
            } else {
                renderMobileChart(
                    initialChartData.labels || [],
                    initialChartData.data || [],
                    initialChartData.totals || [],
                    currentActiveFilter,
                    { terlambats: initialChartData.terlambats }
                );
            }
        }, 50);
    };

    window.closeMobileTeamAnalyticsModal = function () {
        const modal = document.getElementById('mobileTeamAnalyticsModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        const otherOpen = !document.getElementById('otherMenusModal')?.classList.contains('hidden');
        document.body.style.overflow = otherOpen ? 'hidden' : '';
    };

    (function initPengumumanCarousel() {
        const carousel = document.getElementById('pengumuman-carousel');
        const dots = Array.from(document.querySelectorAll('#pengumuman-dots button'));
        if (!carousel) return;

        const slides = Array.from(carousel.children).filter(el => el.tagName === 'A');
        if (slides.length <= 1) return;

        let currentIndex = 0;
        let autoSlideTimer = null;
        let isUserInteracting = false;
        let resumeTimeout = null;

        function updateDots(activeIdx) {
            dots.forEach((dot, idx) => {
                if (idx === activeIdx) {
                    dot.classList.remove('w-1.5', 'bg-slate-300');
                    dot.classList.add('w-4', 'bg-[#0F6A3A]');
                } else {
                    dot.classList.remove('w-4', 'bg-[#0F6A3A]');
                    dot.classList.add('w-1.5', 'bg-slate-300');
                }
            });
        }

        function goToSlide(index) {
            currentIndex = ((index % slides.length) + slides.length) % slides.length;
            const targetSlide = slides[currentIndex];
            if (!targetSlide) return;

            carousel.scrollTo({
                left: targetSlide.offsetLeft - carousel.offsetLeft,
                behavior: 'smooth'
            });
            updateDots(currentIndex);
        }

        function stopAutoSlide() {
            if (autoSlideTimer) {
                clearInterval(autoSlideTimer);
                autoSlideTimer = null;
            }
        }

        function startAutoSlide() {
            stopAutoSlide();
            autoSlideTimer = setInterval(() => {
                if (!isUserInteracting && !document.hidden) {
                    goToSlide(currentIndex + 1);
                }
            }, 4000);
        }

        function pauseTemporarily() {
            isUserInteracting = true;
            if (resumeTimeout) clearTimeout(resumeTimeout);
            resumeTimeout = setTimeout(() => {
                isUserInteracting = false;
            }, 6000);
        }

        dots.forEach((dot, idx) => {
            dot.addEventListener('click', () => {
                pauseTemporarily();
                goToSlide(idx);
            });
        });

        carousel.addEventListener('touchstart', pauseTemporarily, { passive: true });
        carousel.addEventListener('pointerdown', pauseTemporarily, { passive: true });
        carousel.addEventListener('mouseenter', () => { isUserInteracting = true; });
        carousel.addEventListener('mouseleave', () => { isUserInteracting = false; });

        let slideOffsets = [];
        const recalcSlideOffsets = () => {
            const baseLeft = carousel.offsetLeft;
            slideOffsets = slides.map(s => s.offsetLeft - baseLeft);
        };
        recalcSlideOffsets();
        window.addEventListener('resize', recalcSlideOffsets, { passive: true });

        let scrollRaf = null;
        carousel.addEventListener('scroll', () => {
            if (scrollRaf) return;
            scrollRaf = requestAnimationFrame(() => {
                scrollRaf = null;
                if (!slideOffsets.length) recalcSlideOffsets();
                const scrollLeft = carousel.scrollLeft;
                let closestIdx = 0;
                let minDiff = Infinity;

                for (let idx = 0; idx < slideOffsets.length; idx++) {
                    const diff = Math.abs(scrollLeft - slideOffsets[idx]);
                    if (diff < minDiff) {
                        minDiff = diff;
                        closestIdx = idx;
                    }
                }

                if (closestIdx !== currentIndex) {
                    currentIndex = closestIdx;
                    updateDots(currentIndex);
                }
            });
        }, { passive: true });

        startAutoSlide();
    })();

    function updateClock() {
        const dClock = document.getElementById('live-clock-d');
        const dDate = document.getElementById('live-date-d');
        if ((!dClock && !dDate) || window.innerWidth < 768) return;

        const now = new Date(new Date().getTime() - timeOffset);
        if (dClock) {
            dClock.textContent = now.toLocaleTimeString('id-ID', {
                timeZone: branchTimezone,
                hour: '2-digit',
                minute: '2-digit'
            }).replace(/\./g, ':');
        }
        if (dDate) {
            dDate.textContent = now.toLocaleDateString('id-ID', {
                timeZone: branchTimezone,
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }
    }
    updateClock();
    if (window.innerWidth >= 768) {
        setInterval(updateClock, 30000);
    }

    function getSavedViewMode() {
        return localStorage.getItem('atasan_preferred_view') || 'all';
    }

    function applyViewMode(mode, scope = currentDataScope) {
        const isSelf = scope === 'self';
        const chartSec = document.getElementById('section-chart');
        const tableSec = document.getElementById('section-table');
        const topSec = document.getElementById('section-top');

        const btnAll = document.getElementById('btn-view-all');
        const btnChart = document.getElementById('btn-view-chart');
        const btnTable = document.getElementById('btn-view-table');

        const activeClass = "bg-white text-[#0F6A3A] shadow-xs";
        const inactiveClass = "text-white/85 hover:text-white bg-transparent shadow-none";

        [btnAll, btnChart, btnTable].forEach(btn => {
            if (btn) {
                btn.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${inactiveClass}`;
            }
        });

        if (mode === 'chart') {
            if (chartSec) chartSec.classList.remove('hidden');
            if (topSec) topSec.classList.toggle('hidden', isSelf);
            if (tableSec) tableSec.classList.add('hidden');
            if (btnChart) {
                btnChart.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${activeClass}`;
            }
        } else if (mode === 'table') {
            if (chartSec) chartSec.classList.add('hidden');
            if (topSec) topSec.classList.add('hidden');
            if (tableSec) tableSec.classList.remove('hidden');
            if (btnTable) {
                btnTable.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${activeClass}`;
            }
        } else {
            if (chartSec) chartSec.classList.remove('hidden');
            if (topSec) topSec.classList.toggle('hidden', isSelf);
            if (tableSec) tableSec.classList.remove('hidden');
            if (btnAll) {
                btnAll.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${activeClass}`;
            }
        }

        if (chartInstance) {
            chartInstance.resize();
        }
    }

    function switchDashboardView(mode) {
        localStorage.setItem('atasan_preferred_view', mode);
        applyViewMode(mode, currentDataScope);
    }

    function applyScopeUi(scope) {
        const isSelf = scope === 'self';
        const btnTeam = document.getElementById('btn-scope-team');
        const btnSelf = document.getElementById('btn-scope-self');

        const activeClass = "bg-white text-[#0F6A3A] shadow-xs";
        const inactiveClass = "text-white/85 hover:text-white bg-transparent shadow-none";

        if (btnTeam) {
            btnTeam.className = `scope-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${!isSelf ? activeClass : inactiveClass}`;
        }
        if (btnSelf) {
            btnSelf.className = `scope-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer ${isSelf ? activeClass : inactiveClass}`;
        }

        const approvalPanel = document.getElementById('approvalPanelCard');
        const chartWrapper = document.getElementById('chartCardWrapper');
        if (approvalPanel) {
            approvalPanel.classList.toggle('hidden', isSelf);
        }
        if (chartWrapper) {
            chartWrapper.classList.toggle('lg:col-span-3', isSelf);
            chartWrapper.classList.toggle('lg:col-span-2', !isSelf);
        }

        applyViewMode(getSavedViewMode(), scope);

        filterPresensiTable(true);
        if (chartInstance) {
            chartInstance.resize();
        }
    }

    window.switchDashboardScope = function (scope) {
        currentDataScope = scope === 'self' ? 'self' : 'team';
        localStorage.setItem('atasan_preferred_scope', currentDataScope);
        applyScopeUi(currentDataScope);

        const startVal = document.getElementById('startDate')?.value || document.getElementById('mobileStartDate')?.value || defaultStartDate;
        const endVal = document.getElementById('endDate')?.value || document.getElementById('mobileEndDate')?.value || defaultEndDate;
        loadChartData(currentActiveFilter, startVal, endVal, false, currentDataScope);
    };

    function setActiveFilterTab(filter) {
        document.querySelectorAll('.chart-filter-btn').forEach(btn => {
            btn.classList.remove('bg-white', 'text-[#0F6A3A]', 'text-amber-700', 'text-teal-700', 'shadow-sm');
            btn.classList.add('text-slate-500');
            if (btn.dataset.filter === filter) {
                btn.classList.remove('text-slate-500');
                btn.classList.add('bg-white', 'shadow-sm');
                if (filter === 'attendance') btn.classList.add('text-[#0F6A3A]');
                if (filter === 'izin') btn.classList.add('text-amber-700');
                if (filter === 'lembur') btn.classList.add('text-teal-700');
            }
        });
    }

    function updateChartSubtitle(numericData, scope = currentDataScope) {
        const sumVal = (numericData || []).reduce((acc, n) => acc + (Number(n) || 0), 0);
        const prefix = scope === 'self' ? 'Grafik kehadiran pribadi Anda' : 'Grafik garis anggota divisi Anda';
        const text = `${prefix} • Total pada rentang ini: ${sumVal}`;

        const subEl = document.getElementById('chartSubtitle');
        if (subEl) subEl.textContent = text;

        const mobileSubEl = document.getElementById('mobileChartSubtitle');
        if (mobileSubEl) mobileSubEl.textContent = text;
    }

    function showChartLoading() {
        ['attendanceChart', 'mobileAttendanceChart'].forEach(id => {
            const canvas = document.getElementById(id);
            if (canvas) { canvas.style.opacity = '0.5'; canvas.style.cursor = 'wait'; }
        });
    }

    function hideChartLoading() {
        ['attendanceChart', 'mobileAttendanceChart'].forEach(id => {
            const canvas = document.getElementById(id);
            if (canvas) { canvas.style.opacity = '1'; canvas.style.cursor = 'default'; }
        });
    }

    function getLineTheme(filter) {
        if (filter === 'izin') {
            return {
                label: 'Izin (Disetujui)',
                shortLabel: 'IZIN',
                color: '#d97706',
                fill: 'rgba(217, 119, 6, 0.12)'
            };
        }
        if (filter === 'lembur') {
            return {
                label: 'Lembur (Disetujui)',
                shortLabel: 'LEMBUR',
                color: '#0f766e',
                fill: 'rgba(15, 118, 110, 0.12)'
            };
        }
        return {
            label: 'Kehadiran',
            shortLabel: 'HADIR',
            color: '#0F6A3A',
            fill: 'rgba(15, 106, 58, 0.12)'
        };
    }

    function buildChartConfig(labels, data, totals, filter, extraSeries = {}) {
        const numericData = (data || []).map(v => Number(v) || 0);
        const maxVal = numericData.length ? Math.max(...numericData) : 0;
        const theme = getLineTheme(filter);
        const datasets = [{
            type: 'line',
            label: theme.label,
            shortLabel: theme.shortLabel,
            data: numericData,
            borderColor: theme.color,
            backgroundColor: theme.fill,
            borderWidth: 2.5,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: theme.color,
            pointBorderColor: '#ffffff',
            pointBorderWidth: 1.5,
            tension: 0.25,
            fill: true
        }];

        if (filter === 'attendance' && Array.isArray(extraSeries.terlambats)) {
            const lateVals = extraSeries.terlambats.map(v => Number(v) || 0);
            datasets.push({
                type: 'line',
                label: 'Terlambat',
                shortLabel: 'TELAT',
                data: lateVals,
                borderColor: '#e11d48',
                backgroundColor: 'rgba(225, 29, 72, 0.10)',
                borderWidth: 2.2,
                pointRadius: 3.5,
                pointHoverRadius: 6,
                pointBackgroundColor: '#e11d48',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 1.5,
                tension: 0.25,
                fill: true
            });
        }

        const endValueBadgePlugin = {
            id: 'atasanEndValueBadge',
            afterDatasetsDraw(chart) {
                const { ctx, chartArea } = chart;
                if (!chartArea) return;

                chart.data.datasets.forEach((dataset, i) => {
                    const meta = chart.getDatasetMeta(i);
                    if (meta.hidden || !meta.data.length) return;

                    const lastPoint = meta.data[meta.data.length - 1];
                    const lastVal = dataset.data[dataset.data.length - 1] ?? 0;
                    const badgeText = `${dataset.shortLabel || dataset.label}: ${lastVal}`;

                    ctx.save();
                    ctx.font = 'bold 10px system-ui, -apple-system, sans-serif';
                    const textWidth = ctx.measureText(badgeText).width;
                    const padX = 7;
                    const boxH = 18;
                    const boxW = textWidth + padX * 2;

                    let x = lastPoint.x + 8;
                    if (x + boxW > chartArea.right) {
                        x = lastPoint.x - boxW - 8;
                    }
                    let y = lastPoint.y - boxH / 2;
                    y = Math.max(chartArea.top + 2, Math.min(chartArea.bottom - boxH - 2, y));

                    ctx.beginPath();
                    ctx.setLineDash([3, 3]);
                    ctx.strokeStyle = dataset.borderColor;
                    ctx.lineWidth = 1;
                    ctx.moveTo(chartArea.left, lastPoint.y);
                    ctx.lineTo(lastPoint.x, lastPoint.y);
                    ctx.stroke();
                    ctx.setLineDash([]);

                    ctx.fillStyle = dataset.borderColor;
                    ctx.beginPath();
                    ctx.roundRect(x, y, boxW, boxH, 5);
                    ctx.fill();

                    ctx.fillStyle = '#ffffff';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(badgeText, x + padX, y + boxH / 2);
                    ctx.restore();
                });
            }
        };

        return {
            numericData,
            config: {
                type: 'line',
                data: {
                    labels: labels || [],
                    datasets: datasets
                },
                plugins: [endValueBadgePlugin],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    layout: { padding: { right: 16 } },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: datasets.length > 1,
                            position: 'top',
                            align: 'start',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                font: { size: 11, weight: 'bold' }
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 10,
                            callbacks: {
                                label: function (context) {
                                    const label = context.dataset.label || '';
                                    const value = Number(context.raw) || 0;
                                    const total = (totals && totals[context.dataIndex] !== undefined && totals[context.dataIndex] !== null)
                                        ? Number(totals[context.dataIndex])
                                        : null;
                                    if (filter === 'attendance' && context.datasetIndex === 0 && total !== null) {
                                        const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                        return `${label}: ${value} dari ${total} (${percentage}%)`;
                                    }
                                    return `${label}: ${value}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            position: 'right',
                            suggestedMax: maxVal === 0 ? 1 : maxVal + 1,
                            ticks: { stepSize: 1, precision: 0, font: { size: 10, weight: '600' }, color: '#64748b' },
                            grid: { color: '#e2e8f0', borderDash: [4, 4] }
                        },
                        x: {
                            ticks: { font: { size: 10, weight: '600' }, color: '#64748b' },
                            grid: { color: '#f1f5f9' }
                        }
                    }
                }
            }
        };
    }

    function renderMobileChart(labels, data, totals, filter, extraSeries = {}) {
        const canvas = document.getElementById('mobileAttendanceChart');
        if (!canvas || typeof Chart === 'undefined') return;
        const ctx = canvas.getContext('2d');
        if (mobileChartInstance) mobileChartInstance.destroy();

        const { numericData, config } = buildChartConfig(labels, data, totals, filter, extraSeries);
        updateChartSubtitle(numericData, 'team');
        mobileChartInstance = new Chart(ctx, config);
    }

    function renderChart(labels, data, totals, filter, extraSeries = {}, scope = currentDataScope) {
        const { numericData, config } = buildChartConfig(labels, data, totals, filter, extraSeries);
        updateChartSubtitle(numericData, scope);

        const canvas = document.getElementById('attendanceChart');
        if (canvas && typeof Chart !== 'undefined') {
            const ctx = canvas.getContext('2d');
            if (chartInstance) chartInstance.destroy();
            chartInstance = new Chart(ctx, config);
        }

        if (scope === 'team') {
            renderMobileChart(labels, data, totals, filter, extraSeries);
        }
    }

    function loadChartData(filter, startDate, endDate, updateUrl = true, scope = currentDataScope) {
        showChartLoading();
        const activeFilter = filter || currentActiveFilter || 'attendance';
        const activeScope = scope === 'self' ? 'self' : 'team';
        currentActiveFilter = activeFilter;
        setActiveFilterTab(activeFilter);
        filterPresensiTable(false);

        const queryStr = `?filter=${encodeURIComponent(activeFilter)}&scope=${encodeURIComponent(activeScope)}&start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}&_ts=${Date.now()}`;

        fetch(`${chartDataUrl}${queryStr}`, {
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
            .then(async res => {
                if (!res.ok) {
                    const errBody = await res.json().catch(() => ({}));
                    throw new Error(errBody.message || ('HTTP ' + res.status));
                }
                return res.json();
            })
            .then(data => {
                if (data && data.success) {
                    renderChart(data.labels, data.data, data.totals, activeFilter, {
                        terlambats: data.terlambats
                    }, activeScope);

                    const suffix = activeScope === 'self' ? 'Saya' : 'Tim';
                    let titleText = `Grafik Kehadiran ${suffix}`;
                    if (activeFilter === 'izin') titleText = `Grafik Izin ${suffix}`;
                    else if (activeFilter === 'lembur') titleText = `Grafik Lembur ${suffix}`;

                    const titleEl = document.getElementById('chartTitle');
                    if (titleEl) titleEl.textContent = titleText;

                    if (activeScope === 'team') {
                        const mobileTitleEl = document.getElementById('mobileChartTitle');
                        if (mobileTitleEl) mobileTitleEl.textContent = titleText;
                    }

                    if (updateUrl) {
                        const url = new URL(window.location.href);
                        url.searchParams.set('filter', activeFilter);
                        url.searchParams.set('start_date', startDate);
                        url.searchParams.set('end_date', endDate);
                        window.history.pushState({}, '', url);
                    }
                }
            })
            .catch(err => {
                console.error('Gagal memuat data grafik:', err);
                const fallback = activeScope === 'self' ? initialSelfChartData : initialChartData;
                if (fallback && Array.isArray(fallback.labels)) {
                    renderChart(fallback.labels, fallback.data, fallback.totals, activeFilter, {
                        terlambats: fallback.terlambats
                    }, activeScope);
                }
                const prefix = activeScope === 'self' ? 'Data kehadiran pribadi Anda' : 'Data anggota divisi Anda';
                const errSub = `${prefix} • ${err.message}`;
                const subEl = document.getElementById('chartSubtitle');
                if (subEl) subEl.textContent = errSub;
            })
            .finally(() => hideChartLoading());
    }

    function refreshActiveChartSilently() {
        const startVal = document.getElementById('startDate')?.value || document.getElementById('mobileStartDate')?.value || defaultStartDate;
        const endVal = document.getElementById('endDate')?.value || document.getElementById('mobileEndDate')?.value || defaultEndDate;
        if (!startVal || !endVal || startVal > endVal) return;

        loadChartData(currentActiveFilter, startVal, endVal, false, currentDataScope);
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            clearTimeout(chartRefreshTimer);
            chartRefreshTimer = setTimeout(refreshActiveChartSilently, 250);
        }
    });

    window.addEventListener('focus', function () {
        clearTimeout(chartRefreshTimer);
        chartRefreshTimer = setTimeout(refreshActiveChartSilently, 250);
    });

    function syncDateInputs(startVal, endVal) {
        const dStart = document.getElementById('startDate');
        const dEnd = document.getElementById('endDate');
        const mStart = document.getElementById('mobileStartDate');
        const mEnd = document.getElementById('mobileEndDate');
        if (dStart && startVal) dStart.value = startVal;
        if (dEnd && endVal) dEnd.value = endVal;
        if (mStart && startVal) mStart.value = startVal;
        if (mEnd && endVal) mEnd.value = endVal;
    }

    window.changeChartFilter = function (filter) {
        currentActiveFilter = filter || 'attendance';
        setActiveFilterTab(currentActiveFilter);
        filterPresensiTable(true);

        const startVal = document.getElementById('startDate')?.value || document.getElementById('mobileStartDate')?.value || defaultStartDate;
        const endVal = document.getElementById('endDate')?.value || document.getElementById('mobileEndDate')?.value || defaultEndDate;
        loadChartData(currentActiveFilter, startVal, endVal, true, currentDataScope);
    };

    window.updateChartWithDateRange = function () {
        const start = document.getElementById('startDate')?.value;
        const end = document.getElementById('endDate')?.value;
        if (!start || !end) return;
        if (start > end) {
            showToast('Tanggal mulai tidak boleh melebihi tanggal akhir!', 'error');
            return;
        }
        syncDateInputs(start, end);
        loadChartData(currentActiveFilter, start, end, true, currentDataScope);
    };

    window.updateMobileChartWithDateRange = function () {
        const start = document.getElementById('mobileStartDate')?.value;
        const end = document.getElementById('mobileEndDate')?.value;
        if (!start || !end) return;
        if (start > end) {
            showToast('Tanggal mulai tidak boleh melebihi tanggal akhir!', 'error');
            return;
        }
        syncDateInputs(start, end);
        loadChartData(currentActiveFilter, start, end, true, currentDataScope);
    };

    function applyDefaultDateReset() {
        const now = new Date(new Date().getTime() - timeOffset);
        const today = new Date(now.toLocaleString('en-US', { timeZone: branchTimezone }));
        const sevenDaysAgo = new Date(today);
        sevenDaysAgo.setDate(today.getDate() - 6);
        const endStr = today.toISOString().split('T')[0];
        const startStr = sevenDaysAgo.toISOString().split('T')[0];

        syncDateInputs(startStr, endStr);
        loadChartData(currentActiveFilter, startStr, endStr, true, currentDataScope);
    }

    window.resetDateFilter = applyDefaultDateReset;
    window.resetMobileDateFilter = applyDefaultDateReset;

    let currentApproveId = null;
    let currentApproveType = 'time_off';
    let currentApproveKey = null;
    let currentRejectId = null;
    let currentRejectType = 'time_off';
    let currentRejectKey = null;
    let isSubmittingApproval = false;

    function formatRoleMetaText(position = '', division = '') {
        return [String(position || '').trim(), String(division || '').trim()].filter(Boolean).join(' • ');
    }

    window.openApproveModal = function (id, name = 'Karyawan', detail = 'Pengajuan', type = 'time_off', key = null, position = '', division = '') {
        currentApproveId = id;
        currentApproveType = type;
        currentApproveKey = key || `${type}-${id}`;
        document.getElementById('approveEmployeeName').innerText = name;

        const metaEl = document.getElementById('approveEmployeeMeta');
        const metaText = formatRoleMetaText(position, division);
        if (metaEl) {
            if (metaText) {
                metaEl.innerText = metaText;
                metaEl.classList.remove('hidden');
            } else {
                metaEl.innerText = '';
                metaEl.classList.add('hidden');
            }
        }

        document.getElementById('approveRequestDetail').innerText = detail;
        const modal = document.getElementById('approveModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeApproveModal = function () {
        if (isSubmittingApproval) return;
        const modal = document.getElementById('approveModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        currentApproveId = null;
        currentApproveType = 'time_off';
        currentApproveKey = null;
    };

    window.confirmApprove = function () {
        if (!currentApproveId || isSubmittingApproval) return;
        isSubmittingApproval = true;

        const targetKey = currentApproveKey;
        const btnConfirm = document.getElementById('btnConfirmApprove');
        const btnCancel = document.getElementById('btnCancelApprove');
        const originalHtml = btnConfirm.innerHTML;
        btnConfirm.disabled = true;
        if (btnCancel) btnCancel.disabled = true;
        btnConfirm.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">progress_activity</span><span>Memproses...</span>';

        fetch(`${approveBaseUrl}/${encodeURIComponent(currentApproveId)}`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ type: currentApproveType })
        })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || ('HTTP ' + res.status));
                }
                return data;
            })
            .then(data => {
                isSubmittingApproval = false;
                btnConfirm.disabled = false;
                if (btnCancel) btnCancel.disabled = false;
                btnConfirm.innerHTML = originalHtml;

                const modal = document.getElementById('approveModal');
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                currentApproveId = null;
                currentApproveType = 'time_off';
                currentApproveKey = null;

                if (data.success) {
                    removeApprovalItemFromDom(targetKey);
                    refreshActiveChartSilently();
                    showToast(data.message || 'Pengajuan berhasil disetujui.', 'success', 900);
                } else {
                    showToast(data.message || 'Gagal memproses pengajuan.', 'error');
                }
            })
            .catch(err => {
                isSubmittingApproval = false;
                btnConfirm.disabled = false;
                if (btnCancel) btnCancel.disabled = false;
                btnConfirm.innerHTML = originalHtml;
                showToast(err.message || 'Terjadi kesalahan saat menyetujui pengajuan.', 'error');
            });
    };

    window.showRejectModal = function (id, name, type = 'time_off', key = null, position = '', division = '') {
        currentRejectId = id;
        currentRejectType = type;
        currentRejectKey = key || `${type}-${id}`;
        document.getElementById('rejectEmployeeName').innerText = name;

        const metaEl = document.getElementById('rejectEmployeeMeta');
        const metaText = formatRoleMetaText(position, division);
        if (metaEl) {
            metaEl.innerText = metaText ? ` (${metaText})` : '';
        }

        document.getElementById('rejectReason').value = '';
        document.getElementById('rejectModal').classList.remove('hidden');
        document.getElementById('rejectModal').classList.add('flex');
    };

    window.closeRejectModal = function () {
        if (isSubmittingApproval) return;
        document.getElementById('rejectModal').classList.add('hidden');
        document.getElementById('rejectModal').classList.remove('flex');
        currentRejectId = null;
        currentRejectType = 'time_off';
        currentRejectKey = null;
    };

    window.confirmReject = function () {
        if (!currentRejectId || isSubmittingApproval) return;
        const reason = document.getElementById('rejectReason').value;
        if (!reason.trim()) {
            showToast('Alasan penolakan wajib diisi.', 'error');
            return;
        }

        const targetKey = currentRejectKey;
        isSubmittingApproval = true;
        const btnConfirm = document.getElementById('btnConfirmReject');
        const btnCancel = document.getElementById('btnCancelReject');
        const originalHtml = btnConfirm.innerHTML;
        btnConfirm.disabled = true;
        if (btnCancel) btnCancel.disabled = true;
        btnConfirm.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">progress_activity</span><span>Memproses...</span>';

        fetch(`${rejectBaseUrl}/${encodeURIComponent(currentRejectId)}`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ reason: reason, type: currentRejectType })
        })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || ('HTTP ' + res.status));
                }
                return data;
            })
            .then(data => {
                isSubmittingApproval = false;
                btnConfirm.disabled = false;
                if (btnCancel) btnCancel.disabled = false;
                btnConfirm.innerHTML = originalHtml;

                document.getElementById('rejectModal').classList.add('hidden');
                document.getElementById('rejectModal').classList.remove('flex');
                currentRejectId = null;
                currentRejectType = 'time_off';
                currentRejectKey = null;

                if (data.success) {
                    removeApprovalItemFromDom(targetKey);
                    refreshActiveChartSilently();
                    showToast(data.message || 'Pengajuan ditolak.', 'success', 900);
                } else {
                    showToast(data.message || 'Gagal menolak pengajuan.', 'error');
                }
            })
            .catch(err => {
                isSubmittingApproval = false;
                btnConfirm.disabled = false;
                if (btnCancel) btnCancel.disabled = false;
                btnConfirm.innerHTML = originalHtml;
                showToast(err.message || 'Terjadi kesalahan saat menolak pengajuan.', 'error');
            });
    };

    function renderPresensiPagination(matchedRows) {
        const totalMatched = matchedRows.length;
        const totalPages = Math.max(1, Math.ceil(totalMatched / PRESENSI_PER_PAGE));
        const catLabelLower = getPresensiCategoryLabel(currentActiveFilter).toLowerCase();

        if (presensiCurrentPage > totalPages) {
            presensiCurrentPage = totalPages;
        }
        if (presensiCurrentPage < 1) {
            presensiCurrentPage = 1;
        }

        const startIdx = (presensiCurrentPage - 1) * PRESENSI_PER_PAGE;
        const endIdx = startIdx + PRESENSI_PER_PAGE;

        matchedRows.forEach((row, idx) => {
            const onPage = idx >= startIdx && idx < endIdx;
            row.style.display = onPage ? '' : 'none';
            const noCell = row.querySelector('.presensi-row-no');
            if (noCell && onPage) {
                noCell.textContent = idx + 1;
            }
        });

        const emptyFilteredRow = document.getElementById('presensiEmptyFilteredRow');
        const emptyFilteredText = document.getElementById('presensiEmptyFilteredText');
        if (emptyFilteredRow) {
            emptyFilteredRow.classList.toggle('hidden', totalMatched > 0);
        }
        if (emptyFilteredText && totalMatched === 0) {
            emptyFilteredText.textContent = `Belum ada data ${catLabelLower}`;
        }

        const infoEl = document.getElementById('presensiPaginationInfo');
        if (infoEl) {
            if (totalMatched === 0) {
                infoEl.textContent = `Belum ada data ${catLabelLower}`;
            } else {
                infoEl.textContent = `Menampilkan ${startIdx + 1}-${Math.min(endIdx, totalMatched)} dari ${totalMatched} data ${catLabelLower} (maks. 10 / halaman)`;
            }
        }

        const prevBtn = document.getElementById('presensiPrevBtn');
        const nextBtn = document.getElementById('presensiNextBtn');
        const pageNumsEl = document.getElementById('presensiPageNumbers');

        if (prevBtn) prevBtn.disabled = presensiCurrentPage <= 1 || totalMatched === 0;
        if (nextBtn) nextBtn.disabled = presensiCurrentPage >= totalPages || totalMatched === 0;

        if (pageNumsEl) {
            pageNumsEl.innerHTML = '';
            for (let p = 1; p <= totalPages; p++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = String(p);
                btn.className = p === presensiCurrentPage
                    ? 'px-2.5 py-1 rounded text-[11px] font-bold bg-[#0F6A3A] text-white cursor-pointer'
                    : 'px-2.5 py-1 rounded text-[11px] font-semibold text-slate-500 hover:bg-slate-100 cursor-pointer';
                btn.addEventListener('click', () => {
                    presensiCurrentPage = p;
                    filterPresensiTable(false);
                });
                pageNumsEl.appendChild(btn);
            }
        }
    }

    function filterPresensiTable(resetPage = true) {
        if (resetPage) {
            presensiCurrentPage = 1;
        }

        updatePresensiHeaderMeta();

        const yearVal = document.getElementById('presensiYearFilter')?.value || '';
        const searchVal = (document.getElementById('presensiSearchInput')?.value || '').trim().toLowerCase();
        const allRows = Array.from(document.querySelectorAll('#presensiTerbaruTable tbody tr.presensi-row'));
        const matchedRows = [];

        allRows.forEach(row => {
            const rowScope = row.getAttribute('data-scope') || 'team';
            const rowCategory = row.getAttribute('data-category') || 'attendance';
            const rowYear = row.getAttribute('data-year') || '';
            const rowSearch = row.getAttribute('data-search') || '';

            row.style.display = 'none';

            if (rowScope !== currentDataScope) return;
            if (!rowYear && !rowSearch) return;
            if (rowCategory !== currentActiveFilter) return;

            const matchYear = !yearVal || rowYear === yearVal;
            const matchSearch = !searchVal || rowSearch.includes(searchVal);
            if (matchYear && matchSearch) {
                matchedRows.push(row);
            }
        });

        renderPresensiPagination(matchedRows);
    }

    document.addEventListener('DOMContentLoaded', function () {
        syncDateInputs(defaultStartDate, defaultEndDate);

        function initDashboardCharts() {
            renderChart(
                initialChartData.labels || [],
                initialChartData.data || [],
                initialChartData.totals || [],
                initialFilterType,
                { terlambats: initialChartData.terlambats },
                'team'
            );
            loadChartData(initialFilterType, defaultStartDate, defaultEndDate, false, currentDataScope);
        }

        setActiveFilterTab(initialFilterType);

        currentDataScope = localStorage.getItem('atasan_preferred_scope') === 'self' ? 'self' : 'team';
        applyScopeUi(currentDataScope);

        const activeChartEl = window.innerWidth < 768
            ? document.getElementById('mobileAttendanceChart')
            : document.getElementById('attendanceChart');

        if (activeChartEl && 'IntersectionObserver' in window) {
            let chartInitialized = false;
            const obs = new IntersectionObserver((entries) => {
                if (!chartInitialized && entries.some(entry => entry.isIntersecting)) {
                    chartInitialized = true;
                    obs.disconnect();
                    initDashboardCharts();
                }
            }, { rootMargin: '120px' });
            obs.observe(activeChartEl);
        } else {
            initDashboardCharts();
        }

        document.querySelectorAll('.btn-approve-req').forEach(btn => {
            btn.addEventListener('click', function () {
                window.openApproveModal(
                    this.dataset.id,
                    this.dataset.name || 'Karyawan',
                    this.dataset.detail || 'Pengajuan',
                    this.dataset.type || 'time_off',
                    this.dataset.key || null,
                    this.dataset.position || '',
                    this.dataset.division || ''
                );
            });
        });

        document.querySelectorAll('.btn-reject-req').forEach(btn => {
            btn.addEventListener('click', function () {
                window.showRejectModal(
                    this.dataset.id,
                    this.dataset.name || 'Karyawan',
                    this.dataset.type || 'time_off',
                    this.dataset.key || null,
                    this.dataset.position || '',
                    this.dataset.division || ''
                );
            });
        });

        document.getElementById('presensiYearFilter')?.addEventListener('change', () => filterPresensiTable(true));
        document.getElementById('presensiSearchInput')?.addEventListener('input', () => filterPresensiTable(true));
        document.getElementById('presensiPrevBtn')?.addEventListener('click', () => {
            if (presensiCurrentPage > 1) {
                presensiCurrentPage--;
                filterPresensiTable(false);
            }
        });
        document.getElementById('presensiNextBtn')?.addEventListener('click', () => {
            presensiCurrentPage++;
            filterPresensiTable(false);
        });

        filterPresensiTable(true);
    });
</script>
@endpush
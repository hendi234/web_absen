@extends('layouts.app')

@section('content')

@php
$user = $user ?? auth()->user();
$timezone = $user?->employe?->cabang?->timezone ?? ($timezone ?? config('app.timezone'));
$totalHadir = $totalHadirBulanIni ?? 0;
$totalHadirPending = $totalHadirPendingBulanIni ?? 0;
$totalIzin = $totalIzinBulanIni ?? 0;
$izinPending = $totalIzinPending ?? 0;
$totalLembur = $totalLemburBulanIni ?? 0;
$lemburPending = $totalLemburPending ?? 0;
$sisaCuti = $sisaCuti ?? 12;
$tahunAktif = $currentYear ?? (int) \Carbon\Carbon::now($timezone)->year;
$daftarTahun = $availableYears ?? collect([$tahunAktif]);
$periodeBulanText = $periodeBulanLabel ?? \Carbon\Carbon::now($timezone)->locale('id')->translatedFormat('F Y');
$namaBulanText = $namaBulanLabel ?? \Carbon\Carbon::now($timezone)->locale('id')->translatedFormat('F');

$serverTimeIso = \Carbon\Carbon::now($timezone)->toIso8601String();
$menuCutiIzinUrl = $cutiIzinUrl ?? (\Illuminate\Support\Facades\Route::has('shared.time-off.index') ?
route('shared.time-off.index') : route('shared.request.index', ['type' => 'cuti-izin']));
$menuLemburUrl = $lemburUrl ?? (\Illuminate\Support\Facades\Route::has('shared.overtime.index') ?
route('shared.overtime.index') : (\Illuminate\Support\Facades\Route::has('shared.lembur.index') ?
route('shared.lembur.index') : route('shared.request.index', ['type' => 'lembur'])));

$formatDurasiMenit = function ($menit) {
$totalMenit = abs((int) $menit);
$jam = floor($totalMenit / 60);
$sisaMenit = $totalMenit % 60;
return $jam > 0 ? "{$jam}j {$sisaMenit}m" : "{$sisaMenit}m";
};

$hasShiftUser = isset($shift) && $shift !== null;
$statusTerlambatHariIni = $hasShiftUser && (
    ($isTerlambatHariIni ?? false)
    || ((bool) ($todayAbsensi->is_terlambat ?? false))
    || ((int) ($todayAbsensi->menit_terlambat ?? 0) > 0)
);
$isPulangCepatHariIni = $hasShiftUser && (bool) ($isPulangCepatHariIni ?? false);

$durasiTerlambatHariIni = $formatDurasiMenit(
($menitTerlambatHariIni ?? 0) > 0
? $menitTerlambatHariIni
: ($todayAbsensi->menit_terlambat ?? 0)
);

$isDivisiLapangan = (bool) ($user?->employe?->division?->is_lapangan ?? false);
@endphp

{{-- ============================================================== --}}
{{-- MOBILE (< md) — GREEN TOP, WHITE BOTTOM (BSI STYLE) --}}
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
                <h1 class="text-[9px] font-bold text-white tracking-wide leading-tight">PT ARTHUR TEKNIK<br>INDOPRIMA
                </h1>
            </div>

            <div class="flex items-center gap-2">
                <div class="text-right">
                    <h2 class="text-[10px] font-bold text-white leading-tight uppercase tracking-wider drop-shadow-sm">
                        {{ strtoupper(explode(' ', $user->name ?? 'KARYAWAN')[0]) }}
                    </h2>
                    <p class="text-[9px] text-white/80 font-medium mt-0.5">
                        {{ $user->employe?->position && $user->employe->position !== '-' ? $user->employe->position :
                        'Karyawan' }}
                    </p>
                </div>
                <div
                    class="w-10 h-10 rounded-full bg-white/20 border border-white flex items-center justify-center overflow-hidden shadow-md shrink-0">
                    @if($user && $user->avatar_url)
                    <img class="w-full h-full object-cover" src="{{ asset('storage/karyawan/' . $user->avatar_url) }}"
                        alt="{{ $user->name }}" loading="lazy" decoding="async" width="40" height="40"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <span class="material-symbols-outlined text-[24px] text-white" style="display: none;">person</span>
                    @else
                    <span class="material-symbols-outlined text-[24px] text-white">person</span>
                    @endif
                </div>
            </div>
        </div>

        @if(!$isDivisiLapangan)
        {{-- Kartu Absen Hari Ini — Tampil untuk karyawan non-Divisi Lapangan --}}
        <div class="bg-white rounded-2xl shadow-lg text-center text-slate-800 overflow-hidden">
            <div class="p-5 pb-4">

                {{-- INFO SHIFT / JADWAL FLEKSIBEL (MOBILE) --}}
                <div class="flex flex-wrap justify-center gap-1.5 mb-2">
                    @if($shift)
                        @php
                            $isShiftCrossDayHome = \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i:s') < \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i:s');
                        @endphp
                        <span
                            class="px-2.5 py-1 bg-emerald-50 text-[#0F6A3A] text-[10px] font-bold rounded-lg border border-emerald-200/80">
                            Shift: {{ $shift->nama_shift }} ({{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }} -
                            {{ \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') }})
                        </span>
                        @if($isShiftCrossDayHome)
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

                @if($isCrossDay && ($isSedangBekerja ?? false) && $absenMasukToday)
                <h3 class="text-[15px] font-bold text-slate-800">Absen Berjalan (Lintas Hari)</h3>
                <div class="mt-1.5 mb-2 mx-auto inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[10.5px] font-bold">
                    <span class="material-symbols-outlined text-[13px]">nightlight</span>
                    <span>Sesi aktif sejak kemarin ({{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->locale('id')->translatedFormat('d M • H:i') }})</span>
                </div>
                @else
                <h3 class="text-[15px] font-bold text-slate-800 mb-2">Absen Hari Ini</h3>
                @endif

                @php
                    $isSedangBekerjaHome = (bool) ($isSedangBekerja ?? ((bool) $statusMasuk && !(bool) $statusPulang));
                    $isWindowOpenHome = (bool) ($checkInWindowStatus['is_open'] ?? true);
                    $windowOpensAtHome = $checkInWindowStatus['opens_at_formatted'] ?? null;
                    $canClockInHome = $isLapangan ? true : (!(bool) $statusMasuk && $isWindowOpenHome);
                    $canClockOutHome = $isSedangBekerjaHome;
                    $homeIsOor = (bool) ($todayIsOutOfRadius ?? ($todayAbsensi->is_out_of_radius ?? false));
                    $homeApprovalStatus = $todayApprovalStatus ?? ($todayAbsensi->approval_status ?? null);
                @endphp

                {{-- LOGIKA STATUS TERPADU (MOBILE) --}}
                @if($statusMasuk || (isset($todayAbsensi) && $todayAbsensi->absenMasuk))
                <div class="mb-2 flex flex-wrap items-center justify-center gap-1.5">
                    @if($isPulangCepatHariIni)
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
                    @elseif(!$isSedangBekerjaHome && (isset($todayAbsensi) && $todayAbsensi->absenKeluar))
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-[#0F6A3A] text-[10px] font-bold rounded-lg border border-emerald-200 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">check_circle</span>
                        Selesai
                    </span>
                    @else
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-[#0F6A3A] text-[10px] font-bold rounded-lg border border-emerald-200 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">check_circle</span>
                        Tepat Waktu
                    </span>
                    @endif

                    @if($homeIsOor && $homeApprovalStatus === 'pending')
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-lg border border-amber-300 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">pending_actions</span>
                        Menunggu ACC Luar Radius
                    </span>
                    @elseif($homeIsOor && $homeApprovalStatus === 'rejected')
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-lg border border-rose-200 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">cancel</span>
                        Luar Radius Ditolak
                    </span>
                    @endif
                </div>
                @endif

                <div class="flex items-center justify-between px-1 mt-4">
                    {{-- Sisi Kiri: Absen Masuk --}}
                    <div class="flex flex-col items-center w-[42%]">
                        <div
                            class="flex items-center justify-center text-slate-800 font-extrabold text-[18px] mb-3 gap-1">
                            <span class="material-symbols-outlined text-[24px] {{ $canClockInHome ? 'text-[#0F6A3A]' : 'text-slate-400' }}">login</span>
                            @if($absenMasukToday)
                            <span
                                class="text-[10px] font-bold text-[#0F6A3A] bg-emerald-100 px-1.5 py-0.5 rounded-md border border-emerald-200 text-center leading-tight">
                                {{
                                \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')
                                }}
                                @if($isLapangan || $isCrossDay)
                                <br>
                                <span class="text-[8px] font-medium opacity-80">{{
                                    \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('d
                                    M') }}</span>
                                @endif
                            </span>
                            @endif
                        </div>
                        @if($canClockInHome)
                        <a href="{{ route('shared.absensi.form-masuk') }}"
                            class="bg-[#0F6A3A] hover:bg-[#0c552e] text-white text-[11px] font-semibold py-2.5 w-full rounded-lg shadow-sm text-center transition-colors duration-150 block">
                            {{ $isLapangan && $statusMasuk ? 'Sesi Baru' : 'Absen Masuk' }}
                        </a>
                        @elseif(!$statusMasuk && !$isWindowOpenHome && $windowOpensAtHome)
                        <span
                            class="bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold py-2 px-1.5 w-full rounded-lg text-center block cursor-not-allowed select-none leading-tight">
                            Absen Masuk Dibuka Pukul {{ $windowOpensAtHome }}
                        </span>
                        @else
                        <span
                            class="bg-slate-100 text-slate-400 border border-slate-200 text-[11px] font-semibold py-2.5 w-full rounded-lg text-center block cursor-not-allowed select-none">
                            {{ $statusPulang ? 'Selesai' : 'Sudah Masuk' }}
                        </span>
                        @endif
                    </div>

                    <div class="flex gap-1 mb-5">
                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                    </div>

                    {{-- Sisi Kanan: Absen Pulang --}}
                    <div class="flex flex-col items-center w-[42%]">
                        <div
                            class="flex items-center justify-center text-slate-800 font-extrabold text-[18px] mb-3 gap-1">
                            <span class="material-symbols-outlined text-[24px] {{ $canClockOutHome ? 'text-teal-700' : 'text-slate-400' }}">logout</span>
                            @if($absenKeluarToday)
                            <span
                                class="text-[10px] font-bold text-teal-800 bg-teal-100 px-1.5 py-0.5 rounded-md border border-teal-200 text-center leading-tight">
                                {{
                                \Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i')
                                }}
                                @if($isLapangan || $isCrossDay)
                                <br>
                                <span class="text-[8px] font-medium opacity-80">{{
                                    \Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('d
                                    M') }}</span>
                                @endif
                            </span>
                            @endif
                        </div>
                        @if($canClockOutHome)
                        <a href="{{ route('shared.absensi.form-keluar') }}"
                            class="bg-teal-700 hover:bg-teal-800 text-white text-[11px] font-semibold py-2.5 w-full rounded-lg shadow-sm text-center transition-colors duration-150 block">
                            Absen Pulang
                        </a>
                        @else
                        <span
                            class="bg-slate-100 text-slate-400 border border-slate-200 text-[11px] font-semibold py-2.5 w-full rounded-lg text-center block cursor-not-allowed select-none">
                            {{ $statusPulang ? 'Sudah Pulang' : 'Belum Masuk' }}
                        </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-center gap-1 text-[10px] text-white bg-[#0F6A3A] py-2.5">
                <span class="material-symbols-outlined text-[14px]">history</span>
                <span>Presensi: {{ $absenDate->translatedFormat('d M Y') }} ({{
                    \Carbon\Carbon::now($timezone)->format('H:i') }})</span>
            </div>
        </div>
        @endif
    </div>

    {{-- Bagian Bawah: Background Putih / Abu-abu Muda --}}
    <div class="px-4 pb-2 pt-6 relative z-10">

        {{-- MENU UTAMA --}}
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-4 mb-6">
            <div class="flex items-center justify-between mb-4 px-1">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-[#0F6A3A] text-white flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-base">grid_view</span>
                    </div>
                    <h2 class="text-sm font-bold text-slate-800">Menu Utama</h2>
                </div>
                <span class="text-[10px] font-semibold text-slate-400">Akses Cepat</span>
            </div>

            <div class="grid grid-cols-4 gap-y-3.5 gap-x-1.5 text-center">
                <a href="{{ route('shared.absensi.index') }}" class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-emerald-100/90 border border-emerald-200/80 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <circle cx="18" cy="18" r="14" fill="#0F6A3A" />
                            <path d="m12 18.2 4 4 8.5-8.5" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Presensi</span>
                </a>

                <a href="{{ route('shared.absensi.history') }}" class="flex flex-col items-center group py-0.5 min-w-0">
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

                <a href="{{ route('shared.reimbursement.index') }}"
                    class="flex flex-col items-center group py-0.5 min-w-0">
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

                <a href="{{ route('shared.kasbon.index') }}" class="flex flex-col items-center group py-0.5 min-w-0">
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

                <a href="{{ route('shared.slip-gaji.index') }}" class="flex flex-col items-center group py-0.5 min-w-0">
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

                <button type="button" onclick="openKaryawanOtherMenusModal()"
                    class="flex flex-col items-center group py-0.5 min-w-0 cursor-pointer">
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
                </button>
            </div>
        </div>

        {{-- Kabar & Pengumuman Perusahaan - MOBILE --}}
        <div class="mt-2 w-full min-w-0 cv-auto">
            <div class="flex items-center justify-between gap-3 mb-3 px-1">
                <h2 class="flex min-w-0 items-center gap-1.5 text-sm font-bold text-slate-800">
                    <span class="material-symbols-outlined text-lg text-[#0F6A3A]">campaign</span>
                    <span class="truncate">Kabar &amp; Pengumuman Perusahaan</span>
                </h2>
                <a href="{{ route('shared.pengumuman.index') }}"
                    class="shrink-0 text-xs font-bold text-[#0F6A3A] hover:underline">
                    Lihat Semua &gt;
                </a>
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
                    $gambarUrl = $item->gambar ? asset('storage/' . ltrim($item->gambar, '/'))
                    : null;
                    @endphp

                    <a href="{{ route('shared.pengumuman.show', $item->id) }}"
                        class="group block w-[88vw] sm:w-[400px] shrink-0 snap-center overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-md transition">
                        <div class="relative h-48 w-full overflow-hidden bg-gradient-to-br from-[#0F6A3A] to-teal-600">
                            @if($gambarUrl)
                            <img src="{{ $gambarUrl }}" alt="{{ $item->judul }}"
                                class="absolute inset-0 h-full w-full object-cover" loading="lazy" decoding="async"
                                onerror="this.style.display='none';">
                            @else
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-white">
                                <span class="material-symbols-outlined text-5xl">campaign</span>
                                <span class="mt-2 text-xs font-semibold">Informasi Perusahaan</span>
                            </div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-black/20"></div>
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
                                    <span>{{ ($item->tanggal_publikasi ?? $item->created_at)?->translatedFormat('d M Y')
                                        ?? 'Informasi terbaru' }}</span>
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
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">Informasi terbaru dari perusahaan akan
                            ditampilkan di sini.</p>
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

    {{-- FULL-SCREEN MENU LAINNYA KARYAWAN (KHUSUS MENU KARYAWAN) --}}
    <div id="karyawanOtherMenusModal"
        class="fixed inset-0 z-[70] hidden flex-col bg-gradient-to-b from-emerald-50/95 via-slate-50 to-slate-100 text-slate-800 overflow-y-auto">
        {{-- Top Bar Fullscreen --}}
        <div class="sticky top-0 z-10 flex items-center justify-between bg-[#0F6A3A] text-white px-4 py-3.5 shadow-md">
            <button type="button" onclick="closeKaryawanOtherMenusModal()"
                class="inline-flex items-center gap-1.5 text-sm font-bold text-white hover:text-emerald-100 transition py-1 pr-2 cursor-pointer">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
                <span>Kembali</span>
            </button>

            <h3 class="text-sm font-extrabold tracking-wide">Menu Lainnya</h3>

            <button type="button" onclick="closeKaryawanOtherMenusModal()"
                class="inline-flex items-center gap-1 text-xs font-bold text-white hover:bg-white/25 bg-white/15 border border-white/25 px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                <span>Tutup</span>
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        {{-- Konten Fullscreen Menu Lainnya Karyawan --}}
        <div class="p-4 pb-10 space-y-4">
            <div class="bg-white rounded-3xl border border-emerald-100/90 shadow-sm p-4">
                <div class="flex items-center justify-between mb-4 px-0.5">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-emerald-100 text-[#0F6A3A] flex items-center justify-center">
                            <span class="material-symbols-outlined text-base">apps</span>
                        </div>
                        <span class="text-xs font-extrabold text-slate-700">Fitur Tambahan Karyawan</span>
                    </div>
                    <span
                        class="text-[10px] font-semibold text-[#0F6A3A] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200/80">
                        PT Arthur Teknik
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-y-4 gap-x-2 text-center">
                    <a href="{{ route('profile.index') }}" class="flex flex-col items-center py-1 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 text-[#0F6A3A] flex items-center justify-center mb-1.5 transition">
                            <span class="material-symbols-outlined text-2xl">person</span>
                        </div>
                        <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Profil</span>
                    </a>

                    <a href="{{ route('shared.kalender.index') }}" class="flex flex-col items-center py-1 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-teal-50 border border-teal-100 text-teal-700 flex items-center justify-center mb-1.5 transition">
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

            <button type="button" onclick="closeKaryawanOtherMenusModal()"
                class="w-full py-3 rounded-2xl bg-white border border-emerald-200/80 text-[#0F6A3A] text-xs font-bold shadow-2xs hover:bg-emerald-50 transition flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Kembali ke Dashboard</span>
            </button>
        </div>
    </div>
    </div>


    {{-- ============================================================== --}}
    {{-- TABLET & LAPTOP (>= md) — TIME-OFF INSPIRED GREEN & CLEAN --}}
    {{-- ============================================================== --}}
    <div class="hidden md:block pb-10 text-slate-800 cv-auto">
        <div class="space-y-6">

            {{-- BANNER PERINGATAN REGISTRASI WAJAH (DESKTOP) --}}
            @if($user->employe && !$user->employe->face_descriptor)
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

            {{-- HEADER BANNER HIJAU ALA TIME OFF --}}
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex items-center justify-between flex-wrap gap-4">
                <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
                </div>
                <div
                    class="pointer-events-none absolute right-36 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
                </div>

                <div class="relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                            Selamat Datang, {{ $user->name ?? 'Karyawan' }} 👋
                        </h1>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-50 border border-white/20">
                            Dashboard Karyawan
                        </span>
                    </div>
                    <p class="text-xs lg:text-sm text-emerald-50/90 mt-1.5">
                        <span id="live-date-d"></span>
                    </p>

                    @if($shift)
                    <div
                        class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 bg-white/15 border border-white/20 text-white rounded-xl text-xs font-semibold">
                        <span class="material-symbols-outlined text-sm">schedule</span>
                        Shift Anda: {{ $shift->nama_shift }} ({{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')
                        }} - {{ \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') }})
                    </div>
                    @else
                    <div
                        class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 bg-white/15 border border-white/20 text-white rounded-xl text-xs font-semibold">
                        <span class="material-symbols-outlined text-sm">all_inclusive</span>
                        Jadwal Fleksibel (Tanpa Shift)
                    </div>
                    @endif
                </div>

                <div class="relative z-10 flex items-center gap-2.5 shrink-0">
                    <a href="{{ $menuCutiIzinUrl }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white text-[#0F6A3A] hover:bg-emerald-50 text-xs lg:text-sm font-extrabold rounded-xl shadow-sm transition">
                        <span class="material-symbols-outlined text-[18px]">event_note</span>
                        <span>Cuti &amp; Izin</span>
                    </a>
                    <a href="{{ route('shared.absensi.history') }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white text-xs lg:text-sm font-bold rounded-xl border border-white/20 transition">
                        <span class="material-symbols-outlined text-[18px]">history</span>
                        <span>Riwayat Absen</span>
                    </a>
                </div>
            </div>

            {{-- KARTU AKSI CEPAT ABSEN & RINGKASAN HADIR --}}
            @php
                $isSedangBekerjaDesk = (bool) ($isSedangBekerja ?? ((bool) $statusMasuk && !(bool) $statusPulang));
                $isSedangBekerjaDesk = (bool) ($isSedangBekerja ?? ((bool) $statusMasuk && !(bool) $statusPulang));
                $isWindowOpenDesk = (bool) ($checkInWindowStatus['is_open'] ?? true);
                $windowOpensAtDesk = $checkInWindowStatus['opens_at_formatted'] ?? null;
                $canClockInDesk = $isLapangan ? true : (!(bool) $statusMasuk && $isWindowOpenDesk);
                $canClockOutDesk = $isSedangBekerjaDesk;
                $deskIsOor = (bool) ($todayIsOutOfRadius ?? ($todayAbsensi->is_out_of_radius ?? false));
                $deskApprovalStatus = $todayApprovalStatus ?? ($todayAbsensi->approval_status ?? null);
            @endphp
            @if($isCrossDay && $isSedangBekerjaDesk && $absenMasukToday)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900 shadow-2xs">
                <div class="flex items-center gap-2 font-bold">
                    <span class="material-symbols-outlined text-amber-600 text-lg">nightlight</span>
                    <span>Sesi Aktif Sejak Kemarin ({{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->locale('id')->translatedFormat('d M Y • H:i') }}) — Klik Absen Pulang untuk Menyelesaikan</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10.5px] font-extrabold">Lintas Hari</span>
            </div>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 lg:gap-5">
                @if($canClockInDesk)
                <a href="{{ route('shared.absensi.form-masuk') }}"
                    class="group rounded-2xl bg-gradient-to-br from-[#0F6A3A] to-emerald-700 text-white p-5 shadow-md hover:shadow-lg transition-colors duration-150 block relative overflow-hidden">
                    <div class="flex items-start justify-between relative z-10">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-100">Absen Masuk</p>
                            <p class="text-2xl lg:text-3xl font-black mt-1">{{ $isLapangan && $statusMasuk ? 'Sesi Baru' : 'Klik Disini' }}</p>
                            <p class="text-[11px] text-emerald-100/90 mt-1.5">{{ $isLapangan && $isSedangBekerjaDesk ? 'Lupa pulang? Sesi aktif lama otomatis ditutup' : ($isLapangan && $statusMasuk ? 'Mulai sesi lapangan berikutnya' : 'Belum absen masuk') }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            @if($absenMasukToday)
                            <span
                                class="text-[10px] font-bold text-white bg-black/25 px-2 py-1 rounded-md text-center leading-tight">
                                {{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i') }}
                                @if($isLapangan || $isCrossDay)
                                <br>
                                <span class="text-[8px] font-medium opacity-90">{{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('d M') }}</span>
                                @endif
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
                        <span>{{ $isLapangan && $statusMasuk ? 'Sesi sebelumnya: ' . $clockIn : 'Belum absen' }}</span>
                    </div>
                </a>
                @elseif(!$statusMasuk && !$isWindowOpenDesk && $windowOpensAtDesk)
                <div
                    class="rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-900 p-5 shadow-xs block relative overflow-hidden cursor-not-allowed select-none">
                    <div class="flex items-start justify-between relative z-10">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Absen Masuk</p>
                            <p class="text-xl lg:text-2xl font-black text-amber-900 mt-1">Absen Masuk Dibuka Pukul {{ $windowOpensAtDesk }}</p>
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
                            <p class="text-2xl lg:text-3xl font-black text-slate-600 mt-1">{{ $statusPulang ? 'Selesai' : 'Sudah Masuk' }}</p>
                            @if($shift)
                                @if($statusTerlambatHariIni)
                                <p class="text-[11px] font-bold text-rose-600 mt-1.5 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">error</span>
                                    Terlambat {{ $durasiTerlambatHariIni }}
                                </p>
                                @else
                                <p class="text-[11px] font-bold text-emerald-700 mt-1.5 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                    Tepat Waktu
                                </p>
                                @endif
                            @else
                                <p class="text-[11px] font-bold text-emerald-700 mt-1.5 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                    Sudah Absen
                                </p>
                            @endif
                            @if($deskIsOor && $deskApprovalStatus === 'pending')
                            <span class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 border border-amber-300 text-amber-800 text-[10px] font-bold">
                                <span class="material-symbols-outlined text-[12px]">pending_actions</span>
                                Menunggu ACC Luar Radius
                            </span>
                            @elseif($deskIsOor && $deskApprovalStatus === 'rejected')
                            <span class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-100 border border-rose-200 text-rose-700 text-[10px] font-bold">
                                <span class="material-symbols-outlined text-[12px]">cancel</span>
                                Luar Radius Ditolak
                            </span>
                            @endif
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            @if($absenMasukToday)
                            <span
                                class="text-[10px] font-bold text-emerald-800 bg-emerald-100 border border-emerald-200 px-2 py-1 rounded-md text-center leading-tight">
                                {{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i') }}
                                @if($isLapangan || $isCrossDay)
                                <br>
                                <span class="text-[8px] font-medium opacity-90">{{ \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('d M') }}</span>
                                @endif
                            </span>
                            @endif
                            <div class="w-10 h-10 rounded-xl bg-slate-200/80 border border-slate-300/60 flex items-center justify-center shrink-0 text-slate-400">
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

                @if($canClockOutDesk)
                <a href="{{ route('shared.absensi.form-keluar') }}"
                    class="group rounded-2xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white p-5 shadow-md hover:shadow-lg transition-colors duration-150 block relative overflow-hidden">
                    <div class="flex items-start justify-between relative z-10">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-teal-100">Absen Pulang</p>
                            <p class="text-2xl lg:text-3xl font-black mt-1">Klik Disini</p>
                            <p class="text-[11px] text-teal-50/90 mt-1.5">{{ $isCrossDay ? 'Sesi shift berjalan (lintas hari)' : 'Sesi aktif — klik untuk absen pulang' }}</p>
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
                            <p class="text-2xl lg:text-3xl font-black text-slate-600 mt-1">{{ $statusPulang ? 'Sudah Pulang' : 'Belum Masuk' }}</p>
                            <p class="text-[11px] text-slate-500 mt-1.5">{{ $statusPulang ? 'Sudah absen (' . $clockOut . ')' : 'Silakan absen masuk terlebih dahulu' }}</p>
                            @if($isPulangCepatHariIni)
                            <p class="text-[11px] font-bold text-amber-600 mt-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">warning</span>
                                Pulang Cepat
                            </p>
                            @endif
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            @if($absenKeluarToday)
                            <span
                                class="text-[10px] font-bold text-teal-800 bg-teal-100 border border-teal-200 px-2 py-1 rounded-md text-center leading-tight">
                                {{ \Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i') }}
                                @if($isLapangan || $isCrossDay)
                                <br>
                                <span class="text-[8px] font-medium opacity-90">{{ \Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('d M') }}</span>
                                @endif
                            </span>
                            @endif
                            <div class="w-10 h-10 rounded-xl bg-slate-200/80 border border-slate-300/60 flex items-center justify-center shrink-0 text-slate-400">
                                <span class="material-symbols-outlined text-lg">logout</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 text-[11px] mt-3.5 text-slate-500 font-medium relative z-10">
                        <span class="material-symbols-outlined text-xs {{ $statusPulang ? 'text-emerald-600' : 'text-slate-400' }}">{{ $statusPulang ? 'check_circle' : 'schedule' }}</span>
                        <span>{{ $statusPulang ? 'Sudah pulang' : 'Belum ada sesi aktif' }}</span>
                    </div>
                </div>
                @endif
            </div>

            {{-- RINGKASAN HADIR, IZIN, LEMBUR & SISA CUTI (MODE SELAIN HP) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-emerald-100/90 hover:border-emerald-200 hover:shadow-md flex items-center gap-4 transition-colors duration-200">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#0F6A3A] to-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">event_available</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Hadir Bulan Ini</p>
                        <p class="text-xl font-black text-slate-800 mt-0.5">{{ $totalHadir }} Hari</p>
                        @if($totalHadirPending > 0)
                        <p class="text-[11px] font-bold text-amber-600 mt-1">{{ $totalHadirPending }} hari menunggu ACC</p>
                        @else
                        <p class="text-[11px] text-slate-400 mt-1">Total kehadiran ({{ $periodeBulanText }})</p>
                        @endif
                    </div>
                </div>

                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-amber-100/90 hover:border-amber-200 hover:shadow-md flex items-center gap-4 transition-colors duration-200">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">assignment_late</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Izin Bulan Ini</p>
                        <p class="text-xl font-black text-slate-800 mt-0.5">{{ $totalIzin }}</p>
                        <p class="text-[11px] text-slate-400 mt-1">{{ $izinPending > 0 ? $izinPending . ' pending' :
                            $namaBulanText }}</p>
                    </div>
                </div>

                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-teal-100/90 hover:border-teal-200 hover:shadow-md flex items-center gap-4 transition-colors duration-200">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">timer</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Lembur Bulan Ini</p>
                        <p class="text-xl font-black text-slate-800 mt-0.5">{{ $totalLembur }}</p>
                        <p class="text-[11px] text-slate-400 mt-1">{{ $lemburPending > 0 ? $lemburPending . ' pending'
                            : $namaBulanText }}</p>
                    </div>
                </div>

                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-indigo-100/90 hover:border-indigo-200 hover:shadow-md flex items-center gap-4 transition-colors duration-200">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">beach_access</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Sisa Cuti</p>
                        <p class="text-xl font-black text-indigo-700 mt-0.5">{{ $sisaCuti }} Hari</p>
                        <p class="text-[11px] text-slate-400 mt-1">Tahun {{ $tahunAktif }}</p>
                    </div>
                </div>
            </div>

            {{-- TABEL PRESENSI TERBARU --}}
            <div class="grid grid-cols-1 gap-5">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div
                        class="px-5 py-4 border-b border-emerald-100 bg-gradient-to-r from-emerald-50/70 via-slate-50/50 to-white flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#0F6A3A] to-emerald-600 text-white flex items-center justify-center shadow-2xs">
                                <span class="material-symbols-outlined text-[18px]">schedule</span>
                            </span>
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-800 leading-tight">Presensi Terbaru</h3>
                                <p class="text-[11px] text-slate-500">Rekap kehadiran &amp; status cuti/izin terbaru</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <select id="presensiYearFilter"
                                class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl px-3 py-1.5 focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 cursor-pointer">
                                @foreach($daftarTahun as $yr)
                                <option value="{{ $yr }}" {{ (int) $yr===(int) $tahunAktif ? 'selected' : '' }}>{{ $yr
                                    }}</option>
                                @endforeach
                            </select>
                            <div class="relative">
                                <input type="text" id="presensiSearchInput" placeholder="Cari tanggal / status..."
                                    class="text-xs bg-white border border-slate-200 rounded-xl pl-3 pr-7 py-1.5 focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 w-48">
                                <span
                                    class="material-symbols-outlined text-[16px] text-slate-400 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs">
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
                                <tbody id="presensiTerbaruBody" class="divide-y divide-slate-100">
                                    @if(isset($historyAbsensi) && count($historyAbsensi) > 0)
                                    @foreach($historyAbsensi as $index => $absen)
                                    @php
                                    $isRowActive = (bool) ($absen->status ?? false);
                                    $rowSessions = is_array($absen->sessions ?? null) ? $absen->sessions : [];
                                    $rowSessionCount = (int) ($absen->session_count ?? count($rowSessions));
                                    $rowTerlambat = $hasShiftUser && ((bool) ($absen->is_terlambat ?? false) || ((int) ($absen->menit_terlambat ?? 0) > 0));
                                    $rowPulangCepat = $hasShiftUser && !$isRowActive && ((bool) ($absen->is_pulang_cepat ?? false) || ((int) ($absen->menit_pulang_cepat ?? 0) > 0));
                                    $leaveLabel = $absen->leave_label ?? null;
                                    $leaveKind = $absen->leave_type_kind ?? 'cuti';
                                    $leaveFullName = $absen->leave_full_name ?? $leaveLabel;
                                    $isTodayRow = (bool) ($absen->is_today ?? false);
                                    $rowDateCarbon = \Carbon\Carbon::parse($absen->tanggal)->timezone($timezone);
                                    $rowYear = $rowDateCarbon->year;
                                    $activeJamMasuk = $absen->active_session_jam_masuk
                                        ?? ($absen->absenMasuk?->time_attendance ? \Carbon\Carbon::parse($absen->absenMasuk->time_attendance)->timezone($timezone)->format('H:i') : null);

                                    if ($isRowActive) {
                                        $statusText = 'Sedang Bekerja Belum Pulang';
                                    } elseif ($absen->absenMasuk && $absen->absenKeluar) {
                                        $statusText = 'Selesai';
                                    } elseif ($absen->absenMasuk && !$absen->absenKeluar) {
                                        $statusText = 'Belum Pulang';
                                    } elseif ($leaveLabel) {
                                        $statusText = $leaveLabel . ' ' . $leaveFullName;
                                    } elseif ($isTodayRow) {
                                        $statusText = 'Belum Absen';
                                    } else {
                                        $statusText = '-';
                                    }
                                    @endphp
                                    <tr data-year="{{ $rowYear }}"
                                        data-search="{{ strtolower(($user->name ?? '') . ' ' . $rowDateCarbon->format('d-m-Y') . ' ' . $statusText) }}"
                                        class="{{ $isTodayRow ? 'bg-emerald-50/45 hover:bg-emerald-50/80' : 'hover:bg-emerald-50/30' }} transition">
                                        <td class="py-2.5 px-3 text-slate-500 font-semibold align-top">{{ $index + 1 }}</td>
                                        <td class="py-2.5 px-3 font-bold text-slate-700 align-top">
                                            <div>{{ $user->name }}</div>
                                            @if($rowSessionCount > 0 && ($rowSessionCount > 1 || collect($rowSessions)->contains('is_auto_closed', true)))
                                            <div class="mt-1.5 space-y-1">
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
                                            {{ $rowDateCarbon->format('d-m-Y') }}
                                            @if($isTodayRow)
                                            <span
                                                class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-emerald-600 text-white">Hari
                                                Ini</span>
                                            @endif
                                            @if($rowSessionCount > 1)
                                            <span
                                                class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-sky-100 text-sky-800">{{ $rowSessionCount }} Sesi</span>
                                            @endif
                                            @if($absen->is_cross_day_out ?? false)
                                            <span
                                                class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-indigo-100 text-indigo-800">Lintas Hari</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                            @if($isRowActive && $activeJamMasuk)
                                            <span>{{ $activeJamMasuk }}</span>
                                            <span class="block text-[9px] text-amber-700 font-bold">Sesi Aktif</span>
                                            @else
                                            {{ $absen->absenMasuk?->time_attendance ?
                                            \Carbon\Carbon::parse($absen->absenMasuk->time_attendance)->timezone($timezone)->format('H:i')
                                            :
                                            '--:--' }}
                                            @endif

                                            @if($rowTerlambat)
                                            <span class="block text-[9px] text-rose-600 font-bold">TL ({{
                                                $formatDurasiMenit($absen->menit_terlambat) }})</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap align-top">
                                            @if($isRowActive)
                                            <span class="text-amber-700">--:--</span>
                                            @else
                                            {{ $absen->absenKeluar?->time_attendance && !($absen->absenKeluar?->is_auto_closed) ?
                                            \Carbon\Carbon::parse($absen->absenKeluar->time_attendance)->timezone($timezone)->format('H:i')
                                            :
                                            '--:--' }}
                                            @if(($absen->is_cross_day_out ?? false) && !empty($absen->keluar_date_label))
                                            <span class="block text-[9px] text-indigo-600 font-bold">({{ $absen->keluar_date_label }})</span>
                                            @endif
                                            @endif
                                            @if($rowPulangCepat)
                                            <span class="block text-[9px] text-amber-600 font-bold">PC ({{
                                                $formatDurasiMenit($absen->menit_pulang_cepat) }})</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap align-top">
                                            @if($isRowActive)
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Sedang Bekerja</span>
                                            @elseif($absen->absenMasuk && $absen->absenKeluar)
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-[#0F6A3A]">Selesai</span>
                                            @elseif($absen->absenMasuk && !$absen->absenKeluar)
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum
                                                Pulang</span>
                                            @elseif($leaveLabel)
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $leaveKind === 'izin' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-2xs' : 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-2xs' }}"
                                                title="{{ $leaveFullName }}">{{ $leaveLabel }}</span>
                                            @elseif($isTodayRow)
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80">Belum
                                                Absen</span>
                                            @else
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">-</span>
                                            @endif
                                            @if(($absen->is_out_of_radius ?? false) && ($absen->approval_status ?? null) === 'pending')
                                            <span class="block mt-1 text-[9.5px] font-bold text-amber-600">Menunggu ACC Luar Radius</span>
                                            @elseif(($absen->is_out_of_radius ?? false) && ($absen->approval_status ?? null) === 'rejected')
                                            <span class="block mt-1 text-[9.5px] font-bold text-rose-600">Luar Radius Ditolak</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    <tr id="presensiEmptyFilterRow" class="hidden">
                                        <td colspan="6" class="py-5 text-center text-slate-400 italic">Tidak ada data
                                            presensi
                                            yang cocok dengan filter</td>
                                    </tr>
                                    @else
                                    <tr>
                                        <td colspan="6" class="py-5 text-center text-slate-400 italic">Belum ada data
                                            presensi</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <div
                            class="flex items-center justify-between mt-4 pt-4 border-t border-slate-100 flex-wrap gap-2">
                            <p class="text-[11px] text-slate-500 font-medium" id="presensiInfoText">Menampilkan data
                                presensi Anda</p>
                            <a href="{{ route('shared.absensi.history') }}"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-[11px] font-bold bg-emerald-50 text-[#0F6A3A] hover:bg-emerald-100 transition">
                                <span>Lihat Riwayat Lengkap</span>
                                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SCRIPT --}}
    <script>
        const branchTimezone = '{{ $timezone }}';
        let serverBaseTime = new Date('{{ $serverTimeIso }}').getTime();
        let clientBaseTime = new Date().getTime();
        const timeOffset = clientBaseTime - serverBaseTime;

        window.openKaryawanOtherMenusModal = function () {
            const modal = document.getElementById('karyawanOtherMenusModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        };

        window.closeKaryawanOtherMenusModal = function () {
            const modal = document.getElementById('karyawanOtherMenusModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        };

        function updateClock() {
            const dDate = document.getElementById('live-date-d');
            if (!dDate || window.innerWidth < 768) return;
            const now = new Date(new Date().getTime() - timeOffset);
            dDate.textContent = now.toLocaleDateString('id-ID', {
                timeZone: branchTimezone,
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }
        updateClock();
        if (window.innerWidth >= 768) {
            setInterval(updateClock, 60000);
        }

        document.addEventListener('DOMContentLoaded', function () {
            const yearSelect = document.getElementById('presensiYearFilter');
            const searchInput = document.getElementById('presensiSearchInput');
            const tbody = document.getElementById('presensiTerbaruBody');
            const emptyRow = document.getElementById('presensiEmptyFilterRow');
            const infoText = document.getElementById('presensiInfoText');

            if (tbody) {
                const dataRows = Array.from(tbody.querySelectorAll('tr[data-year]'));
                const filterPresensiTable = () => {
                    const selectedYear = yearSelect ? yearSelect.value : '';
                    const keyword = searchInput ? searchInput.value.trim().toLowerCase() : '';
                    let visibleCount = 0;

                    dataRows.forEach((row) => {
                        const rowYear = row.getAttribute('data-year') || '';
                        const rowSearch = row.getAttribute('data-search') || '';
                        const matchYear = !selectedYear || rowYear === selectedYear;
                        const matchSearch = !keyword || rowSearch.includes(keyword);
                        const isVisible = matchYear && matchSearch;

                        row.classList.toggle('hidden', !isVisible);
                        if (isVisible) {
                            visibleCount += 1;
                            const noCell = row.querySelector('td:first-child');
                            if (noCell) noCell.textContent = visibleCount;
                        }
                    });

                    if (emptyRow) emptyRow.classList.toggle('hidden', visibleCount > 0);
                    if (infoText) {
                        infoText.textContent = `Menampilkan ${visibleCount} data presensi terbaru`;
                    }
                };

                if (yearSelect) yearSelect.addEventListener('change', filterPresensiTable);
                if (searchInput) searchInput.addEventListener('input', filterPresensiTable);
                filterPresensiTable();
            }

            const carousel = document.getElementById('pengumuman-carousel');
            const dotsContainer = document.getElementById('pengumuman-dots');

            if (carousel && dotsContainer) {
                const dots = dotsContainer.querySelectorAll('button');
                const gap = 12;
                let cachedItemWidth = (carousel.firstElementChild?.offsetWidth || 0) + gap;
                let autoSlideInterval;
                let isPaused = false;
                let scrollRaf = null;
                let lastActiveIndex = 0;

                const recalcItemWidth = () => {
                    cachedItemWidth = (carousel.firstElementChild?.offsetWidth || 0) + gap;
                };
                window.addEventListener('resize', recalcItemWidth, { passive: true });

                const applyDots = (activeIndex) => {
                    if (activeIndex === lastActiveIndex) return;
                    lastActiveIndex = activeIndex;
                    dots.forEach((dot, index) => {
                        if (index === activeIndex) {
                            dot.className = 'h-1.5 rounded-full transition-colors duration-200 w-4 bg-[#0F6A3A]';
                        } else {
                            dot.className = 'h-1.5 rounded-full transition-colors duration-200 w-1.5 bg-slate-300';
                        }
                    });
                };

                const updateDots = () => {
                    if (scrollRaf) return;
                    scrollRaf = requestAnimationFrame(() => {
                        scrollRaf = null;
                        if (cachedItemWidth <= gap) recalcItemWidth();
                        if (cachedItemWidth <= gap) return;
                        const activeIndex = Math.round(carousel.scrollLeft / cachedItemWidth);
                        applyDots(activeIndex);
                    });
                };

                carousel.addEventListener('scroll', updateDots, { passive: true });

                dots.forEach((dot, index) => {
                    dot.addEventListener('click', () => {
                        if (cachedItemWidth <= gap) recalcItemWidth();
                        carousel.scrollTo({
                            left: index * cachedItemWidth,
                            behavior: 'smooth'
                        });
                    });
                });

                const slideNext = () => {
                    if (isPaused || document.hidden) return;
                    if (cachedItemWidth <= gap) recalcItemWidth();
                    if (cachedItemWidth <= gap) return;
                    let currentIndex = Math.round(carousel.scrollLeft / cachedItemWidth);
                    let nextIndex = currentIndex + 1;
                    if (nextIndex >= dots.length) nextIndex = 0;

                    carousel.scrollTo({
                        left: nextIndex * cachedItemWidth,
                        behavior: 'smooth'
                    });
                };

                if (dots.length > 1) {
                    autoSlideInterval = setInterval(slideNext, 4000);
                    const pauseAutoSlide = () => {
                        isPaused = true;
                        clearInterval(autoSlideInterval);
                    };
                    const resumeAutoSlide = () => {
                        isPaused = false;
                        clearInterval(autoSlideInterval);
                        autoSlideInterval = setInterval(slideNext, 4000);
                    };
                    carousel.addEventListener('touchstart', pauseAutoSlide, { passive: true });
                    carousel.addEventListener('mousedown', pauseAutoSlide);
                    carousel.addEventListener('touchend', () => setTimeout(resumeAutoSlide, 3000), { passive: true });
                    carousel.addEventListener('mouseup', () => setTimeout(resumeAutoSlide, 3000));
                    carousel.addEventListener('mouseleave', () => setTimeout(resumeAutoSlide, 3000));
                }
            }
        });
    </script>

    <style>
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }

        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .cv-auto {
            content-visibility: auto;
            contain-intrinsic-size: 240px;
        }
    </style>

    @endsection
@extends('layouts.app')

@section('title', 'Absen Masuk')

@php
$employe = Auth::user()->employe;
$cabang = $employe?->cabang;
$timezone = $cabang?->timezone ?? config('app.timezone');
$shift = $employe?->shift;
$isLapangan = app(\App\Services\AttendanceService::class)->isMultiSessionAllowed($employe);
$isOfficeBound = (bool) ($employe?->is_office_bound ?? false);
$branchLat = $cabang?->latitude !== null ? (float) $cabang->latitude : null;
$branchLng = $cabang?->longitude !== null ? (float) $cabang->longitude : null;
$branchRadius = (int) ($cabang?->radius_meter ?? 100);
$oorConfig = [
    'isLapangan' => $isLapangan,
    'isOfficeBound' => $isOfficeBound,
    'branchLat' => $branchLat,
    'branchLng' => $branchLng,
    'branchRadius' => $branchRadius,
];
$nameParts = explode(' ', Auth::user()->name);
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
@endphp

@push('styles')
{{-- SET TEMA HIJAU UNTUK ABSEN MASUK --}}
<style>
    :root {
        --theme-primary: #0F6A3A;
        --theme-primary-hover: #0A4D2A;
        --theme-accent: #10b981;
        --theme-accent-bg: #ecfdf5;
        --theme-shadow: rgba(22, 101, 52, 0.3);
    }

    .spinner {
        border-top-color: #065f46;
    }

    #video-mobile {
        display: block !important;
        opacity: 1 !important;
        visibility: visible !important;
    }

    @keyframes ovalDashSpin {
        0% {
            stroke-dashoffset: 0;
        }
        100% {
            stroke-dashoffset: -120;
        }
    }

    .oval-dash-ring {
        animation: ovalDashSpin 2.4s linear infinite;
    }

    .oval-dash-ring.is-verified {
        animation: none;
    }

    @media (max-width: 767px) {
        #confirmation-fullscreen {
            height: 100dvh;
            max-height: 100dvh;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }

        #confirmation-fullscreen::-webkit-scrollbar {
            display: none;
        }
    }
</style>
{{-- LOAD CSS BERSAMA --}}
@include('shared.absensi.components.shared-styles')
@endpush

@section('content')
{{-- SUCCESS OVERLAY --}}
<div id="success-overlay"
    class="hidden fixed inset-0 bg-slate-50 z-[99999] flex flex-col items-center justify-center px-6">
    <div class="relative mb-8">
        <svg class="absolute -top-6 -left-6 w-6 h-6 text-emerald-400 sparkle" fill="currentColor" viewBox="0 0 24 24">
            <path d="M12 2L14.5 9.5L22 12L14.5 14.5L12 22L9.5 14.5L2 12L9.5 9.5L12 2Z" />
        </svg>
        <svg class="absolute -top-2 -right-8 w-4 h-4 text-emerald-300 sparkle" fill="currentColor" viewBox="0 0 24 24">
            <path d="M12 2L14.5 9.5L22 12L14.5 14.5L12 22L9.5 14.5L2 12L9.5 9.5L12 2Z" />
        </svg>
        <svg class="absolute -bottom-4 -left-8 w-5 h-5 text-emerald-500 sparkle" fill="currentColor"
            viewBox="0 0 24 24">
            <path d="M12 2L14.5 9.5L22 12L14.5 14.5L12 22L9.5 14.5L2 12L9.5 9.5L12 2Z" />
        </svg>
        <svg class="success-checkmark text-emerald-500" viewBox="0 0 52 52">
            <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none" stroke="currentColor"
                stroke-width="3" />
            <path class="checkmark-check" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"
                stroke-linejoin="round" d="M14.1 27.2l7.1 7.2 16.7-16.8" />
        </svg>
    </div>
    <h1 id="success-title" class="text-2xl font-bold text-slate-800 mb-2 text-center">Absen Masuk Berhasil!</h1>
    <p id="success-subtitle" class="text-sm font-medium text-slate-500 mb-4 text-center max-w-xs">Clock in successful</p>
    <div id="success-pending-badge"
        class="hidden mb-5 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amber-100 border border-amber-300 text-amber-800 text-xs font-bold shadow-xs">
        <span class="material-symbols-outlined text-sm">pending_actions</span>
        <span>Menunggu Persetujuan Atasan / Admin</span>
    </div>

    <div class="bg-white rounded-2xl p-5 w-full max-w-xs text-center border border-slate-100 shadow-sm mb-6">
        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Tanggal Kerja &amp; Jadwal</p>
        <p class="text-sm font-bold text-slate-700">{{ $effectiveDateFormatted ?? now()->timezone($timezone)->translatedFormat('d F Y') }}</p>
        <p class="text-xs text-slate-500 mt-1">
            @if($shift)
                {{ $shift->nama_shift }}
                ({{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }} - {{ \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') }})
            @else
                Jadwal Fleksibel (Tanpa Shift)
            @endif
        </p>
    </div>

    <div
        class="flex items-center gap-2 text-emerald-700 text-xs font-semibold bg-emerald-50 px-4 py-2 rounded-full border border-emerald-200 shadow-sm">
        <div class="w-3.5 h-3.5 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
        <span>Mengarahkan ke Beranda...</span>
    </div>
</div>

{{-- MOBILE (< md) --}} <div class="block md:hidden w-full overflow-x-hidden">
    <div id="camera-fullscreen" class="fixed inset-0 bg-black z-[100] overflow-hidden">
        <video id="video-mobile" autoplay playsinline muted class="absolute inset-0 w-full h-full object-cover z-10"
            style="transform: scaleX(-1);"></video>
        <div id="camera-loading-mobile"
            class="absolute inset-0 flex flex-col items-center justify-center bg-black z-50">
            <div class="spinner"
                style="width: 30px; height: 30px; border-width: 4px; border-top-color: #ffffff; margin-bottom: 10px;">
            </div>
            <p id="camera-loading-text-mobile" class="text-white text-sm font-medium">Menyiapkan Kamera...</p>
        </div>
        @include('shared.absensi.components.oval-scanner-overlay', ['suffix' => 'mobile', 'labelClock' => 'Absen Masuk'])
        <a href="{{ route(Auth::user()->dashboardRouteName() ?? 'dashboard') }}" onclick="window.stopCameraMobileInit?.()"
            class="absolute top-6 left-4 z-50 w-10 h-10 rounded-full bg-black/50 flex items-center justify-center text-white hover:bg-black/70 transition-colors">
            <span class="material-symbols-outlined text-xl">arrow_back</span>
        </a>
        <div id="camera-error-mobile"
            class="hidden absolute inset-0 flex flex-col items-center justify-center text-white text-center px-6 bg-black z-50">
            <span class="material-symbols-outlined text-6xl text-red-500 mb-4">videocam_off</span>
            <p id="camera-error-text-mobile" class="text-red-400 mb-4 text-sm">Gagal mengakses kamera.</p>
            <button type="button" onclick="window.startCameraMobileInit?.()"
                class="bg-[#0F6A3A] text-white px-6 py-3 rounded-xl font-bold hover:bg-[#0A4D2A] transition">Coba
                Lagi</button>
        </div>
    </div>

    <div id="scanning-view-mobile" class="hidden fixed inset-0 bg-black z-[100] overflow-hidden">
        <canvas id="preview-canvas-mobile"></canvas>
        <div id="scan-line-anim-mobile" class="scan-line"></div>
        <div class="absolute top-6 w-full flex justify-center z-30">
            <span id="scanner-text-mobile" class="hud-badge">Memindai Wajah...</span>
        </div>
        <div id="error-box-mobile"
            class="hidden absolute top-16 left-1/2 -translate-x-1/2 bg-red-600 text-white w-[85%] max-w-sm p-4 rounded-xl shadow-2xl z-30 flex items-center gap-3 justify-center">
            <span class="material-symbols-outlined text-2xl">error</span>
            <p id="error-text-scan-mobile" class="text-sm font-bold text-center"></p>
        </div>
        <div id="action-buttons-mobile" class="hidden absolute bottom-10 w-full flex flex-col gap-3 px-6 z-30">
            <button type="button" id="retakeBtnMobile"
                class="w-full py-4 bg-white text-slate-800 font-bold rounded-xl shadow-lg flex items-center justify-center gap-2">
                <span class="material-symbols-outlined">refresh</span> Foto Ulang
            </button>
        </div>
    </div>

    <div id="confirmation-fullscreen" class="hidden fixed inset-0 bg-slate-50 z-[100] w-full overflow-y-auto overscroll-contain">
        <div class="bg-[#0F6A3A] text-white pt-5 pb-8 px-5 rounded-b-[2rem] shadow-lg relative w-full">
            <button type="button" id="retakeBtnPhotoMobile"
                class="flex items-center gap-1.5 border border-white/50 text-white px-4 py-1.5 rounded-full text-xs font-medium hover:bg-white/10 transition-colors">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Keluar
            </button>
            <div class="flex justify-between items-center gap-3 mt-3">
                <div class="min-w-0 flex-1">
                    <h1 class="text-lg font-bold tracking-wide uppercase truncate">{{ Auth::user()->name }}</h1>
                    <p class="text-xs text-green-100 mt-0.5 truncate">{{ Auth::user()->employe?->nip ?: (Auth::user()->employe?->position && Auth::user()->employe->position !== '-' ? Auth::user()->employe->position : (Auth::user()->employe?->division?->name ?? 'Karyawan')) }}
                    </p>
                </div>
                <div
                    class="w-12 h-12 shrink-0 bg-amber-500 rounded-full flex items-center justify-center text-white font-bold text-base shadow-sm border-2 border-white/20">
                    {{ $initials }}</div>
            </div>
            <div
                class="absolute -bottom-5 left-1/2 -translate-x-1/2 w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-md">
                <span class="material-symbols-outlined text-[#0F6A3A] text-lg">calendar_month</span>
            </div>
        </div>

        <div id="error-alert-mobile"
            class="hidden mx-4 mt-7 bg-red-50 border-l-4 border-red-500 p-3.5 rounded-r-xl shadow-sm">
            <div class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-red-500 text-lg mt-0.5">error</span>
                <div>
                    <h3 class="text-xs font-bold text-red-800">Gagal Absen</h3>
                    <p id="error-text-mobile" class="text-xs text-red-700 mt-0.5 leading-relaxed"></p>
                </div>
            </div>
        </div>

        <form id="absenFormMobile" enctype="multipart/form-data">
            @csrf
            <input type="hidden" id="latitude-mobile" name="latitude">
            <input type="hidden" id="longitude-mobile" name="longitude">
            <input type="hidden" id="location_name-mobile" name="location_name">
            <input type="hidden" id="foto_base64-mobile" name="foto">
            <div class="px-4 pb-8 pt-7 max-w-md mx-auto w-full">
                <div class="bg-white rounded-3xl shadow-md border border-slate-100 p-4">
                    <div class="flex flex-col items-center justify-center mb-3">
                        <div
                            class="w-32 aspect-[3/4] bg-slate-900 rounded-2xl shadow-sm overflow-hidden relative border-2 border-slate-100 flex items-center justify-center">
                            <img id="photo-preview-mobile" src="" alt="Selfie"
                                class="w-full h-full object-cover object-center">
                        </div>
                        <button type="button" id="retakeBtnPhotoMobile2"
                            class="mt-3 bg-white text-slate-700 text-xs font-bold px-3.5 py-1.5 rounded-full shadow-sm border border-slate-200 flex items-center gap-1.5 hover:bg-slate-50 transition-colors">
                            <span class="material-symbols-outlined text-[14px]">refresh</span> Ganti Foto
                        </button>
                    </div>
                    @if(!empty($isEffectiveYesterday))
                    <div class="mb-3 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2.5 text-[11px] text-indigo-900 flex items-start gap-2">
                        <span class="material-symbols-outlined text-base text-indigo-600 shrink-0 mt-0.5">dark_mode</span>
                        <div>
                            <p class="font-bold">Dicatat untuk Tanggal Kerja: {{ $effectiveDateFormatted ?? '-' }}</p>
                            <p class="text-[10px] text-indigo-700 mt-0.5">Absen masuk dini hari ini dihitung sebagai bagian dari shift/sesi malam tanggal tersebut.</p>
                        </div>
                    </div>
                    @endif
                    @if($shift)
                    <div
                        class="bg-blue-50 border border-blue-200 rounded-xl p-2.5 mb-3 text-xs text-blue-800 flex justify-between items-center gap-2 shadow-sm">
                        <div class="min-w-0">
                            <span class="block font-bold truncate">Shift: {{ $shift->nama_shift }}</span>
                            <span class="text-[10px] text-blue-600">Masuk: {{
                                \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }}</span>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="block font-bold text-orange-600">Toleransi</span>
                            <span class="text-[10px] text-orange-500">{{ $shift->toleransi_menit }} Menit</span>
                        </div>
                    </div>
                    @else
                    <div
                        class="bg-sky-50 border border-sky-200 rounded-xl p-2.5 mb-3 text-xs text-sky-800 flex items-center gap-2 shadow-sm">
                        <span class="material-symbols-outlined text-base text-sky-600 shrink-0">all_inclusive</span>
                        <span class="font-bold">Jadwal Fleksibel (Tanpa Shift)</span>
                    </div>
                    @endif
                    <div class="text-center mb-3">
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Waktu Absen</p>
                        <p id="clock-display-mobile"
                            class="text-[1.75rem] leading-none font-black text-[#0F6A3A] mt-1 tracking-wide">--.--.--
                        </p>
                        <p id="date-display-mobile" class="text-[11px] text-slate-500 font-medium mt-1">---</p>
                    </div>
                    @if(!empty($hasOpenPreviousSession))
                    <div class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-[11px] text-amber-800 flex items-start gap-2">
                        <span class="material-symbols-outlined text-base text-amber-600 shrink-0 mt-0.5">info</span>
                        <span>Sesi sebelumnya (masuk <strong>{{ $openPreviousCheckInTime ?? '-' }}</strong>) belum di-absen pulang dan akan ditutup otomatis sebagai <strong>Auto-Close (Lupa Pulang)</strong> saat Anda mengirim absen masuk baru.</span>
                    </div>
                    @endif
                    <div class="bg-slate-50 rounded-xl p-3 mb-3 border border-slate-100">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-slate-400 text-lg mt-0.5">location_on</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider mb-1">Lokasi
                                    Anda Saat Ini</p>
                                <p id="address-display-mobile"
                                    class="text-xs text-slate-600 leading-relaxed font-medium break-words">Mendapatkan
                                    lokasi...</p>
                                <div class="flex items-center gap-3 mt-2 flex-wrap">
                                    <button type="button" onclick="fetchLocationDataMobile(true)"
                                        class="text-[10px] text-blue-600 font-semibold hover:underline flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px]">my_location</span> Perbarui
                                        Titik Lokasi
                                    </button>
                                    <button type="button" id="openMapsBtnMobile" onclick="openGoogleMapsMobile()"
                                        class="hidden text-[10px] text-emerald-600 font-semibold hover:underline flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px]">map</span> Lihat di Maps
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 mb-4 border border-slate-100">
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider mb-1">Keterangan <span
                                id="keterangan-badge-mobile" class="text-slate-400 font-normal normal-case">(Opsional)</span></p>
                        <textarea name="desc" id="keterangan-mobile" rows="2"
                            class="w-full bg-transparent text-sm text-slate-700 focus:outline-none resize-none placeholder-slate-400"
                            placeholder="Contoh: WFH, Kunjungan Client, dll."></textarea>
                    </div>
                    <button type="submit" id="submitBtnMobile"
                        class="w-full py-3.5 bg-gradient-to-r from-[#0F6A3A] to-[#0A4D2A] hover:from-[#0A4D2A] hover:to-[#08381F] text-white font-bold rounded-xl shadow-md transition-colors flex items-center justify-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-lg">login</span> Kirim Absen Masuk
                    </button>
                </div>
            </div>
        </form>
    </div>
    </div>

    {{-- DESKTOP / TABLET (>= md) --}}
    <div class="hidden md:block">
        <div class="w-full max-w-7xl mx-auto px-4 lg:px-8 py-6 lg:py-8">
            <div class="header-section text-center mb-6 sm:mb-8">
                <div
                    class="inline-flex items-center px-3 py-1 bg-green-50 text-green-700 rounded-full mb-3 transition-transform duration-300">
                    <span class="material-symbols-outlined text-sm mr-1">login</span>
                    <span class="text-xs font-medium">Form Absensi</span>
                </div>
                <h2 class="text-xl md:text-3xl font-bold text-slate-800">Absen Masuk</h2>
                <p class="text-xs md:text-sm text-slate-500 mt-1">Lakukan absen masuk dengan mengambil foto selfie dan
                    lokasi</p>
            </div>

            @if(!empty($hasOpenPreviousSession))
            <div
                class="mb-4 bg-amber-50 border border-amber-200 rounded-xl p-3.5 flex items-start gap-2.5 text-xs sm:text-sm text-amber-800 shadow-sm">
                <span class="material-symbols-outlined text-amber-600 text-lg shrink-0 mt-0.5">info</span>
                <span>Sesi sebelumnya (masuk <strong>{{ $openPreviousCheckInTime ?? '-' }}</strong>) belum di-absen pulang dan akan otomatis ditutup sebagai <strong>Auto-Close (Lupa Pulang)</strong> (durasi 0 detik) saat Anda mengirim absen masuk baru.</span>
            </div>
            @endif

            @if(!empty($isEffectiveYesterday))
            <div
                class="mb-4 bg-indigo-50 border border-indigo-200 rounded-xl p-3.5 flex items-start gap-2.5 text-xs sm:text-sm text-indigo-900 shadow-sm">
                <span class="material-symbols-outlined text-indigo-600 text-lg shrink-0 mt-0.5">dark_mode</span>
                <span><strong>Dicatat untuk Tanggal Kerja: {{ $effectiveDateFormatted ?? '-' }}</strong> — Absen masuk dini hari ini dihitung mengikuti tanggal shift/sesi malam sebelumnya.</span>
            </div>
            @endif

            @if($shift)
            <div
                class="mb-4 bg-blue-50 border border-blue-200 rounded-xl p-3 flex flex-col sm:flex-row justify-between text-sm text-blue-800 shadow-sm gap-2">
                <span><strong>Shift Anda:</strong> {{ $shift->nama_shift }}</span>
                <span><strong>Jam Masuk:</strong> {{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }}</span>
                <span><strong>Toleransi:</strong> {{ $shift->toleransi_menit }} Menit</span>
            </div>
            @else
            <div
                class="mb-4 bg-sky-50 border border-sky-200 rounded-xl p-3 flex items-center gap-2 text-sm text-sky-800 shadow-sm">
                <span class="material-symbols-outlined text-sky-600 text-lg">all_inclusive</span>
                <span><strong>Jadwal Anda:</strong> Jadwal Fleksibel (Tanpa Shift)</span>
            </div>
            @endif

            <div class="main-card">
                <div
                    class="bg-white/80 rounded-2xl shadow-lg border border-white/50 overflow-hidden hover:shadow-xl transition-colors duration-300">
                    <div
                        class="bg-gradient-to-r from-green-50 to-emerald-50 px-3 sm:px-6 py-3 border-b overflow-x-auto">
                        <div class="flex justify-between items-center min-w-[220px] max-w-md mx-auto">
                            <div class="text-center flex-shrink-0 group cursor-pointer"
                                onclick="scrollToSection('section-location')">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto mb-1 transition-colors duration-300 step-icon"
                                    id="step-location-icon">
                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                </div>
                                <p class="text-[10px] sm:text-xs transition-colors duration-300 step-text"
                                    id="step-location-text">Lokasi</p>
                            </div>
                            <div class="flex-1 h-0.5 mx-2 transition-colors duration-500 step-line" id="line1"></div>
                            <div class="text-center flex-shrink-0 group cursor-pointer"
                                onclick="scrollToSection('section-photo')">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto mb-1 transition-colors duration-300 step-icon"
                                    id="step-photo-icon">
                                    <span class="material-symbols-outlined text-sm">camera</span>
                                </div>
                                <p class="text-[10px] sm:text-xs transition-colors duration-300 step-text"
                                    id="step-photo-text">Foto</p>
                            </div>
                            <div class="flex-1 h-0.5 mx-2 transition-colors duration-500 step-line" id="line2"></div>
                            <div class="text-center flex-shrink-0 group cursor-pointer"
                                onclick="scrollToSection('section-desc')">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto mb-1 transition-colors duration-300 step-icon"
                                    id="step-desc-icon">
                                    <span class="material-symbols-outlined text-sm">description</span>
                                </div>
                                <p class="text-[10px] sm:text-xs transition-colors duration-300 step-text"
                                    id="step-desc-text">Keterangan</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 sm:p-6 lg:p-8">
                        <div id="error-alert-desktop"
                            class="hidden mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-red-500 mt-0.5">error</span>
                                <div>
                                    <h3 class="text-sm font-bold text-red-800">Gagal Melakukan Absen</h3>
                                    <p id="error-text-desktop" class="text-sm text-red-700 mt-1 leading-relaxed"></p>
                                </div>
                            </div>
                        </div>

                        <form id="formAbsenMasukDesktop" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" id="latitude-desktop" name="latitude">
                            <input type="hidden" id="longitude-desktop" name="longitude">
                            <input type="hidden" id="location_name-desktop" name="location_name">

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
                                <div class="scroll-section order-2 lg:order-1 flex flex-col" id="section-photo">
                                    <label class="block text-sm font-semibold text-slate-700 mb-3 group label-foto"
                                        id="labelFoto">
                                        <span
                                            class="material-symbols-outlined text-base align-middle mr-1 text-emerald-600">camera_alt</span>
                                        Foto Selfie <span class="text-red-500 text-xs">(Wajib)</span>
                                    </label>
                                    <div
                                        class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-4 border border-slate-200 hover:shadow-md transition-colors duration-300 flex-1 flex flex-col justify-center">
                                        <div id="camera-preview-desktop" class="hidden">
                                            <div class="relative bg-slate-900 rounded-lg overflow-hidden mb-3 shadow-xl mx-auto w-full"
                                                id="video-container-desktop" style="aspect-ratio: 4/3; min-height: 390px;">
                                                <div id="camera-loading-desktop"
                                                    class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900 z-20 transition-colors duration-300">
                                                    <div
                                                        class="w-8 h-8 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin mb-2">
                                                    </div>
                                                    <p id="camera-loading-text-desktop"
                                                        class="text-white text-xs font-medium">Menyalakan Kamera...</p>
                                                </div>
                                                <video id="video-desktop"
                                                    class="absolute top-0 left-0 w-full h-full object-cover" autoplay
                                                    playsinline muted style="transform: scaleX(-1);"></video>
                                                <canvas id="preview-canvas-desktop"
                                                    class="absolute top-0 left-0 w-full h-full object-cover hidden"></canvas>
                                                @include('shared.absensi.components.oval-scanner-overlay', ['suffix' => 'desktop', 'labelClock' => 'Absen Masuk'])
                                                <div id="error-box-desktop"
                                                    class="hidden absolute top-14 left-1/2 -translate-x-1/2 bg-red-600 text-white w-[85%] max-w-sm p-4 rounded-xl shadow-2xl z-30 flex items-center gap-3 justify-center">
                                                    <span class="material-symbols-outlined text-2xl">error</span>
                                                    <p id="error-text-scan-desktop"
                                                        class="text-sm font-bold text-center"></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="photo-result-desktop" class="hidden text-center">
                                            <div class="relative inline-block mb-3 group w-full"
                                                style="max-width:100%;">
                                                <img id="photo-desktop" src="" alt="Foto Selfie"
                                                    class="rounded-lg shadow-lg max-w-full h-auto transition-transform duration-300 group- photo-result-img mx-auto"
                                                    style="max-height: 400px; width: auto; object-fit: contain;">
                                                <button type="button" id="retakeBtnDesktop"
                                                    class="absolute top-2 right-2 w-8 h-8 bg-red-500 hover:bg-red-600 text-white rounded-full flex items-center justify-center shadow-lg transition-colors duration-300 hover:rotate-180">
                                                    <span class="material-symbols-outlined text-sm">refresh</span>
                                                </button>
                                            </div>
                                            <div class="flex items-center justify-center gap-2 photo-status">
                                                <span
                                                    class="material-symbols-outlined text-green-700 text-sm">check_circle</span>
                                                <span class="text-sm text-green-700">✓ Foto berhasil diambil</span>
                                            </div>
                                        </div>
                                        <div id="camera-start-desktop" class="text-center">
                                            <button type="button" id="startCameraBtnDesktop"
                                                class="group w-full px-6 py-3 bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 hover:to-green-800 text-white rounded-lg transition-colors duration-300 flex items-center justify-center gap-2 mx-auto text-sm hover:shadow-xl">
                                                <span
                                                    class="material-symbols-outlined text-base">videocam</span>
                                                Buka Kamera
                                            </button>
                                            <p
                                                class="text-[10px] text-slate-400 mt-2 flex items-center justify-center gap-1">
                                                ⚠️ Foto HARUS diambil langsung dari kamera</p>
                                        </div>
                                        <div id="status-indicator-desktop"
                                            class="hidden mt-3 flex justify-center gap-4 text-xs">
                                            <div class="status-item not-ready flex items-center gap-1">
                                                <span class="material-symbols-outlined text-sm">face</span>
                                                <span>Wajah: <span id="statusFaceTextDesktop">Belum</span></span>
                                            </div>
                                            <div class="status-item not-ready flex items-center gap-1">
                                                <span class="material-symbols-outlined text-sm">photo_camera</span>
                                                <span>Foto: <span id="statusPhotoTextDesktop">Belum</span></span>
                                            </div>
                                        </div>
                                        <div id="photoWarningDesktop"
                                            class="hidden mt-2 text-red-600 text-sm text-center"></div>
                                        <input type="hidden" id="foto_base64-desktop" name="foto" required>
                                        <input type="hidden" id="photo_taken-desktop" value="0">
                                        <input type="hidden" id="face_confirmed-desktop" value="0">
                                        <input type="hidden" id="camera_ready-desktop" value="0">
                                    </div>
                                </div>

                                <div class="order-1 lg:order-2 flex flex-col gap-6">
                                    <div class="scroll-section" id="section-location">
                                        <label class="block text-sm font-semibold text-slate-700 mb-3 group">
                                            <span
                                                class="material-symbols-outlined text-base align-middle mr-1 text-green-700">location_on</span>
                                            Lokasi Absen
                                        </label>
                                        <div
                                            class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-4 border border-slate-200 hover:shadow-md transition-colors duration-300">
                                            <div class="flex flex-col sm:flex-row gap-2">
                                                <button type="button" id="getLocationBtnDesktop"
                                                    class="group w-full sm:w-auto px-4 py-2 bg-gradient-to-r from-green-700 to-emerald-600 hover:from-green-800 hover:to-emerald-700 text-white rounded-lg transition-colors duration-300 flex items-center justify-center gap-2 text-sm hover:shadow-lg">
                                                    <span
                                                        class="material-symbols-outlined text-base">my_location</span>
                                                    Perbarui Lokasi
                                                </button>
                                                <button type="button" id="openGoogleMapsBtnDesktop"
                                                    class="group w-full sm:w-auto px-4 py-2 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white rounded-lg transition-colors duration-300 flex items-center justify-center gap-2 text-sm hover:shadow-lg"
                                                    style="display: none;">
                                                    <span
                                                        class="material-symbols-outlined text-base">map</span>
                                                    Lihat di Google Maps
                                                </button>
                                            </div>
                                            <div id="locationStatusDesktop" class="mt-2 text-xs"></div>
                                            <div id="address-info-desktop"
                                                class="mt-2 text-xs text-slate-600 hidden break-words bg-white/50 p-2 rounded-lg border border-slate-200">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="scroll-section flex-1" id="section-desc">
                                        <label class="block text-xs font-semibold text-slate-700 mb-2 group">
                                            <span
                                                class="material-symbols-outlined text-base align-middle mr-1 text-purple-500">description</span>
                                            Keterangan <span id="keterangan-badge-desktop" class="text-slate-400 font-normal text-[10px]">(Opsional)</span>
                                        </label>
                                        <div
                                            class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-4 border border-slate-200 hover:shadow-md transition-colors duration-300 h-full flex flex-col">
                                            <textarea name="desc" id="keterangan-desktop" rows="4"
                                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-transparent transition-colors duration-300 text-sm placeholder-slate-400 flex-1"
                                                placeholder="Contoh: WFH, Kunjungan Client, dll."></textarea>
                                            <div class="flex justify-between items-center mt-2">
                                                <p class="text-[10px] text-slate-400 flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-xs">info</span> Maksimal
                                                    500 karakter
                                                </p>
                                                <span id="charCountDesktop"
                                                    class="text-[10px] text-slate-400">0/500</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="submitStatusMessageDesktop" class="mt-2 text-center text-sm min-h-[20px]"></div>

                            <div class="flex flex-col sm:flex-row gap-3 justify-center pt-6 border-t border-slate-200 mt-6">
                                <button type="submit" id="submitBtnDesktop"
                                    class="group px-6 py-3 bg-gray-400 text-white rounded-xl transition-colors duration-300 flex items-center justify-center gap-2 shadow-lg text-sm cursor-not-allowed"
                                    disabled>
                                    <span class="material-symbols-outlined text-base">login</span> Kirim Absen Masuk
                                </button>
                                <a href="{{ route('shared.absensi.index') }}"
                                    class="group px-6 py-3 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl transition-colors duration-300 flex items-center justify-center gap-2 text-sm">
                                    <span
                                        class="material-symbols-outlined text-base group-hover:-translate-x-1 transition-transform">arrow_back</span>
                                    Kembali
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endsection

    @push('scripts')
    <script>
        (function () {
            const origGetContext = HTMLCanvasElement.prototype.getContext;
            HTMLCanvasElement.prototype.getContext = function (contextType, contextAttributes) {
                if (contextType === '2d') {
                    contextAttributes = Object.assign({}, contextAttributes, { willReadFrequently: true });
                }
                return origGetContext.call(this, contextType, contextAttributes);
            };
        })();
    </script>

    {{-- INCLUDE KOMPONEN FACE VERIFICATION --}}
    @include('shared.absensi.components.face-verification')

    <script type="application/json" id="oor-config">{!! json_encode($oorConfig) !!}</script>

    <script>
        window.showSuccessScreen = function (resBody) {
            const overlay = document.getElementById('success-overlay');
            const titleEl = document.getElementById('success-title');
            const subtitleEl = document.getElementById('success-subtitle');
            const pendingBadge = document.getElementById('success-pending-badge');
            const isPending = resBody?.data?.approval_status === 'pending' || Boolean(resBody?.data?.is_out_of_radius);

            if (isPending) {
                if (titleEl) titleEl.textContent = 'Absen Masuk Terkirim!';
                if (subtitleEl) subtitleEl.textContent = resBody?.message || 'Absen di luar radius berhasil dicatat dan menunggu persetujuan Atasan/Admin.';
                if (pendingBadge) pendingBadge.classList.remove('hidden');
            } else {
                if (titleEl) titleEl.textContent = 'Absen Masuk Berhasil!';
                if (subtitleEl) subtitleEl.textContent = 'Clock in successful';
                if (pendingBadge) pendingBadge.classList.add('hidden');
            }

            if (overlay) {
                overlay.classList.remove('hidden');
            }
            setTimeout(() => {
                window.location.replace('{{ route(Auth::user()->dashboardRouteName() ?? "dashboard") }}');
            }, isPending ? 1200 : 180);
        };

        async function parseJsonResponseSafe(response) {
            if (response.status === 419) {
                throw new Error('Sesi Anda telah habis. Silakan muat ulang halaman dan coba lagi.');
            }
            const ct = (response.headers.get('content-type') || '').toLowerCase();
            if (!ct.includes('application/json')) {
                if (response.status === 413) {
                    throw new Error('Ukuran foto terlalu besar. Silakan foto ulang.');
                }
                throw new Error('Terjadi gangguan koneksi server (HTTP ' + response.status + '). Silakan coba lagi.');
            }
            const body = await response.json();
            return { status: response.status, body };
        }

        let cachedLocationShared = null;
        let cachedLocationTime = 0;
        let pendingLocationPromise = null;
        const geoAddressCache = new Map();

        function getCurrentLocationShared(forceFresh = false) {
            const now = Date.now();
            if (!forceFresh && cachedLocationShared && (now - cachedLocationTime) < 60000) {
                return Promise.resolve(cachedLocationShared);
            }
            if (!forceFresh && pendingLocationPromise) {
                return pendingLocationPromise;
            }

            const requestPosition = (options) => new Promise((resolve, reject) => {
                if (!navigator.geolocation) return reject(new Error('Browser tidak mendukung GPS/lokasi.'));
                if (!window.isSecureContext) return reject(new Error('Akses lokasi membutuhkan HTTPS.'));
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const latitude = Number(position?.coords?.latitude);
                        const longitude = Number(position?.coords?.longitude);
                        const accuracy = Number(position?.coords?.accuracy);
                        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return reject(new Error('Koordinat GPS tidak valid.'));
                        const result = { latitude, longitude, accuracy: Number.isFinite(accuracy) ? accuracy : null };
                        cachedLocationShared = result;
                        cachedLocationTime = Date.now();
                        resolve(result);
                    },
                    (error) => {
                        let message = 'Lokasi tidak dapat diperoleh.';
                        switch (error?.code) {
                            case 1: message = 'Izin lokasi ditolak.'; break;
                            case 2: message = 'Lokasi perangkat tidak tersedia.'; break;
                            case 3: message = 'Waktu pengambilan lokasi habis.'; break;
                        }
                        const err = new Error(message);
                        err.code = error?.code;
                        reject(err);
                    },
                    options
                );
            });

            const firstOpts = forceFresh
                ? { enableHighAccuracy: true, timeout: 6000, maximumAge: 0 }
                : { enableHighAccuracy: false, timeout: 5000, maximumAge: 30000 };
            const fallbackOpts = forceFresh
                ? { enableHighAccuracy: false, timeout: 4000, maximumAge: 0 }
                : { enableHighAccuracy: true, timeout: 4000, maximumAge: 0 };

            const promise = requestPosition(firstOpts)
                .catch((err) => {
                    if (err?.code === 1) throw err;
                    return requestPosition(fallbackOpts);
                })
                .finally(() => {
                    if (pendingLocationPromise === promise) pendingLocationPromise = null;
                });

            if (!forceFresh) pendingLocationPromise = promise;
            return promise;
        }

        function getCachedGeoAddressShared(lat, lng) {
            const key = `${lat.toFixed(4)},${lng.toFixed(4)}`;
            if (geoAddressCache.has(key)) return geoAddressCache.get(key);
            try {
                const stored = sessionStorage.getItem('geo_addr_' + key);
                if (stored) {
                    geoAddressCache.set(key, stored);
                    return stored;
                }
            } catch { }
            return null;
        }

        async function reverseGeocodeShared(lat, lng) {
            const key = `${lat.toFixed(4)},${lng.toFixed(4)}`;
            const cached = getCachedGeoAddressShared(lat, lng);
            if (cached) return cached;

            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 2000);
            try {
                const response = await fetch(
                    `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`,
                    { signal: controller.signal }
                );
                clearTimeout(timer);
                if (!response.ok) return null;
                const data = await response.json();
                let addr = null;
                if (data?.display_name) addr = data.display_name;
                else if (data?.address) {
                    const parts = [data.address.road, data.address.suburb, data.address.city, data.address.state].filter(Boolean);
                    if (parts.length) addr = parts.join(', ');
                }
                if (addr) {
                    geoAddressCache.set(key, addr);
                    try { sessionStorage.setItem('geo_addr_' + key, addr); } catch { }
                }
                return addr;
            } catch {
                clearTimeout(timer);
                return null;
            }
        }

        async function openUserCameraStream(preferredConstraintsList) {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('Browser tidak mendukung akses kamera.');
            }

            let lastError = null;
            for (const constraints of preferredConstraintsList) {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia(constraints);
                    const tracks = stream.getVideoTracks();
                    if (!tracks.length || tracks[0].readyState === 'ended') {
                        stream.getTracks().forEach(t => t.stop());
                        throw new Error('Track video kamera tidak aktif.');
                    }
                    return stream;
                } catch (err) {
                    lastError = err;
                }
            }
            throw lastError || new Error('Gagal mengakses kamera.');
        }

        const OOR_CFG = JSON.parse(document.getElementById('oor-config')?.textContent || '{}');

        function calculateDistanceMeters(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
                + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180)
                * Math.sin(dLon / 2) * Math.sin(dLon / 2);
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function checkOutOfRadius(lat, lng) {
            if (!OOR_CFG.isOfficeBound) return { isOut: false, distance: 0 };
            if (OOR_CFG.branchLat === null || OOR_CFG.branchLng === null) return { isOut: false, distance: 0 };
            const latNum = parseFloat(lat);
            const lngNum = parseFloat(lng);
            if (!Number.isFinite(latNum) || !Number.isFinite(lngNum)) return { isOut: false, distance: 0 };
            const dist = Math.round(calculateDistanceMeters(latNum, lngNum, OOR_CFG.branchLat, OOR_CFG.branchLng));
            return { isOut: dist > OOR_CFG.branchRadius, distance: dist };
        }

        function updateOvalClocks() {
            const now = new Date();
            const text = now.toLocaleTimeString('id-ID', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':');
            document.querySelectorAll('.oval-live-clock').forEach((el) => { el.textContent = text; });
        }
        updateOvalClocks();
        setInterval(updateOvalClocks, 1000);

        function setOvalStatus(suffix, state, text, hintText) {
            const pill = document.getElementById(`oval-pill-${suffix}`);
            const dot = document.getElementById(`oval-dot-${suffix}`);
            const status = document.getElementById(`oval-status-${suffix}`);
            const dash = document.getElementById(`oval-dash-${suffix}`);
            const hint = document.getElementById(`oval-hint-${suffix}`);
            if (status && text) status.textContent = text;
            if (hint && hintText) hint.textContent = hintText;

            const orangeStyle = {
                pillBg: 'rgba(124, 45, 18, 0.92)',
                pillBorder: 'rgba(251, 146, 60, 0.88)',
                pillText: '#ffedd5',
                accent: '#fb923c',
                dashArray: '14 10',
                dashFilter: 'drop-shadow(0 0 10px rgba(251, 146, 60, 0.85))',
                verified: false
            };
            const redStyle = {
                pillBg: 'rgba(136, 19, 55, 0.94)',
                pillBorder: 'rgba(251, 113, 133, 0.9)',
                pillText: '#fecdd3',
                accent: '#fb7185',
                dashArray: '14 10',
                dashFilter: 'drop-shadow(0 0 10px rgba(251, 113, 133, 0.85))',
                verified: false
            };
            const greenStyle = {
                pillBg: 'rgba(6, 78, 59, 0.94)',
                pillBorder: 'rgba(52, 211, 153, 0.95)',
                pillText: '#a7f3d0',
                accent: '#34d399',
                dashArray: 'none',
                dashFilter: 'drop-shadow(0 0 14px rgba(52, 211, 153, 0.95))',
                verified: true
            };
            const palette = {
                detecting: orangeStyle,
                warning: orangeStyle,
                mismatch: redStyle,
                error: redStyle,
                matched: greenStyle,
                ready: greenStyle
            };
            const p = palette[state] || orangeStyle;
            if (pill) {
                pill.style.background = p.pillBg;
                pill.style.borderColor = p.pillBorder;
                pill.style.color = p.pillText;
            }
            if (dot) dot.style.background = p.accent;
            if (dash) {
                dash.setAttribute('stroke', p.accent);
                if (p.dashArray === 'none') dash.removeAttribute('stroke-dasharray');
                else dash.setAttribute('stroke-dasharray', p.dashArray);
                dash.style.filter = p.dashFilter;
                dash.classList.toggle('is-verified', p.verified);
            }
        }

        function waitForVideoStreamReady(videoEl, maxWaitMs = 2000) {
            return new Promise((resolve) => {
                let done = false;
                const finishOk = () => {
                    if (done) return;
                    done = true;
                    clearTimeout(hardTimer);
                    resolve(true);
                };

                const hardTimer = setTimeout(finishOk, maxWaitMs);

                const tick = () => {
                    if (done) return;
                    if (videoEl.videoWidth > 0 && videoEl.videoHeight > 0 && videoEl.readyState >= 3) {
                        finishOk();
                        return;
                    }
                    requestAnimationFrame(tick);
                };

                const kickPlay = () => {
                    if (done) return;
                    videoEl.play().then(() => {
                        if (videoEl.videoWidth > 0 && videoEl.videoHeight > 0 && videoEl.readyState >= 3) finishOk();
                    }).catch(() => { });
                };

                videoEl.addEventListener('loadedmetadata', kickPlay, { once: true });
                videoEl.addEventListener('loadeddata', kickPlay, { once: true });
                videoEl.addEventListener('playing', kickPlay, { once: true });
                kickPlay();
                requestAnimationFrame(tick);
            });
        }

        const desktopMQ = window.matchMedia('(min-width: 768px)');
        let streamMobile = null, streamDesktop = null;
        let isStartingMobile = false, isStartingDesktop = false;

        (function initMobile() {
            const video = document.getElementById('video-mobile');
            if (!video) return;

            const liveView = document.getElementById('camera-fullscreen');
            const scanView = document.getElementById('scanning-view-mobile');
            const confirmView = document.getElementById('confirmation-fullscreen');
            const retakeBtn = document.getElementById('retakeBtnMobile');
            const retakePhoto = document.getElementById('retakeBtnPhotoMobile');
            const retakePhoto2 = document.getElementById('retakeBtnPhotoMobile2');
            const photoPreview = document.getElementById('photo-preview-mobile');
            const fotoInput = document.getElementById('foto_base64-mobile');
            const previewCanvas = document.getElementById('preview-canvas-mobile');
            const scanLine = document.getElementById('scan-line-anim-mobile');
            const errorBox = document.getElementById('error-box-mobile');
            const errorTextScan = document.getElementById('error-text-scan-mobile');
            const actionButtons = document.getElementById('action-buttons-mobile');
            const scannerTextMobile = document.getElementById('scanner-text-mobile');
            const form = document.getElementById('absenFormMobile');
            const submitBtn = document.getElementById('submitBtnMobile');
            const openMapsBtn = document.getElementById('openMapsBtnMobile');
            const addressDisplay = document.getElementById('address-display-mobile');
            const cameraErrorTextMobile = document.getElementById('camera-error-text-mobile');

            window.openGoogleMapsMobile = function () {
                const lat = document.getElementById('latitude-mobile').value;
                const lng = document.getElementById('longitude-mobile').value;
                if (!lat || !lng) { if (typeof showToast === 'function') showToast('Lokasi belum tersedia', 'warning'); return; }
                window.open(`https://www.google.com/maps/search/?api=1&query=${lat},${lng}`, '_blank');
            };

            function applyOutOfRadiusUiMobile(latVal, lngVal, focusIfOut = false) {
                const ketEl = document.getElementById('keterangan-mobile');
                const ketBadge = document.getElementById('keterangan-badge-mobile');
                const errAlert = document.getElementById('error-alert-mobile');
                const errText = document.getElementById('error-text-mobile');
                const oor = checkOutOfRadius(latVal, lngVal);

                if (oor.isOut) {
                    if (errText) errText.textContent = `Anda terdeteksi di luar radius cabang (${oor.distance}m / maks ${OOR_CFG.branchRadius}m). Silakan isi Alasan Dinas Luar (minimal 5 karakter) lalu klik Kirim.`;
                    if (errAlert) errAlert.classList.remove('hidden');
                    if (ketBadge) {
                        ketBadge.textContent = '(Wajib - Dinas Luar)';
                        ketBadge.className = 'text-red-500 font-semibold normal-case';
                    }
                    if (ketEl) {
                        ketEl.required = true;
                        ketEl.placeholder = 'Wajib isi alasan dinas luar (min. 5 karakter)...';
                        if (focusIfOut) ketEl.focus();
                    }
                } else {
                    if (errAlert) errAlert.classList.add('hidden');
                    if (ketBadge) {
                        ketBadge.textContent = '(Opsional)';
                        ketBadge.className = 'text-slate-400 font-normal normal-case';
                    }
                    if (ketEl) {
                        ketEl.required = false;
                        ketEl.placeholder = 'Contoh: WFH, Kunjungan Client, dll.';
                    }
                }
                return oor;
            }

            window.fetchLocationDataMobile = async function (forceFresh = false) {
                addressDisplay.textContent = 'Mendapatkan lokasi...';
                addressDisplay.classList.remove('text-red-500');
                openMapsBtn.classList.add('hidden');
                try {
                    const position = await getCurrentLocationShared(forceFresh);
                    document.getElementById('latitude-mobile').value = position.latitude;
                    document.getElementById('longitude-mobile').value = position.longitude;

                    const fallbackAddr = `Lat: ${position.latitude.toFixed(5)}, Lng: ${position.longitude.toFixed(5)}`;
                    const cachedAddr = getCachedGeoAddressShared(position.latitude, position.longitude);
                    const initialAddr = cachedAddr || fallbackAddr;

                    addressDisplay.textContent = initialAddr;
                    const locInput = document.getElementById('location_name-mobile');
                    if (locInput) locInput.value = initialAddr;
                    openMapsBtn.classList.remove('hidden');

                    applyOutOfRadiusUiMobile(position.latitude, position.longitude, false);
                    if (forceFresh && typeof showToast === 'function') {
                        showToast('Titik lokasi berhasil diperbarui.', 'info');
                    }

                    if (!cachedAddr) {
                        reverseGeocodeShared(position.latitude, position.longitude).then((addr) => {
                            if (addr) {
                                addressDisplay.textContent = addr;
                                if (locInput) locInput.value = addr;
                            }
                        });
                    }
                } catch (error) {
                    addressDisplay.textContent = error.message;
                    addressDisplay.classList.add('text-red-500');
                }
            };

            let autoTimerMobile = null;
            let autoActiveMobile = false;
            let isSubmittingMobile = false;

            function stopAutoVerifyMobile() {
                autoActiveMobile = false;
                if (autoTimerMobile) {
                    clearTimeout(autoTimerMobile);
                    autoTimerMobile = null;
                }
            }

            function startAutoVerifyMobile() {
                stopAutoVerifyMobile();
                autoActiveMobile = true;
                setOvalStatus('mobile', 'warning', 'POSISIKAN WAJAH DI LINGKARAN', 'Posisikan wajah Anda di dalam lingkaran');
                const ovalRingEl = document.getElementById('oval-ring-mobile');

                const runLoop = async () => {
                    if (!autoActiveMobile || !streamMobile || liveView.classList.contains('hidden')) return;
                    let nextDelay = 200;
                    if (window.FaceVerifier?.verifyLive && video.readyState >= 2 && video.videoWidth > 0) {
                        try {
                            const result = await window.FaceVerifier.verifyLive(video, ovalRingEl, () => {
                                if (autoActiveMobile) {
                                    setOvalStatus('mobile', 'matched', 'WAJAH PAS! MEMVERIFIKASI...', 'Tahan posisi sebentar...');
                                }
                            });
                            if (!autoActiveMobile || !streamMobile || liveView.classList.contains('hidden')) return;
                            if (result?.status === 'matched') {
                                stopAutoVerifyMobile();
                                setOvalStatus('mobile', 'matched', 'WAJAH PAS! TERVERIFIKASI', 'Identitas cocok, mengambil foto...');
                                setTimeout(() => capturePhotoMobile(true), 220);
                                return;
                            } else if (result?.status === 'mismatch') {
                                setOvalStatus('mobile', 'error', result.badge || 'WAJAH TIDAK DIKENALI', result.message || 'Wajah tidak cocok dengan data profil Anda');
                                nextDelay = 380;
                            } else if (result && result.status !== 'cooldown') {
                                setOvalStatus('mobile', result.state || 'warning', result.badge || 'POSISIKAN WAJAH DI LINGKARAN', result.message || 'Posisikan wajah Anda di dalam lingkaran');
                                if (result.status === 'too_dark' || result.status === 'too_bright' || result.status === 'multiple_faces') {
                                    nextDelay = 260;
                                }
                            }
                        } catch { }
                    }
                    if (autoActiveMobile) {
                        autoTimerMobile = setTimeout(runLoop, nextDelay);
                    }
                };
                runLoop();
            }

            async function startCameraMobile() {
                if (isStartingMobile || desktopMQ.matches) return;
                isStartingMobile = true;
                stopAutoVerifyMobile();

                const loadingOverlay = document.getElementById('camera-loading-mobile');
                const cameraError = document.getElementById('camera-error-mobile');

                if (loadingOverlay) loadingOverlay.classList.remove('hidden');
                if (cameraError) cameraError.classList.add('hidden');

                try {
                    if (streamMobile) {
                        streamMobile.getTracks().forEach(t => t.stop());
                        streamMobile = null;
                    }

                    streamMobile = await openUserCameraStream([
                        { video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false },
                        { video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false },
                        { video: { facingMode: 'user' }, audio: false },
                        { video: true, audio: false }
                    ]);

                    if (desktopMQ.matches) {
                        streamMobile.getTracks().forEach(t => t.stop());
                        streamMobile = null;
                        return;
                    }

                    video.muted = true;
                    video.srcObject = streamMobile;

                    await waitForVideoStreamReady(video, 2000);

                    liveView.classList.remove('hidden');
                    scanView.classList.add('hidden');
                    confirmView.classList.add('hidden');
                    errorBox.classList.add('hidden');
                    actionButtons.classList.add('hidden');

                    if (loadingOverlay) loadingOverlay.classList.add('hidden');

                    if (window.FaceVerifier?.preload) window.FaceVerifier.preload();
                    getCurrentLocationShared().catch(() => { });
                    startAutoVerifyMobile();

                } catch (err) {
                    if (streamMobile) {
                        streamMobile.getTracks().forEach(t => t.stop());
                        streamMobile = null;
                    }
                    if (loadingOverlay) loadingOverlay.classList.add('hidden');
                    if (cameraErrorTextMobile) {
                        cameraErrorTextMobile.textContent = err?.message || 'Gagal mengakses kamera.';
                    }
                    if (cameraError) cameraError.classList.remove('hidden');
                } finally {
                    isStartingMobile = false;
                }
            }
            window.startCameraMobileInit = startCameraMobile;
            window.stopCameraMobileInit = function () {
                stopAutoVerifyMobile();
                if (streamMobile) { streamMobile.getTracks().forEach(t => t.stop()); streamMobile = null; }
            };

            function capturePhotoMobile(preVerified = false) {
                if (video.videoWidth === 0) { if (typeof showToast === 'function') showToast('Kamera belum siap.', 'warning'); return; }
                stopAutoVerifyMobile();

                const W = 720, H = 960;
                previewCanvas.width = W;
                previewCanvas.height = H;
                const ctx = previewCanvas.getContext('2d', { alpha: false, willReadFrequently: true });
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';

                const vw = video.videoWidth, vh = video.videoHeight;
                const vr = vw / vh, tr = W / H;
                let sx, sy, sw, sh;
                if (vr > tr) {
                    sh = vh;
                    sw = vh * tr;
                    sx = (vw - sw) / 2;
                    sy = 0;
                } else {
                    sw = vw;
                    sh = vw / tr;
                    sx = 0;
                    sy = (vh - sh) / 2;
                }

                ctx.save();
                ctx.translate(W, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, sx, sy, sw, sh, 0, 0, W, H);
                ctx.restore();

                if (streamMobile) { streamMobile.getTracks().forEach(t => t.stop()); streamMobile = null; }
                liveView.classList.add('hidden');
                scanView.classList.remove('hidden');
                scannerTextMobile.textContent = preVerified ? 'Wajah Terverifikasi! Memproses...' : 'Memindai Wajah...';
                scannerTextMobile.classList.remove('verified');
                scanLine.classList.remove('scanning');
                void scanLine.offsetWidth;
                scanLine.classList.add('scanning');
                errorBox.classList.add('hidden');
                actionButtons.classList.add('hidden');

                requestAnimationFrame(async () => {
                    let errorMsg = null;
                    if (!preVerified) {
                        try {
                            if (window.FaceVerifier?.verify) {
                                await window.FaceVerifier.verify(previewCanvas);
                            }
                        } catch (e) { errorMsg = e; }
                    }

                    scanLine.classList.remove('scanning');

                    if (errorMsg) {
                        errorTextScan.textContent = errorMsg.message;
                        errorBox.classList.remove('hidden');
                        actionButtons.classList.remove('hidden');
                    } else {
                        const dataURL = previewCanvas.toDataURL('image/jpeg', 0.82);
                        fotoInput.value = dataURL;
                        photoPreview.src = dataURL;
                        const now = new Date();
                        document.getElementById('clock-display-mobile').textContent = now.toLocaleTimeString('id-ID', { hour12: false }).replace(/:/g, '.');
                        const dateEl = document.getElementById('date-display-mobile');
                        if (dateEl) dateEl.textContent = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                        scanView.classList.add('hidden');
                        confirmView.classList.remove('hidden');
                        confirmView.scrollTop = 0;

                        await window.fetchLocationDataMobile(false);

                        if (preVerified) {
                            const latVal = document.getElementById('latitude-mobile').value;
                            const lngVal = document.getElementById('longitude-mobile').value;
                            const oor = applyOutOfRadiusUiMobile(latVal, lngVal, true);
                            if (!oor.isOut && typeof showToast === 'function') {
                                showToast('Wajah terverifikasi! Silakan periksa data lalu klik Kirim Absen Masuk.', 'success');
                            }
                        }
                    }
                });
            }

            function resetToCamera() { confirmView.classList.add('hidden'); liveView.classList.remove('hidden'); startCameraMobile(); }
            retakeBtn.addEventListener('click', resetToCamera);
            retakePhoto.addEventListener('click', resetToCamera);
            if (retakePhoto2) retakePhoto2.addEventListener('click', resetToCamera);

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (isSubmittingMobile) return;
                const errorAlertMobile = document.getElementById('error-alert-mobile');
                errorAlertMobile.classList.add('hidden');
                const latMob = document.getElementById('latitude-mobile').value;
                const lngMob = document.getElementById('longitude-mobile').value;
                if (!latMob || !lngMob) { if (typeof showToast === 'function') showToast('Harap tunggu lokasi didapatkan!', 'warning'); return; }
                if (!fotoInput.value) { if (typeof showToast === 'function') showToast('Harap ambil foto terlebih dahulu!', 'warning'); return; }
                const oorMob = checkOutOfRadius(latMob, lngMob);
                if (oorMob.isOut && document.getElementById('keterangan-mobile').value.trim().length < 5) {
                    if (typeof showToast === 'function') showToast('Anda di luar radius kantor. Wajib isi alasan dinas luar minimal 5 karakter!', 'warning');
                    document.getElementById('keterangan-mobile')?.focus();
                    return;
                }
                isSubmittingMobile = true;
                submitBtn.disabled = true; submitBtn.innerHTML = '<span class="spinner"></span> Mengirim...'; submitBtn.classList.add('opacity-75', 'cursor-wait');

                fetch('{{ route("shared.absensi.absen-masuk") }}', {
                    method: 'POST', body: new FormData(form), headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                })
                    .then(parseJsonResponseSafe)
                    .then(res => { if (res.status === 200 && res.body.success) window.showSuccessScreen(res.body); else throw new Error(res.body.message || 'Gagal melakukan absen'); })
                    .catch(error => {
                        isSubmittingMobile = false;
                        document.getElementById('error-text-mobile').textContent = error.message;
                        errorAlertMobile.classList.remove('hidden'); errorAlertMobile.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (typeof showToast === 'function') showToast(error.message, 'error');
                        submitBtn.disabled = false; submitBtn.innerHTML = '<span class="material-symbols-outlined text-lg">login</span> Kirim Absen Masuk'; submitBtn.classList.remove('opacity-75', 'cursor-wait');
                    });
            });

            if (!desktopMQ.matches) {
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startCameraMobile);
                else startCameraMobile();
            }
        })();

        (function initDesktop() {
            const startCameraBtn = document.getElementById('startCameraBtnDesktop');
            if (!startCameraBtn) return;

            const cameraPreview = document.getElementById('camera-preview-desktop');
            const cameraStart = document.getElementById('camera-start-desktop');
            const photoResult = document.getElementById('photo-result-desktop');
            const video = document.getElementById('video-desktop');
            const canvas = document.getElementById('preview-canvas-desktop');
            const retakeBtn = document.getElementById('retakeBtnDesktop');
            const fotoBase64 = document.getElementById('foto_base64-desktop');
            const photo = document.getElementById('photo-desktop');
            const photoWarning = document.getElementById('photoWarningDesktop');
            const getLocationBtn = document.getElementById('getLocationBtnDesktop');
            const openGoogleMapsBtn = document.getElementById('openGoogleMapsBtnDesktop');
            const latitude = document.getElementById('latitude-desktop');
            const longitude = document.getElementById('longitude-desktop');
            const locationStatus = document.getElementById('locationStatusDesktop');
            const addressInfo = document.getElementById('address-info-desktop');
            const form = document.getElementById('formAbsenMasukDesktop');
            const submitBtn = document.getElementById('submitBtnDesktop');
            const keterangan = document.getElementById('keterangan-desktop');
            const photoTaken = document.getElementById('photo_taken-desktop');
            const faceConfirmed = document.getElementById('face_confirmed-desktop');
            const charCount = document.getElementById('charCountDesktop');
            const errorAlertDesktop = document.getElementById('error-alert-desktop');
            const errorTextDesktop = document.getElementById('error-text-desktop');
            const errorBoxDesktop = document.getElementById('error-box-desktop');
            const errorTextScan = document.getElementById('error-text-scan-desktop');
            const stepLocationIcon = document.getElementById('step-location-icon');
            const stepLocationText = document.getElementById('step-location-text');
            const stepPhotoIcon = document.getElementById('step-photo-icon');
            const stepPhotoText = document.getElementById('step-photo-text');
            const stepDescIcon = document.getElementById('step-desc-icon');
            const stepDescText = document.getElementById('step-desc-text');
            const line1 = document.getElementById('line1');
            const line2 = document.getElementById('line2');

            window.scrollToSection = function (sectionId) {
                const section = document.getElementById(sectionId);
                if (section) { section.scrollIntoView({ behavior: 'smooth', block: 'center' }); section.classList.add('highlight'); setTimeout(() => section.classList.remove('highlight'), 600); }
            };

            function updateProgressStep(step) {
                const stepIcons = { location: stepLocationIcon, photo: stepPhotoIcon, desc: stepDescIcon };
                const stepTexts = { location: stepLocationText, photo: stepPhotoText, desc: stepDescText };
                for (let s of ['location', 'photo', 'desc']) { if (stepIcons[s]) stepIcons[s].classList.remove('active', 'completed'); if (stepTexts[s]) stepTexts[s].classList.remove('active', 'completed'); }
                if (line1) line1.classList.remove('active', 'completed'); if (line2) line2.classList.remove('active', 'completed');
                if (['location', 'photo', 'desc'].includes(step)) { stepIcons.location?.classList.add('active'); stepTexts.location?.classList.add('active'); }
                if (['photo', 'desc'].includes(step)) { stepIcons.location?.classList.replace('active', 'completed'); stepTexts.location?.classList.replace('active', 'completed'); stepIcons.photo?.classList.add('active'); stepTexts.photo?.classList.add('active'); line1?.classList.replace('active', 'completed'); }
                if (step === 'desc') { stepIcons.photo?.classList.replace('active', 'completed'); stepTexts.photo?.classList.replace('active', 'completed'); stepIcons.desc?.classList.add('active'); stepTexts.desc?.classList.add('active'); line2?.classList.replace('active', 'completed'); }
            }

            function enableSubmitCheck() {
                const lokasiOk = latitude.value && longitude.value;
                const fotoOk = fotoBase64.value && photoTaken.value === '1' && faceConfirmed.value === '1';
                const oorDesk = lokasiOk ? checkOutOfRadius(latitude.value, longitude.value) : { isOut: false };
                const ketBadgeDesk = document.getElementById('keterangan-badge-desktop');
                if (ketBadgeDesk) {
                    if (oorDesk.isOut) {
                        ketBadgeDesk.textContent = '(Wajib - Dinas Luar)';
                        ketBadgeDesk.className = 'text-red-500 font-semibold text-[10px]';
                    } else {
                        ketBadgeDesk.textContent = '(Opsional)';
                        ketBadgeDesk.className = 'text-slate-400 font-normal text-[10px]';
                    }
                }
                const descOk = !oorDesk.isOut || keterangan.value.trim().length >= 5;
                const allOk = lokasiOk && fotoOk && descOk;
                if (allOk) { submitBtn.disabled = false; submitBtn.classList.remove('bg-gray-400', 'cursor-not-allowed'); submitBtn.classList.add('bg-green-700', 'hover:bg-green-800'); }
                else { submitBtn.disabled = true; submitBtn.classList.add('bg-gray-400', 'cursor-not-allowed'); submitBtn.classList.remove('bg-green-700', 'hover:bg-green-800'); }
            }

            keterangan?.addEventListener('input', function () {
                const len = this.value.length;
                if (charCount) charCount.textContent = len + '/500';
                if (len > 0) updateProgressStep('desc');
                charCount?.classList.toggle('text-red-500', len >= 500);
                enableSubmitCheck();
            });

            let autoTimerDesktop = null;
            let autoActiveDesktop = false;
            let isSubmittingDesktop = false;

            function stopAutoVerifyDesktop() {
                autoActiveDesktop = false;
                if (autoTimerDesktop) {
                    clearTimeout(autoTimerDesktop);
                    autoTimerDesktop = null;
                }
            }

            function startAutoVerifyDesktop() {
                stopAutoVerifyDesktop();
                autoActiveDesktop = true;
                setOvalStatus('desktop', 'warning', 'POSISIKAN WAJAH DI LINGKARAN', 'Posisikan wajah Anda di dalam lingkaran');
                const ovalRingEl = document.getElementById('oval-ring-desktop');

                const runLoop = async () => {
                    if (!autoActiveDesktop || !streamDesktop || !desktopMQ.matches || cameraPreview.style.display === 'none') return;
                    let nextDelay = 200;
                    if (window.FaceVerifier?.verifyLive && video.readyState >= 2 && video.videoWidth > 0) {
                        try {
                            const result = await window.FaceVerifier.verifyLive(video, ovalRingEl, () => {
                                if (autoActiveDesktop) {
                                    setOvalStatus('desktop', 'matched', 'WAJAH PAS! MEMVERIFIKASI...', 'Tahan posisi sebentar...');
                                }
                            });
                            if (!autoActiveDesktop || !streamDesktop) return;
                            if (result?.status === 'matched') {
                                stopAutoVerifyDesktop();
                                setOvalStatus('desktop', 'matched', 'WAJAH PAS! TERVERIFIKASI', 'Identitas cocok, mengambil foto...');
                                setTimeout(() => handleCaptureDesktop(true), 220);
                                return;
                            } else if (result?.status === 'mismatch') {
                                setOvalStatus('desktop', 'error', result.badge || 'WAJAH TIDAK DIKENALI', result.message || 'Wajah tidak cocok dengan data profil Anda');
                                nextDelay = 380;
                            } else if (result && result.status !== 'cooldown') {
                                setOvalStatus('desktop', result.state || 'warning', result.badge || 'POSISIKAN WAJAH DI LINGKARAN', result.message || 'Posisikan wajah Anda di dalam lingkaran');
                                if (result.status === 'too_dark' || result.status === 'too_bright' || result.status === 'multiple_faces') {
                                    nextDelay = 260;
                                }
                            }
                        } catch { }
                    }
                    if (autoActiveDesktop) {
                        autoTimerDesktop = setTimeout(runLoop, nextDelay);
                    }
                };
                runLoop();
            }

            async function startCameraDesktop() {
                if (isStartingDesktop || !desktopMQ.matches) return;
                isStartingDesktop = true;
                stopAutoVerifyDesktop();

                const cameraLoading = document.getElementById('camera-loading-desktop');
                try {
                    if (streamDesktop) {
                        streamDesktop.getTracks().forEach(t => t.stop());
                        streamDesktop = null;
                    }

                    startCameraBtn.innerHTML = '<span class="spinner"></span> Membuka...';
                    cameraPreview.style.display = 'block';
                    cameraStart.style.display = 'none';
                    if (cameraLoading) cameraLoading.classList.remove('hidden');

                    streamDesktop = await openUserCameraStream([
                        { video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false },
                        { video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false },
                        { video: { facingMode: 'user' }, audio: false },
                        { video: true, audio: false }
                    ]);

                    if (!desktopMQ.matches) {
                        streamDesktop.getTracks().forEach(t => t.stop());
                        streamDesktop = null;
                        return;
                    }

                    video.muted = true;
                    video.srcObject = streamDesktop;

                    await waitForVideoStreamReady(video, 2000);

                    if (cameraLoading) cameraLoading.classList.add('hidden');
                    errorBoxDesktop.classList.add('hidden');
                    startCameraBtn.innerHTML = '<span class="material-symbols-outlined text-base">videocam</span> Buka Kamera';

                    if (window.FaceVerifier?.preload) window.FaceVerifier.preload();
                    startAutoVerifyDesktop();
                } catch (err) {
                    if (streamDesktop) {
                        streamDesktop.getTracks().forEach(t => t.stop());
                        streamDesktop = null;
                    }
                    if (cameraLoading) cameraLoading.classList.add('hidden');
                    cameraPreview.style.display = 'none';
                    cameraStart.style.display = 'block';
                    startCameraBtn.innerHTML = '<span class="material-symbols-outlined text-base">videocam</span> Buka Kamera';
                    photoWarning.innerText = '⚠️ Gagal mengakses kamera: ' + (err.message || 'Izin ditolak.');
                    photoWarning.classList.remove('hidden');
                } finally {
                    isStartingDesktop = false;
                }
            }

            window.startCameraDesktopInit = startCameraDesktop;
            window.stopCameraDesktopInit = function () {
                stopAutoVerifyDesktop();
                if (streamDesktop) { streamDesktop.getTracks().forEach(t => t.stop()); streamDesktop = null; }
            };
            startCameraBtn.addEventListener('click', startCameraDesktop);

            function handleCaptureDesktop(preVerified = false) {
                if (video.videoWidth === 0) { if (typeof showToast === 'function') showToast('Kamera belum siap.', 'warning'); return; }
                stopAutoVerifyDesktop();

                const W = 960, H = 720;
                canvas.width = W; canvas.height = H;
                const ctx = canvas.getContext('2d', { alpha: false, willReadFrequently: true });
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';

                const vw = video.videoWidth, vh = video.videoHeight;
                const vr = vw / vh, tr = W / H;
                let sx, sy, sw, sh;
                if (vr > tr) { sh = vh; sw = vh * tr; sx = (vw - sw) / 2; sy = 0; }
                else { sw = vw; sh = vw / tr; sx = 0; sy = (vh - sh) / 2; }

                ctx.save();
                ctx.translate(W, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, sx, sy, sw, sh, 0, 0, W, H);
                ctx.restore();

                canvas.classList.remove('hidden');
                canvas.style.display = 'block';
                video.pause();

                setOvalStatus('desktop', preVerified ? 'matched' : 'detecting', preVerified ? 'WAJAH TERVERIFIKASI • MEMPROSES...' : 'MEMINDAI WAJAH...');

                requestAnimationFrame(async () => {
                    let errorMsg = null;
                    if (!preVerified) {
                        try {
                            if (window.FaceVerifier?.verify) {
                                await window.FaceVerifier.verify(canvas);
                            }
                        } catch (e) { errorMsg = e; }
                    }

                    if (errorMsg) {
                        setOvalStatus('desktop', 'mismatch', 'WAJAH TIDAK DIKENALI');
                        errorTextScan.textContent = errorMsg.message;
                        errorBoxDesktop.classList.remove('hidden');
                        setTimeout(() => {
                            canvas.classList.add('hidden');
                            canvas.style.display = 'none';
                            video.play().catch(() => { });
                            errorBoxDesktop.classList.add('hidden');
                            startAutoVerifyDesktop();
                        }, 1800);
                    } else {
                        if (streamDesktop) { streamDesktop.getTracks().forEach(t => t.stop()); streamDesktop = null; }
                        fotoBase64.value = canvas.toDataURL('image/jpeg', 0.82);
                        photoTaken.value = '1';
                        faceConfirmed.value = '1';
                        photo.src = fotoBase64.value;
                        cameraPreview.style.display = 'none';
                        photoResult.style.display = 'block';
                        updateProgressStep('photo');
                        enableSubmitCheck();

                        if (preVerified) {
                            if (!latitude.value || !longitude.value) {
                                await fetchLocationDesktop();
                            }
                            const oor = checkOutOfRadius(latitude.value, longitude.value);
                            if (oor.isOut) {
                                errorTextDesktop.textContent = `Anda terdeteksi di luar radius cabang (${oor.distance}m / maks ${OOR_CFG.branchRadius}m). Silakan isi Alasan Dinas Luar (minimal 5 karakter) lalu klik Kirim.`;
                                errorAlertDesktop.classList.remove('hidden');
                                window.scrollToSection('section-desc');
                                if (keterangan) {
                                    keterangan.placeholder = 'Wajib isi alasan dinas luar (min. 5 karakter)...';
                                    keterangan.focus();
                                }
                            } else {
                                enableSubmitCheck();
                                if (typeof showToast === 'function') {
                                    showToast('Wajah terverifikasi! Silakan isi keterangan lalu klik Kirim Absen Masuk.', 'success');
                                }
                            }
                        }
                    }
                });
            }

            retakeBtn.addEventListener('click', function () {
                photoResult.style.display = 'none'; cameraPreview.style.display = 'block'; cameraStart.style.display = 'none';
                fotoBase64.value = ''; photoTaken.value = '0'; faceConfirmed.value = '0';
                photoWarning.classList.add('hidden'); errorBoxDesktop.classList.add('hidden');
                canvas.classList.add('hidden'); canvas.style.display = 'none';
                startCameraDesktop();
            });

            async function fetchLocationDesktop(forceFresh = false) {
                locationStatus.innerHTML = '<span class="text-green-700">📍 Mendapatkan lokasi...</span>';
                try {
                    const position = await getCurrentLocationShared(forceFresh);
                    latitude.value = position.latitude; longitude.value = position.longitude;

                    const fallbackAddr = `Lat: ${position.latitude.toFixed(5)}, Lng: ${position.longitude.toFixed(5)}`;
                    const cachedAddr = getCachedGeoAddressShared(position.latitude, position.longitude);
                    const initialAddr = cachedAddr || fallbackAddr;

                    locationStatus.innerHTML = '<span class="text-green-600">✓ Lokasi berhasil didapatkan</span>';
                    const locInput = document.getElementById('location_name-desktop');
                    if (locInput) locInput.value = initialAddr;
                    if (addressInfo) { addressInfo.classList.remove('hidden'); addressInfo.innerHTML = '<span class="font-semibold">📍 Alamat:</span> ' + initialAddr; }
                    if (openGoogleMapsBtn) { openGoogleMapsBtn.style.display = 'inline-flex'; openGoogleMapsBtn.onclick = () => window.open(`https://www.google.com/maps/search/?api=1&query=${position.latitude},${position.longitude}`, '_blank'); }
                    updateProgressStep('location');
                    enableSubmitCheck();

                    const oorDeskLoc = checkOutOfRadius(position.latitude, position.longitude);
                    if (oorDeskLoc.isOut) {
                        errorTextDesktop.textContent = `Anda terdeteksi di luar radius cabang (${oorDeskLoc.distance}m / maks ${OOR_CFG.branchRadius}m). Silakan isi Alasan Dinas Luar (minimal 5 karakter) lalu klik Kirim.`;
                        errorAlertDesktop.classList.remove('hidden');
                        if (keterangan) keterangan.placeholder = 'Wajib isi alasan dinas luar (min. 5 karakter)...';
                    } else {
                        errorAlertDesktop.classList.add('hidden');
                        if (keterangan) keterangan.placeholder = 'Contoh: WFH, Kunjungan Client, dll.';
                    }
                    if (forceFresh && typeof showToast === 'function') {
                        showToast('Titik lokasi berhasil diperbarui.', 'info');
                    }

                    if (!cachedAddr) {
                        reverseGeocodeShared(position.latitude, position.longitude).then((addr) => {
                            if (addr) {
                                if (locInput) locInput.value = addr;
                                if (addressInfo) addressInfo.innerHTML = '<span class="font-semibold">📍 Alamat:</span> ' + addr;
                            }
                        });
                    }
                } catch (error) { locationStatus.innerHTML = '<span class="text-red-600">✗ ' + error.message + '</span>'; }
            }

            if (getLocationBtn) getLocationBtn.addEventListener('click', () => fetchLocationDesktop(true));

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (isSubmittingDesktop) return;
                errorAlertDesktop.classList.add('hidden');
                if (!latitude.value || !longitude.value) { window.scrollToSection('section-location'); if (typeof showToast === 'function') showToast('Harap dapatkan lokasi terlebih dahulu!', 'warning'); return; }
                if (!fotoBase64.value || photoTaken.value !== '1') { window.scrollToSection('section-photo'); if (typeof showToast === 'function') showToast('Harap ambil foto selfie!', 'warning'); return; }
                const oorDeskSubmit = checkOutOfRadius(latitude.value, longitude.value);
                if (oorDeskSubmit.isOut && keterangan.value.trim().length < 5) { window.scrollToSection('section-desc'); if (typeof showToast === 'function') showToast('Anda di luar radius kantor. Wajib isi alasan dinas luar minimal 5 karakter!', 'warning'); return; }
                isSubmittingDesktop = true;
                submitBtn.disabled = true; submitBtn.innerHTML = '<span class="spinner"></span> Mengirim...';

                fetch('{{ route("shared.absensi.absen-masuk") }}', {
                    method: 'POST', body: new FormData(form), headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                })
                    .then(parseJsonResponseSafe)
                    .then(res => { if (res.status === 200 && res.body.success) window.showSuccessScreen(res.body); else throw new Error(res.body.message || 'Gagal melakukan absen'); })
                    .catch(error => {
                        isSubmittingDesktop = false;
                        errorTextDesktop.textContent = error.message; errorAlertDesktop.classList.remove('hidden'); errorAlertDesktop.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (typeof showToast === 'function') showToast(error.message, 'error');
                        submitBtn.disabled = false; submitBtn.innerHTML = '<span class="material-symbols-outlined text-base">login</span> Kirim Absen Masuk'; enableSubmitCheck();
                    });
            });

            setTimeout(() => {
                enableSubmitCheck();
                if (desktopMQ.matches) {
                    fetchLocationDesktop();
                    startCameraDesktop();
                }
            }, 150);
        })();

        function stopAllAttendanceCameras() {
            window.stopCameraMobileInit?.();
            window.stopCameraDesktopInit?.();
        }
        window.addEventListener('beforeunload', stopAllAttendanceCameras);
        window.addEventListener('pagehide', stopAllAttendanceCameras);

        function syncViewportCamera() {
            if (desktopMQ.matches) {
                window.stopCameraMobileInit?.();
                const photoTakenDesktop = document.getElementById('photo_taken-desktop');
                if (!streamDesktop && (!photoTakenDesktop || photoTakenDesktop.value !== '1')) {
                    window.startCameraDesktopInit?.();
                }
            } else {
                window.stopCameraDesktopInit?.();
                const confirmMobile = document.getElementById('confirmation-fullscreen');
                const scanMobile = document.getElementById('scanning-view-mobile');
                const onLiveMobile = (!confirmMobile || confirmMobile.classList.contains('hidden')) && (!scanMobile || scanMobile.classList.contains('hidden'));
                if (!streamMobile && onLiveMobile) {
                    window.startCameraMobileInit?.();
                }
            }
        }
        if (desktopMQ.addEventListener) desktopMQ.addEventListener('change', syncViewportCamera);
        else if (desktopMQ.addListener) desktopMQ.addListener(syncViewportCamera);
        window.addEventListener('orientationchange', () => setTimeout(syncViewportCamera, 200));
    </script>
    @endpush

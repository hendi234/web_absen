@extends('layouts.app')

@section('title', 'Registrasi Wajah')

@php
    $currentUser = Auth::user();
    $dashRouteName = ($currentUser && method_exists($currentUser, 'dashboardRouteName'))
        ? $currentUser->dashboardRouteName()
        : 'dashboard';
    $homeRoute = Route::has($dashRouteName) ? route($dashRouteName) : url('/');

    $storeFaceRoute = Route::has('profile.register-face.store')
        ? route('profile.register-face.store')
        : (Route::has('karyawan.profile.register-face.store') ? route('karyawan.profile.register-face.store') : '#');
@endphp

@push('styles')
<style>
    @media (max-width: 767px) {
        body>.min-h-screen>.md\:hidden {
            display: none !important;
        }

        html,
        body {
            overflow: hidden !important;
            height: 100vh !important;
            height: 100dvh !important;
            max-height: 100vh !important;
            max-height: 100dvh !important;
            position: fixed !important;
            width: 100% !important;
            top: 0 !important;
            left: 0 !important;
        }

        main {
            padding: 0 !important;
            margin: 0 !important;
            height: 100vh !important;
            height: 100dvh !important;
            overflow: hidden !important;
        }

        .min-h-screen {
            height: 100vh !important;
            height: 100dvh !important;
            min-height: 100vh !important;
            min-height: 100dvh !important;
            overflow: hidden !important;
        }
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    @keyframes ovalDashSpin {
        0% { stroke-dashoffset: 0; }
        100% { stroke-dashoffset: -120; }
    }

    .oval-dash-ring {
        animation: ovalDashSpin 2.4s linear infinite;
    }

    .oval-dash-ring.is-verified {
        animation: none;
    }

    .spinner {
        border: 3px solid rgba(255, 255, 255, 0.35);
        border-top: 3px solid #ffffff;
        border-radius: 50%;
        width: 16px;
        height: 16px;
        display: inline-block;
        vertical-align: middle;
        animation: spin 0.8s linear infinite;
    }

    #preview-canvas-mobile {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style>
@endpush

@section('content')
<form action="{{ $storeFaceRoute }}" method="POST" enctype="multipart/form-data" id="faceForm" data-no-submit-lock>
    @csrf
    <input type="hidden" name="redirect_to" value="{{ $homeRoute }}">
    <input type="hidden" name="face_descriptor" id="face_descriptor">
    <input type="file" name="avatar_url" id="avatarInput" accept="image/jpeg,image/png,image/webp" class="hidden">

    {{-- ============================================================== --}}
    {{-- MOBILE (< md) — FULLSCREEN OVAL FACE GUIDE --}}
    {{-- ============================================================== --}}
    <div class="block md:hidden">

        {{-- 1. TAMPILAN KAMERA PENUH --}}
        <div id="mobile-camera-view" class="fixed inset-0 bg-black z-[100] overflow-hidden" style="height: 100dvh;">
            <video id="webcamVideoMobile" autoplay playsinline muted
                class="absolute inset-0 w-full h-full object-cover z-10"
                style="transform: scaleX(-1);"></video>

            {{-- Overlay Bingkai Oval Putus-Putus (Validasi Geometri Ketat, Seragam dengan Halaman Absensi) --}}
            <div id="oval-overlay-mobile"
                class="absolute inset-0 z-20 pointer-events-none flex flex-col items-center justify-center px-3 pb-24">

                <div id="oval-pill-mobile"
                    class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 shadow-lg transition-colors duration-200"
                    style="margin-bottom: 18px; background: rgba(124, 45, 18, 0.92); border: 1px solid rgba(251, 146, 60, 0.88); color: #ffedd5;">
                    <span id="oval-dot-mobile" class="rounded-full"
                        style="width: 8px; height: 8px; background: #fb923c; display: inline-block;"></span>
                    <span id="oval-status-mobile" class="font-extrabold uppercase tracking-wider"
                        style="font-size: 10px;">MENYIAPKAN AI WAJAH...</span>
                </div>

                <div class="relative flex items-center justify-center shrink-0" style="width: 255px; height: 320px;">
                    <div id="oval-ring-mobile" class="absolute inset-0"
                        style="border-radius: 50%; box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.56);"></div>
                    <svg viewBox="0 0 255 320" width="255" height="320"
                        class="absolute inset-0 overflow-visible" style="display: block;">
                        <ellipse id="oval-dash-mobile" class="oval-dash-ring"
                            cx="127.5" cy="160" rx="124.5" ry="157"
                            fill="none" stroke="#fb923c" stroke-width="3.5"
                            stroke-linecap="round" stroke-dasharray="14 10"
                            style="filter: drop-shadow(0 0 10px rgba(251, 146, 60, 0.85)); transition: stroke 0.2s ease, filter 0.2s ease;" />
                    </svg>
                </div>

                <p id="oval-hint-mobile" class="text-white/95 font-semibold text-center drop-shadow px-4"
                    style="margin-top: 16px; font-size: 12px;">
                    Posisikan wajah Anda di dalam lingkaran
                </p>
            </div>

            {{-- Tombol Back Mobile ke Home --}}
            <a href="{{ $homeRoute }}" onclick="window.stopAllFaceCameras?.()"
                class="absolute top-5 left-4 z-40 w-10 h-10 rounded-full bg-black/55 flex items-center justify-center text-white hover:bg-black/75 transition-colors">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>

            {{-- Tombol Ambil Foto (Terkunci Sampai Wajah Pas & Bingkai Hijau, + Auto-Capture saat Stabil) --}}
            <div class="absolute bottom-0 left-0 right-0 z-30 pb-7 pt-8 flex flex-col items-center">
                <button type="button" id="captureBtnMobile" onclick="captureMobile()" disabled
                    class="w-[72px] h-[72px] rounded-full border-[4px] border-white/40 bg-white/10 flex items-center justify-center shadow-2xl transition-colors disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer">
                    <div id="captureBtnInnerMobile"
                        class="w-[56px] h-[56px] rounded-full bg-slate-300 flex items-center justify-center transition-colors">
                        <span id="captureBtnIconMobile"
                            class="material-symbols-outlined text-slate-600 text-3xl">photo_camera</span>
                    </div>
                </button>
                <p id="captureLabelMobile" class="text-white/80 text-xs mt-2 font-semibold text-center px-4">
                    Paskan wajah di dalam lingkaran hingga bingkai hijau
                </p>
            </div>

            {{-- Loading Overlay Kamera Mobile --}}
            <div id="mobile-loading-ai"
                class="absolute inset-0 bg-slate-950 z-50 flex flex-col items-center justify-center text-white px-6 text-center">
                <span class="material-symbols-outlined text-4xl text-emerald-400 animate-spin mb-3">progress_activity</span>
                <p id="mobile-loading-text" class="text-sm font-semibold">Menyalakan Kamera &amp; AI Wajah...</p>
            </div>

            {{-- Error Overlay Kamera Mobile (dengan Tombol Coba Lagi) --}}
            <div id="mobile-camera-error"
                class="hidden absolute inset-0 bg-slate-950 z-50 flex flex-col items-center justify-center text-white px-6 text-center">
                <span class="material-symbols-outlined text-5xl text-rose-500 mb-3">videocam_off</span>
                <h2 class="text-base font-bold mb-1">Kamera Tidak Dapat Diakses</h2>
                <p id="mobile-camera-error-text" class="text-xs text-slate-300 mb-5 max-w-xs leading-relaxed">
                    Pastikan izin kamera sudah diaktifkan di browser Anda.
                </p>
                <div class="flex items-center gap-3">
                    <button type="button" onclick="startCameraMobile()"
                        class="px-5 py-2.5 bg-[#0F6A3A] hover:bg-[#0A4D2A] text-white text-xs font-bold rounded-xl shadow cursor-pointer">
                        Coba Lagi
                    </button>
                    <a href="{{ $homeRoute }}"
                        class="px-5 py-2.5 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold rounded-xl">
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        {{-- 2. TAMPILAN EKSTRAKSI & ERROR SETELAH JEPRET --}}
        <div id="mobile-scanning-view"
            class="hidden fixed inset-0 bg-black z-[100] flex flex-col justify-center items-center overflow-hidden"
            style="height: 100dvh;">
            <canvas id="preview-canvas-mobile"></canvas>
            <div class="absolute inset-0 bg-black/45 z-10"></div>

            <div id="mobile-processing-badge"
                class="relative z-20 inline-flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-slate-900/90 border border-emerald-400/50 text-white shadow-xl">
                <span class="spinner"></span>
                <span class="text-xs font-bold tracking-wide">Memproses Data Wajah...</span>
            </div>

            <div id="mobile-error-box"
                class="hidden absolute top-14 left-1/2 -translate-x-1/2 bg-rose-600 text-white w-[88%] max-w-sm p-4 rounded-2xl shadow-2xl z-30 flex items-center gap-3">
                <span class="material-symbols-outlined text-2xl shrink-0">error</span>
                <p id="mobile-error-text" class="text-xs font-bold leading-snug"></p>
            </div>

            <div id="mobile-retake-box" class="hidden absolute bottom-10 w-full px-6 z-30">
                <button type="button" onclick="retakeMobile()"
                    class="w-full py-3.5 bg-white text-slate-800 font-bold rounded-xl shadow-lg flex items-center justify-center gap-2 text-sm cursor-pointer">
                    <span class="material-symbols-outlined text-lg">refresh</span> Foto Ulang
                </button>
            </div>
        </div>

        {{-- 3. TAMPILAN KONFIRMASI SIMPAN (z-[100] & 100dvh agar di atas bottom-nav & bisa di-scroll) --}}
        <div id="mobile-confirm-view"
            class="hidden fixed inset-0 bg-slate-50 z-[100] overflow-y-auto overscroll-contain"
            style="height: 100dvh;">
            <div class="bg-[#0F6A3A] text-white pt-5 pb-8 px-5 rounded-b-[2rem] shadow-lg relative">
                <button type="button" onclick="retakeMobile()"
                    class="flex items-center gap-1.5 border border-white/50 text-white px-4 py-1.5 rounded-full text-xs font-medium hover:bg-white/10 transition-colors mb-3 cursor-pointer">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Foto Ulang
                </button>
                <h1 class="text-lg font-bold tracking-wide">Review Registrasi Wajah</h1>
                <p class="text-xs text-emerald-100 mt-0.5">Pastikan foto wajah dan identitas Anda sudah benar.</p>
            </div>

            <div class="px-4 -mt-5 relative z-10 pb-10 max-w-md mx-auto">
                <div class="bg-white rounded-3xl shadow-lg border border-slate-100 p-5 space-y-4">
                    <div class="flex flex-col items-center">
                        <img id="photo-preview-mobile" src="" alt="Foto Wajah"
                            class="w-36 aspect-[3/4] object-cover rounded-2xl shadow-md border-2 border-emerald-200">
                        <span
                            class="mt-2.5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-sm">verified</span> Wajah Valid &amp; Terverifikasi
                        </span>
                    </div>

                    <div class="space-y-2.5 bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <div>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Nama Pegawai</p>
                            <p class="text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Departemen</p>
                            <p class="text-sm font-medium text-slate-700">{{ Auth::user()->employe?->division?->name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Jabatan</p>
                            <p class="text-sm font-medium text-slate-700">{{ Auth::user()->employe?->position ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="bg-red-50 border border-red-200 p-3 rounded-xl flex items-start gap-2">
                        <span class="material-symbols-outlined text-red-500 text-sm mt-0.5 shrink-0">warning</span>
                        <p class="text-xs text-red-700 leading-snug"><strong>Tindakan ini hanya bisa dilakukan SEKALI.</strong> Pastikan foto wajah jelas dan tidak terhalang.</p>
                    </div>

                    <button type="submit" id="submitBtnMobile"
                        class="w-full py-3.5 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0A4D2A] hover:to-emerald-700 text-white font-bold rounded-xl shadow-md flex items-center justify-center gap-2 text-sm cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                        <span class="material-symbols-outlined text-lg">save</span> Simpan Registrasi Wajah
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- DESKTOP / TABLET (>= md) — 2 KOLOM DENGAN OVAL LIVE GUIDE --}}
    {{-- ============================================================== --}}
    <div class="hidden md:block w-full max-w-7xl mx-auto pb-10">

        <div class="mb-6 flex items-center justify-start gap-4 mt-2">
            <a href="{{ $homeRoute }}" onclick="window.stopAllFaceCameras?.()"
                class="w-11 h-11 bg-white border border-slate-200 text-slate-700 rounded-full hover:bg-slate-50 hover:text-green-700 transition-colors flex items-center justify-center shadow-sm shrink-0">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Registrasi Wajah</h1>
                <p class="text-sm text-slate-500 mt-1">Daftarkan wajah untuk verifikasi kehadiran</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 md:p-8 shadow-sm border border-slate-200">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">

                {{-- Kolom Kiri: Info Pegawai --}}
                <div class="lg:col-span-5 space-y-4">
                    <div class="mb-6">
                        <div class="w-14 h-14 bg-emerald-50 rounded-2xl flex items-center justify-center mb-3 border border-emerald-100">
                            <span class="material-symbols-outlined text-2xl text-[#0F6A3A]">face_unlock</span>
                        </div>
                        <p class="text-sm text-slate-500 leading-relaxed">
                            Daftarkan wajah Anda untuk keperluan absensi.<br>
                            <strong class="text-red-500 font-semibold">Tindakan ini hanya bisa dilakukan SEKALI.</strong>
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Pegawai</label>
                        <input type="text" value="{{ Auth::user()->name }}" readonly
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Email</label>
                        <input type="text" value="{{ Auth::user()->email }}" readonly
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Departemen</label>
                        <input type="text" value="{{ Auth::user()->employe?->division?->name ?? '-' }}" readonly
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Jabatan</label>
                        <input type="text" value="{{ Auth::user()->employe?->position ?? '-' }}" readonly
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                    </div>
                </div>

                {{-- Kolom Kanan: Kamera + Oval Live Face Guide --}}
                <div class="lg:col-span-7 space-y-4">
                    <div class="space-y-3">
                        <div class="relative w-full aspect-[4/3] max-h-[460px] bg-slate-900 rounded-2xl overflow-hidden shadow-inner flex items-center justify-center"
                            id="video-container-desktop">
                            <video id="webcamVideoDesktop" autoplay playsinline muted
                                class="w-full h-full object-cover" style="transform: scaleX(-1);"></video>
                            <canvas id="captureCanvasDesktop" class="hidden"></canvas>
                            <img id="cameraPreviewImgDesktop" alt="Preview Wajah"
                                class="absolute inset-0 w-full h-full object-cover hidden">

                            {{-- Loading Overlay Kamera Desktop --}}
                            <div id="desktop-loading-ai"
                                class="absolute inset-0 bg-slate-950/90 z-30 flex flex-col items-center justify-center text-white">
                                <span class="material-symbols-outlined text-3xl text-emerald-400 animate-spin mb-2">progress_activity</span>
                                <p class="text-xs font-semibold">Menyalakan Kamera &amp; AI Wajah...</p>
                            </div>

                            {{-- Overlay Bingkai Oval Putus-Putus Desktop --}}
                            <div id="oval-overlay-desktop"
                                class="absolute inset-0 z-20 pointer-events-none flex flex-col items-center justify-center px-3">
                                <div id="oval-pill-desktop"
                                    class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 shadow-lg transition-colors duration-200"
                                    style="margin-bottom: 14px; background: rgba(124, 45, 18, 0.92); border: 1px solid rgba(251, 146, 60, 0.88); color: #ffedd5;">
                                    <span id="oval-dot-desktop" class="rounded-full"
                                        style="width: 8px; height: 8px; background: #fb923c; display: inline-block;"></span>
                                    <span id="oval-status-desktop" class="font-extrabold uppercase tracking-wider"
                                        style="font-size: 10px;">MENYIAPKAN AI WAJAH...</span>
                                </div>

                                <div class="relative flex items-center justify-center shrink-0" style="width: 220px; height: 265px;">
                                    <div id="oval-ring-desktop" class="absolute inset-0"
                                        style="border-radius: 50%; box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.52);"></div>
                                    <svg viewBox="0 0 220 265" width="220" height="265"
                                        class="absolute inset-0 overflow-visible" style="display: block;">
                                        <ellipse id="oval-dash-desktop" class="oval-dash-ring"
                                            cx="110" cy="132.5" rx="107" ry="129.5"
                                            fill="none" stroke="#fb923c" stroke-width="3.5"
                                            stroke-linecap="round" stroke-dasharray="14 10"
                                            style="filter: drop-shadow(0 0 10px rgba(251, 146, 60, 0.85)); transition: stroke 0.2s ease, filter 0.2s ease;" />
                                    </svg>
                                </div>

                                <p id="oval-hint-desktop" class="text-white/95 font-semibold text-center drop-shadow px-4"
                                    style="margin-top: 12px; font-size: 11px;">
                                    Posisikan wajah Anda di dalam lingkaran
                                </p>
                            </div>

                            {{-- Error Box Desktop --}}
                            <div id="error-box-desktop"
                                class="hidden absolute top-14 left-1/2 -translate-x-1/2 bg-rose-600 text-white w-[85%] max-w-sm p-3.5 rounded-xl shadow-2xl z-40 flex items-center gap-2.5 justify-center">
                                <span class="material-symbols-outlined text-xl shrink-0">error</span>
                                <p id="error-text-desktop" class="text-xs font-bold text-center"></p>
                            </div>
                        </div>

                        <div class="flex justify-center gap-2 pt-1">
                            <button type="button" id="btnCaptureDesktop" onclick="takeSnapshotDesktop()" disabled
                                class="w-full py-3.5 bg-[#0F6A3A] hover:bg-[#0A4D2A] text-white rounded-xl font-bold text-xs md:text-sm shadow-md flex items-center justify-center gap-2 transition-colors disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed disabled:shadow-none cursor-pointer">
                                <span class="material-symbols-outlined text-lg">photo_camera</span>
                                <span id="btnCaptureDesktopText">Paskan Wajah di Dalam Lingkaran</span>
                            </button>
                            <button type="button" id="btnRetakeDesktop" onclick="startCameraDesktop()"
                                class="w-full py-3.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl font-bold text-xs md:text-sm shadow-md hidden items-center justify-center gap-2 transition-colors cursor-pointer">
                                <span class="material-symbols-outlined text-lg">replay</span> Foto Ulang
                            </button>
                        </div>
                    </div>

                    <div id="face-status-desktop"
                        class="hidden p-3.5 rounded-xl text-xs md:text-sm flex items-center justify-between gap-2.5">
                    </div>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-slate-100">
                <button type="submit" id="submitBtnDesktop" disabled
                    class="w-full py-4 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0A4D2A] hover:to-emerald-700 text-white font-bold rounded-xl shadow-md transition-colors disabled:opacity-50 disabled:cursor-not-allowed text-sm md:text-base flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined">save</span> Simpan Registrasi Wajah
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/face-api.min.js') }}"></script>
@include('shared.absensi.components.face-geometry-guard')
<script>
(function () {
    const MODEL_URL = '{{ asset("face-api-model") }}';
    const MAX_AI_SIZE = 224;
    const mobileMQ = window.matchMedia('(max-width: 767px)');

    const AUTO_CAPTURE_STABLE_HITS = 3; // 3 frame hijau stabil (~650ms): tombol Ambil Foto langsung aktif, tahan sebentar -> jepret otomatis
    let mediaStreamMobile = null;
    let mediaStreamDesktop = null;
    let liveGuideTimerMobile = null;
    let liveGuideTimerDesktop = null;
    let liveGuideActiveMobile = false;
    let liveGuideActiveDesktop = false;
    let faceReadyMobile = false;
    let faceReadyDesktop = false;
    let stableHitsMobile = 0;
    let stableHitsDesktop = 0;
    let isMobileProcessing = false;
    let isDesktopProcessing = false;
    let isFormSubmitting = false;

    let modelsReady = false;
    let modelLoadPromise = null;
    let aiCanvas = null;
    let aiCtx = null;

    function getAiCanvas(source, maxDim = MAX_AI_SIZE) {
        const sw = source.videoWidth || source.naturalWidth || source.width || 0;
        const sh = source.videoHeight || source.naturalHeight || source.height || 0;
        if (!sw || !sh) return null;

        const scale = Math.min(1, maxDim / Math.max(sw, sh));
        const dw = Math.max(1, Math.round(sw * scale));
        const dh = Math.max(1, Math.round(sh * scale));

        if (!aiCanvas) {
            aiCanvas = document.createElement('canvas');
            aiCtx = aiCanvas.getContext('2d', { willReadFrequently: true });
        }
        if (aiCanvas.width !== dw || aiCanvas.height !== dh) {
            aiCanvas.width = dw;
            aiCanvas.height = dh;
        }
        aiCtx.drawImage(source, 0, 0, dw, dh);
        return aiCanvas;
    }

    function checkCanvasBrightness(canvas) {
        try {
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            const w = canvas.width, h = canvas.height;
            const x0 = Math.floor(w * 0.25), y0 = Math.floor(h * 0.2);
            const rw = Math.max(1, Math.floor(w * 0.5)), rh = Math.max(1, Math.floor(h * 0.6));
            const data = ctx.getImageData(x0, y0, rw, rh).data;
            let sum = 0, count = 0;
            for (let i = 0; i < data.length; i += 16) {
                sum += (0.299 * data[i]) + (0.587 * data[i + 1]) + (0.114 * data[i + 2]);
                count++;
            }
            return count > 0 ? (sum / count) : 128;
        } catch (_) {
            return 128;
        }
    }

    function getDetectorOptions() {
        if (typeof faceapi === 'undefined' || !faceapi.TinyFaceDetectorOptions) return null;
        return new faceapi.TinyFaceDetectorOptions({
            inputSize: 224,
            scoreThreshold: 0.45
        });
    }

    async function waitForFaceApiScript(maxWaitMs = 8000) {
        const start = Date.now();
        while (typeof faceapi === 'undefined' && (Date.now() - start) < maxWaitMs) {
            await new Promise(r => setTimeout(r, 80));
        }
        return typeof faceapi !== 'undefined';
    }

    async function initFaceEngine() {
        if (modelsReady) return true;
        if (modelLoadPromise) return modelLoadPromise;

        modelLoadPromise = (async () => {
            const available = await waitForFaceApiScript(8000);
            if (!available) throw new Error('Library pengenalan wajah gagal dimuat.');

            if (faceapi.tf) {
                try {
                    if (faceapi.tf.getBackend() !== 'webgl') {
                        await faceapi.tf.setBackend('webgl');
                        await faceapi.tf.ready();
                    }
                } catch (_) {
                    try {
                        await faceapi.tf.setBackend('cpu');
                        await faceapi.tf.ready();
                    } catch (__) { }
                }
            }

            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
            ]);

            // Warm-up shader WebGL 1× di background agar jepretan pertama langsung instan
            try {
                const dummy = document.createElement('canvas');
                dummy.width = 160;
                dummy.height = 160;
                await faceapi.detectSingleFace(dummy, getDetectorOptions());
            } catch (_) { }

            modelsReady = true;
            return true;
        })().catch((err) => {
            modelLoadPromise = null;
            throw err;
        });

        return modelLoadPromise;
    }

    function setOvalState(suffix, state, text, hintText) {
        const pill = document.getElementById(`oval-pill-${suffix}`);
        const dot = document.getElementById(`oval-dot-${suffix}`);
        const status = document.getElementById(`oval-status-${suffix}`);
        const dash = document.getElementById(`oval-dash-${suffix}`);
        const hint = document.getElementById(`oval-hint-${suffix}`);

        if (status && text) status.textContent = text;
        if (hint && hintText) hint.textContent = hintText;

        const palette = {
            detecting: {
                pillBg: 'rgba(124, 45, 18, 0.92)',
                pillBorder: 'rgba(251, 146, 60, 0.88)',
                pillText: '#ffedd5',
                accent: '#fb923c',
                dashArray: '14 10',
                dashFilter: 'drop-shadow(0 0 10px rgba(251, 146, 60, 0.85))',
                verified: false
            },
            ready: {
                pillBg: 'rgba(6, 78, 59, 0.94)',
                pillBorder: 'rgba(52, 211, 153, 0.95)',
                pillText: '#a7f3d0',
                accent: '#34d399',
                dashArray: 'none',
                dashFilter: 'drop-shadow(0 0 14px rgba(52, 211, 153, 0.95))',
                verified: true
            },
            warning: {
                pillBg: 'rgba(124, 45, 18, 0.92)',
                pillBorder: 'rgba(251, 146, 60, 0.88)',
                pillText: '#ffedd5',
                accent: '#fb923c',
                dashArray: '14 10',
                dashFilter: 'drop-shadow(0 0 10px rgba(251, 146, 60, 0.85))',
                verified: false
            },
            error: {
                pillBg: 'rgba(136, 19, 55, 0.94)',
                pillBorder: 'rgba(251, 113, 133, 0.9)',
                pillText: '#fecdd3',
                accent: '#fb7185',
                dashArray: '14 10',
                dashFilter: 'drop-shadow(0 0 10px rgba(251, 113, 133, 0.85))',
                verified: false
            }
        };

        const p = palette[state] || palette.warning;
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

    function setCaptureReadyState(suffix, isReady) {
        if (suffix === 'mobile') {
            faceReadyMobile = isReady;
            const btn = document.getElementById('captureBtnMobile');
            const inner = document.getElementById('captureBtnInnerMobile');
            const icon = document.getElementById('captureBtnIconMobile');
            const label = document.getElementById('captureLabelMobile');
            if (btn) {
                btn.disabled = !isReady;
                btn.classList.toggle('border-emerald-400', isReady);
                btn.classList.toggle('border-white/40', !isReady);
            }
            if (inner) {
                inner.classList.toggle('bg-emerald-500', isReady);
                inner.classList.toggle('bg-slate-300', !isReady);
            }
            if (icon) {
                icon.classList.toggle('text-white', isReady);
                icon.classList.toggle('text-slate-600', !isReady);
            }
            if (label) {
                label.textContent = isReady
                    ? 'Wajah Pas! Ketuk Ambil Foto atau tahan sebentar'
                    : 'Paskan wajah di dalam lingkaran hingga bingkai hijau';
            }
        } else {
            faceReadyDesktop = isReady;
            const btn = document.getElementById('btnCaptureDesktop');
            const txt = document.getElementById('btnCaptureDesktopText');
            if (btn) btn.disabled = !isReady;
            if (txt) {
                txt.textContent = isReady
                    ? 'Wajah Pas! Ambil Foto'
                    : 'Paskan Wajah di Dalam Lingkaran';
            }
        }
    }

    async function evaluateLiveFrame(videoEl, ovalRingEl) {
        if (!modelsReady || typeof faceapi === 'undefined' || !window.FaceGeometryGuard?.validate) {
            return { state: 'warning', text: 'MENYIAPKAN AI WAJAH...', hint: 'Mohon tunggu sebentar...', ready: false };
        }

        const guardRes = await window.FaceGeometryGuard.validate(videoEl, ovalRingEl, { mirrored: true });
        if (!guardRes || !guardRes.ok) {
            return {
                state: guardRes?.state || 'warning',
                text: guardRes?.badge || 'POSISIKAN WAJAH DI LINGKARAN',
                hint: guardRes?.message || 'Posisikan wajah Anda di dalam lingkaran',
                ready: false
            };
        }

        return {
            state: 'ready',
            text: 'WAJAH PAS! • SIAP AMBIL FOTO',
            hint: 'Wajah pas & lurus! Tahan sebentar atau klik Ambil Foto',
            ready: true
        };
    }

    async function extractFaceDescriptor(sourceCanvas) {
        const loaded = await initFaceEngine();
        const opts = getDetectorOptions();
        if (!loaded || !opts) {
            throw new Error('Model AI wajah belum siap. Silakan coba lagi.');
        }

        const small = getAiCanvas(sourceCanvas, MAX_AI_SIZE);
        if (!small) throw new Error('Gambar kamera tidak valid.');

        const allFaces = await faceapi.detectAllFaces(small, opts);
        if (!allFaces || allFaces.length === 0) {
            return null;
        }
        if (allFaces.length > 1) {
            throw new Error('Terdeteksi lebih dari 1 wajah. Pastikan hanya wajah Anda di dalam lingkaran lalu foto ulang.');
        }

        const detection = await faceapi
            .detectSingleFace(small, opts)
            .withFaceLandmarks(true)
            .withFaceDescriptor();

        if (!detection || !detection.descriptor || detection.descriptor.length !== 128) {
            return null;
        }

        return Array.from(detection.descriptor);
    }

    async function openHdCameraStream() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Browser tidak mendukung akses kamera atau halaman belum menggunakan HTTPS.');
        }
        const list = [
            { video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false },
            { video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false },
            { video: { facingMode: 'user' }, audio: false },
            { video: true, audio: false }
        ];
        let lastErr = null;
        for (const c of list) {
            try { return await navigator.mediaDevices.getUserMedia(c); } catch (e) { lastErr = e; }
        }
        throw lastErr || new Error('Kamera tidak dapat diakses.');
    }

    function waitForVideoReady(videoEl, maxWaitMs = 2000) {
        return new Promise((resolve) => {
            let done = false;
            const finish = () => { if (!done) { done = true; clearTimeout(t); resolve(true); } };
            const t = setTimeout(finish, maxWaitMs);
            const tick = () => {
                if (done) return;
                if (videoEl.videoWidth > 0 && videoEl.videoHeight > 0 && videoEl.readyState >= 3) return finish();
                requestAnimationFrame(tick);
            };
            videoEl.addEventListener('playing', finish, { once: true });
            videoEl.play().catch(() => { });
            requestAnimationFrame(tick);
        });
    }

    function attachFileFromCanvas(canvas) {
        return new Promise((resolve, reject) => {
            canvas.toBlob((blob) => {
                if (!blob) {
                    reject(new Error('Gagal membuat file foto.'));
                    return;
                }
                const file = new File([blob], 'face-capture.jpg', { type: 'image/jpeg' });
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                document.getElementById('avatarInput').files = dataTransfer.files;
                resolve(file);
            }, 'image/jpeg', 0.88);
        });
    }

    // ==========================================
    // LIVE FACE GUIDE + AUTO-CAPTURE LOOPS
    // ==========================================
    function stopLiveGuideMobile() {
        liveGuideActiveMobile = false;
        stableHitsMobile = 0;
        if (liveGuideTimerMobile) {
            clearTimeout(liveGuideTimerMobile);
            liveGuideTimerMobile = null;
        }
    }

    function startLiveGuideMobile() {
        stopLiveGuideMobile();
        liveGuideActiveMobile = true;
        setCaptureReadyState('mobile', false);
        setOvalState('mobile', 'warning', modelsReady ? 'POSISIKAN WAJAH DI LINGKARAN' : 'MENYIAPKAN AI WAJAH...', 'Posisikan wajah Anda di dalam lingkaran');

        const video = document.getElementById('webcamVideoMobile');
        const ovalRingEl = document.getElementById('oval-ring-mobile');
        const loop = async () => {
            if (!liveGuideActiveMobile || !mediaStreamMobile || !mobileMQ.matches) return;
            try {
                if (video && video.readyState >= 2 && video.videoWidth > 0) {
                    const res = await evaluateLiveFrame(video, ovalRingEl);
                    if (!liveGuideActiveMobile) return;
                    if (res.ready) {
                        setCaptureReadyState('mobile', true);
                        stableHitsMobile++;
                        if (stableHitsMobile >= AUTO_CAPTURE_STABLE_HITS && !isMobileProcessing) {
                            setOvalState('mobile', 'ready', 'WAJAH PAS! MENGAMBIL FOTO...', 'Memproses foto wajah Anda...');
                            stopLiveGuideMobile();
                            captureMobile();
                            return;
                        }
                        setOvalState('mobile', res.state, res.text, res.hint);
                    } else {
                        stableHitsMobile = 0;
                        setCaptureReadyState('mobile', false);
                        setOvalState('mobile', res.state, res.text, res.hint);
                    }
                }
            } catch (_) { }
            if (liveGuideActiveMobile) {
                liveGuideTimerMobile = setTimeout(loop, 220);
            }
        };
        liveGuideTimerMobile = setTimeout(loop, 180);
    }

    function stopLiveGuideDesktop() {
        liveGuideActiveDesktop = false;
        stableHitsDesktop = 0;
        if (liveGuideTimerDesktop) {
            clearTimeout(liveGuideTimerDesktop);
            liveGuideTimerDesktop = null;
        }
    }

    function startLiveGuideDesktop() {
        stopLiveGuideDesktop();
        liveGuideActiveDesktop = true;
        setCaptureReadyState('desktop', false);
        setOvalState('desktop', 'warning', modelsReady ? 'POSISIKAN WAJAH DI LINGKARAN' : 'MENYIAPKAN AI WAJAH...', 'Posisikan wajah Anda di dalam lingkaran');

        const video = document.getElementById('webcamVideoDesktop');
        const ovalRingEl = document.getElementById('oval-ring-desktop');
        const loop = async () => {
            if (!liveGuideActiveDesktop || !mediaStreamDesktop || mobileMQ.matches) return;
            try {
                if (video && video.readyState >= 2 && video.videoWidth > 0) {
                    const res = await evaluateLiveFrame(video, ovalRingEl);
                    if (!liveGuideActiveDesktop) return;
                    if (res.ready) {
                        setCaptureReadyState('desktop', true);
                        stableHitsDesktop++;
                        if (stableHitsDesktop >= AUTO_CAPTURE_STABLE_HITS && !isDesktopProcessing) {
                            setOvalState('desktop', 'ready', 'WAJAH PAS! MENGAMBIL FOTO...', 'Memproses foto wajah Anda...');
                            stopLiveGuideDesktop();
                            takeSnapshotDesktop();
                            return;
                        }
                        setOvalState('desktop', res.state, res.text, res.hint);
                    } else {
                        stableHitsDesktop = 0;
                        setCaptureReadyState('desktop', false);
                        setOvalState('desktop', res.state, res.text, res.hint);
                    }
                }
            } catch (_) { }
            if (liveGuideActiveDesktop) {
                liveGuideTimerDesktop = setTimeout(loop, 220);
            }
        };
        liveGuideTimerDesktop = setTimeout(loop, 180);
    }

    // ==========================================
    // MOBILE LOGIC
    // ==========================================
    async function startCameraMobile() {
        stopCameraMobile();
        const loadingAI = document.getElementById('mobile-loading-ai');
        const errOverlay = document.getElementById('mobile-camera-error');
        const errText = document.getElementById('mobile-camera-error-text');

        if (errOverlay) errOverlay.classList.add('hidden');
        if (loadingAI) loadingAI.classList.remove('hidden');
        setCaptureReadyState('mobile', false);
        document.getElementById('face_descriptor').value = '';

        // Jalankan load AI & buka kamera secara PARALEL
        initFaceEngine().catch((e) => {
            setOvalState('mobile', 'error', 'AI GAGAL DIMUAT', e?.message || 'Muat ulang halaman');
        });

        try {
            mediaStreamMobile = await openHdCameraStream();
            const video = document.getElementById('webcamVideoMobile');
            video.muted = true;
            video.srcObject = mediaStreamMobile;
            await waitForVideoReady(video, 2000);

            document.getElementById('mobile-camera-view').classList.remove('hidden');
            document.getElementById('mobile-scanning-view').classList.add('hidden');
            document.getElementById('mobile-confirm-view').classList.add('hidden');
            if (loadingAI) loadingAI.classList.add('hidden');

            startLiveGuideMobile();
        } catch (err) {
            if (loadingAI) loadingAI.classList.add('hidden');
            if (errText) errText.textContent = err?.message || 'Pastikan izin kamera sudah diaktifkan di browser Anda.';
            if (errOverlay) errOverlay.classList.remove('hidden');
            if (typeof showToast === 'function') showToast('Kamera tidak dapat diakses: ' + (err?.message || ''), 'error');
        }
    }

    function stopCameraMobile() {
        stopLiveGuideMobile();
        if (mediaStreamMobile) {
            mediaStreamMobile.getTracks().forEach(track => track.stop());
            mediaStreamMobile = null;
        }
    }

    async function captureMobile() {
        if (!faceReadyMobile || isMobileProcessing) return;
        const video = document.getElementById('webcamVideoMobile');
        if (!video || !video.srcObject || video.videoWidth === 0) return;

        isMobileProcessing = true;
        setCaptureReadyState('mobile', false);

        const W = 720, H = 960;
        const canvas = document.createElement('canvas');
        canvas.width = W;
        canvas.height = H;
        const ctx = canvas.getContext('2d');
        const vw = video.videoWidth, vh = video.videoHeight;
        const videoRatio = vw / vh, targetRatio = W / H;
        let sx, sy, sWidth, sHeight;
        if (videoRatio > targetRatio) {
            sHeight = vh; sWidth = vh * targetRatio; sx = (vw - sWidth) / 2; sy = 0;
        } else {
            sWidth = vw; sHeight = vw / targetRatio; sx = 0; sy = (vh - sHeight) / 2;
        }

        ctx.save();
        ctx.translate(W, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, sx, sy, sWidth, sHeight, 0, 0, W, H);
        ctx.restore();

        const previewCanvas = document.getElementById('preview-canvas-mobile');
        previewCanvas.width = W;
        previewCanvas.height = H;
        previewCanvas.getContext('2d').drawImage(canvas, 0, 0);

        stopCameraMobile();
        document.getElementById('mobile-camera-view').classList.add('hidden');
        document.getElementById('mobile-scanning-view').classList.remove('hidden');
        document.getElementById('mobile-processing-badge').classList.remove('hidden');
        document.getElementById('mobile-error-box').classList.add('hidden');
        document.getElementById('mobile-retake-box').classList.add('hidden');

        try {
            const [descriptor] = await Promise.all([
                extractFaceDescriptor(canvas),
                attachFileFromCanvas(canvas)
            ]);

            if (!descriptor) {
                showErrorMobile('Wajah tidak terdeteksi jelas pada foto. Silakan foto ulang di tempat yang cukup cahaya.');
                return;
            }

            document.getElementById('face_descriptor').value = JSON.stringify(descriptor);
            document.getElementById('photo-preview-mobile').src = canvas.toDataURL('image/jpeg', 0.88);
            document.getElementById('mobile-scanning-view').classList.add('hidden');
            const confirmView = document.getElementById('mobile-confirm-view');
            confirmView.classList.remove('hidden');
            confirmView.scrollTop = 0;
        } catch (err) {
            showErrorMobile(err?.message || 'Gagal memproses gambar wajah. Silakan foto ulang.');
        } finally {
            isMobileProcessing = false;
        }
    }

    function showErrorMobile(msg) {
        document.getElementById('mobile-processing-badge').classList.add('hidden');
        document.getElementById('mobile-error-text').textContent = msg;
        document.getElementById('mobile-error-box').classList.remove('hidden');
        document.getElementById('mobile-retake-box').classList.remove('hidden');
    }

    function retakeMobile() {
        document.getElementById('mobile-confirm-view').classList.add('hidden');
        document.getElementById('mobile-scanning-view').classList.add('hidden');
        document.getElementById('mobile-camera-view').classList.remove('hidden');
        document.getElementById('face_descriptor').value = '';
        startCameraMobile();
    }

    // ==========================================
    // DESKTOP LOGIC
    // ==========================================
    async function startCameraDesktop() {
        stopCameraDesktop();
        const video = document.getElementById('webcamVideoDesktop');
        const previewImg = document.getElementById('cameraPreviewImgDesktop');
        const btnCapture = document.getElementById('btnCaptureDesktop');
        const btnRetake = document.getElementById('btnRetakeDesktop');
        const loadingDesktop = document.getElementById('desktop-loading-ai');
        const ovalDesktop = document.getElementById('oval-overlay-desktop');

        video.classList.remove('hidden');
        previewImg.classList.add('hidden');
        if (btnCapture) btnCapture.classList.remove('hidden');
        btnRetake.classList.add('hidden');
        btnRetake.classList.remove('flex');
        if (ovalDesktop) ovalDesktop.classList.remove('hidden');
        if (loadingDesktop) loadingDesktop.classList.remove('hidden');

        setCaptureReadyState('desktop', false);
        document.getElementById('face-status-desktop').classList.add('hidden');
        document.getElementById('submitBtnDesktop').disabled = true;
        document.getElementById('face_descriptor').value = '';
        document.getElementById('error-box-desktop').classList.add('hidden');

        // Jalankan load AI & buka kamera secara PARALEL
        initFaceEngine().catch((e) => {
            setOvalState('desktop', 'error', 'AI GAGAL DIMUAT', e?.message || 'Muat ulang halaman');
        });

        try {
            mediaStreamDesktop = await openHdCameraStream();
            video.muted = true;
            video.srcObject = mediaStreamDesktop;
            await waitForVideoReady(video, 2000);
            if (loadingDesktop) loadingDesktop.classList.add('hidden');
            startLiveGuideDesktop();
        } catch (err) {
            if (loadingDesktop) loadingDesktop.classList.add('hidden');
            if (ovalDesktop) ovalDesktop.classList.add('hidden');
            if (btnCapture) btnCapture.classList.add('hidden');
            const statusBox = document.getElementById('face-status-desktop');
            statusBox.classList.remove('hidden');
            statusBox.className = 'p-3.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-xs md:text-sm flex items-center justify-between gap-2';
            statusBox.innerHTML = `<span class="flex items-center gap-2"><span class="material-symbols-outlined text-base">videocam_off</span> ${err?.message || 'Kamera tidak diizinkan.'}</span><button type="button" onclick="startCameraDesktop()" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold cursor-pointer shrink-0">Coba Lagi</button>`;
        }
    }

    function stopCameraDesktop() {
        stopLiveGuideDesktop();
        if (mediaStreamDesktop) {
            mediaStreamDesktop.getTracks().forEach(track => track.stop());
            mediaStreamDesktop = null;
        }
    }

    async function takeSnapshotDesktop() {
        if (!faceReadyDesktop || isDesktopProcessing) return;
        const video = document.getElementById('webcamVideoDesktop');
        const canvas = document.getElementById('captureCanvasDesktop');
        if (!video || !video.srcObject || video.videoWidth === 0) return;

        isDesktopProcessing = true;
        setCaptureReadyState('desktop', false);

        const W = 960, H = 720;
        canvas.width = W;
        canvas.height = H;
        const ctx = canvas.getContext('2d');
        const vw = video.videoWidth, vh = video.videoHeight;
        const videoRatio = vw / vh, targetRatio = W / H;
        let sx, sy, sWidth, sHeight;

        if (videoRatio > targetRatio) {
            sHeight = vh; sWidth = vh * targetRatio; sx = (vw - sWidth) / 2; sy = 0;
        } else {
            sWidth = vw; sHeight = vw / targetRatio; sx = 0; sy = (vh - sHeight) / 2;
        }

        ctx.save();
        ctx.translate(W, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, sx, sy, sWidth, sHeight, 0, 0, W, H);
        ctx.restore();

        const ovalDesktop = document.getElementById('oval-overlay-desktop');
        if (ovalDesktop) ovalDesktop.classList.add('hidden');

        document.getElementById('cameraPreviewImgDesktop').src = canvas.toDataURL('image/jpeg', 0.88);
        document.getElementById('cameraPreviewImgDesktop').classList.remove('hidden');
        video.classList.add('hidden');
        document.getElementById('btnCaptureDesktop')?.classList.add('hidden');
        document.getElementById('btnRetakeDesktop').classList.remove('hidden');
        document.getElementById('btnRetakeDesktop').classList.add('flex');
        stopCameraDesktop();

        const statusBox = document.getElementById('face-status-desktop');
        const submitBtn = document.getElementById('submitBtnDesktop');
        const errorBoxDesktop = document.getElementById('error-box-desktop');

        submitBtn.disabled = true;
        document.getElementById('face_descriptor').value = '';
        errorBoxDesktop.classList.add('hidden');
        statusBox.classList.remove('hidden');
        statusBox.className = 'p-3.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 text-xs md:text-sm flex items-center gap-2';
        statusBox.innerHTML = '<span class="material-symbols-outlined text-base animate-spin text-[#0F6A3A]">progress_activity</span> Memproses data wajah...';

        try {
            const [descriptor] = await Promise.all([
                extractFaceDescriptor(canvas),
                attachFileFromCanvas(canvas)
            ]);

            if (!descriptor) {
                statusBox.classList.add('hidden');
                errorBoxDesktop.classList.remove('hidden');
                document.getElementById('error-text-desktop').textContent = 'Wajah tidak terdeteksi jelas. Silakan klik Foto Ulang.';
                return;
            }

            document.getElementById('face_descriptor').value = JSON.stringify(descriptor);
            submitBtn.disabled = false;
            statusBox.className = 'p-3.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs md:text-sm flex items-center gap-2 font-semibold';
            statusBox.innerHTML = '<span class="material-symbols-outlined text-base text-emerald-600">check_circle</span> Wajah terverifikasi! Silakan klik Simpan Registrasi Wajah.';
        } catch (err) {
            statusBox.classList.add('hidden');
            errorBoxDesktop.classList.remove('hidden');
            document.getElementById('error-text-desktop').textContent = err?.message || 'Gagal memproses gambar wajah.';
        } finally {
            isDesktopProcessing = false;
        }
    }

    // Expose ke onclick HTML
    window.startCameraMobile = startCameraMobile;
    window.captureMobile = captureMobile;
    window.retakeMobile = retakeMobile;
    window.startCameraDesktop = startCameraDesktop;
    window.takeSnapshotDesktop = takeSnapshotDesktop;
    window.stopAllFaceCameras = function () {
        stopCameraMobile();
        stopCameraDesktop();
    };

    // Sinkronisasi resize Mobile <-> Desktop
    function syncViewportCamera() {
        const hasDescriptor = document.getElementById('face_descriptor')?.value.trim() !== '';
        if (mobileMQ.matches) {
            stopCameraDesktop();
            const confirmMob = document.getElementById('mobile-confirm-view');
            if (!mediaStreamMobile && (!confirmMob || confirmMob.classList.contains('hidden'))) {
                startCameraMobile();
            }
        } else {
            stopCameraMobile();
            if (!mediaStreamDesktop && !hasDescriptor) {
                startCameraDesktop();
            }
        }
    }

    if (mobileMQ.addEventListener) mobileMQ.addEventListener('change', syncViewportCamera);
    else if (mobileMQ.addListener) mobileMQ.addListener(syncViewportCamera);

    // Validasi & Spinner pada tombol Simpan
    document.addEventListener('DOMContentLoaded', () => {
        sessionStorage.removeItem('facePopupClosed');
        sessionStorage.removeItem('facePopupAtasanClosed');

        const form = document.getElementById('faceForm');
        if (form) {
            form.addEventListener('submit', function (e) {
                const descVal = document.getElementById('face_descriptor')?.value.trim() || '';
                if (!descVal) {
                    e.preventDefault();
                    if (typeof showToast === 'function') showToast('Data wajah belum terverifikasi. Silakan ambil foto terlebih dahulu.', 'warning');
                    return;
                }
                if (isFormSubmitting) {
                    e.preventDefault();
                    return;
                }
                isFormSubmitting = true;
                ['submitBtnMobile', 'submitBtnDesktop'].forEach((id) => {
                    const btn = document.getElementById(id);
                    if (btn) {
                        btn.disabled = true;
                        btn.innerHTML = '<span class="spinner"></span> Menyimpan Registrasi...';
                    }
                });
            });
        }

        // Preload AI paralel langsung saat halaman dibuka + nyalakan kamera sesuai viewport
        initFaceEngine().catch(() => { });
        if (mobileMQ.matches) startCameraMobile();
        else startCameraDesktop();
    });

    window.addEventListener('beforeunload', window.stopAllFaceCameras);
    window.addEventListener('pagehide', window.stopAllFaceCameras);
})();
</script>
@endpush

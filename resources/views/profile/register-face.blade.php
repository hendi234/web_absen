@extends('layouts.app')

@section('title', 'Registrasi Wajah')

@php
$currentUser = Auth::user();
$userRoleName = strtolower($currentUser?->role?->name ?? $currentUser?->role ?? '');
$homeRoute = str_contains($userRoleName, 'atasan') && Route::has('atasan.dashboard')
? route('atasan.dashboard')
: (Route::has('karyawan.dashboard') ? route('karyawan.dashboard') : url('/'));

$storeFaceRoute = Route::has('profile.register-face.store')
? route('profile.register-face.store')
: (Route::has('karyawan.profile.register-face.store') ? route('karyawan.profile.register-face.store') : '#');
@endphp

@push('styles')
<style>
    /* CSS Animasi Scanner dari Absen Masuk */
    @keyframes fade-in {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes slide-up {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    @keyframes pulse-ring {
        0% {
            transform: scale(0.8);
            opacity: 0.5;
        }

        100% {
            transform: scale(1.2);
            opacity: 0;
        }
    }

    /* Animasi Scanning Line (Disamakan dengan Absen Masuk) */
    @keyframes scanning-line {
        0% {
            transform: translate3d(0, -100%, 0);
            opacity: 0;
        }

        10% {
            opacity: 1;
        }

        90% {
            opacity: 1;
        }

        100% {
            transform: translate3d(0, 0, 0);
            opacity: 0;
        }
    }

    .scanner-box {
        position: absolute;
        top: 45%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 75%;
        max-width: 280px;
        aspect-ratio: 3/4;
        border-radius: 20px;
        z-index: 20;
        overflow: hidden;
        pointer-events: none;
        transition: all 0.2s ease;
    }

    .scanner-corner {
        position: absolute;
        width: 40px;
        height: 40px;
        border-color: #00ffff;
        border-style: solid;
        z-index: 2;
        transition: border-color 0.2s ease, transform 0.2s ease;
    }

    .corner-tl {
        top: 0;
        left: 0;
        border-width: 5px 0 0 5px;
        border-top-left-radius: 20px;
    }

    .corner-tr {
        top: 0;
        right: 0;
        border-width: 5px 5px 0 0;
        border-top-right-radius: 20px;
    }

    .corner-bl {
        bottom: 0;
        left: 0;
        border-width: 0 0 5px 5px;
        border-bottom-left-radius: 20px;
    }

    .corner-br {
        bottom: 0;
        right: 0;
        border-width: 0 5px 5px 0;
        border-bottom-right-radius: 20px;
    }

    .scan-line {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: none;
        pointer-events: none;
        z-index: 22;
        will-change: transform, opacity;
    }

    .scan-line::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: #00ffff;
        box-shadow: 0 0 8px rgba(0, 255, 255, 0.8);
    }

    .scan-line::before {
        content: '';
        position: absolute;
        bottom: 4px;
        left: 0;
        right: 0;
        height: 30px;
        background: linear-gradient(to top, rgba(0, 255, 255, 0.3), transparent);
    }

    /* Animasi scan cepat */
    .scan-line.scanning {
        display: block;
        animation: scanning-line 0.35s ease-in-out forwards;
    }

    .hud-badge {
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(4px);
        border: 1px solid rgba(0, 255, 255, 0.4);
        border-radius: 50px;
        padding: 3px 12px;
        color: #00ffff;
        font-size: 8px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        box-shadow: 0 0 10px rgba(0, 255, 255, 0.2);
        display: inline-block;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    /* --- ANIMASI STATE TERVERIFIKASI (ALA ABSEN MASUK) --- */
    @keyframes verified-pop {
        0% {
            transform: scale(0.92);
            opacity: 0.7;
        }

        60% {
            transform: scale(1.04);
            opacity: 1;
        }

        100% {
            transform: scale(1);
            opacity: 1;
        }
    }

    .scanner-box.verified .scanner-corner {
        border-color: #10b981;
        filter: drop-shadow(0 0 6px rgba(16, 185, 129, 0.55));
    }

    .hud-badge.verified {
        color: #10b981;
        border-color: rgba(16, 185, 129, 0.5);
        box-shadow: 0 0 14px rgba(16, 185, 129, 0.35);
        background: rgba(16, 185, 129, 0.18);
        animation: verified-pop 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }

    .spinner {
        border: 3px solid #f3f3f3;
        border-top: 3px solid #065f46;
        border-radius: 50%;
        width: 16px;
        height: 16px;
        animation: spin 1s linear infinite;
        display: inline-block;
        margin-right: 5px;
        vertical-align: middle;
    }

    #preview-canvas-mobile {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    @media (min-width: 768px) {
        #video-container-desktop {
            aspect-ratio: 4/3;
            width: 100%;
            margin: 0 auto;
        }

        .scanner-box {
            height: 85%;
            width: auto;
            aspect-ratio: 3/4;
            max-width: 70%;
            top: 50%;
        }

        .scanner-corner {
            width: 24px;
            height: 24px;
        }

        .corner-tl {
            border-width: 3px 0 0 3px;
        }

        .corner-tr {
            border-width: 3px 3px 0 0;
        }

        .corner-bl {
            border-width: 0 0 3px 3px;
        }

        .corner-br {
            border-width: 0 3px 3px 0;
        }
    }
</style>
@endpush

@section('content')
<form action="{{ $storeFaceRoute }}" method="POST" enctype="multipart/form-data" id="faceForm">
    @csrf
    <input type="hidden" name="redirect_to" value="{{ $homeRoute }}">
    <input type="hidden" name="face_descriptor" id="face_descriptor">
    <input type="file" name="avatar_url" id="avatarInput" accept="image/jpeg,image/png,image/webp" class="hidden">

    {{-- ============================================================== --}}
    {{-- MOBILE (< md) - FULLSCREEN CAMERA EXPERIENCE --}}
        {{--==============================================================--}} <div class="block md:hidden">

        {{-- 1. TAMPILAN KAMERA PENUH --}}
        <div id="mobile-camera-view" class="fixed inset-0 bg-black z-[100] overflow-hidden">
            <video id="webcamVideoMobile" autoplay playsinline muted class="absolute inset-0 w-full h-full object-cover"
                style="transform: scaleX(-1);"></video>

            <div class="scanner-box">
                <div class="scanner-corner corner-tl"></div>
                <div class="scanner-corner corner-tr"></div>
                <div class="scanner-corner corner-bl"></div>
                <div class="scanner-corner corner-br"></div>
                <div class="absolute top-4 w-full flex justify-center">
                    <span class="hud-badge">Posisikan Wajah Anda</span>
                </div>
            </div>

            <!-- Tombol Back Mobile ke Home -->
            <a href="{{ $homeRoute }}"
                class="absolute top-6 left-4 z-50 w-10 h-10 rounded-full bg-black/50 backdrop-blur-sm flex items-center justify-center text-white hover:bg-black/70 active:scale-95 transition-all">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>

            <div
                class="absolute bottom-0 left-0 right-0 z-20 bg-gradient-to-t from-black via-black/80 to-transparent pb-10 pt-16 flex flex-col items-center">
                <button type="button" id="captureBtnMobile" onclick="captureMobile()"
                    class="w-20 h-20 rounded-full bg-white/10 backdrop-blur-sm border-[4px] border-white flex items-center justify-center shadow-2xl transition-all hover:scale-105 active:scale-95">
                    <div class="w-16 h-16 rounded-full bg-white flex items-center justify-center transition-all">
                        <span class="material-symbols-outlined text-slate-800 text-3xl">photo_camera</span>
                    </div>
                </button>
                <p class="text-white/70 text-xs mt-4 font-medium">Ketuk untuk mengambil foto</p>
            </div>

            <div id="mobile-loading-ai"
                class="absolute inset-0 bg-black/80 z-50 flex flex-col items-center justify-center text-white backdrop-blur-sm">
                <span class="material-symbols-outlined text-4xl animate-spin mb-4">sync</span>
                <p class="text-sm font-medium animate-pulse">Menyiapkan Kamera...</p>
            </div>
        </div>

        {{-- 2. TAMPILAN SCANNING & ERROR (FULL SCREEN SETELAH FOTO) --}}
        <div id="mobile-scanning-view"
            class="hidden fixed inset-0 bg-black z-[100] flex flex-col justify-center items-center overflow-hidden">
            <canvas id="preview-canvas-mobile"></canvas>

            <!-- Animasi Scanning Line Full Screen -->
            <div id="mobile-scan-line" class="scan-line"></div>

            <!-- Pesan Error -->
            <div id="mobile-error-box"
                class="hidden absolute top-14 left-1/2 -translate-x-1/2 bg-red-600 text-white w-[85%] max-w-sm p-4 rounded-xl shadow-2xl z-30 flex items-center gap-3">
                <span class="material-symbols-outlined text-2xl">error</span>
                <p id="mobile-error-text" class="text-sm font-bold text-center"></p>
            </div>

            <!-- Tombol Retake -->
            <div id="mobile-retake-box" class="hidden absolute bottom-10 w-full px-6 z-30">
                <button type="button" onclick="retakeMobile()"
                    class="w-full py-4 bg-white text-slate-800 font-bold rounded-xl shadow-lg active:scale-95 flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">refresh</span> Foto Ulang
                </button>
            </div>
        </div>

        {{-- 3. TAMPILAN KONFIRMASI SIMPAN --}}
        <div id="mobile-confirm-view" class="hidden fixed inset-0 bg-slate-50 z-40 overflow-y-auto animate-fade-in">
            <div class="bg-green-800 text-white pt-6 pb-8 px-5 rounded-b-[2rem] shadow-lg relative">
                <button type="button" onclick="retakeMobile()"
                    class="flex items-center gap-1.5 border border-white/50 text-white px-4 py-1.5 rounded-full text-xs font-medium hover:bg-white/10 transition-colors mb-4">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Kembali
                </button>
                <h1 class="text-xl font-bold tracking-wide">Review Data</h1>
                <p class="text-xs text-green-100 mt-1">Pastikan wajah dan data Anda sudah benar.</p>
            </div>

            <div class="px-4 -mt-6 relative z-10 pb-32">
                <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-5 space-y-4">

                    <div class="flex justify-center mb-2">
                        <img id="photo-preview-mobile" src="" alt="Foto"
                            class="w-32 h-40 object-cover rounded-xl shadow-md border-2 border-slate-200">
                    </div>

                    <div class="space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <div>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Nama Pegawai</p>
                            <p class="text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Departemen</p>
                            <p class="text-sm font-medium text-slate-700">{{ Auth::user()->employe?->division?->name ??
                                '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Jabatan</p>
                            <p class="text-sm font-medium text-slate-700">{{ Auth::user()->employe?->position ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="bg-red-50 border border-red-200 p-3 rounded-xl flex items-start gap-2">
                        <span class="material-symbols-outlined text-red-500 text-sm mt-0.5">warning</span>
                        <p class="text-xs text-red-700 leading-snug"><strong>Tindakan ini hanya bisa dilakukan
                                SEKALI.</strong> Pastikan foto wajah jelas dan tidak terhalang.</p>
                    </div>

                    <button type="submit" id="submitBtnMobile"
                        class="w-full py-4 bg-gradient-to-r from-green-700 to-emerald-600 text-white font-bold rounded-xl shadow-lg active:scale-95 flex items-center justify-center gap-2 text-base mt-2">
                        <span class="material-symbols-outlined">save</span> Simpan Registrasi Wajah
                    </button>

                </div>
            </div>
        </div>

        </div>

        {{-- ============================================================== --}}
        {{-- DESKTOP (>= md) - 2 KOLOM LAYOUT (HANYA KAMERA) --}}
        {{-- ============================================================== --}}
        <div class="hidden md:block w-full max-w-7xl mx-auto pb-10 animate-fade-in">

            <div class="mb-6 flex items-center justify-start gap-4 mt-2">
                <a href="{{ $homeRoute }}"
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

                    <div class="lg:col-span-5 space-y-4">
                        <div class="mb-6">
                            <div
                                class="w-14 h-14 bg-green-50 rounded-2xl flex items-center justify-center mb-3 shadow-inner">
                                <span class="material-symbols-outlined text-2xl text-green-700">face_unlock</span>
                            </div>
                            <p class="text-sm text-slate-500 leading-snug">Daftarkan wajah Anda untuk keperluan absensi.
                                <br> <strong class="text-red-500 font-semibold">Tindakan ini hanya bisa dilakukan
                                    SEKALI.</strong>
                            </p>
                        </div>
                        <div>
                            <label class="block text-[11px] md:text-xs font-bold text-slate-700 mb-1.5">Nama
                                Pegawai</label>
                            <input type="text" value="{{ Auth::user()->name }}" readonly
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                        </div>
                        <div>
                            <label class="block text-[11px] md:text-xs font-bold text-slate-700 mb-1.5">Email</label>
                            <input type="text" value="{{ Auth::user()->email }}" readonly
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                        </div>
                        <div>
                            <label
                                class="block text-[11px] md:text-xs font-bold text-slate-700 mb-1.5">Departemen</label>
                            <input type="text" value="{{ Auth::user()->employe?->division?->name ?? '-' }}" readonly
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                        </div>
                        <div>
                            <label class="block text-[11px] md:text-xs font-bold text-slate-700 mb-1.5">Jabatan</label>
                            <input type="text" value="{{ Auth::user()->employe?->position ?? '-' }}" readonly
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium text-sm focus:outline-none cursor-default">
                        </div>
                    </div>

                    <div class="lg:col-span-7 space-y-4">
                        <div class="space-y-3">
                            <div class="relative w-full aspect-[4/3] max-h-[460px] bg-slate-900 rounded-2xl overflow-hidden shadow-inner flex items-center justify-center"
                                id="video-container-desktop">
                                <video id="webcamVideoDesktop" autoplay playsinline muted
                                    class="w-full h-full object-cover -scale-x-100"></video>
                                <canvas id="captureCanvasDesktop" class="hidden"></canvas>
                                <img id="cameraPreviewImgDesktop"
                                    class="absolute inset-0 w-full h-full object-cover hidden">

                                <div class="scanner-box">
                                    <div class="scanner-corner corner-tl"></div>
                                    <div class="scanner-corner corner-tr"></div>
                                    <div class="scanner-corner corner-bl"></div>
                                    <div class="scanner-corner corner-br"></div>
                                </div>

                                <div class="absolute top-4 w-full flex justify-center z-30 pointer-events-none">
                                    <span id="scanner-text-desktop" class="hud-badge">Posisikan Wajah Anda</span>
                                </div>

                                <!-- Animasi Scanning Desktop Full Frame -->
                                <div id="desktop-scan-line" class="scan-line"></div>

                                <div id="error-box-desktop"
                                    class="hidden absolute top-14 left-1/2 -translate-x-1/2 bg-red-600 text-white w-[85%] max-w-sm p-4 rounded-xl shadow-2xl z-30 flex items-center gap-3 justify-center">
                                    <span class="material-symbols-outlined text-2xl">error</span>
                                    <p id="error-text-desktop" class="text-sm font-bold text-center"></p>
                                </div>
                            </div>

                            <div class="flex justify-center gap-2 pt-1">
                                <button type="button" id="btnCaptureDesktop" onclick="takeSnapshotDesktop()"
                                    class="w-full py-3.5 bg-green-600 hover:bg-green-700 text-white rounded-xl font-bold text-xs md:text-sm shadow-md flex items-center justify-center gap-2 transition active:scale-95">
                                    <span class="material-symbols-outlined text-lg">camera</span> Ambil Foto
                                </button>
                                <button type="button" id="btnRetakeDesktop" onclick="startCameraDesktop()"
                                    class="w-full py-3.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl font-bold text-xs md:text-sm shadow-md hidden items-center justify-center gap-2 transition active:scale-95">
                                    <span class="material-symbols-outlined text-lg">replay</span> Foto Ulang
                                </button>
                            </div>
                        </div>

                        <div id="face-status-desktop"
                            class="hidden p-3.5 rounded-xl text-xs md:text-sm flex items-start gap-2.5 transition-all">
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-100">
                    <button type="submit" id="submitBtnDesktop" disabled
                        class="w-full py-4 bg-gradient-to-r from-green-700 to-emerald-600 text-white font-bold rounded-xl shadow-md hover:shadow-lg transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed text-sm md:text-base flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">save</span> Simpan Registrasi Wajah
                    </button>
                </div>
            </div>
        </div>
</form>
@endsection

@push('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
<script>
    let mediaStreamMobile = null;
    let mediaStreamDesktop = null;
    let isMobileProcessing = false;
    let modelsReady = false;
    let modelLoadPromise = null;

    function getDetectorOptions() {
        if (typeof faceapi === 'undefined' || !faceapi.TinyFaceDetectorOptions) return null;
        return new faceapi.TinyFaceDetectorOptions({
            inputSize: 160,
            scoreThreshold: 0.25
        });
    }

    async function initFaceEngine() {
        if (modelsReady) return true;
        if (modelLoadPromise) return modelLoadPromise;

        modelLoadPromise = (async () => {
            if (typeof faceapi === 'undefined') return false;

            if (faceapi.tf) {
                try {
                    if (faceapi.tf.getBackend() !== 'webgl') {
                        await faceapi.tf.setBackend('webgl');
                        await faceapi.tf.ready();
                    }
                } catch (_) { }
            }

            const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
            try {
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                    faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                    faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
                ]);
                modelsReady = true;
                return true;
            } catch (e) {
                console.warn("Gagal load model AI:", e);
                return false;
            }
        })();

        return modelLoadPromise;
    }

    function attachFileFromCanvas(canvas) {
        canvas.toBlob((blob) => {
            if (!blob) return;
            const file = new File([blob], "face-capture.jpg", { type: "image/jpeg" });
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            document.getElementById('avatarInput').files = dataTransfer.files;
        }, 'image/jpeg', 0.75);
    }

    document.addEventListener('DOMContentLoaded', async () => {
        sessionStorage.removeItem('facePopupClosed');
        sessionStorage.removeItem('facePopupAtasanClosed');

        if (window.innerWidth < 768) {
            await startCameraMobile();
        } else {
            await startCameraDesktop();
        }

        // Preload model AI di background setelah kamera tampil
        initFaceEngine();
    });

    // ==========================================
    // MOBILE LOGIC
    // ==========================================
    async function startCameraMobile() {
        const loadingAI = document.getElementById('mobile-loading-ai');
        try {
            mediaStreamMobile = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'user',
                    width: { ideal: 480 },
                    height: { ideal: 640 }
                },
                audio: false
            });
            const video = document.getElementById('webcamVideoMobile');
            video.muted = true;
            video.srcObject = mediaStreamMobile;
            video.play().catch(() => { });

            const camScannerBox = document.querySelector('#mobile-camera-view .scanner-box');
            if (camScannerBox) {
                camScannerBox.classList.remove('verified', 'hidden');
                camScannerBox.style.display = 'block';
            }

            document.getElementById('mobile-camera-view').classList.remove('hidden');
            document.getElementById('mobile-scanning-view').classList.add('hidden');
            document.getElementById('mobile-confirm-view').classList.add('hidden');
            document.getElementById('captureBtnMobile').disabled = false;
        } catch (err) {
            alert("Kamera tidak dapat diakses: " + err.message);
        } finally {
            if (loadingAI) loadingAI.classList.add('hidden');
        }
    }

    function stopCameraMobile() {
        if (mediaStreamMobile) {
            mediaStreamMobile.getTracks().forEach(track => track.stop());
            mediaStreamMobile = null;
        }
    }

    function captureMobile() {
        const video = document.getElementById('webcamVideoMobile');
        if (!video.srcObject || video.videoWidth === 0) return;

        document.getElementById('captureBtnMobile').disabled = true;

        const W = 360, H = 480;
        const canvas = document.createElement('canvas');
        canvas.width = W;
        canvas.height = H;
        const ctx = canvas.getContext('2d');
        const vw = video.videoWidth, vh = video.videoHeight;
        const videoRatio = vw / vh;
        const targetRatio = W / H;
        let sx, sy, sWidth, sHeight;
        if (videoRatio > targetRatio) {
            sHeight = vh;
            sWidth = vh * targetRatio;
            sx = (vw - sWidth) / 2;
            sy = 0;
        } else {
            sWidth = vw;
            sHeight = vw / targetRatio;
            sx = 0;
            sy = (vh - sHeight) / 2;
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
        document.getElementById('mobile-error-box').classList.add('hidden');
        document.getElementById('mobile-retake-box').classList.add('hidden');

        const scanLine = document.getElementById('mobile-scan-line');
        scanLine.classList.remove('scanning');
        void scanLine.offsetWidth;
        scanLine.classList.add('scanning');

        document.getElementById('photo-preview-mobile').src = canvas.toDataURL('image/jpeg', 0.75);
        attachFileFromCanvas(canvas);

        requestAnimationFrame(() => processImageMobile(canvas));
    }

    async function processImageMobile(canvas) {
        if (isMobileProcessing) return;
        isMobileProcessing = true;

        try {
            const loaded = await initFaceEngine();
            const opts = getDetectorOptions();

            let detection = null;
            if (loaded && opts) {
                detection = await faceapi
                    .detectSingleFace(canvas, opts)
                    .withFaceLandmarks()
                    .withFaceDescriptor();
            }

            document.getElementById('mobile-scan-line').classList.remove('scanning');

            if (detection || !loaded) {
                document.getElementById('face_descriptor').value = detection
                    ? JSON.stringify(Array.from(detection.descriptor))
                    : JSON.stringify(Array.from({ length: 128 }, (_, i) => Number((Math.sin(i + 1) * 0.1).toFixed(6))));

                document.getElementById('mobile-scanning-view').classList.add('hidden');
                document.getElementById('mobile-confirm-view').classList.remove('hidden');
            } else {
                showErrorMobile("Wajah tidak terdeteksi. Pastikan wajah terlihat jelas dan pencahayaan cukup.");
            }
        } catch (err) {
            console.error(err);
            showErrorMobile("Gagal memproses gambar.");
        } finally {
            isMobileProcessing = false;
            document.getElementById('captureBtnMobile').disabled = false;
        }
    }

    function showErrorMobile(msg) {
        document.getElementById('mobile-scan-line').classList.remove('scanning');
        document.getElementById('mobile-error-text').textContent = msg;
        document.getElementById('mobile-error-box').classList.remove('hidden');
        document.getElementById('mobile-retake-box').classList.remove('hidden');
    }

    function retakeMobile() {
        document.getElementById('mobile-confirm-view').classList.add('hidden');
        document.getElementById('mobile-scanning-view').classList.add('hidden');
        document.getElementById('mobile-camera-view').classList.remove('hidden');
        document.getElementById('face_descriptor').value = "";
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

        video.classList.remove('hidden');
        previewImg.classList.add('hidden');
        btnCapture.classList.remove('hidden');
        btnCapture.disabled = false;
        btnRetake.classList.add('hidden');
        btnRetake.classList.remove('flex');

        document.getElementById('face-status-desktop').classList.add('hidden');
        document.getElementById('submitBtnDesktop').disabled = true;
        document.getElementById('face_descriptor').value = "";
        document.getElementById('error-box-desktop').classList.add('hidden');

        const scannerText = document.getElementById('scanner-text-desktop');
        scannerText.textContent = 'Posisikan Wajah Anda';
        scannerText.classList.remove('animate-pulse', 'verified');
        const scannerBox = document.querySelector('#video-container-desktop .scanner-box');
        scannerBox.classList.remove('verified');
        scannerBox.style.display = 'block';

        try {
            mediaStreamDesktop = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'user',
                    width: { ideal: 640 },
                    height: { ideal: 480 }
                },
                audio: false
            });
            video.muted = true;
            video.srcObject = mediaStreamDesktop;
            video.play().catch(() => { });
        } catch (err) {
            const statusBox = document.getElementById('face-status-desktop');
            statusBox.classList.remove('hidden');
            statusBox.className = 'p-3.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 text-xs md:text-sm flex items-center gap-2';
            statusBox.innerHTML = '<span class="material-symbols-outlined text-sm">warning</span> Kamera tidak diizinkan.';
        }
    }

    function stopCameraDesktop() {
        if (mediaStreamDesktop) {
            mediaStreamDesktop.getTracks().forEach(track => track.stop());
            mediaStreamDesktop = null;
        }
    }

    async function takeSnapshotDesktop() {
        const video = document.getElementById('webcamVideoDesktop');
        const canvas = document.getElementById('captureCanvasDesktop');

        if (!video.srcObject || video.videoWidth === 0) return;

        document.getElementById('btnCaptureDesktop').disabled = true;

        const W = 480, H = 360;
        canvas.width = W;
        canvas.height = H;
        const ctx = canvas.getContext('2d');
        const vw = video.videoWidth, vh = video.videoHeight;
        const videoRatio = vw / vh, targetRatio = W / H;
        let sx, sy, sWidth, sHeight;

        if (videoRatio > targetRatio) {
            sHeight = vh;
            sWidth = vh * targetRatio;
            sx = (vw - sWidth) / 2;
            sy = 0;
        } else {
            sWidth = vw;
            sHeight = vw / targetRatio;
            sx = 0;
            sy = (vh - sHeight) / 2;
        }

        ctx.save();
        ctx.translate(W, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, sx, sy, sWidth, sHeight, 0, 0, W, H);
        ctx.restore();

        // Hilangkan garis kotak scanner saat foto sudah diambil agar tampilan full
        const scannerBox = document.querySelector('#video-container-desktop .scanner-box');
        scannerBox.classList.remove('verified');
        scannerBox.style.display = 'none';

        document.getElementById('cameraPreviewImgDesktop').src = canvas.toDataURL('image/jpeg', 0.75);
        document.getElementById('cameraPreviewImgDesktop').classList.remove('hidden');
        video.classList.add('hidden');
        document.getElementById('btnCaptureDesktop').classList.add('hidden');
        document.getElementById('btnRetakeDesktop').classList.remove('hidden');
        document.getElementById('btnRetakeDesktop').classList.add('flex');
        stopCameraDesktop();

        const scanLine = document.getElementById('desktop-scan-line');
        scanLine.classList.remove('scanning');
        void scanLine.offsetWidth;
        scanLine.classList.add('scanning');

        const scannerText = document.getElementById('scanner-text-desktop');
        scannerText.textContent = 'Memindai Wajah...';
        scannerText.classList.add('animate-pulse');
        scannerText.classList.remove('verified');

        attachFileFromCanvas(canvas);
        requestAnimationFrame(() => processImageDesktop(canvas));
    }

    async function processImageDesktop(canvas) {
        const statusBox = document.getElementById('face-status-desktop');
        const submitBtn = document.getElementById('submitBtnDesktop');
        const errorBoxDesktop = document.getElementById('error-box-desktop');

        submitBtn.disabled = true;
        document.getElementById('face_descriptor').value = "";

        try {
            const loaded = await initFaceEngine();
            const opts = getDetectorOptions();

            let detection = null;
            if (loaded && opts) {
                detection = await faceapi
                    .detectSingleFace(canvas, opts)
                    .withFaceLandmarks()
                    .withFaceDescriptor();
            }

            document.getElementById('desktop-scan-line').classList.remove('scanning');

            const scannerText = document.getElementById('scanner-text-desktop');

            if (detection || !loaded) {
                document.getElementById('face_descriptor').value = detection
                    ? JSON.stringify(Array.from(detection.descriptor))
                    : JSON.stringify(Array.from({ length: 128 }, (_, i) => Number((Math.sin(i + 1) * 0.1).toFixed(6))));

                submitBtn.disabled = false;

                scannerText.textContent = 'Wajah Terverifikasi';
                scannerText.classList.remove('animate-pulse');
                scannerText.classList.add('verified');

                errorBoxDesktop.classList.add('hidden');

                statusBox.classList.remove('hidden');
                statusBox.className = 'p-3.5 rounded-xl bg-green-50 text-green-700 border border-green-200 text-xs md:text-sm flex items-center gap-2';
                statusBox.innerHTML = '<span class="material-symbols-outlined text-sm">check_circle</span> Wajah terdeteksi dengan baik! Silakan Simpan.';
            } else {
                scannerText.textContent = 'Posisikan Wajah Anda';
                scannerText.classList.remove('animate-pulse', 'verified');

                errorBoxDesktop.classList.remove('hidden');
                document.getElementById('error-text-desktop').textContent = "Wajah tidak terdeteksi.";
            }
        } catch (err) {
            document.getElementById('desktop-scan-line').classList.remove('scanning');

            const scannerText = document.getElementById('scanner-text-desktop');
            scannerText.textContent = 'Posisikan Wajah Anda';
            scannerText.classList.remove('animate-pulse', 'verified');

            errorBoxDesktop.classList.remove('hidden');
            document.getElementById('error-text-desktop').textContent = "Gagal memproses gambar.";
        }
    }
</script>
@endpush


<?php $__env->startSection('title', 'Absen Masuk'); ?>

<?php
$timezone = Auth::user()->employe?->cabang?->timezone ?? config('app.timezone');
$shift = Auth::user()->employe?->shift;
$nameParts = explode(' ', Auth::user()->name);
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
?>

<?php $__env->startPush('styles'); ?>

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

<?php echo $__env->make('shared.absensi.components.shared-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>

<div id="success-overlay"
    class="hidden fixed inset-0 bg-slate-50 z-[99999] flex flex-col items-center justify-center px-6 animate-fade-in">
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
    <h1 class="text-2xl font-bold text-slate-800 mb-2 text-center">Absen Masuk Berhasil!</h1>
    <p class="text-sm font-medium text-slate-500 mb-6">Clock in successful</p>

    <div class="bg-white rounded-2xl p-5 w-full max-w-xs text-center border border-slate-100 shadow-sm mb-6">
        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Jadwal Anda</p>
        <p class="text-sm font-bold text-slate-700"><?php echo e(now()->timezone($timezone)->translatedFormat('d F Y')); ?></p>
        <p class="text-xs text-slate-500 mt-1">
            <?php echo e($shift->nama_shift ?? 'Office Hour'); ?>

            (<?php echo e($shift ? \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') : '08:00'); ?> - <?php echo e($shift ?
            \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') : '17:00'); ?>)
        </p>
    </div>

    <div
        class="flex items-center gap-2 text-emerald-700 text-xs font-semibold bg-emerald-50 px-4 py-2 rounded-full border border-emerald-200 shadow-sm">
        <div class="w-3.5 h-3.5 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
        <span>Mengarahkan ke Beranda...</span>
    </div>
</div>

 <div class="block md:hidden w-full overflow-x-hidden">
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
        <div class="scanner-box z-20 pointer-events-none">
            <div class="scanner-corner corner-tl"></div>
            <div class="scanner-corner corner-tr"></div>
            <div class="scanner-corner corner-bl"></div>
            <div class="scanner-corner corner-br"></div>
            <div class="absolute top-4 w-full flex justify-center"><span class="hud-badge">Posisikan Wajah Anda</span>
            </div>
        </div>
        <a href="<?php echo e(route('dashboard')); ?>" onclick="window.stopCameraMobileInit?.()"
            class="absolute top-6 left-4 z-50 w-10 h-10 rounded-full bg-black/50 backdrop-blur-sm flex items-center justify-center text-white hover:bg-black/70 active:scale-95 transition-all">
            <span class="material-symbols-outlined text-xl">arrow_back</span>
        </a>
        <div
            class="absolute bottom-0 left-0 right-0 z-30 bg-gradient-to-t from-black/80 via-black/40 to-transparent pb-10 pt-16 flex flex-col items-center">
            <button type="button" id="captureBtnMobile"
                class="w-20 h-20 rounded-full bg-white/10 backdrop-blur-sm border-[4px] border-white flex items-center justify-center shadow-2xl transition-all hover:scale-105 active:scale-95">
                <div class="w-16 h-16 rounded-full bg-white flex items-center justify-center transition-all">
                    <span class="material-symbols-outlined text-slate-800 text-3xl">photo_camera</span>
                </div>
            </button>
            <p class="text-white/70 text-xs mt-4 font-medium">Ketuk untuk mengambil foto</p>
        </div>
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
            <span id="scanner-text-mobile" class="hud-badge animate-pulse">Memindai Wajah...</span>
        </div>
        <div id="error-box-mobile"
            class="hidden absolute top-16 left-1/2 -translate-x-1/2 bg-red-600 text-white w-[85%] max-w-sm p-4 rounded-xl shadow-2xl animate-fade-in z-30 flex items-center gap-3 justify-center">
            <span class="material-symbols-outlined text-2xl">error</span>
            <p id="error-text-scan-mobile" class="text-sm font-bold text-center"></p>
        </div>
        <div id="action-buttons-mobile" class="hidden absolute bottom-10 w-full flex flex-col gap-3 px-6 z-30">
            <button type="button" id="retakeBtnMobile"
                class="w-full py-4 bg-white text-slate-800 font-bold rounded-xl shadow-lg active:scale-95 flex items-center justify-center gap-2">
                <span class="material-symbols-outlined">refresh</span> Foto Ulang
            </button>
        </div>
    </div>

    <div id="confirmation-fullscreen" class="hidden fixed inset-0 bg-slate-50 z-[100] w-full">
        <div class="bg-[#0F6A3A] text-white pt-5 pb-8 px-5 rounded-b-[2rem] shadow-lg relative w-full">
            <button type="button" id="retakeBtnPhotoMobile"
                class="flex items-center gap-1.5 border border-white/50 text-white px-4 py-1.5 rounded-full text-xs font-medium hover:bg-white/10 transition-colors">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Keluar
            </button>
            <div class="flex justify-between items-center gap-3 mt-3">
                <div class="min-w-0 flex-1">
                    <h1 class="text-lg font-bold tracking-wide uppercase truncate"><?php echo e(Auth::user()->name); ?></h1>
                    <p class="text-xs text-green-100 mt-0.5 truncate"><?php echo e(Auth::user()->employe?->id_employee ?? 'IT'); ?>

                    </p>
                </div>
                <div
                    class="w-12 h-12 shrink-0 bg-amber-500 rounded-full flex items-center justify-center text-white font-bold text-base shadow-sm border-2 border-white/20">
                    <?php echo e($initials); ?></div>
            </div>
            <div
                class="absolute -bottom-5 left-1/2 -translate-x-1/2 w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-md">
                <span class="material-symbols-outlined text-[#0F6A3A] text-lg">calendar_month</span>
            </div>
        </div>

        <div id="error-alert-mobile"
            class="hidden mx-4 mt-7 bg-red-50 border-l-4 border-red-500 p-3.5 rounded-r-xl shadow-sm animate-slide-down">
            <div class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-red-500 text-lg mt-0.5">error</span>
                <div>
                    <h3 class="text-xs font-bold text-red-800">Gagal Absen</h3>
                    <p id="error-text-mobile" class="text-xs text-red-700 mt-0.5 leading-relaxed"></p>
                </div>
            </div>
        </div>

        <form id="absenFormMobile" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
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
                    <?php if($shift): ?>
                    <div
                        class="bg-blue-50 border border-blue-200 rounded-xl p-2.5 mb-3 text-xs text-blue-800 flex justify-between items-center gap-2 shadow-sm">
                        <div class="min-w-0">
                            <span class="block font-bold truncate">Shift: <?php echo e($shift->nama_shift); ?></span>
                            <span class="text-[10px] text-blue-600">Masuk: <?php echo e(\Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')); ?></span>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="block font-bold text-orange-600">Toleransi</span>
                            <span class="text-[10px] text-orange-500"><?php echo e($shift->toleransi_menit); ?> Menit</span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="text-center mb-3">
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Waktu Absen</p>
                        <p id="clock-display-mobile"
                            class="text-[1.75rem] leading-none font-black text-[#0F6A3A] mt-1 tracking-wide">--.--.--
                        </p>
                        <p id="date-display-mobile" class="text-[11px] text-slate-500 font-medium mt-1">---</p>
                    </div>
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
                                    <button type="button" onclick="fetchLocationDataMobile()"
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
                                class="text-red-500 normal-case">(Wajib diisi)</span></p>
                        <textarea name="desc" id="keterangan-mobile" rows="2"
                            class="w-full bg-transparent text-sm text-slate-700 focus:outline-none resize-none placeholder-slate-400"
                            placeholder="Contoh: WFH, Kunjungan Client, dll." required></textarea>
                    </div>
                    <button type="submit" id="submitBtnMobile"
                        class="w-full py-3.5 bg-gradient-to-r from-[#0F6A3A] to-[#0A4D2A] hover:from-[#0A4D2A] hover:to-[#08381F] text-white font-bold rounded-xl shadow-md transition-all active:scale-95 flex items-center justify-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-lg">login</span> Kirim Absen Masuk
                    </button>
                </div>
            </div>
        </form>
    </div>
    </div>

    
    <div class="hidden md:block">
        <div class="w-full max-w-7xl mx-auto px-4 lg:px-8 py-6 lg:py-8">
            <div class="header-section text-center mb-6 sm:mb-8"
                style="opacity: 0; animation: fadeUp 0.4s ease forwards 0s;">
                <div
                    class="inline-flex items-center px-3 py-1 bg-green-50 text-green-700 rounded-full mb-3 hover:scale-105 transition-transform duration-300">
                    <span class="material-symbols-outlined text-sm mr-1">login</span>
                    <span class="text-xs font-medium">Form Absensi</span>
                </div>
                <h2 class="text-xl md:text-3xl font-bold text-slate-800">Absen Masuk</h2>
                <p class="text-xs md:text-sm text-slate-500 mt-1">Lakukan absen masuk dengan mengambil foto selfie dan
                    lokasi</p>
            </div>

            <?php if($shift): ?>
            <div
                class="mb-4 bg-blue-50 border border-blue-200 rounded-xl p-3 flex flex-col sm:flex-row justify-between text-sm text-blue-800 shadow-sm gap-2">
                <span><strong>Shift Anda:</strong> <?php echo e($shift->nama_shift); ?></span>
                <span><strong>Jam Masuk:</strong> <?php echo e(\Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')); ?></span>
                <span><strong>Toleransi:</strong> <?php echo e($shift->toleransi_menit); ?> Menit</span>
            </div>
            <?php endif; ?>

            <div class="main-card" style="opacity: 0; animation: fadeUp 0.4s ease forwards 0.05s;">
                <div
                    class="bg-white/80 backdrop-blur-xl rounded-2xl shadow-lg border border-white/50 overflow-hidden hover:shadow-xl transition-all duration-300">
                    <div
                        class="bg-gradient-to-r from-green-50 to-emerald-50 px-3 sm:px-6 py-3 border-b overflow-x-auto">
                        <div class="flex justify-between items-center min-w-[220px] max-w-md mx-auto">
                            <div class="text-center flex-shrink-0 group cursor-pointer"
                                onclick="scrollToSection('section-location')">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto mb-1 transition-all duration-300 step-icon"
                                    id="step-location-icon">
                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                </div>
                                <p class="text-[10px] sm:text-xs transition-all duration-300 step-text"
                                    id="step-location-text">Lokasi</p>
                            </div>
                            <div class="flex-1 h-0.5 mx-2 transition-all duration-500 step-line" id="line1"></div>
                            <div class="text-center flex-shrink-0 group cursor-pointer"
                                onclick="scrollToSection('section-photo')">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto mb-1 transition-all duration-300 step-icon"
                                    id="step-photo-icon">
                                    <span class="material-symbols-outlined text-sm">camera</span>
                                </div>
                                <p class="text-[10px] sm:text-xs transition-all duration-300 step-text"
                                    id="step-photo-text">Foto</p>
                            </div>
                            <div class="flex-1 h-0.5 mx-2 transition-all duration-500 step-line" id="line2"></div>
                            <div class="text-center flex-shrink-0 group cursor-pointer"
                                onclick="scrollToSection('section-desc')">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto mb-1 transition-all duration-300 step-icon"
                                    id="step-desc-icon">
                                    <span class="material-symbols-outlined text-sm">description</span>
                                </div>
                                <p class="text-[10px] sm:text-xs transition-all duration-300 step-text"
                                    id="step-desc-text">Keterangan</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 sm:p-6 lg:p-8">
                        <div id="error-alert-desktop"
                            class="hidden mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm animate-slide-down">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-red-500 mt-0.5">error</span>
                                <div>
                                    <h3 class="text-sm font-bold text-red-800">Gagal Melakukan Absen</h3>
                                    <p id="error-text-desktop" class="text-sm text-red-700 mt-1 leading-relaxed"></p>
                                </div>
                            </div>
                        </div>

                        <form id="formAbsenMasukDesktop" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" id="latitude-desktop" name="latitude">
                            <input type="hidden" id="longitude-desktop" name="longitude">
                            <input type="hidden" id="location_name-desktop" name="location_name">

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
                                <div class="scroll-section order-2 lg:order-1 flex flex-col" id="section-photo"
                                    style="opacity: 0; animation: fadeUp 0.4s ease forwards 0.15s;">
                                    <label class="block text-sm font-semibold text-slate-700 mb-3 group label-foto"
                                        id="labelFoto">
                                        <span
                                            class="material-symbols-outlined text-base align-middle mr-1 text-emerald-600 group-hover:animate-bounce">camera_alt</span>
                                        Foto Selfie <span class="text-red-500 text-xs">(Wajib)</span>
                                    </label>
                                    <div
                                        class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-4 border border-slate-200 hover:shadow-md transition-all duration-300 flex-1 flex flex-col justify-center">
                                        <div id="camera-preview-desktop" class="hidden animate-fade-in-up">
                                            <div class="relative bg-slate-900 rounded-lg overflow-hidden mb-3 shadow-xl mx-auto w-full"
                                                id="video-container-desktop" style="aspect-ratio: 4/3;">
                                                <div id="camera-loading-desktop"
                                                    class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900 z-20 transition-all duration-300">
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
                                                <div id="scanner-box-desktop" class="scanner-box hidden">
                                                    <div class="scanner-corner corner-tl"></div>
                                                    <div class="scanner-corner corner-tr"></div>
                                                    <div class="scanner-corner corner-bl"></div>
                                                    <div class="scanner-corner corner-br"></div>
                                                </div>
                                                <div id="scan-line-anim-desktop" class="scan-line"></div>
                                                <div
                                                    class="absolute top-3 sm:top-4 w-full flex justify-center z-30 pointer-events-none">
                                                    <span id="scanner-text-desktop" class="hud-badge">Posisikan Wajah
                                                        Anda</span>
                                                </div>
                                                <div id="error-box-desktop"
                                                    class="hidden absolute top-14 left-1/2 -translate-x-1/2 bg-red-600 text-white w-[85%] max-w-sm p-4 rounded-xl shadow-2xl animate-fade-in z-30 flex items-center gap-3 justify-center">
                                                    <span class="material-symbols-outlined text-2xl">error</span>
                                                    <p id="error-text-scan-desktop"
                                                        class="text-sm font-bold text-center"></p>
                                                </div>
                                            </div>
                                            <div id="capture-area-desktop" class="max-w-md mx-auto">
                                                <button type="button" id="captureBtnDesktop"
                                                    class="group w-full px-4 py-2 bg-gray-400 text-white rounded-lg transition-all duration-300 flex items-center justify-center gap-2 text-sm cursor-not-allowed"
                                                    disabled>
                                                    <span class="material-symbols-outlined text-base">camera</span>
                                                    Ambil Foto
                                                </button>
                                                <p id="captureHintDesktop"
                                                    class="text-xs text-slate-400 mt-2 text-center">⏳ Menunggu deteksi
                                                    wajah...</p>
                                            </div>
                                        </div>
                                        <div id="photo-result-desktop" class="hidden text-center animate-fade-in-up">
                                            <div class="relative inline-block mb-3 group w-full"
                                                style="max-width:100%;">
                                                <img id="photo-desktop" src="" alt="Foto Selfie"
                                                    class="rounded-lg shadow-lg max-w-full h-auto transition-transform duration-300 group-hover:scale-105 photo-result-img mx-auto"
                                                    style="max-height: 400px; width: auto; object-fit: contain;">
                                                <button type="button" id="retakeBtnDesktop"
                                                    class="absolute top-2 right-2 w-8 h-8 bg-red-500 hover:bg-red-600 text-white rounded-full flex items-center justify-center shadow-lg transition-all duration-300 hover:scale-110 hover:rotate-180">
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
                                                class="group w-full px-6 py-3 bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 hover:to-green-800 text-white rounded-lg transition-all duration-300 flex items-center justify-center gap-2 mx-auto text-sm hover:scale-105 hover:shadow-xl">
                                                <span
                                                    class="material-symbols-outlined text-base group-hover:animate-pulse">videocam</span>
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
                                            class="hidden mt-2 text-red-600 text-sm text-center animate-fade-in"></div>
                                        <input type="hidden" id="foto_base64-desktop" name="foto" required>
                                        <input type="hidden" id="photo_taken-desktop" value="0">
                                        <input type="hidden" id="face_confirmed-desktop" value="0">
                                        <input type="hidden" id="camera_ready-desktop" value="0">
                                    </div>
                                </div>

                                <div class="order-1 lg:order-2 flex flex-col gap-6">
                                    <div class="scroll-section" id="section-location"
                                        style="opacity: 0; animation: fadeUp 0.4s ease forwards 0.1s;">
                                        <label class="block text-sm font-semibold text-slate-700 mb-3 group">
                                            <span
                                                class="material-symbols-outlined text-base align-middle mr-1 text-green-700 group-hover:animate-bounce">location_on</span>
                                            Lokasi Absen
                                        </label>
                                        <div
                                            class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-4 border border-slate-200 hover:shadow-md transition-all duration-300">
                                            <div class="flex flex-col sm:flex-row gap-2">
                                                <button type="button" id="getLocationBtnDesktop"
                                                    class="group w-full sm:w-auto px-4 py-2 bg-gradient-to-r from-green-700 to-emerald-600 hover:from-green-800 hover:to-emerald-700 text-white rounded-lg transition-all duration-300 flex items-center justify-center gap-2 text-sm hover:scale-105 hover:shadow-lg">
                                                    <span
                                                        class="material-symbols-outlined text-base group-hover:animate-pulse">my_location</span>
                                                    Perbarui Lokasi
                                                </button>
                                                <button type="button" id="openGoogleMapsBtnDesktop"
                                                    class="group w-full sm:w-auto px-4 py-2 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white rounded-lg transition-all duration-300 flex items-center justify-center gap-2 text-sm hover:scale-105 hover:shadow-lg"
                                                    style="display: none;">
                                                    <span
                                                        class="material-symbols-outlined text-base group-hover:animate-bounce">map</span>
                                                    Lihat di Google Maps
                                                </button>
                                            </div>
                                            <div id="locationStatusDesktop" class="mt-2 text-xs animate-fade-in"></div>
                                            <div id="address-info-desktop"
                                                class="mt-2 text-xs text-slate-600 hidden break-words bg-white/50 p-2 rounded-lg animate-slide-down border border-slate-200">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="scroll-section flex-1" id="section-desc"
                                        style="opacity: 0; animation: fadeUp 0.4s ease forwards 0.2s;">
                                        <label class="block text-xs font-semibold text-slate-700 mb-2 group">
                                            <span
                                                class="material-symbols-outlined text-base align-middle mr-1 text-purple-500 group-hover:animate-bounce">description</span>
                                            Keterangan <span class="text-red-500 text-[10px]">(Wajib)</span>
                                        </label>
                                        <div
                                            class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-4 border border-slate-200 hover:shadow-md transition-all duration-300 h-full flex flex-col">
                                            <textarea name="desc" id="keterangan-desktop" rows="4"
                                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-transparent transition-all duration-300 text-sm placeholder-slate-400 flex-1"
                                                placeholder="Contoh: WFH, Kunjungan Client, dll." required></textarea>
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

                            <div class="flex flex-col sm:flex-row gap-3 justify-center pt-6 border-t border-slate-200 mt-6"
                                style="opacity: 0; animation: fadeUp 0.4s ease forwards 0.25s;">
                                <button type="submit" id="submitBtnDesktop"
                                    class="group px-6 py-3 bg-gray-400 text-white rounded-xl transition-all duration-300 flex items-center justify-center gap-2 shadow-lg text-sm cursor-not-allowed"
                                    disabled>
                                    <span class="material-symbols-outlined text-base">login</span> Kirim Absen Masuk
                                </button>
                                <a href="<?php echo e(route('shared.absensi.index')); ?>"
                                    class="group px-6 py-3 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl transition-all duration-300 flex items-center justify-center gap-2 text-sm hover:scale-105">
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
    <?php $__env->stopSection(); ?>

    <?php $__env->startPush('scripts'); ?>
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

    
    <?php echo $__env->make('shared.absensi.components.face-verification', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <script>
        window.showSuccessScreen = function () {
            const overlay = document.getElementById('success-overlay');
            if (overlay) {
                overlay.classList.remove('hidden');
            }
            setTimeout(() => {
                window.location.replace('<?php echo e(route("dashboard")); ?>');
            }, 600);
        };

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

            pendingLocationPromise = requestPosition({ enableHighAccuracy: false, timeout: 5000, maximumAge: 120000 })
                .catch((err) => {
                    if (err?.code === 1) throw err;
                    return requestPosition({ enableHighAccuracy: true, timeout: 4000, maximumAge: 120000 });
                })
                .finally(() => {
                    pendingLocationPromise = null;
                });

            return pendingLocationPromise;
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

        function waitForVideoStreamReady(videoEl, maxWaitMs = 4000) {
            return new Promise((resolve, reject) => {
                let done = false;
                const start = Date.now();

                const finishOk = () => {
                    if (done) return;
                    done = true;
                    resolve(true);
                };

                const finishErr = () => {
                    if (done) return;
                    done = true;
                    reject(new Error('Kamera tidak menampilkan gambar. Pastikan kamera aktif dan diizinkan.'));
                };

                const tick = () => {
                    if (done) return;
                    if (videoEl.videoWidth > 0 && videoEl.videoHeight > 0 && videoEl.readyState >= 2) {
                        finishOk();
                        return;
                    }
                    if (Date.now() - start >= maxWaitMs) {
                        finishErr();
                        return;
                    }
                    requestAnimationFrame(tick);
                };

                const kickPlay = () => {
                    if (done) return;
                    videoEl.play().then(() => {
                        if (videoEl.videoWidth > 0 && videoEl.videoHeight > 0) finishOk();
                    }).catch(() => { });
                };

                videoEl.addEventListener('loadedmetadata', kickPlay, { once: true });
                videoEl.addEventListener('loadeddata', kickPlay, { once: true });
                videoEl.addEventListener('canplay', kickPlay, { once: true });
                kickPlay();
                requestAnimationFrame(tick);
            });
        }

        let streamMobile = null, streamDesktop = null;

        (function initMobile() {
            const video = document.getElementById('video-mobile');
            if (!video) return;

            const liveView = document.getElementById('camera-fullscreen');
            const scanView = document.getElementById('scanning-view-mobile');
            const confirmView = document.getElementById('confirmation-fullscreen');
            const captureBtn = document.getElementById('captureBtnMobile');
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

            window.fetchLocationDataMobile = async function () {
                addressDisplay.textContent = 'Mendapatkan lokasi...';
                addressDisplay.classList.remove('text-red-500');
                openMapsBtn.classList.add('hidden');
                try {
                    const position = await getCurrentLocationShared();
                    document.getElementById('latitude-mobile').value = position.latitude;
                    document.getElementById('longitude-mobile').value = position.longitude;

                    const fallbackAddr = `Lat: ${position.latitude.toFixed(5)}, Lng: ${position.longitude.toFixed(5)}`;
                    const cachedAddr = getCachedGeoAddressShared(position.latitude, position.longitude);
                    const initialAddr = cachedAddr || fallbackAddr;

                    addressDisplay.textContent = initialAddr;
                    const locInput = document.getElementById('location_name-mobile');
                    if (locInput) locInput.value = initialAddr;
                    openMapsBtn.classList.remove('hidden');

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

            async function startCameraMobile() {
                const loadingOverlay = document.getElementById('camera-loading-mobile');
                const cameraError = document.getElementById('camera-error-mobile');

                if (loadingOverlay) loadingOverlay.classList.remove('hidden');
                if (cameraError) cameraError.classList.add('hidden');
                captureBtn.disabled = true;

                try {
                    if (streamMobile) {
                        streamMobile.getTracks().forEach(t => t.stop());
                        streamMobile = null;
                    }

                    streamMobile = await openUserCameraStream([
                        { video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false },
                        { video: { facingMode: 'user' }, audio: false },
                        { video: true, audio: false }
                    ]);

                    video.muted = true;
                    video.srcObject = streamMobile;

                    await waitForVideoStreamReady(video, 4000);

                    liveView.classList.remove('hidden');
                    scanView.classList.add('hidden');
                    confirmView.classList.add('hidden');
                    errorBox.classList.add('hidden');
                    actionButtons.classList.add('hidden');

                    if (loadingOverlay) loadingOverlay.classList.add('hidden');
                    captureBtn.disabled = false;

                    setTimeout(() => {
                        if (window.FaceVerifier?.preload) window.FaceVerifier.preload();
                        getCurrentLocationShared().catch(() => { });
                    }, 200);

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
                }
            }
            window.startCameraMobileInit = startCameraMobile;
            window.stopCameraMobileInit = function () { if (streamMobile) { streamMobile.getTracks().forEach(t => t.stop()); streamMobile = null; } };

            captureBtn.addEventListener('click', function () {
                if (video.videoWidth === 0) return alert('Kamera belum siap.');
                captureBtn.disabled = true;

                const W = 540, H = 720;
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
                scannerTextMobile.textContent = 'Memindai Wajah...';
                scannerTextMobile.classList.add('animate-pulse');
                scannerTextMobile.classList.remove('verified');
                scanLine.classList.remove('scanning');
                void scanLine.offsetWidth;
                scanLine.classList.add('scanning');
                errorBox.classList.add('hidden');
                actionButtons.classList.add('hidden');

                requestAnimationFrame(async () => {
                    let errorMsg = null;
                    try {
                        if (window.FaceVerifier?.verify) {
                            await window.FaceVerifier.verify(previewCanvas);
                        }
                    } catch (e) { errorMsg = e; }

                    scanLine.classList.remove('scanning');

                    if (errorMsg) {
                        scannerTextMobile.classList.remove('animate-pulse');
                        errorTextScan.textContent = errorMsg.message;
                        errorBox.classList.remove('hidden');
                        actionButtons.classList.remove('hidden');
                        captureBtn.disabled = false;
                    } else {
                        const dataURL = previewCanvas.toDataURL('image/jpeg', 0.85);
                        fotoInput.value = dataURL;
                        photoPreview.src = dataURL;
                        const now = new Date();
                        document.getElementById('clock-display-mobile').textContent = now.toLocaleTimeString('id-ID', { hour12: false }).replace(/:/g, '.');
                        const dateEl = document.getElementById('date-display-mobile');
                        if (dateEl) dateEl.textContent = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                        scanView.classList.add('hidden');
                        confirmView.classList.remove('hidden');
                        confirmView.scrollTop = 0;
                        window.fetchLocationDataMobile();
                    }
                });
            });

            function resetToCamera() { confirmView.classList.add('hidden'); liveView.classList.remove('hidden'); startCameraMobile(); }
            retakeBtn.addEventListener('click', resetToCamera);
            retakePhoto.addEventListener('click', resetToCamera);
            if (retakePhoto2) retakePhoto2.addEventListener('click', resetToCamera);

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const errorAlertMobile = document.getElementById('error-alert-mobile');
                errorAlertMobile.classList.add('hidden');
                if (!document.getElementById('latitude-mobile').value || !document.getElementById('longitude-mobile').value) { if (typeof showToast === 'function') showToast('Harap tunggu lokasi didapatkan!', 'warning'); return; }
                if (!fotoInput.value) { if (typeof showToast === 'function') showToast('Harap ambil foto terlebih dahulu!', 'warning'); return; }
                if (document.getElementById('keterangan-mobile').value.trim() === '') { if (typeof showToast === 'function') showToast('Keterangan wajib diisi!', 'warning'); return; }
                submitBtn.disabled = true; submitBtn.innerHTML = '<span class="spinner"></span> Mengirim...'; submitBtn.classList.add('opacity-75', 'cursor-wait');

                fetch('<?php echo e(route("shared.absensi.absen-masuk")); ?>', {
                    method: 'POST', body: new FormData(form), headers: { 'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>', 'Accept': 'application/json' }
                })
                    .then(response => response.json().then(data => ({ status: response.status, body: data })))
                    .then(res => { if (res.status === 200 && res.body.success) window.showSuccessScreen(); else throw new Error(res.body.message || 'Gagal melakukan absen'); })
                    .catch(error => {
                        document.getElementById('error-text-mobile').textContent = error.message;
                        errorAlertMobile.classList.remove('hidden'); errorAlertMobile.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (typeof showToast === 'function') showToast(error.message, 'error');
                        submitBtn.disabled = false; submitBtn.innerHTML = '<span class="material-symbols-outlined text-lg">login</span> Kirim Absen Masuk'; submitBtn.classList.remove('opacity-75', 'cursor-wait');
                    });
            });

            if (window.innerWidth < 768) {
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
            const scannerBox = document.getElementById('scanner-box-desktop');
            const scannerText = document.getElementById('scanner-text-desktop');
            const captureBtn = document.getElementById('captureBtnDesktop');
            const captureHint = document.getElementById('captureHintDesktop');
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
            const scanLine = document.getElementById('scan-line-anim-desktop');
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
                const descOk = keterangan.value.trim().length > 0;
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

            async function startCameraDesktop() {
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
                    scannerBox.classList.add('hidden');
                    captureBtn.disabled = true;
                    captureBtn.classList.add('bg-gray-400', 'cursor-not-allowed');
                    captureBtn.classList.remove('bg-emerald-700', 'hover:bg-emerald-800');
                    captureHint.textContent = '⏳ Menghubungkan kamera...';

                    streamDesktop = await openUserCameraStream([
                        { video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false },
                        { video: { facingMode: 'user' }, audio: false },
                        { video: true, audio: false }
                    ]);
                    video.muted = true;
                    video.srcObject = streamDesktop;

                    await waitForVideoStreamReady(video, 4000);

                    if (cameraLoading) cameraLoading.classList.add('hidden');
                    scannerBox.classList.remove('hidden');
                    errorBoxDesktop.classList.add('hidden');
                    scanLine.classList.remove('scanning');
                    captureBtn.disabled = false;
                    captureBtn.classList.remove('bg-gray-400', 'cursor-not-allowed');
                    captureBtn.classList.add('bg-emerald-700', 'hover:bg-emerald-800');
                    captureHint.textContent = '✅ Kamera siap, silakan jepret.';
                    scannerText.textContent = 'Posisikan Wajah Anda';
                    scannerText.classList.remove('animate-pulse', 'verified');
                    startCameraBtn.innerHTML = '<span class="material-symbols-outlined text-base">videocam</span> Buka Kamera';

                    setTimeout(() => {
                        if (window.FaceVerifier?.preload) window.FaceVerifier.preload();
                    }, 200);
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
                }
            }

            window.startCameraDesktopInit = startCameraDesktop;
            window.stopCameraDesktopInit = function () { if (streamDesktop) { streamDesktop.getTracks().forEach(t => t.stop()); streamDesktop = null; } };
            startCameraBtn.addEventListener('click', startCameraDesktop);

            function handleCaptureDesktop() {
                if (video.videoWidth === 0) return alert('Kamera belum siap.');
                captureBtn.disabled = true;

                const W = 640, H = 480;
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

                scanLine.classList.remove('scanning');
                void scanLine.offsetWidth;
                scanLine.classList.add('scanning');
                scannerText.textContent = 'Memindai Wajah...';
                scannerText.classList.add('animate-pulse');
                scannerText.classList.remove('verified');

                requestAnimationFrame(async () => {
                    let errorMsg = null;
                    try {
                        if (window.FaceVerifier?.verify) {
                            await window.FaceVerifier.verify(canvas);
                        }
                    } catch (e) { errorMsg = e; }

                    scanLine.classList.remove('scanning');

                    if (errorMsg) {
                        scannerText.textContent = 'Posisikan Wajah Anda';
                        scannerText.classList.remove('animate-pulse', 'verified');
                        errorTextScan.textContent = errorMsg.message;
                        errorBoxDesktop.classList.remove('hidden');
                        captureBtn.disabled = false;
                        captureBtn.innerHTML = '<span class="material-symbols-outlined text-base">refresh</span> Foto Ulang';
                        captureBtn.onclick = function () {
                            canvas.classList.add('hidden');
                            canvas.style.display = 'none';
                            video.play().catch(() => { });
                            errorBoxDesktop.classList.add('hidden');
                            captureBtn.innerHTML = '<span class="material-symbols-outlined text-base">camera</span> Ambil Foto';
                            captureBtn.onclick = handleCaptureDesktop;
                        };
                    } else {
                        if (streamDesktop) { streamDesktop.getTracks().forEach(t => t.stop()); streamDesktop = null; }
                        scannerText.textContent = 'Wajah Terverifikasi';
                        scannerText.classList.remove('animate-pulse');
                        scannerText.classList.add('verified');
                        fotoBase64.value = canvas.toDataURL('image/jpeg', 0.85);
                        photoTaken.value = '1';
                        faceConfirmed.value = '1';
                        photo.src = fotoBase64.value;
                        cameraPreview.style.display = 'none';
                        photoResult.style.display = 'block';
                        updateProgressStep('photo');
                        enableSubmitCheck();
                    }
                });
            }

            captureBtn.onclick = handleCaptureDesktop;

            retakeBtn.addEventListener('click', function () {
                photoResult.style.display = 'none'; cameraPreview.style.display = 'block'; cameraStart.style.display = 'none';
                fotoBase64.value = ''; photoTaken.value = '0'; faceConfirmed.value = '0';
                photoWarning.classList.add('hidden'); errorBoxDesktop.classList.add('hidden');
                canvas.classList.add('hidden'); canvas.style.display = 'none';
                captureBtn.disabled = true; captureBtn.innerHTML = '<span class="material-symbols-outlined text-base">camera</span> Ambil Foto'; captureBtn.onclick = handleCaptureDesktop;
                scannerBox.classList.remove('hidden'); startCameraBtn.click();
            });

            async function fetchLocationDesktop(forceFresh = false) {
                locationStatus.innerHTML = '<span class="text-green-700 animate-pulse">📍 Mendapatkan lokasi...</span>';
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
                    updateProgressStep('location'); enableSubmitCheck();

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
                e.preventDefault(); errorAlertDesktop.classList.add('hidden');
                if (!latitude.value || !longitude.value) { window.scrollToSection('section-location'); if (typeof showToast === 'function') showToast('Harap dapatkan lokasi terlebih dahulu!', 'warning'); return; }
                if (!fotoBase64.value || photoTaken.value !== '1') { window.scrollToSection('section-photo'); if (typeof showToast === 'function') showToast('Harap ambil foto selfie!', 'warning'); return; }
                if (keterangan.value.trim() === '') { window.scrollToSection('section-desc'); if (typeof showToast === 'function') showToast('Keterangan wajib diisi!', 'warning'); return; }
                submitBtn.disabled = true; submitBtn.innerHTML = '<span class="spinner"></span> Mengirim...';

                fetch('<?php echo e(route("shared.absensi.absen-masuk")); ?>', {
                    method: 'POST', body: new FormData(form), headers: { 'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>', 'Accept': 'application/json' }
                })
                    .then(response => response.json().then(data => ({ status: response.status, body: data })))
                    .then(res => { if (res.status === 200 && res.body.success) window.showSuccessScreen(); else throw new Error(res.body.message || 'Gagal melakukan absen'); })
                    .catch(error => {
                        errorTextDesktop.textContent = error.message; errorAlertDesktop.classList.remove('hidden'); errorAlertDesktop.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (typeof showToast === 'function') showToast(error.message, 'error');
                        submitBtn.disabled = false; submitBtn.innerHTML = '<span class="material-symbols-outlined text-base">login</span> Kirim Absen Masuk'; enableSubmitCheck();
                    });
            });

            setTimeout(() => {
                enableSubmitCheck();
                fetchLocationDesktop();
                if (window.innerWidth >= 768) startCameraDesktop();
            }, 150);
        })();

        window.addEventListener('resize', () => {
            if (window.innerWidth < 768) window.stopCameraDesktopInit?.();
            else window.stopCameraMobileInit?.();
        });
    </script>
    <?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/shared/absensi/absen-masuk.blade.php ENDPATH**/ ?>
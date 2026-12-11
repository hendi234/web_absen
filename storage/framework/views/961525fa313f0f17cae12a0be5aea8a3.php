

<style>
    /* TRICK PAKSA: Menghancurkan background/border bawaan wrapper luar */
    div:has(> .mobile-nav-container),
    footer:has(> .mobile-nav-container),
    .mobile-nav-container {
        background-color: transparent !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }

    /* Modern Material Icons Configuration */
    .icon-fill {
        font-variation-settings: 'FILL' 1, 'wght' 600, 'GRAD' 0, 'opsz' 24;
        transition: font-variation-settings 0.3s ease;
    }

    .icon-outline {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        transition: font-variation-settings 0.3s ease;
    }

    /* Smooth bounce untuk item aktif */
    .nav-item-active {
        animation: popIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }

    @keyframes popIn {
        0% {
            transform: scale(0.90);
            opacity: 0.8;
        }

        100% {
            transform: scale(1);
            opacity: 1;
        }
    }

    /* Safe area adjustment untuk HP modern */
    @supports (padding-bottom: env(safe-area-inset-bottom)) {
        .mobile-nav-container {
            padding-bottom: env(safe-area-inset-bottom);
        }
    }

    /* Animasi Pop-up muncul dari bawah */
    @keyframes slideUpPop {
        0% {
            opacity: 0;
            transform: translateY(10px);
        }

        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-pop-in {
        animation: slideUpPop 0.3s ease-out forwards;
    }

    /* Efek Glow untuk FAB */
    .fab-active-glow {
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.3), 0 10px 25px -5px rgba(16, 185, 129, 0.5);
    }

    /* CSS UNTUK MELENGKUNGKAN KE BAWAH (NOTCH) */
    .nav-notch-bg {
        -webkit-mask-image: radial-gradient(circle 44px at 50% 0, transparent 43px, black 44px);
        mask-image: radial-gradient(circle 44px at 50% 0, transparent 43px, black 44px);
    }
</style>

<?php
$user = auth()->user();
$employe = $user?->employe;

// Cek apakah punya shift
$hasShift = !empty($employe?->shift_id) || !empty($employe?->shift);

// Jika punya shift -> tombol ABSEN di tengah hilang
// Jika tidak punya shift -> tombol ABSEN di tengah tampil
$showAbsenCenter = !$hasShift;

// Cek apakah foto/scan wajah sudah terdaftar
$descriptor = $employe?->face_descriptor;
$hasFace = !empty($descriptor) && $descriptor !== '[]' && $descriptor !== 'null';

$showRegisterFaceCenter = $user && !$hasFace;
$showCenterFab = $showRegisterFaceCenter || ($showAbsenCenter && $hasFace);

$isDashboard = request()->routeIs('atasan.dashboard');
$isAbsen = request()->routeIs('shared.absensi.*') && !request()->routeIs('shared.absensi.history*');
$isProfile = request()->routeIs('profile.*');
$isRegisterFace = request()->routeIs('profile.register-face*') || request()->routeIs('*.profile.register-face*');

$routeAbsen = route('shared.absensi.index');
$profileRoute = Route::has('profile.index') ? route('profile.index') : '#';

if (Route::has('profile.register-face')) {
$registerFaceRoute = route('profile.register-face');
} elseif (Route::has('karyawan.profile.register-face')) {
$registerFaceRoute = route('karyawan.profile.register-face');
} else {
$registerFaceRoute = $profileRoute;
}
?>

<!-- SPACER: Memberikan ruang kosong di bawah halaman -->
<div class="h-28 lg:hidden pointer-events-none" aria-hidden="true"></div>

<!-- CONTAINER WRAPPER FLOATING NAV & POP-UP -->
<div class="lg:hidden fixed bottom-4 left-3 right-3 z-[100] mobile-nav-container pointer-events-none !bg-transparent">

    <!-- POP-UP FLOATING DI ATAS MENU (JIKA WAJAH BELUM TERDAFTAR) -->
    <?php if($showRegisterFaceCenter && !$isRegisterFace): ?>
    <div id="autoFacePopupAtasan"
        class="absolute bottom-[90px] left-2 right-2 z-[101] bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-700 p-3 hidden flex-col animate-pop-in pointer-events-auto">
        <button type="button" onclick="closeFacePopupAtasan()"
            class="absolute top-2 right-2 p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors z-[102]">
            <span class="material-symbols-outlined text-[18px]">close</span>
        </button>

        <div class="flex items-center gap-2.5 pr-6">
            <div class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/50 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-red-500 text-[18px]">warning</span>
            </div>
            <div>
                <p class="font-bold text-[12px] text-red-600 dark:text-red-400 leading-tight">Perhatian!</p>
                <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 leading-snug">Foto wajah Anda belum
                    terdaftar.</p>
            </div>
        </div>

        <div class="border-t border-slate-100 dark:border-slate-800 my-2"></div>
        <a href="<?php echo e($registerFaceRoute); ?>"
            class="text-center text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">
            Silakan klik tombol Daftar Wajah atau di sini.
        </a>
        <div
            class="absolute -bottom-1.5 left-1/2 -translate-x-1/2 w-3 h-3 bg-white dark:bg-slate-900 border-r border-b border-slate-200 dark:border-slate-700 transform rotate-45">
        </div>
    </div>
    <?php endif; ?>

    <!-- MAIN NAV KAPSUL -->
    <nav
        class="relative h-[68px] pointer-events-auto flex items-center px-4 justify-between filter drop-shadow-[0_8px_16px_rgba(0,0,0,0.08)]">
        <div
            class="absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-[24px] border border-white/60 dark:border-slate-800 <?php echo e($showCenterFab ? 'nav-notch-bg' : ''); ?>">
        </div>

        <!-- KIRI (Home) -->
        <div class="relative z-10 flex flex-1 justify-center items-center">
            <a href="<?php echo e(route('atasan.dashboard')); ?>"
                class="flex flex-col items-center justify-center w-16 h-14 rounded-xl transition-all duration-200 active:scale-90 <?php echo e($isDashboard ? 'text-green-700 dark:text-green-400 nav-item-active' : 'text-slate-400 hover:text-green-700 dark:hover:text-green-400'); ?>">
                <span
                    class="material-symbols-outlined text-[24px] <?php echo e($isDashboard ? 'icon-fill text-green-700 dark:text-green-400' : 'icon-outline text-slate-400'); ?>">
                    home
                </span>
                <span
                    class="text-[10px] font-bold mt-0.5 <?php echo e($isDashboard ? 'text-green-700 dark:text-green-400' : 'text-slate-400'); ?>">
                    Home
                </span>
            </a>
        </div>

        <?php if($showCenterFab): ?>
        <!-- SPACER TENGAH UNTUK FAB -->
        <div class="w-[72px] shrink-0 pointer-events-none"></div>
        <?php endif; ?>

        <!-- KANAN (Akun) -->
        <div class="relative z-10 flex flex-1 justify-center items-center">
            <a href="<?php echo e($profileRoute); ?>"
                class="flex flex-col items-center justify-center w-16 h-14 rounded-xl transition-all duration-200 active:scale-90 <?php echo e($isProfile ? 'text-green-700 dark:text-green-400 nav-item-active' : 'text-slate-400 hover:text-green-700 dark:hover:text-green-400'); ?>">
                <span
                    class="material-symbols-outlined text-[24px] <?php echo e($isProfile ? 'icon-fill text-green-700 dark:text-green-400' : 'icon-outline text-slate-400'); ?>">
                    person
                </span>
                <span
                    class="text-[10px] font-medium mt-0.5 <?php echo e($isProfile ? 'text-green-700 dark:text-green-400 font-bold' : 'text-slate-400'); ?>">
                    Akun
                </span>
            </a>
        </div>

        <?php if($showCenterFab): ?>
        <!-- FLOATING ACTION BUTTON (FAB) - TENGAH -->
        <div class="absolute left-1/2 -translate-x-1/2 -top-7 z-20">
            <?php if($showRegisterFaceCenter): ?>
            <!-- TOMBOL DAFTAR WAJAH (JIKA BELUM PUNYA SCAN WAJAH) -->
            <a href="<?php echo e($registerFaceRoute); ?>" class="flex flex-col items-center group outline-none">
                <div
                    class="w-[68px] h-[68px] rounded-full flex flex-col items-center justify-center bg-gradient-to-b from-blue-500 to-blue-700 shadow-lg shadow-blue-900/30 transition-all duration-300 ease-out group-active:scale-90 group-hover:-translate-y-1 <?php echo e($isRegisterFace ? 'ring-4 ring-blue-300' : ''); ?>">
                    <span
                        class="material-symbols-outlined text-white text-[28px] leading-none mb-1 <?php echo e($isRegisterFace ? 'icon-fill' : 'icon-outline'); ?>">
                        face
                    </span>
                    <span class="text-[10px] font-black text-white tracking-wide leading-none text-center">
                        DAFTAR<br>WAJAH
                    </span>
                </div>
            </a>
            <?php elseif($showAbsenCenter && $hasFace): ?>
            <!-- TOMBOL ABSEN (JIKA TIDAK PUNYA SHIFT & WAJAH SUDAH TERDAFTAR) -->
            <a href="<?php echo e($routeAbsen); ?>" class="flex flex-col items-center group outline-none">
                <div
                    class="w-[68px] h-[68px] rounded-full flex flex-col items-center justify-center bg-gradient-to-b from-emerald-500 to-green-700 shadow-lg shadow-green-900/30 transition-all duration-300 ease-out group-active:scale-90 group-hover:-translate-y-1 <?php echo e($isAbsen ? 'fab-active-glow ring-4 ring-green-300' : ''); ?>">
                    <span
                        class="material-symbols-outlined text-white text-[30px] leading-none mb-1 <?php echo e($isAbsen ? 'icon-fill' : 'icon-outline'); ?>">
                        fingerprint
                    </span>
                    <span class="text-[12px] font-black text-white tracking-wide leading-none">
                        ABSEN
                    </span>
                </div>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </nav>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const popupAtasan = document.getElementById('autoFacePopupAtasan');
        if (popupAtasan) {
            if (sessionStorage.getItem('facePopupAtasanClosed') !== 'true') {
                popupAtasan.classList.remove('hidden');
                popupAtasan.classList.add('flex');
            }
        }
    });

    function closeFacePopupAtasan() {
        const popupAtasan = document.getElementById('autoFacePopupAtasan');
        if (popupAtasan) {
            popupAtasan.classList.add('hidden');
            popupAtasan.classList.remove('flex');
            sessionStorage.setItem('facePopupAtasanClosed', 'true');
        }
    }
</script><?php /**PATH C:\Users\hi\web_absen\resources\views/components/bottom-nav/atasan.blade.php ENDPATH**/ ?>
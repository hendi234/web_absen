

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
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.28), 0 8px 18px -4px rgba(16, 185, 129, 0.45);
    }

    /* 🔥 CSS UNTUK MELENGKUNGKAN KE BAWAH (NOTCH) - PAS DI TENGAH */
    .nav-notch-bg {
        -webkit-mask-image: radial-gradient(circle 28px at 50% 0, transparent 27px, black 28px);
        mask-image: radial-gradient(circle 28px at 50% 0, transparent 27px, black 28px);
    }
</style>

<?php
// 🔥 Cek status wajah karyawan
$hasFace = !empty(Auth::user()->employe?->face_descriptor);

// 🔥 Cek status shift karyawan
$hasShift = Auth::user()->employe?->shift_id !== null;

// Tentukan apakah akan menampilkan cekungan & FAB tengah
$showFAB = !$hasShift;

$isDashboard = request()->routeIs('karyawan.dashboard');
// 🔥 FIX: Sesuaikan pengecekan routeIs dengan route yang baru
$isProfile = request()->routeIs('profile.*');
$isRegisterFace = request()->routeIs('profile.register-face*');
$isAbsensi = request()->routeIs('shared.absensi.*');

// 🔥 FIX: Rute Absen diganti ke shared
$routeAbsen = route('shared.absensi.index');
?>

<!-- SPACER: Memberikan ruang kosong di bawah halaman agar konten tidak tertutup -->
<div class="h-28 lg:hidden pointer-events-none" aria-hidden="true"></div>

<!-- CONTAINER WRAPPER FLOATING NAV & POP-UP -->
<div class="lg:hidden fixed bottom-2.5 left-3 right-3 z-[100] mobile-nav-container pointer-events-none !bg-transparent">

    <!-- POP-UP FLOATING DI ATAS MENU -->
    <?php if(!$hasFace && !$isRegisterFace): ?>
    <div id="autoFacePopup"
        class="absolute bottom-[74px] left-2 right-2 z-[101] bg-white rounded-xl shadow-lg border border-slate-200 p-3 hidden flex-col animate-pop-in pointer-events-auto">
        <button type="button" onclick="closeFacePopup()"
            class="absolute top-2 right-2 p-1 text-slate-400 hover:text-slate-600 transition-colors z-[102]">
            <span class="material-symbols-outlined text-[18px]">close</span>
        </button>

        <div class="flex items-center gap-2.5 pr-6">
            <div class="w-8 h-8 rounded-lg bg-red-50 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-red-500 text-[18px]">warning</span>
            </div>
            <div>
                <p class="font-bold text-[12px] text-red-600 leading-tight">Perhatian!</p>
                <p class="text-[11px] text-slate-600 mt-0.5 leading-snug">Foto wajah Anda belum terdaftar.</p>
            </div>
        </div>

        <div class="border-t border-slate-100 my-2"></div>
        <p class="text-center text-[10px] text-slate-400 font-normal">Silakan klik menu Registrasi Wajah.</p>
        <div
            class="absolute -bottom-1.5 left-1/2 -translate-x-1/2 w-3 h-3 bg-white border-r border-b border-slate-200 transform rotate-45">
        </div>
    </div>
    <?php endif; ?>

    <!-- MAIN NAV KAPSUL -->
    <nav class="relative h-[62px] pointer-events-auto flex items-center px-3 justify-between">
        <div
            class="absolute inset-0 bg-white/95 backdrop-blur-xl rounded-[22px] border border-white/60 shadow-[0_6px_16px_rgba(0,0,0,0.08)] <?php echo e($showFAB ? 'nav-notch-bg' : ''); ?>">
        </div>

        <!-- KIRI (Home) -->
        <div class="relative z-10 flex flex-1 justify-center items-center">
            <a href="<?php echo e(route('karyawan.dashboard')); ?>" class="flex flex-col items-center justify-center w-14 h-12 rounded-xl transition-all duration-200 active:scale-90
                      <?php echo e($isDashboard ? 'text-green-700 nav-item-active' : 'text-slate-400 hover:text-green-700'); ?>">
                <span
                    class="material-symbols-outlined text-[22px] <?php echo e($isDashboard ? 'icon-fill text-green-700' : 'icon-outline text-slate-400'); ?>">
                    home
                </span>
                <span
                    class="text-[10px] font-bold mt-0.5 leading-none <?php echo e($isDashboard ? 'text-green-700' : 'text-slate-400'); ?>">Home</span>
            </a>
        </div>

        <!-- TENGAH -->
        <?php if($showFAB): ?>
        <div class="w-[56px] shrink-0 pointer-events-none"></div>
        <?php elseif(!$hasFace): ?>
        <div class="relative z-10 flex flex-1 justify-center items-center">
            
            <a href="<?php echo e(route('profile.register-face')); ?>"
                class="flex flex-col items-center justify-center w-16 h-12 rounded-xl transition-all duration-200 active:scale-90
                          <?php echo e($isRegisterFace ? 'text-green-700 nav-item-active' : 'text-slate-400 hover:text-green-700'); ?>">
                <span
                    class="material-symbols-outlined text-[23px] <?php echo e($isRegisterFace ? 'icon-fill text-green-700' : 'icon-outline text-slate-400'); ?>">
                    face
                </span>
                <span
                    class="text-[10px] font-medium mt-0.5 <?php echo e($isRegisterFace ? 'text-green-700 font-bold' : 'text-slate-400'); ?> text-center leading-tight">
                    Registrasi Wajah
                </span>
            </a>
        </div>
        <?php endif; ?>

        <!-- KANAN (Akun) -->
        <div class="relative z-10 flex flex-1 justify-center items-center">
            <?php
            // 🔥 FIX: route('profile.index')
            $profileRoute = Route::has('profile.index') ? route('profile.index') : '#';
            ?>
            <a href="<?php echo e($profileRoute); ?>" class="flex flex-col items-center justify-center w-14 h-12 rounded-xl transition-all duration-200 active:scale-90
                      <?php echo e($isProfile ? 'text-green-700 nav-item-active' : 'text-slate-400 hover:text-green-700'); ?>">
                <span
                    class="material-symbols-outlined text-[22px] <?php echo e($isProfile ? 'icon-fill text-green-700' : 'icon-outline text-slate-400'); ?>">
                    person
                </span>
                <span
                    class="text-[10px] font-medium mt-0.5 leading-none <?php echo e($isProfile ? 'text-green-700 font-bold' : 'text-slate-400'); ?>">Akun</span>
            </a>
        </div>

        <!-- FLOATING ACTION BUTTON (FAB) - PAS DI TENGAH -->
        <?php if($showFAB): ?>
        <div class="absolute left-1/2 -translate-x-1/2 top-1 z-20">
            <?php if(!$hasFace): ?>
            
            <a href="<?php echo e(route('profile.register-face')); ?>" class="flex flex-col items-center group outline-none">
                <div
                    class="w-[50px] h-[50px] rounded-full flex flex-col items-center justify-center bg-gradient-to-b from-blue-500 to-blue-700 shadow-md shadow-blue-900/25 transition-all duration-300 ease-out group-active:scale-90 group-hover:-translate-y-0.5 <?php echo e($isRegisterFace ? 'ring-3 ring-blue-300' : ''); ?>">
                    <span
                        class="material-symbols-outlined text-white text-[19px] leading-none mb-0.5 <?php echo e($isRegisterFace ? 'icon-fill' : 'icon-outline'); ?>">
                        face
                    </span>
                    <span class="text-[7.5px] font-black text-white tracking-tight leading-[1.05] text-center">
                        DAFTAR<br>WAJAH
                    </span>
                </div>
            </a>
            <?php else: ?>
            <!-- TOMBOL ABSEN -->
            <a href="<?php echo e($routeAbsen); ?>" class="flex flex-col items-center group outline-none">
                <div
                    class="w-[50px] h-[50px] rounded-full flex flex-col items-center justify-center bg-gradient-to-b from-emerald-500 to-green-700 shadow-md shadow-green-900/25 transition-all duration-300 ease-out group-active:scale-90 group-hover:-translate-y-0.5 <?php echo e($isAbsensi ? 'fab-active-glow ring-3 ring-green-300' : ''); ?>">
                    <span
                        class="material-symbols-outlined text-white text-[20px] leading-none mb-0.5 <?php echo e($isAbsensi ? 'icon-fill' : 'icon-outline'); ?>">
                        fingerprint
                    </span>
                    <span class="text-[8.5px] font-black text-white tracking-wider leading-none">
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
        const popup = document.getElementById('autoFacePopup');
        if (popup) {
            popup.classList.remove('hidden');
            popup.classList.add('flex');

            if (sessionStorage.getItem('facePopupClosed') === 'true') {
                popup.classList.add('hidden');
                popup.classList.remove('flex');
            }
        }
    });

    function closeFacePopup() {
        const popup = document.getElementById('autoFacePopup');
        if (popup) {
            popup.classList.add('hidden');
            popup.classList.remove('flex');
            sessionStorage.setItem('facePopupClosed', 'true');
        }
    }
</script><?php /**PATH C:\Users\hi\web_absen\resources\views/components/bottom-nav/karyawan.blade.php ENDPATH**/ ?>
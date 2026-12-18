{{-- resources/views/components/bottom-nav/karyawan.blade.php --}}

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
    }


    /* Safe area adjustment untuk HP modern */
    @supports (padding-bottom: env(safe-area-inset-bottom)) {
        .mobile-nav-container {
            padding-bottom: env(safe-area-inset-bottom);
        }
    }

    /* Animasi Pop-up muncul dari bawah */

    .animate-pop-in {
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

@php
$employeNav = Auth::user()?->employe;
$descriptorNav = $employeNav?->face_descriptor;
// 🔥 Cek status wajah karyawan
$hasFace = !empty($descriptorNav) && $descriptorNav !== '[]' && $descriptorNav !== 'null';

// 🔥 Cek status shift & Divisi Lapangan karyawan
$hasShift = $employeNav?->shift_id !== null;
$isDivisiLapangan = (bool) ($employeNav?->division?->is_lapangan ?? false);

$isDashboard = request()->routeIs('karyawan.dashboard');
// 🔥 FIX: Sesuaikan pengecekan routeIs dengan route yang baru
$isProfile = request()->routeIs('profile.*');
$isRegisterFace = request()->routeIs('profile.register-face*');
$isAbsensi = request()->routeIs('shared.absensi.*') && !request()->routeIs('shared.absensi.history*');

// Tentukan apakah akan menampilkan cekungan & FAB tengah:
// Khusus Divisi Lapangan (atau tanpa shift): tombol tengah ABSEN tampil di halaman lain,
// namun di halaman absen hanya tombol ABSEN yang disembunyikan (Home & Akun tetap tampil)
$hideAbsenFabOnAbsensiPage = $isDivisiLapangan && $isAbsensi && $hasFace;
$showFAB = ($isDivisiLapangan || !$hasShift) && !$hideAbsenFabOnAbsensiPage;

// 🔥 FIX: Rute Absen diganti ke shared
$routeAbsen = route('shared.absensi.index');
$profileRoute = \Illuminate\Support\Facades\Route::has('profile.index') ? route('profile.index') : '#';
if (\Illuminate\Support\Facades\Route::has('profile.register-face')) {
    $registerFaceRoute = route('profile.register-face');
} elseif (\Illuminate\Support\Facades\Route::has('karyawan.profile.register-face')) {
    $registerFaceRoute = route('karyawan.profile.register-face');
} else {
    $registerFaceRoute = $profileRoute;
}
@endphp

<!-- SPACER: Memberikan ruang kosong di bawah halaman agar konten tidak tertutup -->
<div class="h-28 lg:hidden pointer-events-none" aria-hidden="true"></div>

<!-- CONTAINER WRAPPER FLOATING NAV & POP-UP -->
<div class="lg:hidden fixed bottom-2.5 left-3 right-3 z-[100] mobile-nav-container pointer-events-none !bg-transparent">

    <!-- POP-UP FLOATING DI ATAS MENU -->
    @if(!$hasFace && !$isRegisterFace)
    <div id="autoFacePopup"
        class="absolute bottom-[74px] left-2 right-2 z-[101] bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-700 p-2.5 hidden flex-col animate-pop-in pointer-events-auto">
        <button type="button" onclick="closeFacePopup()"
            class="absolute top-2 right-2 p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors z-[102] cursor-pointer"
            aria-label="Tutup peringatan wajah">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>

        <div class="flex items-center gap-2 pr-6">
            <div class="w-7 h-7 rounded-lg bg-red-50 dark:bg-red-950/50 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-red-500 dark:text-red-400 text-[16px]">warning</span>
            </div>
            <div class="min-w-0">
                <p class="font-bold text-[11px] text-red-600 dark:text-red-400 leading-tight">Perhatian!</p>
                <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 leading-snug">Foto wajah Anda belum terdaftar.</p>
            </div>
        </div>

        <div class="border-t border-slate-100 dark:border-slate-800 my-1.5"></div>
        <a href="{{ $registerFaceRoute }}"
            class="text-center text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline py-0.5">
            Daftar Wajah Sekarang &rarr;
        </a>
        <div
            class="absolute -bottom-1.5 left-1/2 -translate-x-1/2 w-3 h-3 bg-white dark:bg-slate-900 border-r border-b border-slate-200 dark:border-slate-700 transform rotate-45">
        </div>
    </div>
    @endif

    <!-- MAIN NAV KAPSUL -->
    <nav class="relative h-[62px] pointer-events-auto flex items-center px-3 justify-between">
        <div
            class="absolute inset-0 bg-white rounded-[22px] border border-slate-200/80 shadow-[0_6px_16px_rgba(0,0,0,0.08)] {{ $showFAB ? 'nav-notch-bg' : '' }}">
        </div>

        <!-- KIRI (Home) -->
        <div class="relative z-10 flex flex-1 justify-center items-center">
            <a href="{{ route('karyawan.dashboard') }}" class="flex flex-col items-center justify-center w-14 h-12 rounded-xl transition-transform duration-150 {{ $isDashboard ? 'text-green-700 nav-item-active' : 'text-slate-400 hover:text-green-700' }}">
                <span
                    class="material-symbols-outlined text-[22px] {{ $isDashboard ? 'icon-fill text-green-700' : 'icon-outline text-slate-400' }}">
                    home
                </span>
                <span
                    class="text-[10px] font-bold mt-0.5 leading-none {{ $isDashboard ? 'text-green-700' : 'text-slate-400' }}">Home</span>
            </a>
        </div>

        <!-- TENGAH -->
        @if($showFAB)
        <div class="w-[56px] shrink-0 pointer-events-none"></div>
        @elseif(!$hasFace)
        <div class="relative z-10 flex flex-1 justify-center items-center">
            {{-- 🔥 FIX: route('profile.register-face') --}}
            <a href="{{ route('profile.register-face') }}"
                class="flex flex-col items-center justify-center w-16 h-12 rounded-xl transition-transform duration-150 {{ $isRegisterFace ? 'text-green-700 nav-item-active' : 'text-slate-400 hover:text-green-700' }}">
                <span
                    class="material-symbols-outlined text-[23px] {{ $isRegisterFace ? 'icon-fill text-green-700' : 'icon-outline text-slate-400' }}">
                    face
                </span>
                <span
                    class="text-[10px] font-medium mt-0.5 {{ $isRegisterFace ? 'text-green-700 font-bold' : 'text-slate-400' }} text-center leading-tight">
                    Registrasi Wajah
                </span>
            </a>
        </div>
        @endif

        <!-- KANAN (Akun) -->
        <div class="relative z-10 flex flex-1 justify-center items-center">
            @php
            // 🔥 FIX: route('profile.index')
            $profileRoute = Route::has('profile.index') ? route('profile.index') : '#';
            @endphp
            <a href="{{ $profileRoute }}" class="flex flex-col items-center justify-center w-14 h-12 rounded-xl transition-transform duration-150 {{ $isProfile ? 'text-green-700 nav-item-active' : 'text-slate-400 hover:text-green-700' }}">
                <span
                    class="material-symbols-outlined text-[22px] {{ $isProfile ? 'icon-fill text-green-700' : 'icon-outline text-slate-400' }}">
                    person
                </span>
                <span
                    class="text-[10px] font-medium mt-0.5 leading-none {{ $isProfile ? 'text-green-700 font-bold' : 'text-slate-400' }}">Akun</span>
            </a>
        </div>

        <!-- FLOATING ACTION BUTTON (FAB) - PAS DI TENGAH -->
        @if($showFAB)
        <div class="absolute left-1/2 -translate-x-1/2 top-1 z-20">
            @if(!$hasFace)
            {{-- 🔥 FIX: route('profile.register-face') --}}
            <a href="{{ route('profile.register-face') }}" class="flex flex-col items-center group outline-none">
                <div
                    class="w-[50px] h-[50px] rounded-full flex flex-col items-center justify-center bg-gradient-to-b from-blue-500 to-blue-700 shadow-md shadow-blue-900/25 transition-transform duration-200 ease-out {{ $isRegisterFace ? 'ring-3 ring-blue-300' : '' }}">
                    <span
                        class="material-symbols-outlined text-white text-[19px] leading-none mb-0.5 {{ $isRegisterFace ? 'icon-fill' : 'icon-outline' }}">
                        face
                    </span>
                    <span class="text-[7.5px] font-black text-white tracking-tight leading-[1.05] text-center">
                        DAFTAR<br>WAJAH
                    </span>
                </div>
            </a>
            @else
            <!-- TOMBOL ABSEN -->
            <a href="{{ $routeAbsen }}" data-bottom-nav-absen-btn class="flex flex-col items-center group outline-none">
                <div
                    class="w-[50px] h-[50px] rounded-full flex flex-col items-center justify-center bg-gradient-to-b from-emerald-500 to-green-700 shadow-md shadow-green-900/25 transition-transform duration-200 ease-out {{ $isAbsensi ? 'fab-active-glow ring-3 ring-green-300' : '' }}">
                    <span
                        class="material-symbols-outlined text-white text-[20px] leading-none mb-0.5 {{ $isAbsensi ? 'icon-fill' : 'icon-outline' }}">
                        fingerprint
                    </span>
                    <span class="text-[8.5px] font-black text-white tracking-wider leading-none">
                        ABSEN
                    </span>
                </div>
            </a>
            @endif
        </div>
        @endif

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
</script>
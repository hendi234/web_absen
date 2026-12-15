@php
/** @var \App\Models\User|null $currentUser */
$currentUser = auth()->user();
$avatarFullUrl = $currentUser && method_exists($currentUser, 'getAvatarUrl')
? $currentUser->getAvatarUrl()
: ($currentUser?->avatar_url ? asset('storage/karyawan/' . $currentUser->avatar_url) : null);

$userInitial = strtoupper(substr($currentUser?->name ?? 'M', 0, 1));
@endphp

<header
    class="w-full bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 px-4 sm:px-6 h-16 flex items-center justify-between shrink-0 z-30">

    {{-- Kiri: Toggle Sidebar & Judul --}}
    <div class="flex items-center gap-3 min-w-0">
        <button type="button"
            onclick="window.innerWidth < 768 ? window.toggleMobileSidebar() : window.toggleSidebar()"
            class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-emerald-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 hover:text-emerald-700 dark:hover:text-emerald-400 flex items-center justify-center transition cursor-pointer shrink-0"
            aria-label="Toggle Menu">
            <span class="material-symbols-outlined text-[20px]">menu</span>
        </button>

        <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-slate-100 truncate leading-tight">
                @yield('title', 'Dashboard Management')
            </h2>
            <p class="text-[11px] text-slate-400 dark:text-slate-500 font-medium hidden sm:block truncate">
                PT Arthur Teknik Indoprima
            </p>
        </div>
    </div>

    {{-- Kanan: Tema, Lonceng Notifikasi & Foto Profil --}}
    <div class="flex items-center gap-2.5 shrink-0">
        @include('components.theme-toggle')

        {{-- Lonceng Notifikasi --}}
        <div x-data="{ notifOpen: false }" class="relative">
            <button type="button" @click="notifOpen = !notifOpen"
                class="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-emerald-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 hover:text-emerald-700 dark:hover:text-emerald-400 flex items-center justify-center transition relative cursor-pointer"
                aria-label="Notifikasi">
                <span class="material-symbols-outlined text-[21px]">notifications</span>
                <span class="w-2 h-2 rounded-full bg-rose-500 absolute top-2.5 right-2.5 ring-2 ring-white dark:ring-slate-900"></span>
            </button>

            <div x-show="notifOpen" x-cloak @click.away="notifOpen = false"
                class="absolute right-0 mt-2 w-72 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700 p-3 z-50 text-slate-800 dark:text-slate-100"
                style="display: none;">
                <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100 dark:border-slate-700">
                    <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100">Notifikasi</span>
                    <span
                        class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 rounded-full">Terbaru</span>
                </div>
                <div class="py-4 text-center text-xs text-slate-400">
                    Belum ada notifikasi baru.
                </div>
            </div>
        </div>

        {{-- Foto Profil --}}
        <div x-data="{ profileOpen: false }" class="relative">
            <button type="button" @click="profileOpen = !profileOpen"
                class="flex items-center gap-2 p-1 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 transition focus:outline-none cursor-pointer"
                aria-label="Menu Profil">
                @if($avatarFullUrl)
                <div class="w-9 h-9 rounded-full overflow-hidden bg-emerald-100 border border-emerald-200 shrink-0">
                    <img src="{{ $avatarFullUrl }}" alt="{{ $currentUser->name ?? 'Profil' }}"
                        class="w-full h-full object-cover">
                </div>
                @else
                <div
                    class="w-9 h-9 rounded-full bg-[#0F6A3A] text-white flex items-center justify-center font-extrabold text-xs shrink-0 border border-emerald-700">
                    {{ $userInitial }}
                </div>
                @endif
                <span class="hidden sm:inline-block text-xs font-bold text-slate-700 dark:text-slate-200 pr-1 max-w-[110px] truncate">
                    {{ $currentUser->name ?? 'Management' }}
                </span>
                <span
                    class="material-symbols-outlined text-slate-400 text-base hidden sm:inline-block">expand_more</span>
            </button>

            <div x-show="profileOpen" x-cloak @click.away="profileOpen = false"
                class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700 py-1.5 z-50 text-slate-800 dark:text-slate-100"
                style="display: none;">
                @if(\Illuminate\Support\Facades\Route::has('management.profile'))
                <a href="{{ route('management.profile') }}"
                    class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-slate-700 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                    <span class="material-symbols-outlined text-base">person</span>
                    <span>Profil &amp; Akun</span>
                </a>
                <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition text-left cursor-pointer">
                        <span class="material-symbols-outlined text-base">logout</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>

    </div>
</header>
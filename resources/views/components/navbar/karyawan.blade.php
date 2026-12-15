@php
$timezone = auth()->user()?->employe?->cabang?->timezone ?? config('app.timezone');
$currentHour = \Carbon\Carbon::now($timezone)->format('H');
$serverTimeIso = \Carbon\Carbon::now($timezone)->toIso8601String();
@endphp

<div
    class="flex items-center justify-between px-4 md:px-6 py-2.5 md:py-3 bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 shadow-sm relative min-h-[56px] md:min-h-[64px] w-full">

    {{-- Left side - Toggle Sidebar Button & Greeting --}}
    <div class="flex items-center gap-3 z-10 min-w-0 flex-1">
        <button type="button" onclick="window.toggleSidebar()"
            class="hidden md:flex p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300 focus:outline-none shrink-0 border border-slate-200/60 dark:border-slate-700 shadow-sm">
            <span class="material-symbols-outlined text-[20px] sidebar-toggle-icon-open">menu_open</span><span class="material-symbols-outlined text-[20px] sidebar-toggle-icon-closed">menu</span>
        </button>

        <div class="flex items-center gap-1.5 lg:gap-2 min-w-0 px-2 py-1 md:p-0 rounded-xl">
            <span id="salam-icon" class="material-symbols-outlined text-lg md:text-xl text-emerald-600 dark:text-emerald-400 shrink-0">
                @if($currentHour >= 4 && $currentHour < 10) wb_sunny @elseif($currentHour>= 10 && $currentHour < 15)
                        light_mode @elseif($currentHour>= 15 && $currentHour < 18) wb_twilight @else bedtime @endif
                            </span>
                            <span id="salam-text"
                                class="text-xs md:text-[13px] font-bold text-slate-700 dark:text-slate-200 truncate hidden sm:inline">
                                @if($currentHour >= 4 && $currentHour < 10) Selamat Pagi @elseif($currentHour>= 10 &&
                                    $currentHour < 15) Selamat Siang @elseif($currentHour>= 15 && $currentHour < 18)
                                            Selamat Sore @else Selamat Malam @endif </span>
        </div>
    </div>

    {{-- Center - Clock & Date --}}
    <div
        class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center justify-center z-0 pointer-events-none text-center w-auto">
        <div class="font-black text-emerald-700 dark:text-emerald-400 text-base sm:text-lg md:text-xl tracking-tight leading-none whitespace-nowrap"
            id="clock">
            {{ \Carbon\Carbon::now($timezone)->format('H:i') }}
        </div>
        <div class="text-[8px] sm:text-[9px] md:text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400 dark:text-slate-500 mt-0.5 whitespace-nowrap"
            id="date">
            {{ strtoupper(\Carbon\Carbon::now($timezone)->format('d M Y')) }}
        </div>
    </div>

    {{-- Right side - Theme Toggle & Profile Dropdown --}}
    <div class="flex items-center gap-2 lg:gap-3 z-10 flex-1 justify-end min-w-0">
        @include('components.theme-toggle')
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open"
                class="flex items-center gap-1.5 p-1 rounded-xl transition focus:outline-none hover:bg-slate-100 dark:hover:bg-slate-800 active:bg-slate-200 dark:active:bg-slate-700">
                @php
                $currentUser = auth()->user();
                $avatarFullUrl = $currentUser && method_exists($currentUser, 'getAvatarUrl') ?
                $currentUser->getAvatarUrl() : ($currentUser->avatar_url ? asset('storage/karyawan/' .
                $currentUser->avatar_url) : null);
                @endphp

                @if($avatarFullUrl)
                <div
                    class="w-7 h-7 md:w-8 md:h-8 rounded-xl bg-gradient-to-br from-emerald-700 to-green-600 flex items-center justify-center text-white shadow-sm overflow-hidden shrink-0 border border-slate-200">
                    <img src="{{ $avatarFullUrl }}" alt="{{ $currentUser->name }}" class="w-full h-full object-cover">
                </div>
                @else
                <div
                    class="w-7 h-7 md:w-8 md:h-8 rounded-xl bg-gradient-to-br from-emerald-700 to-green-600 flex items-center justify-center text-white shadow-sm shrink-0 border border-emerald-200/50">
                    <span class="text-xs md:text-[13px] font-black tracking-wider">{{
                        strtoupper(substr($currentUser->name, 0, 1)) }}</span>
                </div>
                @endif

                <span
                    class="material-symbols-outlined text-base md:text-[17px] text-slate-400 hidden sm:inline ml-0.5">expand_more</span>
            </button>

            {{-- DROPDOWN MENU --}}
            <div x-show="open" x-cloak @click.away="open = false"
                class="absolute right-0 mt-2 w-44 bg-white dark:bg-slate-800 rounded-xl shadow-xl border border-slate-200/80 dark:border-slate-700 py-1.5 z-50 origin-top-right">

                <a href="{{ route('profile.index') }}"
                    class="flex items-center gap-2.5 px-3.5 py-2 text-xs md:text-[13px] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/70 font-medium transition">
                    <span class="material-symbols-outlined text-slate-400 text-base md:text-[18px]">person</span>
                    <span class="truncate">Profile</span>
                </a>

                <hr class="my-1 border-slate-100 dark:border-slate-700">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs md:text-[13px] text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 font-semibold transition text-left">
                        <span class="material-symbols-outlined text-base md:text-[18px]">logout</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
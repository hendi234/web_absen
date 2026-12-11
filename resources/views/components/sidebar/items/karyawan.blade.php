@props(['sidebarOpen' => true])

<div class="h-full w-full bg-white flex flex-col px-2.5 py-2 overflow-x-hidden select-none">

    {{-- Header Sidebar --}}
    <div class="flex items-center mb-2 transition-all duration-300 shrink-0 px-1 pt-0.5"
        :class="sidebarOpen ? 'justify-start' : 'justify-center'">
        <div x-show="sidebarOpen" x-transition class="flex items-center gap-2 overflow-hidden">
            <div class="w-8 h-8 shrink-0 flex items-center justify-center">
                <img src="{{ asset('images/artur.png') }}" alt="PT Arthur Teknik" class="w-full h-full object-contain">
            </div>
            <div class="min-w-0">
                <h1 class="font-bold text-[11.5px] text-slate-800 truncate leading-tight">PT Arthur Teknik</h1>
                <p class="text-[8.5px] text-slate-400 font-semibold uppercase tracking-wide">Karyawan</p>
            </div>
        </div>
        <div x-show="!sidebarOpen" x-transition
            class="w-7 h-7 rounded-lg bg-gradient-to-br from-green-800 to-emerald-600 flex items-center justify-center shadow-sm shrink-0">
            <span class="text-white font-black text-[10px]">KR</span>
        </div>
    </div>

    {{-- Navigasi Menu --}}
    <nav class="flex flex-col gap-0.5 flex-1 overflow-y-auto min-h-0 pr-0.5 sidebar-scroll text-[11.5px]">

        <div x-show="sidebarOpen" x-transition
            class="text-[8.5px] font-bold text-slate-400 uppercase mt-1 mb-0.5 px-2 tracking-wider">Menu Utama</div>

        @if(\Illuminate\Support\Facades\Route::has('karyawan.dashboard'))
        <a href="{{ route('karyawan.dashboard') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('karyawan.dashboard') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('karyawan.dashboard') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">dashboard</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Dashboard</span>
        </a>
        @endif

        @if(\Illuminate\Support\Facades\Route::has('profile.index'))
        <a href="{{ route('profile.index') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('profile.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">account_circle</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Profil</span>
        </a>
        @endif

        <div x-show="sidebarOpen" x-transition
            class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Kehadiran</div>

        @if(\Illuminate\Support\Facades\Route::has('shared.absensi.index'))
        <a href="{{ route('shared.absensi.index') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.absensi.*') && !request()->routeIs('shared.absensi.history') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.absensi.*') && !request()->routeIs('shared.absensi.history') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">fingerprint</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Presensi</span>
        </a>
        @endif

        @if(\Illuminate\Support\Facades\Route::has('shared.absensi.history'))
        <a href="{{ route('shared.absensi.history') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.absensi.history') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.absensi.history') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">history</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Riwayat Absen</span>
        </a>
        @endif

        <div x-show="sidebarOpen" x-transition
            class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Pengajuan Saya
        </div>

        @if(\Illuminate\Support\Facades\Route::has('shared.time-off.index'))
        <a href="{{ route('shared.time-off.index') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.time-off.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.time-off.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">event_available</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Time Off (Cuti &
                Izin)</span>
        </a>
        @endif

        @if(\Illuminate\Support\Facades\Route::has('shared.overtime.index'))
        <a href="{{ route('shared.overtime.index') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.overtime.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.overtime.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">schedule</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Pengajuan Lembur</span>
        </a>
        @endif

        @if(\Illuminate\Support\Facades\Route::has('shared.reimbursement.index'))
        <a href="{{ route('shared.reimbursement.index') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.reimbursement.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.reimbursement.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">receipt_long</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Reimbursement</span>
        </a>
        @endif

        @if(\Illuminate\Support\Facades\Route::has('shared.kasbon.index'))
        <a href="{{ route('shared.kasbon.index') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.kasbon.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.kasbon.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">account_balance_wallet</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Kasbon</span>
        </a>
        @endif

        @if(\Illuminate\Support\Facades\Route::has('shared.slip-gaji.index'))
        <a href="{{ route('shared.slip-gaji.index') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.slip-gaji.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.slip-gaji.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">payments</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Slip Gaji</span>
        </a>
        @endif

        <div x-show="sidebarOpen" x-transition
            class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Informasi</div>

        @if(\Illuminate\Support\Facades\Route::has('shared.kalender.index'))
        <a href="{{ route('shared.kalender.index') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.kalender.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.kalender.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">calendar_month</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Kalender</span>
        </a>
        @endif

        @if(\Illuminate\Support\Facades\Route::has('shared.pengumuman.index'))
        <a href="{{ route('shared.pengumuman.index') }}"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('shared.pengumuman.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('shared.pengumuman.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700' }}">
                <span class="material-symbols-outlined text-[14px]">campaign</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Pengumuman</span>
        </a>
        @endif

    </nav>

    {{-- Tombol Logout --}}
    <div class="pt-1.5 mt-1 border-t border-slate-100 shrink-0 bg-white z-10">
        <form method="POST" action="{{ route('logout') }}" id="logout-form">
            @csrf
            <button type="submit" :class="sidebarOpen ? 'px-2 justify-start' : 'justify-center px-0'"
                class="group w-full flex items-center py-1.5 rounded-lg transition-all duration-150 bg-red-600 hover:bg-red-700 text-white text-[11.5px] shadow-sm"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <div
                    class="w-6 h-6 rounded-md flex items-center justify-center bg-white/20 shrink-0 transition-all text-white">
                    <span class="material-symbols-outlined text-[14px]">logout</span>
                </div>
                <span x-show="sidebarOpen" x-transition class="ml-2 font-bold whitespace-nowrap">Logout</span>
            </button>
        </form>
    </div>
</div>

<style>
    .sidebar-scroll::-webkit-scrollbar {
        width: 3px;
    }

    .sidebar-scroll::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }

    .sidebar-scroll::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
</style>
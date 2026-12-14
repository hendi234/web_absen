<style>
    .icon-fill {
        font-variation-settings: 'FILL' 1, 'wght' 500, 'GRAD' 0, 'opsz' 24;
        transition: all 0.2s ease;
    }

    .icon-outline {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        transition: all 0.2s ease;
    }

</style>

<nav
    class="md:hidden fixed bottom-4 left-4 right-4 z-50 bg-white border border-slate-200/80 rounded-2xl shadow-lg px-2 py-2">
    <div class="flex justify-between items-center gap-1">

        @php
        $isDashboard = request()->routeIs('superadmin.dashboard');
        $isRoles = request()->routeIs('superadmin.roles.*');
        $isUsers = request()->routeIs('superadmin.users.*');
        // 🔥 FIX: Gunakan profile.*
        $isProfile = request()->routeIs('profile.*');
        @endphp

        {{-- DASHBOARD --}}
        <a href="{{ route('superadmin.dashboard') }}"
            class="flex flex-col items-center justify-center flex-1 py-2 rounded-xl transition-colors duration-150 {{ $isDashboard ? 'bg-green-50 text-green-700' : 'text-slate-500 hover:text-green-700 hover:bg-slate-50' }}">
            <span
                class="material-symbols-outlined text-[22px] {{ $isDashboard ? 'icon-fill' : 'icon-outline' }}">home</span>
            <span
                class="text-[10px] mt-1 font-medium {{ $isDashboard ? 'text-green-700' : 'text-slate-500' }}">Home</span>
        </a>

        {{-- ROLE MANAGEMENT --}}
        <a href="{{ route('superadmin.roles.index') }}" class="flex flex-col items-center justify-center flex-1 py-2 rounded-xl transition-colors duration-150 {{ $isRoles ? 'bg-green-50 text-green-700' : 'text-slate-500 hover:text-green-700 hover:bg-slate-50' }}">
            <span
                class="material-symbols-outlined text-[22px] {{ $isRoles ? 'icon-fill' : 'icon-outline' }}">admin_panel_settings</span>
            <span class="text-[10px] mt-1 font-medium {{ $isRoles ? 'text-green-700' : 'text-slate-500' }}">Role</span>
        </a>

        {{-- MANAJEMEN USERS --}}
        <a href="{{ route('superadmin.users.index') }}" class="flex flex-col items-center justify-center flex-1 py-2 rounded-xl transition-colors duration-150 {{ $isUsers ? 'bg-green-50 text-green-700' : 'text-slate-500 hover:text-green-700 hover:bg-slate-50' }}">
            <span
                class="material-symbols-outlined text-[22px] {{ $isUsers ? 'icon-fill' : 'icon-outline' }}">group</span>
            <span class="text-[10px] mt-1 font-medium {{ $isUsers ? 'text-green-700' : 'text-slate-500' }}">Users</span>
        </a>

        {{-- PROFILE --}}
        {{-- 🔥 FIX: route('profile.index') --}}
        <a href="{{ route('profile.index') }}" class="flex flex-col items-center justify-center flex-1 py-2 rounded-xl transition-colors duration-150 {{ $isProfile ? 'bg-green-50 text-green-700' : 'text-slate-500 hover:text-green-700 hover:bg-slate-50' }}">
            <span
                class="material-symbols-outlined text-[22px] {{ $isProfile ? 'icon-fill' : 'icon-outline' }}">person</span>
            <span
                class="text-[10px] mt-1 font-medium {{ $isProfile ? 'text-green-700' : 'text-slate-500' }}">Profil</span>
        </a>

        {{-- LOGOUT --}}
        <form method="POST" action="{{ route('logout') }}" class="flex-1 m-0 p-0">
            @csrf
            <button type="submit"
                class="w-full flex flex-col items-center justify-center py-2 rounded-xl transition-colors duration-150 text-slate-500 hover:text-red-500 hover:bg-red-50">
                <span class="material-symbols-outlined text-[22px] icon-outline">logout</span>
                <span class="text-[10px] mt-1 font-medium">Keluar</span>
            </button>
        </form>

    </div>
</nav>
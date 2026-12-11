<div class="flex justify-around items-center py-2 px-1 pb-safe">
    {{-- Menu Dashboard --}}
    <a href="{{ route('finance.dashboard') }}"
        class="flex flex-col items-center gap-1 text-slate-500 hover:text-emerald-600 {{ request()->routeIs('finance.dashboard') ? 'text-emerald-600 font-bold' : '' }}">
        <span class="material-symbols-outlined text-xl">dashboard</span>
        <span class="text-[10px]">Dashboard</span>
    </a>

    {{-- Menu Payroll --}}
    <a href="{{ route('finance.payroll.index') }}"
        class="flex flex-col items-center gap-1 text-slate-500 hover:text-emerald-600 {{ request()->routeIs('finance.payroll.*') ? 'text-emerald-600 font-bold' : '' }}">
        <span class="material-symbols-outlined text-xl">payments</span>
        <span class="text-[10px]">Payroll</span>
    </a>

    {{-- Menu Reimbursement --}}
    <a href="{{ route('finance.reimbursement.index') }}"
        class="flex flex-col items-center gap-1 text-slate-500 hover:text-emerald-600 {{ request()->routeIs('finance.reimbursement.*') ? 'text-emerald-600 font-bold' : '' }}">
        <span class="material-symbols-outlined text-xl">receipt_long</span>
        <span class="text-[10px]">Rembes</span>
    </a>

    {{-- Menu Kasbon --}}
    <a href="{{ route('finance.kasbon.index') }}"
        class="flex flex-col items-center gap-1 text-slate-500 hover:text-emerald-600 {{ request()->routeIs('finance.kasbon.*') ? 'text-emerald-600 font-bold' : '' }}">
        <span class="material-symbols-outlined text-xl">account_balance_wallet</span>
        <span class="text-[10px]">Kasbon</span>
    </a>

    {{-- Tombol Logout --}}
    <a href="{{ route('logout') }}" class="flex flex-col items-center gap-1 text-slate-500 hover:text-red-600">
        <span class="material-symbols-outlined text-xl">logout</span>
        <span class="text-[10px]">Keluar</span>
    </a>
</div>
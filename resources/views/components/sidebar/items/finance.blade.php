@php
$canPayroll = $canPayroll ?? true;
@endphp

<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Eksekusi Pembayaran</div>

@if($canPayroll && \Illuminate\Support\Facades\Route::has('finance.payroll.index'))
<a href="{{ route('finance.payroll.index') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('finance.payroll.*') ? 'bg-gradient-to-r from-blue-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('finance.payroll.*') ? 'bg-white text-blue-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-700' }}">
        <span class="material-symbols-outlined text-[14px]">payments</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Eksekusi Payroll</span>
</a>
@endif

@if(\Illuminate\Support\Facades\Route::has('finance.reimbursement.index'))
<a href="{{ route('finance.reimbursement.index') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('finance.reimbursement.*') ? 'bg-gradient-to-r from-blue-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('finance.reimbursement.*') ? 'bg-white text-blue-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-700' }}">
        <span class="material-symbols-outlined text-[14px]">receipt_long</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Reimbursement</span>
</a>
@endif

@if(\Illuminate\Support\Facades\Route::has('finance.kasbon.index'))
<a href="{{ route('finance.kasbon.index') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('finance.kasbon.*') ? 'bg-gradient-to-r from-blue-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('finance.kasbon.*') ? 'bg-white text-blue-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-700' }}">
        <span class="material-symbols-outlined text-[14px]">account_balance_wallet</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Kasbon</span>
</a>
@endif

<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Pajak & BPJS</div>

@if(\Illuminate\Support\Facades\Route::has('finance.pajak.pph21'))
<a href="{{ route('finance.pajak.pph21') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('finance.pajak.pph21') ? 'bg-gradient-to-r from-blue-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('finance.pajak.pph21') ? 'bg-white text-blue-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-700' }}">
        <span class="material-symbols-outlined text-[14px]">description</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Laporan PPh21</span>
</a>
@endif

@if(\Illuminate\Support\Facades\Route::has('finance.pajak.bpjs'))
<a href="{{ route('finance.pajak.bpjs') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('finance.pajak.bpjs') ? 'bg-gradient-to-r from-blue-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('finance.pajak.bpjs') ? 'bg-white text-blue-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-700' }}">
        <span class="material-symbols-outlined text-[14px]">health_and_safety</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Laporan BPJS</span>
</a>
@endif

<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Laporan</div>

@if(\Illuminate\Support\Facades\Route::has('finance.laporan.keuangan'))
<a href="{{ route('finance.laporan.keuangan') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('finance.laporan.keuangan') ? 'bg-gradient-to-r from-blue-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('finance.laporan.keuangan') ? 'bg-white text-blue-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-700' }}">
        <span class="material-symbols-outlined text-[14px]">monitoring</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Laporan Keuangan</span>
</a>
@endif

<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Akun</div>

@if(\Illuminate\Support\Facades\Route::has('profile.index'))
<a href="{{ route('profile.index') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-blue-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('profile.*') ? 'bg-white text-blue-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-700' }}">
        <span class="material-symbols-outlined text-[14px]">person</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Profil & Password</span>
</a>
@endif
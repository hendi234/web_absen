@php
$authUser = auth()->user();

$canPayroll = $canPayroll ?? ($authUser ? $authUser->hasPermission('payroll') : true);
$canRequests = $canRequests ?? ($authUser ? $authUser->hasPermission('requests') : true);
$canAbsensi = $canAbsensi ?? ($authUser ? $authUser->hasPermission('absensi') : true);

$rawPerms = $authUser?->permissions ?? [];
if (is_string($rawPerms)) {
$rawPerms = json_decode($rawPerms, true) ?? [];
}
$rawPerms = is_array($rawPerms) ? $rawPerms : [];

$roleFlag = strtolower((string) ($authUser?->owner_type ?? $authUser?->scope ?? ''));
$empScope = $authUser?->employe ?? $authUser?->employee ?? null;
$divIsBd = (bool) ($empScope?->division?->is_bd ?? false);

if (!isset($hasNonBdScope) || !isset($hasBdScope)) {
if (array_key_exists('scope_non_bd', $rawPerms) || array_key_exists('scope_bd', $rawPerms)) {
$hasNonBdScope = !empty($rawPerms['scope_non_bd']);
$hasBdScope = !empty($rawPerms['scope_bd']);
} elseif ($roleFlag === 'all') {
$hasNonBdScope = true;
$hasBdScope = true;
} elseif ($roleFlag === 'bd' || str_contains($roleFlag, 'bd') || $divIsBd) {
$hasNonBdScope = false;
$hasBdScope = true;
} else {
$hasNonBdScope = true;
$hasBdScope = false;
}
if (!$hasNonBdScope && !$hasBdScope) {
$hasNonBdScope = true;
}
}

$sidebarScopeLabel = ($hasNonBdScope && $hasBdScope)
? 'Owner (Non-BD & BD)'
: ($hasBdScope ? 'Owner BD' : 'Owner');

$routeOr = function (array $names, string $fallback = '#'): string {
foreach ($names as $name) {
if (\Illuminate\Support\Facades\Route::has($name)) {
return route($name);
}
}
return $fallback;
};
@endphp

@if(\Illuminate\Support\Facades\Route::has('management.profile'))
@php $activeProfile = request()->routeIs('management.profile'); @endphp
<a href="{{ route('management.profile') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ $activeProfile ? 'bg-gradient-to-r from-[#065F46] to-[#059669] text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50/70 hover:text-[#065F46]' }}">
    <div class="flex items-center min-w-0">
        <div
            class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ $activeProfile ? 'bg-white text-[#065F46] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-100/80 group-hover:text-[#065F46]' }}">
            <span class="material-symbols-outlined text-[15px]">person</span>
        </div>
        <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Profil</span>
    </div>
</a>
@endif

@if($canRequests && (
\Illuminate\Support\Facades\Route::has('management.time-off-approval.index') ||
\Illuminate\Support\Facades\Route::has('management.overtime-approval.index') ||
\Illuminate\Support\Facades\Route::has('management.finance-approval.index')
))
<div x-show="sidebarOpen" x-transition
    class="text-[9px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Persetujuan</div>
@endif

@if($canRequests && \Illuminate\Support\Facades\Route::has('management.time-off-approval.index'))
@php $activeTimeOff = request()->routeIs('management.time-off-approval.*'); @endphp
<a href="{{ route('management.time-off-approval.index') }}"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ $activeTimeOff ? 'bg-gradient-to-r from-[#065F46] to-[#059669] text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50/70 hover:text-[#065F46]' }}">
    <div class="flex items-center min-w-0">
        <div
            class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ $activeTimeOff ? 'bg-white text-[#065F46] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-100/80 group-hover:text-[#065F46]' }}">
            <span class="material-symbols-outlined text-[15px]">event_available</span>
        </div>
        <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Approve Time Off</span>
    </div>
</a>
@endif

@if($canRequests && \Illuminate\Support\Facades\Route::has('management.overtime-approval.index'))
@php $activeOvertime = request()->routeIs('management.overtime-approval.*'); @endphp
<a href="{{ route('management.overtime-approval.index') }}"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ $activeOvertime ? 'bg-gradient-to-r from-[#065F46] to-[#059669] text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50/70 hover:text-[#065F46]' }}">
    <div class="flex items-center min-w-0">
        <div
            class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ $activeOvertime ? 'bg-white text-[#065F46] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-100/80 group-hover:text-[#065F46]' }}">
            <span class="material-symbols-outlined text-[15px]">schedule</span>
        </div>
        <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Approve Lembur</span>
    </div>
</a>
@endif

@if($canRequests && \Illuminate\Support\Facades\Route::has('management.finance-approval.index'))
@php $activeFinance = request()->routeIs('management.finance-approval.*'); @endphp
<a href="{{ route('management.finance-approval.index') }}"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ $activeFinance ? 'bg-gradient-to-r from-[#065F46] to-[#059669] text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50/70 hover:text-[#065F46]' }}">
    <div class="flex items-center min-w-0">
        <div
            class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ $activeFinance ? 'bg-white text-[#065F46] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-100/80 group-hover:text-[#065F46]' }}">
            <span class="material-symbols-outlined text-[15px]">paid</span>
        </div>
        <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Rembes &amp; Kasbon</span>
    </div>
</a>
@endif

@if($canPayroll && \Illuminate\Support\Facades\Route::has('management.payroll.index'))
@php $activePayroll = request()->routeIs('management.payroll.*'); @endphp
<div x-show="sidebarOpen" x-transition
    class="text-[9px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Payroll</div>

<a href="{{ route('management.payroll.index') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ $activePayroll ? 'bg-gradient-to-r from-[#065F46] to-[#059669] text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50/70 hover:text-[#065F46]' }}">
    <div class="flex items-center min-w-0">
        <div
            class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ $activePayroll ? 'bg-white text-[#065F46] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-100/80 group-hover:text-[#065F46]' }}">
            <span class="material-symbols-outlined text-[15px]">request_quote</span>
        </div>
        <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Verifikasi Payroll</span>
    </div>
</a>
@endif

<div x-show="sidebarOpen" x-transition
    class="text-[9px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Laporan Strategis</div>

@if($canAbsensi && \Illuminate\Support\Facades\Route::has('management.laporan.rekap-absensi'))
<a href="{{ route('management.laporan.rekap-absensi') }}"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('management.laporan.rekap-absensi*') ? 'bg-gradient-to-r from-[#065F46] to-[#059669] text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50/70 hover:text-[#065F46]' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('management.laporan.rekap-absensi*') ? 'bg-white text-[#065F46] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-100/80 group-hover:text-[#065F46]' }}">
        <span class="material-symbols-outlined text-[15px]">date_range</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Rekap Absensi Global</span>
</a>
@endif

@if($canPayroll && \Illuminate\Support\Facades\Route::has('management.laporan.keuangan'))
<a href="{{ route('management.laporan.keuangan') }}" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 {{ request()->routeIs('management.laporan.keuangan*') ? 'bg-gradient-to-r from-[#065F46] to-[#059669] text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50/70 hover:text-[#065F46]' }}">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 {{ request()->routeIs('management.laporan.keuangan*') ? 'bg-white text-[#065F46] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-100/80 group-hover:text-[#065F46]' }}">
        <span class="material-symbols-outlined text-[15px]">insights</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Laporan Keuangan</span>
</a>
@endif
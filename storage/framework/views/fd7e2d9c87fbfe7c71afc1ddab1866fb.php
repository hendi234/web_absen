<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['sidebarOpen' => true]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['sidebarOpen' => true]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
/** @var \App\Models\User|null $authUser */
$authUser = auth()->user();

$idRoles = (int) ($authUser?->id_roles ?? $authUser?->role_id ?? 0);
$roleName = strtolower(trim($authUser?->role?->name ?? ''));

$isSuperAdmin = str_contains($roleName, 'super') || in_array($idRoles, [1, 101], true);
$isAdmin = (!$isSuperAdmin && str_contains($roleName, 'admin')) || $idRoles === 2;
$isAtasan = (!$isSuperAdmin && !$isAdmin && (str_contains($roleName, 'atasan') || str_contains($roleName, 'manager') ||
str_contains($roleName, 'spv'))) || $idRoles === 3;
$isManagement = (!$isSuperAdmin && !$isAdmin && !$isAtasan && (str_contains($roleName, 'management') ||
str_contains($roleName, 'owner') || str_contains($roleName, 'direktur'))) || in_array($idRoles, [5, 105], true);
$isFinance = (!$isSuperAdmin && !$isAdmin && !$isAtasan && !$isManagement && (str_contains($roleName, 'finance') ||
str_contains($roleName, 'keuangan'))) || in_array($idRoles, [6, 106], true);
$isKaryawan = !$isSuperAdmin && !$isAdmin && !$isAtasan && !$isManagement && !$isFinance;

$canEmployees = $authUser ? $authUser->hasPermission('employees') : true;
$canMasterData = $authUser ? $authUser->hasPermission('master_data') : true;
$canAbsensi = $authUser ? $authUser->hasPermission('absensi') : true;
$canRequests = $authUser ? $authUser->hasPermission('requests') : true;
$canPengumuman = $authUser ? $authUser->hasPermission('pengumuman') : true;
$canPayroll = $authUser ? $authUser->hasPermission('payroll') : true;
$canSystemUsers = $authUser ? $authUser->hasPermission('system_users') : true;
$canSystemLogs = $authUser ? $authUser->hasPermission('system_logs') : true;
$canSystemSettings = $authUser ? $authUser->hasPermission('system_settings') : true;

$rawPerms = $authUser?->permissions ?? [];
if (is_string($rawPerms)) {
$rawPerms = json_decode($rawPerms, true) ?? [];
}
$rawPerms = is_array($rawPerms) ? $rawPerms : [];

$roleFlag = strtolower((string) ($authUser?->owner_type ?? $authUser?->scope ?? ''));
$empScope = $authUser?->employe ?? $authUser?->employee ?? null;
$divIsBd = (bool) ($empScope?->division?->is_bd ?? false);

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

$roleLabel = match (true) {
$isSuperAdmin => 'Super Admin',
$isAdmin => 'Admin HRD',
$isAtasan => 'Atasan',
$isFinance => 'Finance & Keuangan',
$isManagement => ($hasNonBdScope && $hasBdScope)
? 'Owner (Non-BD & BD)'
: ($hasBdScope ? 'Owner BD' : 'Owner Utama'),
default => 'Karyawan',
};

$roleBadge = match (true) {
$isSuperAdmin => 'SA',
$isAdmin => 'HR',
$isAtasan => 'AT',
$isFinance => 'FN',
$isManagement => 'MG',
default => 'KR',
};
?>

<div class="h-screen max-h-screen w-full bg-white flex flex-col px-3 py-2 overflow-hidden select-none">

    
    <div class="flex items-center pb-2 mb-1 border-b border-slate-100 transition-all duration-300 shrink-0 px-1 bg-white z-20"
        :class="sidebarOpen ? 'justify-start' : 'justify-center'">
        <div x-show="sidebarOpen" x-transition class="flex items-center gap-2 overflow-hidden">
            <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                <img src="<?php echo e(asset('images/artur.png')); ?>" alt="PT Arthur Teknik" class="w-full h-full object-contain">
            </div>
            <div class="min-w-0">
                <h1 class="font-bold text-[11px] text-slate-800 truncate leading-tight">PT Arthur Teknik</h1>
                <p class="text-[8.5px] text-slate-400 font-semibold uppercase tracking-wide whitespace-nowrap"><?php echo e($roleLabel); ?></p>
            </div>
        </div>
        <div x-show="!sidebarOpen" x-transition class="w-10 h-10 flex items-center justify-center shrink-0"
            title="PT Arthur Teknik - <?php echo e($roleLabel); ?>">
            <img src="<?php echo e(asset('images/artur.png')); ?>" alt="PT Arthur Teknik" class="w-full h-full object-contain">
        </div>
    </div>

    
    <nav
        class="flex flex-col gap-0.5 flex-1 min-h-0 overflow-y-auto overflow-x-hidden pb-2 sidebar-scroll text-[11.5px]">

        <div x-show="sidebarOpen" x-transition
            class="text-[8.5px] font-bold text-slate-400 uppercase mt-1 mb-0.5 px-2 tracking-wider">Menu Utama</div>

        <?php if($isSuperAdmin): ?>
        <a href="<?php echo e(route('superadmin.dashboard')); ?>"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.dashboard') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.dashboard') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
                <span class="material-symbols-outlined text-[14px]">dashboard</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Dashboard</span>
        </a>
        <?php elseif($isAdmin): ?>
        <a href="<?php echo e(route('admin.dashboard')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('admin.dashboard') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('admin.dashboard') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
                <span class="material-symbols-outlined text-[14px]">dashboard</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Dashboard</span>
        </a>
        <?php elseif($isAtasan): ?>
        <a href="<?php echo e(route('atasan.dashboard')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('atasan.dashboard') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('atasan.dashboard') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
                <span class="material-symbols-outlined text-[14px]">dashboard</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Dashboard</span>
        </a>
        <?php elseif($isFinance): ?>
        <a href="<?php echo e(route('finance.dashboard')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('finance.dashboard') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('finance.dashboard') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
                <span class="material-symbols-outlined text-[14px]">dashboard</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Dashboard</span>
        </a>
        <?php elseif($isManagement): ?>
        <a href="<?php echo e(route('management.dashboard')); ?>"
            :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('management.dashboard') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('management.dashboard') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
                <span class="material-symbols-outlined text-[14px]">dashboard</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Dashboard</span>
        </a>
        <?php else: ?>
        <a href="<?php echo e(route('karyawan.dashboard')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('karyawan.dashboard') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('karyawan.dashboard') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
                <span class="material-symbols-outlined text-[14px]">dashboard</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Dashboard</span>
        </a>
        <?php endif; ?>

        <?php if(!$isManagement): ?>
        <a href="<?php echo e(route('profile.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
            class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('profile.*') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
            <div
                class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('profile.*') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
                <span class="material-symbols-outlined text-[14px]">account_circle</span>
            </div>
            <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Profil</span>
        </a>
        <?php endif; ?>

        
        <?php if($isKaryawan || $isAtasan): ?>
        <?php echo $__env->make('components.sidebar.items.self-service', ['isAtasan' => $isAtasan], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>

        
        <?php if($isAtasan): ?>
        <?php echo $__env->make('components.sidebar.items.atasan', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>

        
        <?php if($isAdmin): ?>
        <?php echo $__env->make('components.sidebar.items.admin-hrd', [
        'routePrefix' => 'admin',
        'canEmployees' => $canEmployees,
        'canMasterData' => $canMasterData,
        'canAbsensi' => $canAbsensi,
        'canRequests' => $canRequests,
        'canPengumuman' => $canPengumuman,
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <?php if($canPayroll): ?>
        <?php echo $__env->make('components.sidebar.items.admin-payroll', [
        'routePrefix' => 'admin',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
        <?php endif; ?>

        
        <?php if($isFinance): ?>
        <?php echo $__env->make('components.sidebar.items.finance', compact('canPayroll'), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>

        
        <?php if($isManagement): ?>
        <?php echo $__env->make('components.sidebar.items.management', [
        'canPayroll' => $canPayroll,
        'canRequests' => $canRequests,
        'canAbsensi' => $canAbsensi,
        'hasNonBdScope' => $hasNonBdScope,
        'hasBdScope' => $hasBdScope,
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>

        
        <?php if($isSuperAdmin): ?>
        <?php echo $__env->make('components.sidebar.items.superadmin', [
        'canEmployees' => $canEmployees,
        'canMasterData' => $canMasterData,
        'canAbsensi' => $canAbsensi,
        'canRequests' => $canRequests,
        'canPengumuman' => $canPengumuman,
        'canPayroll' => $canPayroll,
        'canSystemUsers' => $canSystemUsers,
        'canSystemLogs' => $canSystemLogs,
        'canSystemSettings' => $canSystemSettings,
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>

    </nav>

    
    <div class="pt-1.5 mt-1 border-t border-slate-100 shrink-0 bg-white z-20">
        <form method="POST" action="<?php echo e(route('logout')); ?>" id="logout-form-sidebar">
            <?php echo csrf_field(); ?>
            <button type="submit" :class="sidebarOpen ? 'px-2 justify-start' : 'justify-center px-0'"
                class="group w-full flex items-center py-1.5 rounded-lg transition-all duration-150 bg-red-600 hover:bg-red-700 text-white text-[11.5px] shadow-sm cursor-pointer">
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
    .sidebar-scroll {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    .sidebar-scroll::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
</style><?php /**PATH C:\Users\hi\web_absen\resources\views/components/sidebar/base.blade.php ENDPATH**/ ?>
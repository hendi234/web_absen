<?php
$canEmployees = $canEmployees ?? true;
$canMasterData = $canMasterData ?? true;
$canAbsensi = $canAbsensi ?? true;
$canRequests = $canRequests ?? true;
$canPengumuman = $canPengumuman ?? true;
$canPayroll = $canPayroll ?? true;
$canSystemUsers = $canSystemUsers ?? true;
$canSystemLogs = $canSystemLogs ?? true;
$canSystemSettings = $canSystemSettings ?? true;
?>

<?php if($canSystemUsers || $canSystemLogs || $canSystemSettings): ?>
<div x-show="sidebarOpen" x-transition
    class="text-[8px] font-bold text-slate-400 uppercase mt-1.5 mb-0.5 px-2 tracking-wider">Akses & Sistem</div>
<?php endif; ?>

<?php if($canSystemUsers): ?>
<?php if(\Illuminate\Support\Facades\Route::has('superadmin.users.index')): ?>
<a href="<?php echo e(route('superadmin.users.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.users.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.users.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">manage_accounts</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Akun Pejabat</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('superadmin.roles.index')): ?>
<a href="<?php echo e(route('superadmin.roles.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.roles.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.roles.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">admin_panel_settings</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Role Management</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('superadmin.approval-routes.index')): ?>
<a href="<?php echo e(route('superadmin.approval-routes.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.approval-routes.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.approval-routes.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">alt_route</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Custom Rute Approval</span>
</a>
<?php endif; ?>
<?php endif; ?>

<?php if($canSystemLogs): ?>
<?php if(\Illuminate\Support\Facades\Route::has('superadmin.recycle-bin.index')): ?>
<a href="<?php echo e(route('superadmin.recycle-bin.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.recycle-bin.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.recycle-bin.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">delete</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Recycle Bin</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('superadmin.audit-log.index')): ?>
<a href="<?php echo e(route('superadmin.audit-log.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.audit-log.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.audit-log.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">history</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Audit Log</span>
</a>
<?php endif; ?>
<?php endif; ?>

<?php if($canSystemSettings): ?>
<?php if(\Illuminate\Support\Facades\Route::has('superadmin.backup.index')): ?>
<a href="<?php echo e(route('superadmin.backup.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.backup.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.backup.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">cloud_sync</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Backup & Restore</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('superadmin.settings.index')): ?>
<a href="<?php echo e(route('superadmin.settings.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('superadmin.settings.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('superadmin.settings.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">settings</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Pengaturan</span>
</a>
<?php endif; ?>
<?php endif; ?>

<?php echo $__env->make('components.sidebar.items.admin-hrd', [
'routePrefix' => 'superadmin',
'canEmployees' => $canEmployees,
'canMasterData' => $canMasterData,
'canAbsensi' => $canAbsensi,
'canRequests' => $canRequests,
'canPengumuman' => $canPengumuman,
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<?php if($canPayroll): ?>
<?php echo $__env->make('components.sidebar.items.admin-payroll', [
'routePrefix' => 'superadmin',
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?><?php /**PATH C:\Users\hi\web_absen\resources\views/components/sidebar/items/superadmin.blade.php ENDPATH**/ ?>
<?php
$routePrefix = $routePrefix ?? 'admin';
$canEmployees = $canEmployees ?? true;
$canMasterData = $canMasterData ?? true;
$canAbsensi = $canAbsensi ?? true;
$canRequests = $canRequests ?? true;
$canPengumuman = $canPengumuman ?? true;
?>

<?php if($canAbsensi || $canRequests): ?>
<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Kehadiran & Pengajuan</div>
<?php endif; ?>

<?php if($canAbsensi && \Illuminate\Support\Facades\Route::has($routePrefix . '.absensi.index')): ?>
<a href="<?php echo e(route($routePrefix . '.absensi.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.absensi.*') || request()->routeIs($routePrefix . '.rekap-absensi.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.absensi.*') || request()->routeIs($routePrefix . '.rekap-absensi.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">event_note</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Rekap Absensi</span>
</a>
<?php endif; ?>

<?php if($canAbsensi && \Illuminate\Support\Facades\Route::has($routePrefix . '.out-of-radius-approval.index')): ?>
<a href="<?php echo e(route($routePrefix . '.out-of-radius-approval.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.out-of-radius-approval.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.out-of-radius-approval.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">wrong_location</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Approval Luar Radius</span>
</a>
<?php endif; ?>

<?php if($canRequests && \Illuminate\Support\Facades\Route::has($routePrefix . '.time-off-monitoring.index')): ?>
<a href="<?php echo e(route($routePrefix . '.time-off-monitoring.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.time-off-monitoring.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.time-off-monitoring.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">event_available</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Monitoring Time Off</span>
</a>
<?php endif; ?>

<?php if($canRequests && \Illuminate\Support\Facades\Route::has($routePrefix . '.overtime-monitoring.index')): ?>
<a href="<?php echo e(route($routePrefix . '.overtime-monitoring.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.overtime-monitoring.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.overtime-monitoring.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">schedule</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Monitoring Lembur</span>
</a>
<?php endif; ?>

<?php if($canMasterData): ?>
<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Master Data</div>

<?php if(\Illuminate\Support\Facades\Route::has($routePrefix . '.divisions.index')): ?>
<a href="<?php echo e(route($routePrefix . '.divisions.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.divisions.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.divisions.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">business_center</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Divisi</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has($routePrefix . '.cabang.index')): ?>
<a href="<?php echo e(route($routePrefix . '.cabang.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.cabang.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.cabang.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">location_city</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Cabang</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has($routePrefix . '.shift.index')): ?>
<a href="<?php echo e(route($routePrefix . '.shift.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.shift.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.shift.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">schedule</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Shift Kerja</span>
</a>
<?php endif; ?>
<?php endif; ?>

<?php if($canEmployees && \Illuminate\Support\Facades\Route::has($routePrefix . '.employees.index')): ?>
<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Pengguna</div>

<a href="<?php echo e(route($routePrefix . '.employees.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.employees.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.employees.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">badge</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Karyawan</span>
</a>
<?php endif; ?>

<?php if($canPengumuman || $canMasterData): ?>
<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Informasi</div>
<?php endif; ?>

<?php if($canPengumuman && \Illuminate\Support\Facades\Route::has($routePrefix . '.pengumuman.index')): ?>
<a href="<?php echo e(route($routePrefix . '.pengumuman.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.pengumuman.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.pengumuman.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">campaign</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Pengumuman</span>
</a>
<?php endif; ?>

<?php if($canMasterData && \Illuminate\Support\Facades\Route::has($routePrefix . '.holiday.index')): ?>
<a href="<?php echo e(route($routePrefix . '.holiday.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.holiday.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.holiday.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">celebration</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Hari Libur</span>
</a>
<?php endif; ?><?php /**PATH C:\Users\hi\web_absen\resources\views/components/sidebar/items/admin-hrd.blade.php ENDPATH**/ ?>
<?php
$isAtasan = $isAtasan ?? false;
?>

<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Kehadiran</div>

<?php if($isAtasan): ?>
<a href="<?php echo e(route('shared.absensi.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.absensi.index') || request()->routeIs('shared.absensi.form-masuk') || request()->routeIs('shared.absensi.form-keluar') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.absensi.index') || request()->routeIs('shared.absensi.form-masuk') || request()->routeIs('shared.absensi.form-keluar') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">fact_check</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Absensi</span>
</a>

<a href="<?php echo e(route('shared.absensi.history')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.absensi.history') || request()->routeIs('shared.absensi.detail') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.absensi.history') || request()->routeIs('shared.absensi.detail') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">event_note</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Riwayat Absen</span>
</a>
<?php else: ?>
<a href="<?php echo e(route('shared.absensi.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.absensi.*') && !request()->routeIs('shared.absensi.history') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.absensi.*') && !request()->routeIs('shared.absensi.history') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">fingerprint</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Presensi</span>
</a>

<a href="<?php echo e(route('shared.absensi.history')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.absensi.history') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.absensi.history') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">history</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Riwayat Absen</span>
</a>
<?php endif; ?>

<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Pengajuan Saya</div>

<?php if(\Illuminate\Support\Facades\Route::has('shared.time-off.index')): ?>
<a href="<?php echo e(route('shared.time-off.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.time-off.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.time-off.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">event_available</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Time Off (Cuti &amp; Izin)</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('shared.overtime.index')): ?>
<a href="<?php echo e(route('shared.overtime.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.overtime.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.overtime.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">schedule</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Pengajuan Lembur</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('shared.reimbursement.index')): ?>
<a href="<?php echo e(route('shared.reimbursement.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.reimbursement.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.reimbursement.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">receipt_long</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Reimbursement</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('shared.kasbon.index')): ?>
<a href="<?php echo e(route('shared.kasbon.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.kasbon.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.kasbon.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">account_balance_wallet</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Kasbon</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('shared.slip-gaji.index')): ?>
<a href="<?php echo e(route('shared.slip-gaji.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.slip-gaji.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.slip-gaji.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">payments</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Slip Gaji</span>
</a>
<?php endif; ?>

<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Informasi</div>

<?php if (! ($isAtasan)): ?>
<?php if(\Illuminate\Support\Facades\Route::has('shared.kalender.index')): ?>
<a href="<?php echo e(route('shared.kalender.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.kalender.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.kalender.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">calendar_month</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Kalender</span>
</a>
<?php endif; ?>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('shared.pengumuman.index')): ?>
<a href="<?php echo e(route('shared.pengumuman.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.pengumuman.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.pengumuman.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[14px]">campaign</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Pengumuman</span>
</a>
<?php endif; ?><?php /**PATH C:\Users\hi\web_absen\resources\views/components/sidebar/items/self-service.blade.php ENDPATH**/ ?>
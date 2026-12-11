<div x-show="sidebarOpen" x-transition
    class="text-[8.5px] font-bold text-slate-400 uppercase mt-2 mb-0.5 px-2 tracking-wider">Persetujuan & Tim</div>

<?php if(\Illuminate\Support\Facades\Route::has('atasan.time-off-approval.index')): ?>
<a href="<?php echo e(route('atasan.time-off-approval.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('atasan.time-off-approval.*') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('atasan.time-off-approval.*') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
        <span class="material-symbols-outlined text-[14px]">event_available</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Approve Time Off</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('atasan.overtime-approval.index')): ?>
<a href="<?php echo e(route('atasan.overtime-approval.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('atasan.overtime-approval.*') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('atasan.overtime-approval.*') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
        <span class="material-symbols-outlined text-[14px]">schedule</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Approve Lembur</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('atasan.out-of-radius-approval.index')): ?>
<a href="<?php echo e(route('atasan.out-of-radius-approval.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('atasan.out-of-radius-approval.*') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('atasan.out-of-radius-approval.*') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
        <span class="material-symbols-outlined text-[14px]">wrong_location</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Approve Luar Radius</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('atasan.monitoring.index')): ?>
<a href="<?php echo e(route('atasan.monitoring.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('atasan.monitoring.*') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('atasan.monitoring.*') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
        <span class="material-symbols-outlined text-[14px]">group</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Kehadiran Tim</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has('shared.kalender.index')): ?>
<a href="<?php echo e(route('shared.kalender.index')); ?>" :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1.5 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs('shared.kalender.*') ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-6 h-6 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs('shared.kalender.*') ? 'bg-white text-[#0F6A3A] shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-[#0F6A3A]'); ?>">
        <span class="material-symbols-outlined text-[14px]">calendar_month</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Kalender</span>
</a>
<?php endif; ?><?php /**PATH C:\Users\hi\web_absen\resources\views/components/sidebar/items/atasan.blade.php ENDPATH**/ ?>
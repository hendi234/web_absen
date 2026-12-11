<?php
$routePrefix = $routePrefix ?? 'admin';
?>

<div x-show="sidebarOpen" x-transition
    class="text-[8px] font-bold text-slate-400 uppercase mt-1.5 mb-0.5 px-2 tracking-wider">Payroll HRD</div>

<?php if(\Illuminate\Support\Facades\Route::has($routePrefix . '.komponen-gaji.index')): ?>
<a href="<?php echo e(route($routePrefix . '.komponen-gaji.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.komponen-gaji.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.komponen-gaji.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">price_change</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Komponen Gaji</span>
</a>
<?php endif; ?>

<?php if(\Illuminate\Support\Facades\Route::has($routePrefix . '.payroll.index')): ?>
<a href="<?php echo e(route($routePrefix . '.payroll.index')); ?>"
    :class="sidebarOpen ? 'justify-start px-2' : 'justify-center px-0'"
    class="group flex items-center py-1 rounded-lg transition-all duration-150 <?php echo e(request()->routeIs($routePrefix . '.payroll.*') ? 'bg-gradient-to-r from-green-800 to-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'); ?>">
    <div
        class="w-5 h-5 rounded-md flex items-center justify-center transition-all shrink-0 <?php echo e(request()->routeIs($routePrefix . '.payroll.*') ? 'bg-white text-green-700 shadow-sm' : 'bg-slate-100 text-slate-600 group-hover:bg-green-50 group-hover:text-green-700'); ?>">
        <span class="material-symbols-outlined text-[13px]">calculate</span>
    </div>
    <span x-show="sidebarOpen" x-transition class="ml-2 font-medium whitespace-nowrap">Hitung Payroll</span>
</a>
<?php endif; ?><?php /**PATH C:\Users\hi\web_absen\resources\views/components/sidebar/items/admin-payroll.blade.php ENDPATH**/ ?>
<div
    class="flex justify-around items-center py-2 px-1 pb-safe bg-white border-t border-slate-100 shadow-[0_-4px_16px_rgba(15,23,42,0.05)]">
    
    <a href="<?php echo e(route('management.dashboard')); ?>"
        class="flex flex-col items-center gap-1 py-0.5 px-2 rounded-xl transition <?php echo e(request()->routeIs('management.dashboard') ? 'text-[#0F6A3A] font-bold' : 'text-slate-500 hover:text-emerald-700'); ?>">
        <span class="material-symbols-outlined text-xl">dashboard</span>
        <span class="text-[10px]">Dashboard</span>
    </a>

    
    <?php if(\Illuminate\Support\Facades\Route::has('management.approval.index')): ?>
    <a href="<?php echo e(route('management.approval.index')); ?>"
        class="flex flex-col items-center gap-1 py-0.5 px-2 rounded-xl transition <?php echo e(request()->routeIs('management.approval.*') || request()->routeIs('management.time-off-approval.*') || request()->routeIs('management.overtime-approval.*') ? 'text-[#0F6A3A] font-bold' : 'text-slate-500 hover:text-emerald-700'); ?>">
        <span class="material-symbols-outlined text-xl">fact_check</span>
        <span class="text-[10px]">Approval</span>
    </a>
    <?php endif; ?>

    
    <?php if(\Illuminate\Support\Facades\Route::has('management.payroll.index')): ?>
    <a href="<?php echo e(route('management.payroll.index')); ?>"
        class="flex flex-col items-center gap-1 py-0.5 px-2 rounded-xl transition <?php echo e(request()->routeIs('management.payroll.*') ? 'text-[#0F6A3A] font-bold' : 'text-slate-500 hover:text-emerald-700'); ?>">
        <span class="material-symbols-outlined text-xl">payments</span>
        <span class="text-[10px]">Payroll</span>
    </a>
    <?php endif; ?>

    
    <?php if(\Illuminate\Support\Facades\Route::has('management.laporan.rekap-absensi')): ?>
    <a href="<?php echo e(route('management.laporan.rekap-absensi')); ?>"
        class="flex flex-col items-center gap-1 py-0.5 px-2 rounded-xl transition <?php echo e(request()->routeIs('management.laporan.*') ? 'text-[#0F6A3A] font-bold' : 'text-slate-500 hover:text-emerald-700'); ?>">
        <span class="material-symbols-outlined text-xl">bar_chart</span>
        <span class="text-[10px]">Laporan</span>
    </a>
    <?php endif; ?>

    
    <form method="POST" action="<?php echo e(route('logout')); ?>" class="m-0">
        <?php echo csrf_field(); ?>
        <button type="submit"
            class="flex flex-col items-center gap-1 py-0.5 px-2 rounded-xl text-slate-500 hover:text-rose-600 transition cursor-pointer">
            <span class="material-symbols-outlined text-xl">logout</span>
            <span class="text-[10px]">Keluar</span>
        </button>
    </form>
</div><?php /**PATH C:\Users\hi\web_absen\resources\views/components/bottom-nav/management.blade.php ENDPATH**/ ?>
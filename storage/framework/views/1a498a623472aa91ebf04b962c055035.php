<?php $__env->startSection('title', 'Fitur Dalam Pengembangan'); ?>

<?php $__env->startSection('content'); ?>
<div class="min-h-[70vh] flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-100 p-8 text-center animate-fade-in">
        <div class="w-24 h-24 mx-auto rounded-3xl bg-amber-50 border-2 border-amber-200 flex items-center justify-center text-4xl mb-6 shadow-sm">
            🚧
        </div>
        <h1 class="text-2xl font-black text-slate-800 mb-2">
            Fitur Ini Sedang Dikerjakan
        </h1>
        <p class="text-slate-500 text-sm leading-relaxed mb-6">
            Modul ini sedang dalam tahap perancangan dan pengembangan sesuai dengan alur kerja sistem. Nantikan pembaruan selanjutnya!
        </p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="javascript:history.back()"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition shadow-sm">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Kembali
            </a>
            <a href="<?php echo e(route('dashboard')); ?>"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#1E293B] text-white font-semibold text-sm hover:bg-[#0F172A] transition shadow-md">
                <span class="material-symbols-outlined text-lg">dashboard</span>
                Dashboard
            </a>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/placeholder.blade.php ENDPATH**/ ?>
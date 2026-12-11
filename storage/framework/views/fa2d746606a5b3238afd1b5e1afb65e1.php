<?php $__env->startSection('title', 'Tambah Custom Rute Persetujuan'); ?>

<?php $__env->startSection('content'); ?>
<div class="w-full space-y-5">

    
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">add_road</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Tambah Custom Rute / Lompat Level</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            ROUTING APPROVAL
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Atur jalur persetujuan khusus atau lompat level berdasarkan karyawan atau divisi.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="<?php echo e(route('superadmin.approval-routes.index')); ?>"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">arrow_back</span>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </div>

    <?php if($errors->any()): ?>
    <div
        class="flex items-start gap-3 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-base text-red-600 shrink-0 mt-0.5">error</span>
        <div>
            <p class="font-bold">Periksa kembali data yang Anda masukkan:</p>
            <ul class="list-disc list-inside text-xs mt-1 space-y-0.5">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>

    
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700 text-lg">tune</span>
                <h2 class="text-sm font-bold text-slate-800">Konfigurasi Rute Persetujuan Baru</h2>
            </div>
            <span class="text-xs text-slate-400">Wajib diisi bertanda *</span>
        </div>

        <form method="POST" action="<?php echo e(route('superadmin.approval-routes.store')); ?>" class="p-6 space-y-6">
            <?php echo csrf_field(); ?>
            <?php echo $__env->make('superadmin.approval-routes._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <div class="flex flex-wrap justify-end gap-3 pt-5 border-t border-slate-100">
                <a href="<?php echo e(route('superadmin.approval-routes.index')); ?>"
                    class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                    <span class="material-symbols-outlined text-base">save</span>
                    <span>Simpan Rute Custom</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/superadmin/approval-routes/create.blade.php ENDPATH**/ ?>
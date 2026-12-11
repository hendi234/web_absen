

<?php $__env->startSection('title', 'Manajemen Role'); ?>

<?php $__env->startSection('content'); ?>

<?php if(session('success')): ?>
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out mb-4 p-3 bg-green-50 border border-green-200 rounded-xl text-green-700 text-sm">
        <?php echo e(session('success')); ?>

    </div>
<?php endif; ?>

<?php if(session('error')): ?>
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
        <?php echo e(session('error')); ?>

    </div>
<?php endif; ?>

<div class="space-y-4 lg:space-y-6">

    
    <div class="animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800">Manajemen Role</h1>
            <p class="text-slate-500 text-sm mt-0.5">Kelola data role dan hak akses</p>
        </div>
        <a href="<?php echo e(route('superadmin.roles.create')); ?>" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-blue-600 to-cyan-500 text-white font-bold rounded-xl hover:shadow-lg transition-all duration-300 hover:scale-105 text-sm">
            <span class="material-symbols-outlined text-base">add</span>
            Tambah Role
        </a>
    </div>

    
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out" style="transition-delay: 0.1s">
        <div class="bg-white rounded-2xl lg:rounded-3xl p-4 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300">
            
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">#</th>
                            <th class="text-left py-3 px-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Nama Role</th>
                            <th class="text-left py-3 px-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Guard</th>
                            <th class="text-left py-3 px-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Jumlah User</th>
                            <th class="text-left py-3 px-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Dibuat</th>
                            <th class="text-center py-3 px-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors duration-200">
                            <td class="py-3 px-3 text-slate-500"><?php echo e($roles->firstItem() + $index); ?></td>
                            <td class="py-3 px-3 font-medium text-slate-800">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                    <?php echo e($role->name); ?>

                                </span>
                            </td>
                            <td class="py-3 px-3 text-slate-600">
                                <span class="px-2 py-0.5 bg-slate-100 rounded-full text-xs"><?php echo e($role->guard_name ?? 'web'); ?></span>
                            </td>
                            <td class="py-3 px-3 text-slate-600">
                                <span class="px-2 py-0.5 bg-blue-50 text-blue-600 rounded-full text-xs font-medium">
                                    <?php echo e($role->users_count ?? $role->users()->count()); ?> user
                                </span>
                            </td>
                            <td class="py-3 px-3 text-slate-500 text-xs">
                                <?php echo e($role->created_at ? $role->created_at->translatedFormat('d M Y, H:i') : '-'); ?>

                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <a href="<?php echo e(route('superadmin.roles.show', $role->id)); ?>" 
                                       class="p-1.5 rounded-lg hover:bg-blue-50 text-blue-500 transition-all duration-200 hover:scale-110" 
                                       title="Detail">
                                        <span class="material-symbols-outlined text-sm">visibility</span>
                                    </a>
                                    <a href="<?php echo e(route('superadmin.roles.edit', $role->id)); ?>" 
                                       class="p-1.5 rounded-lg hover:bg-yellow-50 text-yellow-600 transition-all duration-200 hover:scale-110" 
                                       title="Edit">
                                        <span class="material-symbols-outlined text-sm">edit</span>
                                    </a>
                                    <?php if($role->trashed()): ?>
                                        <form action="<?php echo e(route('superadmin.roles.restore', $role->id)); ?>" method="POST" class="inline">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('PUT'); ?>
                                            <button type="submit" 
                                                    class="p-1.5 rounded-lg hover:bg-green-50 text-green-600 transition-all duration-200 hover:scale-110"
                                                    title="Pulihkan"
                                                    onclick="return confirm('Pulihkan role <?php echo e($role->name); ?>?')">
                                                <span class="material-symbols-outlined text-sm">restore</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?php echo e(route('superadmin.roles.destroy', $role->id)); ?>" method="POST" class="inline">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>
                                            <button type="submit" 
                                                    class="p-1.5 rounded-lg hover:bg-red-50 text-red-500 transition-all duration-200 hover:scale-110"
                                                    title="Hapus"
                                                    onclick="return confirm('Yakin ingin menghapus role <?php echo e($role->name); ?>?')">
                                                <span class="material-symbols-outlined text-sm">delete</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                <span class="material-symbols-outlined text-4xl block mb-2">folder_off</span>
                                Belum ada data role
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            
            <?php if($roles->hasPages()): ?>
            <div class="mt-4 pt-4 border-t border-slate-200">
                <?php echo e($roles->links()); ?>

            </div>
            <?php endif; ?>

        </div>
    </div>

</div>

<?php $__env->startPush('scripts'); ?>
<script>
    (function() {
        function startStaggeredAnimation() {
            const animatedItems = document.querySelectorAll('.animate-item');
            animatedItems.forEach((item, index) => {
                const existingDelay = item.style.transitionDelay;
                if (!existingDelay || existingDelay === '0s') {
                    const delay = index === 0 ? 0.05 : (index * 0.12);
                    item.style.transitionDelay = `${delay}s`;
                }
                setTimeout(() => {
                    item.classList.remove('translate-y-8', '-translate-x-8', 'opacity-0');
                    item.classList.add('translate-y-0', 'translate-x-0', 'opacity-100');
                }, 50);
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startStaggeredAnimation);
        } else {
            startStaggeredAnimation();
        }
    })();
</script>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('styles'); ?>
<style>
    .animate-item { transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1); }
    .translate-y-8 { transform: translateY(2rem); }
    .-translate-x-8 { transform: translateX(-2rem); }
    .translate-y-0 { transform: translateY(0); }
    .translate-x-0 { transform: translateX(0); }
    .opacity-0 { opacity: 0; }
    .opacity-100 { opacity: 1; }
    .hover\:scale-105:hover { transform: scale(1.05); }
    .hover\:scale-110:hover { transform: scale(1.1); }
    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #3b82f6, #06b6d4, transparent);
        animation: loadingBar 0.5s ease-out forwards;
        z-index: 9999;
        pointer-events: none;
    }
    @keyframes loadingBar {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
    .pagination { display: flex; justify-content: center; gap: 0.25rem; }
    .pagination .page-item .page-link { padding: 0.375rem 0.75rem; border-radius: 0.5rem; color: #475569; transition: all 0.2s; }
    .pagination .page-item.active .page-link { background: #3b82f6; color: white; }
    .pagination .page-item .page-link:hover { background: #f1f5f9; }
</style>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/superadmin/role/index.blade.php ENDPATH**/ ?>
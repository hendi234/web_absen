

<?php $__env->startSection('title', 'Tambah Role'); ?>

<?php $__env->startSection('content'); ?>

<?php if($errors->any()): ?>
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
        <ul class="list-disc list-inside">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
<?php endif; ?>

<div class="space-y-4 lg:space-y-6">

    
    <div class="animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out">
        <div class="flex items-center gap-3">
            <a href="<?php echo e(route('superadmin.roles.index')); ?>" class="p-1.5 rounded-lg hover:bg-slate-100 transition-all duration-300 hover:scale-110 hover:rotate-12">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>
            <div>
                <h1 class="text-2xl lg:text-3xl font-black text-slate-800">Tambah Role</h1>
                <p class="text-slate-500 text-sm mt-0.5">Buat role baru untuk mengatur hak akses</p>
            </div>
        </div>
    </div>

    
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out" style="transition-delay: 0.1s">
        <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300">
            
            <form action="<?php echo e(route('superadmin.roles.store')); ?>" method="POST" class="space-y-5">
                <?php echo csrf_field(); ?>

                
                <div class="group">
                    <label class="block text-sm font-bold text-slate-700 mb-2">
                        Nama Role <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="name" 
                           value="<?php echo e(old('name')); ?>"
                           placeholder="Contoh: Super Admin, Manager, Staff"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-white transition-all duration-300 group-hover:shadow-md group-hover:border-blue-300
                           <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-xs text-slate-400 mt-1">Nama role akan digunakan untuk mengidentifikasi hak akses</p>
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-xs text-red-500 mt-1 animate-shake"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div class="group">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Guard Name</label>
                    <input type="text" 
                           name="guard_name" 
                           value="<?php echo e(old('guard_name', 'web')); ?>"
                           placeholder="web"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-white transition-all duration-300 group-hover:shadow-md group-hover:border-blue-300
                           <?php $__errorArgs = ['guard_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-xs text-slate-400 mt-1">Default: web. Biarkan kosong jika tidak yakin</p>
                    <?php $__errorArgs = ['guard_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div class="group">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Deskripsi</label>
                    <textarea name="desc" 
                              rows="3" 
                              placeholder="Deskripsi role (opsional)"
                              class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-white transition-all duration-300 group-hover:shadow-md group-hover:border-blue-300
                              <?php $__errorArgs = ['desc'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"><?php echo e(old('desc')); ?></textarea>
                    <p class="text-xs text-slate-400 mt-1">Tambahkan deskripsi singkat untuk role ini</p>
                    <?php $__errorArgs = ['desc'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-xs text-red-500 mt-1 animate-shake"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div class="p-4 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-xl border border-blue-100">
                    <p class="text-xs text-slate-600 flex items-start gap-2">
                        <span class="material-symbols-outlined text-sm text-blue-500 mt-0.5">info</span>
                        <span>Role akan digunakan untuk memberikan hak akses kepada user. Setelah dibuat, Anda bisa menetapkan role ini ke user melalui menu User.</span>
                    </p>
                </div>

                
                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" class="group relative overflow-hidden px-6 py-3 bg-gradient-to-r from-blue-600 to-cyan-500 text-white font-bold rounded-xl hover:shadow-lg transition-all duration-300 hover:scale-105">
                        <span class="absolute inset-0 bg-white/20 transform -translate-x-full group-hover:translate-x-0 transition-transform duration-300"></span>
                        <span class="material-symbols-outlined text-base align-middle mr-1 relative z-10">save</span>
                        <span class="align-middle relative z-10">Simpan Role</span>
                    </button>
                    <a href="<?php echo e(route('superadmin.roles.index')); ?>" class="px-6 py-3 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300 hover:scale-105">
                        <span class="material-symbols-outlined text-base align-middle mr-1">close</span>
                        <span class="align-middle">Batal</span>
                    </a>
                </div>

            </form>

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
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }
    .animate-shake { animation: shake 0.3s ease-in-out; }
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
</style>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/superadmin/role/create.blade.php ENDPATH**/ ?>
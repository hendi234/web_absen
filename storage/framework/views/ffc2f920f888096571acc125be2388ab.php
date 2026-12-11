

<?php $__env->startSection('title', 'Profil Saya'); ?>

<?php $__env->startSection('content'); ?>

<?php if(session('success')): ?>
<div id="success-toast"
    class="fixed top-4 left-4 right-4 md:left-auto md:right-6 md:top-6 md:max-w-sm z-[9999] bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white rounded-2xl shadow-2xl p-4 flex items-center gap-3 animate-slide-down-toast">
    <div class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-white text-lg">check_circle</span>
    </div>
    <div class="flex-1">
        <p class="text-xs font-bold uppercase tracking-wider opacity-90">Berhasil</p>
        <p class="text-sm font-medium"><?php echo e(session('success')); ?></p>
    </div>
    <button onclick="document.getElementById('success-toast').remove()"
        class="text-white/70 hover:text-white transition shrink-0 cursor-pointer">
        <span class="material-symbols-outlined text-lg">close</span>
    </button>
</div>
<?php endif; ?>


<div
    class="block md:hidden -mx-4 -mt-4 pb-0 bg-[#f8fafc] text-slate-800 relative overflow-hidden flex flex-col min-h-[85vh]">
    <div
        class="bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 rounded-b-[2.5rem] pt-6 pb-20 px-6 shadow-lg relative z-10 shrink-0">
        <div class="flex justify-between items-center text-white mb-8">
            <a href="<?php echo e(route('dashboard')); ?>" class="p-2 -ml-2 rounded-full hover:bg-white/15 transition-colors">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>
            <h1 class="text-base font-bold tracking-widest uppercase">Profile</h1>
            <a href="<?php echo e(route('profile.edit')); ?>" class="p-2 -mr-2 rounded-full hover:bg-white/15 transition-colors">
                <span class="material-symbols-outlined text-xl">settings</span>
            </a>
        </div>

        <div class="flex flex-col items-center text-center text-white relative">
            <div
                class="w-24 h-24 rounded-full border-4 border-white/40 overflow-hidden bg-white flex items-center justify-center shadow-xl relative z-10">
                <?php if($user && $user->avatar_url): ?>
                <img src="<?php echo e(asset('storage/karyawan/' . $user->avatar_url)); ?>" alt="<?php echo e($user->name); ?>"
                    class="w-full h-full object-cover"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <span class="material-symbols-outlined text-[48px] text-emerald-700"
                    style="display: none;">person</span>
                <?php else: ?>
                <span class="material-symbols-outlined text-[48px] text-emerald-700">person</span>
                <?php endif; ?>
            </div>

            <h2 class="text-xl font-extrabold mt-4 tracking-wide"><?php echo e($user->name); ?></h2>
            <span
                class="inline-flex items-center px-3 py-0.5 rounded-full text-[10px] font-bold bg-white/15 text-emerald-50 border border-white/20 mt-1.5 tracking-wider uppercase">
                <?php echo e($user->employe?->position ?? 'Karyawan'); ?>

            </span>
        </div>
    </div>

    <div class="px-5 -mt-12 relative z-20 flex-1 flex flex-col">
        <div class="bg-white rounded-3xl shadow-lg border border-emerald-100/80 overflow-hidden shrink-0">
            <div class="flex items-center gap-4 p-5 border-b border-slate-100">
                <div
                    class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-700 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">mail</span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] text-slate-400 uppercase font-bold tracking-wider">Email</p>
                    <p class="text-xs font-bold text-slate-800 mt-0.5 truncate"><?php echo e($user->email); ?></p>
                </div>
            </div>

            <div class="flex items-center gap-4 p-5 border-b border-slate-100">
                <div
                    class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-100 flex items-center justify-center text-teal-700 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">domain</span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] text-slate-400 uppercase font-bold tracking-wider">Divisi</p>
                    <p class="text-xs font-bold text-slate-800 mt-0.5 truncate"><?php echo e($user->employe?->division?->name ??
                        '-'); ?></p>
                </div>
            </div>

            <div class="flex items-center gap-4 p-5">
                <div
                    class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-700 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">verified_user</span>
                </div>
                <div class="flex-1">
                    <p class="text-[9px] text-slate-400 uppercase font-bold tracking-wider">Status</p>
                    <span
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 mt-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                        Aktif
                    </span>
                </div>
            </div>
        </div>

        <div class="mt-auto mb-24 pt-6">
            <form action="<?php echo e(route('logout')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <button type="submit"
                    class="w-full py-3.5 bg-gradient-to-r from-rose-500 to-red-600 text-white font-bold rounded-2xl shadow-md hover:from-rose-600 hover:to-red-700 transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-sm">logout</span>
                    Logout
                </button>
            </form>
        </div>
    </div>
</div>


<div class="hidden md:block max-w-7xl mx-auto px-4 py-6 space-y-6 lg:space-y-8">
    
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out">
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
            </div>
            <div class="pointer-events-none absolute right-32 -bottom-16 w-40 h-40 rounded-full bg-teal-300/15 blur-lg">
            </div>

            <div class="relative z-10 space-y-1">
                <div
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 backdrop-blur-xs border border-white/20 text-emerald-50 text-xs font-bold">
                    <span class="material-symbols-outlined text-[15px]">badge</span>
                    <span>Akun &amp; Keamanan</span>
                </div>
                <h1 class="text-2xl lg:text-3xl font-extrabold text-white tracking-tight">Profil Saya</h1>
                <p class="text-emerald-50/90 text-xs lg:text-sm">Lihat dan kelola informasi akun Anda</p>
            </div>

            <a href="<?php echo e(route('profile.edit')); ?>"
                class="relative z-10 self-start sm:self-center inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-emerald-50 text-[#0F6A3A] font-extrabold text-xs lg:text-sm rounded-xl shadow-sm transition-all">
                <span class="material-symbols-outlined text-[18px]">edit</span>
                <span>Edit Profil</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <div class="lg:col-span-1 animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out"
            style="transition-delay: 0.1s">
            <div
                class="bg-white rounded-3xl overflow-hidden shadow-sm border border-slate-200/80 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                
                <div class="h-24 bg-gradient-to-r from-emerald-600 via-teal-600 to-[#0F6A3A] relative"></div>

                <div class="px-6 pb-6 -mt-12 text-center">
                    <div class="relative inline-block group">
                        <div
                            class="w-28 h-28 mx-auto rounded-full shadow-lg transition-transform duration-300 group-hover:scale-105 border-4 border-white bg-emerald-50 flex items-center justify-center overflow-hidden">
                            <?php if($user && $user->avatar_url): ?>
                            <img src="<?php echo e(asset('storage/karyawan/' . $user->avatar_url)); ?>" alt="<?php echo e($user->name); ?>"
                                class="w-full h-full object-cover"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <span class="material-symbols-outlined text-[56px] text-emerald-700"
                                style="display: none;">person</span>
                            <?php else: ?>
                            <span class="material-symbols-outlined text-[56px] text-emerald-700">person</span>
                            <?php endif; ?>
                        </div>
                        <a href="<?php echo e(route('profile.edit')); ?>"
                            class="absolute bottom-1 right-1 bg-white border border-emerald-200 rounded-full p-2 shadow-md hover:bg-emerald-50 transition-all duration-300 hover:scale-110"
                            title="Ubah Foto Profil">
                            <span class="material-symbols-outlined text-sm text-emerald-700">edit</span>
                        </a>
                    </div>

                    <h2 class="text-xl font-extrabold text-slate-900 mt-3"><?php echo e($user->name); ?></h2>
                    <span
                        class="inline-flex items-center px-3 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/80 mt-1">
                        <?php echo e($user->employe?->position ?? 'Karyawan'); ?>

                    </span>

                    <div
                        class="mt-5 p-3.5 bg-gradient-to-r from-emerald-50/70 via-slate-50 to-slate-50 border border-emerald-100/90 rounded-2xl text-left">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Email</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-800 mt-0.5 break-all"><?php echo e($user->email); ?></p>
                    </div>

                    <a href="<?php echo e(route('profile.edit')); ?>"
                        class="mt-4 w-full flex items-center justify-center gap-2 px-4 py-3 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0b502b] hover:to-emerald-700 text-white font-bold text-sm rounded-xl shadow-xs hover:shadow-lg transition-all duration-300 hover:scale-[1.02]">
                        <span class="material-symbols-outlined text-base">edit</span>
                        <span>Edit Profil</span>
                    </a>
                </div>
            </div>
        </div>

        
        <div class="lg:col-span-2 space-y-6">
            
            <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
                style="transition-delay: 0.2s">
                <div
                    class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200/80 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    <div class="flex items-center gap-2.5 mb-5 pb-3.5 border-b border-emerald-100">
                        <span
                            class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">person</span>
                        </span>
                        <h3 class="text-lg font-extrabold text-slate-800">Informasi Pribadi</h3>
                    </div>

                    <div class="space-y-3">
                        <div
                            class="flex flex-col sm:flex-row sm:items-center py-3 border-b border-slate-100 hover:bg-emerald-50/40 transition-colors duration-300 rounded-xl px-3.5">
                            <div class="sm:w-1/3">
                                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Nama Lengkap
                                </p>
                            </div>
                            <div class="sm:w-2/3 mt-1 sm:mt-0">
                                <p class="text-sm font-bold text-slate-800"><?php echo e($user->name); ?></p>
                            </div>
                        </div>

                        <div
                            class="flex flex-col sm:flex-row sm:items-center py-3 hover:bg-emerald-50/40 transition-colors duration-300 rounded-xl px-3.5">
                            <div class="sm:w-1/3">
                                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Email</p>
                            </div>
                            <div class="sm:w-2/3 mt-1 sm:mt-0">
                                <p class="text-sm font-bold text-slate-800"><?php echo e($user->email); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
                style="transition-delay: 0.3s">
                <div
                    class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200/80 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    <div class="flex items-center gap-2.5 mb-5 pb-3.5 border-b border-teal-100">
                        <span class="w-9 h-9 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">lock</span>
                        </span>
                        <h3 class="text-lg font-extrabold text-slate-800">Ganti Password</h3>
                    </div>

                    <form action="<?php echo e(route('profile.change-password')); ?>" method="POST" class="space-y-5">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PUT'); ?>

                        <div class="group">
                            <label
                                class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">Password
                                Lama</label>
                            <input type="password" name="current_password" placeholder="Masukkan password lama"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 text-sm text-slate-800 transition-all duration-300 <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-rose-500 bg-rose-50/40 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="text-xs text-rose-600 font-semibold mt-1 animate-shake"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="group">
                            <label
                                class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">Password
                                Baru</label>
                            <input type="password" name="new_password"
                                placeholder="Masukkan password baru (minimal 6 karakter)"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 text-sm text-slate-800 transition-all duration-300 <?php $__errorArgs = ['new_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-rose-500 bg-rose-50/40 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['new_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="text-xs text-rose-600 font-semibold mt-1 animate-shake"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="group">
                            <label
                                class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">Konfirmasi
                                Password Baru</label>
                            <input type="password" name="new_password_confirmation"
                                placeholder="Konfirmasi password baru"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 text-sm text-slate-800 transition-all duration-300">
                        </div>

                        <button type="submit"
                            class="px-6 py-3 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0b502b] hover:to-emerald-700 text-white font-bold text-sm rounded-xl shadow-xs hover:shadow-lg transition-all duration-300 hover:scale-[1.02] hover:shadow-emerald-700/25 cursor-pointer">
                            <span class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-base">key</span>
                                <span>Ganti Password</span>
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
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

    document.addEventListener('DOMContentLoaded', function () {
        const toast = document.getElementById('success-toast');
        if (toast) {
            setTimeout(function () {
                toast.style.transition = 'all 0.4s ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-20px)';
                setTimeout(function () {
                    toast.remove();
                }, 400);
            }, 4000);
        }
    });
</script>

<style>
    .animate-item {
        transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .translate-y-8 {
        transform: translateY(2rem);
    }

    .-translate-x-8 {
        transform: translateX(-2rem);
    }

    .translate-y-0 {
        transform: translateY(0);
    }

    .translate-x-0 {
        transform: translateX(0);
    }

    .opacity-0 {
        opacity: 0;
    }

    .opacity-100 {
        opacity: 1;
    }

    @keyframes slideDownToast {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-slide-down-toast {
        animation: slideDownToast 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    @keyframes shake {

        0%,
        100% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-5px);
        }

        75% {
            transform: translateX(5px);
        }
    }

    .animate-shake {
        animation: shake 0.3s ease-in-out;
    }

    .hover\:scale-105:hover {
        transform: scale(1.05);
    }

    .hover\:scale-110:hover {
        transform: scale(1.1);
    }
</style>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/profile/index.blade.php ENDPATH**/ ?>
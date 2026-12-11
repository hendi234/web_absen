<?php
/** @var \App\Models\User|null $currentUser */
$currentUser = auth()->user();
$avatarFullUrl = $currentUser && method_exists($currentUser, 'getAvatarUrl')
? $currentUser->getAvatarUrl()
: ($currentUser?->avatar_url ? asset('storage/karyawan/' . $currentUser->avatar_url) : null);

$userInitial = strtoupper(substr($currentUser?->name ?? 'M', 0, 1));
?>

<header
    class="w-full bg-white border-b border-slate-100 px-4 sm:px-6 h-16 flex items-center justify-between shrink-0 z-30">

    
    <div class="flex items-center gap-3 min-w-0">
        <button type="button"
            @click="window.innerWidth < 768 ? (mobileSidebarOpen = !mobileSidebarOpen) : (sidebarOpen = !sidebarOpen)"
            class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 flex items-center justify-center transition cursor-pointer shrink-0"
            aria-label="Toggle Menu">
            <span class="material-symbols-outlined text-[20px]">menu</span>
        </button>

        <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-800 truncate leading-tight">
                <?php echo $__env->yieldContent('title', 'Dashboard Management'); ?>
            </h2>
            <p class="text-[11px] text-slate-400 font-medium hidden sm:block truncate">
                PT Arthur Teknik Indoprima
            </p>
        </div>
    </div>

    
    <div class="flex items-center gap-2.5 shrink-0">

        
        <div x-data="{ notifOpen: false }" class="relative">
            <button type="button" @click="notifOpen = !notifOpen"
                class="w-10 h-10 rounded-full bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 flex items-center justify-center transition relative cursor-pointer"
                aria-label="Notifikasi">
                <span class="material-symbols-outlined text-[21px]">notifications</span>
                <span class="w-2 h-2 rounded-full bg-rose-500 absolute top-2.5 right-2.5 ring-2 ring-white"></span>
            </button>

            <div x-show="notifOpen" @click.away="notifOpen = false" x-transition
                class="absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-xl border border-slate-100 p-3 z-50 text-slate-800"
                style="display: none;">
                <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100">
                    <span class="text-xs font-extrabold text-slate-800">Notifikasi</span>
                    <span
                        class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Terbaru</span>
                </div>
                <div class="py-4 text-center text-xs text-slate-400">
                    Belum ada notifikasi baru.
                </div>
            </div>
        </div>

        
        <div x-data="{ profileOpen: false }" class="relative">
            <button type="button" @click="profileOpen = !profileOpen"
                class="flex items-center gap-2 p-1 rounded-full hover:bg-slate-100 transition focus:outline-none cursor-pointer"
                aria-label="Menu Profil">
                <?php if($avatarFullUrl): ?>
                <div class="w-9 h-9 rounded-full overflow-hidden bg-emerald-100 border border-emerald-200 shrink-0">
                    <img src="<?php echo e($avatarFullUrl); ?>" alt="<?php echo e($currentUser->name ?? 'Profil'); ?>"
                        class="w-full h-full object-cover">
                </div>
                <?php else: ?>
                <div
                    class="w-9 h-9 rounded-full bg-[#0F6A3A] text-white flex items-center justify-center font-extrabold text-xs shrink-0 border border-emerald-700">
                    <?php echo e($userInitial); ?>

                </div>
                <?php endif; ?>
                <span class="hidden sm:inline-block text-xs font-bold text-slate-700 pr-1 max-w-[110px] truncate">
                    <?php echo e($currentUser->name ?? 'Management'); ?>

                </span>
                <span
                    class="material-symbols-outlined text-slate-400 text-base hidden sm:inline-block">expand_more</span>
            </button>

            <div x-show="profileOpen" @click.away="profileOpen = false" x-transition
                class="absolute right-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-50 text-slate-800"
                style="display: none;">
                <?php if(\Illuminate\Support\Facades\Route::has('management.profile')): ?>
                <a href="<?php echo e(route('management.profile')); ?>"
                    class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                    <span class="material-symbols-outlined text-base">person</span>
                    <span>Profil &amp; Akun</span>
                </a>
                <div class="my-1 border-t border-slate-100"></div>
                <?php endif; ?>
                <form method="POST" action="<?php echo e(route('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit"
                        class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition text-left cursor-pointer">
                        <span class="material-symbols-outlined text-base">logout</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>

    </div>
</header><?php /**PATH C:\Users\hi\web_absen\resources\views/components/navbar/management.blade.php ENDPATH**/ ?>
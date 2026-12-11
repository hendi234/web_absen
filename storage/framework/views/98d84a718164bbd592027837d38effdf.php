<?php
$timezone = auth()->user()?->employe?->cabang?->timezone ?? config('app.timezone');
$currentHour = \Carbon\Carbon::now($timezone)->format('H');
$serverTimeIso = \Carbon\Carbon::now($timezone)->toIso8601String();
?>

<div
    class="flex items-center justify-between px-4 md:px-6 py-2.5 md:py-3 bg-white border-b border-slate-200/80 shadow-sm relative min-h-[56px] md:min-h-[64px] w-full">

    
    <div class="flex items-center gap-3 z-10 min-w-0 flex-1">
        <button @click="sidebarOpen = !sidebarOpen"
            class="hidden md:flex p-2 rounded-xl hover:bg-slate-100 transition-all text-slate-600 focus:outline-none shrink-0 border border-slate-200/60 shadow-sm">
            <span class="material-symbols-outlined text-[20px]" x-text="sidebarOpen ? 'menu_open' : 'menu'"></span>
        </button>

        <div class="flex items-center gap-1.5 lg:gap-2 min-w-0 px-2 py-1 md:p-0 rounded-xl">
            <span id="salam-icon" class="material-symbols-outlined text-lg md:text-xl text-emerald-600 shrink-0">
                <?php if($currentHour >= 4 && $currentHour < 10): ?> wb_sunny <?php elseif($currentHour>= 10 && $currentHour < 15): ?>
                        light_mode <?php elseif($currentHour>= 15 && $currentHour < 18): ?> wb_twilight <?php else: ?> bedtime <?php endif; ?>
                            </span>
                            <span id="salam-text"
                                class="text-xs md:text-[13px] font-bold text-slate-700 truncate hidden sm:inline">
                                <?php if($currentHour >= 4 && $currentHour < 10): ?> Selamat Pagi <?php elseif($currentHour>= 10 &&
                                    $currentHour < 15): ?> Selamat Siang <?php elseif($currentHour>= 15 && $currentHour < 18): ?>
                                            Selamat Sore <?php else: ?> Selamat Malam <?php endif; ?> </span>
        </div>
    </div>

    
    <div
        class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center justify-center z-0 pointer-events-none text-center w-auto">
        <div class="font-black text-emerald-700 text-base sm:text-lg md:text-xl tracking-tight leading-none whitespace-nowrap"
            id="clock">
            <?php echo e(\Carbon\Carbon::now($timezone)->format('H:i')); ?>

        </div>
        <div class="text-[8px] sm:text-[9px] md:text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400 mt-0.5 whitespace-nowrap"
            id="date">
            <?php echo e(strtoupper(\Carbon\Carbon::now($timezone)->format('d M Y'))); ?>

        </div>
    </div>

    
    <div class="flex items-center gap-2 lg:gap-3 z-10 flex-1 justify-end min-w-0">
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open"
                class="flex items-center gap-1.5 p-1 rounded-xl transition focus:outline-none hover:bg-slate-100 active:bg-slate-200">
                <?php
                $currentUser = auth()->user();
                $avatarFullUrl = $currentUser && method_exists($currentUser, 'getAvatarUrl') ?
                $currentUser->getAvatarUrl() : ($currentUser->avatar_url ? asset('storage/karyawan/' .
                $currentUser->avatar_url) : null);
                ?>

                <?php if($avatarFullUrl): ?>
                <div
                    class="w-7 h-7 md:w-8 md:h-8 rounded-xl bg-gradient-to-br from-emerald-700 to-green-600 flex items-center justify-center text-white shadow-sm overflow-hidden shrink-0 border border-slate-200">
                    <img src="<?php echo e($avatarFullUrl); ?>" alt="<?php echo e($currentUser->name); ?>" class="w-full h-full object-cover">
                </div>
                <?php else: ?>
                <div
                    class="w-7 h-7 md:w-8 md:h-8 rounded-xl bg-gradient-to-br from-emerald-700 to-green-600 flex items-center justify-center text-white shadow-sm shrink-0 border border-emerald-200/50">
                    <span class="text-xs md:text-[13px] font-black tracking-wider"><?php echo e(strtoupper(substr($currentUser->name, 0, 1))); ?></span>
                </div>
                <?php endif; ?>

                <span
                    class="material-symbols-outlined text-base md:text-[17px] text-slate-400 hidden sm:inline ml-0.5">expand_more</span>
            </button>

            
            <div x-show="open" @click.away="open = false" x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 mt-2 w-44 bg-white rounded-xl shadow-xl border border-slate-200/80 py-1.5 z-50 origin-top-right">

                <a href="<?php echo e(route('profile.index')); ?>"
                    class="flex items-center gap-2.5 px-3.5 py-2 text-xs md:text-[13px] text-slate-700 hover:bg-slate-50 font-medium transition">
                    <span class="material-symbols-outlined text-slate-400 text-base md:text-[18px]">person</span>
                    <span class="truncate">Profile</span>
                </a>

                <hr class="my-1 border-slate-100">
                <form method="POST" action="<?php echo e(route('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs md:text-[13px] text-red-500 hover:bg-red-50 font-semibold transition text-left">
                        <span class="material-symbols-outlined text-base md:text-[18px]">logout</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div><?php /**PATH C:\Users\hi\web_absen\resources\views/components/navbar/karyawan.blade.php ENDPATH**/ ?>
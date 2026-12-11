<?php $__env->startSection('content'); ?>

<?php
$user = $user ?? auth()->user();
$timezone = $user?->employe?->cabang?->timezone ?? ($timezone ?? config('app.timezone'));
$totalHadir = $totalHadirBulanIni ?? 0;
$totalIzin = $totalIzinBulanIni ?? 0;
$izinPending = $totalIzinPending ?? 0;
$totalLembur = $totalLemburBulanIni ?? 0;
$lemburPending = $totalLemburPending ?? 0;
$sisaCuti = $sisaCuti ?? 12;
$tahunAktif = $currentYear ?? (int) \Carbon\Carbon::now($timezone)->year;
$daftarTahun = $availableYears ?? collect([$tahunAktif]);
$periodeBulanText = $periodeBulanLabel ?? \Carbon\Carbon::now($timezone)->locale('id')->translatedFormat('F Y');
$namaBulanText = $namaBulanLabel ?? \Carbon\Carbon::now($timezone)->locale('id')->translatedFormat('F');

$serverTimeIso = \Carbon\Carbon::now($timezone)->toIso8601String();
$menuCutiIzinUrl = $cutiIzinUrl ?? (\Illuminate\Support\Facades\Route::has('shared.time-off.index') ?
route('shared.time-off.index') : route('shared.request.index', ['type' => 'cuti-izin']));
$menuLemburUrl = $lemburUrl ?? (\Illuminate\Support\Facades\Route::has('shared.overtime.index') ?
route('shared.overtime.index') : (\Illuminate\Support\Facades\Route::has('shared.lembur.index') ?
route('shared.lembur.index') : route('shared.request.index', ['type' => 'lembur'])));

$formatDurasiMenit = function ($menit) {
$totalMenit = abs((int) $menit);
$jam = floor($totalMenit / 60);
$sisaMenit = $totalMenit % 60;
return $jam > 0 ? "{$jam}j {$sisaMenit}m" : "{$sisaMenit}m";
};

$statusTerlambatHariIni = ($isTerlambatHariIni ?? false)
|| ((bool) ($todayAbsensi->is_terlambat ?? false))
|| ((int) ($todayAbsensi->menit_terlambat ?? 0) > 0);

$durasiTerlambatHariIni = $formatDurasiMenit(
($menitTerlambatHariIni ?? 0) > 0
? $menitTerlambatHariIni
: ($todayAbsensi->menit_terlambat ?? 0)
);
?>



     <div
    class="md:hidden -mx-4 -mt-4 pb-6 relative bg-slate-50 text-slate-800 overflow-hidden">

    
    <div
        class="bg-[#0F6A3A] text-white rounded-b-[2rem] pt-5 px-4 shadow-lg relative z-10 <?php echo e($shift ? 'pb-6' : 'pb-40'); ?>">

        
        <div class="flex justify-between items-center mb-4">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center p-1 shadow-sm">
                    <img src="<?php echo e(asset('images/LOGO_A.png')); ?>" alt="Logo PT" class="w-full h-full object-contain"
                        loading="eager" fetchpriority="high" decoding="sync" width="32" height="32">
                </div>
                <h1 class="text-[9px] font-bold text-white tracking-wide leading-tight">PT ARTHUR TEKNIK<br>INDOPRIMA
                </h1>
            </div>

            <div class="flex items-center gap-2">
                <div class="text-right">
                    <h2 class="text-[10px] font-bold text-white leading-tight uppercase tracking-wider drop-shadow-sm">
                        <?php echo e(strtoupper(explode(' ', $user->name ?? 'KARYAWAN')[0])); ?>

                    </h2>
                    <p class="text-[9px] text-white/80 font-medium mt-0.5">
                        <?php echo e($user->employe?->position && $user->employe->position !== '-' ? $user->employe->position :
                        'Karyawan'); ?>

                    </p>
                </div>
                <div
                    class="w-10 h-10 rounded-full bg-white/20 border border-white flex items-center justify-center overflow-hidden shadow-md">
                    <?php if($user && $user->avatar_url): ?>
                    <img class="w-full h-full object-cover" src="<?php echo e(asset('storage/karyawan/' . $user->avatar_url)); ?>"
                        alt="<?php echo e($user->name); ?>"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <span class="material-symbols-outlined text-[24px] text-white" style="display: none;">person</span>
                    <?php else: ?>
                    <span class="material-symbols-outlined text-[24px] text-white">person</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        
        <?php if($shift): ?>
        <div class="bg-white rounded-2xl shadow-lg text-center text-slate-800 overflow-hidden">
            <div class="p-5 pb-4">

                
                <div class="flex justify-center gap-2 mb-2">
                    <span
                        class="px-2.5 py-1 bg-emerald-50 text-[#0F6A3A] text-[10px] font-bold rounded-lg border border-emerald-200/80">
                        Shift: <?php echo e($shift->nama_shift); ?> (<?php echo e(\Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')); ?> -
                        <?php echo e(\Carbon\Carbon::parse($shift->jam_pulang)->format('H:i')); ?>)
                    </span>
                </div>

                <?php if($isCrossDay): ?>
                <h3 class="text-[15px] font-bold text-slate-800">Absen Berjalan</h3>
                <p class="text-[12px] text-slate-500 mt-1">Shift Malam</p>
                <?php else: ?>
                <h3 class="text-[15px] font-bold text-slate-800 mb-2">Absen Hari Ini</h3>
                <?php endif; ?>

                
                <?php if($statusMasuk || (isset($todayAbsensi) && $todayAbsensi->absenMasuk)): ?>
                <div class="mb-2">
                    <?php if($isPulangCepatHariIni): ?>
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-lg border border-amber-200 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">warning</span>
                        Pulang Cepat
                    </span>
                    <?php elseif($statusTerlambatHariIni): ?>
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-lg border border-rose-200 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">error</span>
                        Terlambat (<?php echo e($durasiTerlambatHariIni); ?>)
                    </span>
                    <?php elseif(isset($todayAbsensi) && $todayAbsensi->absenKeluar): ?>
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-[#0F6A3A] text-[10px] font-bold rounded-lg border border-emerald-200 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">check_circle</span>
                        Selesai
                    </span>
                    <?php else: ?>
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-[#0F6A3A] text-[10px] font-bold rounded-lg border border-emerald-200 shadow-2xs">
                        <span class="material-symbols-outlined text-[12px]">check_circle</span>
                        Tepat Waktu
                    </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="flex items-center justify-between px-1 mt-4">
                    
                    <div class="flex flex-col items-center w-[42%]">
                        <div
                            class="flex items-center justify-center text-slate-800 font-extrabold text-[18px] mb-3 gap-1">
                            <span class="material-symbols-outlined text-[24px] text-[#0F6A3A]">login</span>
                            <?php if($absenMasukToday): ?>
                            <span
                                class="text-[10px] font-bold text-[#0F6A3A] bg-emerald-100 px-1.5 py-0.5 rounded-md border border-emerald-200 text-center leading-tight">
                                <?php echo e(\Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')); ?>

                                <?php if($isLapangan || $isCrossDay): ?>
                                <br>
                                <span class="text-[8px] font-medium opacity-80"><?php echo e(\Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('d
                                    M')); ?></span>
                                <?php endif; ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <a href="<?php echo e(route('shared.absensi.form-masuk')); ?>"
                            class="bg-[#0F6A3A] hover:bg-[#0c552e] active:scale-95 text-white text-[11px] font-semibold py-2.5 w-full rounded-lg shadow-sm text-center transition-all duration-200 block">
                            Absen Masuk
                        </a>
                    </div>

                    <div class="flex gap-1 mb-5">
                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                    </div>

                    
                    <div class="flex flex-col items-center w-[42%]">
                        <div
                            class="flex items-center justify-center text-slate-800 font-extrabold text-[18px] mb-3 gap-1">
                            <span class="material-symbols-outlined text-[24px] text-teal-700">logout</span>
                            <?php if($absenKeluarToday): ?>
                            <span
                                class="text-[10px] font-bold text-teal-800 bg-teal-100 px-1.5 py-0.5 rounded-md border border-teal-200 text-center leading-tight">
                                <?php echo e(\Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i')); ?>

                                <?php if($isLapangan || $isCrossDay): ?>
                                <br>
                                <span class="text-[8px] font-medium opacity-80"><?php echo e(\Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('d
                                    M')); ?></span>
                                <?php endif; ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <a href="<?php echo e(route('shared.absensi.form-keluar')); ?>"
                            class="bg-teal-700 hover:bg-teal-800 active:scale-95 text-white text-[11px] font-semibold py-2.5 w-full rounded-lg shadow-sm text-center transition-all duration-200 block">
                            Absen Pulang
                        </a>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-center gap-1 text-[10px] text-white bg-[#0F6A3A] py-2.5">
                <span class="material-symbols-outlined text-[14px]">history</span>
                <span>Presensi: <?php echo e($absenDate->translatedFormat('d M Y')); ?> (<?php echo e(\Carbon\Carbon::now($timezone)->format('H:i')); ?>)</span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <div class="px-4 pb-2 relative z-10 <?php echo e($shift ? 'pt-6' : 'pt-0'); ?>">

        
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-4 mb-6 <?php echo e($shift ? '' : '-mt-40'); ?>">
            <div class="flex items-center justify-between mb-4 px-1">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-[#0F6A3A] text-white flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-base">grid_view</span>
                    </div>
                    <h2 class="text-sm font-bold text-slate-800">Menu Utama</h2>
                </div>
                <span class="text-[10px] font-semibold text-slate-400">Akses Cepat</span>
            </div>

            <div class="grid grid-cols-4 gap-y-3.5 gap-x-1.5 text-center">
                <a href="<?php echo e(route('shared.absensi.index')); ?>" class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-emerald-100/90 border border-emerald-200/80 group-active:scale-95 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <circle cx="18" cy="18" r="14" fill="#0F6A3A" />
                            <path d="m12 18.2 4 4 8.5-8.5" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Presensi</span>
                </a>

                <a href="<?php echo e(route('shared.absensi.history')); ?>" class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-lime-100/90 border border-lime-200/80 group-active:scale-95 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <circle cx="18" cy="18" r="14" fill="#65a30d" />
                            <path d="M18 11v7l4.8 2.8" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Riwayat</span>
                </a>

                <a href="<?php echo e($menuCutiIzinUrl); ?>" class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-emerald-100/90 border border-emerald-200/80 group-active:scale-95 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <rect x="6" y="7" width="24" height="23" rx="4.5" fill="#0F6A3A" />
                            <path d="M12.5 4.5v4.5M23.5 4.5v4.5M6 14h24" stroke="#ffffff" stroke-width="2.8"
                                stroke-linecap="round" />
                            <path d="m13 21.5 3 3 7-6.5" stroke="#ffffff" stroke-width="2.8" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Cuti
                        &amp; Izin</span>
                </a>

                <a href="<?php echo e($menuLemburUrl); ?>" class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-amber-100/90 border border-amber-200/80 group-active:scale-95 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <circle cx="18" cy="19.5" r="12" fill="#d97706" />
                            <path d="M18 13v6.5l4.5 2.7" stroke="#ffffff" stroke-width="3" stroke-linecap="round"
                                stroke-linejoin="round" />
                            <path d="M14.5 5h7" stroke="#b45309" stroke-width="3" stroke-linecap="round" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Lembur</span>
                </a>

                <a href="<?php echo e(route('shared.reimbursement.index')); ?>"
                    class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-teal-100/90 border border-teal-200/80 group-active:scale-95 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <rect x="6" y="9.5" width="17" height="20" rx="3.5" fill="#99f6e4" stroke="#0f766e"
                                stroke-width="2.2" />
                            <rect x="12" y="6" width="18" height="20" rx="3.5" fill="#0d9488" />
                            <path d="M16.5 12.5h9M16.5 17.5h6" stroke="#ffffff" stroke-width="2.4"
                                stroke-linecap="round" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Klaim</span>
                </a>

                <a href="<?php echo e(route('shared.kasbon.index')); ?>" class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-amber-100/90 border border-amber-200/80 group-active:scale-95 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <rect x="5" y="9" width="26" height="19" rx="4" fill="#d97706" />
                            <path d="M22.5 16.5h8.5v4.5h-8.5a2.25 2.25 0 0 1 0-4.5Z" fill="#ffffff" />
                            <circle cx="23.5" cy="18.75" r="1.3" fill="#d97706" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Kasbon</span>
                </a>

                <a href="<?php echo e(route('shared.slip-gaji.index')); ?>" class="flex flex-col items-center group py-0.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-emerald-100/90 border border-emerald-200/80 group-active:scale-95 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <rect x="7" y="5.5" width="22" height="25" rx="4" fill="#15803d" />
                            <rect x="11.5" y="11" width="13" height="3" rx="1.2" fill="#ffffff" />
                            <rect x="11.5" y="16.5" width="8" height="3" rx="1.2" fill="#ffffff" />
                            <circle cx="18" cy="24.5" r="2.8" fill="#ffffff" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Slip
                        Gaji</span>
                </a>

                <button type="button" onclick="openKaryawanOtherMenusModal()"
                    class="flex flex-col items-center group py-0.5 min-w-0 cursor-pointer">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center mb-1.5 bg-slate-200/80 border border-slate-300/80 group-active:scale-95 transition-transform">
                        <svg class="w-5 h-5 text-slate-600" viewBox="0 0 28 28" fill="currentColor">
                            <circle cx="8.5" cy="8.5" r="3.6" />
                            <rect x="15.8" y="4.9" width="7.2" height="7.2" rx="2.2" />
                            <rect x="4.9" y="15.8" width="7.2" height="7.2" rx="2.2" />
                            <circle cx="19.5" cy="19.5" r="3.6" />
                        </svg>
                    </div>
                    <span
                        class="text-[10.5px] font-semibold text-slate-700 leading-tight whitespace-nowrap truncate w-full">Menu
                        Lain</span>
                </button>
            </div>
        </div>

        
        <div class="mt-2 w-full min-w-0">
            <div class="flex items-center justify-between gap-3 mb-3 px-1">
                <h2 class="flex min-w-0 items-center gap-1.5 text-sm font-bold text-slate-800">
                    <span class="material-symbols-outlined text-lg text-[#0F6A3A]">campaign</span>
                    <span class="truncate">Kabar &amp; Pengumuman Perusahaan</span>
                </h2>
                <a href="<?php echo e(route('shared.pengumuman.index')); ?>"
                    class="shrink-0 text-xs font-bold text-[#0F6A3A] hover:underline">
                    Lihat Semua &gt;
                </a>
            </div>

            <div class="relative w-full">
                <div id="pengumuman-carousel"
                    class="flex w-full snap-x snap-mandatory gap-3 overflow-x-auto pb-3 scrollbar-hide scroll-smooth">
                    <?php $__empty_1 = true; $__currentLoopData = ($pengumuman ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                    $kategori = strtoupper($item->kategori ?? 'INFO');
                    $warnaBadge = match ($kategori) {
                    'MOTIVASI' => 'bg-amber-600',
                    'PENGUMUMAN' => 'bg-teal-700',
                    default => 'bg-[#0F6A3A]',
                    };
                    $gambarUrl = $item->gambar ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->gambar)
                    : null;
                    ?>

                    <a href="<?php echo e(route('shared.pengumuman.show', $item->id)); ?>"
                        class="group block w-[88vw] sm:w-[400px] shrink-0 snap-center overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-md active:scale-[0.99] transition">
                        <div class="relative h-48 w-full overflow-hidden bg-gradient-to-br from-[#0F6A3A] to-teal-600">
                            <?php if($gambarUrl): ?>
                            <img src="<?php echo e($gambarUrl); ?>" alt="<?php echo e($item->judul); ?>"
                                class="absolute inset-0 h-full w-full object-cover" loading="lazy" decoding="async"
                                onerror="this.style.display='none';">
                            <?php else: ?>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-white">
                                <span class="material-symbols-outlined text-5xl">campaign</span>
                                <span class="mt-2 text-xs font-semibold">Informasi Perusahaan</span>
                            </div>
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-black/20"></div>
                            <div class="absolute left-3 top-3">
                                <span
                                    class="<?php echo e($warnaBadge); ?> inline-flex rounded-md px-2.5 py-1 text-[10px] font-bold tracking-wide text-white shadow">
                                    <?php echo e($kategori); ?>

                                </span>
                            </div>
                            <div class="absolute inset-x-0 bottom-0 p-4">
                                <h3 class="line-clamp-2 text-base font-bold leading-snug text-white drop-shadow"><?php echo e($item->judul); ?></h3>
                                <div class="mt-2 flex items-center gap-1 text-[11px] text-white/90">
                                    <span class="material-symbols-outlined text-sm">calendar_month</span>
                                    <span><?php echo e(($item->tanggal_publikasi ?? $item->created_at)?->translatedFormat('d M Y')
                                        ?? 'Informasi terbaru'); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="p-4">
                            <p class="line-clamp-3 text-xs leading-relaxed text-slate-600"><?php echo e(\Illuminate\Support\Str::limit(strip_tags($item->isi), 160)); ?></p>
                            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                                <span class="text-[11px] text-slate-400">PT Arthur Teknik Indoprima</span>
                                <span class="inline-flex items-center gap-1 text-xs font-bold text-[#0F6A3A]">
                                    Baca selengkapnya <span
                                        class="material-symbols-outlined text-base">arrow_forward</span>
                                </span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div
                        class="w-full rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center shrink-0">
                        <span class="material-symbols-outlined text-4xl text-slate-400">campaign</span>
                        <p class="mt-2 text-sm font-bold text-slate-700">Belum ada pengumuman</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">Informasi terbaru dari perusahaan akan
                            ditampilkan di sini.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if(isset($pengumuman) && count($pengumuman) > 1): ?>
                <div class="flex justify-center gap-1.5 mt-2" id="pengumuman-dots">
                    <?php $__currentLoopData = $pengumuman; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <button type="button"
                        class="h-1.5 rounded-full transition-all duration-300 <?php echo e($index === 0 ? 'w-4 bg-[#0F6A3A]' : 'w-1.5 bg-slate-300'); ?>"
                        data-index="<?php echo e($index); ?>"></button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    
    <div id="karyawanOtherMenusModal"
        class="fixed inset-0 z-[70] hidden flex-col bg-gradient-to-b from-emerald-50/95 via-slate-50 to-slate-100 text-slate-800 overflow-y-auto">
        
        <div class="sticky top-0 z-10 flex items-center justify-between bg-[#0F6A3A] text-white px-4 py-3.5 shadow-md">
            <button type="button" onclick="closeKaryawanOtherMenusModal()"
                class="inline-flex items-center gap-1.5 text-sm font-bold text-white hover:text-emerald-100 active:scale-95 transition py-1 pr-2 cursor-pointer">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
                <span>Kembali</span>
            </button>

            <h3 class="text-sm font-extrabold tracking-wide">Menu Lainnya</h3>

            <button type="button" onclick="closeKaryawanOtherMenusModal()"
                class="inline-flex items-center gap-1 text-xs font-bold text-white hover:bg-white/25 bg-white/15 border border-white/25 px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                <span>Tutup</span>
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        
        <div class="p-4 pb-10 space-y-4">
            <div class="bg-white/95 backdrop-blur-xs rounded-3xl border border-emerald-100/90 shadow-sm p-4">
                <div class="flex items-center justify-between mb-4 px-0.5">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-emerald-100 text-[#0F6A3A] flex items-center justify-center">
                            <span class="material-symbols-outlined text-base">apps</span>
                        </div>
                        <span class="text-xs font-extrabold text-slate-700">Fitur Tambahan Karyawan</span>
                    </div>
                    <span
                        class="text-[10px] font-semibold text-[#0F6A3A] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200/80">
                        PT Arthur Teknik
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-y-4 gap-x-2 text-center">
                    <a href="<?php echo e(route('profile.index')); ?>" class="flex flex-col items-center py-1 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 text-[#0F6A3A] flex items-center justify-center mb-1.5 group-active:scale-95 transition">
                            <span class="material-symbols-outlined text-2xl">person</span>
                        </div>
                        <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Profil</span>
                    </a>

                    <a href="<?php echo e(route('shared.kalender.index')); ?>" class="flex flex-col items-center py-1 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-teal-50 border border-teal-100 text-teal-700 flex items-center justify-center mb-1.5 group-active:scale-95 transition">
                            <span class="material-symbols-outlined text-2xl">calendar_month</span>
                        </div>
                        <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Kalender</span>
                    </a>

                    <a href="<?php echo e(route('shared.pengumuman.index')); ?>" class="flex flex-col items-center py-1 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 text-amber-700 flex items-center justify-center mb-1.5 group-active:scale-95 transition">
                            <span class="material-symbols-outlined text-2xl">campaign</span>
                        </div>
                        <span class="text-[10.5px] font-semibold text-slate-700 leading-tight">Pengumuman</span>
                    </a>
                </div>
            </div>

            <button type="button" onclick="closeKaryawanOtherMenusModal()"
                class="w-full py-3 rounded-2xl bg-white border border-emerald-200/80 text-[#0F6A3A] text-xs font-bold shadow-2xs hover:bg-emerald-50 active:scale-[0.99] transition flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Kembali ke Dashboard</span>
            </button>
        </div>
    </div>
    </div>


    
    
    
    <div class="hidden md:block pb-10 text-slate-800">
        <div class="space-y-6">

            
            <?php if($user->employe && !$user->employe->face_descriptor): ?>
            <div
                class="p-5 rounded-2xl bg-rose-50 border border-rose-200 flex flex-row items-center justify-between gap-4 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-rose-100 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-rose-600 text-2xl">warning</span>
                    </div>
                    <div>
                        <p class="font-bold text-base text-rose-900">Registrasi Wajah Diperlukan!</p>
                        <p class="text-sm text-rose-700 mt-0.5">Wajah Anda belum terdaftar. Anda tidak akan bisa
                            melakukan absensi sebelum mendaftarkan wajah.</p>
                    </div>
                </div>
                <a href="<?php echo e(route('profile.register-face')); ?>"
                    class="px-6 py-2.5 bg-rose-600 text-white text-sm font-bold rounded-xl hover:bg-rose-700 transition shadow-sm whitespace-nowrap shrink-0">
                    Daftarkan Wajah
                </a>
            </div>
            <?php endif; ?>

            
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex items-center justify-between flex-wrap gap-4">
                <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
                </div>
                <div
                    class="pointer-events-none absolute right-36 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
                </div>

                <div class="relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                            Selamat Datang, <?php echo e($user->name ?? 'Karyawan'); ?> 👋
                        </h1>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-50 border border-white/20">
                            Dashboard Karyawan
                        </span>
                    </div>
                    <p class="text-xs lg:text-sm text-emerald-50/90 mt-1.5">
                        <span id="live-date-d"></span>
                    </p>

                    <?php if($shift): ?>
                    <div
                        class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 bg-white/15 backdrop-blur-xs border border-white/20 text-white rounded-xl text-xs font-semibold">
                        <span class="material-symbols-outlined text-sm">schedule</span>
                        Shift Anda: <?php echo e($shift->nama_shift); ?> (<?php echo e(\Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')); ?> - <?php echo e(\Carbon\Carbon::parse($shift->jam_pulang)->format('H:i')); ?>)
                    </div>
                    <?php endif; ?>
                </div>

                <div class="relative z-10 flex items-center gap-2.5 shrink-0">
                    <a href="<?php echo e($menuCutiIzinUrl); ?>"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white text-[#0F6A3A] hover:bg-emerald-50 text-xs lg:text-sm font-extrabold rounded-xl shadow-sm transition">
                        <span class="material-symbols-outlined text-[18px]">event_note</span>
                        <span>Cuti &amp; Izin</span>
                    </a>
                    <a href="<?php echo e(route('shared.absensi.history')); ?>"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white text-xs lg:text-sm font-bold rounded-xl border border-white/20 transition">
                        <span class="material-symbols-outlined text-[18px]">history</span>
                        <span>Riwayat Absen</span>
                    </a>
                </div>
            </div>

            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 lg:gap-5">
                <a href="<?php echo e(route('shared.absensi.form-masuk')); ?>"
                    class="group rounded-2xl bg-gradient-to-br from-[#0F6A3A] to-emerald-700 text-white p-5 shadow-md hover:shadow-lg hover:scale-[1.01] active:scale-[0.99] transition-all duration-200 block relative overflow-hidden">
                    <div class="absolute inset-0 bg-white/5 opacity-0 group-hover:opacity-100 transition-opacity">
                    </div>
                    <div class="flex items-start justify-between relative z-10">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-100">Absen Masuk</p>
                            <p class="text-2xl lg:text-3xl font-black mt-1">Klik Disini</p>
                            <?php if($shift): ?>
                            <?php if($statusMasuk || (isset($todayAbsensi) && $todayAbsensi->absenMasuk)): ?>
                            <?php if($statusTerlambatHariIni): ?>
                            <p class="text-[11px] font-bold text-amber-200 mt-1.5 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">error</span>
                                Terlambat <?php echo e($durasiTerlambatHariIni); ?>

                            </p>
                            <?php else: ?>
                            <p class="text-[11px] font-bold text-emerald-200 mt-1.5 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                Tepat Waktu
                            </p>
                            <?php endif; ?>
                            <?php else: ?>
                            <p class="text-[11px] text-emerald-100/90 mt-1.5">Belum absen masuk</p>
                            <?php endif; ?>
                            <?php else: ?>
                            <?php if($statusMasuk || (isset($todayAbsensi) && $todayAbsensi->absenMasuk)): ?>
                            <p class="text-[11px] font-bold text-emerald-200 mt-1.5 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                Sudah Absen
                            </p>
                            <?php else: ?>
                            <p class="text-[11px] text-emerald-100/90 mt-1.5">Belum absen masuk</p>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            <?php if($absenMasukToday): ?>
                            <span
                                class="text-[10px] font-bold text-white bg-black/25 px-2 py-1 rounded-md backdrop-blur-xs text-center leading-tight">
                                <?php echo e(\Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')); ?>

                                <?php if($isLapangan || $isCrossDay): ?>
                                <br>
                                <span class="text-[8px] font-medium opacity-90"><?php echo e(\Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('d
                                    M')); ?></span>
                                <?php endif; ?>
                            </span>
                            <?php endif; ?>
                            <div
                                class="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0 group-hover:bg-white/25 transition-colors">
                                <span class="material-symbols-outlined text-lg">login</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 text-[11px] mt-3.5 text-emerald-50 font-medium relative z-10">
                        <span class="material-symbols-outlined text-xs"><?php echo e($statusMasuk ? 'check_circle' : 'schedule'); ?></span>
                        <span><?php echo e($statusMasuk ? 'Sudah absen (' . $clockIn . ')' : 'Belum absen'); ?></span>
                    </div>
                </a>

                <a href="<?php echo e(route('shared.absensi.form-keluar')); ?>"
                    class="group rounded-2xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white p-5 shadow-md hover:shadow-lg hover:scale-[1.01] active:scale-[0.99] transition-all duration-200 block relative overflow-hidden">
                    <div class="absolute inset-0 bg-white/5 opacity-0 group-hover:opacity-100 transition-opacity">
                    </div>
                    <div class="flex items-start justify-between relative z-10">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-teal-100">Absen Pulang</p>
                            <p class="text-2xl lg:text-3xl font-black mt-1">Klik Disini</p>
                            <p class="text-[11px] text-teal-50/90 mt-1.5"><?php echo e($statusPulang ? 'Sudah absen (' . $clockOut
                                . ')'
                                : 'Belum absen pulang'); ?></p>

                            <?php if($isPulangCepatHariIni): ?>
                            <p class="text-[11px] font-bold text-amber-200 mt-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">warning</span>
                                Pulang Cepat
                            </p>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            <?php if($absenKeluarToday): ?>
                            <span
                                class="text-[10px] font-bold text-white bg-black/25 px-2 py-1 rounded-md backdrop-blur-xs text-center leading-tight">
                                <?php echo e(\Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i')); ?>

                                <?php if($isLapangan || $isCrossDay): ?>
                                <br>
                                <span class="text-[8px] font-medium opacity-90"><?php echo e(\Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('d
                                    M')); ?></span>
                                <?php endif; ?>
                            </span>
                            <?php endif; ?>
                            <div
                                class="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0 group-hover:bg-white/25 transition-colors">
                                <span class="material-symbols-outlined text-lg">logout</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 text-[11px] mt-3.5 text-teal-50 font-medium relative z-10">
                        <span class="material-symbols-outlined text-xs"><?php echo e($statusPulang ? 'check_circle' : 'schedule'); ?></span>
                        <span><?php echo e($statusPulang ? 'Sudah pulang' : 'Belum selesai'); ?></span>
                    </div>
                </a>

                <div
                    class="rounded-2xl bg-gradient-to-br from-emerald-50 via-white to-teal-50 border border-emerald-200/90 text-slate-800 p-5 shadow-sm sm:col-span-2 lg:col-span-1 flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[#0F6A3A]">Hadir Bulan Ini</p>
                            <p class="text-2xl lg:text-3xl font-black text-[#0F6A3A] mt-1"><?php echo e($totalHadir); ?> <span
                                    class="text-sm font-bold text-slate-600">Hari</span></p>
                            <p class="text-[11px] text-slate-600 mt-1.5">Total kehadiran (<?php echo e($periodeBulanText); ?>)</p>
                        </div>
                        <div
                            class="w-10 h-10 rounded-xl bg-emerald-100 text-[#0F6A3A] border border-emerald-200/80 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">event_available</span>
                        </div>
                    </div>
                    <div
                        class="mt-3.5 pt-2.5 border-t border-emerald-100 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500 font-medium">Periode Aktif</span>
                        <span class="font-bold text-[#0F6A3A]"><?php echo e($periodeBulanText); ?></span>
                    </div>
                </div>
            </div>

            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-emerald-100/90 hover:border-emerald-200 hover:shadow-md flex items-center gap-4 transition-all duration-300">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#0F6A3A] to-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">event_available</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Hadir Bulan Ini</p>
                        <p class="text-xl font-black text-slate-800 mt-0.5"><?php echo e($totalHadir); ?> Hari</p>
                        <p class="text-[11px] text-slate-400 mt-1">Total kehadiran (<?php echo e($periodeBulanText); ?>)</p>
                    </div>
                </div>

                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-amber-100/90 hover:border-amber-200 hover:shadow-md flex items-center gap-4 transition-all duration-300">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">assignment_late</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Izin Bulan Ini</p>
                        <p class="text-xl font-black text-slate-800 mt-0.5"><?php echo e($totalIzin); ?></p>
                        <p class="text-[11px] text-slate-400 mt-1"><?php echo e($izinPending > 0 ? $izinPending . ' pending' :
                            $namaBulanText); ?></p>
                    </div>
                </div>

                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-teal-100/90 hover:border-teal-200 hover:shadow-md flex items-center gap-4 transition-all duration-300">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">timer</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Lembur Bulan Ini</p>
                        <p class="text-xl font-black text-slate-800 mt-0.5"><?php echo e($totalLembur); ?></p>
                        <p class="text-[11px] text-slate-400 mt-1"><?php echo e($lemburPending > 0 ? $lemburPending . ' pending'
                            : $namaBulanText); ?></p>
                    </div>
                </div>

                <div
                    class="rounded-2xl bg-white p-5 shadow-sm border border-indigo-100/90 hover:border-indigo-200 hover:shadow-md flex items-center gap-4 transition-all duration-300">
                    <div
                        class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">beach_access</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Sisa Cuti</p>
                        <p class="text-xl font-black text-indigo-700 mt-0.5"><?php echo e($sisaCuti); ?> Hari</p>
                        <p class="text-[11px] text-slate-400 mt-1">Tahun <?php echo e($tahunAktif); ?></p>
                    </div>
                </div>
            </div>

            
            <div class="grid grid-cols-1 gap-5">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div
                        class="px-5 py-4 border-b border-emerald-100 bg-gradient-to-r from-emerald-50/70 via-slate-50/50 to-white flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#0F6A3A] to-emerald-600 text-white flex items-center justify-center shadow-2xs">
                                <span class="material-symbols-outlined text-[18px]">schedule</span>
                            </span>
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-800 leading-tight">Presensi Terbaru</h3>
                                <p class="text-[11px] text-slate-500">Rekap kehadiran &amp; status cuti/izin terbaru</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <select id="presensiYearFilter"
                                class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl px-3 py-1.5 focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 cursor-pointer">
                                <?php $__currentLoopData = $daftarTahun; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $yr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($yr); ?>" <?php echo e((int) $yr===(int) $tahunAktif ? 'selected' : ''); ?>><?php echo e($yr); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <div class="relative">
                                <input type="text" id="presensiSearchInput" placeholder="Cari tanggal / status..."
                                    class="text-xs bg-white border border-slate-200 rounded-xl pl-3 pr-7 py-1.5 focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 w-48">
                                <span
                                    class="material-symbols-outlined text-[16px] text-slate-400 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr
                                        class="text-left text-slate-500 font-bold border-b border-slate-200/80 uppercase tracking-wider text-[11px] bg-slate-50/70">
                                        <th class="py-2.5 px-3">No</th>
                                        <th class="py-2.5 px-3">Nama Pegawai</th>
                                        <th class="py-2.5 px-3">Tanggal</th>
                                        <th class="py-2.5 px-3">Jam Masuk</th>
                                        <th class="py-2.5 px-3">Jam Pulang</th>
                                        <th class="py-2.5 px-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="presensiTerbaruBody" class="divide-y divide-slate-100">
                                    <?php if(isset($historyAbsensi) && count($historyAbsensi) > 0): ?>
                                    <?php $__currentLoopData = $historyAbsensi; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $absen): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                    $rowTerlambat = (bool) ($absen->is_terlambat ?? false) || ((int)
                                    ($absen->menit_terlambat ?? 0) > 0);
                                    $rowPulangCepat = (bool) ($absen->is_pulang_cepat ?? false) || ((int)
                                    ($absen->menit_pulang_cepat ?? 0) > 0);
                                    $leaveLabel = $absen->leave_label ?? null;
                                    $leaveKind = $absen->leave_type_kind ?? 'cuti';
                                    $leaveFullName = $absen->leave_full_name ?? $leaveLabel;
                                    $isTodayRow = (bool) ($absen->is_today ?? false);
                                    $rowDateCarbon = \Carbon\Carbon::parse($absen->tanggal)->timezone($timezone);
                                    $rowYear = $rowDateCarbon->year;

                                    if ($absen->absenMasuk && $absen->absenKeluar) {
                                    $statusText = 'Selesai';
                                    } elseif ($absen->absenMasuk && !$absen->absenKeluar) {
                                    $statusText = 'Belum Pulang';
                                    } elseif ($leaveLabel) {
                                    $statusText = $leaveLabel . ' ' . $leaveFullName;
                                    } elseif ($isTodayRow) {
                                    $statusText = 'Belum Absen';
                                    } else {
                                    $statusText = '-';
                                    }
                                    ?>
                                    <tr data-year="<?php echo e($rowYear); ?>"
                                        data-search="<?php echo e(strtolower(($user->name ?? '') . ' ' . $rowDateCarbon->format('d-m-Y') . ' ' . $statusText)); ?>"
                                        class="<?php echo e($isTodayRow ? 'bg-emerald-50/45 hover:bg-emerald-50/80' : 'hover:bg-emerald-50/30'); ?> transition">
                                        <td class="py-2.5 px-3 text-slate-500 font-semibold"><?php echo e($index + 1); ?></td>
                                        <td class="py-2.5 px-3 font-bold text-slate-700"><?php echo e($user->name); ?></td>
                                        <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap">
                                            <?php echo e($rowDateCarbon->format('d-m-Y')); ?>

                                            <?php if($isTodayRow): ?>
                                            <span
                                                class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold bg-emerald-600 text-white">Hari
                                                Ini</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap">
                                            <?php echo e($absen->absenMasuk?->time_attendance ?
                                            \Carbon\Carbon::parse($absen->absenMasuk->time_attendance)->timezone($timezone)->format('H:i')
                                            :
                                            '--:--'); ?>


                                            <?php if($rowTerlambat): ?>
                                            <span class="block text-[9px] text-rose-600 font-bold">TL (<?php echo e($formatDurasiMenit($absen->menit_terlambat)); ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600 font-semibold whitespace-nowrap">
                                            <?php echo e($absen->absenKeluar?->time_attendance ?
                                            \Carbon\Carbon::parse($absen->absenKeluar->time_attendance)->timezone($timezone)->format('H:i')
                                            :
                                            '--:--'); ?>

                                            <?php if($rowPulangCepat): ?>
                                            <span class="block text-[9px] text-amber-600 font-bold">PC (<?php echo e($formatDurasiMenit($absen->menit_pulang_cepat)); ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <?php if($absen->absenMasuk && $absen->absenKeluar): ?>
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-[#0F6A3A]">Selesai</span>
                                            <?php elseif($absen->absenMasuk && !$absen->absenKeluar): ?>
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum
                                                Pulang</span>
                                            <?php elseif($leaveLabel): ?>
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold <?php echo e($leaveKind === 'izin' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-2xs' : 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-2xs'); ?>"
                                                title="<?php echo e($leaveFullName); ?>"><?php echo e($leaveLabel); ?></span>
                                            <?php elseif($isTodayRow): ?>
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80">Belum
                                                Absen</span>
                                            <?php else: ?>
                                            <span
                                                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    <tr id="presensiEmptyFilterRow" class="hidden">
                                        <td colspan="6" class="py-5 text-center text-slate-400 italic">Tidak ada data
                                            presensi
                                            yang cocok dengan filter</td>
                                    </tr>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="py-5 text-center text-slate-400 italic">Belum ada data
                                            presensi</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div
                            class="flex items-center justify-between mt-4 pt-4 border-t border-slate-100 flex-wrap gap-2">
                            <p class="text-[11px] text-slate-500 font-medium" id="presensiInfoText">Menampilkan data
                                presensi Anda</p>
                            <a href="<?php echo e(route('shared.absensi.history')); ?>"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-[11px] font-bold bg-emerald-50 text-[#0F6A3A] hover:bg-emerald-100 transition">
                                <span>Lihat Riwayat Lengkap</span>
                                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <script>
        const branchTimezone = '<?php echo e($timezone); ?>';
        let serverBaseTime = new Date('<?php echo e($serverTimeIso); ?>').getTime();
        let clientBaseTime = new Date().getTime();
        const timeOffset = clientBaseTime - serverBaseTime;

        window.openKaryawanOtherMenusModal = function () {
            const modal = document.getElementById('karyawanOtherMenusModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        };

        window.closeKaryawanOtherMenusModal = function () {
            const modal = document.getElementById('karyawanOtherMenusModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        };

        function updateClock() {
            const now = new Date(new Date().getTime() - timeOffset);
            const dateStr = now.toLocaleDateString('id-ID', {
                timeZone: branchTimezone,
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            const dDate = document.getElementById('live-date-d');
            if (dDate) dDate.textContent = dateStr;
        }
        updateClock();
        setInterval(updateClock, 1000);

        document.addEventListener('DOMContentLoaded', function () {
            const yearSelect = document.getElementById('presensiYearFilter');
            const searchInput = document.getElementById('presensiSearchInput');
            const tbody = document.getElementById('presensiTerbaruBody');
            const emptyRow = document.getElementById('presensiEmptyFilterRow');
            const infoText = document.getElementById('presensiInfoText');

            if (tbody) {
                const dataRows = Array.from(tbody.querySelectorAll('tr[data-year]'));
                const filterPresensiTable = () => {
                    const selectedYear = yearSelect ? yearSelect.value : '';
                    const keyword = searchInput ? searchInput.value.trim().toLowerCase() : '';
                    let visibleCount = 0;

                    dataRows.forEach((row) => {
                        const rowYear = row.getAttribute('data-year') || '';
                        const rowSearch = row.getAttribute('data-search') || '';
                        const matchYear = !selectedYear || rowYear === selectedYear;
                        const matchSearch = !keyword || rowSearch.includes(keyword);
                        const isVisible = matchYear && matchSearch;

                        row.classList.toggle('hidden', !isVisible);
                        if (isVisible) {
                            visibleCount += 1;
                            const noCell = row.querySelector('td:first-child');
                            if (noCell) noCell.textContent = visibleCount;
                        }
                    });

                    if (emptyRow) emptyRow.classList.toggle('hidden', visibleCount > 0);
                    if (infoText) {
                        infoText.textContent = `Menampilkan ${visibleCount} data presensi terbaru`;
                    }
                };

                if (yearSelect) yearSelect.addEventListener('change', filterPresensiTable);
                if (searchInput) searchInput.addEventListener('input', filterPresensiTable);
                filterPresensiTable();
            }

            const carousel = document.getElementById('pengumuman-carousel');
            const dotsContainer = document.getElementById('pengumuman-dots');

            if (carousel && dotsContainer) {
                const dots = dotsContainer.querySelectorAll('button');
                const gap = 12;
                let autoSlideInterval;
                let isPaused = false;

                const updateDots = () => {
                    const scrollPosition = carousel.scrollLeft;
                    const itemWidth = carousel.firstElementChild.offsetWidth + gap;
                    const activeIndex = Math.round(scrollPosition / itemWidth);

                    dots.forEach((dot, index) => {
                        if (index === activeIndex) {
                            dot.className = 'h-1.5 rounded-full transition-all duration-300 w-4 bg-[#0F6A3A]';
                        } else {
                            dot.className = 'h-1.5 rounded-full transition-all duration-300 w-1.5 bg-slate-300';
                        }
                    });
                };

                carousel.addEventListener('scroll', updateDots);

                dots.forEach((dot, index) => {
                    dot.addEventListener('click', () => {
                        const itemWidth = carousel.firstElementChild.offsetWidth + gap;
                        carousel.scrollTo({
                            left: index * itemWidth,
                            behavior: 'smooth'
                        });
                    });
                });

                const slideNext = () => {
                    if (isPaused) return;
                    let currentIndex = Math.round(carousel.scrollLeft / (carousel.firstElementChild.offsetWidth + gap));
                    let nextIndex = currentIndex + 1;
                    if (nextIndex >= dots.length) nextIndex = 0;

                    carousel.scrollTo({
                        left: nextIndex * (carousel.firstElementChild.offsetWidth + gap),
                        behavior: 'smooth'
                    });
                };

                if (dots.length > 1) {
                    autoSlideInterval = setInterval(slideNext, 4000);
                    const pauseAutoSlide = () => {
                        isPaused = true;
                        clearInterval(autoSlideInterval);
                    };
                    const resumeAutoSlide = () => {
                        isPaused = false;
                        clearInterval(autoSlideInterval);
                        autoSlideInterval = setInterval(slideNext, 4000);
                    };
                    carousel.addEventListener('touchstart', pauseAutoSlide, { passive: true });
                    carousel.addEventListener('mousedown', pauseAutoSlide);
                    carousel.addEventListener('touchend', () => setTimeout(resumeAutoSlide, 3000));
                    carousel.addEventListener('mouseup', () => setTimeout(resumeAutoSlide, 3000));
                    carousel.addEventListener('mouseleave', () => setTimeout(resumeAutoSlide, 3000));
                }
            }
        });
    </script>

    <style>
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }

        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

    <?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/karyawan/dashboard.blade.php ENDPATH**/ ?>
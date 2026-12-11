

<?php $__env->startSection('content'); ?>
<div
    class="min-h-screen relative overflow-x-hidden bg-slate-50 -mx-4 -mt-4 pb-28 sm:mx-0 sm:mt-0 sm:bg-gradient-to-br sm:from-slate-50 sm:via-emerald-50/40 sm:to-teal-50/40 sm:px-6 sm:pt-6 md:pb-10 lg:px-8 text-slate-800">

    
    <div
        class="hidden sm:block absolute top-0 left-0 w-full h-96 bg-gradient-to-b from-emerald-100/50 to-transparent -z-10">
    </div>
    <div class="hidden sm:block absolute -top-24 -right-24 w-96 h-96 bg-emerald-200/40 rounded-full blur-3xl -z-10">
    </div>
    <div class="hidden sm:block absolute top-1/3 -left-24 w-72 h-72 bg-teal-200/40 rounded-full blur-3xl -z-10"></div>

    <?php
    $kategori = strtoupper($pengumuman->kategori ?? 'INFO');

    $tema = match ($kategori) {
    'MOTIVASI' => [
    'gradient' => 'from-violet-600 to-indigo-700',
    'badge' => 'bg-violet-100 text-violet-800',
    'icon' => 'lightbulb',
    ],
    'INFO' => [
    'gradient' => 'from-orange-400 to-rose-500',
    'badge' => 'bg-orange-100 text-orange-800',
    'icon' => 'info',
    ],
    default => [
    'gradient' => 'from-[#0F6A3A] to-teal-700',
    'badge' => 'bg-emerald-100 text-emerald-800',
    'icon' => 'campaign',
    ],
    };

    $tanggal = $pengumuman->tanggal_publikasi ?? $pengumuman->created_at;

    $gambarUrl = $pengumuman->gambar
    ? \Illuminate\Support\Facades\Storage::disk('public')->url($pengumuman->gambar)
    : null;

    $backUrl = \Illuminate\Support\Facades\Route::has('shared.pengumuman.index')
    ? route('shared.pengumuman.index')
    : url()->previous();

    $videoEmbedUrl = null;
    $adaVideo = filled($pengumuman->link_video);
    $adaPdf = filled($pengumuman->file_pdf);

    if ($adaVideo) {
    $url = trim($pengumuman->link_video);

    if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i',
    $url, $m)) {
    $videoEmbedUrl = 'https://www.youtube.com/embed/' . $m[1];
    } elseif (preg_match('~drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:.*&)?id=)([A-Za-z0-9_-]+)~i', $url, $m)) {
    $videoEmbedUrl = 'https://drive.google.com/file/d/' . $m[1] . '/preview';
    } elseif (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $url, $m)) {
    $videoEmbedUrl = 'https://player.vimeo.com/video/' . $m[1];
    }
    }
    ?>

     <div
        class="sm:hidden bg-[#0F6A3A] text-white rounded-b-[2rem] pt-5 pb-6 px-4 shadow-md mb-4">
        <div class="flex items-center justify-between gap-2">
            <a href="<?php echo e($backUrl); ?>"
                class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center transition active:scale-95 shrink-0"
                aria-label="Kembali">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>

            <div class="text-center min-w-0">
                <h1 class="text-base font-extrabold tracking-tight truncate">Detail Pengumuman</h1>
                <p class="text-[11px] text-emerald-100/90 font-medium truncate">
                    <?php echo e($kategori); ?>

                </p>
            </div>

            <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl"><?php echo e($tema['icon']); ?></span>
            </div>
        </div>
</div>


<div class="relative z-10 max-w-6xl mx-auto w-full px-4 sm:px-0">

    
    <div class="hidden sm:block mb-6 sm:mb-8">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div
                class="inline-flex items-center gap-2 rounded-full bg-white/80 px-4 py-2 text-xs font-medium text-slate-500 border border-slate-200/70 shadow-2xs">
                <span class="material-symbols-outlined text-base">home</span>
                <span>Beranda</span>
                <span class="material-symbols-outlined text-base">chevron_right</span>
                <a href="<?php echo e($backUrl); ?>" class="hover:text-emerald-700 transition">Pengumuman</a>
                <span class="material-symbols-outlined text-base">chevron_right</span>
                <span class="max-w-[150px] truncate text-emerald-700 font-bold">
                    Detail
                </span>
            </div>

            <a href="<?php echo e($backUrl); ?>"
                class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-bold text-slate-700 border border-slate-200 hover:border-emerald-300 hover:text-emerald-700 transition shadow-2xs">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Kembali ke Daftar</span>
            </a>
        </div>

        <div class="mt-5 sm:mt-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">
                Detail Pengumuman
            </h1>
            <p class="mt-2 sm:mt-3 text-sm leading-relaxed text-slate-500 max-w-2xl">
                Baca informasi dan pengumuman resmi dari perusahaan.
            </p>
        </div>
    </div>

    
    <article
        class="mx-auto max-w-5xl w-full overflow-hidden rounded-2xl sm:rounded-[2.5rem] border border-slate-100 sm:border-white/60 bg-white sm:bg-white/90 shadow-sm sm:shadow-2xl sm:shadow-emerald-900/5">

        
        <div class="relative h-48 sm:h-auto sm:min-h-[360px] overflow-hidden bg-gradient-to-br <?php echo e($tema['gradient']); ?>">

            <div id="coverFallback" class="absolute inset-0 flex flex-col items-center justify-center text-white">
                <span class="material-symbols-outlined text-5xl sm:text-8xl text-white/40 drop-shadow-lg">
                    <?php echo e($tema['icon']); ?>

                </span>
                <p class="mt-3 text-xs sm:text-sm font-bold tracking-widest text-white/80 uppercase">
                    <?php echo e($kategori); ?>

                </p>
            </div>

            <?php if($gambarUrl): ?>
            <img id="coverPengumuman" src="<?php echo e($gambarUrl); ?>" alt="<?php echo e($pengumuman->judul); ?>"
                class="absolute inset-0 z-[1] h-full w-full object-cover"
                onload="document.getElementById('coverFallback').style.display='none';"
                onerror="this.style.display='none';">
            <?php endif; ?>
        </div>

        
        <div class="p-4 sm:p-10 lg:p-12 w-full">

            <div class="mx-auto max-w-3xl w-full">

                
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 mb-3">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] sm:text-[11px] font-extrabold text-slate-700 border border-slate-200">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <?php echo e($kategori); ?>

                    </span>

                    <?php if($adaVideo): ?>
                    <span
                        class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-[10px] sm:text-[11px] font-extrabold text-red-600 border border-red-100">
                        <span class="material-symbols-outlined text-xs sm:text-sm">smart_display</span>
                        Ada Video
                    </span>
                    <?php endif; ?>

                    <?php if($adaPdf): ?>
                    <span
                        class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 text-[10px] sm:text-[11px] font-extrabold text-blue-600 border border-blue-100">
                        <span class="material-symbols-outlined text-xs sm:text-sm">picture_as_pdf</span>
                        Ada PDF
                    </span>
                    <?php endif; ?>
                </div>

                <p class="flex items-center gap-1 text-[11px] sm:text-xs font-semibold text-slate-400 mb-3 sm:mb-5">
                    <span class="material-symbols-outlined text-sm sm:text-base">calendar_month</span>
                    <span><?php echo e($tanggal?->translatedFormat('l, d F Y, H:i') ?? 'Tanggal belum tersedia'); ?></span>
                </p>

                <h2
                    class="text-lg sm:text-3xl lg:text-4xl font-extrabold leading-snug sm:leading-tight tracking-tight text-slate-900">
                    <?php echo e($pengumuman->judul); ?>

                </h2>

                
                <div
                    class="mt-4 sm:mt-6 flex items-center justify-between gap-3 rounded-2xl bg-slate-50 p-3 sm:p-4 border border-slate-100">
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="flex h-10 w-10 sm:h-12 sm:w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-[#0F6A3A]">
                            <span class="material-symbols-outlined text-xl sm:text-2xl">campaign</span>
                        </div>

                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-slate-800 truncate">
                                PT Arthur Teknik Indoprima
                            </p>
                            <p class="mt-0.5 text-[11px] sm:text-xs text-slate-500 truncate">
                                Pengumuman untuk karyawan
                            </p>
                        </div>
                    </div>

                    <span
                        class="hidden sm:inline-block rounded-full px-4 py-1.5 text-xs font-bold shrink-0 <?php echo e($tema['badge']); ?>">
                        <?php echo e($kategori); ?>

                    </span>
                </div>

                
                <?php if($adaVideo): ?>
                <div class="mt-6 sm:mt-8 w-full overflow-hidden">
                    <div class="mb-3 sm:mb-4 flex items-center gap-3 w-full">
                        <div
                            class="flex h-9 w-9 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                            <span class="material-symbols-outlined text-xl sm:text-2xl">smart_display</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-bold text-slate-800">Video Pengumuman</h3>
                            <p class="text-[11px] sm:text-xs text-slate-500">Tonton video yang dilampirkan pada
                                pengumuman ini.</p>
                        </div>
                    </div>

                    <?php if($videoEmbedUrl): ?>
                    <div
                        class="relative w-full h-[210px] sm:h-[320px] md:h-auto md:aspect-video overflow-hidden rounded-2xl bg-black shadow-md flex items-center justify-center">
                        <iframe src="<?php echo e($videoEmbedUrl); ?>" title="Video: <?php echo e($pengumuman->judul); ?>"
                            class="absolute top-0 left-0 w-full h-full border-0" loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            allowfullscreen></iframe>
                    </div>

                    <div class="mt-2.5 text-right">
                        <a href="<?php echo e($pengumuman->link_video); ?>" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 transition hover:text-emerald-700">
                            <span class="material-symbols-outlined text-sm">open_in_new</span>
                            Buka video di tab baru
                        </a>
                    </div>
                    <?php else: ?>
                    <a href="<?php echo e($pengumuman->link_video); ?>" target="_blank" rel="noopener noreferrer"
                        class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs transition hover:border-emerald-300">
                        <span class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                                <span class="material-symbols-outlined text-xl">play_circle</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs sm:text-sm font-bold text-slate-800">Buka Video</span>
                                <span class="block truncate text-[11px] text-slate-500"><?php echo e($pengumuman->link_video); ?></span>
                            </span>
                        </span>
                        <span class="material-symbols-outlined shrink-0 text-slate-400">open_in_new</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                
                <?php if($adaPdf): ?>
                <div class="mt-6 w-full">
                    <div class="mb-3 sm:mb-4 flex items-center gap-3 w-full">
                        <div
                            class="flex h-9 w-9 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <span class="material-symbols-outlined text-xl sm:text-2xl">picture_as_pdf</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-bold text-slate-800">Lampiran PDF</h3>
                            <p class="text-[11px] sm:text-xs text-slate-500">Unduh atau baca dokumen pendukung pada
                                pengumuman ini.</p>
                        </div>
                    </div>

                    <a href="<?php echo e(asset('storage/' . $pengumuman->file_pdf)); ?>" target="_blank" rel="noopener noreferrer"
                        class="flex items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50/60 p-4 transition hover:border-blue-300 hover:bg-blue-50">
                        <span class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600 shadow-2xs">
                                <span class="material-symbols-outlined text-xl">download</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs sm:text-sm font-bold text-blue-900">Buka / Unduh PDF</span>
                                <span class="block truncate text-[11px] text-blue-700">Dokumen Lampiran</span>
                            </span>
                        </span>
                        <span class="material-symbols-outlined shrink-0 text-blue-500">open_in_new</span>
                    </a>
                </div>
                <?php endif; ?>

                
                <div class="mt-6 sm:mt-8">
                    <div
                        class="whitespace-pre-line break-words text-[13.5px] sm:text-base leading-7 sm:leading-9 text-slate-700">
                        <?php echo e($pengumuman->isi); ?></div>
                </div>

                
                <div class="mt-7 sm:mt-10 rounded-r-2xl border-l-4 border-[#0F6A3A] bg-emerald-50/80 p-4 sm:p-6">
                    <div class="flex items-start gap-3 sm:gap-4">
                        <span class="material-symbols-outlined mt-0.5 text-xl sm:text-2xl text-[#0F6A3A] shrink-0">
                            info
                        </span>

                        <div>
                            <h3 class="text-xs sm:text-sm font-bold text-emerald-950">
                                Informasi untuk Karyawan
                            </h3>
                            <p class="mt-1.5 text-xs sm:text-sm leading-relaxed text-emerald-900/80">
                                Silakan perhatikan informasi di atas dan ikuti arahan yang tercantum dalam
                                pengumuman perusahaan.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </article>
</div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/shared/pengumuman/show.blade.php ENDPATH**/ ?>
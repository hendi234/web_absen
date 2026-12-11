<?php $__env->startSection('title', 'Permohonan Cuti & Izin'); ?>

<?php $__env->startSection('content'); ?>
<?php
$grouped = $groupedLeaveTypes ?? collect();
$saldoCt = $remainingLeaveDays ?? $sisaCuti ?? 0;

$formatHariAngka = function ($val) {
$num = (float) ($val ?? 0);
$trimmed = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
return $trimmed === '' ? '0' : $trimmed;
};

$saldoFormatted = $formatHariAngka($saldoCt);
$categoryLabels = [
'with_balance' => 'Saldo Cuti (Potong Kuota)',
'without_balance' => 'Izin / Cuti Tanpa Potong Saldo',
'government_special' => 'Cuti Khusus / Peraturan',
];
$initialRequestType = old('request_type', 'full_day');
?>

<div
    class="relative min-h-screen bg-[#f8fafc] -mx-3 -mt-4 sm:-mt-3 md:mx-0 md:mt-0 pb-36 md:pb-12 overflow-x-clip text-slate-800">

    
    <div
        class="md:hidden absolute -top-2 inset-x-0 h-[185px] bg-gradient-to-br from-[#0F6A3A] to-emerald-800 rounded-b-[32px] pointer-events-none z-0 shadow-md">
    </div>

    
    <div class="md:hidden relative z-10 text-white pt-1.5">
        <div class="flex items-center justify-between px-4 h-12">
            <a href="<?php echo e(route('shared.time-off.index')); ?>"
                class="w-9 h-9 -ml-1.5 rounded-full flex items-center justify-center text-white hover:bg-white/15 active:scale-95 transition"
                aria-label="Kembali">
                <span class="material-symbols-outlined text-[22px]">arrow_back</span>
            </a>
            <h1 class="text-[17px] font-bold tracking-tight">Permohonan Cuti &amp; Izin</h1>
            <span class="w-9"></span>
        </div>
    </div>

    
    <div class="hidden md:block w-full max-w-[1400px] mx-auto px-4 lg:px-6 pt-4">
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex items-center justify-between gap-4">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
            </div>
            <div
                class="pointer-events-none absolute right-36 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
            </div>

            <div class="flex items-center gap-3.5 relative z-10 min-w-0">
                <a href="<?php echo e(route('shared.time-off.index')); ?>"
                    class="w-11 h-11 rounded-2xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center border border-white/20 shrink-0 transition"
                    aria-label="Kembali ke daftar">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                            Permohonan Cuti &amp; Izin
                        </h1>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-50 border border-white/20">
                            Pengajuan Baru
                        </span>
                    </div>
                    <p class="text-xs lg:text-sm text-emerald-50/90 mt-1">
                        Pilih jenis pengajuan, tipe durasi, rentang tanggal, dan lampiran pendukung Anda.
                    </p>
                </div>
            </div>

            <a href="<?php echo e(route('shared.time-off.index')); ?>"
                class="relative z-10 inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white text-xs lg:text-sm font-bold rounded-xl border border-white/20 transition shrink-0">
                <span class="material-symbols-outlined text-[18px]">list_alt</span>
                <span>Riwayat Pengajuan</span>
            </a>
        </div>
    </div>

    <div class="relative z-10 w-full max-w-[1400px] mx-auto px-3.5 sm:px-4 lg:px-6 pt-2.5 md:pt-5">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 md:gap-6 items-start">

            
            <div class="lg:col-span-8 space-y-4 md:space-y-5 min-w-0">

                
                <div
                    class="lg:hidden bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/90 rounded-2xl px-4 py-3.5 space-y-1.5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[13px] font-bold text-[#0F6A3A] flex items-center gap-2">
                            <span
                                class="w-7 h-7 rounded-lg bg-emerald-100 text-[#0F6A3A] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                            </span>
                            <span>Cuti Tahunan • Sisa Saldo</span>
                        </span>
                        <span
                            class="text-[15px] font-black text-[#0F6A3A] bg-white px-3 py-1 rounded-xl border border-emerald-200/80 shrink-0">
                            <?php echo e($saldoFormatted); ?> hari
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-snug pl-9">
                        Hanya berlaku untuk cuti potong saldo. <strong class="text-slate-800">Cuti Khusus /
                            Peraturan</strong> &amp; <strong class="text-slate-800">Tanpa Potong Saldo</strong> tidak
                        mengurangi saldo ini.
                    </p>
                </div>

                <?php if($errors->any()): ?>
                <div
                    class="bg-rose-50 border border-rose-200 text-rose-900 p-4 rounded-2xl text-xs sm:text-sm shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-rose-800 mb-1.5">
                        <span class="material-symbols-outlined text-lg text-rose-600">error</span>
                        <span>Periksa kembali isian formulir Anda:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-rose-800/90">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if(session('error')): ?>
                <div
                    class="bg-rose-50 border border-rose-200 text-rose-900 p-4 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5 shadow-sm">
                    <span class="material-symbols-outlined text-lg text-rose-600 shrink-0">error</span>
                    <span><?php echo e(session('error')); ?></span>
                </div>
                <?php endif; ?>

                <form id="timeOffCreateForm" action="<?php echo e(route('shared.time-off.store')); ?>" method="POST"
                    enctype="multipart/form-data"
                    class="bg-white rounded-2xl p-4 sm:p-6 lg:p-7 shadow-sm border border-slate-200/90 space-y-5">
                    <?php echo csrf_field(); ?>

                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-sm md:text-base font-extrabold text-slate-900">Informasi Pengajuan</h2>
                            <p class="text-[11px] md:text-xs text-slate-500 mt-0.5">Lengkapi detail cuti atau izin
                                dengan benar.</p>
                        </div>
                        <span
                            class="hidden sm:inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/70">
                            <span class="text-rose-500 font-bold">*</span> Wajib diisi
                        </span>
                    </div>

                    
                    <div id="leave_type_picker_wrapper" class="relative">
                        <label for="leave_type_trigger"
                            class="block text-[13px] md:text-xs font-extrabold text-slate-800 md:uppercase md:tracking-wider mb-1.5">
                            Jenis Cuti / Izin <span class="text-rose-500">*</span>
                        </label>

                        
                        <select id="leave_type_id" name="leave_type_id" required tabindex="-1" aria-hidden="true"
                            class="sr-only">
                            <option value="">-- Pilih Jenis Cuti/Izin --</option>
                            <?php $__currentLoopData = $grouped; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category => $types): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <optgroup label="<?php echo e($categoryLabels[$category] ?? 'Lainnya'); ?>">
                                <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($type->id); ?>" data-code="<?php echo e($type->code); ?>"
                                    data-name="<?php echo e($type->name); ?>" data-category="<?php echo e($category); ?>"
                                    data-category-label="<?php echo e($categoryLabels[$category] ?? 'Lainnya'); ?>"
                                    data-requires-attachment="<?php echo e($type->requires_attachment ? '1' : '0'); ?>"
                                    data-max-days="<?php echo e($type->max_days_per_request ?? ''); ?>"
                                    data-allow-half-day="<?php echo e($type->allow_half_day ? '1' : '0'); ?>" <?php echo e((string)
                                    old('leave_type_id')===(string) $type->id ? 'selected' : ''); ?>>
                                    <?php echo e($type->name); ?> (<?php echo e($type->code); ?>)
                                </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </optgroup>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>

                        
                        <button type="button" id="leave_type_trigger" aria-haspopup="listbox" aria-expanded="false"
                            class="w-full flex items-center justify-between gap-2.5 px-3.5 py-3 md:py-2.5 border border-slate-300 md:border-slate-200 rounded-xl bg-slate-50/50 hover:bg-white focus:bg-white focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 transition text-left cursor-pointer">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <span id="leave_type_trigger_icon"
                                    class="w-8 h-8 rounded-lg bg-emerald-50 text-[#0F6A3A] border border-emerald-200/70 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">category</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p id="leave_type_trigger_title"
                                        class="text-[13px] sm:text-sm font-bold text-slate-500 truncate">
                                        Pilih Jenis Cuti / Izin
                                    </p>
                                    <p id="leave_type_trigger_subtitle"
                                        class="text-[11px] text-slate-400 truncate mt-0.5">
                                        Ketuk untuk mencari &amp; memilih kategori
                                    </p>
                                </div>
                            </div>
                            <span id="leave_type_trigger_arrow"
                                class="material-symbols-outlined text-[20px] text-slate-400 shrink-0 transition-transform duration-200">
                                expand_more
                            </span>
                        </button>

                        
                        <div id="leave_type_backdrop"
                            class="fixed inset-0 bg-slate-900/55 backdrop-blur-[1px] z-[70] hidden md:hidden">
                        </div>

                        
                        <div id="leave_type_panel" role="dialog" aria-label="Pilih Jenis Cuti atau Izin"
                            class="hidden fixed inset-x-0 bottom-0 z-[80] md:z-40 md:absolute md:inset-x-0 md:top-full md:bottom-auto md:mt-1.5 bg-white rounded-t-3xl md:rounded-2xl shadow-2xl md:shadow-xl border border-slate-200/90 flex flex-col max-h-[85vh] md:max-h-[380px] overflow-hidden">

                            
                            <div class="md:hidden pt-2.5 pb-2 px-4 border-b border-slate-100 shrink-0 bg-white">
                                <div class="w-10 h-1 rounded-full bg-slate-300 mx-auto mb-2.5"></div>
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-extrabold text-slate-900">Pilih Jenis Cuti / Izin</h3>
                                    <button type="button" id="leave_type_close_mobile"
                                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer"
                                        aria-label="Tutup">
                                        <span class="material-symbols-outlined text-[18px]">close</span>
                                    </button>
                                </div>
                            </div>

                            
                            <div class="p-3 bg-slate-50/95 border-b border-slate-200/80 space-y-2.5 shrink-0">
                                <div class="relative">
                                    <span
                                        class="material-symbols-outlined text-[18px] text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                        search
                                    </span>
                                    <input type="text" id="leave_type_search" autocomplete="off"
                                        placeholder="Cari nama cuti, izin, atau kode (CT, IDT, SDS...)"
                                        class="w-full pl-9 pr-9 py-2.5 md:py-2 rounded-xl border border-slate-200 bg-white text-[13px] sm:text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15">
                                    <button type="button" id="leave_type_search_clear"
                                        class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 items-center justify-center cursor-pointer"
                                        aria-label="Hapus pencarian">
                                        <span class="material-symbols-outlined text-[14px]">close</span>
                                    </button>
                                </div>

                                
                                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                                    <button type="button" data-cat-filter="all"
                                        class="leave-cat-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#0F6A3A] text-white shrink-0 cursor-pointer transition">
                                        Semua
                                    </button>
                                    <button type="button" data-cat-filter="with_balance"
                                        class="leave-cat-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:border-emerald-300 shrink-0 cursor-pointer transition">
                                        Potong Saldo
                                    </button>
                                    <button type="button" data-cat-filter="without_balance"
                                        class="leave-cat-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:border-emerald-300 shrink-0 cursor-pointer transition">
                                        Tanpa Potong
                                    </button>
                                    <button type="button" data-cat-filter="government_special"
                                        class="leave-cat-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:border-emerald-300 shrink-0 cursor-pointer transition">
                                        Cuti Khusus
                                    </button>
                                </div>
                            </div>

                            
                            <div id="leave_type_list" role="listbox"
                                class="overflow-y-auto overscroll-contain p-2.5 space-y-3 flex-1 pb-24 md:pb-3 bg-white">
                            </div>
                        </div>

                        <div id="balance_impact_banner"
                            class="hidden mt-2.5 px-3.5 py-2.5 rounded-xl text-xs border transition"></div>
                    </div>

                    
                    <div id="request_type_container">
                        <div class="flex items-center justify-between mb-2">
                            <label
                                class="block text-[13px] md:text-xs font-extrabold text-slate-800 md:uppercase md:tracking-wider">
                                Tipe Pengajuan
                            </label>
                            <span id="request_type_badge"
                                class="hidden text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#0F6A3A] border border-emerald-200/80">
                                Otomatis
                            </span>
                        </div>

                        <input type="hidden" id="request_type" name="request_type" value="<?php echo e($initialRequestType); ?>">

                        <div id="request_type_cards" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <button type="button" data-req-option="full_day" data-day-option="1"
                                class="req-type-card group text-left p-3 rounded-xl border transition cursor-pointer flex items-center sm:items-start gap-2.5">
                                <span
                                    class="req-icon w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition">
                                    <span class="material-symbols-outlined text-[18px]">wb_sunny</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs sm:text-[13px] font-extrabold leading-tight">Sehari Penuh</div>
                                    <div class="text-[11px] opacity-75 mt-0.5 leading-tight">1 hari kerja penuh</div>
                                </div>
                                <span
                                    class="req-check material-symbols-outlined text-[18px] shrink-0">check_circle</span>
                            </button>

                            <button type="button" data-req-option="half_day_before_break" data-half="1"
                                class="req-type-card group text-left p-3 rounded-xl border transition cursor-pointer flex items-center sm:items-start gap-2.5">
                                <span
                                    class="req-icon w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition">
                                    <span class="material-symbols-outlined text-[18px]">light_mode</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs sm:text-[13px] font-extrabold leading-tight">Setengah Hari</div>
                                    <div class="text-[11px] opacity-75 mt-0.5 leading-tight">Sebelum istirahat</div>
                                </div>
                                <span
                                    class="req-check material-symbols-outlined text-[18px] shrink-0">check_circle</span>
                            </button>

                            <button type="button" data-req-option="half_day_after_break" data-half="1"
                                class="req-type-card group text-left p-3 rounded-xl border transition cursor-pointer flex items-center sm:items-start gap-2.5">
                                <span
                                    class="req-icon w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition">
                                    <span class="material-symbols-outlined text-[18px]">wb_twilight</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs sm:text-[13px] font-extrabold leading-tight">Setengah Hari</div>
                                    <div class="text-[11px] opacity-75 mt-0.5 leading-tight">Setelah istirahat</div>
                                </div>
                                <span
                                    class="req-check material-symbols-outlined text-[18px] shrink-0">check_circle</span>
                            </button>
                        </div>

                        <div id="request_type_single_box"
                            class="hidden px-3.5 py-3 rounded-xl bg-slate-50 border border-slate-200/90 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-lg bg-emerald-100 text-[#0F6A3A] flex items-center justify-center shrink-0">
                                    <span id="request_type_single_icon"
                                        class="material-symbols-outlined text-[18px]">event_available</span>
                                </span>
                                <div class="min-w-0">
                                    <p id="request_type_single_title"
                                        class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">Sehari Penuh
                                    </p>
                                    <p id="request_type_single_desc" class="text-[11px] text-slate-500 mt-0.5">
                                        Pilih jenis cuti/izin untuk melihat opsi durasi yang tersedia.
                                    </p>
                                </div>
                            </div>
                            <span
                                class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider bg-white text-slate-600 border border-slate-200 shrink-0">
                                Tetap
                            </span>
                        </div>

                        <div id="hourly_inputs"
                            class="mt-3 hidden bg-emerald-50/50 p-3.5 rounded-xl border border-emerald-200/80">
                            <div id="field_time_start" class="hidden">
                                <label for="time_start"
                                    class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Jam Masuk Kerja <span class="text-rose-500">*</span>
                                </label>
                                <input type="time" id="time_start" name="time_start" value="<?php echo e(old('time_start')); ?>"
                                    class="w-full sm:max-w-xs px-3 py-2 border border-slate-200 rounded-xl text-xs sm:text-sm bg-white focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15">
                            </div>

                            <div id="field_time_end" class="hidden">
                                <label for="time_end"
                                    class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Jam Pulang Kerja <span class="text-rose-500">*</span>
                                </label>
                                <input type="time" id="time_end" name="time_end" value="<?php echo e(old('time_end')); ?>"
                                    class="w-full sm:max-w-xs px-3 py-2 border border-slate-200 rounded-xl text-xs sm:text-sm bg-white focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15">
                            </div>
                        </div>
                    </div>

                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <div>
                            <label for="start_date"
                                class="block text-[13px] md:text-xs font-extrabold text-slate-800 md:uppercase md:tracking-wider mb-1.5">
                                Tanggal Mulai <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" id="start_date" name="start_date"
                                value="<?php echo e(old('start_date', now()->toDateString())); ?>" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 md:border-slate-200 rounded-xl text-[13px] sm:text-sm font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 transition">
                        </div>

                        <div id="end_date_wrapper" class="transition-opacity">
                            <label for="end_date"
                                class="block text-[13px] md:text-xs font-extrabold text-slate-800 md:uppercase md:tracking-wider mb-1.5">
                                Tanggal Selesai <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" id="end_date" name="end_date"
                                value="<?php echo e(old('end_date', now()->toDateString())); ?>" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 md:border-slate-200 rounded-xl text-[13px] sm:text-sm font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 transition">
                            <p id="end_date_auto_hint" class="hidden text-[11px] text-slate-500 mt-1">
                                Disamakan otomatis dengan Tanggal Mulai untuk tipe Setengah Hari / Izin Jam (tetap dapat
                                disesuaikan bila perlu).
                            </p>
                        </div>
                    </div>

                    
                    <div>
                        <label for="reason"
                            class="block text-[13px] md:text-xs font-extrabold text-slate-800 md:uppercase md:tracking-wider mb-1.5">
                            Alasan <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="reason" name="reason" rows="2" required
                            placeholder="Tuliskan alasan cuti atau izin secara jelas..."
                            class="w-full px-3.5 py-3 md:py-2.5 border border-slate-300 md:border-slate-200 rounded-xl text-[13px] sm:text-sm text-slate-800 bg-slate-50/50 focus:bg-white placeholder:text-slate-400 resize-none overflow-hidden leading-relaxed focus:outline-none focus:border-[#0F6A3A] focus:ring-2 focus:ring-[#0F6A3A]/15 transition"><?php echo e(old('reason')); ?></textarea>
                    </div>

                    
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label for="attachment_files"
                                class="block text-[13px] md:text-xs font-extrabold text-slate-800 md:uppercase md:tracking-wider">
                                Lampiran Foto / Berkas <span id="attachment_star" class="text-rose-500 hidden">*</span>
                            </label>
                            <span class="text-[11px] font-semibold text-slate-400">Maks. 10MB</span>
                        </div>

                        <label for="attachment_files"
                            class="group flex items-center gap-3 w-full px-3.5 py-3 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-dashed border-slate-300 hover:border-[#0F6A3A] cursor-pointer transition">
                            <span
                                class="w-10 h-10 rounded-xl bg-emerald-100/80 text-[#0F6A3A] flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                                <span class="material-symbols-outlined text-[20px]">add_photo_alternate</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p id="attachment_label_text"
                                    class="text-xs sm:text-[13px] font-bold text-slate-800 group-hover:text-[#0F6A3A] truncate transition">
                                    Pilih Foto atau Berkas
                                </p>
                                <p class="text-[11px] text-slate-500 truncate">
                                    JPG, PNG, WEBP, PDF • Bisa pilih lebih dari satu
                                </p>
                            </div>
                            <span
                                class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] font-bold text-[#0F6A3A] shrink-0">
                                Pilih
                            </span>
                            <input type="file" id="attachment_files" name="attachment_files[]"
                                accept=".jpg,.jpeg,.png,.pdf,.webp,image/*,application/pdf" multiple class="sr-only">
                        </label>

                        <div id="selected_files_preview" class="mt-2.5 hidden space-y-2"></div>
                    </div>

                    
                    <div
                        class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5">
                        <a href="<?php echo e(route('shared.time-off.index')); ?>"
                            class="hidden sm:inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold transition">
                            Batal
                        </a>
                        <button id="submitTimeOffBtn" type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 sm:py-2.5 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] disabled:opacity-65 disabled:cursor-not-allowed active:scale-[0.99] text-white text-[15px] sm:text-sm font-extrabold shadow-sm shadow-emerald-900/15 transition cursor-pointer">
                            <span id="submitTimeOffIcon" class="material-symbols-outlined text-[18px]">send</span>
                            <span id="submitTimeOffText">Kirim Pengajuan</span>
                        </button>
                    </div>
                </form>
            </div>

            
            <div class="hidden lg:block lg:col-span-4 space-y-4">
                <div
                    class="bg-gradient-to-br from-emerald-50 via-white to-teal-50 border border-emerald-200/90 rounded-2xl overflow-hidden shadow-sm">
                    <div
                        class="bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white py-2.5 px-4 text-xs font-extrabold tracking-wider uppercase text-center">
                        Saldo Saya
                    </div>
                    <div class="p-5 space-y-2">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-bold text-emerald-900 uppercase tracking-wide flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                                <span>Cuti Tahunan</span>
                            </span>
                            <span
                                class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200/80">
                                Aktif
                            </span>
                        </div>
                        <p class="text-3xl font-black text-[#0F6A3A] pt-1"><?php echo e($saldoFormatted); ?> Hari</p>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Sisa kuota cuti tahunan yang tersedia untuk pengajuan cuti potong saldo. <strong
                                class="text-slate-800">Cuti Khusus / Peraturan</strong> dan <strong
                                class="text-slate-800">Tanpa Potong Saldo</strong> tidak mengurangi kuota ini.
                        </p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 space-y-3">
                    <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-[#0F6A3A]">info</span>
                        <span>Catatan Pengajuan</span>
                    </h2>
                    <ul class="text-xs text-slate-600 space-y-2.5 leading-relaxed">
                        <li class="flex items-start gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0F6A3A] mt-1.5 shrink-0"></span>
                            <span>Jenis <strong class="text-slate-800">Cuti Khusus / Peraturan</strong> dan <strong
                                    class="text-slate-800">Izin / Cuti Tanpa Potong Saldo</strong> <strong
                                    class="text-emerald-700">tidak memotong</strong> saldo cuti tahunan.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0F6A3A] mt-1.5 shrink-0"></span>
                            <span>Untuk tipe <strong class="text-slate-800">Setengah Hari</strong> atau <strong
                                    class="text-slate-800">Izin Jam</strong>, tanggal selesai otomatis disamakan dengan
                                tanggal mulai.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0F6A3A] mt-1.5 shrink-0"></span>
                            <span>Jenis tertentu mewajibkan lampiran bukti dan memiliki batas maksimal hari per
                                pengajuan.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0F6A3A] mt-1.5 shrink-0"></span>
                            <span>Pengajuan berstatus <strong class="text-amber-700">Menunggu</strong> masih dapat
                                diedit atau dihapus sebelum diproses.</span>
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    (function () {
        const select = document.getElementById('leave_type_id');
        const pickerWrapper = document.getElementById('leave_type_picker_wrapper');
        const pickerTrigger = document.getElementById('leave_type_trigger');
        const pickerTriggerTitle = document.getElementById('leave_type_trigger_title');
        const pickerTriggerSubtitle = document.getElementById('leave_type_trigger_subtitle');
        const pickerTriggerArrow = document.getElementById('leave_type_trigger_arrow');
        const pickerBackdrop = document.getElementById('leave_type_backdrop');
        const pickerPanel = document.getElementById('leave_type_panel');
        const pickerCloseMobile = document.getElementById('leave_type_close_mobile');
        const pickerSearch = document.getElementById('leave_type_search');
        const pickerSearchClear = document.getElementById('leave_type_search_clear');
        const pickerList = document.getElementById('leave_type_list');
        const catFilterPills = Array.from(document.querySelectorAll('.leave-cat-pill'));

        const balanceBanner = document.getElementById('balance_impact_banner');
        const star = document.getElementById('attachment_star');
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');
        const endDateWrapper = document.getElementById('end_date_wrapper');
        const endDateAutoHint = document.getElementById('end_date_auto_hint');
        const requestTypeInput = document.getElementById('request_type');
        const requestTypeBadge = document.getElementById('request_type_badge');
        const requestTypeCardsBox = document.getElementById('request_type_cards');
        const requestTypeCards = Array.from(document.querySelectorAll('.req-type-card'));
        const requestTypeSingleBox = document.getElementById('request_type_single_box');
        const requestTypeSingleIcon = document.getElementById('request_type_single_icon');
        const requestTypeSingleTitle = document.getElementById('request_type_single_title');
        const requestTypeSingleDesc = document.getElementById('request_type_single_desc');
        const hourlyInputs = document.getElementById('hourly_inputs');
        const fieldTimeStart = document.getElementById('field_time_start');
        const fieldTimeEnd = document.getElementById('field_time_end');
        const inputTimeStart = document.getElementById('time_start');
        const inputTimeEnd = document.getElementById('time_end');
        const fileInput = document.getElementById('attachment_files');
        const fileLabelText = document.getElementById('attachment_label_text');
        const filePreviewBox = document.getElementById('selected_files_preview');
        const reasonTextarea = document.getElementById('reason');

        const createForm = document.getElementById('timeOffCreateForm');
        const submitBtn = document.getElementById('submitTimeOffBtn');
        const submitIcon = document.getElementById('submitTimeOffIcon');
        const submitText = document.getElementById('submitTimeOffText');
        let isSubmittingCreate = false;

        let accumulatedFiles = [];
        let activeCategoryFilter = 'all';

        const leaveOptionsData = Array.from(select?.options || [])
            .filter((opt) => opt.value !== '')
            .map((opt) => ({
                value: opt.value,
                code: opt.getAttribute('data-code') || '',
                name: opt.getAttribute('data-name') || opt.textContent.trim(),
                category: opt.getAttribute('data-category') || 'other',
                categoryLabel: opt.getAttribute('data-category-label') || 'Lainnya',
                requiresAttachment: opt.getAttribute('data-requires-attachment') === '1',
                maxDays: opt.getAttribute('data-max-days') || '',
                allowHalfDay: opt.getAttribute('data-allow-half-day') === '1'
            }));

        function updateTriggerDisplay() {
            const opt = select?.options[select.selectedIndex];
            if (!opt || !opt.value) {
                if (pickerTriggerTitle) {
                    pickerTriggerTitle.textContent = 'Pilih Jenis Cuti / Izin';
                    pickerTriggerTitle.className = 'text-[13px] sm:text-sm font-bold text-slate-500 truncate';
                }
                if (pickerTriggerSubtitle) {
                    pickerTriggerSubtitle.textContent = 'Ketuk untuk mencari & memilih kategori';
                }
                return;
            }

            const name = opt.getAttribute('data-name') || opt.textContent.trim();
            const code = opt.getAttribute('data-code') || '';
            const catLabel = opt.getAttribute('data-category-label') || '';

            if (pickerTriggerTitle) {
                pickerTriggerTitle.textContent = code ? `${name} (${code})` : name;
                pickerTriggerTitle.className = 'text-[13px] sm:text-sm font-extrabold text-slate-900 truncate';
            }
            if (pickerTriggerSubtitle) {
                pickerTriggerSubtitle.textContent = catLabel;
            }
        }

        function renderLeaveOptionsList() {
            if (!pickerList) return;
            const keyword = (pickerSearch?.value || '').trim().toLowerCase();
            const selectedVal = select ? select.value : '';

            if (pickerSearchClear) {
                if (keyword.length > 0) {
                    pickerSearchClear.classList.remove('hidden');
                    pickerSearchClear.classList.add('flex');
                } else {
                    pickerSearchClear.classList.add('hidden');
                    pickerSearchClear.classList.remove('flex');
                }
            }

            const filtered = leaveOptionsData.filter((item) => {
                const matchCat = activeCategoryFilter === 'all' || item.category === activeCategoryFilter;
                if (!matchCat) return false;
                if (!keyword) return true;
                return (
                    item.name.toLowerCase().includes(keyword) ||
                    item.code.toLowerCase().includes(keyword) ||
                    item.categoryLabel.toLowerCase().includes(keyword)
                );
            });

            pickerList.innerHTML = '';

            if (filtered.length === 0) {
                pickerList.innerHTML = `
                    <div class="py-8 px-4 text-center">
                        <span class="material-symbols-outlined text-3xl text-slate-300">search_off</span>
                        <p class="text-xs font-bold text-slate-600 mt-1.5">Jenis cuti/izin tidak ditemukan</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Coba kata kunci lain atau pilih filter "Semua".</p>
                    </div>
                `;
                return;
            }

            const groupsMap = new Map();
            filtered.forEach((item) => {
                if (!groupsMap.has(item.categoryLabel)) {
                    groupsMap.set(item.categoryLabel, []);
                }
                groupsMap.get(item.categoryLabel).push(item);
            });

            groupsMap.forEach((items, groupLabel) => {
                const section = document.createElement('div');
                section.className = 'space-y-1';

                const heading = document.createElement('div');
                heading.className = 'px-2 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 flex items-center justify-between';
                heading.innerHTML = `<span>${groupLabel}</span><span>${items.length}</span>`;
                section.appendChild(heading);

                items.forEach((item) => {
                    const isSelected = String(item.value) === String(selectedVal);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('role', 'option');
                    btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                    btn.className = isSelected
                        ? 'w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl bg-emerald-50 border border-emerald-300 text-left transition cursor-pointer'
                        : 'w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl hover:bg-slate-50 active:bg-emerald-50/50 border border-transparent text-left transition cursor-pointer';

                    const badgesHtml = [];
                    if (item.requiresAttachment) {
                        badgesHtml.push('<span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200/80"><span class="material-symbols-outlined text-[11px]">attach_file</span>Lampiran</span>');
                    }
                    if (item.maxDays) {
                        badgesHtml.push(`<span class="text-[10px] font-semibold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">Maks. ${item.maxDays} hr</span>`);
                    }

                    btn.innerHTML = `
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-xs sm:text-[13px] font-bold ${isSelected ? 'text-[#0F6A3A]' : 'text-slate-800'} leading-snug">
                                    ${item.name}
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold tracking-wide ${isSelected ? 'bg-[#0F6A3A] text-white' : 'bg-slate-100 text-slate-600'}">
                                    ${item.code}
                                </span>
                            </div>
                            ${badgesHtml.length ? `<div class="flex items-center gap-1.5 mt-1">${badgesHtml.join('')}</div>` : ''}
                        </div>
                        <span class="material-symbols-outlined text-[19px] shrink-0 ${isSelected ? 'text-[#0F6A3A]' : 'text-transparent'}">
                            check_circle
                        </span>
                    `;

                    btn.addEventListener('click', function () {
                        if (select) {
                            select.value = item.value;
                            select.dispatchEvent(new Event('change'));
                        }
                        closeLeavePicker();
                    });

                    section.appendChild(btn);
                });

                pickerList.appendChild(section);
            });
        }

        function openLeavePicker() {
            if (!pickerPanel) return;
            renderLeaveOptionsList();
            pickerPanel.classList.remove('hidden');
            pickerBackdrop?.classList.remove('hidden');
            pickerTrigger?.setAttribute('aria-expanded', 'true');
            pickerTriggerArrow?.classList.add('rotate-180');

            if (window.innerWidth < 768) {
                document.body.classList.add('overflow-hidden');
            }

            setTimeout(() => {
                if (window.innerWidth >= 768) {
                    pickerSearch?.focus();
                }
            }, 40);
        }

        function closeLeavePicker() {
            if (!pickerPanel) return;
            pickerPanel.classList.add('hidden');
            pickerBackdrop?.classList.add('hidden');
            pickerTrigger?.setAttribute('aria-expanded', 'false');
            pickerTriggerArrow?.classList.remove('rotate-180');
            document.body.classList.remove('overflow-hidden');
        }

        pickerTrigger?.addEventListener('click', function () {
            const isOpen = !pickerPanel?.classList.contains('hidden');
            if (isOpen) {
                closeLeavePicker();
            } else {
                openLeavePicker();
            }
        });

        pickerBackdrop?.addEventListener('click', closeLeavePicker);
        pickerCloseMobile?.addEventListener('click', closeLeavePicker);

        pickerSearch?.addEventListener('input', renderLeaveOptionsList);
        pickerSearchClear?.addEventListener('click', function () {
            if (pickerSearch) {
                pickerSearch.value = '';
                pickerSearch.focus();
            }
            renderLeaveOptionsList();
        });

        catFilterPills.forEach((pill) => {
            pill.addEventListener('click', function () {
                activeCategoryFilter = pill.getAttribute('data-cat-filter') || 'all';
                catFilterPills.forEach((p) => {
                    const active = (p.getAttribute('data-cat-filter') || 'all') === activeCategoryFilter;
                    p.className = active
                        ? 'leave-cat-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#0F6A3A] text-white shrink-0 cursor-pointer transition'
                        : 'leave-cat-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:border-emerald-300 shrink-0 cursor-pointer transition';
                });
                renderLeaveOptionsList();
            });
        });

        document.addEventListener('click', function (e) {
            if (!pickerWrapper || pickerPanel?.classList.contains('hidden')) return;
            if (!pickerWrapper.contains(e.target)) {
                closeLeavePicker();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !pickerPanel?.classList.contains('hidden')) {
                closeLeavePicker();
            }
        });

        function getFileKey(file) {
            return [file.name, file.size, file.lastModified].join('::');
        }

        function isImageFile(file) {
            if (!file) return false;
            if (file.type && file.type.startsWith('image/')) return true;
            return /\.(jpe?g|png|webp|gif)$/i.test(file.name || '');
        }

        function syncInputFiles() {
            if (!fileInput || typeof DataTransfer === 'undefined') return;
            const dt = new DataTransfer();
            accumulatedFiles.forEach((f) => dt.items.add(f));
            fileInput.files = dt.files;
        }

        function autoResizeTextarea(el) {
            if (!el) return;
            el.style.height = 'auto';
            el.style.height = el.scrollHeight + 'px';
        }

        function highlightSelectedCard() {
            const currentVal = requestTypeInput ? requestTypeInput.value : 'full_day';
            requestTypeCards.forEach((card) => {
                const isSelected = card.getAttribute('data-req-option') === currentVal;
                const iconBox = card.querySelector('.req-icon');
                const checkIcon = card.querySelector('.req-check');

                if (isSelected) {
                    card.className = 'req-type-card group text-left p-3 rounded-xl border-2 border-[#0F6A3A] bg-emerald-50/70 text-[#0F6A3A] shadow-2xs transition cursor-pointer flex items-center sm:items-start gap-2.5';
                    if (iconBox) iconBox.className = 'req-icon w-8 h-8 rounded-lg bg-[#0F6A3A] text-white flex items-center justify-center shrink-0 transition';
                    if (checkIcon) checkIcon.classList.remove('opacity-0');
                } else {
                    card.className = 'req-type-card group text-left p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-white hover:border-emerald-300 text-slate-700 transition cursor-pointer flex items-center sm:items-start gap-2.5';
                    if (iconBox) iconBox.className = 'req-icon w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-500 group-hover:text-[#0F6A3A] flex items-center justify-center shrink-0 transition';
                    if (checkIcon) checkIcon.classList.add('opacity-0');
                }
            });
        }

        function configureRequestTypeUI(code, allowHalf, hasSelection) {
            if (!requestTypeInput) return;
            const isHourlyOnly = code === 'IDT' || code === 'IPC';

            if (isHourlyOnly) {
                requestTypeInput.value = 'hourly';
                requestTypeCardsBox?.classList.add('hidden');
                requestTypeSingleBox?.classList.remove('hidden');
                requestTypeBadge?.classList.remove('hidden');
                if (requestTypeSingleIcon) requestTypeSingleIcon.textContent = 'schedule';
                if (requestTypeSingleTitle) requestTypeSingleTitle.textContent = 'Jam Tertentu (Izin Jam)';
                if (requestTypeSingleDesc) {
                    requestTypeSingleDesc.textContent = code === 'IDT'
                        ? 'Otomatis untuk Izin Datang Terlambat — wajib mengisi Jam Masuk Kerja.'
                        : 'Otomatis untuk Izin Pulang Cepat — wajib mengisi Jam Pulang Kerja.';
                }
                return;
            }

            if (allowHalf && hasSelection) {
                if (requestTypeInput.value === 'hourly') {
                    requestTypeInput.value = 'full_day';
                }
                requestTypeSingleBox?.classList.add('hidden');
                requestTypeBadge?.classList.add('hidden');
                requestTypeCardsBox?.classList.remove('hidden');
                highlightSelectedCard();
            } else {
                requestTypeInput.value = 'full_day';
                requestTypeCardsBox?.classList.add('hidden');
                requestTypeSingleBox?.classList.remove('hidden');
                if (hasSelection) {
                    requestTypeBadge?.classList.remove('hidden');
                } else {
                    requestTypeBadge?.classList.add('hidden');
                }
                if (requestTypeSingleIcon) requestTypeSingleIcon.textContent = 'wb_sunny';
                if (requestTypeSingleTitle) requestTypeSingleTitle.textContent = 'Sehari Penuh';
                if (requestTypeSingleDesc) {
                    requestTypeSingleDesc.textContent = hasSelection
                        ? 'Jenis pengajuan ini menggunakan durasi Sehari Penuh.'
                        : 'Pilih jenis cuti/izin terlebih dahulu untuk melihat opsi durasi.';
                }
            }
        }

        function renderBalanceBanner(category, reqAtt, maxDays) {
            if (!balanceBanner) return;

            const badges = [];
            if (reqAtt) {
                badges.push('<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/90 border border-current/20 font-bold text-[11px]"><span class="material-symbols-outlined text-[13px]">attach_file</span>Wajib lampiran bukti</span>');
            }
            if (maxDays) {
                badges.push('<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/90 border border-current/20 font-bold text-[11px]"><span class="material-symbols-outlined text-[13px]">date_range</span>Maks. ' + maxDays + ' hari</span>');
            }
            const extraHtml = badges.length > 0
                ? '<div class="flex flex-wrap items-center gap-1.5 mt-1.5">' + badges.join('') + '</div>'
                : '';

            if (category === 'government_special') {
                balanceBanner.className = 'mt-2.5 px-3.5 py-2.5 rounded-xl text-xs bg-sky-50 border border-sky-200 text-sky-900 flex items-start gap-2.5';
                balanceBanner.innerHTML = '<span class="material-symbols-outlined text-[18px] text-sky-600 shrink-0 mt-0.5">verified</span><div class="min-w-0"><p><strong class="font-bold">Cuti Khusus / Peraturan:</strong> Tidak memotong saldo cuti tahunan Anda.</p>' + extraHtml + '</div>';
                balanceBanner.classList.remove('hidden');
            } else if (category === 'without_balance') {
                balanceBanner.className = 'mt-2.5 px-3.5 py-2.5 rounded-xl text-xs bg-slate-100/90 border border-slate-200 text-slate-800 flex items-start gap-2.5';
                balanceBanner.innerHTML = '<span class="material-symbols-outlined text-[18px] text-slate-600 shrink-0 mt-0.5">event_available</span><div class="min-w-0"><p><strong class="font-bold">Tanpa Potong Saldo:</strong> Tidak mengurangi saldo cuti tahunan Anda.</p>' + extraHtml + '</div>';
                balanceBanner.classList.remove('hidden');
            } else if (category === 'with_balance') {
                balanceBanner.className = 'mt-2.5 px-3.5 py-2.5 rounded-xl text-xs bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-start gap-2.5';
                balanceBanner.innerHTML = '<span class="material-symbols-outlined text-[18px] text-[#0F6A3A] shrink-0 mt-0.5">account_balance_wallet</span><div class="min-w-0"><p><strong class="font-bold">Potong Saldo Cuti Tahunan:</strong> Durasi yang disetujui akan mengurangi sisa saldo cuti tahunan Anda.</p>' + extraHtml + '</div>';
                balanceBanner.classList.remove('hidden');
            } else {
                balanceBanner.classList.add('hidden');
                balanceBanner.innerHTML = '';
            }
        }

        function updateFormState() {
            updateTriggerDisplay();
            const opt = select?.options[select.selectedIndex];
            if (!opt || !opt.value) {
                renderBalanceBanner('', false, '');
                star?.classList.add('hidden');
                configureRequestTypeUI('', false, false);
                handleRequestTypeChange();
                return;
            }

            const code = (opt.getAttribute('data-code') || '').toUpperCase();
            const category = (opt.getAttribute('data-category') || '').toLowerCase();
            const reqAtt = opt.getAttribute('data-requires-attachment') === '1';
            const maxDays = opt.getAttribute('data-max-days');
            const allowHalf = opt.getAttribute('data-allow-half-day') === '1';

            if (reqAtt) {
                star?.classList.remove('hidden');
            } else {
                star?.classList.add('hidden');
            }

            renderBalanceBanner(category, reqAtt, maxDays);
            configureRequestTypeUI(code, allowHalf, true);
            handleRequestTypeChange();
        }

        function handleRequestTypeChange() {
            const opt = select?.options[select.selectedIndex];
            const code = (opt?.getAttribute('data-code') || '').toUpperCase();
            const reqType = requestTypeInput ? requestTypeInput.value : 'full_day';
            const isHourly = reqType === 'hourly';
            const isAutoEndDate = reqType === 'half_day_before_break' || reqType === 'half_day_after_break' || isHourly;

            highlightSelectedCard();

            if (isHourly && (code === 'IDT' || code === 'IPC')) {
                hourlyInputs?.classList.remove('hidden');
                if (code === 'IDT') {
                    fieldTimeStart?.classList.remove('hidden');
                    fieldTimeEnd?.classList.add('hidden');
                    if (inputTimeStart) inputTimeStart.required = true;
                    if (inputTimeEnd) {
                        inputTimeEnd.required = false;
                        inputTimeEnd.value = '';
                    }
                } else {
                    fieldTimeEnd?.classList.remove('hidden');
                    fieldTimeStart?.classList.add('hidden');
                    if (inputTimeEnd) inputTimeEnd.required = true;
                    if (inputTimeStart) {
                        inputTimeStart.required = false;
                        inputTimeStart.value = '';
                    }
                }
            } else {
                hourlyInputs?.classList.add('hidden');
                fieldTimeStart?.classList.add('hidden');
                fieldTimeEnd?.classList.add('hidden');
                if (inputTimeStart) {
                    inputTimeStart.required = false;
                    inputTimeStart.value = '';
                }
                if (inputTimeEnd) {
                    inputTimeEnd.required = false;
                    inputTimeEnd.value = '';
                }
            }

            if (isAutoEndDate && startDate && endDate) {
                endDate.value = startDate.value;
            }
            endDateWrapper?.classList.remove('opacity-50', 'pointer-events-none');
            if (isAutoEndDate) {
                endDateAutoHint?.classList.remove('hidden');
            } else {
                endDateAutoHint?.classList.add('hidden');
            }
        }

        function renderSelectedFiles() {
            if (!fileInput || !fileLabelText || !filePreviewBox) return;

            if (accumulatedFiles.length === 0) {
                fileLabelText.textContent = 'Pilih Foto atau Berkas';
                filePreviewBox.innerHTML = '';
                filePreviewBox.classList.add('hidden');
                return;
            }

            fileLabelText.textContent = accumulatedFiles.length === 1
                ? '1 berkas terpilih (ketuk untuk tambah)'
                : accumulatedFiles.length + ' berkas terpilih (ketuk untuk tambah)';
            filePreviewBox.classList.remove('hidden');
            filePreviewBox.innerHTML = '';

            const header = document.createElement('div');
            header.className = 'flex items-center justify-between text-[11px] font-bold text-slate-600 px-1';
            header.innerHTML = `
                <span>Foto / Berkas (${accumulatedFiles.length})</span>
                <button type="button" id="btn_clear_selected_files" class="text-rose-600 hover:underline cursor-pointer">
                    Reset
                </button>
            `;
            filePreviewBox.appendChild(header);

            accumulatedFiles.forEach((file, idx) => {
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                const row = document.createElement('div');
                row.className = 'flex items-center gap-2.5 p-2 rounded-xl bg-emerald-50/70 border border-emerald-200/80';

                if (isImageFile(file)) {
                    const img = document.createElement('img');
                    img.alt = file.name;
                    img.className = 'w-12 h-12 rounded-lg object-cover border border-emerald-200 bg-white shrink-0';
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        if (ev.target?.result) img.src = ev.target.result;
                    };
                    reader.readAsDataURL(file);
                    row.appendChild(img);
                } else {
                    const docBadge = document.createElement('div');
                    docBadge.className = 'w-12 h-12 rounded-lg bg-white border border-emerald-200 text-[#0F6A3A] flex flex-col items-center justify-center shrink-0';
                    docBadge.innerHTML = '<span class="material-symbols-outlined text-lg leading-none">description</span><span class="text-[9px] font-extrabold mt-0.5">FILE</span>';
                    row.appendChild(docBadge);
                }

                const metaBox = document.createElement('div');
                metaBox.className = 'min-w-0 flex-1';

                const titleEl = document.createElement('p');
                titleEl.className = 'text-xs font-bold text-slate-800 truncate';
                titleEl.textContent = file.name;

                const subEl = document.createElement('p');
                subEl.className = 'text-[11px] font-medium text-emerald-800/80 mt-0.5';
                subEl.textContent = isImageFile(file) ? `Foto • ${sizeMb} MB` : `Berkas • ${sizeMb} MB`;

                metaBox.appendChild(titleEl);
                metaBox.appendChild(subEl);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'w-8 h-8 rounded-lg bg-white/90 hover:bg-rose-50 text-rose-600 border border-rose-200/70 flex items-center justify-center shrink-0 cursor-pointer transition';
                removeBtn.title = 'Hapus berkas ini';
                removeBtn.setAttribute('aria-label', 'Hapus berkas ini');
                removeBtn.innerHTML = '<span class="material-symbols-outlined text-[16px]">close</span>';
                removeBtn.addEventListener('click', function () {
                    accumulatedFiles = accumulatedFiles.filter((_, i) => i !== idx);
                    syncInputFiles();
                    renderSelectedFiles();
                });

                row.appendChild(metaBox);
                row.appendChild(removeBtn);
                filePreviewBox.appendChild(row);
            });

            document.getElementById('btn_clear_selected_files')?.addEventListener('click', function () {
                accumulatedFiles = [];
                fileInput.value = '';
                syncInputFiles();
                renderSelectedFiles();
            });
        }

        function resetCreateSubmitState() {
            isSubmittingCreate = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.removeAttribute('aria-busy');
            }
            if (submitIcon) submitIcon.textContent = 'send';
            if (submitText) submitText.textContent = 'Kirim Pengajuan';
        }

        createForm?.addEventListener('submit', function (e) {
            if (isSubmittingCreate) {
                e.preventDefault();
                return;
            }

            if (typeof createForm.checkValidity === 'function' && !createForm.checkValidity()) {
                return;
            }

            isSubmittingCreate = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }
            if (submitIcon) submitIcon.textContent = 'hourglass_top';
            if (submitText) submitText.textContent = 'Mengirim...';
        });

        window.addEventListener('pageshow', resetCreateSubmitState);

        requestTypeCards.forEach((card) => {
            card.addEventListener('click', function () {
                const val = card.getAttribute('data-req-option');
                if (!val || !requestTypeInput) return;
                requestTypeInput.value = val;
                handleRequestTypeChange();
            });
        });

        select?.addEventListener('change', updateFormState);
        startDate?.addEventListener('change', function () {
            const reqType = requestTypeInput ? requestTypeInput.value : 'full_day';
            if (reqType !== 'full_day' && endDate) {
                endDate.value = startDate.value;
            }
        });

        reasonTextarea?.addEventListener('input', function () {
            autoResizeTextarea(reasonTextarea);
        });

        fileInput?.addEventListener('change', function () {
            const picked = Array.from(fileInput.files || []);
            if (picked.length === 0) return;

            if (typeof DataTransfer === 'undefined') {
                accumulatedFiles = picked;
                renderSelectedFiles();
                return;
            }

            const existingKeys = new Set(accumulatedFiles.map(getFileKey));
            picked.forEach((f) => {
                const key = getFileKey(f);
                if (!existingKeys.has(key)) {
                    accumulatedFiles.push(f);
                    existingKeys.add(key);
                }
            });

            syncInputFiles();
            renderSelectedFiles();
        });

        updateFormState();
        autoResizeTextarea(reasonTextarea);
    })();
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/shared/time-off/create.blade.php ENDPATH**/ ?>
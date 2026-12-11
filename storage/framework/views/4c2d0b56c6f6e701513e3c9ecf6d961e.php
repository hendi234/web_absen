

<?php $__env->startSection('title', 'Tambah Karyawan / Atasan'); ?>

<?php
$isSuperAdmin = (int) (auth()->user()->id_roles ?? 0) === 1;
$routePrefix = $isSuperAdmin ? 'superadmin.' : 'admin.';
$errorTranslations = [
'validation.unique' => 'Data ini sudah terdaftar (Email atau NIP sudah digunakan).',
'validation.required' => 'Kolom ini wajib diisi.',
'validation.email' => 'Format penulisan email tidak valid.',
'validation.min.string' => 'Jumlah karakter terlalu pendek.',
'validation.confirmed' => 'Konfirmasi password tidak cocok.',
];
$customRouteUrl = \Illuminate\Support\Facades\Route::has('superadmin.approval-routes.index')
? route('superadmin.approval-routes.index')
: url('/superadmin/approval-routes');
$initPosition = (string) old('position', '');
$initDivision = (string) old('division_id', '');
$initAtasan = (string) old('atasan_id', '');
$routingService = app(\App\Services\ApprovalRoutingService::class);

$atasanOptions = collect($atasans ?? [])->map(function ($atasanOpt) use ($routingService) {
$roleBadge = (int) ($atasanOpt->user?->id_roles ?? 0) === 5 ? 'Owner/Management' : 'Atasan';
$lvl = $routingService->resolvePositionLevel($atasanOpt);
$jabatanLabel = trim((string) ($atasanOpt->position ?? '')) ?: $roleBadge;
$jabatanLower = strtolower($jabatanLabel);

$isKepalaGudang = (bool) preg_match('/\b(kepala\s*gudang|kep\.?\s*gudang|ka\.?\s*gudang)\b/i', $jabatanLower);
$isSpvJabatan = (bool) preg_match('/\b(spv|supervisor)\b/i', $jabatanLower)
&& !preg_match('/\b(head|manager|manajer|bm|branch\s*manager|kepala\s*departemen|gm)\b/i', $jabatanLower);

if ($roleBadge === 'Owner/Management') {
$jenjangBadge = 'Owner/Management';
$filterKey = 'Owner/Management';
} elseif ($lvl >= \App\Services\ApprovalRoutingService::LEVEL_MANAGER) {
$jenjangBadge = 'Manager/Head';
$filterKey = 'Manager/Head';
} elseif ($isKepalaGudang) {
$jenjangBadge = 'Kepala Gudang';
$filterKey = 'Kepala Gudang';
} elseif ($isSpvJabatan || $lvl === \App\Services\ApprovalRoutingService::LEVEL_SPV) {
$jenjangBadge = 'SPV';
$filterKey = 'SPV';
} else {
$jenjangBadge = $roleBadge;
$filterKey = $roleBadge;
}

$divisiLabel = $atasanOpt->division?->name ?? '-';
$nipLabel = $atasanOpt->nip ?? '-';

return [
'id' => (string) $atasanOpt->id,
'name' => (string) $atasanOpt->name,
'nip' => (string) $nipLabel,
'position' => (string) $jabatanLabel,
'level_badge' => (string) $jenjangBadge,
'filter_key' => (string) $filterKey,
'division' => (string) $divisiLabel,
'search_text' => strtolower(trim($atasanOpt->name . ' ' . $nipLabel . ' ' . $jabatanLabel . ' ' . $jenjangBadge . ' ' .
$divisiLabel)),
];
})->values()->all();
?>

<?php $__env->startSection('content'); ?>
<div class="w-full space-y-5 pb-10" x-data="{
        positionText: <?php echo \Illuminate\Support\Js::from($initPosition)->toHtml() ?>,
        divisionId: '<?php echo e($initDivision); ?>',
        atasanId: '<?php echo e($initAtasan); ?>',
        divisionsWithManager: <?php echo \Illuminate\Support\Js::from($divisionsWithManagerIds ?? [])->toHtml() ?>,
        customRouteDivisions: <?php echo \Illuminate\Support\Js::from($customRouteDivisionIds ?? [])->toHtml() ?>,
        init() {
            const posEl = this.$el.querySelector('input[name=\'position\']');
            const divEl = this.$el.querySelector('select[name=\'division_id\']');
            const atasanEl = this.$el.querySelector('input[name=\'atasan_id\']');

            if (posEl) posEl.addEventListener('input', (e) => this.positionText = String(e.target.value || ''));
            if (divEl) divEl.addEventListener('change', (e) => this.divisionId = String(e.target.value || ''));
            if (atasanEl) atasanEl.addEventListener('change', (e) => this.atasanId = String(e.target.value || ''));
        },
        get isSpvPosition() {
            const p = this.positionText.toLowerCase();
            return /\b(spv|supervisor|leader|lead|kepala\s*gudang|kep\.?\s*gudang|koordinator|coord)\b/i.test(p)
                && !/\b(head|manager|manajer|bm|branch\s*manager|kepala\s*departemen|gm)\b/i.test(p);
        },
        get showSpvWarning() {
            if (!this.isSpvPosition || !this.divisionId || this.atasanId !== '') {
                return false;
            }
            const hasMgr = this.divisionsWithManager.includes(Number(this.divisionId));
            const hasDivRoute = this.customRouteDivisions.includes(Number(this.divisionId));
            return !hasMgr && !hasDivRoute;
        }
    }">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-5 md:p-6 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-3.5">
                <a href="<?php echo e(route($routePrefix . 'employees.index')); ?>"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Tambah Karyawan / Atasan
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            MASTER KARYAWAN
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Buat akun baru untuk karyawan atau atasan, atur divisi, posisi/jabatan, shift, lokasi absen, dan
                        pemindaian wajah.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="<?php echo e(route($routePrefix . 'employees.index')); ?>"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Karyawan
                </a>
            </div>
        </div>
    </div>

    <!-- PERINGATAN SPV TANPA MANAGER / HEAD -->
    <div x-show="showSpvWarning" x-cloak
        class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-950 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-amber-600 text-xl shrink-0 mt-0.5">warning</span>
                <div class="text-xs sm:text-sm space-y-1">
                    <p class="font-bold text-amber-900">
                        Pengajuan SPV Perlu Jalur ke Owner dengan Persetujuan Super Admin
                    </p>
                    <p class="text-amber-800 leading-relaxed">
                        SPV ini belum memiliki Manager / Head di divisinya dan Atasan Langsung masih kosong.
                        Pengajuannya dapat diarahkan ke <strong>Owner BD</strong> atau <strong>Owner Utama</strong>,
                        tetapi memerlukan persetujuan serta pengaturan jalur oleh <strong>Super Admin</strong> terlebih
                        dahulu agar pengajuan izin, cuti, lembur, dan lainnya memiliki jalur persetujuan yang jelas.
                    </p>
                </div>
            </div>
            <?php if($isSuperAdmin): ?>
            <a href="<?php echo e($customRouteUrl); ?>"
                class="inline-flex items-center gap-1.5 shrink-0 rounded-xl bg-amber-600 hover:bg-amber-700 px-3.5 py-2 text-xs font-bold text-white transition">
                <span class="material-symbols-outlined text-sm">alt_route</span>
                Atur Custom Rute
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ALERT ERROR -->
    <?php if($errors->any()): ?>
    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm">
        <div class="flex items-center gap-2 font-bold text-sm mb-1">
            <span class="material-symbols-outlined text-base text-red-600">error</span>
            Terjadi kesalahan pengisian data:
        </div>
        <ul class="list-disc list-inside text-xs space-y-1 pl-1">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li><?php echo e($errorTranslations[$error] ?? $error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- FORM CARD -->
    <div class="bg-white rounded-2xl p-5 md:p-6 shadow-sm border border-gray-200/80 w-full">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-gray-800">Formulir Akun &amp; Profil Pegawai</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Lengkapi identitas, posisi/jabatan &amp; divisi, cabang, aturan GPS absen, dan kredensial login.
                </p>
            </div>
            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                * Wajib diisi
            </span>
        </div>

        <form action="<?php echo e(route($routePrefix . 'employees.store')); ?>" method="POST" enctype="multipart/form-data"
            class="space-y-5">
            <?php echo csrf_field(); ?>

            <input type="hidden" name="face_descriptor" id="face_descriptor">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="<?php echo e(old('name')); ?>" placeholder="Nama lengkap" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-[11px] text-gray-400 mt-1">Nama yang tampil di profil, rekap absen, dan daftar
                        persetujuan.</p>
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($errorTranslations[$message] ?? $message); ?>

                    </p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        NIP <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nip" value="<?php echo e(old('nip')); ?>" placeholder="NIP (max 16 karakter)" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['nip'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-[11px] text-gray-400 mt-1">Nomor induk pegawai unik (maksimal 16 karakter).</p>
                    <?php $__errorArgs = ['nip'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($errorTranslations[$message] ?? $message); ?>

                    </p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        ID Mesin / Finger ID <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <input type="text" name="finger_id" value="<?php echo e(old('finger_id')); ?>" placeholder="PIN mesin Finger Spot (kosongkan jika sama dengan NIP)"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['finger_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-[11px] text-gray-400 mt-1">Digunakan untuk pencocokan saat import Excel mesin Finger Spot. Fallback otomatis ke NIP jika kosong.</p>
                    <?php $__errorArgs = ['finger_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Email Login <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="email@domain.com" required
                        autocomplete="username"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-[11px] text-gray-400 mt-1">Email untuk login akun dan menerima notifikasi.</p>
                    <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($errorTranslations[$message] ?? $message); ?>

                    </p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Posisi / Jabatan
                    </label>
                    <input type="text" name="position" value="<?php echo e(old('position')); ?>"
                        placeholder="Contoh: Teknisi Lapangan, Staff Finance, SPV Finance, Head Of FA and Purchase"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['position'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-[11px] text-gray-400 mt-1">Dipakai untuk identitas profil, laporan, serta pembacaan
                        otomatis jenjang jabatan (SPV / Kepala Gudang / Manager / Head / Staff).
                    </p>
                    <?php $__errorArgs = ['position'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Status Pegawai <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <option value="Aktif" <?php echo e(old('status')=='Aktif' ? 'selected' : ''); ?>>Aktif (Bisa login &amp;
                            absen)</option>
                        <option value="Resign" <?php echo e(old('status')=='Resign' ? 'selected' : ''); ?>>Resign (Nonaktif
                            operasional)</option>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Status aktif/nonaktif pegawai di sistem.</p>
                    <?php $__errorArgs = ['status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Divisi <span class="text-rose-500">*</span>
                    </label>
                    <select name="division_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['division_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <option value="">Pilih Divisi</option>
                        <?php $__currentLoopData = $divisions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $division): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($division->id); ?>" <?php echo e(old('division_id')==$division->id ? 'selected' : ''); ?>><?php echo e($division->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Penggerak utama jalur persetujuan otomatis per divisi
                        dan laporan divisi.</p>
                    <?php $__errorArgs = ['division_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                
                <div x-data="atasanCombobox({
                        options: window.__atasanOptions || [],
                        initialValue: window.__initAtasanId || '',
                        defaultLabel: '-- Kosongkan (Otomatis per Divisi & Posisi) --'
                    })" @click.outside="close()" @keydown.escape.prevent="close()" class="relative">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Atasan Langsung <span class="text-gray-400 font-normal normal-case">(Opsional / Override)</span>
                    </label>

                    <input type="hidden" name="atasan_id" x-ref="hiddenInput" :value="selectedId">

                    <div class="relative flex items-center">
                        <span
                            class="material-symbols-outlined text-gray-400 text-lg absolute left-3 pointer-events-none">search</span>

                        <input type="text" x-ref="searchInput" :value="open ? search : selectedSummary"
                            @focus="openDropdown()"
                            @input="open = true; search = $event.target.value; highlightedIndex = 0;"
                            @keydown.arrow-down.prevent="moveHighlight(1)" @keydown.arrow-up.prevent="moveHighlight(-1)"
                            @keydown.enter.prevent="selectHighlighted()"
                            placeholder="Ketik nama, NIP, jabatan, atau divisi..." autocomplete="off"
                            class="w-full pl-9 pr-16 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 truncate">

                        <div class="absolute right-2 flex items-center gap-0.5">
                            <button type="button" x-show="selectedId !== ''" x-cloak @click.stop="clearSelection()"
                                title="Kosongkan (Mode Otomatis)" aria-label="Kosongkan pilihan atasan langsung"
                                class="p-1 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 transition">
                                <span class="material-symbols-outlined text-base leading-none">close</span>
                            </button>
                            <button type="button" @click.stop="toggleDropdown()"
                                aria-label="Buka atau tutup daftar atasan langsung"
                                class="p-1 rounded-lg text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 transition">
                                <span
                                    class="material-symbols-outlined text-lg leading-none transition-transform duration-150"
                                    :class="open ? 'rotate-180' : ''">expand_more</span>
                            </button>
                        </div>
                    </div>

                    <!-- Dropdown List -->
                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-1"
                        class="absolute z-40 mt-1.5 w-full rounded-2xl border border-gray-200 bg-white shadow-xl overflow-hidden">

                        <!-- Quick Filter Jenjang Chips -->
                        <div
                            class="px-3 py-2 bg-slate-50/90 border-b border-gray-100 flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-1 flex-wrap">
                                <button type="button" @click="setJenjangFilter('ALL')"
                                    :class="jenjangFilter === 'ALL' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    Semua
                                </button>
                                <button type="button" @click="setJenjangFilter('SPV')"
                                    :class="jenjangFilter === 'SPV' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    SPV
                                </button>
                                <button type="button" @click="setJenjangFilter('Kepala Gudang')"
                                    :class="jenjangFilter === 'Kepala Gudang' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    Kepala Gudang
                                </button>
                                <button type="button" @click="setJenjangFilter('Manager/Head')"
                                    :class="jenjangFilter === 'Manager/Head' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    Head / Manager
                                </button>
                            </div>
                            <span class="text-[10px] font-semibold text-gray-500"
                                x-text="filteredOptions.length + ' hasil'"></span>
                        </div>

                        <div x-ref="listContainer" class="max-h-64 overflow-y-auto divide-y divide-gray-100">
                            <!-- Opsi Otomatis / Kosongkan -->
                            <button type="button" @click="clearSelection()"
                                :class="selectedId === '' ? 'bg-emerald-50/80 text-emerald-900' : 'text-gray-700 hover:bg-gray-50'"
                                class="w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-2 transition">
                                <div>
                                    <div class="text-xs font-bold flex items-center gap-1.5">
                                        <span
                                            class="material-symbols-outlined text-sm text-emerald-600">auto_awesome</span>
                                        <span>-- Kosongkan (Otomatis per Divisi &amp; Posisi) --</span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5 pl-5">
                                        Gunakan jalur jenjang otomatis &amp; custom rute aktif
                                    </div>
                                </div>
                                <span x-show="selectedId === ''"
                                    class="material-symbols-outlined text-base text-emerald-600 shrink-0">check_circle</span>
                            </button>

                            <!-- Hasil Pencarian -->
                            <template x-for="(opt, idx) in filteredOptions" :key="opt.id">
                                <button type="button" :data-idx="idx" @click="selectOption(opt)"
                                    @mouseenter="highlightedIndex = idx" :class="{
                                        'bg-emerald-50 text-emerald-950': selectedId === opt.id,
                                        'bg-gray-100/80': selectedId !== opt.id && highlightedIndex === idx,
                                        'hover:bg-gray-50': selectedId !== opt.id && highlightedIndex !== idx
                                    }"
                                    class="w-full text-left px-3.5 py-2.5 transition flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-bold text-gray-900" x-text="opt.name"></span>
                                            <span class="text-[11px] font-medium text-gray-500"
                                                x-text="'(' + opt.nip + ')'"></span>
                                        </div>
                                        <div class="mt-1 flex items-center gap-1.5 flex-wrap text-[11px]">
                                            <span class="font-semibold text-gray-700" x-text="opt.position"></span>
                                            <span class="text-gray-300">&bull;</span>
                                            <span
                                                :class="opt.filter_key === 'Kepala Gudang' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100/80 text-emerald-800'"
                                                class="px-1.5 py-0.5 rounded-md font-semibold text-[10px]"
                                                x-text="opt.level_badge"></span>
                                            <span
                                                class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-medium text-[10px]"
                                                x-text="opt.division"></span>
                                        </div>
                                    </div>
                                    <span x-show="selectedId === opt.id"
                                        class="material-symbols-outlined text-base text-emerald-600 shrink-0 mt-0.5">check_circle</span>
                                </button>
                            </template>

                            <!-- Empty State -->
                            <div x-show="filteredOptions.length === 0"
                                class="px-4 py-6 text-center text-xs text-gray-500">
                                Tidak ada atasan yang cocok dengan filter/pencarian ini.
                            </div>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-500 mt-1">
                        Kosongkan untuk mengikuti alur otomatis per <strong>Divisi &amp; Posisi Jabatan</strong>. Isi
                        hanya jika perlu override / pemisah tim khusus.
                    </p>
                </div>
                

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Cabang <span class="text-rose-500">*</span>
                    </label>
                    <select name="cabang_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['cabang_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <option value="">Pilih Cabang</option>
                        <?php $__currentLoopData = $cabangs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cabang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($cabang->id); ?>" <?php echo e(old('cabang_id')==$cabang->id ? 'selected' : ''); ?>><?php echo e($cabang->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Menentukan radius lokasi kantor, zona waktu, dan rekap
                        cabang.</p>
                    <?php $__errorArgs = ['cabang_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Shift Kerja <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <select name="shift_id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['shift_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <option value="">-- Tanpa Shift / Jadwal Fleksibel --</option>
                        <?php $__currentLoopData = $shifts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $shift): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($shift->id); ?>" <?php echo e(old('shift_id')==$shift->id ? 'selected' : ''); ?>>
                            <?php echo e($shift->nama_shift); ?> (<?php echo e(\Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')); ?> - <?php echo e(\Carbon\Carbon::parse($shift->jam_pulang)->format('H:i')); ?>)
                        </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Dipakai untuk menghitung keterlambatan dan pulang cepat.
                    </p>
                    <?php $__errorArgs = ['shift_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Role Akses Sistem <span class="text-rose-500">*</span>
                    </label>
                    <select name="role_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['role_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <option value="">Pilih Role</option>
                        <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($role->id); ?>" <?php echo e(old('role_id')==$role->id ? 'selected' : ''); ?>><?php echo e($role->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">
                        <strong>Karyawan</strong>: hanya pengajuan &amp; data sendiri. <strong>Atasan</strong>:
                        pengajuan sendiri + menu persetujuan &amp; cek tim.
                    </p>
                    <?php $__errorArgs = ['role_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div class="md:col-span-2 lg:col-span-2 flex items-center">
                    <div
                        class="w-full rounded-2xl border border-emerald-200/80 bg-emerald-50/60 p-3.5 text-xs text-emerald-950">
                        <div class="flex items-start gap-2.5">
                            <span
                                class="material-symbols-outlined text-emerald-700 text-lg shrink-0 mt-0.5">route</span>
                            <div class="space-y-1">
                                <p class="font-bold text-emerald-900">Cara Kerja Jalur Persetujuan</p>
                                <p class="text-emerald-800 leading-relaxed">
                                    1. <strong>Custom Rute Approval</strong> aktif diprioritaskan paling awal.
                                    2. Jika <strong>Atasan Langsung</strong> diisi, jalur mengikuti rantai atasan
                                    tersebut.
                                    3. Jika <strong>Atasan Langsung</strong> dikosongkan, sistem membaca jenjang dari
                                    <strong>Posisi / Jabatan</strong> &amp; <strong>Divisi</strong> yang sama
                                    (Staff/Lapangan &rarr; SPV/Kepala Gudang/Manager; SPV/Kepala Gudang &rarr;
                                    Manager/Head), lalu ke <strong>Owner BD</strong> atau <strong>Owner Utama</strong>
                                    (atau menggunakan <strong>Custom Rute Approval</strong> bila SPV/Kepala Gudang belum
                                    memiliki Manager/Head di divisinya).
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                
                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Pengaturan Lokasi Absen (GPS) <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="is_office_bound" value="1" required class="peer sr-only" <?php echo e(old('is_office_bound', '1' )=='1' ? 'checked' : ''); ?>>
                            <div
                                class="p-3.5 rounded-2xl border-2 border-gray-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/50 transition-all">
                                <p class="font-bold text-gray-800 text-sm">On Lokasi (Kantor)</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Wajib absen di dalam radius GPS cabang. Jika di luar radius, absen ditolak.
                                </p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="is_office_bound" value="0" class="peer sr-only" <?php echo e(old('is_office_bound')=='0' ? 'checked' : ''); ?>>
                            <div
                                class="p-3.5 rounded-2xl border-2 border-gray-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/50 transition-all">
                                <p class="font-bold text-gray-800 text-sm">Off Lokasi (Lapangan)</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Bisa absen di luar radius kantor; titik GPS tetap dicatat untuk pemantauan.
                                </p>
                            </div>
                        </label>
                    </div>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Pendidikan Terakhir
                    </label>
                    <input type="text" name="education" value="<?php echo e(old('education')); ?>"
                        placeholder="Contoh: S1 Sistem Informasi / SMK"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['education'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <?php $__errorArgs = ['education'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Tanggal Bergabung
                    </label>
                    <input type="date" name="join_date" value="<?php echo e(old('join_date', date('Y-m-d'))); ?>"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['join_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <p class="text-[11px] text-gray-400 mt-1">Dipakai sebagai acuan masa kerja dan hitungan cuti.</p>
                    <?php $__errorArgs = ['join_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Password Awal <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" name="password" id="password" placeholder="Minimal 6 karakter" required
                            autocomplete="new-password"
                            class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <button type="button" onclick="togglePasswordVisibility('password', 'icon-password')"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-emerald-700 transition focus:outline-none"
                            title="Lihat / Sembunyikan Password" aria-label="Lihat atau sembunyikan password">
                            <span id="icon-password" class="material-symbols-outlined text-xl">visibility</span>
                        </button>
                    </div>
                    <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($errorTranslations[$message] ?? $message); ?>

                    </p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Konfirmasi Password Awal <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            placeholder="Ulangi password" required autocomplete="new-password"
                            class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                        <button type="button"
                            onclick="togglePasswordVisibility('password_confirmation', 'icon-password-confirmation')"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-emerald-700 transition focus:outline-none"
                            title="Lihat / Sembunyikan Konfirmasi Password"
                            aria-label="Lihat atau sembunyikan konfirmasi password">
                            <span id="icon-password-confirmation"
                                class="material-symbols-outlined text-xl">visibility</span>
                        </button>
                    </div>
                </div>

                
                <div class="md:col-span-2 lg:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Foto Profil &amp; Referensi Wajah
                    </label>
                    <div
                        class="flex flex-col sm:flex-row items-center gap-4 p-4 bg-gray-50/80 rounded-2xl border border-gray-200/80">
                        <img src="https://ui-avatars.com/api/?name=User&background=047857&color=fff&size=80"
                            alt="Avatar"
                            class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-sm shrink-0"
                            id="avatarPreview">
                        <div class="flex-1 w-full">
                            <input type="file" name="avatar_url" accept="image/*" id="avatarInput"
                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 cursor-pointer">
                            <p class="text-xs text-gray-400 mt-1">
                                Maksimal 2MB, format: JPG, PNG, WebP. Gunakan foto wajah menghadap depan yang jelas
                                untuk pencocokan wajah saat absen.
                            </p>
                            <div id="face-loading-text" class="hidden mt-2 p-2.5 rounded-xl border text-xs font-medium">
                            </div>
                            <?php $__errorArgs = ['avatar_url'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="flex flex-wrap items-center justify-end gap-3 pt-5 border-t border-gray-100">
                <a href="<?php echo e(route($routePrefix . 'employees.index')); ?>"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-600 font-semibold hover:bg-gray-50 transition-all text-sm">
                    <span class="material-symbols-outlined text-base">close</span>
                    Batal
                </a>
                <button type="submit" id="submitBtn"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl shadow-sm transition-all text-sm">
                    <span class="material-symbols-outlined text-base">save</span>
                    Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

<?php $__env->startPush('scripts'); ?>
<script type="application/json"
    id="atasan-options-data"><?php echo json_encode($atasanOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>
<script type="application/json"
    id="init-atasan-data"><?php echo json_encode($initAtasan, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>
<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
<script>
    (function hydrateAtasanGlobals() {
        const optionsEl = document.getElementById('atasan-options-data');
        const initEl = document.getElementById('init-atasan-data');
        try {
            window.__atasanOptions = optionsEl ? JSON.parse(optionsEl.textContent || '[]') : [];
        } catch (e) {
            window.__atasanOptions = [];
        }
        try {
            window.__initAtasanId = initEl ? JSON.parse(initEl.textContent || '""') : '';
        } catch (e) {
            window.__initAtasanId = '';
        }
    })();

    function atasanCombobox({ options, initialValue, defaultLabel }) {
        return {
            options: Array.isArray(options) ? options : [],
            selectedId: String(initialValue || ''),
            defaultLabel: defaultLabel || '-- Kosongkan (Otomatis per Divisi & Posisi) --',
            open: false,
            search: '',
            jenjangFilter: 'ALL',
            highlightedIndex: 0,
            get selectedOption() {
                return this.options.find((item) => String(item.id) === String(this.selectedId)) || null;
            },
            get selectedSummary() {
                if (!this.selectedOption) return this.defaultLabel;
                return `${this.selectedOption.name} (${this.selectedOption.nip}) · [${this.selectedOption.level_badge}] ${this.selectedOption.division}`;
            },
            get filteredOptions() {
                const q = String(this.search || '').trim().toLowerCase();
                const terms = q ? q.split(/\s+/).filter(Boolean) : [];

                return this.options.filter((item) => {
                    if (this.jenjangFilter !== 'ALL' && item.filter_key !== this.jenjangFilter) {
                        return false;
                    }
                    if (terms.length > 0) {
                        return terms.every((t) => item.search_text.includes(t));
                    }
                    return true;
                });
            },
            setJenjangFilter(filterKey) {
                this.jenjangFilter = filterKey;
                this.highlightedIndex = 0;
                this.$nextTick(() => this.scrollHighlightedIntoView());
            },
            openDropdown() {
                this.open = true;
                this.search = '';
                this.jenjangFilter = 'ALL';
                this.highlightedIndex = 0;
            },
            toggleDropdown() {
                if (this.open) {
                    this.close();
                } else {
                    this.openDropdown();
                    this.$nextTick(() => this.$refs.searchInput?.focus());
                }
            },
            close() {
                this.open = false;
                this.search = '';
            },
            emitChange() {
                this.$nextTick(() => {
                    if (this.$refs.hiddenInput) {
                        this.$refs.hiddenInput.value = this.selectedId;
                        this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            },
            selectOption(opt) {
                this.selectedId = String(opt.id);
                this.close();
                this.emitChange();
            },
            clearSelection() {
                this.selectedId = '';
                this.close();
                this.emitChange();
            },
            scrollHighlightedIntoView() {
                const container = this.$refs.listContainer;
                if (!container) return;
                const el = container.querySelector(`[data-idx="${this.highlightedIndex}"]`);
                if (el) el.scrollIntoView({ block: 'nearest' });
            },
            moveHighlight(step) {
                if (!this.open) this.open = true;
                const total = this.filteredOptions.length;
                if (total === 0) return;
                this.highlightedIndex = (this.highlightedIndex + step + total) % total;
                this.$nextTick(() => this.scrollHighlightedIntoView());
            },
            selectHighlighted() {
                if (!this.open) return;
                const target = this.filteredOptions[this.highlightedIndex];
                if (target) {
                    this.selectOption(target);
                }
            }
        };
    }

    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.textContent = 'visibility_off';
        } else {
            input.type = 'password';
            icon.textContent = 'visibility';
        }
    }

    const avatarInput = document.getElementById('avatarInput');
    const avatarPreview = document.getElementById('avatarPreview');
    const faceLoadingText = document.getElementById('face-loading-text');
    const submitBtn = document.getElementById('submitBtn');

    document.addEventListener('DOMContentLoaded', async () => {
        if (!avatarInput || !avatarPreview || !faceLoadingText || !submitBtn) return;

        const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
        try {
            await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
            await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
            await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
        } catch (error) {
            console.error("Gagal memuat model Face API", error);
        }

        avatarInput.addEventListener('change', async function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) { avatarPreview.src = event.target.result; };
                reader.readAsDataURL(file);

                submitBtn.disabled = true;
                faceLoadingText.classList.remove('hidden');
                faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-medium';
                faceLoadingText.innerHTML = 'Sedang memindai wajah...';
                document.getElementById('face_descriptor').value = "";

                try {
                    const img = await faceapi.bufferToImage(file);
                    const detection = await faceapi.detectSingleFace(img, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();

                    if (detection) {
                        document.getElementById('face_descriptor').value = JSON.stringify(Array.from(detection.descriptor));
                        submitBtn.disabled = false;
                        faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-medium';
                        faceLoadingText.innerHTML = 'Wajah berhasil dideteksi!';
                    } else {
                        submitBtn.disabled = true;
                        faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs font-medium';
                        faceLoadingText.innerHTML = 'Wajah tidak terdeteksi. Gunakan foto yang lebih jelas.';
                    }
                } catch (err) {
                    submitBtn.disabled = true;
                    faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-amber-200 bg-amber-50 text-amber-700 text-xs font-medium';
                    faceLoadingText.innerHTML = 'Gagal memproses gambar.';
                }
            } else {
                submitBtn.disabled = false;
                faceLoadingText.classList.add('hidden');
                document.getElementById('face_descriptor').value = "";
            }
        });
    });
</script>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/admin/employees/create.blade.php ENDPATH**/ ?>
<?php
$initialScope = old(
'scope_type',
isset($approvalRoute) && $approvalRoute->division_id && !$approvalRoute->employe_id
? 'division'
: 'employe'
);
$initialTarget = old('target_type', $approvalRoute->target_type ?? 'employe');

$selectedEmployeId = (string) old('employe_id', $approvalRoute->employe_id ?? '');
$selectedDivisionId = (string) old('division_id', $approvalRoute->division_id ?? '');
$selectedApproverEmployeId = (string) old('approver_employe_id', $approvalRoute->approver_employe_id ?? '');

$employeOptions = collect($employes ?? [])->map(function ($emp) {
$name = $emp->user?->name ?? ($emp->name ?? 'Tanpa Nama');
$nip = $emp->nip ?? ($emp->user?->nip ?? '-');
$div = $emp->division?->name ?? 'Tanpa Divisi';
$pos = $emp->position ?? '';
$label = "{$name} ({$nip}) - {$div}";
return [
'id' => (string) $emp->id,
'name' => $name,
'nip' => $nip,
'division' => $div,
'position' => $pos,
'label' => $label,
'search' => strtolower($label . ' ' . $pos),
];
})->values();

$approverOptions = collect($approvers ?? [])->map(function ($appItem) {
$name = $appItem->user?->name ?? ($appItem->name ?? 'Tanpa Nama');
$nip = $appItem->nip ?? ($appItem->user?->nip ?? '-');
$div = $appItem->division?->name ?? '-';
$roleLabel = ($appItem->user?->id_roles ?? null) == 5 ? 'Owner/Management' : 'Atasan';
$label = "{$name} ({$roleLabel}) - {$div}";
return [
'id' => (string) $appItem->id,
'name' => $name,
'nip' => $nip,
'division' => $div,
'role_label' => $roleLabel,
'label' => $label,
'search' => strtolower($label . ' ' . $nip . ' ' . ($appItem->position ?? '')),
];
})->values();
?>

<script>
    if (typeof window.approvalRouteSearchSelect !== 'function') {
        window.approvalRouteSearchSelect = function ({ options = [], selectedId = '', placeholder = 'Ketik nama atau NIP...' }) {
            return {
                open: false,
                query: '',
                options: options,
                selectedId: String(selectedId || ''),
                placeholder: placeholder,
                init() {
                    this.syncFromSelected();
                },
                syncFromSelected() {
                    const found = this.options.find(o => String(o.id) === String(this.selectedId));
                    this.query = found ? found.label : '';
                },
                get filteredOptions() {
                    const q = this.query.trim().toLowerCase();
                    if (!q) return this.options.slice(0, 100);
                    return this.options.filter(o => o.search.includes(q)).slice(0, 100);
                },
                choose(opt) {
                    this.selectedId = String(opt.id);
                    this.query = opt.label;
                    this.open = false;
                },
                clear() {
                    this.selectedId = '';
                    this.query = '';
                    this.open = true;
                },
                onBlur() {
                    setTimeout(() => {
                        this.open = false;
                        this.syncFromSelected();
                    }, 160);
                }
            };
        };
    }
</script>

<div class="space-y-6" x-data="{ scopeType: <?php echo \Illuminate\Support\Js::from($initialScope)->toHtml() ?>, targetType: <?php echo \Illuminate\Support\Js::from($initialTarget)->toHtml() ?> }">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        
        <div>
            <label for="scope_type" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
                Berlaku Untuk <span class="text-rose-500">*</span>
            </label>
            <select id="scope_type" name="scope_type" x-model="scopeType"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">
                <option value="employe">Per Karyawan</option>
                <option value="division">Per Divisi</option>
            </select>
        </div>

        
        <div>
            <label for="request_type" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
                Tipe Pengajuan <span class="text-rose-500">*</span>
            </label>
            <select id="request_type" name="request_type"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">
                <?php $__currentLoopData = $requestTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($key); ?>" <?php echo e(old('request_type', $approvalRoute->request_type ?? 'all') === $key ?
                    'selected' : ''); ?>>
                    <?php echo e($label); ?>

                </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['request_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

    
    <div x-show="scopeType === 'employe'" x-cloak x-data="approvalRouteSearchSelect({
            options: <?php echo \Illuminate\Support\Js::from($employeOptions)->toHtml() ?>,
            selectedId: <?php echo \Illuminate\Support\Js::from($selectedEmployeId)->toHtml() ?>,
            placeholder: 'Ketik nama karyawan, NIP, atau divisi...'
        })" class="relative">
        <label for="employe_search_box"
            class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
            Karyawan Pengaju <span class="text-rose-500">*</span>
        </label>
        <input type="hidden" name="employe_id" :value="selectedId">

        <div class="relative">
            <span
                class="material-symbols-outlined text-slate-400 text-lg absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                person_search
            </span>
            <input id="employe_search_box" type="text" x-model="query" @focus="open = true"
                @input="open = true; selectedId = ''" @blur="onBlur()" :placeholder="placeholder" autocomplete="off"
                class="w-full pl-10 pr-16 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">

            <div class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                <button type="button" x-show="query.length > 0" @mousedown.prevent="clear()" title="Bersihkan pilihan"
                    class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
                <button type="button" @mousedown.prevent="open = !open"
                    class="p-1 rounded-lg text-slate-400 hover:text-slate-700 transition cursor-pointer">
                    <span class="material-symbols-outlined text-lg">expand_more</span>
                </button>
            </div>
        </div>

        <div x-show="open" x-cloak
            class="absolute z-40 mt-1.5 w-full max-h-64 overflow-y-auto rounded-xl bg-white border border-slate-200 shadow-xl divide-y divide-slate-100">
            <template x-for="opt in filteredOptions" :key="opt.id">
                <button type="button" @mousedown.prevent="choose(opt)"
                    class="w-full px-4 py-2.5 text-left hover:bg-emerald-50/80 transition flex items-center justify-between gap-3 cursor-pointer"
                    :class="String(selectedId) === String(opt.id) ? 'bg-emerald-50' : ''">
                    <div>
                        <div class="text-xs font-extrabold text-slate-800" x-text="opt.name"></div>
                        <div class="text-[11px] text-slate-500"
                            x-text="'NIP: ' + opt.nip + ' · ' + opt.division + (opt.position ? ' · ' + opt.position : '')">
                        </div>
                    </div>
                    <span x-show="String(selectedId) === String(opt.id)"
                        class="material-symbols-outlined text-emerald-600 text-base shrink-0">check_circle</span>
                </button>
            </template>
            <div x-show="filteredOptions.length === 0" class="px-4 py-4 text-xs text-slate-400 text-center">
                Karyawan tidak ditemukan. Coba ketik nama atau NIP lain.
            </div>
        </div>
        <?php $__errorArgs = ['employe_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    
    <div x-show="scopeType === 'division'" x-cloak>
        <label for="division_id" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
            Divisi Pengaju <span class="text-rose-500">*</span>
        </label>
        <select id="division_id" name="division_id"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">
            <option value="">-- Pilih Divisi --</option>
            <?php $__currentLoopData = $divisions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $div): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($div->id); ?>" <?php echo e($selectedDivisionId===(string) $div->id ? 'selected' : ''); ?>>
                <?php echo e($div->name); ?><?php echo e($div->is_bd ? ' (BD)' : ''); ?>

            </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['division_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        
        <div>
            <label for="target_type" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
                Tujuan Persetujuan <span class="text-rose-500">*</span>
            </label>
            <select id="target_type" name="target_type" x-model="targetType"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">
                <option value="employe">Atasan Tertentu (Role 3 / Role 5)</option>
                <option value="owner_utama">Langsung ke Owner Utama (Management)</option>
                <option value="owner_bd">Langsung ke Owner BD (Management)</option>
            </select>
            <?php $__errorArgs = ['target_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        
        <div x-data="approvalRouteSearchSelect({
                options: <?php echo \Illuminate\Support\Js::from($approverOptions)->toHtml() ?>,
                selectedId: <?php echo \Illuminate\Support\Js::from($selectedApproverEmployeId)->toHtml() ?>,
                placeholder: 'Ketik nama approver / atasan...'
            })" class="relative">
            <label for="approver_search_box"
                class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
                Approver Tujuan
                <span x-show="targetType === 'employe'" class="text-rose-500">*</span>
                <span x-show="targetType !== 'employe'" class="text-slate-400 font-normal">(Opsional)</span>
            </label>
            <input type="hidden" name="approver_employe_id" :value="selectedId">

            <div class="relative">
                <span
                    class="material-symbols-outlined text-slate-400 text-lg absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                    manage_accounts
                </span>
                <input id="approver_search_box" type="text" x-model="query" @focus="open = true"
                    @input="open = true; selectedId = ''" @blur="onBlur()" :placeholder="placeholder" autocomplete="off"
                    class="w-full pl-10 pr-16 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">

                <div class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                    <button type="button" x-show="query.length > 0" @mousedown.prevent="clear()"
                        title="Bersihkan pilihan"
                        class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                    <button type="button" @mousedown.prevent="open = !open"
                        class="p-1 rounded-lg text-slate-400 hover:text-slate-700 transition cursor-pointer">
                        <span class="material-symbols-outlined text-lg">expand_more</span>
                    </button>
                </div>
            </div>

            <div x-show="open" x-cloak
                class="absolute z-40 mt-1.5 w-full max-h-64 overflow-y-auto rounded-xl bg-white border border-slate-200 shadow-xl divide-y divide-slate-100">
                <template x-for="opt in filteredOptions" :key="opt.id">
                    <button type="button" @mousedown.prevent="choose(opt)"
                        class="w-full px-4 py-2.5 text-left hover:bg-emerald-50/80 transition flex items-center justify-between gap-3 cursor-pointer"
                        :class="String(selectedId) === String(opt.id) ? 'bg-emerald-50' : ''">
                        <div>
                            <div class="text-xs font-extrabold text-slate-800" x-text="opt.name"></div>
                            <div class="text-[11px] text-slate-500"
                                x-text="opt.role_label + ' · ' + opt.division + ' · NIP: ' + opt.nip"></div>
                        </div>
                        <span x-show="String(selectedId) === String(opt.id)"
                            class="material-symbols-outlined text-emerald-600 text-base shrink-0">check_circle</span>
                    </button>
                </template>
                <div x-show="filteredOptions.length === 0" class="px-4 py-4 text-xs text-slate-400 text-center">
                    Approver tidak ditemukan.
                </div>
            </div>
            <?php $__errorArgs = ['approver_employe_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
        <label
            class="flex items-start gap-3 p-4 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-slate-50 transition cursor-pointer">
            <input type="checkbox" name="skip_intermediate" value="1" <?php echo e(old('skip_intermediate',
                $approvalRoute->skip_intermediate ?? false) ? 'checked' : ''); ?>

            class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
            <div>
                <div class="text-sm font-bold text-slate-800">Mode Lompat Level (Skip Intermediate)</div>
                <div class="text-xs text-slate-500 mt-0.5">Melewati atasan perantara di rantai <code>atasan_id</code>
                    setelah approver tujuan menyetujui.</div>
            </div>
        </label>

        <label
            class="flex items-start gap-3 p-4 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-slate-50 transition cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?php echo e(old('is_active', $approvalRoute->is_active ?? true) ?
            'checked' : ''); ?>

            class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
            <div>
                <div class="text-sm font-bold text-slate-800">Aktifkan Rute Ini</div>
                <div class="text-xs text-slate-500 mt-0.5">Jika dimatikan, pengajuan kembali mengikuti rantai
                    <code>atasan_id</code> normal.
                </div>
            </div>
        </label>
    </div>

    <div>
        <label for="notes" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
            Catatan <span class="text-slate-400 font-normal">(Opsional)</span>
        </label>
        <input id="notes" type="text" name="notes" value="<?php echo e(old('notes', $approvalRoute->notes ?? '')); ?>"
            maxlength="255" placeholder="Contoh: SPV sedang cuti, pengajuan langsung ke Manager."
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">
        <?php $__errorArgs = ['notes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
</div><?php /**PATH C:\Users\hi\web_absen\resources\views/superadmin/approval-routes/_form.blade.php ENDPATH**/ ?>
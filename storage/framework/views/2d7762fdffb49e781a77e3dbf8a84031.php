

<?php $__env->startSection('title', 'Persetujuan Cuti & Izin'); ?>

<?php $__env->startSection('content'); ?>
<?php
$formatHari = function ($val) {
$num = (float) ($val ?? 0);
$formatted = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
return $formatted === '' ? '0' : $formatted;
};

$collection = method_exists($requests, 'getCollection') ? $requests->getCollection() : collect($requests ?? []);
$approvedCollection = isset($approvedRequests)
? (method_exists($approvedRequests, 'getCollection') ? $approvedRequests->getCollection() : collect($approvedRequests))
: collect();

$totalItems = method_exists($requests, 'total') ? $requests->total() : $collection->count();
$totalApprovedItems = isset($approvedRequests) && method_exists($approvedRequests, 'total')
? $approvedRequests->total()
: $approvedCollection->count();

$cutiCount = $collection->filter(function ($row) {
$typeName = strtolower((string) (optional($row->leaveType)->name ?? $row->leave_type ?? ''));
$category = strtolower((string) (optional($row->leaveType)->category ?? ''));
return str_contains($typeName, 'cuti') || $category === 'with_balance';
})->count();

$izinCount = $collection->filter(function ($row) {
$typeName = strtolower((string) (optional($row->leaveType)->name ?? $row->leave_type ?? ''));
$category = strtolower((string) (optional($row->leaveType)->category ?? ''));
return !(str_contains($typeName, 'cuti') || $category === 'with_balance');
})->count();

$totalDays = $collection->sum(fn ($row) => (float) ($row->total_days ?? 0));
$formattedTotalDays = $formatHari($totalDays);

$selectedType = strtolower((string) request('type', 'all'));
if (!in_array($selectedType, ['all', 'cuti', 'izin'], true)) {
$selectedType = 'all';
}
$selectedSearch = (string) request('search', '');
$selectedMonth = (string) request('month', '');
$initialTab = request('tab') === 'approved' ? 'approved' : 'pending';

$approversLookup = collect($approversById ?? []);

$resolveApproverInfo = function ($item) use ($approversLookup) {
$approver = null;

if (!empty($item->manager_approved_by) && $approversLookup->has((int) $item->manager_approved_by)) {
$approver = $approversLookup->get((int) $item->manager_approved_by);
} elseif (is_object($item->managerApprovedBy ?? null)) {
$approver = $item->managerApprovedBy;
} elseif (is_object($item->approver ?? null)) {
$approver = $item->approver;
}

$name = $approver?->name
?? $approver?->user?->name
?? null;

$rawPosition = trim((string) ($approver?->position ?? ''));
$posLower = strtolower($rawPosition);

$roleBadge = null;
if ($rawPosition !== '') {
if (preg_match('/\b(spv|supervisor)\b/i', $rawPosition)) {
$roleBadge = 'SPV';
} elseif (preg_match('/\b(manager|mgr|head|kepala|gm|general manager|direktur|director)\b/i', $rawPosition)) {
$roleBadge = str_contains($posLower, 'head') ? 'Head' : 'Manager';
} else {
$roleBadge = $rawPosition;
}
} elseif (!empty($item->manager_approved_by)) {
$roleBadge = 'Atasan';
}

if (!$name && !empty($item->manager_approved_by)) {
$name = 'Approver #' . $item->manager_approved_by;
}

return [
'name' => $name ?? 'Disetujui Sistem',
'position' => $rawPosition,
'role_badge' => $roleBadge,
];
};
?>

<div x-data="{
        activeTab: '<?php echo e($initialTab); ?>',
        activeType: '<?php echo e($selectedType); ?>',
        searchQuery: <?php echo \Illuminate\Support\Js::from($selectedSearch)->toHtml() ?>,
        selectedMonth: <?php echo \Illuminate\Support\Js::from($selectedMonth)->toHtml() ?>,
        submitFilter() {
            const typeInput = document.getElementById('activeTypeInput');
            const tabInput = document.getElementById('activeTabInput');
            if (typeInput) typeInput.value = this.activeType;
            if (tabInput) tabInput.value = this.activeTab;
            document.getElementById('filterTimeOffForm')?.submit();
        },
        selectType(type) {
            this.activeType = type;
            this.$nextTick(() => this.submitFilter());
        }
    }" class="space-y-5">

    
      <div
        class="md:hidden -mx-3 -mt-3 pb-32 bg-[#f8fafc] min-h-screen">
        <div
            class="bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 text-white pt-3 pb-16 px-4 rounded-b-[28px] shadow-md">
            <div class="flex items-center justify-between gap-2">
                <a href="<?php echo e(route('atasan.dashboard')); ?>"
                    class="w-9 h-9 -ml-1 rounded-full flex items-center justify-center text-white hover:bg-white/20 active:scale-95 transition"
                    aria-label="Kembali ke Dashboard">
                    <span class="material-symbols-outlined text-[21px]">arrow_back</span>
                </a>
                <div class="text-center">
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold tracking-wide">
                        Persetujuan Level 1
                    </span>
                    <h1 class="text-[16px] font-extrabold tracking-tight mt-0.5">ACC Cuti &amp; Izin Tim</h1>
                </div>
                <a href="<?php echo e(route('atasan.overtime-approval.index')); ?>"
                    class="w-9 h-9 -mr-1 rounded-full flex items-center justify-center bg-white/15 hover:bg-white/25 text-white active:scale-95 transition"
                    title="Approve Lembur">
                    <span class="material-symbols-outlined text-[19px]">schedule</span>
                </a>
            </div>
        </div>

        <div class="px-4 -mt-11 space-y-4 relative z-10">
            <?php if(session('success')): ?>
            <div
                class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-3.5 py-2.5 rounded-2xl text-xs font-semibold flex items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 text-lg shrink-0">check_circle</span>
                <span><?php echo e(session('success')); ?></span>
            </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
            <div
                class="bg-rose-50 border border-rose-200 text-rose-900 px-3.5 py-2.5 rounded-2xl text-xs font-semibold flex items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 text-lg shrink-0">error</span>
                <span><?php echo e(session('error')); ?></span>
            </div>
            <?php endif; ?>

            
            <div class="grid grid-cols-2 gap-1.5 bg-white p-1.5 rounded-2xl border border-slate-200/90 shadow-sm">
                <button type="button" @click="activeTab = 'pending'"
                    :class="activeTab === 'pending' ? 'bg-[#0F6A3A] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                    class="py-2 px-2.5 rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">pending_actions</span>
                    <span>Menunggu (<?php echo e($totalItems); ?>)</span>
                </button>
                <button type="button" @click="activeTab = 'approved'"
                    :class="activeTab === 'approved' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                    class="py-2 px-2.5 rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">verified</span>
                    <span>Disetujui (<?php echo e($totalApprovedItems); ?>)</span>
                </button>
            </div>

            
            <div x-show="activeTab === 'pending'" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div
                        class="rounded-2xl bg-gradient-to-br from-amber-50 to-white border border-amber-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700">Menunggu</span>
                            <span class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">pending_actions</span>
                            </span>
                        </div>
                        <p class="text-2xl font-black text-amber-950 mt-2"><?php echo e($totalItems); ?></p>
                        <p class="text-[10px] text-amber-800/80 font-medium mt-0.5">Pengajuan aktif</p>
                    </div>

                    <div
                        class="rounded-2xl bg-gradient-to-br from-emerald-50 to-white border border-emerald-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Cuti</span>
                            <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">beach_access</span>
                            </span>
                        </div>
                        <p class="text-2xl font-black text-emerald-950 mt-2"><?php echo e($cutiCount); ?></p>
                        <p class="text-[10px] text-emerald-800/80 font-medium mt-0.5">Cuti tahunan/khusus</p>
                    </div>

                    <div
                        class="rounded-2xl bg-gradient-to-br from-sky-50 to-white border border-sky-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-700">Izin</span>
                            <span class="w-8 h-8 rounded-xl bg-sky-600 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">event_busy</span>
                            </span>
                        </div>
                        <p class="text-2xl font-black text-sky-950 mt-2"><?php echo e($izinCount); ?></p>
                        <p class="text-[10px] text-sky-800/80 font-medium mt-0.5">Sakit / pulang cepat</p>
                    </div>

                    <div
                        class="rounded-2xl bg-gradient-to-br from-indigo-50 to-white border border-indigo-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Durasi</span>
                            <span class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">date_range</span>
                            </span>
                        </div>
                        <p class="text-2xl font-black text-indigo-950 mt-2">
                            <?php echo e($formattedTotalDays); ?> <span class="text-xs font-bold">Hari</span>
                        </p>
                        <p class="text-[10px] text-indigo-800/80 font-medium mt-0.5">Total data tampil</p>
                    </div>
                </div>

                
                <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-sm space-y-3">
                    <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
                        <button type="button" @click="selectType('all')"
                            :class="activeType === 'all' ? 'bg-[#0F6A3A] text-white shadow-xs' : 'text-slate-600'"
                            class="flex-1 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                            Semua (<?php echo e($totalItems); ?>)
                        </button>
                        <button type="button" @click="selectType('cuti')"
                            :class="activeType === 'cuti' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600'"
                            class="flex-1 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                            Cuti
                        </button>
                        <button type="button" @click="selectType('izin')"
                            :class="activeType === 'izin' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600'"
                            class="flex-1 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                            Izin
                        </button>
                    </div>

                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-[18px] text-slate-400 absolute left-3 top-1/2 -translate-y-1/2">search</span>
                        <input type="text" x-model="searchQuery" @keydown.enter.prevent="submitFilter()"
                            placeholder="Cari nama, jabatan, jenis, atau alasan..."
                            class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#0F6A3A]">
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <input type="month" x-model="selectedMonth" @change="submitFilter()"
                            class="flex-1 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-[#0F6A3A]">
                        <button type="button" @click="submitFilter()"
                            class="px-3 py-1.5 rounded-xl bg-[#0F6A3A] text-white text-[11px] font-bold cursor-pointer">
                            Cari
                        </button>
                        <template x-if="activeType !== 'all' || searchQuery !== '' || selectedMonth !== ''">
                            <a href="<?php echo e(route('atasan.time-off-approval.index')); ?>"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold">
                                Reset
                            </a>
                        </template>
                    </div>
                </div>

                
                <div class="space-y-3">
                    <?php $__empty_1 = true; $__currentLoopData = $collection; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                    $start = $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') :
                    '-';
                    $end = $item->end_date ? \Carbon\Carbon::parse($item->end_date)->translatedFormat('d M Y') : $start;
                    $typeName = optional($item->leaveType)->name ?? $item->leave_type ?? '-';
                    $category = strtolower((string) (optional($item->leaveType)->category ?? ''));
                    $isCuti = str_contains(strtolower((string) $typeName), 'cuti') || $category === 'with_balance';
                    $rowKind = $isCuti ? 'cuti' : 'izin';
                    $employeeName = $item->employes->name ?? '-';
                    $empPosition = trim((string) ($item->employes?->position ?? $item->employes?->jabatan ?? ''));
                    $empDivision = trim((string) ($item->employes?->division?->name ?? ''));
                    $initials = collect(explode(' ', trim($employeeName)))->filter()->take(2)->map(fn ($p) =>
                    strtoupper(mb_substr($p, 0, 1)))->implode('');
                    $daysLabel = $formatHari($item->total_days ?? 1);
                    ?>
                    <div x-show="activeType === 'all' || activeType === '<?php echo e($rowKind); ?>'"
                        class="bg-white rounded-2xl border <?php echo e($isCuti ? 'border-emerald-200/80' : 'border-sky-200/80'); ?> p-4 shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div
                                    class="w-9 h-9 rounded-full <?php echo e($isCuti ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800'); ?> font-extrabold text-xs flex items-center justify-center shrink-0">
                                    <?php echo e($initials ?: 'KR'); ?>

                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 truncate"><?php echo e($employeeName); ?></p>
                                    <div class="mt-0.5 flex items-center gap-1 flex-wrap">
                                        <?php if($empPosition !== '' && $empPosition !== '-'): ?>
                                        <span
                                            class="inline-flex items-center px-1.5 py-0.2 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[9.5px] font-bold">
                                            <?php echo e($empPosition); ?>

                                        </span>
                                        <?php endif; ?>
                                        <span class="text-[10px] text-slate-500 truncate"><?php echo e($empDivision !== '' ?
                                            $empDivision : 'Divisi'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <?php if($isCuti): ?>
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> CUTI
                            </span>
                            <?php else: ?>
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-600"></span> IZIN
                            </span>
                            <?php endif; ?>
                        </div>

                        <div
                            class="<?php echo e($isCuti ? 'bg-emerald-50/50 border-emerald-100' : 'bg-sky-50/50 border-sky-100'); ?> rounded-xl p-2.5 border space-y-1 text-[11px]">
                            <p class="font-bold text-slate-800"><?php echo e($typeName); ?></p>
                            <p class="text-slate-600">
                                <?php echo e($start === $end ? $start : "{$start} s/d {$end}"); ?>

                                &bull; <strong class="<?php echo e($isCuti ? 'text-emerald-700' : 'text-sky-700'); ?>"><?php echo e($daysLabel); ?> hari</strong>
                            </p>
                            <p class="text-slate-600 line-clamp-2">
                                <span class="font-semibold text-slate-700">Alasan:</span> <?php echo e($item->reason ?: '-'); ?>

                            </p>
                        </div>

                        <div class="flex justify-end">
                            <a href="<?php echo e(route('atasan.time-off-approval.show', $item->id)); ?>"
                                class="inline-flex items-center gap-1 px-4 py-2 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white text-xs font-bold shadow-xs transition">
                                <span class="material-symbols-outlined text-[15px]">visibility</span>
                                <span>Review</span>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center shadow-sm">
                        <span class="material-symbols-outlined text-4xl text-emerald-300">event_available</span>
                        <p class="text-xs font-bold text-slate-600 mt-2">Tidak ada pengajuan Time Off</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Sesuaikan filter kategori, bulan, atau pencarian.
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            
            <div x-show="activeTab === 'approved'" class="space-y-3">
                <?php $__empty_1 = true; $__currentLoopData = $approvedCollection; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $appItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                $appStart = $appItem->start_date ? \Carbon\Carbon::parse($appItem->start_date)->translatedFormat('d M
                Y') : '-';
                $appEnd = $appItem->end_date ? \Carbon\Carbon::parse($appItem->end_date)->translatedFormat('d M Y') :
                $appStart;
                $appTypeName = optional($appItem->leaveType)->name ?? $appItem->leave_type ?? '-';
                $appEmpName = $appItem->employes->name ?? '-';
                $appEmpPosition = trim((string) ($appItem->employes?->position ?? $appItem->employes?->jabatan ?? ''));
                $appEmpDivision = trim((string) ($appItem->employes?->division?->name ?? ''));
                $appDaysLabel = $formatHari($appItem->total_days ?? 1);
                $accAt = $appItem->manager_approved_at
                ? \Carbon\Carbon::parse($appItem->manager_approved_at)->translatedFormat('d M Y H:i')
                : ($appItem->updated_at?->translatedFormat('d M Y H:i') ?? '-');
                $approverInfo = $resolveApproverInfo($appItem);
                ?>
                <div class="bg-white rounded-2xl border border-emerald-200/90 p-4 shadow-sm space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 truncate"><?php echo e($appEmpName); ?></p>
                            <div class="mt-0.5 flex items-center gap-1 flex-wrap">
                                <?php if($appEmpPosition !== '' && $appEmpPosition !== '-'): ?>
                                <span
                                    class="inline-flex items-center px-1.5 py-0.2 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[9.5px] font-bold">
                                    <?php echo e($appEmpPosition); ?>

                                </span>
                                <?php endif; ?>
                                <span class="text-[10px] text-slate-500 truncate"><?php echo e($appEmpDivision !== '' ?
                                    $appEmpDivision : 'Divisi'); ?></span>
                            </div>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0">
                            <span class="material-symbols-outlined text-[13px]">check_circle</span> Disetujui
                        </span>
                    </div>
                    <div class="bg-emerald-50/60 border border-emerald-100 rounded-xl p-2.5 text-[11px] space-y-1">
                        <p class="font-bold text-slate-800"><?php echo e($appTypeName); ?></p>
                        <p class="text-slate-600">
                            <?php echo e($appStart === $appEnd ? $appStart : "{$appStart} s/d {$appEnd}"); ?>

                            &bull; <strong class="text-emerald-700"><?php echo e($appDaysLabel); ?> hari</strong>
                        </p>
                        <div
                            class="pt-1 border-t border-emerald-200/60 flex flex-wrap items-center gap-1 text-[10px] text-slate-700">
                            <span class="text-slate-500">Di-ACC oleh:</span>
                            <strong class="text-slate-900"><?php echo e($approverInfo['name']); ?></strong>
                            <?php if($approverInfo['role_badge']): ?>
                            <span
                                class="px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 font-extrabold text-[9px]">
                                <?php echo e($approverInfo['role_badge']); ?>

                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[10px] text-slate-500">Waktu ACC: <?php echo e($accAt); ?></p>
                    </div>
                    <div class="flex justify-end">
                        <a href="<?php echo e(route('atasan.time-off-approval.show', $appItem->id)); ?>"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold transition">
                            <span class="material-symbols-outlined text-[14px]">visibility</span>
                            <span>Lihat Detail</span>
                        </a>
                    </div>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center shadow-sm">
                    <span class="material-symbols-outlined text-4xl text-slate-300">verified</span>
                    <p class="text-xs font-bold text-slate-600 mt-2">Belum ada pengajuan yang disetujui</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
</div>




<div class="hidden md:block max-w-7xl mx-auto px-2 sm:px-4 py-4 sm:py-6 space-y-6">
    
    <div
        class="relative overflow-hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white rounded-2xl shadow-md p-6">
        <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl"></div>
        <div class="pointer-events-none absolute right-32 -bottom-16 w-40 h-40 rounded-full bg-teal-300/15 blur-lg">
        </div>

        <div class="space-y-1.5 relative z-10">
            <div
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-emerald-50 text-xs font-bold">
                <span class="material-symbols-outlined text-[15px]">event_available</span>
                <span>Persetujuan Level 1 &bull; Divisi</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">
                Persetujuan Time Off / Cuti &amp; Izin
            </h1>
            <p class="text-sm text-emerald-50/90">
                Kelola pengajuan cuti/izin yang menunggu ACC serta pantau karyawan yang sudah disetujui.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start md:self-auto relative z-10">
            <a href="<?php echo e(route('atasan.dashboard')); ?>"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-bold transition">
                <span class="material-symbols-outlined text-[16px]">dashboard</span>
                <span>Dashboard</span>
            </a>
            <a href="<?php echo e(route('atasan.overtime-approval.index')); ?>"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-emerald-50 text-[#0F6A3A] text-xs font-extrabold shadow-sm transition">
                <span class="material-symbols-outlined text-[16px]">schedule</span>
                <span>Approve Lembur</span>
            </a>
        </div>
    </div>

    <?php if(session('success')): ?>
    <div
        class="bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-600 text-emerald-900 p-4 rounded-2xl text-sm flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-emerald-600 shrink-0 mt-0.5">check_circle</span>
        <div class="flex-1 font-medium"><?php echo e(session('success')); ?></div>
    </div>
    <?php endif; ?>

    <?php if(session('error')): ?>
    <div
        class="bg-rose-50 border border-rose-200 border-l-4 border-l-rose-600 text-rose-900 p-4 rounded-2xl text-sm flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-rose-600 shrink-0 mt-0.5">error</span>
        <div class="flex-1 font-medium"><?php echo e(session('error')); ?></div>
    </div>
    <?php endif; ?>

    
    <div
        class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 shadow-sm px-4 py-2.5">
        <div class="inline-flex items-center gap-2 bg-slate-100 p-1 rounded-xl">
            <button type="button" @click="activeTab = 'pending'"
                :class="activeTab === 'pending' ? 'bg-[#0F6A3A] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-lg text-xs font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">pending_actions</span>
                <span>Menunggu ACC (<?php echo e($totalItems); ?>)</span>
            </button>
            <button type="button" @click="activeTab = 'approved'"
                :class="activeTab === 'approved' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-emerald-800'"
                class="px-4 py-2 rounded-lg text-xs font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">verified</span>
                <span>Sudah Disetujui (<?php echo e($totalApprovedItems); ?>)</span>
            </button>
        </div>
        <p class="text-xs text-slate-500 font-medium">
            Karyawan yang sudah disetujui otomatis tercatat pada rekap cuti/izin dan diblokir absen pada hari cuti/izin
            penuh.
        </p>
    </div>

    
    <div x-show="activeTab === 'pending'" class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div
                class="bg-gradient-to-br from-amber-50/90 via-white to-white rounded-2xl border border-amber-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Menunggu ACC</p>
                    <p class="text-2xl font-black text-amber-950 mt-1"><?php echo e($totalItems); ?></p>
                    <p class="text-xs text-amber-800/75 font-medium mt-0.5">Total pengajuan aktif</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-500 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">pending_actions</span>
                </div>
            </div>

            <div
                class="bg-gradient-to-br from-emerald-50/90 via-white to-white rounded-2xl border border-emerald-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Pengajuan Cuti</p>
                    <p class="text-2xl font-black text-emerald-950 mt-1"><?php echo e($cutiCount); ?></p>
                    <p class="text-xs text-emerald-800/75 font-medium mt-0.5">Cuti tahunan / khusus</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">beach_access</span>
                </div>
            </div>

            <div
                class="bg-gradient-to-br from-sky-50/90 via-white to-white rounded-2xl border border-sky-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-sky-700">Pengajuan Izin</p>
                    <p class="text-2xl font-black text-sky-950 mt-1"><?php echo e($izinCount); ?></p>
                    <p class="text-xs text-sky-800/75 font-medium mt-0.5">Izin pulang cepat / sakit / dll</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-sky-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">event_busy</span>
                </div>
            </div>

            <div
                class="bg-gradient-to-br from-indigo-50/90 via-white to-white rounded-2xl border border-indigo-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-700">Akumulasi Durasi</p>
                    <p class="text-2xl font-black text-indigo-950 mt-1">
                        <?php echo e($formattedTotalDays); ?> <span class="text-sm font-bold text-indigo-700">Hari</span>
                    </p>
                    <p class="text-xs text-indigo-800/75 font-medium mt-0.5">Dari data tampil saat ini</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">date_range</span>
                </div>
            </div>
        </div>

        
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 space-y-4">
            <form method="GET" action="<?php echo e(route('atasan.time-off-approval.index')); ?>" id="filterTimeOffForm"
                class="space-y-4">
                <input type="hidden" name="type" id="activeTypeInput" :value="activeType">
                <input type="hidden" name="tab" id="activeTabInput" :value="activeTab">

                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                    <div class="inline-flex flex-wrap items-center gap-1.5 bg-slate-100/90 p-1.5 rounded-xl">
                        <button type="button" @click="selectType('all')"
                            :class="activeType === 'all' ? 'bg-[#0F6A3A] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                            Semua (<?php echo e($totalItems); ?>)
                        </button>

                        <button type="button" @click="selectType('cuti')"
                            :class="activeType === 'cuti' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-700 hover:bg-white/60'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">beach_access</span>
                            <span>Cuti</span>
                        </button>

                        <button type="button" @click="selectType('izin')"
                            :class="activeType === 'izin' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:text-sky-700 hover:bg-white/60'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">event_busy</span>
                            <span>Izin</span>
                        </button>
                    </div>

                    <template x-if="activeType !== 'all' || searchQuery !== '' || selectedMonth !== ''">
                        <a href="<?php echo e(route('atasan.time-off-approval.index')); ?>"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition">
                            <span class="material-symbols-outlined text-[15px]">restart_alt</span>
                            <span>Reset Filter</span>
                        </a>
                    </template>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-6 relative">
                        <span
                            class="material-symbols-outlined text-[18px] text-emerald-600 absolute left-3.5 top-1/2 -translate-y-1/2">search</span>
                        <input type="text" name="search" x-model="searchQuery"
                            placeholder="Cari nama karyawan, jabatan, jenis cuti/izin, atau alasan..."
                            class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-xs sm:text-sm text-slate-700 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-600 transition">
                    </div>

                    <div class="md:col-span-3">
                        <input type="month" name="month" x-model="selectedMonth"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-xs sm:text-sm text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-600 transition">
                    </div>

                    <div class="md:col-span-3 flex items-center gap-2">
                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0c552e] hover:to-emerald-700 text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">filter_alt</span>
                            <span>Terapkan Filter</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div
                class="px-5 py-3.5 border-b border-emerald-100 flex items-center justify-between bg-gradient-to-r from-emerald-50/70 via-slate-50/70 to-white">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                        Daftar Pengajuan Menunggu Persetujuan
                    </h2>
                </div>
                <span
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100/80 text-emerald-900 text-xs font-semibold">
                    Menampilkan <strong><?php echo e($collection->count()); ?></strong> data
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Karyawan</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Kategori &amp; Jenis</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Tanggal &amp; Durasi</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Alasan</th>
                            <th
                                class="px-4 py-3 text-center text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php $__empty_1 = true; $__currentLoopData = $collection; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                        $start = $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y')
                        : '-';
                        $end = $item->end_date ? \Carbon\Carbon::parse($item->end_date)->translatedFormat('d M Y') :
                        $start;
                        $typeName = optional($item->leaveType)->name ?? $item->leave_type ?? '-';
                        $category = strtolower((string) (optional($item->leaveType)->category ?? ''));
                        $isCuti = str_contains(strtolower((string) $typeName), 'cuti') || $category === 'with_balance';
                        $rowKind = $isCuti ? 'cuti' : 'izin';
                        $employeeName = $item->employes->name ?? '-';
                        $empPosition = trim((string) ($item->employes?->position ?? $item->employes?->jabatan ?? ''));
                        $empDivision = trim((string) ($item->employes?->division?->name ?? ''));
                        $initials = collect(explode(' ', trim($employeeName)))->filter()->take(2)->map(fn ($p) =>
                        strtoupper(mb_substr($p, 0, 1)))->implode('');
                        $daysLabel = $formatHari($item->total_days ?? 1);
                        ?>
                        <tr x-show="activeType === 'all' || activeType === '<?php echo e($rowKind); ?>'"
                            class="<?php echo e($isCuti ? 'hover:bg-emerald-50/40' : 'hover:bg-sky-50/40'); ?> transition-colors">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-9 h-9 rounded-full <?php echo e($isCuti ? 'bg-emerald-100 text-emerald-800 ring-2 ring-emerald-50' : 'bg-sky-100 text-sky-800 ring-2 ring-sky-50'); ?> font-extrabold text-xs flex items-center justify-center shrink-0">
                                        <?php echo e($initials ?: 'KR'); ?>

                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-slate-800 truncate"><?php echo e($employeeName); ?></p>
                                        <div class="mt-0.5 flex items-center gap-1.5 flex-wrap">
                                            <?php if($empPosition !== '' && $empPosition !== '-'): ?>
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[10px] font-bold">
                                                <?php echo e($empPosition); ?>

                                            </span>
                                            <?php endif; ?>
                                            <span class="text-[11px] text-slate-500 truncate"><?php echo e($empDivision !== '' ? $empDivision : 'Divisi'); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    <?php if($isCuti): ?>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        CUTI
                                    </span>
                                    <?php else: ?>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-sky-600"></span>
                                        IZIN
                                    </span>
                                    <?php endif; ?>
                                    <span class="text-xs font-bold text-slate-700"><?php echo e($typeName); ?></span>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                <div class="font-bold text-slate-800">
                                    <?php echo e($start === $end ? $start : "{$start} s/d {$end}"); ?>

                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Durasi: <span
                                        class="font-bold <?php echo e($isCuti ? 'text-emerald-700' : 'text-sky-700'); ?>"><?php echo e($daysLabel); ?> hari</span>
                                    <?php if(!empty($item->time_start) && !empty($item->time_end)): ?>
                                    &bull; <?php echo e(substr((string) $item->time_start, 0, 5)); ?> - <?php echo e(substr((string)
                                    $item->time_end, 0, 5)); ?>

                                    <?php endif; ?>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs">
                                <p class="truncate" title="<?php echo e($item->reason); ?>"><?php echo e($item->reason ?: '-'); ?></p>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                                <a href="<?php echo e(route('atasan.time-off-approval.show', $item->id)); ?>"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white font-bold shadow-xs hover:shadow transition">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                    <span>Review</span>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400 space-y-2">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-3xl">event_available</span>
                                    </div>
                                    <p class="text-sm font-bold text-slate-600">Tidak ada pengajuan Time Off yang cocok
                                    </p>
                                    <p class="text-xs text-slate-400">Coba ubah filter kategori Cuti/Izin, bulan, atau
                                        kata kunci pencarian.</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if(method_exists($requests, 'hasPages') && $requests->hasPages()): ?>
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40">
                <?php echo e($requests->appends(request()->query())->links()); ?>

            </div>
            <?php endif; ?>
        </div>
    </div>

    
    <div x-show="activeTab === 'approved'"
        class="bg-white rounded-2xl border border-emerald-200/90 shadow-sm overflow-hidden">
        <div
            class="px-5 py-3.5 border-b border-emerald-100 flex items-center justify-between bg-gradient-to-r from-emerald-50/80 via-teal-50/50 to-white">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700 text-lg">verified</span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-emerald-950">
                    Karyawan yang Sudah Disetujui (Cuti &amp; Izin)
                </h2>
            </div>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-900 text-xs font-bold">
                Total: <strong><?php echo e($totalApprovedItems); ?></strong> pengajuan
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/90">
                    <tr>
                        <th
                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                            Karyawan</th>
                        <th
                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                            Jenis Cuti / Izin</th>
                        <th
                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                            Periode &amp; Durasi</th>
                        <th
                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                            Disetujui Oleh (SPV / Manager)</th>
                        <th
                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                            Waktu Disetujui</th>
                        <th
                            class="px-4 py-3 text-center text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $approvedCollection; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $appItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                    $appStart = $appItem->start_date ? \Carbon\Carbon::parse($appItem->start_date)->translatedFormat('d
                    M Y') : '-';
                    $appEnd = $appItem->end_date ? \Carbon\Carbon::parse($appItem->end_date)->translatedFormat('d M Y')
                    : $appStart;
                    $appTypeName = optional($appItem->leaveType)->name ?? $appItem->leave_type ?? '-';
                    $appEmpName = $appItem->employes->name ?? '-';
                    $appEmpPosition = trim((string) ($appItem->employes?->position ?? $appItem->employes?->jabatan ??
                    ''));
                    $appEmpDivision = trim((string) ($appItem->employes?->division?->name ?? ''));
                    $appDaysLabel = $formatHari($appItem->total_days ?? 1);
                    $accAt = $appItem->manager_approved_at
                    ? \Carbon\Carbon::parse($appItem->manager_approved_at)->translatedFormat('d M Y, H:i')
                    : ($appItem->updated_at?->translatedFormat('d M Y, H:i') ?? '-');
                    $approverInfo = $resolveApproverInfo($appItem);
                    ?>
                    <tr class="hover:bg-emerald-50/35 transition-colors">
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-800"><?php echo e($appEmpName); ?></div>
                            <div class="mt-0.5 flex items-center gap-1.5 flex-wrap">
                                <?php if($appEmpPosition !== '' && $appEmpPosition !== '-'): ?>
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[10px] font-bold">
                                    <?php echo e($appEmpPosition); ?>

                                </span>
                                <?php endif; ?>
                                <span class="text-[11px] text-slate-500"><?php echo e($appEmpDivision !== '' ? $appEmpDivision :
                                    'Divisi'); ?></span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                <?php echo e($appTypeName); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">
                            <div class="font-bold"><?php echo e($appStart === $appEnd ? $appStart : "{$appStart} s/d {$appEnd}"); ?>

                            </div>
                            <div class="text-[11px] text-emerald-700 font-semibold mt-0.5"><?php echo e($appDaysLabel); ?> hari
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <div class="font-bold text-slate-900"><?php echo e($approverInfo['name']); ?></div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <?php if($approverInfo['role_badge']): ?>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800 border border-teal-200/80">
                                    <?php echo e($approverInfo['role_badge']); ?>

                                </span>
                                <?php endif; ?>
                                <?php if($approverInfo['position'] && strcasecmp($approverInfo['position'], (string)
                                $approverInfo['role_badge']) !== 0): ?>
                                <span class="text-[11px] text-slate-500"><?php echo e($approverInfo['position']); ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                            <?php echo e($accAt); ?>

                        </td>
                        <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                            <a href="<?php echo e(route('atasan.time-off-approval.show', $appItem->id)); ?>"
                                class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold transition">
                                <span class="material-symbols-outlined text-[15px]">visibility</span>
                                <span>Lihat Detail</span>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-slate-400">
                            <span class="material-symbols-outlined text-3xl text-slate-300">verified</span>
                            <p class="text-sm font-bold text-slate-600 mt-1">Belum ada pengajuan yang disetujui</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if(isset($approvedRequests) && method_exists($approvedRequests, 'hasPages') && $approvedRequests->hasPages()): ?>
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40">
            <?php echo e($approvedRequests->appends(request()->query())->links()); ?>

        </div>
        <?php endif; ?>
    </div>
</div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/atasan/time-off-approval/index.blade.php ENDPATH**/ ?>
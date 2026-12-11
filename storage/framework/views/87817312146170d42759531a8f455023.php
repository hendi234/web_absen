

<?php $__env->startSection('title', 'Pengajuan Lembur'); ?>

<?php $__env->startSection('content'); ?>
<?php
$authUser = Auth::user();
$employe = $authUser?->employe;
$timezone = $employe?->cabang?->timezone ?? config('app.timezone', 'Asia/Jakarta');
$isLapangan = (bool) ($employe?->division?->is_lapangan ?? false);

$idRoles = (int) ($authUser?->id_roles ?? $authUser?->role_id ?? 0);
$roleName = strtolower(trim($authUser?->role?->name ?? ''));
$isAtasanUser = str_contains($roleName, 'atasan') || str_contains($roleName, 'manager') || str_contains($roleName,
'spv') || $idRoles === 3;

$rawOvertimeList = $overtimes ?? ($requests ?? []);
if ($rawOvertimeList instanceof \Illuminate\Pagination\AbstractPaginator) {
$paginator = $rawOvertimeList;
$items = collect($rawOvertimeList->items());
} elseif ($rawOvertimeList instanceof \Illuminate\Support\Collection) {
$paginator = null;
$items = $rawOvertimeList->filter(fn ($row) => is_object($row) || is_array($row))->values();
} elseif (is_array($rawOvertimeList)) {
$paginator = null;
$items = collect($rawOvertimeList)->filter(fn ($row) => is_object($row) || is_array($row))->values();
} else {
$paginator = null;
$items = collect();
}

$getField = function ($row, string $key, $default = null) {
if (is_object($row)) {
return $row->{$key} ?? $default;
}
if (is_array($row)) {
return $row[$key] ?? $default;
}
return $default;
};

$formatDurationLabel = function ($hours): string {
if (is_null($hours) || $hours === '') {
return '-';
}
$val = (float) $hours;
return ($val == floor($val)) ? (int) $val . ' Jam' : number_format($val, 1) . ' Jam';
};

$formattedTotalApproved = $formatDurationLabel($totalApprovedHours ?? 0);

$normalizeStatus = function ($raw) {
$s = strtolower(trim((string) ($raw ?? 'pending')));
if (in_array($s, ['approved', 'disetujui', 'approve', 'acc', 'accept', 'accepted'], true)) {
return 'approved';
}
if (in_array($s, [
'rejected', 'ditolak', 'tidak disetujui', 'tidak di approve',
'tidak di-approve', 'tidak di acc', 'tidak di-acc', 'declined',
'cancel', 'cancelled'
], true)) {
return 'rejected';
}
return 'pending';
};

$buildScheduleSummary = function ($item) use ($getField): string {
$shiftType = $getField($item, 'shift_type', 'workday');
if ($shiftType === 'dayoff') {
$start = substr((string) ($getField($item, 'time_start', '')), 0, 5);
$end = substr((string) ($getField($item, 'time_end', '')), 0, 5);
return ($start && $end) ? "Dayoff ({$start} - {$end})" : 'Hari Libur (Dayoff)';
}

$parts = [];
$before = (int) $getField($item, 'overtime_before_minutes', 0);
$after = (int) $getField($item, 'overtime_after_minutes', 0);
$brk = (int) $getField($item, 'overtime_break_minutes', 0);

if ($before > 0) $parts[] = "Sblm shift {$before}m";
if ($after > 0) $parts[] = "Ssdh shift {$after}m";
if ($brk > 0) $parts[] = "Istirahat {$brk}m";

return !empty($parts) ? implode(' • ', $parts) : 'Hari Kerja (Workday)';
};

$activeMonth = (string) request('month', 'all');
$activeStatusRaw = strtolower(trim((string) request('status', 'all')));
$activeStatus = in_array($activeStatusRaw, ['pending', 'approved', 'rejected'], true) ? $activeStatusRaw : 'all';
$activeSearch = trim((string) request('search', ''));

$monthNames = [
1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
7 => 'Jul', 8 => 'Ags', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$availableMonths = [];
$nowCarbon = now($timezone);
for ($i = -6; $i <= 3; $i++) { $d=$nowCarbon->copy()->addMonths($i);
    $ym = $d->format('Y-m');
    $availableMonths[$ym] = $monthNames[(int) $d->format('n')] . ' ' . $d->format('Y');
    }
    foreach ($items as $it) {
    $otDate = $getField($it, 'overtime_date');
    if (!empty($otDate)) {
    $c = \Carbon\Carbon::parse($otDate, $timezone);
    $ym = $c->format('Y-m');
    $availableMonths[$ym] = $monthNames[(int) $c->format('n')] . ' ' . $c->format('Y');
    }
    }
    krsort($availableMonths);

    $countPending = 0;
    $countApproved = 0;
    $countRejected = 0;
    foreach ($items as $it) {
    $st = $normalizeStatus($getField($it, 'status', 'pending'));
    if ($st === 'approved') {
    $countApproved++;
    } elseif ($st === 'rejected') {
    $countRejected++;
    } else {
    $countPending++;
    }
    }

    $filteredItems = $items->filter(function ($item) use ($activeMonth, $activeStatus, $activeSearch, $normalizeStatus,
    $timezone, $getField) {
    $otDate = $getField($item, 'overtime_date');
    $dtCarbon = !empty($otDate) ? \Carbon\Carbon::parse($otDate, $timezone) : null;
    $mKey = $dtCarbon ? $dtCarbon->format('Y-m') : '';
    $sKey = $normalizeStatus($getField($item, 'status', 'pending'));

    $okMonth = ($activeMonth === 'all') || ($mKey === $activeMonth);
    $okStatus = ($activeStatus === 'all') || ($sKey === $activeStatus);

    $okSearch = true;
    if ($activeSearch !== '') {
    $needle = mb_strtolower($activeSearch);
    $reasonText = mb_strtolower((string) ($getField($item, 'reason', '')));
    $okSearch = str_contains($reasonText, $needle);
    }

    return $okMonth && $okStatus && $okSearch;
    });

    $mobileItems = $filteredItems->take(50);

    $statusLabels = [
    'all' => 'Semua Status',
    'pending' => 'Menunggu',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    ];
    ?>

    <div
        class="relative min-h-screen bg-slate-50 -mx-3 -mt-3 md:mx-0 md:mt-0 pb-32 md:pb-10 overflow-x-clip text-slate-800">

        
        <div class="md:hidden absolute top-0 inset-x-0 h-[160px] bg-[#0F6A3A] rounded-b-[2rem] pointer-events-none z-0">
        </div>

        
        <div class="md:hidden relative z-10 text-white w-full pt-1">
            <div class="flex items-center justify-between px-4 h-12">
                <a href="<?php echo e(route('dashboard')); ?>"
                    class="w-8 h-8 -ml-1.5 rounded-full flex items-center justify-center text-white hover:bg-white/15 transition"
                    aria-label="Kembali">
                    <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                </a>
                <div class="flex items-center gap-1.5">
                    <h1 class="text-[15px] font-bold tracking-tight">Pengajuan Lembur</h1>
                    <span
                        class="px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-100 border border-white/20">
                        Lembur
                    </span>
                </div>
                <a href="#ringkasan-lembur"
                    class="w-8 h-8 -mr-1.5 rounded-full flex items-center justify-center text-white hover:bg-white/15 transition"
                    title="Ringkasan Lembur" aria-label="Ringkasan Lembur">
                    <span class="material-symbols-outlined text-[20px]">info</span>
                </a>
            </div>
        </div>

        
        <div class="hidden md:block max-w-7xl mx-auto px-4 pt-5">
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-emerald-800 text-white p-6 shadow-md flex items-center justify-between gap-4">
                <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
                </div>
                <div
                    class="pointer-events-none absolute right-36 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
                </div>

                <div class="flex items-center gap-3.5 relative z-10">
                    <div
                        class="w-12 h-12 rounded-2xl bg-white/15 text-emerald-100 flex items-center justify-center border border-white/20 shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">more_time</span>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                                Pengajuan Lembur
                            </h1>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-50 border border-white/20">
                                Mode Lembur
                            </span>
                            <?php if($isLapangan): ?>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-400/20 text-amber-100 border border-amber-300/30">
                                Divisi Lapangan
                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs lg:text-sm text-emerald-50/90 mt-1">
                            Ajukan lembur hari kerja atau hari libur, pantau durasi disetujui, dan cek status pengajuan
                            Anda.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0 relative z-10">
                    <?php if($isAtasanUser && \Illuminate\Support\Facades\Route::has('atasan.overtime-approval.index')): ?>
                    <a href="<?php echo e(route('atasan.overtime-approval.index')); ?>"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white/15 hover:bg-white/25 text-white text-xs lg:text-sm font-bold rounded-xl border border-white/25 transition">
                        <span class="material-symbols-outlined text-[18px] text-emerald-200">fact_check</span>
                        <span>Approve Lembur Tim</span>
                    </a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('shared.overtime.create')); ?>"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-emerald-50 text-[#0F6A3A] text-xs lg:text-sm font-extrabold rounded-xl shadow-sm transition">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                        <span>Ajukan Lembur</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-3.5 sm:px-4 pt-3 md:pt-5 space-y-5">

            
            <?php if(session('success')): ?>
            <div
                class="bg-emerald-50 border border-emerald-200 text-emerald-950 px-4 py-3 rounded-2xl text-xs sm:text-sm font-medium flex items-center gap-2.5 shadow-xs">
                <span class="material-symbols-outlined text-[#0F6A3A] text-xl shrink-0">check_circle</span>
                <span><?php echo e(session('success')); ?></span>
            </div>
            <?php endif; ?>

            <?php if(session('warning')): ?>
            <div
                class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-2xl text-xs sm:text-sm font-medium flex items-center gap-2.5 shadow-xs">
                <span class="material-symbols-outlined text-amber-600 text-xl shrink-0">warning</span>
                <span><?php echo e(session('warning')); ?></span>
            </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
            <div
                class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-2xl text-xs sm:text-sm font-medium flex items-center gap-2.5 shadow-xs">
                <span class="material-symbols-outlined text-rose-600 text-xl shrink-0">error</span>
                <span><?php echo e(session('error')); ?></span>
            </div>
            <?php endif; ?>

            
            <div id="ringkasan-lembur" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">

                
                <div
                    class="lg:col-span-5 w-full bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-md lg:shadow-xs flex flex-col justify-between">
                    <div>
                        <div
                            class="bg-[#0F6A3A] text-white text-center py-2.5 px-4 text-xs font-bold tracking-wide flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-emerald-200">timer</span>
                            <span>Ringkasan Lembur</span>
                        </div>

                        <div class="px-4 pt-3.5 pb-3 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h2 class="text-[15px] lg:text-base font-extrabold text-slate-900 leading-snug">
                                            Durasi Lembur ACC
                                        </h2>
                                        <?php if($isLapangan): ?>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-[#0F6A3A] border border-emerald-200">
                                            Lapangan
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-[11px] lg:text-xs text-slate-500 mt-0.5 leading-relaxed">
                                        Akumulasi jam lembur bersih yang telah disetujui
                                    </p>
                                </div>

                                <div
                                    class="text-right shrink-0 bg-emerald-50/70 px-3 py-1.5 rounded-xl border border-emerald-100">
                                    <span class="text-[10px] text-slate-500 font-semibold block">Total ACC:</span>
                                    <span class="text-[15px] lg:text-lg font-black text-[#0F6A3A] tabular-nums">
                                        <?php echo e($formattedTotalApproved); ?>

                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="px-4 pb-3.5">
                        <a href="<?php echo e(route('shared.overtime.create')); ?>"
                            class="block w-full text-center py-2.5 px-4 bg-[#0F6A3A] hover:bg-[#0c552e] active:scale-[0.99] text-white font-bold text-xs rounded-xl shadow-xs transition">
                            Ajukan Lembur Baru
                        </a>
                    </div>
                </div>

                
                <div class="hidden lg:grid lg:col-span-7 grid-cols-3 gap-3.5">
                    <a href="<?php echo e(route('shared.overtime.index', ['month' => $activeMonth, 'status' => 'pending', 'search' => $activeSearch])); ?>"
                        class="bg-white border rounded-2xl p-4 flex flex-col justify-between transition hover:border-amber-300 hover:shadow-sm shadow-2xs <?php echo e($activeStatus === 'pending' ? 'border-amber-400 ring-2 ring-amber-400/25' : 'border-slate-100'); ?>">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">Menunggu</span>
                            <span
                                class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">schedule</span>
                            </span>
                        </div>
                        <div class="mt-3">
                            <div class="text-2xl font-black text-slate-800"><?php echo e($countPending); ?></div>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">Menunggu persetujuan</p>
                        </div>
                    </a>

                    <a href="<?php echo e(route('shared.overtime.index', ['month' => $activeMonth, 'status' => 'approved', 'search' => $activeSearch])); ?>"
                        class="bg-white border rounded-2xl p-4 flex flex-col justify-between transition hover:border-emerald-300 hover:shadow-sm shadow-2xs <?php echo e($activeStatus === 'approved' ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-100'); ?>">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-extrabold text-[#0F6A3A] uppercase tracking-wider">Disetujui</span>
                            <span
                                class="w-9 h-9 rounded-xl bg-emerald-100 text-[#0F6A3A] flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                            </span>
                        </div>
                        <div class="mt-3">
                            <div class="text-2xl font-black text-slate-800"><?php echo e($countApproved); ?></div>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">Pengajuan disetujui</p>
                        </div>
                    </a>

                    <a href="<?php echo e(route('shared.overtime.index', ['month' => $activeMonth, 'status' => 'rejected', 'search' => $activeSearch])); ?>"
                        class="bg-white border rounded-2xl p-4 flex flex-col justify-between transition hover:border-rose-300 hover:shadow-sm shadow-2xs <?php echo e($activeStatus === 'rejected' ? 'border-rose-400 ring-2 ring-rose-400/25' : 'border-slate-100'); ?>">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-rose-700 uppercase tracking-wider">Ditolak</span>
                            <span class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">cancel</span>
                            </span>
                        </div>
                        <div class="mt-3">
                            <div class="text-2xl font-black text-slate-800"><?php echo e($countRejected); ?></div>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">Tidak disetujui</p>
                        </div>
                    </a>
                </div>
            </div>

            
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

                
                <div class="xl:col-span-9 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#0F6A3A]"></span>
                            <h2 class="text-[11px] sm:text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                                Riwayat Pengajuan Lembur
                            </h2>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#0F6A3A] border border-emerald-200/70 text-[11px] sm:text-xs font-semibold">
                            <?php echo e($filteredItems->count()); ?> data &bull; <?php echo e($activeMonth === 'all' ? 'Semua Bulan' :
                            ($availableMonths[$activeMonth] ?? $activeMonth)); ?>

                        </span>
                    </div>

                    
                    <div class="bg-white border border-slate-100 rounded-2xl p-3.5 shadow-2xs">
                        <form method="GET" action="<?php echo e(route('shared.overtime.index')); ?>" class="space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="relative flex-1 min-w-[140px] sm:max-w-[200px]">
                                    <span
                                        class="material-symbols-outlined text-[#0F6A3A] text-[18px] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                        calendar_month
                                    </span>
                                    <select name="month" aria-label="Filter Bulan"
                                        class="w-full pl-9 pr-8 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#0F6A3A] appearance-none transition">
                                        <option value="all" <?php echo e($activeMonth==='all' ? 'selected' : ''); ?>>Semua Bulan
                                        </option>
                                        <?php $__currentLoopData = $availableMonths; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ym => $lbl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($ym); ?>" <?php echo e($activeMonth===$ym ? 'selected' : ''); ?>><?php echo e($lbl); ?>

                                        </option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <span
                                        class="material-symbols-outlined text-slate-400 text-[19px] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">
                                        expand_more
                                    </span>
                                </div>

                                <div class="relative min-w-[135px]">
                                    <select name="status" aria-label="Filter Status"
                                        class="w-full pl-3 pr-8 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#0F6A3A] appearance-none transition">
                                        <option value="all" <?php echo e($activeStatus==='all' ? 'selected' : ''); ?>>Semua Status
                                        </option>
                                        <option value="pending" <?php echo e($activeStatus==='pending' ? 'selected' : ''); ?>>
                                            Menunggu</option>
                                        <option value="approved" <?php echo e($activeStatus==='approved' ? 'selected' : ''); ?>>
                                            Disetujui</option>
                                        <option value="rejected" <?php echo e($activeStatus==='rejected' ? 'selected' : ''); ?>>
                                            Ditolak</option>
                                    </select>
                                    <span
                                        class="material-symbols-outlined text-slate-400 text-[18px] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">
                                        expand_more
                                    </span>
                                </div>

                                <div class="relative flex-1 min-w-[170px]">
                                    <span
                                        class="material-symbols-outlined text-slate-400 text-[18px] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                        search
                                    </span>
                                    <input type="text" name="search" value="<?php echo e($activeSearch); ?>"
                                        placeholder="Cari alasan lembur..."
                                        class="w-full pl-9 pr-3 py-2 bg-slate-50 focus:bg-white border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#0F6A3A] transition">
                                </div>

                                <button type="submit"
                                    class="h-[38px] px-4 bg-[#0F6A3A] hover:bg-[#0c552e] text-white rounded-xl inline-flex items-center gap-1.5 text-xs font-bold shadow-2xs transition shrink-0 cursor-pointer">
                                    <span class="material-symbols-outlined text-[17px]">filter_alt</span>
                                    <span>Filter</span>
                                </button>

                                <?php if($activeStatus !== 'all' || $activeMonth !== 'all' || $activeSearch !== ''): ?>
                                <a href="<?php echo e(route('shared.overtime.index')); ?>"
                                    class="h-[38px] px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl inline-flex items-center gap-1 text-xs font-bold transition shrink-0">
                                    <span class="material-symbols-outlined text-[16px]">restart_alt</span>
                                    <span>Reset</span>
                                </a>
                                <?php endif; ?>
                            </div>

                            <?php if($activeStatus !== 'all' || $activeMonth !== 'all' || $activeSearch !== ''): ?>
                            <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                                <span class="text-slate-400 font-medium">Filter aktif:</span>
                                <?php if($activeMonth !== 'all'): ?>
                                <span class="px-2.5 py-0.5 rounded-full font-bold bg-slate-100 text-slate-700">
                                    <?php echo e($availableMonths[$activeMonth] ?? $activeMonth); ?>

                                </span>
                                <?php endif; ?>
                                <?php if($activeStatus !== 'all'): ?>
                                <span
                                    class="px-2.5 py-0.5 rounded-full font-bold bg-emerald-50 text-[#0F6A3A] border border-emerald-200">
                                    <?php echo e($statusLabels[$activeStatus] ?? 'Semua Status'); ?>

                                </span>
                                <?php endif; ?>
                                <?php if($activeSearch !== ''): ?>
                                <span
                                    class="px-2.5 py-0.5 rounded-full font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                    "<?php echo e($activeSearch); ?>"
                                </span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </form>
                    </div>

                    
                    <div class="md:hidden space-y-3">
                        <?php $__empty_1 = true; $__currentLoopData = $mobileItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                        $itemId = $getField($item, 'id');
                        $statusKey = $normalizeStatus($getField($item, 'status', 'pending'));
                        $otDate = $getField($item, 'overtime_date');
                        $tglLabel = !empty($otDate)
                        ? \Carbon\Carbon::parse($otDate, $timezone)->translatedFormat('l, d M Y')
                        : '-';
                        $scheduleText = $buildScheduleSummary($item);
                        $rawDurasi = $getField($item, 'calculated_hours');
                        if (is_null($rawDurasi) || (float) $rawDurasi === 0.0) {
                        $rawDurasi = $getField($item, 'overtime_duration');
                        }
                        $durasiText = $formatDurationLabel($rawDurasi);
                        $compType = $getField($item, 'compensation_type', 'paid');
                        $reasonText = $getField($item, 'reason', '-');
                        ?>

                        <div class="bg-white border border-slate-100 rounded-2xl p-3.5 shadow-2xs space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <a href="<?php echo e(route('shared.overtime.show', $itemId)); ?>"
                                    class="text-[14px] font-extrabold text-slate-900 hover:text-[#0F6A3A] leading-snug">
                                    <?php echo e($tglLabel); ?>

                                </a>

                                <?php if($statusKey === 'approved'): ?>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-[#0F6A3A] shrink-0">
                                    Disetujui
                                </span>
                                <?php elseif($statusKey === 'rejected'): ?>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 shrink-0">
                                    Ditolak
                                </span>
                                <?php else: ?>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 shrink-0">
                                    Menunggu
                                </span>
                                <?php endif; ?>
                            </div>

                            <ul class="text-xs text-slate-600 space-y-1 pl-3.5 list-disc marker:text-[#0F6A3A]">
                                <li>
                                    Rincian: <strong class="font-bold text-slate-800"><?php echo e($scheduleText); ?></strong>
                                    <?php if($durasiText !== '-'): ?>
                                    <span class="text-[#0F6A3A] font-bold tabular-nums">(<?php echo e($durasiText); ?>)</span>
                                    <?php endif; ?>
                                </li>
                                <li>
                                    Kompensasi: <strong class="font-bold text-slate-800"><?php echo e($compType === 'leave' ?
                                        'Cuti Pengganti (GH)' : 'Dibayar (Paid)'); ?></strong>
                                </li>
                                <li>
                                    Alasan: <strong class="font-bold text-slate-800"><?php echo e($reasonText); ?></strong>
                                </li>
                            </ul>

                            <div class="pt-1.5 flex items-center justify-end">
                                <a href="<?php echo e(route('shared.overtime.show', $itemId)); ?>"
                                    class="text-xs font-bold text-[#0F6A3A] hover:underline inline-flex items-center gap-0.5">
                                    Detail
                                    <span class="material-symbols-outlined text-[15px]">chevron_right</span>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="bg-white border border-slate-100 rounded-2xl p-8 text-center space-y-2 shadow-2xs">
                            <div
                                class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 text-[#0F6A3A] flex items-center justify-center">
                                <span class="material-symbols-outlined text-2xl">schedule</span>
                            </div>
                            <p class="text-sm font-bold text-slate-700">Belum Ada Riwayat Lembur</p>
                            <p class="text-xs text-slate-400">Tidak ada pengajuan lembur untuk filter yang dipilih.</p>
                            <?php if($activeStatus !== 'all' || $activeMonth !== 'all' || $activeSearch !== ''): ?>
                            <div class="pt-1">
                                <a href="<?php echo e(route('shared.overtime.index')); ?>"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">
                                    Reset Filter
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    
                    <div
                        class="hidden md:block bg-white rounded-2xl shadow-2xs border border-slate-100 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-emerald-50/50">
                                    <tr>
                                        <th
                                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider w-12">
                                            No
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                            Tanggal
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                            Jadwal &amp; Durasi
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                            Kompensasi
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                            Alasan
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                            Status
                                        </th>
                                        <th
                                            class="px-4 py-3 text-right text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php $__empty_1 = true; $__currentLoopData = $filteredItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <?php
                                    $itemId = $getField($item, 'id');
                                    $rowNo = ($paginator && method_exists($paginator, 'firstItem'))
                                    ? ($paginator->firstItem() + $index)
                                    : ($index + 1);
                                    $otDate = $getField($item, 'overtime_date');
                                    $tglStr = !empty($otDate)
                                    ? \Carbon\Carbon::parse($otDate, $timezone)->translatedFormat('d M Y')
                                    : '-';
                                    $scheduleText = $buildScheduleSummary($item);
                                    $rawDurasi = $getField($item, 'calculated_hours');
                                    if (is_null($rawDurasi) || (float) $rawDurasi === 0.0) {
                                    $rawDurasi = $getField($item, 'overtime_duration');
                                    }
                                    $durasiText = $formatDurationLabel($rawDurasi);
                                    $compType = $getField($item, 'compensation_type', 'paid');
                                    $reasonText = $getField($item, 'reason', '-');
                                    $statusKey = $normalizeStatus($getField($item, 'status', 'pending'));
                                    ?>
                                    <tr class="hover:bg-emerald-50/30 transition">
                                        <td class="px-4 py-3.5 text-xs font-semibold text-slate-400"><?php echo e($rowNo); ?></td>
                                        <td class="px-4 py-3.5 text-xs font-extrabold text-slate-800 whitespace-nowrap">
                                            <?php echo e($tglStr); ?>

                                        </td>
                                        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap tabular-nums">
                                            <span class="font-semibold"><?php echo e($scheduleText); ?></span>
                                            <?php if($durasiText !== '-'): ?>
                                            <span class="text-[#0F6A3A] font-bold ml-1">(<?php echo e($durasiText); ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                            <?php if($compType === 'leave'): ?>
                                            <span
                                                class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Cuti (GH)
                                            </span>
                                            <?php else: ?>
                                            <span
                                                class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700">
                                                Paid
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs text-slate-700 font-medium max-w-xs truncate"
                                            title="<?php echo e($reasonText); ?>">
                                            <?php echo e($reasonText); ?>

                                        </td>
                                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                            <?php if($statusKey === 'approved'): ?>
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-100 text-[#0F6A3A]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#0F6A3A]"></span>
                                                Disetujui
                                            </span>
                                            <?php elseif($statusKey === 'rejected'): ?>
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-800">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                                Ditolak
                                            </span>
                                            <?php else: ?>
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100 text-amber-900">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                                Menunggu Persetujuan
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs text-right whitespace-nowrap">
                                            <a href="<?php echo e(route('shared.overtime.show', $itemId)); ?>"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-[#0F6A3A] font-bold transition">
                                                <span>Detail</span>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-14 text-center">
                                            <div
                                                class="flex flex-col items-center justify-center max-w-md mx-auto space-y-2.5">
                                                <div
                                                    class="w-12 h-12 rounded-2xl bg-emerald-50 text-[#0F6A3A] flex items-center justify-center">
                                                    <span class="material-symbols-outlined text-2xl">event_busy</span>
                                                </div>
                                                <p class="text-sm font-bold text-slate-700">
                                                    Tidak ada pengajuan lembur untuk filter yang dipilih
                                                </p>
                                                <p class="text-xs text-slate-400 leading-relaxed">
                                                    Coba pilih bulan atau status lain, atau ajukan lembur baru apabila
                                                    Anda melakukan pekerjaan di luar jam kerja reguler.
                                                </p>
                                                <?php if($activeStatus !== 'all' || $activeMonth !== 'all' || $activeSearch
                                                !== ''): ?>
                                                <div class="pt-1">
                                                    <a href="<?php echo e(route('shared.overtime.index')); ?>"
                                                        class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                                        <span>Reset Filter</span>
                                                    </a>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if($paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages()): ?>
                        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                            <?php echo e($paginator->withQueryString()->links()); ?>

                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                
                <aside class="hidden xl:block xl:col-span-3 space-y-4">
                    <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-2xs space-y-3">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-8 h-8 rounded-xl bg-emerald-100 text-[#0F6A3A] flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">tips_and_updates</span>
                            </span>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800">
                                Ketentuan Lembur
                            </h3>
                        </div>

                        <ul class="text-xs text-slate-600 space-y-2.5 leading-relaxed">
                            <li class="flex items-start gap-2">
                                <span
                                    class="material-symbols-outlined text-[15px] text-[#0F6A3A] shrink-0 mt-0.5">check_small</span>
                                <span>Durasi lembur bersih dihitung mulai dari <strong class="text-slate-800">30
                                        menit</strong> dengan pembulatan ke bawah per 0,5 jam.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span
                                    class="material-symbols-outlined text-[15px] text-[#0F6A3A] shrink-0 mt-0.5">check_small</span>
                                <span>Pilih kompensasi <strong class="text-slate-800">Paid</strong> (dibayar payroll)
                                    atau <strong class="text-slate-800">Overtime Leave (GH)</strong> (6 jam = 1 hari
                                    cuti).</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span
                                    class="material-symbols-outlined text-[15px] text-[#0F6A3A] shrink-0 mt-0.5">check_small</span>
                                <span>Hanya pengajuan berstatus <strong class="text-[#0F6A3A]">Disetujui</strong> yang
                                    dihitung ke akumulasi durasi ACC.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#0F6A3A]"></span>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                                Menu Terkait
                            </h3>
                        </div>
                        <div class="space-y-1.5">
                            <a href="<?php echo e(route('shared.time-off.index')); ?>"
                                class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-slate-50 hover:bg-emerald-50 text-xs font-bold text-slate-800 transition">
                                <span class="inline-flex items-center gap-2">
                                    <span
                                        class="material-symbols-outlined text-[17px] text-[#0F6A3A]">event_available</span>
                                    <span>Time Off (Cuti &amp; Izin)</span>
                                </span>
                                <span class="material-symbols-outlined text-[16px] text-slate-400">chevron_right</span>
                            </a>
                            <a href="<?php echo e(route('shared.absensi.index')); ?>"
                                class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-slate-50 hover:bg-emerald-50 text-xs font-bold text-slate-800 transition">
                                <span class="inline-flex items-center gap-2">
                                    <span
                                        class="material-symbols-outlined text-[17px] text-[#0F6A3A]">fingerprint</span>
                                    <span>Riwayat Absensi</span>
                                </span>
                                <span class="material-symbols-outlined text-[16px] text-slate-400">chevron_right</span>
                            </a>
                        </div>
                    </div>
                </aside>

            </div>
        </div>

        
        <a href="<?php echo e(route('shared.overtime.create')); ?>"
            class="md:hidden fixed bottom-24 right-4 z-40 inline-flex items-center gap-1.5 px-4 py-3 bg-[#0F6A3A] hover:bg-[#0c552e] active:scale-95 text-white text-sm font-bold rounded-2xl shadow-lg shadow-slate-900/20 transition">
            <span class="material-symbols-outlined text-[20px]">add</span>
            <span>Ajukan Lembur</span>
        </a>
    </div>
    <?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/shared/overtime/index.blade.php ENDPATH**/ ?>
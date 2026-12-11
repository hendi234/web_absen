<?php $__env->startSection('title', 'Review Time Off (Persetujuan Final)'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $formatHari = function ($val) {
        $num = (float) ($val ?? 0);
        $formatted = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
        return $formatted === '' ? '0' : $formatted;
    };

    $start = $timeOffRequest->start_date
        ? \Carbon\Carbon::parse($timeOffRequest->start_date)->translatedFormat('l, d F Y')
        : '-';
    $end = $timeOffRequest->end_date
        ? \Carbon\Carbon::parse($timeOffRequest->end_date)->translatedFormat('l, d F Y')
        : $start;

    $photoUrls = $timeOffRequest->photo_urls ?? [];
    $isWithBalance = $timeOffRequest->leaveType?->category === 'with_balance';
    $remDays = $activeBalance ? (float) $activeBalance->remaining_days : 0.0;
    $durasiHari = (float) ($timeOffRequest->total_days ?? 1);
    $afterAcc = max(0.0, $remDays - $durasiHari);

    $remDaysLabel = $formatHari($remDays);
    $durasiHariLabel = $formatHari($durasiHari);
    $afterAccLabel = $formatHari($afterAcc);

    $statusVal = strtolower((string) ($timeOffRequest->status ?? 'pending'));
    $employee = $timeOffRequest->employes;
    $employeeName = $employee->name ?? '-';
    $initials = collect(explode(' ', trim($employeeName)))
        ->filter()
        ->take(2)
        ->map(fn($p) => strtoupper(mb_substr($p, 0, 1)))
        ->implode('');

    $badgeClass = match ($statusVal) {
        'approved' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
        'rejected' => 'bg-rose-100 text-rose-900 border-rose-300',
        default => 'bg-amber-100 text-amber-900 border-amber-300',
    };

    $leaveName = optional($timeOffRequest->leaveType)->name ?? ($timeOffRequest->leave_type ?? '-');
    $divisionName = $employee->division->name ?? '-';
    $positionName = $employee->position ?? '-';
    $cabangName = $employee->cabang->name ?? ($employee->cabang->nama_cabang ?? '-');

    // Hanya Admin dan Super Admin yang boleh melakukan Reset ke Pending (Atasan tidak bisa)
    $authUser = auth()->user();
    $canResetRequest = false;
    if ($authUser) {
        $allowedResetRoles = ['admin', 'super_admin'];
        if (method_exists($authUser, 'hasAnyRole')) {
            $canResetRequest = $authUser->hasAnyRole(['admin', 'super_admin', 'super admin']);
        }
        if (!$canResetRequest && isset($authUser->role)) {
            $userRole = strtolower(str_replace(['-', ' '], '_', trim((string) $authUser->role)));
            $canResetRequest = in_array($userRole, $allowedResetRoles, true);
        }
        if (!$canResetRequest && method_exists($authUser, 'roles')) {
            $canResetRequest = $authUser->roles
                ->pluck('name')
                ->map(fn($r) => strtolower(str_replace(['-', ' '], '_', trim((string) $r))))
                ->intersect($allowedResetRoles)
                ->isNotEmpty();
        }
    }
?>

<div x-data="{
        confirmModal: {
            open: false,
            actionType: '',
            title: '',
            description: '',
            badgeText: '',
            buttonText: '',
            buttonClass: '',
            formId: '',
            reason: '',
            submitting: false
        },
        lightboxUrl: null,
        openConfirm(cfg) {
            this.confirmModal = {
                open: true,
                actionType: cfg.actionType || 'approve',
                title: cfg.title || 'Konfirmasi Tindakan',
                description: cfg.description || '',
                badgeText: cfg.badgeText || 'Konfirmasi',
                buttonText: cfg.buttonText || 'Lanjutkan',
                buttonClass: cfg.buttonClass || 'bg-[#0F6A3A] hover:bg-[#0c552e] text-white',
                formId: cfg.formId || '',
                reason: cfg.reason ?? '',
                submitting: false
            };
        },
        closeConfirm() {
            if (this.confirmModal.submitting) return;
            this.confirmModal.open = false;
        },
        submitConfirmed() {
            if (!this.confirmModal.formId || this.confirmModal.submitting) return;
            const form = document.getElementById(this.confirmModal.formId);
            if (!form) return;

            if (this.confirmModal.actionType === 'reject') {
                const reasonInput = form.querySelector('input[name=reason]');
                if (reasonInput) {
                    reasonInput.value = this.confirmModal.reason || '';
                }
            }

            this.confirmModal.submitting = true;
            form.submit();
        }
    }" @keydown.escape.window="closeConfirm(); lightboxUrl = null;">

    
    
    
    <div class="md:hidden -mx-3 -mt-3 pb-32 bg-gradient-to-b from-emerald-50/70 via-slate-50 to-slate-100 min-h-screen">
        <div class="bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 text-white pt-3 pb-16 px-4 rounded-b-[28px] shadow-md">
            <div class="flex items-center justify-between gap-2">
                <a href="<?php echo e(route('atasan.time-off-approval.index')); ?>"
                    class="w-9 h-9 -ml-1 rounded-full flex items-center justify-center text-white hover:bg-white/20 active:scale-95 transition"
                    aria-label="Kembali ke Daftar ACC Time Off">
                    <span class="material-symbols-outlined text-[21px]">arrow_back</span>
                </a>
                <h1 class="text-[15px] font-extrabold tracking-tight">Review Pengajuan</h1>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase border <?php echo e($badgeClass); ?>">
                    <?php echo e($statusVal); ?>

                </span>
            </div>
        </div>

        <div class="px-4 -mt-11 space-y-4 relative z-10">
            <?php if(session('error')): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-900 px-3.5 py-2.5 rounded-2xl text-xs font-semibold flex items-center gap-2 shadow-sm">
                    <span class="material-symbols-outlined text-rose-600 text-lg shrink-0">error</span>
                    <span><?php echo e(session('error')); ?></span>
                </div>
            <?php endif; ?>

            <?php if(session('success')): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-3.5 py-2.5 rounded-2xl text-xs font-semibold flex items-center gap-2 shadow-sm">
                    <span class="material-symbols-outlined text-emerald-600 text-lg shrink-0">check_circle</span>
                    <span><?php echo e(session('success')); ?></span>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-4 space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#0F6A3A] via-emerald-600 to-teal-600 text-white font-extrabold text-sm flex items-center justify-center shrink-0">
                        <?php echo e($initials ?: 'KR'); ?>

                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-extrabold text-slate-900 truncate"><?php echo e($employeeName); ?></h2>
                        <p class="text-[11px] text-slate-500 truncate">
                            <?php echo e($divisionName); ?> &bull; <?php echo e($positionName); ?>

                        </p>
                    </div>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50/70 border border-emerald-200/80 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Jenis Time Off</p>
                        <p class="font-extrabold text-slate-900 mt-0.5"><?php echo e($leaveName); ?></p>
                    </div>

                    <div class="rounded-xl bg-gradient-to-r from-sky-50 to-cyan-50/70 border border-sky-200/80 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Periode</p>
                        <p class="font-extrabold text-slate-900 mt-0.5"><?php echo e($start === $end ? $start : "{$start} - {$end}"); ?></p>
                        <?php if(!empty($timeOffRequest->time_start) && !empty($timeOffRequest->time_end)): ?>
                            <p class="text-[11px] text-sky-900 mt-1">
                                Jam Izin: <strong><?php echo e($timeOffRequest->time_start); ?> - <?php echo e($timeOffRequest->time_end); ?></strong>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="rounded-xl bg-gradient-to-r from-amber-50 to-orange-50/70 border border-amber-200/80 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Durasi Hari</p>
                        <p class="font-black text-emerald-800 text-sm mt-0.5"><?php echo e($durasiHariLabel); ?> Hari</p>
                    </div>
                </div>

                <?php if($isWithBalance): ?>
                    <div class="bg-emerald-50 border border-emerald-200/80 rounded-2xl p-3.5 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-900 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm text-emerald-700">account_balance_wallet</span>
                                <span>Saldo Cuti Tahunan</span>
                            </span>
                            <span class="text-[10px] font-bold text-emerald-700 bg-white px-2 py-0.5 rounded-full border border-emerald-200">
                                <?php echo e($activeBalance->period_year ?? date('Y')); ?>

                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="bg-white rounded-xl p-2 border border-emerald-100">
                                <p class="text-[9px] text-slate-500 font-semibold">Saldo Awal</p>
                                <p class="text-xs font-extrabold text-emerald-800 mt-0.5"><?php echo e($remDaysLabel); ?> hr</p>
                            </div>
                            <div class="bg-white rounded-xl p-2 border border-emerald-100">
                                <p class="text-[9px] text-slate-500 font-semibold">Dipotong</p>
                                <p class="text-xs font-extrabold text-amber-700 mt-0.5"><?php echo e($durasiHariLabel); ?> hr</p>
                            </div>
                            <div class="bg-white rounded-xl p-2 border border-emerald-100">
                                <p class="text-[9px] text-slate-500 font-semibold">Sisa</p>
                                <p class="text-xs font-extrabold <?php echo e($afterAcc < 0 ? 'text-rose-600' : 'text-emerald-800'); ?> mt-0.5">
                                    <?php echo e($afterAccLabel); ?> hr
                                </p>
                            </div>
                        </div>

                        <?php if($activeBalance && ($activeBalance->extended_expired_date || $activeBalance->expired_date)): ?>
                            <p class="text-[10px] text-emerald-800">
                                Berlaku s/d:
                                <strong><?php echo e(\Carbon\Carbon::parse($activeBalance->extended_expired_date ?? $activeBalance->expired_date)->translatedFormat('d F Y')); ?></strong>
                                <?php echo e($activeBalance->extended_expired_date ? '(Diperpanjang 3 bln)' : ''); ?>

                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="bg-gradient-to-br from-slate-50 to-emerald-50/30 rounded-xl p-3.5 border border-slate-200/80">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Alasan Pengajuan</p>
                    <p class="text-xs text-slate-800 mt-1 whitespace-pre-line leading-relaxed"><?php echo e($timeOffRequest->reason ?: '-'); ?></p>
                </div>

                <?php if(!empty($photoUrls)): ?>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-2">Lampiran Bukti</p>
                        <div class="grid grid-cols-2 gap-2.5">
                            <?php $__currentLoopData = $photoUrls; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <button type="button" @click="lightboxUrl = <?php echo \Illuminate\Support\Js::from($url)->toHtml() ?>"
                                    class="block rounded-xl overflow-hidden border border-slate-200 shadow-2xs text-left cursor-pointer">
                                    <img src="<?php echo e($url); ?>" alt="Lampiran" class="w-full h-28 object-cover">
                                </button>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                <?php endif; ?>

                
                <?php if($timeOffRequest->status === 'pending'): ?>
                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <form id="mobileApproveForm" action="<?php echo e(route('atasan.time-off-approval.approve', $timeOffRequest->id)); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <button type="button"
                                @click="openConfirm({
                                    actionType: 'approve',
                                    badgeText: 'Konfirmasi Persetujuan',
                                    title: 'Setujui Pengajuan Time Off?',
                                    description: 'Pengajuan <?php echo e(addslashes($employeeName)); ?> (<?php echo e($durasiHariLabel); ?> hari) akan disetujui. Saldo cuti (jika berkategori potong saldo) akan otomatis diperbarui.',
                                    buttonText: 'Ya, Setujui',
                                    buttonClass: 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0c552e] hover:to-emerald-700 text-white',
                                    formId: 'mobileApproveForm'
                                })"
                                class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0c552e] hover:to-emerald-700 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-sm transition cursor-pointer">
                                <span class="material-symbols-outlined text-base">check_circle</span>
                                <span>Setujui (Final)</span>
                            </button>
                        </form>

                        <form id="mobileRejectForm" action="<?php echo e(route('atasan.time-off-approval.reject', $timeOffRequest->id)); ?>" method="POST"
                            class="space-y-2 bg-rose-50/80 border border-rose-200/80 rounded-xl p-3">
                            <?php echo csrf_field(); ?>
                            <input type="text" id="mobileRejectReasonInput" name="reason" placeholder="Alasan penolakan (opsional)"
                                class="w-full px-3 py-2 rounded-xl bg-white border border-rose-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-rose-500">
                            <button type="button"
                                @click="openConfirm({
                                    actionType: 'reject',
                                    badgeText: 'Konfirmasi Penolakan',
                                    title: 'Tolak Pengajuan Time Off?',
                                    description: 'Pengajuan <?php echo e(addslashes($employeeName)); ?> akan ditolak dan statusnya tidak aktif.',
                                    buttonText: 'Ya, Tolak',
                                    buttonClass: 'bg-rose-600 hover:bg-rose-700 text-white',
                                    formId: 'mobileRejectForm',
                                    reason: document.getElementById('mobileRejectReasonInput')?.value || ''
                                })"
                                class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer">
                                <span class="material-symbols-outlined text-base">cancel</span>
                                <span>Tolak Pengajuan</span>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600">
                            Status: <strong class="uppercase text-slate-900"><?php echo e($timeOffRequest->status); ?></strong>
                            &bull; <?php echo e($timeOffRequest->updated_at?->translatedFormat('d F Y H:i') ?? '-'); ?>

                            <?php if($timeOffRequest->manager_rejected_reason): ?>
                                <p class="mt-1 text-rose-600 font-semibold">Alasan: <?php echo e($timeOffRequest->manager_rejected_reason); ?></p>
                            <?php endif; ?>
                        </div>

                        <?php if($canResetRequest): ?>
                            <form id="mobileResetForm" action="<?php echo e(route('atasan.time-off-approval.reset', $timeOffRequest->id)); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <button type="button"
                                    @click="openConfirm({
                                        actionType: 'reset',
                                        badgeText: 'Reset Status',
                                        title: 'Kembalikan ke Pending?',
                                        description: 'Status pengajuan akan di-reset ke Pending dan saldo cuti yang sudah terpotong (jika ada) akan dikembalikan.',
                                        buttonText: 'Ya, Reset Pending',
                                        buttonClass: 'bg-amber-500 hover:bg-amber-600 text-white',
                                        formId: 'mobileResetForm'
                                    })"
                                    class="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 transition shadow-sm cursor-pointer">
                                    <span class="material-symbols-outlined text-base">restart_alt</span>
                                    <span>Reset ke Pending</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    
    
    
    <div class="hidden md:block w-full px-4 lg:px-6 py-5 space-y-5">
        <div class="rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-5 lg:p-6 shadow-md">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold tracking-wide">
                        <span class="material-symbols-outlined text-xs">verified_user</span>
                        <span>Persetujuan Level 1 &bull; Divisi</span>
                    </div>
                    <h1 class="text-xl lg:text-2xl font-extrabold tracking-tight">Review Pengajuan Time Off</h1>
                    <p class="text-xs lg:text-sm text-emerald-50/90">
                        Periksa detail cuti/izin anggota tim, saldo cuti, serta lampiran sebelum memberikan keputusan.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs text-emerald-100 font-medium bg-black/15 px-3 py-1.5 rounded-xl border border-white/15">
                        Diajukan <?php echo e($timeOffRequest->created_at?->translatedFormat('d M Y, H:i') ?? '-'); ?>

                    </span>
                    <span class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold uppercase border shadow-2xs <?php echo e($badgeClass); ?>">
                        <?php echo e(strtoupper($timeOffRequest->status ?? 'pending')); ?>

                    </span>
                    <a href="<?php echo e(route('atasan.time-off-approval.index')); ?>"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white text-[#0F6A3A] hover:bg-emerald-50 text-xs font-extrabold shadow-2xs transition">
                        <span class="material-symbols-outlined text-sm">arrow_back</span>
                        <span>Kembali ke Daftar</span>
                    </a>
                </div>
            </div>
        </div>

        <?php if(session('error')): ?>
            <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-900 p-4 rounded-xl text-sm font-medium shadow-2xs flex items-center gap-2.5">
                <span class="material-symbols-outlined text-rose-600">error</span>
                <span><?php echo e(session('error')); ?></span>
            </div>
        <?php endif; ?>

        <?php if(session('success')): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 p-4 rounded-xl text-sm font-medium shadow-2xs flex items-center gap-2.5">
                <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                <span><?php echo e(session('success')); ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            
            <div class="lg:col-span-8 bg-white rounded-2xl border border-emerald-100 shadow-sm p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#0F6A3A] via-emerald-600 to-teal-600 text-white font-extrabold text-base flex items-center justify-center shrink-0 shadow-sm">
                            <?php echo e($initials ?: 'KR'); ?>

                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900"><?php echo e($employeeName); ?></h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Divisi: <strong class="text-emerald-800 font-semibold"><?php echo e($divisionName); ?></strong>
                                &bull; Jabatan: <strong class="text-slate-700 font-semibold"><?php echo e($positionName); ?></strong>
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/80 text-xs font-bold">
                        <span class="material-symbols-outlined text-sm text-[#0F6A3A]">apartment</span>
                        <span><?php echo e($cabangName); ?></span>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div class="bg-gradient-to-br from-emerald-50 to-teal-50/60 border border-emerald-200/80 rounded-2xl p-4">
                        <div class="flex items-center gap-1.5 text-xs text-emerald-800 font-bold">
                            <span class="material-symbols-outlined text-base text-[#0F6A3A]">event_note</span>
                            <span>Jenis Time Off</span>
                        </div>
                        <p class="font-extrabold text-slate-900 mt-1.5"><?php echo e($leaveName); ?></p>
                    </div>

                    <div class="bg-gradient-to-br from-sky-50 to-cyan-50/60 border border-sky-200/80 rounded-2xl p-4">
                        <div class="flex items-center gap-1.5 text-xs text-sky-800 font-bold">
                            <span class="material-symbols-outlined text-base text-sky-600">date_range</span>
                            <span>Periode</span>
                        </div>
                        <p class="font-extrabold text-slate-900 mt-1.5"><?php echo e($start === $end ? $start : "{$start} - {$end}"); ?></p>
                        <?php if(!empty($timeOffRequest->time_start) && !empty($timeOffRequest->time_end)): ?>
                            <p class="text-xs text-sky-900 mt-1">
                                Jam Izin: <strong><?php echo e($timeOffRequest->time_start); ?> - <?php echo e($timeOffRequest->time_end); ?></strong>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="bg-gradient-to-br from-amber-50 to-orange-50/60 border border-amber-200/80 rounded-2xl p-4">
                        <div class="flex items-center gap-1.5 text-xs text-amber-800 font-bold">
                            <span class="material-symbols-outlined text-base text-amber-600">schedule</span>
                            <span>Durasi Hari</span>
                        </div>
                        <p class="font-black text-[#0F6A3A] text-base mt-1.5"><?php echo e($durasiHariLabel); ?> Hari</p>
                    </div>
                </div>

                <?php if($isWithBalance): ?>
                    <div class="bg-gradient-to-r from-emerald-50 via-teal-50/60 to-emerald-50 border border-emerald-200/90 rounded-2xl p-4 text-sm space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-950 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base text-[#0F6A3A]">account_balance_wallet</span>
                                <span>Informasi Saldo Cuti Tahunan (CT) Karyawan</span>
                            </span>
                            <span class="text-xs font-bold text-emerald-800 bg-white px-2.5 py-0.5 rounded-full border border-emerald-200">
                                Periode <?php echo e($activeBalance->period_year ?? date('Y')); ?>

                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div class="bg-white rounded-xl p-3 border border-emerald-200/70">
                                <p class="text-slate-500">Saldo Tersedia Saat Ini</p>
                                <p class="text-sm font-extrabold text-emerald-800 mt-0.5"><?php echo e($remDaysLabel); ?> Hari</p>
                            </div>
                            <div class="bg-white rounded-xl p-3 border border-amber-200/70">
                                <p class="text-slate-500">Akan Dipotong</p>
                                <p class="text-sm font-extrabold text-amber-700 mt-0.5"><?php echo e($durasiHariLabel); ?> Hari</p>
                            </div>
                            <div class="bg-white rounded-xl p-3 border border-emerald-200/70">
                                <p class="text-slate-500">Sisa Saldo Setelah ACC</p>
                                <p class="text-sm font-extrabold <?php echo e($afterAcc < 0 ? 'text-rose-600' : 'text-emerald-800'); ?> mt-0.5">
                                    <?php echo e($afterAccLabel); ?> Hari
                                </p>
                            </div>
                        </div>

                        <?php if($activeBalance && ($activeBalance->extended_expired_date || $activeBalance->expired_date)): ?>
                            <p class="text-[11px] text-emerald-800">
                                Masa berlaku s/d:
                                <strong><?php echo e(\Carbon\Carbon::parse($activeBalance->extended_expired_date ?? $activeBalance->expired_date)->translatedFormat('d F Y')); ?></strong>
                                <?php echo e($activeBalance->extended_expired_date ? '(Sudah diperpanjang 3 bulan)' : ''); ?>

                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="bg-gradient-to-br from-slate-50 to-emerald-50/25 border border-slate-200/80 rounded-2xl p-4">
                    <p class="text-xs text-emerald-900 font-bold uppercase tracking-wide flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm text-[#0F6A3A]">description</span>
                        <span>Alasan Pengajuan</span>
                    </p>
                    <p class="text-sm text-slate-700 mt-1.5 whitespace-pre-line leading-relaxed"><?php echo e($timeOffRequest->reason ?: '-'); ?></p>
                </div>

                <?php if(!empty($photoUrls)): ?>
                    <div>
                        <p class="text-xs font-bold text-slate-700 uppercase tracking-wide mb-2.5 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm text-emerald-700">attach_file</span>
                            <span>Lampiran Bukti</span>
                        </p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <?php $__currentLoopData = $photoUrls; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <button type="button" @click="lightboxUrl = <?php echo \Illuminate\Support\Js::from($url)->toHtml() ?>"
                                    class="block rounded-xl overflow-hidden border border-emerald-200/80 hover:border-emerald-500 shadow-2xs transition group text-left cursor-pointer">
                                    <img src="<?php echo e($url); ?>" alt="Lampiran"
                                        class="w-full h-32 object-cover group-hover:scale-[1.02] transition-transform">
                                </button>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            
            <div class="lg:col-span-4 space-y-5">
                <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-50 to-teal-50/70 px-5 py-3.5 border-b border-emerald-100">
                        <h2 class="text-sm font-extrabold text-emerald-950 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-[#0F6A3A]">gavel</span>
                            <span>Tindakan Persetujuan</span>
                        </h2>
                        <p class="text-xs text-emerald-800/80 mt-0.5">Keputusan persetujuan untuk pengajuan anggota tim</p>
                    </div>

                    <div class="p-5 space-y-4">
                        <?php if($timeOffRequest->status === 'pending'): ?>
                            <form id="desktopApproveForm" action="<?php echo e(route('atasan.time-off-approval.approve', $timeOffRequest->id)); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <button type="button"
                                    @click="openConfirm({
                                        actionType: 'approve',
                                        badgeText: 'Konfirmasi Persetujuan',
                                        title: 'Setujui Pengajuan Time Off?',
                                        description: 'Pengajuan <?php echo e(addslashes($employeeName)); ?> (<?php echo e($durasiHariLabel); ?> hari) akan diproses. Saldo cuti (jika berkategori potong saldo) akan otomatis diperbarui.',
                                        buttonText: 'Ya, Setujui',
                                        buttonClass: 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0c552e] hover:to-emerald-700 text-white',
                                        formId: 'desktopApproveForm'
                                    })"
                                    class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0c552e] hover:to-emerald-700 text-white text-sm font-bold flex items-center justify-center gap-1.5 shadow-sm transition cursor-pointer">
                                    <span class="material-symbols-outlined text-base">check_circle</span>
                                    <span>Setujui (Final)</span>
                                </button>
                            </form>

                            <form id="desktopRejectForm" action="<?php echo e(route('atasan.time-off-approval.reject', $timeOffRequest->id)); ?>" method="POST"
                                class="space-y-2.5 pt-3.5 border-t border-slate-100">
                                <?php echo csrf_field(); ?>
                                <label class="block text-xs font-semibold text-slate-600">Catatan / Alasan Penolakan</label>
                                <input type="text" id="desktopRejectReasonInput" name="reason" placeholder="Alasan penolakan (opsional)"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-rose-200/90 bg-rose-50/30 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-rose-500">
                                <button type="button"
                                    @click="openConfirm({
                                        actionType: 'reject',
                                        badgeText: 'Konfirmasi Penolakan',
                                        title: 'Tolak Pengajuan Time Off?',
                                        description: 'Pengajuan <?php echo e(addslashes($employeeName)); ?> akan ditolak.',
                                        buttonText: 'Ya, Tolak',
                                        buttonClass: 'bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white',
                                        formId: 'desktopRejectForm',
                                        reason: document.getElementById('desktopRejectReasonInput')?.value || ''
                                    })"
                                    class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white text-sm font-bold flex items-center justify-center gap-1.5 shadow-2xs transition cursor-pointer">
                                    <span class="material-symbols-outlined text-base">cancel</span>
                                    <span>Tolak</span>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="space-y-3.5">
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 leading-relaxed">
                                    Pengajuan ini sudah diproses dengan status
                                    <strong class="uppercase text-slate-900"><?php echo e($timeOffRequest->status); ?></strong>
                                    pada <?php echo e($timeOffRequest->updated_at?->translatedFormat('d F Y H:i') ?? '-'); ?>.
                                    <?php if($timeOffRequest->manager_rejected_reason): ?>
                                        <p class="mt-2 text-rose-600 font-semibold">Alasan Penolakan: <?php echo e($timeOffRequest->manager_rejected_reason); ?></p>
                                    <?php endif; ?>
                                </div>

                                <?php if($canResetRequest): ?>
                                    <form id="desktopResetForm" action="<?php echo e(route('atasan.time-off-approval.reset', $timeOffRequest->id)); ?>" method="POST">
                                        <?php echo csrf_field(); ?>
                                        <button type="button"
                                            @click="openConfirm({
                                                actionType: 'reset',
                                                badgeText: 'Reset Status',
                                                title: 'Kembalikan ke Pending?',
                                                description: 'Status pengajuan akan di-reset ke Pending dan saldo cuti yang sudah terpotong (jika ada) akan dikembalikan.',
                                                buttonText: 'Ya, Reset Pending',
                                                buttonClass: 'bg-amber-500 hover:bg-amber-600 text-white',
                                                formId: 'desktopResetForm'
                                            })"
                                            class="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold flex items-center justify-center gap-1.5 transition shadow-sm cursor-pointer">
                                            <span class="material-symbols-outlined text-base">restart_alt</span>
                                            <span>Reset ke Pending</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm overflow-hidden text-xs">
                    <div class="bg-gradient-to-r from-sky-50 to-emerald-50/60 px-5 py-3 border-b border-emerald-100">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-emerald-950 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm text-[#0F6A3A]">badge</span>
                            <span>Ringkasan Karyawan</span>
                        </h3>
                    </div>
                    <div class="p-5 space-y-3">
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Cabang</span>
                            <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/70">
                                <?php echo e($cabangName); ?>

                            </span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Divisi</span>
                            <span class="font-bold text-slate-800"><?php echo e($divisionName); ?></span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-slate-500">Kategori Cuti</span>
                            <span class="px-2.5 py-0.5 rounded-md <?php echo e($isWithBalance ? 'bg-amber-50 text-amber-800 border border-amber-200/70' : 'bg-sky-50 text-sky-800 border border-sky-200/70'); ?> font-bold">
                                <?php echo e($isWithBalance ? 'Potong Saldo Tahunan' : 'Non-Saldo / Izin'); ?>

                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    
    
    <div x-show="confirmModal.open" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-[2px]"
        @click.self="closeConfirm()">
        <div x-show="confirmModal.open"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/70">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800"
                    x-text="confirmModal.badgeText"></span>
                <button type="button" @click="closeConfirm()"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="p-5 space-y-3.5">
                <h3 class="text-base font-extrabold text-slate-900" x-text="confirmModal.title"></h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" x-text="confirmModal.description"></p>

                <template x-if="confirmModal.actionType === 'reject'">
                    <div class="space-y-1.5 pt-1">
                        <label class="block text-xs font-bold text-slate-700">Alasan Penolakan (Opsional)</label>
                        <input type="text" x-model="confirmModal.reason"
                            placeholder="Tuliskan alasan jika diperlukan..."
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500/30 focus:border-rose-600">
                    </div>
                </template>
            </div>

            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" @click="closeConfirm()" :disabled="confirmModal.submitting"
                    class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs sm:text-sm font-bold transition cursor-pointer disabled:opacity-50">
                    Batal
                </button>
                <button type="button" @click="submitConfirmed()" :disabled="confirmModal.submitting"
                    :class="confirmModal.buttonClass"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer disabled:opacity-60">
                    <span x-show="confirmModal.submitting" class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                    <span x-text="confirmModal.submitting ? 'Memproses...' : confirmModal.buttonText"></span>
                </button>
            </div>
        </div>
    </div>

    
    
    
    <div x-show="lightboxUrl" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-[2px]"
        @click.self="lightboxUrl = null">
        <div class="relative max-w-3xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <span class="text-xs font-extrabold text-slate-700">Preview Lampiran Bukti</span>
                <div class="flex items-center gap-2">
                    <a :href="lightboxUrl" target="_blank"
                        class="text-xs font-bold text-[#0F6A3A] hover:underline inline-flex items-center gap-1">
                        <span>Buka Tab Baru</span>
                        <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                    </a>
                    <button type="button" @click="lightboxUrl = null"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>
            </div>
            <div class="p-4 bg-slate-900 flex items-center justify-center">
                <img :src="lightboxUrl" alt="Preview Lampiran" class="max-h-[75vh] w-auto object-contain rounded-lg">
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/atasan/time-off-approval/show.blade.php ENDPATH**/ ?>
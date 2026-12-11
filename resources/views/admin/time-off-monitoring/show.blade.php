@extends('layouts.app')

@section('title', 'Detail Monitoring Time Off')

@section('content')
@php
$routePrefix = request()->routeIs('superadmin.*') ? 'superadmin' : 'admin';

$start = $timeOffRequest->start_date
? \Carbon\Carbon::parse($timeOffRequest->start_date)->translatedFormat('d F Y')
: '-';
$end = $timeOffRequest->end_date
? \Carbon\Carbon::parse($timeOffRequest->end_date)->translatedFormat('d F Y')
: $start;

$photoUrls = $timeOffRequest->photo_urls ?? [];
$isWithBalance = $timeOffRequest->leaveType?->category === 'with_balance';
$remDays = $activeBalance ? (float) $activeBalance->remaining_days : 0.0;
$durasiHari = (float) ($timeOffRequest->total_days ?? 1);
$snapshotSisa = $timeOffRequest->sisa_cuti ?? $remDays;

$employee = $timeOffRequest->employes;
$employeeName = $employee->name ?? '-';
$initials = collect(explode(' ', trim($employeeName)))
->filter()
->take(2)
->map(fn($p) => strtoupper(mb_substr($p, 0, 1)))
->implode('');

$leaveName = optional($timeOffRequest->leaveType)->name ?? ($timeOffRequest->leave_type ?? '-');
$divisionName = $employee->division->name ?? '-';
$isBdDivision = (bool) ($employee->division->is_bd ?? false);
$positionName = $employee->position ?? '-';
$positionLower = strtolower(trim((string) $positionName));
$cabangName = $employee->cabang->name ?? ($employee->cabang->nama_cabang ?? '-');

$hasBdRoute = \Illuminate\Support\Facades\Schema::hasTable('approval_routes')
&& $employee
&& app(\App\Services\ApprovalRoutingService::class)->findActiveCustomRoute($employee, 'time_off')?->target_type ===
'owner_bd';

$isRoutedToBd = (($timeOffRequest->owner_scope ?? null) === 'bd')
|| $isBdDivision
|| $hasBdRoute;

$isManagerOrHrdManager = str_contains($positionLower, 'manager')
|| str_contains($positionLower, 'atasan')
|| str_contains($positionLower, 'kepala')
|| str_contains($positionLower, 'spv')
|| str_contains($positionLower, 'supervisor')
|| str_contains($positionLower, 'hrd manager');

$approvalTarget = ($isRoutedToBd || $isManagerOrHrdManager) ? 'owner' : 'manager';

$approvalLabel = match (true) {
$isRoutedToBd => 'Persetujuan Owner BD',
$isManagerOrHrdManager => 'Persetujuan Owner',
default => 'Persetujuan Atasan Langsung',
};

$approverUser = $approvalTarget === 'owner'
? $timeOffRequest->ownerApprover
: $timeOffRequest->managerApprover;

$stepStatus = strtolower((string) (
$approvalTarget === 'owner'
? ($timeOffRequest->owner_status ?? $timeOffRequest->status ?? 'pending')
: ($timeOffRequest->manager_status ?? $timeOffRequest->status ?? 'pending')
));

$rejectedReason = $approvalTarget === 'owner'
? ($timeOffRequest->owner_rejected_reason ?? $timeOffRequest->rejected_reason ?? null)
: ($timeOffRequest->manager_rejected_reason ?? $timeOffRequest->rejected_reason ?? null);

$rawStatus = strtolower((string) ($timeOffRequest->status ?? 'pending'));
$statusVal = in_array($stepStatus, ['approved', 'rejected'], true) ? $stepStatus : $rawStatus;

$badgeClass = match ($statusVal) {
'approved' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
'rejected' => 'bg-rose-100 text-rose-900 border-rose-300',
default => 'bg-amber-100 text-amber-900 border-amber-300',
};

$statusLabel = match ($statusVal) {
'approved' => 'DISETUJUI',
'rejected' => 'DITOLAK',
default => 'MENUNGGU',
};

$stepBadge = match ($stepStatus) {
'approved' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
'rejected' => 'bg-rose-100 text-rose-800 border-rose-200',
default => 'bg-amber-100 text-amber-800 border-amber-200',
};

$resetRouteName = $routePrefix . '.time-off-monitoring.reset';
$hasResetRoute = \Illuminate\Support\Facades\Route::has($resetRouteName);
$resetActionUrl = $hasResetRoute
? route($resetRouteName, $timeOffRequest->id)
: url('/') . '/' . $routePrefix . '/time-off-monitoring/' . $timeOffRequest->id . '/reset';
$canResetTimeOff = $statusVal !== 'pending';
@endphp

<div x-data="{ openResetModal: false, isSubmitting: false }"
    @keydown.escape.window="if (!isSubmitting) openResetModal = false" class="w-full space-y-5">

    {{-- Banner Header Gradasi Hijau Emerald --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 text-white p-6 md:p-7 shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . '.time-off-monitoring.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold tracking-wide">
                            <span class="material-symbols-outlined text-xs">monitoring</span>
                            <span>MONITORING &bull; {{ strtoupper($routePrefix) }}</span>
                        </span>
                    </div>
                    <h1 class="text-xl md:text-2xl font-extrabold tracking-tight">Detail Monitoring Time Off</h1>
                    <p class="text-xs md:text-sm text-emerald-100">
                        Pantau status persetujuan, saldo cuti, alasan, serta riwayat tindakan pengajuan karyawan.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span
                    class="text-xs text-emerald-50 font-medium bg-black/15 px-3 py-1.5 rounded-xl border border-white/15">
                    Diajukan {{ $timeOffRequest->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                </span>
                <span
                    class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold uppercase border shadow-2xs {{ $badgeClass }}">
                    {{ $statusLabel }}
                </span>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div
        class="bg-emerald-50 border border-emerald-200 text-emerald-900 p-4 rounded-2xl text-sm font-medium shadow-sm flex items-center gap-2.5">
        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div
        class="bg-rose-50 border border-rose-200 text-rose-900 p-4 rounded-2xl text-sm font-medium shadow-sm flex items-center gap-2.5">
        <span class="material-symbols-outlined text-rose-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    {{-- Grid Utama 12 Kolom --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri (8/12) --}}
        <div class="lg:col-span-8 bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-4">
                <div class="flex items-center gap-3.5">
                    <div
                        class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-700 to-teal-600 text-white font-extrabold text-base flex items-center justify-center shrink-0 shadow-sm">
                        {{ $initials ?: 'KR' }}
                    </div>
                    <div>
                        <h2 class="text-lg font-extrabold text-gray-900">{{ $employeeName }}</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Divisi: <strong class="text-emerald-800 font-semibold">{{ $divisionName }}</strong>
                            &bull; Jabatan: <strong class="text-gray-700 font-semibold">{{ $positionName }}</strong>
                        </p>
                    </div>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/80 text-xs font-bold">
                    <span class="material-symbols-outlined text-sm text-emerald-700">apartment</span>
                    <span>{{ $cabangName }}</span>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div class="bg-emerald-50/60 border border-emerald-200/80 rounded-2xl p-4">
                    <div class="flex items-center gap-1.5 text-xs text-emerald-800 font-bold">
                        <span class="material-symbols-outlined text-base text-emerald-700">event_note</span>
                        <span>Jenis Time Off</span>
                    </div>
                    <p class="font-extrabold text-gray-900 mt-1.5">{{ $leaveName }}</p>
                </div>

                <div class="bg-teal-50/60 border border-teal-200/80 rounded-2xl p-4">
                    <div class="flex items-center gap-1.5 text-xs text-teal-800 font-bold">
                        <span class="material-symbols-outlined text-base text-teal-700">date_range</span>
                        <span>Periode</span>
                    </div>
                    <p class="font-extrabold text-gray-900 mt-1.5">{{ $start === $end ? $start : "{$start} - {$end}" }}
                    </p>
                    @if(!empty($timeOffRequest->time_start) && !empty($timeOffRequest->time_end))
                    <p class="text-xs text-teal-900 mt-1">
                        Jam Izin: <strong>{{ $timeOffRequest->time_start }} - {{ $timeOffRequest->time_end }}</strong>
                    </p>
                    @endif
                </div>

                <div class="bg-amber-50/60 border border-amber-200/80 rounded-2xl p-4">
                    <div class="flex items-center gap-1.5 text-xs text-amber-800 font-bold">
                        <span class="material-symbols-outlined text-base text-amber-600">schedule</span>
                        <span>Durasi Hari</span>
                    </div>
                    <p class="font-black text-emerald-800 text-base mt-1.5">{{ $durasiHari }} Hari</p>
                </div>
            </div>

            @if($isWithBalance)
            <div class="bg-emerald-50/50 border border-emerald-200/90 rounded-2xl p-4 text-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="text-xs font-extrabold uppercase tracking-wider text-emerald-950 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-emerald-700">account_balance_wallet</span>
                        <span>Informasi Saldo Cuti Tahunan (CT) Karyawan</span>
                    </span>
                    <span
                        class="text-xs font-bold text-emerald-800 bg-white px-2.5 py-0.5 rounded-full border border-emerald-200">
                        Periode {{ $activeBalance->period_year ?? date('Y') }}
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="bg-white rounded-xl p-3 border border-emerald-200/70">
                        <p class="text-gray-500">Saldo Tersedia</p>
                        <p class="text-sm font-extrabold text-emerald-800 mt-0.5">{{ $remDays }} Hari</p>
                    </div>
                    <div class="bg-white rounded-xl p-3 border border-amber-200/70">
                        <p class="text-gray-500">Durasi Pengajuan</p>
                        <p class="text-sm font-extrabold text-amber-700 mt-0.5">{{ $durasiHari }} Hari</p>
                    </div>
                    <div class="bg-white rounded-xl p-3 border border-teal-200/70">
                        <p class="text-gray-500">Snapshot Sisa Tercatat</p>
                        <p class="text-sm font-extrabold text-teal-800 mt-0.5">{{ $snapshotSisa }} Hari</p>
                    </div>
                </div>
            </div>
            @endif

            <div class="bg-gray-50/80 border border-gray-200/80 rounded-2xl p-4">
                <p class="text-xs text-emerald-900 font-bold uppercase tracking-wide flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-emerald-700">description</span>
                    <span>Alasan Pengajuan</span>
                </p>
                <p class="text-sm text-gray-700 mt-1.5 whitespace-pre-line leading-relaxed">{{ $timeOffRequest->reason
                    ?: '-' }}</p>
            </div>

            @if(!empty($photoUrls))
            <div>
                <p class="text-xs font-bold text-gray-700 uppercase tracking-wide mb-2.5 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-emerald-700">attach_file</span>
                    <span>Lampiran Bukti</span>
                </p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($photoUrls as $url)
                    <a href="{{ $url }}" target="_blank"
                        class="block rounded-xl overflow-hidden border border-emerald-200/80 hover:border-emerald-500 shadow-2xs transition group">
                        <img src="{{ $url }}" alt="Lampiran"
                            class="w-full h-32 object-cover group-hover:scale-[1.02] transition-transform">
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Kolom Kanan (4/12) --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden">
                <div class="bg-emerald-50/80 px-5 py-3.5 border-b border-emerald-100">
                    <h2 class="text-sm font-extrabold text-emerald-950 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-emerald-700">fact_check</span>
                        <span>Jalur Persetujuan</span>
                    </h2>
                    <p class="text-xs text-emerald-800/80 mt-0.5">1 tahap ACC final sesuai kategori jabatan &amp; divisi
                    </p>
                </div>

                <div class="p-5 space-y-3.5 text-xs">
                    <div class="bg-gray-50/80 rounded-xl p-3.5 border border-gray-200/80 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-gray-700 font-bold">{{ $approvalLabel }}</span>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $stepBadge }}">
                                {{ strtoupper($stepStatus) }}
                            </span>
                        </div>
                        @if($approverUser)
                        <p class="text-[11px] text-gray-600">Oleh: <strong class="text-gray-800">{{ $approverUser->name
                                }}</strong></p>
                        @endif
                        @if($rejectedReason)
                        <p class="pt-1 text-rose-600 font-semibold">Alasan: {{ $rejectedReason }}</p>
                        @endif
                    </div>

                    @if($canResetTimeOff)
                    <div class="pt-3 border-t border-gray-100">
                        <button type="button" @click="openResetModal = true"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 transition shadow-sm cursor-pointer">
                            <span class="material-symbols-outlined text-base">restart_alt</span>
                            <span>Reset ke Pending (Admin HRD)</span>
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden text-xs">
                <div class="bg-teal-50/70 px-5 py-3 border-b border-teal-100">
                    <h3
                        class="text-xs font-extrabold uppercase tracking-wider text-emerald-950 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm text-emerald-700">badge</span>
                        <span>Ringkasan Karyawan</span>
                    </h3>
                </div>
                <div class="p-5 space-y-3">
                    <div class="flex items-center justify-between py-1.5 border-b border-gray-100">
                        <span class="text-gray-500">Cabang</span>
                        <span
                            class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/70">{{
                            $cabangName }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-gray-100">
                        <span class="text-gray-500">Divisi</span>
                        <span class="font-bold text-gray-800">{{ $divisionName }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5">
                        <span class="text-gray-500">Kategori Cuti</span>
                        <span
                            class="px-2.5 py-0.5 rounded-md {{ $isWithBalance ? 'bg-amber-50 text-amber-800 border border-amber-200/70' : 'bg-teal-50 text-teal-800 border border-teal-200/70' }} font-bold">
                            {{ $isWithBalance ? 'Potong Saldo Tahunan' : 'Non-Saldo / Izin' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Reset ke Pending --}}
    @if($canResetTimeOff)
    <div x-show="openResetModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
        aria-labelledby="resetModalTitle">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="openResetModal" x-transition.opacity
                class="fixed inset-0 transition-opacity bg-gray-900/60 backdrop-blur-xs"
                @click="if (!isSubmitting) openResetModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="openResetModal" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="inline-block w-full max-w-md overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl border border-emerald-100 relative z-10">
                <div
                    class="bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 px-5 py-4 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">restart_alt</span>
                        </div>
                        <div>
                            <h3 id="resetModalTitle" class="text-sm font-extrabold tracking-tight">Konfirmasi Reset
                                Status</h3>
                            <p class="text-[11px] text-emerald-100/90">Kembalikan pengajuan ke status Pending</p>
                        </div>
                    </div>
                    <button type="button" @click="if (!isSubmitting) openResetModal = false" :disabled="isSubmitting"
                        class="text-emerald-100 hover:text-white rounded-lg p-1 transition cursor-pointer disabled:opacity-50">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div
                        class="bg-emerald-50/70 border border-emerald-200/80 rounded-xl p-3.5 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-extrabold text-gray-900 text-sm">{{ $employeeName }}</p>
                            <p class="text-[11px] text-gray-600 mt-0.5">{{ $leaveName }} &bull; {{ $durasiHari }} Hari
                            </p>
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase border {{ $badgeClass }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="bg-amber-50/80 border border-amber-200/90 rounded-xl p-3.5 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-amber-600 text-base shrink-0 mt-0.5">info</span>
                        <p class="text-amber-950 leading-relaxed font-medium">
                            Reset status pengajuan ini kembali ke <strong>Pending</strong>? Jika sudah
                            <strong>Disetujui</strong>, saldo cuti akan dikembalikan.
                        </p>
                    </div>

                    <form id="resetTimeOffForm" action="{{ $resetActionUrl }}" method="POST"
                        @submit="isSubmitting = true"
                        class="pt-2 border-t border-gray-100 flex items-center justify-end gap-2">
                        @csrf
                        <button type="button" @click="openResetModal = false" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 font-bold hover:bg-gray-50 transition cursor-pointer disabled:opacity-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer disabled:opacity-60">
                            <span class="material-symbols-outlined text-sm" :class="isSubmitting ? 'animate-spin' : ''"
                                x-text="isSubmitting ? 'progress_activity' : 'check_circle'">check_circle</span>
                            <span x-text="isSubmitting ? 'Memproses...' : 'Ya, Reset ke Pending'">Ya, Reset ke
                                Pending</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
@extends('layouts.app')

@section('title', 'Detail Persetujuan Time Off')

@section('content')
@php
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
$afterApprove = max(0.0, $remDays - $durasiHari);

$statusVal = strtolower((string) ($timeOffRequest->status ?? 'pending'));
$badgeClass = match ($statusVal) {
'approved' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
'rejected' => 'bg-rose-100 text-rose-900 border-rose-300',
default => 'bg-amber-100 text-amber-900 border-amber-300',
};

$statusLabel = match ($statusVal) {
'approved' => 'DISETUJUI',
'rejected' => 'DITOLAK',
default => 'MENUNGGU APPROVE',
};

$ownerStatus = strtolower((string) ($timeOffRequest->owner_status ?? 'pending'));

$ownerBadge = match ($ownerStatus) {
'approved' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
'rejected' => 'bg-rose-100 text-rose-800 border-rose-200',
default => 'bg-amber-100 text-amber-800 border-amber-200',
};

$approverDisplayName = $timeOffRequest->ownerApprover?->user?->name
?? ($timeOffRequest->ownerApprover?->name ?? null);

$approvedAtDisplay = $timeOffRequest->owner_approved_at
? \Carbon\Carbon::parse($timeOffRequest->owner_approved_at)->translatedFormat('d F Y, H:i')
: null;

$employee = $timeOffRequest->employes;
$employeeName = $employee?->user?->name ?? ($employee?->name ?? '-');
$initials = collect(explode(' ', trim($employeeName)))
->filter()
->take(2)
->map(fn($p) => strtoupper(mb_substr($p, 0, 1)))
->implode('');

$leaveName = optional($timeOffRequest->leaveType)->name ?? ($timeOffRequest->leave_type ?? '-');
$divisionName = $employee?->division?->name ?? '-';
$positionName = $employee?->position ?? '-';
$cabangName = $employee?->cabang?->name ?? ($employee?->cabang?->nama_cabang ?? '-');
@endphp

<div x-data="{ openApproveModal: false, openRejectModal: false, openResetModal: false, isSubmitting: false }"
    @keydown.escape.window="if (!isSubmitting) { openApproveModal = false; openRejectModal = false; openResetModal = false; }"
    class="w-full px-3 sm:px-6 py-5 space-y-5 bg-gradient-to-b from-emerald-50/50 via-slate-50/30 to-transparent min-h-screen">

    {{-- Banner Header --}}
    <div class="rounded-2xl bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] text-white p-5 sm:p-6 shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold tracking-wide">
                    <span class="material-symbols-outlined text-xs">verified</span>
                    <span>Persetujuan &bull; {{ $scopeLabel ?? 'Owner' }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Detail Persetujuan Time Off</h1>
                <p class="text-xs sm:text-sm text-emerald-50/90">
                    Periksa informasi pengajuan, saldo cuti, alasan, serta lampiran sebelum menetapkan keputusan.
                </p>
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
                <a href="{{ route('management.time-off-approval.index', ['status' => $statusVal === 'pending' ? 'pending' : 'processed']) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white text-[#065F46] hover:bg-emerald-50 text-xs font-extrabold shadow-2xs transition">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div
        class="bg-emerald-50 border border-emerald-200 border-l-4 border-l-[#059669] text-emerald-950 p-4 rounded-xl text-sm font-medium shadow-2xs flex items-center gap-2.5">
        <span class="material-symbols-outlined text-[#059669]">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div
        class="bg-rose-50 border border-rose-200 border-l-4 border-l-rose-600 text-rose-950 p-4 rounded-xl text-sm font-medium shadow-2xs flex items-center gap-2.5">
        <span class="material-symbols-outlined text-rose-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div
        class="bg-rose-50 border border-rose-200 border-l-4 border-l-rose-600 text-rose-950 p-4 rounded-xl text-sm font-medium shadow-2xs">
        <p class="font-bold">Periksa kembali input Anda:</p>
        <ul class="list-disc list-inside text-xs mt-1 space-y-0.5">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Grid Utama 12 Kolom --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri (8/12) --}}
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3.5">
                    <div
                        class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#065F46] via-[#059669] to-[#0D9488] text-white font-extrabold text-base flex items-center justify-center shrink-0 shadow-sm">
                        {{ $initials ?: 'KR' }}
                    </div>
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">{{ $employeeName }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Divisi: <strong class="text-[#065F46] font-semibold">{{ $divisionName }}</strong>
                            &bull; Jabatan: <strong class="text-slate-700 font-semibold">{{ $positionName }}</strong>
                        </p>
                    </div>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-[#065F46] border border-emerald-200/80 text-xs font-bold">
                    <span class="material-symbols-outlined text-sm text-[#059669]">apartment</span>
                    <span>{{ $cabangName }}</span>
                </span>
            </div>

            {{-- 3 Kartu Info --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div
                    class="bg-gradient-to-br from-emerald-50/90 to-teal-50/60 border border-emerald-200/80 rounded-2xl p-4">
                    <div class="flex items-center gap-1.5 text-xs text-[#065F46] font-bold">
                        <span class="material-symbols-outlined text-base text-[#059669]">event_note</span>
                        <span>Jenis Time Off</span>
                    </div>
                    <p class="font-extrabold text-slate-900 mt-1.5">{{ $leaveName }}</p>
                </div>

                <div class="bg-gradient-to-br from-sky-50/90 to-cyan-50/60 border border-sky-200/80 rounded-2xl p-4">
                    <div class="flex items-center gap-1.5 text-xs text-sky-800 font-bold">
                        <span class="material-symbols-outlined text-base text-sky-600">date_range</span>
                        <span>Periode</span>
                    </div>
                    <p class="font-extrabold text-slate-900 mt-1.5">{{ $start === $end ? $start : "{$start} - {$end}" }}
                    </p>
                    @if(!empty($timeOffRequest->time_start) && !empty($timeOffRequest->time_end))
                    <p class="text-xs text-sky-900 mt-1">
                        Jam Izin: <strong>{{ $timeOffRequest->time_start }} - {{ $timeOffRequest->time_end }}</strong>
                    </p>
                    @endif
                </div>

                <div
                    class="bg-gradient-to-br from-amber-50/90 to-orange-50/60 border border-amber-200/80 rounded-2xl p-4">
                    <div class="flex items-center gap-1.5 text-xs text-amber-800 font-bold">
                        <span class="material-symbols-outlined text-base text-amber-600">schedule</span>
                        <span>Durasi Hari</span>
                    </div>
                    <p class="font-black text-[#065F46] text-base mt-1.5">{{ $durasiHari }} Hari</p>
                </div>
            </div>

            @if($isWithBalance)
            <div
                class="bg-gradient-to-r from-emerald-50/90 via-teal-50/60 to-emerald-50/90 border border-emerald-200/90 rounded-2xl p-4 text-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="text-xs font-extrabold uppercase tracking-wider text-emerald-950 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-[#059669]">account_balance_wallet</span>
                        <span>Saldo Cuti Tahunan Karyawan</span>
                    </span>
                    <span
                        class="text-xs font-bold text-[#065F46] bg-white px-2.5 py-0.5 rounded-full border border-emerald-200">
                        Periode {{ $activeBalance->period_year ?? date('Y') }}
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="bg-white rounded-xl p-3 border border-emerald-200/70">
                        <p class="text-slate-500">Saldo Tersedia</p>
                        <p class="text-sm font-extrabold text-[#065F46] mt-0.5">{{ $remDays }} Hari</p>
                    </div>
                    <div class="bg-white rounded-xl p-3 border border-amber-200/70">
                        <p class="text-slate-500">Pemotongan Cuti</p>
                        <p class="text-sm font-extrabold text-amber-700 mt-0.5">{{ $durasiHari }} Hari</p>
                    </div>
                    <div class="bg-white rounded-xl p-3 border border-sky-200/70">
                        <p class="text-slate-500">Sisa Setelah Approve</p>
                        <p
                            class="text-sm font-extrabold {{ $afterApprove < 0 ? 'text-rose-600' : 'text-sky-900' }} mt-0.5">
                            {{ $afterApprove }} Hari</p>
                    </div>
                </div>
                @if($activeBalance && ($activeBalance->extended_expired_date || $activeBalance->expired_date))
                <p class="text-[11px] text-emerald-900">
                    Masa berlaku s/d: <strong>{{ \Carbon\Carbon::parse($activeBalance->extended_expired_date ??
                        $activeBalance->expired_date)->translatedFormat('d F Y') }}</strong>
                    {{ $activeBalance->extended_expired_date ? '(Sudah diperpanjang 3 bulan)' : '' }}
                </p>
                @endif
            </div>
            @endif

            <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-4">
                <p class="text-xs text-slate-800 font-bold uppercase tracking-wide flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-[#059669]">description</span>
                    <span>Alasan Pengajuan</span>
                </p>
                <p class="text-sm text-slate-700 mt-1.5 whitespace-pre-line leading-relaxed">{{ $timeOffRequest->reason
                    ?: '-' }}</p>
            </div>

            @if(!empty($photoUrls))
            <div>
                <p class="text-xs font-bold text-slate-700 uppercase tracking-wide mb-2.5 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-[#059669]">attach_file</span>
                    <span>Lampiran Bukti</span>
                </p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($photoUrls as $url)
                    <a href="{{ $url }}" target="_blank"
                        class="block rounded-xl overflow-hidden border border-slate-200 hover:border-[#059669] shadow-2xs transition group">
                        <img src="{{ $url }}" alt="Lampiran"
                            class="w-full h-32 object-cover group-hover:scale-[1.02] transition-transform">
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Kolom Kanan (4/12): Keputusan & Jalur Persetujuan --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-50 to-teal-50/70 px-5 py-3.5 border-b border-emerald-100">
                    <h2 class="text-sm font-extrabold text-emerald-950 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-[#059669]">fact_check</span>
                        <span>Keputusan &amp; Jalur Persetujuan</span>
                    </h2>
                    <p class="text-xs text-emerald-800/80 mt-0.5">Status validasi, approver &amp; tindakan persetujuan
                    </p>
                </div>

                <div class="p-5 space-y-3.5 text-xs">
                    <div class="bg-slate-50/90 rounded-xl p-3.5 border border-slate-200/80 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 font-bold">Persetujuan {{ $scopeLabel ?? 'Owner' }}</span>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $ownerBadge }}">
                                {{ strtoupper($ownerStatus) }}
                            </span>
                        </div>
                        @if($approverDisplayName)
                        <p class="text-[11px] text-slate-600">Diproses oleh: <strong class="text-slate-800">{{
                                $approverDisplayName }}</strong></p>
                        @endif
                        @if($approvedAtDisplay)
                        <p class="text-[11px] text-slate-500">Waktu: <strong class="text-slate-700">{{
                                $approvedAtDisplay }}</strong></p>
                        @endif
                        @if($timeOffRequest->owner_rejected_reason)
                        <p class="pt-1 text-rose-600 font-semibold">Alasan: {{ $timeOffRequest->owner_rejected_reason }}
                        </p>
                        @endif
                    </div>

                    @if($statusVal === 'pending')
                    <div class="pt-3 border-t border-slate-100 space-y-2.5">
                        <button type="button" @click="openApproveModal = true"
                            class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] hover:from-[#064E3B] hover:via-[#047857] hover:to-[#0F766E] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-sm transition cursor-pointer">
                            <span class="material-symbols-outlined text-base">check_circle</span>
                            <span>Approve Final</span>
                        </button>

                        <button type="button" @click="openRejectModal = true"
                            class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-sm transition cursor-pointer">
                            <span class="material-symbols-outlined text-base">cancel</span>
                            <span>Tolak Final</span>
                        </button>
                    </div>
                    @else
                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <div
                            class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 space-y-1">
                            <div>
                                Pengajuan ini berstatus <strong class="uppercase text-slate-800">{{ $statusLabel
                                    }}</strong>
                                pada {{ $approvedAtDisplay ?? ($timeOffRequest->updated_at?->translatedFormat('d F Y
                                H:i') ?? '-') }}.
                            </div>
                            @if($approverDisplayName)
                            <div>
                                Diproses oleh: <strong class="text-slate-800">{{ $approverDisplayName }}</strong>
                            </div>
                            @endif
                        </div>
                        <button type="button" @click="openResetModal = true"
                            class="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 transition shadow-sm cursor-pointer">
                            <span class="material-symbols-outlined text-base">restart_alt</span>
                            <span>Reset ke Pending</span>
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Kartu Ringkasan Karyawan --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden text-xs">
                <div class="bg-gradient-to-r from-slate-50 to-emerald-50/50 px-5 py-3 border-b border-slate-100">
                    <h3
                        class="text-xs font-extrabold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm text-[#059669]">badge</span>
                        <span>Ringkasan Karyawan</span>
                    </h3>
                </div>
                <div class="p-5 space-y-3">
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500">Cabang</span>
                        <span
                            class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-[#065F46] font-bold border border-emerald-200/70">{{
                            $cabangName }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500">Divisi</span>
                        <span class="font-bold text-slate-800">{{ $divisionName }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5">
                        <span class="text-slate-500">Kategori</span>
                        <span
                            class="px-2.5 py-0.5 rounded-md {{ $isWithBalance ? 'bg-amber-50 text-amber-800 border border-amber-200/70' : 'bg-sky-50 text-sky-800 border border-sky-200/70' }} font-bold">
                            {{ $isWithBalance ? 'Potong Saldo Tahunan' : 'Non-Saldo / Izin' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Approve Final --}}
    @if($statusVal === 'pending')
    <div x-show="openApproveModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 text-center sm:block sm:p-0">
            <div x-show="openApproveModal" x-transition.opacity
                class="fixed inset-0 transition-opacity bg-slate-900/60 backdrop-blur-[1px]"
                @click="if (!isSubmitting) openApproveModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="openApproveModal" x-transition
                class="inline-block w-full max-w-md overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl border border-emerald-100 relative z-10">
                <div
                    class="bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] px-5 py-4 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">check_circle</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold tracking-tight">Konfirmasi Approve Final</h3>
                            <p class="text-[11px] text-emerald-100/90">Tetapkan status pengajuan menjadi Disetujui</p>
                        </div>
                    </div>
                    <button type="button" @click="if (!isSubmitting) openApproveModal = false" :disabled="isSubmitting"
                        class="text-emerald-100 hover:text-white rounded-lg p-1 transition cursor-pointer">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-xl p-3.5">
                        <p class="font-extrabold text-slate-900 text-sm">{{ $employeeName }}</p>
                        <p class="text-[11px] text-slate-600 mt-0.5">{{ $leaveName }} &bull; {{ $durasiHari }} Hari</p>
                    </div>
                    <p class="text-slate-600 leading-relaxed">
                        Setujui pengajuan Time Off ini secara final? Jika termasuk jenis potong saldo cuti, saldo akan
                        otomatis disesuaikan.
                    </p>
                    <form action="{{ route('management.time-off-approval.approve', $timeOffRequest->id) }}"
                        method="POST" @submit="isSubmitting = true"
                        class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                        @csrf
                        <button type="button" @click="openApproveModal = false" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] hover:from-[#064E3B] hover:via-[#047857] hover:to-[#0F766E] text-white font-extrabold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                            <span class="material-symbols-outlined text-sm">check_circle</span>
                            <span x-text="isSubmitting ? 'Memproses...' : 'Ya, Approve Final'">Ya, Approve Final</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Tolak Final --}}
    <div x-show="openRejectModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 text-center sm:block sm:p-0">
            <div x-show="openRejectModal" x-transition.opacity
                class="fixed inset-0 transition-opacity bg-slate-900/60 backdrop-blur-[1px]"
                @click="if (!isSubmitting) openRejectModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="openRejectModal" x-transition
                class="inline-block w-full max-w-md overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl border border-rose-100 relative z-10">
                <div
                    class="bg-gradient-to-r from-rose-700 via-rose-600 to-red-600 px-5 py-4 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">cancel</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold tracking-tight">Konfirmasi Tolak Final</h3>
                            <p class="text-[11px] text-rose-100/90">Tolak pengajuan Time Off secara final</p>
                        </div>
                    </div>
                    <button type="button" @click="if (!isSubmitting) openRejectModal = false" :disabled="isSubmitting"
                        class="text-rose-100 hover:text-white rounded-lg p-1 transition cursor-pointer">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <form action="{{ route('management.time-off-approval.reject', $timeOffRequest->id) }}" method="POST"
                    @submit="isSubmitting = true" class="p-5 space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Alasan Penolakan (Opsional)</label>
                        <textarea name="reason" rows="3" placeholder="Tuliskan catatan atau alasan penolakan..."
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500"></textarea>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="openRejectModal = false" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                            <span class="material-symbols-outlined text-sm">cancel</span>
                            <span x-text="isSubmitting ? 'Memproses...' : 'Ya, Tolak Final'">Ya, Tolak Final</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @else
    {{-- Modal Reset ke Pending --}}
    <div x-show="openResetModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 text-center sm:block sm:p-0">
            <div x-show="openResetModal" x-transition.opacity
                class="fixed inset-0 transition-opacity bg-slate-900/60 backdrop-blur-[1px]"
                @click="if (!isSubmitting) openResetModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="openResetModal" x-transition
                class="inline-block w-full max-w-md overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl border border-emerald-100 relative z-10">
                <div
                    class="bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] px-5 py-4 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">restart_alt</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold tracking-tight">Konfirmasi Reset Status</h3>
                            <p class="text-[11px] text-emerald-100/90">Kembalikan pengajuan ke status Pending</p>
                        </div>
                    </div>
                    <button type="button" @click="if (!isSubmitting) openResetModal = false" :disabled="isSubmitting"
                        class="text-emerald-100 hover:text-white rounded-lg p-1 transition cursor-pointer">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div class="bg-amber-50/80 border border-amber-200/90 rounded-xl p-3.5 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-amber-600 text-base shrink-0 mt-0.5">info</span>
                        <p class="text-amber-950 leading-relaxed font-medium">
                            Reset status pengajuan ini kembali ke <strong>Pending</strong>? Jika sebelumnya
                            <strong>Disetujui</strong>, saldo cuti yang terpotong akan dikembalikan.
                        </p>
                    </div>
                    <form action="{{ route('management.time-off-approval.reset', $timeOffRequest->id) }}" method="POST"
                        @submit="isSubmitting = true"
                        class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                        @csrf
                        <button type="button" @click="openResetModal = false" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] hover:from-[#064E3B] hover:via-[#047857] hover:to-[#0F766E] text-white font-extrabold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                            <span class="material-symbols-outlined text-sm">check_circle</span>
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
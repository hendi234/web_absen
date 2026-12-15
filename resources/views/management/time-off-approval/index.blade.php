@extends('layouts.app')

@section('title', 'Persetujuan Final Time Off')

@section('content')
@php
$currentTab = $statusFilter ?? 'pending';
$activeListCount = method_exists($requests, 'total') ? $requests->total() : $requests->count();

$formatHari = function ($val): string {
$num = (float) ($val ?? 0);
$clean = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
return $clean === '' ? '0' : $clean;
};
@endphp

<div
    class="w-full px-2 sm:px-4 py-4 space-y-5 bg-gradient-to-b from-emerald-50/50 via-slate-50/30 to-transparent min-h-screen">

    {{-- Banner Header Modern --}}
    <div class="rounded-2xl bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] text-white p-5 sm:p-6 shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <div
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold tracking-wide">
                    <span class="material-symbols-outlined text-xs">verified</span>
                    <span>Persetujuan Final &bull; {{ $scopeLabel ?? 'Owner' }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Persetujuan Final Time Off</h1>
                <p class="text-xs sm:text-sm text-emerald-50/90">
                    Review antrean cuti &amp; izin karyawan, berikan keputusan, dan pantau riwayat yang sudah diproses.
                </p>
            </div>

            <span
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold bg-white text-[#065F46] shadow-sm self-start sm:self-center">
                <span class="material-symbols-outlined text-sm">shield_person</span>
                <span>{{ $scopeLabel ?? 'Owner' }}</span>
            </span>
        </div>
    </div>

    @if(session('success'))
    <div
        class="bg-emerald-50 border border-emerald-200 dark:border-emerald-800 border-l-4 border-l-[#059669] text-emerald-950 px-3.5 py-2.5 sm:px-4 sm:py-3 rounded-xl text-xs sm:text-sm font-medium flex items-center gap-2.5 shadow-2xs">
        <span class="material-symbols-outlined text-[#059669] text-[18px] shrink-0">check_circle</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div
        class="bg-rose-50 border border-rose-200 dark:border-rose-800 border-l-4 border-l-rose-600 text-rose-950 px-3.5 py-2.5 sm:px-4 sm:py-3 rounded-xl text-xs sm:text-sm font-medium flex items-center gap-2.5 shadow-2xs">
        <span class="material-symbols-outlined text-rose-600 text-[18px] shrink-0">error</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    {{-- Tab Navigasi Antrean vs Sudah Diproses --}}
    <div class="bg-white rounded-2xl p-2 border border-slate-200/90 shadow-sm flex flex-wrap items-center gap-2">
        <a href="{{ route('management.time-off-approval.index', array_merge(request()->except('page'), ['status' => 'pending'])) }}"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold transition {{ $currentTab === 'pending' ? 'bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span class="material-symbols-outlined text-sm">pending_actions</span>
            <span>Menunggu Approve</span>
            <span
                class="px-2 py-0.5 rounded-full text-[10px] {{ $currentTab === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">
                {{ $pendingCount ?? 0 }}
            </span>
        </a>

        <a href="{{ route('management.time-off-approval.index', array_merge(request()->except('page'), ['status' => 'processed'])) }}"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold transition {{ $currentTab === 'processed' ? 'bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span class="material-symbols-outlined text-sm">task_alt</span>
            <span>Sudah Diproses</span>
            <span
                class="px-2 py-0.5 rounded-full text-[10px] {{ $currentTab === 'processed' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">
                {{ $processedCount ?? 0 }}
            </span>
        </a>

        <a href="{{ route('management.time-off-approval.index', array_merge(request()->except('page'), ['status' => 'all'])) }}"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold transition {{ $currentTab === 'all' ? 'bg-gradient-to-r from-[#065F46] via-[#059669] to-[#0D9488] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span class="material-symbols-outlined text-sm">list_alt</span>
            <span>Semua</span>
            <span
                class="px-2 py-0.5 rounded-full text-[10px] {{ $currentTab === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                {{ ($pendingCount ?? 0) + ($processedCount ?? 0) }}
            </span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('management.time-off-approval.index') }}"
        class="bg-white rounded-2xl p-3.5 border border-slate-200/90 shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center gap-2.5">
        <input type="hidden" name="status" value="{{ $currentTab }}">

        <div class="flex-1 relative">
            <span
                class="material-symbols-outlined text-slate-400 text-lg absolute left-3.5 top-1/2 -translate-y-1/2">search</span>
            <input type="text" name="search" value="{{ request('search') }}"
                placeholder="Cari nama, NIP, alasan, atau approver..."
                class="w-full pl-10 pr-4 py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-[#059669] transition">
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
            <input type="date" name="start_date" value="{{ request('start_date') }}"
                class="px-3.5 py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:bg-white focus:border-[#059669]">

            <input type="date" name="end_date" value="{{ request('end_date') }}"
                class="px-3.5 py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:bg-white focus:border-[#059669]">

            <button type="submit"
                class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#059669] to-[#0D9488] hover:from-[#047857] hover:to-[#0F766E] text-white text-sm font-bold shadow-sm transition cursor-pointer">
                Filter
            </button>

            @if(request('search') || request('start_date') || request('end_date') || $currentTab !== 'pending')
            <a href="{{ route('management.time-off-approval.index') }}"
                class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold transition text-center">
                Reset
            </a>
            @endif
        </div>
    </form>

    {{-- 3 Kartu Ringkasan Modern --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div
            class="bg-gradient-to-br from-white to-amber-50/40 rounded-2xl p-4 border border-slate-200/90 shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-amber-100/80 text-amber-700 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">pending_actions</span>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Menunggu Approve</p>
                    <p class="text-lg font-extrabold text-slate-900 mt-0.5">{{ $pendingCount ?? $activeListCount }}
                        Pengajuan</p>
                </div>
            </div>
            <span
                class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                ANTREAN
            </span>
        </div>

        <div
            class="bg-gradient-to-br from-white to-emerald-50/50 rounded-2xl p-4 border border-slate-200/90 shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-emerald-100/80 text-[#059669] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">verified</span>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sudah Diproses</p>
                    <p class="text-lg font-extrabold text-[#065F46] mt-0.5">{{ $processedCount ?? 0 }} Pengajuan</p>
                    <p class="text-[11px] text-slate-500">
                        ACC: <strong class="text-emerald-700">{{ $approvedCount ?? 0 }}</strong> &bull;
                        Tolak: <strong class="text-rose-600">{{ $rejectedCount ?? 0 }}</strong>
                    </p>
                </div>
            </div>
            <span class="material-symbols-outlined text-emerald-500/80">task_alt</span>
        </div>

        <div
            class="bg-gradient-to-br from-white to-teal-50/40 rounded-2xl p-4 border border-slate-200/90 shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-teal-100/80 text-teal-700 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">calendar_month</span>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Durasi Tampil</p>
                    <p class="text-lg font-extrabold text-slate-900 mt-0.5">{{ $formatHari($totalDaysQueued) }} Hari</p>
                    <p class="text-[11px] text-slate-500">Potong saldo: <strong>{{ $withBalanceCount }}</strong></p>
                </div>
            </div>
            <span class="material-symbols-outlined text-teal-500/80">event_available</span>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden w-full">
        <div
            class="px-5 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50/90 to-emerald-50/30 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-800">
                    @if($currentTab === 'processed')
                    Riwayat Pengajuan Sudah Diproses
                    @elseif($currentTab === 'all')
                    Semua Pengajuan Time Off ({{ $scopeLabel ?? 'Owner' }})
                    @else
                    Daftar Pengajuan Menunggu Approve
                    @endif
                </h2>
                @if(method_exists($requests, 'total') && $requests->total() > 0)
                <p class="text-xs text-slate-500 mt-0.5">
                    Menampilkan {{ $requests->firstItem() }}–{{ $requests->lastItem() }} dari {{ $requests->total() }}
                    pengajuan
                </p>
                @endif
            </div>
        </div>

        {{-- MOBILE CARD LIST (< 768px) --}}
        <div class="block md:hidden space-y-3 p-3">
            @forelse($requests as $item)
            @php
            $mStart = $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') : '-';
            $mEnd = $item->end_date ? \Carbon\Carbon::parse($item->end_date)->translatedFormat('d M Y') : $mStart;
            $mPeriode = $mStart === $mEnd ? $mStart : "{$mStart} s/d {$mEnd}";
            $mDurasi = $formatHari($item->total_days ?? 1) . ' hr';
            $mEmpName = $item->employes?->user?->name ?? $item->employes?->name ?? '-';
            $mEmpNip = $item->employes?->user?->nip ?? ($item->employes?->nip ?? '-');
            $mDivName = $item->employes?->division?->name ?? '-';

            $mStatus = strtolower((string) ($item->owner_status && $item->owner_status !== 'pending'
                ? $item->owner_status
                : ($item->status ?? 'pending')));

            $mBadgeStyle = match ($mStatus) {
                'approved' => 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 border-emerald-200 dark:border-emerald-700',
                'rejected' => 'bg-rose-100 dark:bg-rose-900/50 text-rose-800 dark:text-rose-200 border-rose-200 dark:border-rose-700',
                default => 'bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 border-amber-200 dark:border-amber-700',
            };

            $mStatusText = match ($mStatus) {
                'approved' => 'DISETUJUI',
                'rejected' => 'DITOLAK',
                default => 'MENUNGGU APPROVE',
            };

            $mApproverName = $item->ownerApprover?->user?->name ?? ($item->ownerApprover?->name ?? null);
            $mProcessedAt = $item->owner_approved_at
                ? \Carbon\Carbon::parse($item->owner_approved_at)->translatedFormat('d M Y, H:i')
                : null;
            @endphp
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-3.5 shadow-sm space-y-2.5 text-slate-800 dark:text-slate-100">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 uppercase truncate">{{ $mEmpName }}</p>
                        <p class="text-[10.5px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">NIP: {{ $mEmpNip }} &bull; {{ $mDivName }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold tracking-wide border shrink-0 {{ $mBadgeStyle }}">
                        {{ $mStatusText }}
                    </span>
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-100 dark:border-slate-700/80 p-2.5 space-y-1 text-[11px]">
                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ optional($item->leaveType)->name ?? $item->leave_type ?? '-' }}</p>
                    <p class="text-slate-600 dark:text-slate-300">
                        {{ $mPeriode }} &bull; <strong class="text-emerald-700 dark:text-emerald-400">{{ $mDurasi }}</strong>
                    </p>
                    <p class="text-slate-500 dark:text-slate-400 line-clamp-2">Alasan: {{ $item->reason ?: '-' }}</p>
                    @if($mStatus !== 'pending')
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 pt-0.5">
                        Oleh: <strong class="text-slate-700 dark:text-slate-200">{{ $mApproverName ?? ($scopeLabel ?? 'Owner') }}</strong>
                        @if($mProcessedAt) &bull; {{ $mProcessedAt }} @endif
                    </p>
                    @endif
                </div>

                <div class="flex justify-end">
                    <a href="{{ route('management.time-off-approval.show', $item->id) }}"
                        class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-bold shadow-2xs transition">
                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                        <span>Periksa</span>
                    </a>
                </div>
            </div>
            @empty
            <div class="px-4 py-10 text-center text-xs text-slate-400 dark:text-slate-500">
                @if($currentTab === 'processed')
                Belum ada pengajuan Time Off yang diproses pada scope ini.
                @else
                Tidak ada pengajuan Time Off yang menunggu persetujuan pada scope ini.
                @endif
            </div>
            @endforelse
        </div>

        {{-- DESKTOP TABLE (>= 768px) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead>
                    <tr class="bg-slate-50/80">
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                            Karyawan</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                            Divisi</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                            Jenis</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                            Periode</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                            Alasan</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                            Status &amp; Diproses Oleh</th>
                        <th
                            class="px-4 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($requests as $item)
                    @php
                    $start = $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') :
                    '-';
                    $end = $item->end_date ? \Carbon\Carbon::parse($item->end_date)->translatedFormat('d M Y') : $start;
                    $periodeText = $start === $end ? $start : "{$start} s/d {$end}";
                    $durasiText = $formatHari($item->total_days ?? 1) . ' hr';
                    $empName = $item->employes?->user?->name ?? $item->employes?->name ?? '-';
                    $empNip = $item->employes?->user?->nip ?? ($item->employes?->nip ?? '-');
                    $divName = $item->employes?->division?->name ?? '-';

                    $effectiveStatus = strtolower((string) ($item->owner_status && $item->owner_status !== 'pending'
                    ? $item->owner_status
                    : ($item->status ?? 'pending')));

                    $statusBadgeStyle = match ($effectiveStatus) {
                    'approved' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'rejected' => 'bg-rose-100 text-rose-800 border-rose-200',
                    default => 'bg-amber-100 text-amber-800 border-amber-200',
                    };

                    $statusTextId = match ($effectiveStatus) {
                    'approved' => 'DISETUJUI',
                    'rejected' => 'DITOLAK',
                    default => 'MENUNGGU APPROVE',
                    };

                    $approverName = $item->ownerApprover?->user?->name ?? ($item->ownerApprover?->name ?? null);
                    $processedAt = $item->owner_approved_at
                    ? \Carbon\Carbon::parse($item->owner_approved_at)->translatedFormat('d M Y, H:i')
                    : null;
                    @endphp
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <div class="font-bold text-slate-800 uppercase">{{ $empName }}</div>
                            <div class="text-[11px] text-slate-400">NIP: {{ $empNip }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs font-semibold text-slate-600 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700">{{ $divName }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-700 font-bold whitespace-nowrap">
                            {{ optional($item->leaveType)->name ?? $item->leave_type ?? '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                            <span class="font-semibold text-slate-700">{{ $periodeText }}</span>
                            <span class="text-[11px] text-slate-400 ml-1">({{ $durasiText }})</span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs truncate" title="{{ $item->reason }}">
                            {{ $item->reason ?: '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap space-y-1">
                            <div>
                                <span
                                    class="px-2.5 py-1 rounded-full text-[10px] font-extrabold tracking-wide border {{ $statusBadgeStyle }}">
                                    {{ $statusTextId }}
                                </span>
                            </div>
                            @if($effectiveStatus !== 'pending')
                            <div class="text-[11px] text-slate-600 font-medium">
                                Oleh: <strong class="text-slate-800">{{ $approverName ?? ($scopeLabel ?? 'Owner')
                                    }}</strong>
                            </div>
                            @if($processedAt)
                            <div class="text-[10px] text-slate-400">{{ $processedAt }}</div>
                            @endif
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                            <a href="{{ route('management.time-off-approval.show', $item->id) }}"
                                class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-[#059669] hover:bg-[#047857] text-white font-bold shadow-2xs transition">
                                <span class="material-symbols-outlined text-sm">visibility</span>
                                <span>Periksa</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-xs text-slate-400">
                            @if($currentTab === 'processed')
                            Belum ada pengajuan Time Off yang diproses pada scope ini.
                            @else
                            Tidak ada pengajuan Time Off yang menunggu persetujuan pada scope ini.
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($requests, 'hasPages') && $requests->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/60">
            {{ $requests->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
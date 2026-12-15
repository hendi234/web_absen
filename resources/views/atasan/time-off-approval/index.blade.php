@extends('layouts.app')

@section('title', 'Persetujuan Cuti & Izin')

@section('content')
@php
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
@endphp

<div x-data="{
        activeTab: '{{ $initialTab }}',
        activeType: '{{ $selectedType }}',
        searchQuery: @js($selectedSearch),
        selectedMonth: @js($selectedMonth),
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

    {{-- ============================================================== --}}
    {{-- MODE MOBILE (< md) --}} {{--==============================================================--}} <div
        class="md:hidden -mx-3 -mt-3 pb-32 bg-[#f8fafc] dark:bg-slate-950 min-h-screen">
        <div
            class="bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 text-white pt-3 pb-16 px-4 rounded-b-[28px] shadow-md">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('atasan.dashboard') }}"
                    class="w-9 h-9 -ml-1 rounded-full flex items-center justify-center text-white hover:bg-white/20 transition"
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
                <a href="{{ route('atasan.overtime-approval.index') }}"
                    class="w-9 h-9 -mr-1 rounded-full flex items-center justify-center bg-white/15 hover:bg-white/25 text-white transition"
                    title="Approve Lembur">
                    <span class="material-symbols-outlined text-[19px]">schedule</span>
                </a>
            </div>
        </div>

        <div class="px-4 -mt-11 space-y-4 relative z-10">
            @if(session('success'))
            <div
                class="bg-emerald-50 border border-emerald-200 dark:border-emerald-800 text-emerald-900 px-3 py-2.5 rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0">check_circle</span>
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
                class="bg-rose-50 border border-rose-200 dark:border-rose-800 text-rose-900 px-3 py-2.5 rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 text-[18px] shrink-0">error</span>
                <span class="flex-1 min-w-0 leading-snug">{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                    class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
                    aria-label="Tutup notifikasi">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
            </div>
            @endif

            {{-- Switcher Tab Mobile --}}
            <div class="grid grid-cols-2 gap-1.5 bg-white p-1.5 rounded-2xl border border-slate-200/90 shadow-sm">
                <button type="button" @click="activeTab = 'pending'"
                    :class="activeTab === 'pending' ? 'bg-[#0F6A3A] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                    class="py-2 px-2.5 rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">pending_actions</span>
                    <span>Menunggu ({{ $totalItems }})</span>
                </button>
                <button type="button" @click="activeTab = 'approved'"
                    :class="activeTab === 'approved' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                    class="py-2 px-2.5 rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">verified</span>
                    <span>Disetujui ({{ $totalApprovedItems }})</span>
                </button>
            </div>

            {{-- Tab Pending Mobile --}}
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
                        <p class="text-2xl font-black text-amber-950 mt-2">{{ $totalItems }}</p>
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
                        <p class="text-2xl font-black text-emerald-950 mt-2">{{ $cutiCount }}</p>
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
                        <p class="text-2xl font-black text-sky-950 mt-2">{{ $izinCount }}</p>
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
                            {{ $formattedTotalDays }} <span class="text-xs font-bold">Hari</span>
                        </p>
                        <p class="text-[10px] text-indigo-800/80 font-medium mt-0.5">Total data tampil</p>
                    </div>
                </div>

                {{-- Filter Mobile --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-sm space-y-3">
                    <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
                        <button type="button" @click="selectType('all')"
                            :class="activeType === 'all' ? 'bg-[#0F6A3A] text-white shadow-xs' : 'text-slate-600'"
                            class="flex-1 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                            Semua ({{ $totalItems }})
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
                            <a href="{{ route('atasan.time-off-approval.index') }}"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold">
                                Reset
                            </a>
                        </template>
                    </div>
                </div>

                {{-- Daftar Kartu Pending Mobile --}}
                <div class="space-y-3">
                    @forelse($collection as $item)
                    @php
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
                    @endphp
                    <div x-show="activeType === 'all' || activeType === '{{ $rowKind }}'"
                        class="bg-white dark:bg-slate-800 rounded-2xl border {{ $isCuti ? 'border-emerald-200/80 dark:border-slate-700' : 'border-sky-200/80 dark:border-slate-700' }} p-4 shadow-sm space-y-3 text-slate-800 dark:text-slate-100">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div
                                    class="w-9 h-9 rounded-full {{ $isCuti ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }} font-extrabold text-xs flex items-center justify-center shrink-0">
                                    {{ $initials ?: 'KR' }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ $employeeName }}</p>
                                    <div class="mt-0.5 flex items-center gap-1 flex-wrap">
                                        @if($empPosition !== '' && $empPosition !== '-')
                                        <span
                                            class="inline-flex items-center px-1.5 py-0.2 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[9.5px] font-bold">
                                            {{ $empPosition }}
                                        </span>
                                        @endif
                                        <span class="text-[10px] text-slate-500 truncate">{{ $empDivision !== '' ?
                                            $empDivision : 'Divisi' }}</span>
                                    </div>
                                </div>
                            </div>

                            @if($isCuti)
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> CUTI
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-600"></span> IZIN
                            </span>
                            @endif
                        </div>

                        <div
                            class="{{ $isCuti ? 'bg-emerald-50/50 border-emerald-100' : 'bg-sky-50/50 border-sky-100' }} rounded-xl p-2.5 border space-y-1 text-[11px]">
                            <p class="font-bold text-slate-800">{{ $typeName }}</p>
                            <p class="text-slate-600">
                                {{ $start === $end ? $start : "{$start} s/d {$end}" }}
                                &bull; <strong class="{{ $isCuti ? 'text-emerald-700' : 'text-sky-700' }}">{{ $daysLabel
                                    }} hari</strong>
                            </p>
                            <p class="text-slate-600 line-clamp-2">
                                <span class="font-semibold text-slate-700">Alasan:</span> {{ $item->reason ?: '-' }}
                            </p>
                        </div>

                        <div class="flex justify-end">
                            <a href="{{ route('atasan.time-off-approval.show', $item->id) }}"
                                class="inline-flex items-center gap-1 px-4 py-2 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white text-xs font-bold shadow-xs transition">
                                <span class="material-symbols-outlined text-[15px]">visibility</span>
                                <span>Review</span>
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center shadow-sm">
                        <span class="material-symbols-outlined text-4xl text-emerald-300">event_available</span>
                        <p class="text-xs font-bold text-slate-600 mt-2">Tidak ada pengajuan Time Off</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Sesuaikan filter kategori, bulan, atau pencarian.
                        </p>
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- Tab Disetujui Mobile --}}
            <div x-show="activeTab === 'approved'" class="space-y-3">
                @forelse($approvedCollection as $appItem)
                @php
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
                @endphp
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-emerald-200/90 dark:border-slate-700 p-4 shadow-sm space-y-2.5 text-slate-800 dark:text-slate-100">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 truncate">{{ $appEmpName }}</p>
                            <div class="mt-0.5 flex items-center gap-1 flex-wrap">
                                @if($appEmpPosition !== '' && $appEmpPosition !== '-')
                                <span
                                    class="inline-flex items-center px-1.5 py-0.2 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[9.5px] font-bold">
                                    {{ $appEmpPosition }}
                                </span>
                                @endif
                                <span class="text-[10px] text-slate-500 truncate">{{ $appEmpDivision !== '' ?
                                    $appEmpDivision : 'Divisi' }}</span>
                            </div>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0">
                            <span class="material-symbols-outlined text-[13px]">check_circle</span> Disetujui
                        </span>
                    </div>
                    <div class="bg-emerald-50/60 border border-emerald-100 rounded-xl p-2.5 text-[11px] space-y-1">
                        <p class="font-bold text-slate-800">{{ $appTypeName }}</p>
                        <p class="text-slate-600">
                            {{ $appStart === $appEnd ? $appStart : "{$appStart} s/d {$appEnd}" }}
                            &bull; <strong class="text-emerald-700">{{ $appDaysLabel }} hari</strong>
                        </p>
                        <div
                            class="pt-1 border-t border-emerald-200/60 flex flex-wrap items-center gap-1 text-[10px] text-slate-700">
                            <span class="text-slate-500">Di-ACC oleh:</span>
                            <strong class="text-slate-900">{{ $approverInfo['name'] }}</strong>
                            @if($approverInfo['role_badge'])
                            <span
                                class="px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 font-extrabold text-[9px]">
                                {{ $approverInfo['role_badge'] }}
                            </span>
                            @endif
                        </div>
                        <p class="text-[10px] text-slate-500">Waktu ACC: {{ $accAt }}</p>
                    </div>
                    <div class="flex justify-end">
                        <a href="{{ route('atasan.time-off-approval.show', $appItem->id) }}"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold transition">
                            <span class="material-symbols-outlined text-[14px]">visibility</span>
                            <span>Lihat Detail</span>
                        </a>
                    </div>
                </div>
                @empty
                <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center shadow-sm">
                    <span class="material-symbols-outlined text-4xl text-slate-300">verified</span>
                    <p class="text-xs font-bold text-slate-600 mt-2">Belum ada pengajuan yang disetujui</p>
                </div>
                @endforelse
            </div>
        </div>
</div>

{{-- ============================================================== --}}
{{-- MODE DESKTOP / TABLET (>= md) --}}
{{-- ============================================================== --}}
<div class="hidden md:block max-w-7xl mx-auto px-2 sm:px-4 py-4 sm:py-6 space-y-6">
    {{-- Header Banner --}}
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
            <a href="{{ route('atasan.dashboard') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-bold transition">
                <span class="material-symbols-outlined text-[16px]">dashboard</span>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('atasan.overtime-approval.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-emerald-50 text-[#0F6A3A] text-xs font-extrabold shadow-sm transition">
                <span class="material-symbols-outlined text-[16px]">schedule</span>
                <span>Approve Lembur</span>
            </a>
        </div>
    </div>

    @if(session('success'))
    <div
        class="bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-600 text-emerald-900 p-4 rounded-2xl text-sm flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-emerald-600 shrink-0 mt-0.5">check_circle</span>
        <div class="flex-1 font-medium">{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div
        class="bg-rose-50 border border-rose-200 border-l-4 border-l-rose-600 text-rose-900 p-4 rounded-2xl text-sm flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-rose-600 shrink-0 mt-0.5">error</span>
        <div class="flex-1 font-medium">{{ session('error') }}</div>
    </div>
    @endif

    {{-- Tab Bar --}}
    <div
        class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 shadow-sm px-4 py-2.5">
        <div class="inline-flex items-center gap-2 bg-slate-100 p-1 rounded-xl">
            <button type="button" @click="activeTab = 'pending'"
                :class="activeTab === 'pending' ? 'bg-[#0F6A3A] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-lg text-xs font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">pending_actions</span>
                <span>Menunggu ACC ({{ $totalItems }})</span>
            </button>
            <button type="button" @click="activeTab = 'approved'"
                :class="activeTab === 'approved' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-emerald-800'"
                class="px-4 py-2 rounded-lg text-xs font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">verified</span>
                <span>Sudah Disetujui ({{ $totalApprovedItems }})</span>
            </button>
        </div>
        <p class="text-xs text-slate-500 font-medium">
            Karyawan yang sudah disetujui otomatis tercatat pada rekap cuti/izin dan diblokir absen pada hari cuti/izin
            penuh.
        </p>
    </div>

    {{-- Konten Tab Pending Desktop --}}
    <div x-show="activeTab === 'pending'" class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div
                class="bg-gradient-to-br from-amber-50/90 via-white to-white rounded-2xl border border-amber-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Menunggu ACC</p>
                    <p class="text-2xl font-black text-amber-950 mt-1">{{ $totalItems }}</p>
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
                    <p class="text-2xl font-black text-emerald-950 mt-1">{{ $cutiCount }}</p>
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
                    <p class="text-2xl font-black text-sky-950 mt-1">{{ $izinCount }}</p>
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
                        {{ $formattedTotalDays }} <span class="text-sm font-bold text-indigo-700">Hari</span>
                    </p>
                    <p class="text-xs text-indigo-800/75 font-medium mt-0.5">Dari data tampil saat ini</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">date_range</span>
                </div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 space-y-4">
            <form method="GET" action="{{ route('atasan.time-off-approval.index') }}" id="filterTimeOffForm"
                class="space-y-4">
                <input type="hidden" name="type" id="activeTypeInput" :value="activeType">
                <input type="hidden" name="tab" id="activeTabInput" :value="activeTab">

                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                    <div class="inline-flex flex-wrap items-center gap-1.5 bg-slate-100/90 p-1.5 rounded-xl">
                        <button type="button" @click="selectType('all')"
                            :class="activeType === 'all' ? 'bg-[#0F6A3A] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                            Semua ({{ $totalItems }})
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
                        <a href="{{ route('atasan.time-off-approval.index') }}"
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

        {{-- Tabel Pending Desktop --}}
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
                    Menampilkan <strong>{{ $collection->count() }}</strong> data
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
                        @forelse($collection as $item)
                        @php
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
                        @endphp
                        <tr x-show="activeType === 'all' || activeType === '{{ $rowKind }}'"
                            class="{{ $isCuti ? 'hover:bg-emerald-50/40' : 'hover:bg-sky-50/40' }} transition-colors">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-9 h-9 rounded-full {{ $isCuti ? 'bg-emerald-100 text-emerald-800 ring-2 ring-emerald-50' : 'bg-sky-100 text-sky-800 ring-2 ring-sky-50' }} font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $initials ?: 'KR' }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-slate-800 truncate">{{ $employeeName
                                            }}</p>
                                        <div class="mt-0.5 flex items-center gap-1.5 flex-wrap">
                                            @if($empPosition !== '' && $empPosition !== '-')
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[10px] font-bold">
                                                {{ $empPosition }}
                                            </span>
                                            @endif
                                            <span class="text-[11px] text-slate-500 truncate">{{
                                                $empDivision !== '' ? $empDivision : 'Divisi' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    @if($isCuti)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        CUTI
                                    </span>
                                    @else
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-sky-600"></span>
                                        IZIN
                                    </span>
                                    @endif
                                    <span class="text-xs font-bold text-slate-700">{{ $typeName }}</span>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                <div class="font-bold text-slate-800">
                                    {{ $start === $end ? $start : "{$start} s/d {$end}" }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Durasi: <span
                                        class="font-bold {{ $isCuti ? 'text-emerald-700' : 'text-sky-700' }}">{{
                                        $daysLabel }} hari</span>
                                    @if(!empty($item->time_start) && !empty($item->time_end))
                                    &bull; {{ substr((string) $item->time_start, 0, 5) }} - {{ substr((string)
                                    $item->time_end, 0, 5) }}
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs">
                                <p class="truncate" title="{{ $item->reason }}">{{ $item->reason ?: '-' }}</p>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                                <a href="{{ route('atasan.time-off-approval.show', $item->id) }}"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white font-bold shadow-xs hover:shadow transition">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                    <span>Review</span>
                                </a>
                            </td>
                        </tr>
                        @empty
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
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($requests, 'hasPages') && $requests->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40">
                {{ $requests->appends(request()->query())->links() }}
            </div>
            @endif
        </div>
    </div>

    {{-- Konten Tab Disetujui Desktop --}}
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
                Total: <strong>{{ $totalApprovedItems }}</strong> pengajuan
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
                    @forelse($approvedCollection as $appItem)
                    @php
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
                    @endphp
                    <tr class="hover:bg-emerald-50/35 transition-colors">
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-800">{{ $appEmpName }}</div>
                            <div class="mt-0.5 flex items-center gap-1.5 flex-wrap">
                                @if($appEmpPosition !== '' && $appEmpPosition !== '-')
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-100/90 text-[#0F6A3A] text-[10px] font-bold">
                                    {{ $appEmpPosition }}
                                </span>
                                @endif
                                <span class="text-[11px] text-slate-500">{{ $appEmpDivision !== '' ? $appEmpDivision :
                                    'Divisi' }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                {{ $appTypeName }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">
                            <div class="font-bold">{{ $appStart === $appEnd ? $appStart : "{$appStart} s/d {$appEnd}" }}
                            </div>
                            <div class="text-[11px] text-emerald-700 font-semibold mt-0.5">{{ $appDaysLabel }} hari
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <div class="font-bold text-slate-900">{{ $approverInfo['name'] }}</div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                @if($approverInfo['role_badge'])
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800 border border-teal-200/80">
                                    {{ $approverInfo['role_badge'] }}
                                </span>
                                @endif
                                @if($approverInfo['position'] && strcasecmp($approverInfo['position'], (string)
                                $approverInfo['role_badge']) !== 0)
                                <span class="text-[11px] text-slate-500">{{ $approverInfo['position'] }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                            {{ $accAt }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                            <a href="{{ route('atasan.time-off-approval.show', $appItem->id) }}"
                                class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold transition">
                                <span class="material-symbols-outlined text-[15px]">visibility</span>
                                <span>Lihat Detail</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-slate-400">
                            <span class="material-symbols-outlined text-3xl text-slate-300">verified</span>
                            <p class="text-sm font-bold text-slate-600 mt-1">Belum ada pengajuan yang disetujui</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($approvedRequests) && method_exists($approvedRequests, 'hasPages') && $approvedRequests->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40">
            {{ $approvedRequests->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>
</div>
@endsection
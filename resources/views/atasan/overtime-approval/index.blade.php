@extends('layouts.app')

@section('title', 'Persetujuan Lembur')

@section('content')
@php
$collection = method_exists($requests, 'getCollection') ? $requests->getCollection() : collect($requests ?? []);
$approvedCollection = isset($approvedRequests)
? (method_exists($approvedRequests, 'getCollection') ? $approvedRequests->getCollection() : collect($approvedRequests))
: collect();

$totalItems = method_exists($requests, 'total') ? $requests->total() : $collection->count();
$totalApprovedItems = isset($approvedRequests) && method_exists($approvedRequests, 'total')
? $approvedRequests->total()
: $approvedCollection->count();

$runningCount = $collection->filter(fn ($row) => empty($row->time_end))->count();
$completedCount = $collection->filter(fn ($row) => !empty($row->time_end))->count();

$totalMinutes = $collection->sum(function ($row) {
if (isset($row->duration_minutes) && is_numeric($row->duration_minutes)) {
return (float) $row->duration_minutes;
}
if (isset($row->total_minutes) && is_numeric($row->total_minutes)) {
return (float) $row->total_minutes;
}
if (!empty($row->time_start) && !empty($row->time_end)) {
try {
$start = \Carbon\Carbon::parse($row->time_start);
$end = \Carbon\Carbon::parse($row->time_end);
if ($end->lt($start)) {
$end->addDay();
}
return max(0, $start->diffInMinutes($end));
} catch (\Throwable $e) {
return 0;
}
}
return 0;
});

$totalHoursDisplay = $totalMinutes > 0
? rtrim(rtrim(number_format($totalMinutes / 60, 1), '0'), '.') . ' Jam'
: '0 Jam';

$selectedStatus = strtolower((string) request('status', 'all'));
if (!in_array($selectedStatus, ['all', 'running', 'completed'], true)) {
$selectedStatus = 'all';
}
$selectedSearch = (string) request('search', '');
$selectedMonth = (string) request('month', '');
$initialTab = request('tab') === 'approved' ? 'approved' : 'pending';
@endphp

<div x-data="{
        activeTab: '{{ $initialTab }}',
        activeStatus: '{{ $selectedStatus }}',
        searchQuery: @js($selectedSearch),
        selectedMonth: @js($selectedMonth),
        selectStatus(status) {
            this.activeStatus = status;
            this.$nextTick(() => {
                document.getElementById('activeStatusInput').value = status;
                document.getElementById('filterOvertimeForm').submit();
            });
        }
    }">

    {{-- ============================================================== --}}
    {{-- MODE MOBILE (< md) — BERWARNA KHAS LEMBUR & AMAN DARI NAV --}}
        {{--==============================================================--}} <div
        class="md:hidden -mx-3 -mt-3 pb-36 bg-[#f8fafc] dark:bg-slate-950 min-h-screen">
        {{-- Header Teal-Cyan-Indigo (Dibedakan dari Time Off) --}}
        <div
            class="bg-gradient-to-br from-teal-700 via-cyan-700 to-indigo-700 text-white pt-3 pb-16 px-4 rounded-b-[28px] shadow-md">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('atasan.dashboard') }}"
                    class="w-9 h-9 -ml-1 rounded-full flex items-center justify-center text-white hover:bg-white/20 transition"
                    aria-label="Kembali ke Dashboard">
                    <span class="material-symbols-outlined text-[21px]">arrow_back</span>
                </a>
                <div class="text-center">
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 backdrop-blur-xs text-[10px] font-bold tracking-wide">
                        Persetujuan Level 1
                    </span>
                    <h1 class="text-[16px] font-extrabold tracking-tight mt-0.5">ACC Lembur Tim</h1>
                </div>
                <a href="{{ route('atasan.time-off-approval.index') }}"
                    class="w-9 h-9 -mr-1 rounded-full flex items-center justify-center bg-white/15 hover:bg-white/25 text-white transition"
                    title="Approve Time Off">
                    <span class="material-symbols-outlined text-[19px]">event_available</span>
                </a>
            </div>
        </div>

        <div class="px-4 -mt-11 space-y-4 relative z-10">
            {{-- Alert Mobile --}}
            @if(session('success'))
            <div
                class="bg-teal-50 border border-teal-200 dark:border-teal-800 text-teal-950 px-3 py-2.5 rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-teal-600 text-[18px] shrink-0">check_circle</span>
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

            {{-- Switcher Tab Pending vs Sudah Disetujui (Mobile) --}}
            <div class="grid grid-cols-2 gap-1.5 bg-white p-1.5 rounded-2xl border border-slate-200/90 shadow-sm">
                <button type="button" @click="activeTab = 'pending'"
                    :class="activeTab === 'pending' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                    class="py-2 px-2.5 rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">pending_actions</span>
                    <span>Menunggu ({{ $totalItems }})</span>
                </button>
                <button type="button" @click="activeTab = 'approved'"
                    :class="activeTab === 'approved' ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                    class="py-2 px-2.5 rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">verified</span>
                    <span>Sudah Disetujui ({{ $totalApprovedItems }})</span>
                </button>
            </div>

            <div x-show="activeTab === 'pending'" class="space-y-4">
                {{-- Kartu Statistik 2x2 Berwarna --}}
                <div class="grid grid-cols-2 gap-3">
                    <div
                        class="rounded-2xl bg-gradient-to-br from-amber-50 via-amber-50/40 to-white border border-amber-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700">Menunggu</span>
                            <span
                                class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[17px]">pending_actions</span>
                            </span>
                        </div>
                        <p class="text-2xl font-black text-amber-950 mt-2">{{ $totalItems }}</p>
                        <p class="text-[10px] text-amber-800/80 font-medium mt-0.5">Pengajuan lembur</p>
                    </div>

                    <div
                        class="rounded-2xl bg-gradient-to-br from-orange-50 via-orange-50/40 to-white border border-orange-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] font-extrabold uppercase tracking-wider text-orange-700">Berjalan</span>
                            <span
                                class="w-8 h-8 rounded-xl bg-orange-500 text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[17px]">timer</span>
                            </span>
                        </div>
                        <p class="text-2xl font-black text-orange-950 mt-2">{{ $runningCount }}</p>
                        <p class="text-[10px] text-orange-800/80 font-medium mt-0.5">Belum ada jam selesai</p>
                    </div>

                    <div
                        class="rounded-2xl bg-gradient-to-br from-teal-50 via-teal-50/40 to-white border border-teal-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] font-extrabold uppercase tracking-wider text-teal-700">Tercatat</span>
                            <span
                                class="w-8 h-8 rounded-xl bg-teal-600 text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[17px]">task_alt</span>
                            </span>
                        </div>
                        <p class="text-2xl font-black text-teal-950 mt-2">{{ $completedCount }}</p>
                        <p class="text-[10px] text-teal-800/80 font-medium mt-0.5">Mulai &amp; selesai ada</p>
                    </div>

                    <div
                        class="rounded-2xl bg-gradient-to-br from-violet-50 via-violet-50/40 to-white border border-violet-200/90 p-3.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] font-extrabold uppercase tracking-wider text-violet-700">Durasi</span>
                            <span
                                class="w-8 h-8 rounded-xl bg-violet-600 text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[17px]">hourglass_top</span>
                            </span>
                        </div>
                        <p class="text-xl font-black text-violet-950 mt-2">{{ $totalHoursDisplay }}</p>
                        <p class="text-[10px] text-violet-800/80 font-medium mt-0.5">Total data tampil</p>
                    </div>
                </div>

                {{-- Filter Mobile --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-sm space-y-3">
                    <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
                        <button type="button" @click="selectStatus('all')"
                            :class="activeStatus === 'all' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600'"
                            class="flex-1 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                            Semua ({{ $totalItems }})
                        </button>
                        <button type="button" @click="selectStatus('running')"
                            :class="activeStatus === 'running' ? 'bg-orange-500 text-white shadow-xs' : 'text-slate-600'"
                            class="flex-1 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                            Berjalan
                        </button>
                        <button type="button" @click="selectStatus('completed')"
                            :class="activeStatus === 'completed' ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-600'"
                            class="flex-1 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                            Selesai
                        </button>
                    </div>

                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-[18px] text-slate-400 absolute left-3 top-1/2 -translate-y-1/2">search</span>
                        <input type="text" x-model="searchQuery"
                            @input.debounce.300ms="document.querySelector('#filterOvertimeForm input[name=search]').value = searchQuery; document.getElementById('filterOvertimeForm').submit();"
                            placeholder="Cari nama atau uraian lembur..."
                            class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-teal-600">
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <input type="month" x-model="selectedMonth"
                            @change="document.querySelector('#filterOvertimeForm input[name=month]').value = selectedMonth; document.getElementById('filterOvertimeForm').submit();"
                            class="flex-1 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-teal-600">
                        <template x-if="activeStatus !== 'all' || searchQuery !== '' || selectedMonth !== ''">
                            <a href="{{ route('atasan.overtime-approval.index') }}"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold">
                                Reset
                            </a>
                        </template>
                    </div>
                </div>

                {{-- Daftar Kartu Pengajuan Lembur Pending Mobile --}}
                <div class="space-y-3">
                    @forelse($collection as $item)
                    @php
                    $isRunning = empty($item->time_end);
                    $rowKind = $isRunning ? 'running' : 'completed';
                    $tgl = $item->overtime_date
                    ? \Carbon\Carbon::parse($item->overtime_date)->translatedFormat('d M Y')
                    : '-';
                    $jamMulai = $item->time_start ? substr((string) $item->time_start, 0, 5) : '-';
                    $jamSelesai = $isRunning ? 'Berjalan' : substr((string) $item->time_end, 0, 5);
                    $jam = $jamMulai . ' - ' . $jamSelesai;
                    $employeeName = $item->employes->name ?? '-';
                    $initials = collect(explode(' ', trim($employeeName)))->filter()->take(2)->map(fn($p) =>
                    strtoupper(mb_substr($p, 0, 1)))->implode('');
                    @endphp
                    <div x-show="activeStatus === 'all' || activeStatus === '{{ $rowKind }}'"
                        class="bg-white dark:bg-slate-800 rounded-2xl border {{ $isRunning ? 'border-orange-200/80 dark:border-slate-700' : 'border-teal-200/80 dark:border-slate-700' }} p-4 shadow-sm space-y-3 text-slate-800 dark:text-slate-100">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div
                                    class="w-9 h-9 rounded-full {{ $isRunning ? 'bg-orange-100 text-orange-800 ring-2 ring-orange-50' : 'bg-teal-100 text-teal-800 ring-2 ring-teal-50' }} font-extrabold text-xs flex items-center justify-center shrink-0">
                                    {{ $initials ?: 'KR' }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ $employeeName }}</p>
                                    <p class="text-[10px] text-slate-500 truncate">{{ $item->employes->division->name ??
                                        'Divisi' }}</p>
                                </div>
                            </div>

                            @if($isRunning)
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-orange-100 text-orange-800 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> BERJALAN
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span> SELESAI
                            </span>
                            @endif
                        </div>

                        <div
                            class="{{ $isRunning ? 'bg-orange-50/50 border-orange-100' : 'bg-teal-50/50 border-teal-100' }} rounded-xl p-2.5 border space-y-1 text-[11px]">
                            <p class="font-bold text-slate-800">{{ $tgl }} &bull; <span class="text-violet-700">{{ $jam
                                    }}</span></p>
                            <p class="{{ $isRunning ? 'text-orange-700' : 'text-teal-700' }} font-semibold">Durasi: {{
                                $item->overtime_duration_formatted ?? '-' }}</p>
                            <p class="text-slate-600 line-clamp-2"><span
                                    class="font-semibold text-slate-700">Pekerjaan:</span> {{ $item->reason ?: '-' }}
                            </p>
                        </div>

                        <div class="flex justify-end">
                            <a href="{{ route('atasan.overtime-approval.show', $item->id) }}"
                                class="inline-flex items-center gap-1 px-4 py-2 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white text-xs font-bold shadow-xs transition">
                                <span class="material-symbols-outlined text-[15px]">visibility</span>
                                <span>Review</span>
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center shadow-sm">
                        <span class="material-symbols-outlined text-4xl text-teal-300">schedule</span>
                        <p class="text-xs font-bold text-slate-600 mt-2">Tidak ada pengajuan lembur</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Pengajuan lembur baru dari tim Anda akan muncul di
                            sini.</p>
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- Daftar Lembur Sudah Disetujui (Mobile) --}}
            <div x-show="activeTab === 'approved'" class="space-y-3">
                @forelse($approvedCollection as $appItem)
                @php
                $appTgl = $appItem->overtime_date
                ? \Carbon\Carbon::parse($appItem->overtime_date)->translatedFormat('d M Y')
                : '-';
                $appJamMulai = $appItem->time_start ? substr((string) $appItem->time_start, 0, 5) : '-';
                $appJamSelesai = $appItem->time_end ? substr((string) $appItem->time_end, 0, 5) : 'Berjalan';
                $appEmpName = $appItem->employes->name ?? '-';
                $accAt = $appItem->manager_approved_at
                ? \Carbon\Carbon::parse($appItem->manager_approved_at)->translatedFormat('d M Y H:i')
                : ($appItem->updated_at?->translatedFormat('d M Y H:i') ?? '-');
                @endphp
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-teal-200/90 dark:border-slate-700 p-4 shadow-sm space-y-2.5 text-slate-800 dark:text-slate-100">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 truncate">{{ $appEmpName }}</p>
                            <p class="text-[10px] text-slate-500 truncate">{{ $appItem->employes->division->name ??
                                'Divisi' }}</p>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800 shrink-0">
                            <span class="material-symbols-outlined text-[13px]">check_circle</span> Disetujui
                        </span>
                    </div>
                    <div class="bg-teal-50/60 border border-teal-100 rounded-xl p-2.5 text-[11px] space-y-1">
                        <p class="font-bold text-slate-800">{{ $appTgl }} &bull; <span class="text-violet-700">{{
                                $appJamMulai }} - {{ $appJamSelesai }}</span></p>
                        <p class="text-teal-700 font-semibold">Durasi: {{ $appItem->overtime_duration_formatted ?? '-'
                            }}</p>
                        <p class="text-[10px] text-slate-500">Di-ACC: {{ $accAt }}</p>
                    </div>
                    <div class="flex justify-end">
                        <a href="{{ route('atasan.overtime-approval.show', $appItem->id) }}"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 text-[11px] font-bold transition">
                            <span class="material-symbols-outlined text-[14px]">visibility</span>
                            <span>Detail / Reset</span>
                        </a>
                    </div>
                </div>
                @empty
                <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center shadow-sm">
                    <span class="material-symbols-outlined text-4xl text-slate-300">verified</span>
                    <p class="text-xs font-bold text-slate-600 mt-2">Belum ada lembur yang disetujui</p>
                </div>
                @endforelse
            </div>
        </div>
</div>

{{-- ============================================================== --}}
{{-- MODE DESKTOP / TABLET (>= md) — WARNA KHAS LEMBUR & UI/UX CERAH --}}
{{-- ============================================================== --}}
<div class="hidden md:block max-w-7xl mx-auto px-2 sm:px-4 py-4 sm:py-6 space-y-6">

    {{-- Header Halaman Bergradasi Teal-Cyan-Indigo --}}
    <div
        class="relative overflow-hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-gradient-to-r from-teal-700 via-cyan-700 to-indigo-700 text-white rounded-2xl shadow-md p-6">
        {{-- Aksen Dekorasi Latar --}}
        <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl"></div>
        <div class="pointer-events-none absolute right-32 -bottom-16 w-40 h-40 rounded-full bg-cyan-300/15 blur-lg">
        </div>

        <div class="space-y-1.5 relative z-10">
            <div
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 backdrop-blur-xs border border-white/20 text-cyan-50 text-xs font-bold">
                <span class="material-symbols-outlined text-[15px]">schedule</span>
                <span>Persetujuan Level 1 &bull; Divisi</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">
                Persetujuan Lembur
            </h1>
            <p class="text-sm text-cyan-50/90">
                Kelola pengajuan lembur yang menunggu persetujuan serta pantau lembur tim yang sudah disetujui.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start md:self-auto relative z-10">
            <a href="{{ route('atasan.dashboard') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-xs text-white text-xs font-bold transition">
                <span class="material-symbols-outlined text-[16px]">dashboard</span>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('atasan.time-off-approval.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-teal-50 text-teal-800 text-xs font-extrabold shadow-sm transition">
                <span class="material-symbols-outlined text-[16px]">event_available</span>
                <span>Approve Time Off</span>
            </a>
        </div>
    </div>

    {{-- Alert Notifikasi --}}
    @if(session('success'))
    <div
        class="bg-teal-50 border border-teal-200 border-l-4 border-l-teal-600 text-teal-950 p-4 rounded-2xl text-sm flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-teal-600 shrink-0 mt-0.5">check_circle</span>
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

    {{-- Switcher Tab Menunggu ACC & Sudah Disetujui (Desktop) --}}
    <div
        class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 shadow-sm px-4 py-2.5">
        <div class="inline-flex items-center gap-2 bg-slate-100 p-1 rounded-xl">
            <button type="button" @click="activeTab = 'pending'"
                :class="activeTab === 'pending' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-lg text-xs font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">pending_actions</span>
                <span>Menunggu ACC ({{ $totalItems }})</span>
            </button>
            <button type="button" @click="activeTab = 'approved'"
                :class="activeTab === 'approved' ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-600 hover:text-teal-800'"
                class="px-4 py-2 rounded-lg text-xs font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">verified</span>
                <span>Sudah Disetujui ({{ $totalApprovedItems }})</span>
            </button>
        </div>
        <p class="text-xs text-slate-500 font-medium">
            Lembur yang disetujui dengan kompensasi GH otomatis menambah saldo cuti pengganti.
        </p>
    </div>

    <div x-show="activeTab === 'pending'" class="space-y-6">
        {{-- Ringkasan Statistik Berwarna --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            {{-- Card 1: Menunggu ACC (Amber) --}}
            <div
                class="bg-gradient-to-br from-amber-50/90 via-white to-white rounded-2xl border border-amber-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Menunggu ACC</p>
                    <p class="text-2xl font-black text-amber-950 mt-1">{{ $totalItems }}</p>
                    <p class="text-xs text-amber-800/75 font-medium mt-0.5">Total pengajuan lembur</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-500 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">pending_actions</span>
                </div>
            </div>

            {{-- Card 2: Sedang Berjalan (Orange) --}}
            <div
                class="bg-gradient-to-br from-orange-50/90 via-white to-white rounded-2xl border border-orange-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-orange-700">Sedang Berjalan</p>
                    <p class="text-2xl font-black text-orange-950 mt-1">{{ $runningCount }}</p>
                    <p class="text-xs text-orange-800/75 font-medium mt-0.5">Belum ada jam selesai</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">timer</span>
                </div>
            </div>

            {{-- Card 3: Jam Tercatat (Teal) --}}
            <div
                class="bg-gradient-to-br from-teal-50/90 via-white to-white rounded-2xl border border-teal-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-teal-700">Jam Tercatat</p>
                    <p class="text-2xl font-black text-teal-950 mt-1">{{ $completedCount }}</p>
                    <p class="text-xs text-teal-800/75 font-medium mt-0.5">Sudah ada jam mulai &amp; selesai</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-teal-500 to-teal-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">task_alt</span>
                </div>
            </div>

            {{-- Card 4: Akumulasi Durasi (Violet) --}}
            <div
                class="bg-gradient-to-br from-violet-50/90 via-white to-white rounded-2xl border border-violet-200/80 p-4 shadow-sm hover:shadow-md transition flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-violet-700">Akumulasi Durasi</p>
                    <p class="text-2xl font-black text-violet-950 mt-1">{{ $totalHoursDisplay }}</p>
                    <p class="text-xs text-violet-800/75 font-medium mt-0.5">Dari data tampil saat ini</p>
                </div>
                <div
                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-500 to-violet-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <span class="material-symbols-outlined text-[24px]">hourglass_top</span>
                </div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 space-y-4">
            <form method="GET" action="{{ route('atasan.overtime-approval.index') }}" id="filterOvertimeForm"
                class="space-y-4">
                <input type="hidden" name="status" id="activeStatusInput" :value="activeStatus">
                <input type="hidden" name="tab" :value="activeTab">

                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                    <div class="inline-flex flex-wrap items-center gap-1.5 bg-slate-100/90 p-1.5 rounded-xl">
                        <button type="button" @click="selectStatus('all')"
                            :class="activeStatus === 'all' ? 'bg-teal-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                            Semua ({{ $totalItems }})
                        </button>

                        <button type="button" @click="selectStatus('running')"
                            :class="activeStatus === 'running' ? 'bg-orange-500 text-white shadow-sm' : 'text-slate-600 hover:text-orange-700 hover:bg-white/60'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">timer</span>
                            <span>Berjalan</span>
                        </button>

                        <button type="button" @click="selectStatus('completed')"
                            :class="activeStatus === 'completed' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 hover:text-teal-700 hover:bg-white/60'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">task_alt</span>
                            <span>Selesai</span>
                        </button>
                    </div>

                    <template x-if="activeStatus !== 'all' || searchQuery !== '' || selectedMonth !== ''">
                        <a href="{{ route('atasan.overtime-approval.index') }}"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition">
                            <span class="material-symbols-outlined text-[15px]">restart_alt</span>
                            <span>Reset Filter</span>
                        </a>
                    </template>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-6 relative">
                        <span
                            class="material-symbols-outlined text-[18px] text-teal-600 absolute left-3.5 top-1/2 -translate-y-1/2">search</span>
                        <input type="text" name="search" x-model="searchQuery"
                            placeholder="Cari nama karyawan atau uraian pekerjaan lembur..."
                            class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-xs sm:text-sm text-slate-700 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition">
                    </div>

                    <div class="md:col-span-3">
                        <input type="month" name="month" x-model="selectedMonth"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200 text-xs sm:text-sm text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition">
                    </div>

                    <div class="md:col-span-3 flex items-center gap-2">
                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-700 to-cyan-700 hover:from-teal-800 hover:to-cyan-800 text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">filter_alt</span>
                            <span>Terapkan Filter</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Tabel Daftar Pengajuan Lembur Pending --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div
                class="px-5 py-3.5 border-b border-teal-100 flex items-center justify-between bg-gradient-to-r from-teal-50/70 via-slate-50/70 to-white">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-teal-600"></span>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                        Daftar Pengajuan Lembur Menunggu Persetujuan
                    </h2>
                </div>
                <span
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-teal-100/80 text-teal-950 text-xs font-semibold">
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
                                Tanggal Lembur</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Jam &amp; Durasi</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Pekerjaan</th>
                            <th
                                class="px-4 py-3 text-center text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($collection as $item)
                        @php
                        $isRunning = empty($item->time_end);
                        $rowKind = $isRunning ? 'running' : 'completed';
                        $tgl = $item->overtime_date
                        ? \Carbon\Carbon::parse($item->overtime_date)->translatedFormat('d M Y')
                        : '-';
                        $jamMulai = $item->time_start ? substr((string) $item->time_start, 0, 5) : '-';
                        $jamSelesai = $isRunning ? 'Berjalan' : substr((string) $item->time_end, 0, 5);
                        $jam = $jamMulai . ' - ' . $jamSelesai;
                        $employeeName = $item->employes->name ?? '-';
                        $initials = collect(explode(' ', trim($employeeName)))->filter()->take(2)->map(fn($p) =>
                        strtoupper(mb_substr($p, 0, 1)))->implode('');
                        @endphp
                        <tr x-show="activeStatus === 'all' || activeStatus === '{{ $rowKind }}'"
                            class="{{ $isRunning ? 'hover:bg-orange-50/40' : 'hover:bg-teal-50/40' }} transition-colors">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-9 h-9 rounded-full {{ $isRunning ? 'bg-orange-100 text-orange-800 ring-2 ring-orange-50' : 'bg-teal-100 text-teal-800 ring-2 ring-teal-50' }} font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $initials ?: 'KR' }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <p class="text-xs sm:text-sm font-bold text-slate-800 truncate">{{
                                                $employeeName }}</p>
                                            @if($isRunning)
                                            <span
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-orange-100 text-orange-800 border border-orange-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                                                BERJALAN
                                            </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-slate-500 truncate">{{
                                            $item->employes->division->name ??
                                            'Divisi' }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-xs font-bold text-slate-700 whitespace-nowrap">
                                {{ $tgl }}
                            </td>

                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $jam }}</div>
                                <div
                                    class="text-[11px] {{ $isRunning ? 'text-orange-700' : 'text-teal-700' }} font-bold mt-0.5">
                                    {{ $item->overtime_duration_formatted ?? '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs">
                                <p class="truncate" title="{{ $item->reason }}">{{ $item->reason ?: '-' }}</p>
                            </td>

                            <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                                <a href="{{ route('atasan.overtime-approval.show', $item->id) }}"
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
                                        class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-3xl">schedule</span>
                                    </div>
                                    <p class="text-sm font-bold text-slate-600">Tidak ada pengajuan lembur menunggu
                                        persetujuan</p>
                                    <p class="text-xs text-slate-400">Pengajuan lembur baru dari tim Anda akan muncul di
                                        sini.</p>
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

    {{-- Daftar Lembur yang Sudah Disetujui (Desktop) --}}
    <div x-show="activeTab === 'approved'"
        class="bg-white rounded-2xl border border-teal-200/90 shadow-sm overflow-hidden">
        <div
            class="px-5 py-3.5 border-b border-teal-100 flex items-center justify-between bg-gradient-to-r from-teal-50/80 via-cyan-50/50 to-white">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-teal-700 text-lg">verified</span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-teal-950">
                    Pengajuan Lembur yang Sudah Disetujui
                </h2>
            </div>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-teal-100 text-teal-950 text-xs font-bold">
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
                            Tanggal &amp; Jam</th>
                        <th
                            class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                            Durasi &amp; Kompensasi</th>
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
                    $appTgl = $appItem->overtime_date
                    ? \Carbon\Carbon::parse($appItem->overtime_date)->translatedFormat('d M Y')
                    : '-';
                    $appJamMulai = $appItem->time_start ? substr((string) $appItem->time_start, 0, 5) : '-';
                    $appJamSelesai = $appItem->time_end ? substr((string) $appItem->time_end, 0, 5) : 'Berjalan';
                    $appEmpName = $appItem->employes->name ?? '-';
                    $kompensasiLabel = $appItem->compensation_type === 'leave' ? 'Cuti Pengganti (GH)' : 'Paid
                    Overtime';
                    $accAt = $appItem->manager_approved_at
                    ? \Carbon\Carbon::parse($appItem->manager_approved_at)->translatedFormat('d M Y, H:i')
                    : ($appItem->updated_at?->translatedFormat('d M Y, H:i') ?? '-');
                    @endphp
                    <tr class="hover:bg-teal-50/35 transition-colors">
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-800">{{ $appEmpName }}</div>
                            <div class="text-[11px] text-slate-500">{{ $appItem->employes->division->name ?? 'Divisi' }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">
                            <div class="font-bold">{{ $appTgl }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $appJamMulai }} - {{ $appJamSelesai }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <div class="font-bold text-teal-700">{{ $appItem->overtime_duration_formatted ?? '-' }}
                            </div>
                            <div class="text-[11px] text-slate-600 mt-0.5">{{ $kompensasiLabel }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                            {{ $accAt }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                            <a href="{{ route('atasan.overtime-approval.show', $appItem->id) }}"
                                class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 font-bold transition">
                                <span class="material-symbols-outlined text-[15px]">visibility</span>
                                <span>Detail / Reset</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-12 text-center text-slate-400">
                            <span class="material-symbols-outlined text-3xl text-slate-300">verified</span>
                            <p class="text-sm font-bold text-slate-600 mt-1">Belum ada pengajuan lembur yang disetujui
                            </p>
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
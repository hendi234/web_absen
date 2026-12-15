@extends('layouts.app')

@section('title', 'Cuti & Izin')

@section('content')
@push('styles')
<style>
    .timeoff-page,
    .timeoff-page * {
        box-sizing: border-box;
    }

    @media (max-width: 767px) {
        .timeoff-page {
            width: auto;
            max-width: none;
            margin-left: -0.75rem;
            margin-right: -0.75rem;
        }

        .timeoff-page select,
        .timeoff-page input {
            min-width: 0;
            max-width: 100%;
        }
    }
</style>
@endpush

@php
$currentUser = auth()->user();
$userRole = (int) ($currentUser->id_roles ?? $currentUser->role_id ?? 4);
$homeRoute = $userRole === 3 && \Illuminate\Support\Facades\Route::has('atasan.dashboard')
? route('atasan.dashboard')
: (\Illuminate\Support\Facades\Route::has('karyawan.dashboard') ? route('karyawan.dashboard') : route('dashboard'));

$items = $requests ?? collect();
$saldoCt = $remainingLeaveDays ?? $sisaCuti ?? 0;

$formatHariAngka = function ($val) {
$num = (float) ($val ?? 0);
$trimmed = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
return $trimmed === '' ? '0' : $trimmed;
};

$resolveBalanceMode = function ($item) {
$cat = strtolower(trim((string) (optional($item->leaveType)->category ?? '')));
$code = strtoupper(trim((string) ($item->leave_type ?? optional($item->leaveType)->code ?? '')));

if ($cat === 'government_special' || str_starts_with($code, 'GOV_') || in_array($code, ['CMALK', 'CKALK', 'CBALK',
'CKMLK', 'CKM1LK', 'CIKMLK'], true)) {
return 'special_no_cut';
}
if ($cat === 'without_balance' || in_array($code, ['IDT', 'IPC', 'LOAD'], true)) {
return 'no_cut';
}
if ($cat === 'with_balance' || in_array($code, ['CT', 'CUTI_TAHUNAN', 'ANNUAL'], true)) {
return 'cut_annual';
}
return 'unknown';
};

$expDate = null;
$daysLeft = null;
if (isset($annualBalance) && $annualBalance) {
$rawExp = $annualBalance->extended_expired_date ?? $annualBalance->expired_date ?? null;
if ($rawExp) {
$expDate = \Carbon\Carbon::parse($rawExp);
$daysLeft = (int) now()->startOfDay()->diffInDays($expDate->copy()->startOfDay(), false);
}
}

$normalizeStatus = function ($raw) {
$s = strtolower(trim((string) ($raw ?? 'pending')));
if (in_array($s, ['approved', 'disetujui', 'approve', 'acc', 'accept', 'accepted'], true)) {
return 'approved';
}
if (in_array($s, [
'rejected', 'ditolak', 'tidak disetujui', 'tidak di approve', 'tidak di-approve',
'tidak di acc', 'tidak di-acc', 'declined', 'cancel', 'cancelled'
], true)) {
return 'rejected';
}
return 'pending';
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
$nowCarbon = now();
for ($i = -6; $i <= 3; $i++) { $d=$nowCarbon->copy()->addMonths($i);
    $ym = $d->format('Y-m');
    $availableMonths[$ym] = $monthNames[(int) $d->format('n')] . ' ' . $d->format('Y');
    }
    foreach ($items as $it) {
    if (!empty($it->start_date)) {
    $c = \Carbon\Carbon::parse($it->start_date);
    $ym = $c->format('Y-m');
    $availableMonths[$ym] = $monthNames[(int) $c->format('n')] . ' ' . $c->format('Y');
    }
    }
    krsort($availableMonths);

    $countPending = 0;
    $countApproved = 0;
    $countRejected = 0;
    foreach ($items as $it) {
    $st = $normalizeStatus($it->status ?? 'pending');
    if ($st === 'approved') {
    $countApproved++;
    } elseif ($st === 'rejected') {
    $countRejected++;
    } else {
    $countPending++;
    }
    }

    $filteredItems = $items->filter(function ($item) use ($activeMonth, $activeStatus, $activeSearch, $normalizeStatus)
    {
    $stCarbon = $item->start_date ? \Carbon\Carbon::parse($item->start_date) : null;
    $mKey = $stCarbon ? $stCarbon->format('Y-m') : '';
    $sKey = $normalizeStatus($item->status ?? 'pending');

    $okMonth = ($activeMonth === 'all') || ($mKey === $activeMonth);
    $okStatus = ($activeStatus === 'all') || ($sKey === $activeStatus);

    $okSearch = true;
    if ($activeSearch !== '') {
    $needle = mb_strtolower($activeSearch);
    $typeName = mb_strtolower((string) (optional($item->leaveType)->name ?? $item->leave_type ?? ''));
    $reasonText = mb_strtolower((string) ($item->reason ?? ''));
    $okSearch = str_contains($typeName, $needle) || str_contains($reasonText, $needle);
    }

    return $okMonth && $okStatus && $okSearch;
    });

    $statusLabels = [
    'all' => 'Semua Status',
    'pending' => 'Menunggu',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    ];
    @endphp

    <div
        class="timeoff-page relative min-h-screen w-auto min-w-0 bg-[#f8fafc] -mx-3 -mt-3 md:mx-0 md:mt-0 pb-36 md:pb-10 overflow-x-clip text-slate-800">

        {{-- ============================================================== --}}
        {{-- MODE MOBILE (< md) --}} {{--==============================================================--}} <div
            class="md:hidden relative w-full min-w-0">
            {{-- Header Bar Mobile --}}
            <div
                class="bg-gradient-to-br from-[#0F6A3A] to-emerald-800 text-white pt-3 pb-20 px-4 rounded-b-[32px] shadow-lg">
                <div class="flex items-center justify-between h-10">
                    <a href="{{ $homeRoute }}"
                        class="w-9 h-9 -ml-2 rounded-full flex items-center justify-center text-white hover:bg-white/20 transition"
                        aria-label="Kembali ke Home">
                        <span class="material-symbols-outlined text-[22px]">arrow_back</span>
                    </a>
                    <h1 class="text-[17px] font-bold tracking-wide">Cuti &amp; Izin</h1>
                    <div class="w-9 h-9"></div>
                </div>
            </div>

            {{-- Konten Utama Mobile --}}
            <div class="w-full px-4 -mt-14 space-y-5 relative z-10">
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

                {{-- Kartu Saldo Mobile --}}
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-md overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="text-sm font-extrabold text-slate-900 leading-tight">Cuti Tahunan</h2>
                                @if(!is_null($daysLeft) && $daysLeft >= 0)
                                <p class="text-[11px] text-slate-600 mt-1 leading-snug">
                                    Kedaluwarsa dalam <strong class="font-bold text-emerald-700">{{ $daysLeft }}
                                        hari</strong>
                                    @if($expDate) <br><span class="text-[10px] text-slate-500">({{
                                        $expDate->translatedFormat('d M Y') }})</span>@endif
                                </p>
                                @elseif(!is_null($daysLeft) && $daysLeft < 0) <p
                                    class="text-[11px] text-rose-700 font-semibold mt-1 leading-snug">
                                    Saldo periode lalu telah kedaluwarsa
                                    </p>
                                    @else
                                    <p class="text-[11px] text-slate-600 mt-1 leading-snug">
                                        Saldo aktif cuti tahunan Anda
                                    </p>
                                    @endif
                            </div>
                            <div
                                class="text-right shrink-0 bg-white px-3 py-1.5 rounded-xl border border-emerald-200/80 shadow-sm">
                                <span class="block text-[9px] text-emerald-700 font-bold uppercase tracking-wider">Sisa
                                    Saldo</span>
                                <span class="text-lg font-black text-[#0F6A3A] leading-none">
                                    {{ $formatHariAngka($saldoCt) }} <span class="text-xs font-bold">Hari</span>
                                </span>
                            </div>
                        </div>
                        <p class="text-[10px] text-slate-600 mt-2 leading-relaxed">
                            <strong class="text-slate-800">Cuti Khusus / Peraturan</strong> dan <strong
                                class="text-slate-800">Tanpa Potong Saldo</strong> tidak memotong saldo cuti tahunan.
                        </p>
                    </div>

                    <div class="p-4 bg-white space-y-3">
                        @if(!is_null($daysLeft) && $daysLeft >= 0 && $daysLeft <= 30) <div
                            class="bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 flex items-start gap-2">
                            <span
                                class="material-symbols-outlined text-amber-600 text-[16px] shrink-0 mt-0.5">warning</span>
                            <p class="text-[11px] text-amber-900 leading-tight">
                                <strong class="font-bold">Perhatian:</strong> Beberapa saldo cuti Anda akan segera
                                kedaluwarsa.
                            </p>
                    </div>
                    @endif

                    <a href="{{ route('shared.time-off.create') }}"
                        class="flex items-center justify-center gap-2 w-full py-2.5 bg-[#0F6A3A] hover:bg-[#0c552e] text-white font-bold text-xs rounded-xl shadow-sm transition">
                        <span class="material-symbols-outlined text-[16px]">edit_document</span>
                        Buat Pengajuan
                    </a>
                </div>
            </div>

            {{-- Filter & Riwayat Mobile --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2
                        class="text-xs font-extrabold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0F6A3A]"></span>
                        Riwayat Pengajuan
                    </h2>
                    @if($activeStatus !== 'all' || $activeMonth !== 'all' || $activeSearch !== '')
                    <a href="{{ route('shared.time-off.index') }}"
                        class="text-[10px] font-bold text-[#0F6A3A] bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 rounded-md border border-emerald-200 transition">
                        Reset Filter
                    </a>
                    @endif
                </div>

                <div class="bg-white border border-slate-200/80 rounded-2xl p-3 shadow-sm space-y-2">
                    <form method="GET" action="{{ route('shared.time-off.index') }}" class="flex gap-2">
                        <div class="relative flex-1 min-w-0">
                            <select name="month" onchange="this.form.submit()"
                                class="w-full pl-3 pr-7 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#0F6A3A] appearance-none transition">
                                <option value="all" {{ $activeMonth==='all' ? 'selected' : '' }}>Semua Bulan</option>
                                @foreach($availableMonths as $ym => $lbl)
                                <option value="{{ $ym }}" {{ $activeMonth===$ym ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <span
                                class="material-symbols-outlined text-slate-400 text-[16px] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
                        </div>

                        <div class="relative flex-1 min-w-0">
                            <select name="status" onchange="this.form.submit()"
                                class="w-full pl-3 pr-7 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#0F6A3A] appearance-none transition">
                                <option value="all" {{ $activeStatus==='all' ? 'selected' : '' }}>Semua Status</option>
                                <option value="pending" {{ $activeStatus==='pending' ? 'selected' : '' }}>Menunggu ({{
                                    $countPending }})</option>
                                <option value="approved" {{ $activeStatus==='approved' ? 'selected' : '' }}>Disetujui
                                    ({{ $countApproved }})</option>
                                <option value="rejected" {{ $activeStatus==='rejected' ? 'selected' : '' }}>Ditolak ({{
                                    $countRejected }})</option>
                            </select>
                            <span
                                class="material-symbols-outlined text-slate-400 text-[16px] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
                        </div>
                        <input type="hidden" name="search" value="{{ $activeSearch }}">
                    </form>

                    <form method="GET" action="{{ route('shared.time-off.index') }}" class="relative">
                        <input type="hidden" name="month" value="{{ $activeMonth }}">
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                        <span
                            class="material-symbols-outlined text-slate-400 text-[18px] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
                        <input type="text" name="search" value="{{ $activeSearch }}"
                            placeholder="Cari jenis atau alasan..."
                            class="w-full pl-9 pr-3 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:border-[#0F6A3A] focus:bg-white transition">
                    </form>
                </div>

                <div class="space-y-3">
                    @forelse($filteredItems as $item)
                    @php
                    $code = $item->leave_type ?? optional($item->leaveType)->code;
                    $name = optional($item->leaveType)->name ?? $code ?? 'Cuti / Izin';
                    $displayTitle = ($code && optional($item->leaveType)->name && !str_contains($name, $code))
                    ? "{$name} ({$code})"
                    : $name;
                    $balanceMode = $resolveBalanceMode($item);

                    $startCarbon = $item->start_date ? \Carbon\Carbon::parse($item->start_date) : null;
                    $endCarbon = $item->end_date ? \Carbon\Carbon::parse($item->end_date) : $startCarbon;
                    $rawDays = ($startCarbon && $endCarbon)
                    ? ($item->total_days ?? ($startCarbon->diffInDays($endCarbon) + 1))
                    : null;
                    $daysCount = !is_null($rawDays) ? $formatHariAngka($rawDays) : null;

                    if ($startCarbon && $endCarbon && $startCarbon->isSameDay($endCarbon)) {
                    $periodeText = $startCarbon->translatedFormat('l, d M Y');
                    } elseif ($startCarbon && $endCarbon) {
                    $periodeText = $startCarbon->translatedFormat('d M Y') . ' s/d ' . $endCarbon->translatedFormat('d M
                    Y');
                    } else {
                    $periodeText = '-';
                    }

                    $statusKey = $normalizeStatus($item->status ?? 'pending');
                    @endphp
                    <div
                        class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-sm hover:shadow-md transition">
                        <div class="flex justify-between items-start gap-3 mb-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-extrabold text-slate-900 leading-snug truncate">{{ $displayTitle
                                    }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if($balanceMode === 'special_no_cut')
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200/80">
                                        Cuti Khusus • Tidak Potong Saldo
                                    </span>
                                    @elseif($balanceMode === 'no_cut')
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                                        Tidak Potong Saldo
                                    </span>
                                    @elseif($balanceMode === 'cut_annual')
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                        Potong Cuti Tahunan
                                    </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-600 mt-1.5 font-medium">
                                    {{ $periodeText }}
                                    @if($daysCount) <span class="mx-1">&bull;</span> <span
                                        class="text-emerald-700 font-bold">{{ $daysCount }} hari</span> @endif
                                </p>
                            </div>
                            <a href="{{ route('shared.time-off.show', $item->id) }}"
                                class="text-[11px] font-bold text-[#0F6A3A] bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1.5 rounded-lg shrink-0 border border-emerald-200/60 transition">
                                Detail
                            </a>
                        </div>

                        <div class="bg-slate-50 rounded-lg p-2.5 mb-3 border border-slate-100">
                            <p class="text-[11px] text-slate-700 line-clamp-2">
                                <span class="font-bold text-slate-800">Alasan:</span> {{ $item->reason ?? '-' }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            @if($statusKey === 'approved')
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Disetujui
                            </span>
                            @elseif($statusKey === 'rejected')
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Ditolak
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu
                            </span>
                            @endif

                            @if($statusKey === 'pending')
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('shared.time-off.edit', $item->id) }}"
                                    class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center hover:bg-slate-200 transition"
                                    title="Edit">
                                    <span class="material-symbols-outlined text-[15px]">edit</span>
                                </a>
                                <button type="button"
                                    data-delete-action="{{ route('shared.time-off.destroy', $item->id) }}"
                                    data-delete-title="{{ $displayTitle }}" data-delete-period="{{ $periodeText }}"
                                    onclick="openDeleteTimeOffModal(this)"
                                    class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center hover:bg-rose-100 transition cursor-pointer"
                                    title="Hapus">
                                    <span class="material-symbols-outlined text-[15px]">delete</span>
                                </button>
                            </div>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div
                        class="bg-white border border-slate-200 rounded-2xl p-8 flex flex-col items-center justify-center text-center shadow-sm">
                        <span class="material-symbols-outlined text-4xl text-slate-300 mb-2">inbox</span>
                        <p class="text-xs text-slate-500 font-medium">Tidak ada riwayat pengajuan.</p>
                        <p class="text-[10px] text-slate-400 mt-1">Silakan sesuaikan filter Anda.</p>
                    </div>
                    @endforelse
                </div>
            </div>
    </div>

    {{-- Floating Action Button Mobile --}}
    <a href="{{ route('shared.time-off.create') }}"
        class="fixed bottom-24 right-4 z-50 inline-flex items-center gap-1.5 px-4 py-3 bg-[#0F6A3A] hover:bg-[#0c552e] text-white text-xs font-bold rounded-2xl shadow-lg shadow-emerald-900/30 transition">
        <span class="material-symbols-outlined text-[18px]">edit_document</span>
        <span>Buat Pengajuan</span>
    </a>
    </div>
    {{-- END MODE MOBILE --}}

    {{-- ============================================================== --}}
    {{-- MODE DESKTOP / TABLET (>= md) --}}
    {{-- ============================================================== --}}
    <div class="hidden md:block w-full max-w-[1400px] mx-auto px-4 lg:px-6 pt-4 space-y-5 min-w-0">

        {{-- Banner Header Desktop --}}
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex items-center justify-between gap-4">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
            </div>
            <div
                class="pointer-events-none absolute right-36 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
            </div>

            <div class="flex items-center gap-3.5 relative z-10 min-w-0">
                <div
                    class="w-12 h-12 rounded-2xl bg-white/15 text-emerald-100 flex items-center justify-center border border-white/20 shrink-0 shadow-xs">
                    <span class="material-symbols-outlined text-2xl">event_available</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                            Cuti &amp; Izin
                        </h1>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-50 border border-white/20">
                            Kehadiran
                        </span>
                    </div>
                    <p class="text-xs lg:text-sm text-emerald-50/90 mt-1">
                        Kelola saldo cuti tahunan dan pantau riwayat pengajuan cuti atau izin Anda.
                    </p>
                </div>
            </div>

            <a href="{{ route('shared.time-off.create') }}"
                class="relative z-10 inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-emerald-50 text-[#0F6A3A] text-xs lg:text-sm font-extrabold rounded-xl shadow-sm transition shrink-0">
                <span class="material-symbols-outlined text-[18px]">edit_document</span>
                <span>Buat Pengajuan</span>
            </a>
        </div>

        {{-- Alerts Desktop --}}
        @if(session('success'))
        <div
            class="bg-emerald-50 border border-emerald-300 dark:border-emerald-800 text-emerald-900 px-3.5 py-2.5 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-xl shrink-0">check_circle</span>
            <span class="flex-1 min-w-0">{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()"
                class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
                aria-label="Tutup notifikasi">
                <span class="material-symbols-outlined text-[17px]">close</span>
            </button>
        </div>
        @endif

        @if(session('error'))
        <div
            class="bg-rose-50 border border-rose-300 dark:border-rose-800 text-rose-900 px-3.5 py-2.5 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5 shadow-sm">
            <span class="material-symbols-outlined text-rose-600 text-xl shrink-0">error</span>
            <span class="flex-1 min-w-0">{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()"
                class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
                aria-label="Tutup notifikasi">
                <span class="material-symbols-outlined text-[17px]">close</span>
            </button>
        </div>
        @endif

        {{-- Stats & Saldo Desktop --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch min-w-0">
            <div
                class="lg:col-span-5 bg-gradient-to-br from-emerald-50 via-white to-teal-50 border border-emerald-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col justify-between min-w-0">
                <div>
                    <div
                        class="bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white text-center py-2.5 px-4 text-xs font-extrabold tracking-wider uppercase">
                        Saldo Saya
                    </div>
                    <div class="px-4 pt-4 pb-3 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="text-base font-extrabold text-slate-900 leading-snug">Cuti Tahunan</h2>
                                @if(!is_null($daysLeft) && $daysLeft >= 0)
                                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                                    Kedaluwarsa dalam <strong class="font-bold text-emerald-800">{{ $daysLeft }}
                                        hari</strong>
                                    @if($expDate) ({{ $expDate->translatedFormat('d M Y') }}) @endif
                                </p>
                                @elseif(!is_null($daysLeft) && $daysLeft < 0) <p
                                    class="text-xs text-rose-700 font-semibold mt-0.5 leading-relaxed">
                                    Saldo periode lalu telah kedaluwarsa
                                    </p>
                                    @else
                                    <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                                        Saldo aktif siap digunakan untuk pengajuan cuti potong saldo
                                    </p>
                                    @endif
                            </div>
                            <div
                                class="text-right shrink-0 bg-white px-3 py-1.5 rounded-xl border border-emerald-200/80 shadow-sm">
                                <span class="text-[10px] text-emerald-700 font-bold uppercase block">Saldo
                                    tersedia</span>
                                <span class="text-lg font-black text-[#0F6A3A]">{{ $formatHariAngka($saldoCt) }}
                                    Hari</span>
                            </div>
                        </div>

                        <p
                            class="text-[11px] text-slate-600 leading-snug bg-white/80 border border-emerald-100 rounded-xl px-3 py-2">
                            <strong class="text-slate-800">Cuti Khusus / Peraturan</strong> dan <strong
                                class="text-slate-800">Tanpa Potong Saldo</strong> <strong class="text-[#0F6A3A]">tidak
                                memotong</strong> saldo cuti tahunan.
                        </p>

                        @if(!is_null($daysLeft) && $daysLeft >= 0 && $daysLeft <= 30) <div
                            class="bg-amber-50 border border-amber-300 rounded-xl px-3 py-2 flex items-center gap-2 text-xs text-amber-950">
                            <span class="material-symbols-outlined text-amber-600 text-base shrink-0">warning</span>
                            <p class="leading-snug"><strong class="font-bold">Beberapa saldo cuti</strong> Anda akan
                                segera kedaluwarsa.</p>
                    </div>
                    @endif
                </div>
            </div>
            <div class="px-4 pb-4">
                <a href="{{ route('shared.time-off.create') }}"
                    class="block w-full text-center py-2.5 px-4 bg-[#0F6A3A] hover:bg-[#0c552e] text-white font-bold text-xs rounded-xl shadow-sm transition">
                    Buat Pengajuan
                </a>
            </div>
        </div>

        <div class="lg:col-span-7 grid grid-cols-3 gap-3.5 min-w-0">
            <a href="{{ route('shared.time-off.index', ['month' => $activeMonth, 'status' => 'pending', 'search' => $activeSearch]) }}"
                class="min-w-0 bg-gradient-to-br from-amber-50 to-white border rounded-2xl p-4 flex flex-col justify-between transition hover:shadow-md {{ $activeStatus === 'pending' ? 'border-amber-500 ring-2 ring-amber-400/30 shadow-sm' : 'border-amber-200/90 shadow-sm' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">Menunggu</span>
                    <span
                        class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-sm shadow-amber-500/30 shrink-0">
                        <span class="material-symbols-outlined text-[19px]">schedule</span>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl lg:text-3xl font-black text-amber-950">{{ $countPending }}</div>
                    <p class="text-xs text-amber-800/80 font-medium mt-0.5">Menunggu persetujuan</p>
                </div>
            </a>

            <a href="{{ route('shared.time-off.index', ['month' => $activeMonth, 'status' => 'approved', 'search' => $activeSearch]) }}"
                class="min-w-0 bg-gradient-to-br from-emerald-50 to-white border rounded-2xl p-4 flex flex-col justify-between transition hover:shadow-md {{ $activeStatus === 'approved' ? 'border-emerald-600 ring-2 ring-emerald-500/30 shadow-sm' : 'border-emerald-200/90 shadow-sm' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider">Disetujui</span>
                    <span
                        class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-sm shadow-emerald-600/30 shrink-0">
                        <span class="material-symbols-outlined text-[19px]">check_circle</span>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl lg:text-3xl font-black text-emerald-950">{{ $countApproved }}</div>
                    <p class="text-xs text-emerald-800/80 font-medium mt-0.5">Pengajuan disetujui</p>
                </div>
            </a>

            <a href="{{ route('shared.time-off.index', ['month' => $activeMonth, 'status' => 'rejected', 'search' => $activeSearch]) }}"
                class="min-w-0 bg-gradient-to-br from-rose-50 to-white border rounded-2xl p-4 flex flex-col justify-between transition hover:shadow-md {{ $activeStatus === 'rejected' ? 'border-rose-500 ring-2 ring-rose-400/30 shadow-sm' : 'border-rose-200/90 shadow-sm' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-rose-800 uppercase tracking-wider">Ditolak</span>
                    <span
                        class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center shadow-sm shadow-rose-600/30 shrink-0">
                        <span class="material-symbols-outlined text-[19px]">cancel</span>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl lg:text-3xl font-black text-rose-950">{{ $countRejected }}</div>
                    <p class="text-xs text-rose-800/80 font-medium mt-0.5">Tidak disetujui</p>
                </div>
            </a>
        </div>
    </div>

    {{-- Riwayat Table Desktop --}}
    <div class="space-y-3 min-w-0">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-[#0F6A3A]"></span>
                <span>Riwayat Pengajuan</span>
            </h2>
            <span
                class="text-xs text-slate-600 font-semibold bg-white px-2.5 py-1 rounded-lg border border-slate-200/80">
                {{ $filteredItems->count() }} data &bull; {{ $activeMonth === 'all' ? 'Semua Bulan' :
                ($availableMonths[$activeMonth] ?? $activeMonth) }}
            </span>
        </div>

        <form method="GET" action="{{ route('shared.time-off.index') }}"
            class="bg-white border border-slate-200/80 rounded-2xl p-3 shadow-sm space-y-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative min-w-[160px]">
                    <span
                        class="material-symbols-outlined text-emerald-700 text-[18px] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">calendar_month</span>
                    <select name="month"
                        class="w-full pl-9 pr-8 py-2 bg-slate-50 hover:bg-white border border-slate-300 rounded-xl text-sm font-bold text-slate-800 focus:outline-none focus:bg-white focus:border-[#0F6A3A] appearance-none transition">
                        <option value="all" {{ $activeMonth==='all' ? 'selected' : '' }}>Semua Bulan</option>
                        @foreach($availableMonths as $ym => $lbl)
                        <option value="{{ $ym }}" {{ $activeMonth===$ym ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <span
                        class="material-symbols-outlined text-slate-500 text-[19px] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
                </div>

                <div class="relative">
                    <select name="status" aria-label="Filter Status"
                        class="pl-3 pr-8 py-2 bg-slate-50 hover:bg-white border border-slate-300 rounded-xl text-sm font-bold text-slate-800 focus:outline-none focus:bg-white focus:border-[#0F6A3A] appearance-none transition">
                        <option value="all" {{ $activeStatus==='all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="pending" {{ $activeStatus==='pending' ? 'selected' : '' }}>Menunggu</option>
                        <option value="approved" {{ $activeStatus==='approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="rejected" {{ $activeStatus==='rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                    <span
                        class="material-symbols-outlined text-slate-500 text-[18px] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
                </div>

                <div class="relative flex-1 min-w-[200px] max-w-xs">
                    <span
                        class="material-symbols-outlined text-slate-400 text-[18px] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
                    <input type="text" name="search" value="{{ $activeSearch }}" placeholder="Cari jenis atau alasan..."
                        class="w-full pl-9 pr-3 py-2 bg-slate-50 hover:bg-white border border-slate-300 rounded-xl text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#0F6A3A] transition">
                </div>

                <button type="submit"
                    class="h-[38px] px-4 bg-[#0F6A3A] hover:bg-[#0c552e] text-white rounded-xl flex items-center gap-1.5 text-xs font-bold shadow-sm transition shrink-0 cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">filter_alt</span>
                    <span>Filter</span>
                </button>
            </div>

            @if($activeStatus !== 'all' || $activeMonth !== 'all' || $activeSearch !== '')
            <div class="flex flex-wrap items-center gap-2 text-xs pt-1 border-t border-slate-100">
                @if($activeStatus !== 'all')
                <span class="px-2.5 py-1 rounded-full font-bold bg-emerald-100 text-emerald-800">
                    {{ $statusLabels[$activeStatus] ?? 'Semua Status' }}
                </span>
                @endif
                @if($activeSearch !== '')
                <span class="px-2.5 py-1 rounded-full font-semibold bg-sky-100 text-sky-800">
                    Cari: "{{ $activeSearch }}"
                </span>
                @endif
                <a href="{{ route('shared.time-off.index') }}"
                    class="font-bold text-slate-500 hover:text-slate-900 underline">
                    Reset filter
                </a>
            </div>
            @endif
        </form>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 overflow-hidden min-w-0">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-gradient-to-r from-[#0F6A3A] to-emerald-700 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider w-12">No</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider">Jenis Cuti /
                                Izin</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider">Tanggal</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider">Alasan</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($filteredItems as $index => $item)
                        @php
                        $rowNo = method_exists($items, 'firstItem') ? ($items->firstItem() + $index) : ($index + 1);
                        $code = $item->leave_type ?? optional($item->leaveType)->code;
                        $name = optional($item->leaveType)->name ?? $code ?? 'Cuti / Izin';
                        $displayTitle = ($code && optional($item->leaveType)->name && !str_contains($name, $code))
                        ? "{$name} ({$code})"
                        : $name;
                        $balanceMode = $resolveBalanceMode($item);
                        $startCarbon = $item->start_date ? \Carbon\Carbon::parse($item->start_date) : null;
                        $endCarbon = $item->end_date ? \Carbon\Carbon::parse($item->end_date) : $startCarbon;
                        $rawDays = ($startCarbon && $endCarbon)
                        ? ($item->total_days ?? ($startCarbon->diffInDays($endCarbon) + 1))
                        : null;
                        $daysCount = !is_null($rawDays) ? $formatHariAngka($rawDays) : null;
                        $startStr = $startCarbon ? $startCarbon->translatedFormat('d M Y') : '-';
                        $endStr = $endCarbon ? $endCarbon->translatedFormat('d M Y') : $startStr;
                        $periode = ($startStr === $endStr) ? $startStr : "{$startStr} s/d {$endStr}";
                        $statusKey = $normalizeStatus($item->status ?? 'pending');
                        @endphp
                        <tr class="hover:bg-emerald-50/40 transition">
                            <td class="px-4 py-3.5 text-xs font-bold text-slate-400">{{ $rowNo }}</td>
                            <td class="px-4 py-3.5 text-xs font-extrabold text-slate-900">
                                <div class="inline-flex items-center gap-1.5 flex-wrap">
                                    <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span>
                                    <span>{{ $name }}</span>
                                    @if($code && optional($item->leaveType)->name)
                                    <span
                                        class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">{{
                                        $code }}</span>
                                    @endif
                                    @if($balanceMode === 'special_no_cut')
                                    <span
                                        class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-800 font-bold text-[10px] border border-sky-200">
                                        Non-Saldo (Cuti Khusus)
                                    </span>
                                    @elseif($balanceMode === 'no_cut')
                                    <span
                                        class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] border border-slate-200">
                                        Non-Saldo
                                    </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">
                                <span class="font-bold text-slate-800">{{ $periode }}</span>
                                @if($daysCount)
                                <span
                                    class="ml-1 px-1.5 py-0.5 rounded-md bg-sky-50 text-sky-700 font-semibold text-[11px] border border-sky-200/80">{{
                                    $daysCount }} hari</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-700 font-medium max-w-xs truncate"
                                title="{{ $item->reason ?? '-' }}">
                                {{ $item->reason ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                @if($statusKey === 'approved')
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Disetujui
                                </span>
                                @elseif($statusKey === 'rejected')
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Ditolak
                                </span>
                                @else
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu Persetujuan
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('shared.time-off.show', $item->id) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200/80 font-bold transition">
                                        <span>Detail</span>
                                    </a>
                                    @if($statusKey === 'pending')
                                    <a href="{{ route('shared.time-off.edit', $item->id) }}"
                                        class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold transition">
                                        Edit
                                    </a>
                                    <button type="button"
                                        data-delete-action="{{ route('shared.time-off.destroy', $item->id) }}"
                                        data-delete-title="{{ $displayTitle }}" data-delete-period="{{ $periode }}"
                                        onclick="openDeleteTimeOffModal(this)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-800 font-bold transition cursor-pointer">
                                        <span>Hapus</span>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-400 text-sm">
                                Tidak ada pengajuan cuti atau izin untuk filter yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($items, 'hasPages') && $items->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/70">
                {{ $items->withQueryString()->links() }}
            </div>
            @endif
        </div>
    </div>
    </div>
    {{-- END MODE DESKTOP --}}

    {{-- ============================================================== --}}
    {{-- MODAL KONFIRMASI HAPUS PENGAJUAN --}}
    {{-- ============================================================== --}}
    <div id="deleteTimeOffModal"
        class="fixed inset-0 z-[80] hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[2px]"
        role="dialog" aria-modal="true" aria-labelledby="deleteTimeOffModalTitle"
        onclick="if (event.target === this) closeDeleteTimeOffModal()">
        <div
            class="w-full max-w-md rounded-3xl bg-white border border-slate-200/90 shadow-2xl overflow-hidden text-slate-800 animate-[fadeIn_.15s_ease-out]">
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-11 h-11 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200/80 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-2xl">delete_forever</span>
                        </div>
                        <div>
                            <h3 id="deleteTimeOffModalTitle"
                                class="text-base font-extrabold text-slate-900 leading-snug">
                                Hapus Pengajuan?
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Tindakan ini akan menghapus pengajuan yang masih berstatus menunggu.
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="closeDeleteTimeOffModal()"
                        class="w-8 h-8 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer"
                        aria-label="Tutup modal">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-3.5 space-y-1">
                    <p id="deleteTimeOffItemTitle" class="text-xs font-extrabold text-slate-900"></p>
                    <p id="deleteTimeOffItemPeriod" class="text-[11px] font-medium text-slate-600"></p>
                </div>

                <form id="deleteTimeOffForm" method="POST" action="" class="flex items-center justify-end gap-2.5 pt-1">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="closeDeleteTimeOffModal()"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm shadow-rose-600/25 transition cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                        <span>Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    </div>

    <script>
        window.openDeleteTimeOffModal = function (buttonEl) {
            const modal = document.getElementById('deleteTimeOffModal');
            const form = document.getElementById('deleteTimeOffForm');
            const titleEl = document.getElementById('deleteTimeOffItemTitle');
            const periodEl = document.getElementById('deleteTimeOffItemPeriod');

            if (!modal || !form || !buttonEl) return;

            form.setAttribute('action', buttonEl.getAttribute('data-delete-action') || '');
            if (titleEl) titleEl.textContent = buttonEl.getAttribute('data-delete-title') || 'Pengajuan Cuti / Izin';
            if (periodEl) periodEl.textContent = 'Periode: ' + (buttonEl.getAttribute('data-delete-period') || '-');

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        };

        window.closeDeleteTimeOffModal = function () {
            const modal = document.getElementById('deleteTimeOffModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                window.closeDeleteTimeOffModal();
            }
        });
    </script>
    @endsection
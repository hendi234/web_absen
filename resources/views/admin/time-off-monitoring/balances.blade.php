@extends('layouts.app')

@section('title', 'Kelola Saldo Cuti Karyawan')

@section('content')
@php
$routePrefix = request()->routeIs('superadmin.*') ? 'superadmin' : 'admin';
$currentYear = (int) date('Y');
$nextYear = $currentYear + 1;

$adjustRouteName = $routePrefix . '.time-off-monitoring.balances.update';
$adjustActionTemplate = \Illuminate\Support\Facades\Route::has($adjustRouteName)
? route($adjustRouteName, ['employee' => '__ID__'])
: url('/') . '/' . $routePrefix . '/time-off-monitoring/balances/__ID__';

$empCollection = collect($employees->items() ?? []);
$totalShown = $empCollection->count();
$withBalanceCount = $empCollection->filter(fn($e) => $e->leaveBalances->isNotEmpty())->count();
$withoutBalanceCount = $empCollection->filter(fn($e) => $e->leaveBalances->isEmpty())->count();
@endphp

<div class="w-full space-y-5" x-data="{
    openModal: false,
    isSubmitting: false,
    selectedEmp: null,
    periodYear: {{ $currentYear }},
    initialQuota: 12,
    emergeDate: '',
    expiredDate: '{{ $currentYear }}-12-31',
    extendedExpiredDate: '{{ $nextYear }}-03-31',
    isManualFirstYear: false,
    notes: '',
    actionUrl: '',
    actionTemplate: @js($adjustActionTemplate),
    buildActionUrl(empId) {
        return this.actionTemplate.replace('__ID__', encodeURIComponent(String(empId)));
    },
    openAdjust(emp, balance) {
        if (!emp || !emp.id) return;
        const fallbackYear = {{ $currentYear }};
        const targetYear = balance && balance.period_year ? Number(balance.period_year) : fallbackYear;

        this.selectedEmp = emp;
        this.actionUrl = this.buildActionUrl(emp.id);
        this.periodYear = targetYear;
        this.initialQuota = balance && balance.initial_quota !== undefined && balance.initial_quota !== null
            ? Number(balance.initial_quota)
            : 12;
        this.emergeDate = balance && balance.emerge_date
            ? String(balance.emerge_date).slice(0, 10)
            : (emp.join_date ? String(emp.join_date).slice(0, 10) : '');
        this.expiredDate = balance && balance.expired_date
            ? String(balance.expired_date).slice(0, 10)
            : `${targetYear}-12-31`;
        this.extendedExpiredDate = balance && balance.extended_expired_date
            ? String(balance.extended_expired_date).slice(0, 10)
            : `${targetYear + 1}-03-31`;
        this.isManualFirstYear = Boolean(balance && balance.is_manual_first_year);
        this.notes = balance && balance.notes ? String(balance.notes) : '';
        this.isSubmitting = false;
        this.openModal = true;
    },
    onPeriodYearChange() {
        const yearNum = Number(this.periodYear);
        if (!Number.isInteger(yearNum) || yearNum < 2020 || yearNum > 2099) return;
        if (!this.expiredDate || /^\d{4}-12-31$/.test(this.expiredDate)) {
            this.expiredDate = `${yearNum}-12-31`;
        }
        if (!this.extendedExpiredDate || /^\d{4}-03-31$/.test(this.extendedExpiredDate)) {
            this.extendedExpiredDate = `${yearNum + 1}-03-31`;
        }
    }
}" @keydown.escape.window="if (!isSubmitting) openModal = false">
    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">account_balance_wallet</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Kelola Saldo Cuti (CT) Karyawan</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            PENGELOLAAN SALDO
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Pemantauan &amp; penyesuaian kuota Cuti Tahunan, perpanjangan masa berlaku, dan input saldo
                        manual.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . '.time-off-monitoring.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">list_alt</span>
                    Daftar Pengajuan
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div
        class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3.5 rounded-2xl text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div
        class="flex items-center gap-3 bg-red-50 border border-red-200 text-red-900 px-4 py-3.5 rounded-2xl text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-base text-red-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    {{-- Tab Navigasi --}}
    <div class="border-b border-gray-200">
        <nav class="-mb-px flex items-center gap-6">
            <a href="{{ route($routePrefix . '.time-off-monitoring.index') }}"
                class="border-b-2 border-transparent hover:border-gray-300 py-2.5 px-1 inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-800 transition">
                <span class="material-symbols-outlined text-base">list_alt</span>
                <span>Daftar Pengajuan</span>
            </a>
            <a href="{{ route($routePrefix . '.time-off-monitoring.balances') }}"
                class="border-b-2 border-emerald-700 py-2.5 px-1 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">
                <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                <span>Kelola Saldo Cuti (CT)</span>
            </a>
        </nav>
    </div>

    {{-- Ringkasan Cepat + Filter Bar --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-stretch">
        <div class="lg:col-span-7 bg-white rounded-2xl p-3.5 border border-gray-200/80 shadow-sm flex items-center">
            <form method="GET" class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 w-full">
                <div class="relative flex-1 min-w-[200px]">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                        <span class="material-symbols-outlined text-base">search</span>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama atau NIP karyawan..."
                        class="w-full pl-9 pr-3.5 py-2 bg-gray-50/70 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:bg-white transition">
                </div>
                <button type="submit"
                    class="px-5 py-2 rounded-xl bg-emerald-700 text-white text-xs sm:text-sm font-bold hover:bg-emerald-800 transition cursor-pointer whitespace-nowrap shadow-2xs">
                    Cari Karyawan
                </button>
                @if(request('search'))
                <a href="{{ route($routePrefix . '.time-off-monitoring.balances') }}"
                    class="px-3.5 py-2 rounded-xl bg-white border border-gray-200 hover:bg-gray-50 text-gray-600 text-xs font-bold transition whitespace-nowrap">
                    Reset
                </a>
                @endif
            </form>
        </div>

        <div class="lg:col-span-5 grid grid-cols-3 gap-2.5">
            <div
                class="bg-white rounded-2xl px-3.5 py-2.5 border border-gray-200/80 shadow-sm flex flex-col justify-center">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Ditampilkan</span>
                <span class="text-base font-extrabold text-gray-800 mt-0.5">{{ $totalShown }} <span
                        class="text-[11px] font-medium text-gray-400">Org</span></span>
            </div>
            <div
                class="bg-emerald-50/50 rounded-2xl px-3.5 py-2.5 border border-emerald-200/70 shadow-sm flex flex-col justify-center">
                <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider">Ada Saldo</span>
                <span class="text-base font-extrabold text-emerald-800 mt-0.5">{{ $withBalanceCount }} <span
                        class="text-[11px] font-medium text-emerald-700/70">Org</span></span>
            </div>
            <div
                class="bg-white rounded-2xl px-3.5 py-2.5 border border-gray-200/80 shadow-sm flex flex-col justify-center">
                <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Belum Ada</span>
                <span class="text-base font-extrabold text-gray-700 mt-0.5">{{ $withoutBalanceCount }} <span
                        class="text-[11px] font-medium text-gray-400">Org</span></span>
            </div>
        </div>
    </div>

    {{-- Tabel Saldo Cuti Full Width --}}
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden w-full">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">Daftar Saldo Cuti Tahunan (CT)
                </h2>
            </div>
            <span class="text-[11px] text-gray-400">Perpanjangan default s/d 31 Maret tahun berikutnya</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead>
                    <tr class="bg-emerald-800 text-white">
                        <th class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider">Karyawan</th>
                        <th class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider">Divisi</th>
                        <th class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider">Tgl Bergabung
                        </th>
                        <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">Periode</th>
                        <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">Kuota Awal
                        </th>
                        <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">Terpakai</th>
                        <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">Sisa Saldo
                        </th>
                        <th class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider">Masa Berlaku
                        </th>
                        <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($employees as $emp)
                    @php
                    $latestBal = $emp->leaveBalances->first();
                    $hasBal = !empty($latestBal);
                    $rem = $hasBal ? (float) $latestBal->remaining_days : 0;
                    $joinDate = $emp->join_date ? \Carbon\Carbon::parse($emp->join_date)->translatedFormat('d M Y') :
                    '-';
                    $expText = $hasBal ? \Carbon\Carbon::parse($latestBal->extended_expired_date ??
                    $latestBal->expired_date)->translatedFormat('d M Y') : '-';

                    $empPayload = [
                    'id' => $emp->id,
                    'name' => $emp->name,
                    'join_date' => $emp->join_date ? \Carbon\Carbon::parse($emp->join_date)->toDateString() : '',
                    ];
                    $balPayload = $hasBal ? [
                    'period_year' => $latestBal->period_year,
                    'initial_quota' => $latestBal->initial_quota,
                    'emerge_date' => $latestBal->emerge_date ?
                    \Carbon\Carbon::parse($latestBal->emerge_date)->toDateString() : '',
                    'expired_date' => $latestBal->expired_date ?
                    \Carbon\Carbon::parse($latestBal->expired_date)->toDateString() : '',
                    'extended_expired_date' => $latestBal->extended_expired_date ?
                    \Carbon\Carbon::parse($latestBal->extended_expired_date)->toDateString() : '',
                    'is_manual_first_year' => (bool) $latestBal->is_manual_first_year,
                    'notes' => $latestBal->notes ?? '',
                    ] : null;
                    @endphp
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="px-4 py-3.5 text-xs">
                            <p class="font-bold text-gray-800">{{ $emp->name }}</p>
                            <p class="text-gray-400 text-[11px]">{{ $emp->nip ?? '-' }} | {{ $emp->position ?? '-' }}
                            </p>
                        </td>
                        <td class="px-4 py-3.5 text-xs font-medium text-gray-600">
                            {{ $emp->division->name ?? '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                            {{ $joinDate }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center font-semibold text-gray-700">
                            {{ $latestBal->period_year ?? '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center text-gray-600 font-semibold">
                            {{ $hasBal ? (float) $latestBal->initial_quota : '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center text-amber-700 font-semibold">
                            {{ $hasBal ? (float) $latestBal->used_days : '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                            @if($hasBal)
                            <span
                                class="px-2.5 py-1 rounded-full text-xs font-bold {{ $rem > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                {{ $rem }} Hari
                            </span>
                            @else
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold text-gray-500 bg-gray-100">
                                Belum Ada
                            </span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                            {{ $expText }}
                            @if($hasBal && $latestBal->is_manual_first_year)
                            <span class="block text-[10px] text-emerald-700 font-semibold">Input Manual Thn
                                Pertama</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                            <button type="button" @click='openAdjust(@js($empPayload), @js($balPayload))'
                                class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-bold border border-emerald-200 transition cursor-pointer">
                                Atur Saldo
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-xs text-gray-400">
                            Tidak ada data karyawan ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($employees, 'hasPages') && $employees->hasPages())
        <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/40">{{ $employees->links() }}</div>
        @endif
    </div>

    <!-- Modal Atur / Input Manual Saldo Cuti -->
    <div x-show="openModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-900/60 backdrop-blur-xs"
                @click="if (!isSubmitting) openModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div
                class="inline-block w-full max-w-lg overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl border border-emerald-100 relative z-10">
                <div
                    class="bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 px-5 py-4 text-white flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-extrabold tracking-tight">Atur Saldo Cuti Tahunan (CT)</h3>
                        <p class="text-[11px] text-emerald-100" x-text="selectedEmp ? selectedEmp.name : ''"></p>
                    </div>
                    <button type="button" @click="if (!isSubmitting) openModal = false" :disabled="isSubmitting"
                        class="text-emerald-100 hover:text-white rounded-lg p-1 transition cursor-pointer disabled:opacity-50">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <form :action="actionUrl" method="POST" @submit="isSubmitting = true" class="p-5 space-y-4 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="font-bold text-gray-700 block mb-1">Tahun Periode</label>
                            <input type="number" name="period_year" x-model.number="periodYear"
                                @input="onPeriodYearChange()" min="2020" max="2099" required
                                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:border-emerald-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="font-bold text-gray-700 block mb-1">Kuota Awal (Hari, Maks 12)</label>
                            <input type="number" step="0.5" name="initial_quota" x-model="initialQuota" min="0" max="12"
                                required
                                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:border-emerald-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="font-bold text-gray-700 block mb-1">Tanggal Timbul Cuti</label>
                            <input type="date" name="emerge_date" x-model="emergeDate"
                                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:border-emerald-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="font-bold text-gray-700 block mb-1">Tanggal Expired Normal</label>
                            <input type="date" name="expired_date" x-model="expiredDate" required
                                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:border-emerald-500 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="font-bold text-gray-700 block mb-1">Perpanjangan Cuti (Misal s/d 31 Maret)</label>
                        <input type="date" name="extended_expired_date" x-model="extendedExpiredDate"
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:border-emerald-500 focus:outline-none">
                        <p class="text-[11px] text-gray-400 mt-1">Sesuai aturan CT: perpanjangan 3 bulan ke depan.</p>
                    </div>

                    <div class="flex items-center gap-2.5 p-3 bg-emerald-50/50 rounded-xl border border-emerald-100">
                        <input type="checkbox" name="is_manual_first_year" value="1" id="chkManual"
                            x-model="isManualFirstYear" class="rounded text-emerald-700 focus:ring-emerald-600">
                        <label for="chkManual" class="font-semibold text-gray-700 select-none">
                            Input Manual untuk Tahun Pertama (Prorate / Karyawan Baru)
                        </label>
                    </div>

                    <div>
                        <label class="font-bold text-gray-700 block mb-1">Catatan / Keterangan (Opsional)</label>
                        <textarea name="notes" x-model="notes" rows="2" placeholder="Catatan penyesuaian..."
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:border-emerald-500 focus:outline-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                        <button type="button" @click="openModal = false" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 font-semibold hover:bg-gray-50 cursor-pointer disabled:opacity-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold transition cursor-pointer disabled:opacity-60">
                            <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Saldo'">Simpan Saldo</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
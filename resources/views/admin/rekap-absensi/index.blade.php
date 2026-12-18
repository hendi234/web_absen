@extends('layouts.app')

@section('title', 'Rekap Absensi Harian')

@php
/** @var \App\Models\User $authUser */
$authUser = auth()->user();
if ($authUser->isSuperAdmin()) {
$routePrefix = 'superadmin.';
} elseif ($authUser->isManagement()) {
$routePrefix = 'management.';
} else {
$routePrefix = 'admin.';
}

$currentQuery = request()->query();
$currentSortBy = $currentQuery['sort_by'] ?? 'nama';
$currentSortOrder = $currentQuery['sort_order'] ?? 'asc';

$sortOrderNama = ($currentSortBy == 'nama' && $currentSortOrder == 'asc') ? 'desc' : 'asc';
$sortOrderCreated = ($currentSortBy == 'created_at' && $currentSortOrder == 'asc') ? 'desc' : 'asc';

$urlSortNama = route($routePrefix . 'absensi.index', array_merge($currentQuery, [
'sort_by' => 'nama',
'sort_order' => $sortOrderNama,
]));
$urlSortTanggal = route($routePrefix . 'absensi.index', array_merge($currentQuery, [
'sort_by' => 'created_at',
'sort_order' => $sortOrderCreated,
]));
@endphp

@push('styles')
<style>
    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.25rem;
        flex-wrap: wrap;
    }

    .pagination .page-item .page-link {
        padding: 0.375rem 0.75rem;
        border-radius: 0.5rem;
        color: #4b5563;
        transition: all 0.2s;
        font-size: 0.875rem;
    }

    .pagination .page-item.active .page-link {
        background: #047857;
        color: white;
    }

    .pagination .page-item .page-link:hover {
        background: #ecfdf5;
        color: #065f46;
    }

    @media (max-width: 640px) {
        .pagination .page-item .page-link {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
    }
</style>
@endpush

@section('content')
<input type="hidden" id="session-success" value="{{ session('success') }}">
<input type="hidden" id="session-error" value="{{ session('error') }}">

<div class="w-full space-y-5">

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15">
                    <span class="material-symbols-outlined text-2xl text-white">fact_check</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Rekap Absensi Harian</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50">
                            {{ number_format($totalSessionRows ?? $absensis->total()) }} SESI
                            @if(($totalSessionRows ?? $absensis->total()) !== $absensis->total())
                            &bull; {{ number_format($absensis->total()) }} HARI
                            @endif
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Menampilkan rincian setiap sesi kehadiran &amp; Time Off (cuti/izin) karyawan beserta foto &amp; export Excel.
                    </p>
                </div>
            </div>

            <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                @if(\Illuminate\Support\Facades\Route::has($routePrefix . 'absensi.import-fingerspot'))
                <button type="button" onclick="openImportModal()"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-950/35 border border-white/25 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950/55 transition cursor-pointer w-full sm:w-auto justify-center">
                    <span class="material-symbols-outlined text-base">upload_file</span>
                    Import Finger Spot
                </button>
                @endif
                <button type="button" onclick="openExportModal()"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition cursor-pointer w-full sm:w-auto justify-center">
                    <span class="material-symbols-outlined text-base">file_download</span>
                    Export Excel
                </button>
            </div>
        </div>
    </div>

    {{-- RINGKASAN HASIL IMPORT FINGER SPOT --}}
    @if(session('fingerspot_import_summary'))
    @php $imp = session('fingerspot_import_summary'); @endphp
    <div class="bg-white rounded-2xl p-5 border border-emerald-200 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <span class="material-symbols-outlined text-xl">fingerprint</span>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Ringkasan Hasil Import Finger Spot</h2>
                    <p class="text-xs text-gray-500">Total {{ $imp['total_rows'] }} baris data dibaca dari file Excel.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Berhasil</p>
                <p class="text-xl font-bold text-emerald-800 mt-0.5">{{ $imp['success_total'] }}</p>
                <p class="text-[11px] text-emerald-600">{{ $imp['success_in'] }} Masuk &bull; {{ $imp['success_out'] }} Pulang</p>
            </div>
            <div class="rounded-xl bg-amber-50 border border-amber-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Dilewati (Duplikat)</p>
                <p class="text-xl font-bold text-amber-800 mt-0.5">{{ $imp['skipped_duplicate'] }}</p>
                <p class="text-[11px] text-amber-600">Sudah pernah tercatat</p>
            </div>
            <div class="rounded-xl bg-sky-50 border border-sky-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-700">Dilewati (Debounce 5m)</p>
                <p class="text-xl font-bold text-sky-800 mt-0.5">{{ $imp['skipped_debounce'] }}</p>
                <p class="text-[11px] text-sky-600">Scan ganda beruntun</p>
            </div>
            <div class="rounded-xl bg-rose-50 border border-rose-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-700">Gagal</p>
                <p class="text-xl font-bold text-rose-800 mt-0.5">{{ $imp['failed_count'] }}</p>
                <p class="text-[11px] text-rose-600">Perlu dicek ulang</p>
            </div>
        </div>

        @if(!empty($imp['failed_rows']))
        <div class="overflow-x-auto rounded-xl border border-rose-100">
            <table class="min-w-full divide-y divide-rose-100 text-xs">
                <thead class="bg-rose-50/70 text-rose-800">
                    <tr>
                        <th class="px-3 py-2 text-left font-bold">Baris</th>
                        <th class="px-3 py-2 text-left font-bold">PIN / NIP</th>
                        <th class="px-3 py-2 text-left font-bold">Nama di Excel</th>
                        <th class="px-3 py-2 text-left font-bold">Alasan Gagal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach(array_slice($imp['failed_rows'], 0, 50) as $fail)
                    <tr>
                        <td class="px-3 py-2 font-mono text-gray-600">#{{ $fail['row'] }}</td>
                        <td class="px-3 py-2 font-semibold text-gray-800">{{ $fail['identifier'] }}</td>
                        <td class="px-3 py-2 text-gray-700">{{ $fail['name'] }}</td>
                        <td class="px-3 py-2 text-rose-600">{{ $fail['reason'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @if(count($imp['failed_rows']) > 50)
            <p class="px-3 py-2 text-[11px] text-gray-500 bg-gray-50">Menampilkan 50 dari {{ count($imp['failed_rows']) }} baris gagal.</p>
            @endif
        </div>
        @endif
    </div>
    @endif

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl p-4 md:p-5 border border-gray-200/80 shadow-sm">
        <form action="{{ route($routePrefix . 'absensi.index') }}" method="GET"
            class="flex flex-col sm:flex-row flex-wrap items-end gap-3">
            <input type="hidden" name="sort_by" value="{{ request('sort_by', 'nama') }}">
            <input type="hidden" name="sort_order" value="{{ request('sort_order', 'asc') }}">

            <div class="w-full sm:w-auto">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Dari</label>
                <input type="date" name="from" value="{{ request('from', $from) }}"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-gray-700 w-full sm:w-auto focus:border-emerald-500 focus:outline-none">
            </div>

            <div class="w-full sm:w-auto">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Sampai</label>
                <input type="date" name="to" value="{{ request('to', $to) }}"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-gray-700 w-full sm:w-auto focus:border-emerald-500 focus:outline-none">
            </div>

            <div class="w-full sm:w-auto">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Jenis</label>
                <select name="jenis"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-gray-700 w-full sm:w-auto bg-white focus:border-emerald-500 focus:outline-none">
                    <option value="all" {{ request('jenis', 'all' )==='all' ? 'selected' : '' }}>Semua Data</option>
                    <option value="hadir" {{ request('jenis')==='hadir' ? 'selected' : '' }}>Hadir (Absen)</option>
                    <option value="time_off" {{ request('jenis')==='time_off' ? 'selected' : '' }}>Time Off (Cuti/Izin)
                    </option>
                </select>
            </div>

            <div class="flex-1 w-full sm:w-auto min-w-[160px]">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Cari</label>
                <input type="text" name="search" placeholder="NIP/Nama..." value="{{ request('search') }}"
                    class="border border-gray-200 bg-gray-50/70 rounded-xl px-3.5 py-2 text-xs sm:text-sm text-gray-700 w-full focus:border-emerald-500 focus:bg-white focus:outline-none">
            </div>

            <div class="flex gap-2 w-full sm:w-auto">
                <button type="submit"
                    class="flex-1 sm:flex-none bg-emerald-700 text-white px-5 py-2 rounded-xl hover:bg-emerald-800 transition text-xs sm:text-sm font-bold cursor-pointer">
                    Filter
                </button>
                <a href="{{ route($routePrefix . 'absensi.index') }}"
                    class="flex-1 sm:flex-none bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl hover:bg-gray-50 transition text-xs sm:text-sm font-bold text-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Rekap Absensi --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-700 shadow-sm overflow-hidden w-full">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800 dark:text-slate-100">Daftar Rekap Kehadiran (Per Sesi)</h2>
            </div>
            <span class="text-xs text-gray-500 dark:text-slate-400 font-medium">
                Halaman ini: {{ ($sessionRows ?? collect())->count() }} baris &bull; Total: {{ number_format($totalSessionRows ?? $absensis->total()) }} sesi ({{ number_format($absensis->total()) }} data harian)
            </span>
        </div>

        {{-- MOBILE CARD LIST (< 768px) --}}
        <div class="block md:hidden space-y-3 p-3">
            @forelse($sessionRows ?? [] as $row)
            <div
                class="rounded-2xl border p-3.5 shadow-sm space-y-2.5 {{ $row->is_full_day_time_off ? 'bg-amber-50/40 dark:bg-amber-950/20 border-amber-200/80 dark:border-amber-800/60' : ($row->is_auto_closed ? 'bg-rose-50/30 dark:bg-rose-950/15 border-rose-200/80 dark:border-rose-800/60' : 'bg-white dark:bg-slate-800 border-slate-200/80 dark:border-slate-700') }} text-slate-800 dark:text-slate-100">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 truncate">
                                {{ $row->nama_karyawan }}
                            </p>
                            @if($row->sesi_ke !== null)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-emerald-700 text-white text-[9.5px] font-extrabold">
                                Sesi {{ $row->sesi_ke }}
                            </span>
                            @if($row->is_multi_session_day)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-sky-100 dark:bg-sky-900/50 text-sky-800 dark:text-sky-200 text-[9.5px] font-extrabold">
                                {{ $row->session_count }} Sesi
                            </span>
                            @endif
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                            NIP: {{ $row->nip }} &bull; {{ $row->jabatan }}
                        </p>
                        <p class="text-[10.5px] text-slate-400 dark:text-slate-400 mt-0.5 truncate">
                            {{ $row->cabang_name }} &bull; {{ $row->has_shift ? $row->shift_name : 'Jadwal Fleksibel' }}
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        @if($row->status_tipe === 'time_off' || $row->status_tipe === 'izin')
                        <span
                            class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold rounded-md border border-amber-200 dark:border-amber-700">
                            <span class="material-symbols-outlined text-xs">
                                {{ $row->status_tipe === 'time_off' ? 'event_busy' : 'schedule' }}
                            </span>
                            {{ $row->status_ringkas }}
                        </span>
                        @elseif($row->status_tipe === 'sedang_bekerja')
                        <span
                            class="inline-flex items-center px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold rounded-md border border-amber-200 dark:border-amber-700">
                            Sedang Bekerja
                        </span>
                        @elseif($row->status_tipe === 'auto_close')
                        <span
                            class="inline-flex items-center px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[10px] font-bold rounded-md border border-rose-200 dark:border-rose-700">
                            Auto-Close
                        </span>
                        @elseif($row->status_tipe === 'terlambat')
                        <span
                            class="inline-flex items-center px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[10px] font-bold rounded-md">
                            {{ $row->status_ringkas }}
                        </span>
                        @elseif($row->status_tipe === 'pulang_cepat')
                        <span
                            class="inline-flex items-center px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold rounded-md">
                            {{ $row->status_ringkas }}
                        </span>
                        @elseif($row->status_tipe === 'tepat_waktu')
                        <span
                            class="inline-flex items-center px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[10px] font-bold rounded-md">
                            {{ $row->status_ringkas }}
                        </span>
                        @else
                        <span class="text-[11px] text-slate-400">{{ $row->status_ringkas }}</span>
                        @endif

                        @if($row->is_out_of_radius)
                            @if($row->approval_status === 'pending')
                            <span class="inline-flex items-center px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[9.5px] font-bold rounded-md border border-amber-200 dark:border-amber-700">
                                Menunggu ACC Luar Radius
                            </span>
                            @elseif($row->approval_status === 'rejected')
                            <span class="inline-flex items-center px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[9.5px] font-bold rounded-md border border-rose-200 dark:border-rose-700">
                                Luar Radius Ditolak
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 bg-teal-50 dark:bg-teal-900/40 text-teal-700 dark:text-teal-200 text-[9.5px] font-bold rounded-md border border-teal-200 dark:border-teal-700">
                                Luar Radius Disetujui
                            </span>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-100 dark:border-slate-700/80 px-2.5 py-2 text-[11px]">
                    <div>
                        <p class="text-[9.5px] font-semibold text-slate-400 uppercase">Tanggal</p>
                        <p class="font-bold text-slate-700 dark:text-slate-200 mt-0.5">{{ $row->tanggal_absen }}</p>
                        @if($row->is_cross_day)
                        <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/60 text-indigo-800 dark:text-indigo-200 text-[9px] font-extrabold">Lintas Hari</span>
                        @endif
                    </div>
                    <div>
                        <p class="text-[9.5px] font-semibold text-slate-400 uppercase">Masuk / Pulang</p>
                        <p class="font-bold text-emerald-700 dark:text-emerald-400 mt-0.5">{{ $row->waktu_masuk }}</p>
                        <p class="font-bold {{ $row->is_active_session ? 'text-amber-600 dark:text-amber-400' : ($row->is_auto_closed ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-200') }}">{{ $row->waktu_keluar }}</p>
                    </div>
                    <div>
                        <p class="text-[9.5px] font-semibold text-slate-400 uppercase">Durasi Sesi</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $row->durasi_sesi }}</p>
                        @if($row->is_multi_session_day)
                        <p class="text-[9.5px] font-semibold text-emerald-700 dark:text-emerald-400 mt-0.5">Total Hari: {{ $row->total_durasi_hari }}</p>
                        @endif
                    </div>
                </div>

                @if(!$row->is_full_day_time_off && $row->sesi_ke !== null)
                <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50/70 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-700/70 px-2.5 py-2">
                    <div class="flex items-center gap-2">
                        {{-- Thumb Masuk --}}
                        @if($row->in_foto_exists && $row->in_foto_url)
                        <button type="button"
                            onclick="openRekapPhotoModal('{{ $row->in_foto_url }}', '{{ addslashes('Foto Masuk • ' . $row->nama_karyawan . ' (Sesi ' . $row->sesi_ke . ' • ' . $row->waktu_masuk . ')') }}')"
                            class="relative w-12 h-12 rounded-xl overflow-hidden border-2 border-emerald-200 dark:border-emerald-700 shrink-0 cursor-pointer group"
                            title="Klik untuk perbesar Foto Masuk">
                            <img src="{{ $row->in_foto_url }}" alt="Foto Masuk Sesi {{ $row->sesi_ke }}" loading="lazy"
                                class="w-full h-full object-cover">
                            <span class="absolute bottom-0 inset-x-0 bg-emerald-800/80 text-white text-[8px] font-bold text-center leading-tight py-0.5">Masuk</span>
                        </button>
                        @else
                        <div class="w-12 h-12 rounded-xl border border-dashed border-slate-300 dark:border-slate-600 bg-slate-100/80 dark:bg-slate-800 flex flex-col items-center justify-center text-slate-400 shrink-0"
                            title="{{ $row->in_foto ? 'Foto masuk diarsipkan' : 'Tidak ada foto masuk' }}">
                            <span class="material-symbols-outlined text-sm">{{ $row->in_foto ? 'inventory_2' : 'no_photography' }}</span>
                            <span class="text-[8px] font-bold">{{ $row->in_foto ? 'Arsip' : 'Masuk' }}</span>
                        </div>
                        @endif

                        {{-- Thumb Pulang --}}
                        @if(!$row->is_active_session && !$row->is_auto_closed && $row->out_foto_exists && $row->out_foto_url)
                        <button type="button"
                            onclick="openRekapPhotoModal('{{ $row->out_foto_url }}', '{{ addslashes('Foto Pulang • ' . $row->nama_karyawan . ' (Sesi ' . $row->sesi_ke . ' • ' . $row->waktu_keluar . ')') }}')"
                            class="relative w-12 h-12 rounded-xl overflow-hidden border-2 border-orange-200 dark:border-orange-700 shrink-0 cursor-pointer group"
                            title="Klik untuk perbesar Foto Pulang">
                            <img src="{{ $row->out_foto_url }}" alt="Foto Pulang Sesi {{ $row->sesi_ke }}" loading="lazy"
                                class="w-full h-full object-cover">
                            <span class="absolute bottom-0 inset-x-0 bg-orange-700/80 text-white text-[8px] font-bold text-center leading-tight py-0.5">Pulang</span>
                        </button>
                        @elseif($row->is_auto_closed)
                        <div class="w-12 h-12 rounded-xl border border-dashed border-rose-300 dark:border-rose-700 bg-rose-50 dark:bg-rose-950/40 flex flex-col items-center justify-center text-rose-500 shrink-0"
                            title="Auto-Close (tidak ada foto pulang)">
                            <span class="material-symbols-outlined text-sm">warning</span>
                            <span class="text-[8px] font-bold">Auto</span>
                        </div>
                        @elseif($row->is_active_session)
                        <div class="w-12 h-12 rounded-xl border border-dashed border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 flex flex-col items-center justify-center text-amber-600 shrink-0"
                            title="Belum absen pulang">
                            <span class="material-symbols-outlined text-sm">schedule</span>
                            <span class="text-[8px] font-bold">Aktif</span>
                        </div>
                        @else
                        <div class="w-12 h-12 rounded-xl border border-dashed border-slate-300 dark:border-slate-600 bg-slate-100/80 dark:bg-slate-800 flex flex-col items-center justify-center text-slate-400 shrink-0"
                            title="{{ $row->out_foto ? 'Foto pulang diarsipkan' : 'Tidak ada foto pulang' }}">
                            <span class="material-symbols-outlined text-sm">{{ $row->out_foto ? 'inventory_2' : 'no_photography' }}</span>
                            <span class="text-[8px] font-bold">{{ $row->out_foto ? 'Arsip' : 'Pulang' }}</span>
                        </div>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 text-right text-[10px] text-slate-500 dark:text-slate-400">
                        <p class="truncate"><strong>M:</strong> {{ $row->ket_masuk }}</p>
                        <p class="truncate"><strong>P:</strong> {{ $row->ket_keluar }}</p>
                    </div>
                </div>
                @endif

                <div class="flex items-center justify-end gap-2 pt-1">
                    <a href="{{ route($routePrefix . 'absensi.show', $row->daily_id) }}"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-emerald-200 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 text-xs font-bold hover:bg-emerald-100 transition">
                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                        Detail
                    </a>
                    <button type="button"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/50 text-red-600 dark:text-red-300 text-xs font-bold hover:bg-red-100 transition cursor-pointer"
                        data-id="{{ $row->daily_id }}"
                        data-sessions="{{ $row->session_count }}"
                        data-name="{{ $row->nama_karyawan }}"
                        data-date="{{ $row->tanggal_absen }}"
                        onclick="confirmDelete(this)">
                        <span class="material-symbols-outlined text-[15px]">delete</span>
                        {{ $row->is_multi_session_day ? 'Hapus Hari (' . $row->session_count . ' Sesi)' : 'Hapus' }}
                    </button>
                </div>
            </div>
            @empty
            <div class="py-10 text-center text-gray-400 dark:text-slate-500">
                <span class="material-symbols-outlined text-4xl block mb-2">inbox</span>
                <p class="text-xs font-semibold">Tidak ada data absensi</p>
            </div>
            @endforelse
        </div>

        {{-- DESKTOP TABLE (>= 768px) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left">
                <thead>
                    <tr class="bg-emerald-800 text-white">
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden sm:table-cell">#</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden xl:table-cell">NIP</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">
                            <a href="{{ $urlSortNama }}"
                                class="inline-flex items-center gap-1 hover:text-emerald-200 transition">
                                Nama
                                @if($currentSortBy == 'nama')
                                <span class="material-symbols-outlined text-sm">
                                    {{ $currentSortOrder == 'asc' ? 'arrow_upward' : 'arrow_downward' }}
                                </span>
                                @else
                                <span class="material-symbols-outlined text-sm opacity-60">unfold_more</span>
                                @endif
                            </a>
                        </th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden lg:table-cell">Cabang / Shift</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">
                            <a href="{{ $urlSortTanggal }}"
                                class="inline-flex items-center gap-1 hover:text-emerald-200 transition">
                                Tanggal
                                @if($currentSortBy == 'created_at')
                                <span class="material-symbols-outlined text-sm">
                                    {{ $currentSortOrder == 'asc' ? 'arrow_upward' : 'arrow_downward' }}
                                </span>
                                @else
                                <span class="material-symbols-outlined text-sm opacity-60">unfold_more</span>
                                @endif
                            </a>
                        </th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider text-center">Sesi</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">Masuk</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">Pulang</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">Durasi</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider text-center">Foto</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">Status</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @forelse($sessionRows ?? [] as $index => $row)
                    <tr
                        class="{{ $row->is_full_day_time_off ? 'bg-amber-50/40 dark:bg-amber-950/15 hover:bg-amber-50/80' : ($row->is_auto_closed ? 'bg-rose-50/25 dark:bg-rose-950/15 hover:bg-rose-50/50' : 'hover:bg-emerald-50/30 dark:hover:bg-slate-800/70') }} {{ ($row->is_multi_session_day && ($row->sesi_ke ?? 1) > 1) ? 'border-l-2 border-l-emerald-500/70' : '' }} transition-colors">
                        <td class="py-3 px-3 text-gray-500 dark:text-slate-400 hidden sm:table-cell">{{ $index + 1 }}</td>
                        <td class="py-3 px-3 font-medium text-gray-800 dark:text-slate-200 hidden xl:table-cell whitespace-nowrap">{{ $row->nip }}</td>
                        <td class="py-3 px-3">
                            <div class="font-bold text-gray-800 dark:text-slate-100 max-w-[170px] lg:max-w-[220px] truncate"
                                title="{{ $row->nama_karyawan }}">
                                {{ $row->nama_karyawan }}
                            </div>
                            <div class="text-[11px] text-gray-500 dark:text-slate-400 truncate max-w-[170px] lg:max-w-[220px]"
                                title="{{ $row->jabatan }} ({{ $row->nip }})">
                                <span class="xl:hidden">{{ $row->nip }} &bull; </span>{{ $row->jabatan }}
                            </div>
                        </td>
                        <td class="py-3 px-3 text-gray-600 dark:text-slate-300 hidden lg:table-cell">
                            <div class="text-xs font-medium truncate max-w-[140px]" title="{{ $row->cabang_name }}">
                                {{ $row->cabang_name }}
                            </div>
                            <span
                                class="mt-0.5 inline-block px-2 py-0.5 {{ $row->has_shift ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 border-emerald-200/70 dark:border-emerald-800' : 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border-sky-200/70 dark:border-sky-800' }} text-[10px] font-semibold rounded-md border whitespace-nowrap">
                                {{ $row->has_shift ? $row->shift_name : 'Jadwal Fleksibel' }}
                            </span>
                        </td>
                        <td class="py-3 px-3 text-gray-700 dark:text-slate-200 whitespace-nowrap">
                            <div class="font-medium">{{ $row->tanggal_absen }}</div>
                            @if($row->is_cross_day)
                            <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/60 text-indigo-800 dark:text-indigo-200 text-[9.5px] font-extrabold">Lintas Hari</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center whitespace-nowrap">
                            @if($row->sesi_ke !== null)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-700 text-white text-[10.5px] font-extrabold">
                                Sesi {{ $row->sesi_ke }}
                            </span>
                            @if($row->is_multi_session_day)
                            <span class="block mt-0.5 text-[9.5px] font-bold text-sky-700 dark:text-sky-300">
                                {{ $row->session_count }} Sesi
                            </span>
                            @endif
                            @else
                            <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-emerald-700 dark:text-emerald-400 font-semibold whitespace-nowrap">{{ $row->waktu_masuk }}</td>
                        <td class="py-3 px-3 font-medium whitespace-nowrap {{ $row->is_active_session ? 'text-amber-700 dark:text-amber-400 font-bold' : ($row->is_auto_closed ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-gray-700 dark:text-slate-200') }}">
                            {{ $row->waktu_keluar }}
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            <div class="font-bold text-gray-800 dark:text-slate-100">{{ $row->durasi_sesi }}</div>
                            @if($row->is_multi_session_day)
                            <div class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 mt-0.5">
                                Total Hari: {{ $row->total_durasi_hari }}
                            </div>
                            @endif
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            @if(!$row->is_full_day_time_off && $row->sesi_ke !== null)
                            <div class="flex items-center justify-center gap-1.5">
                                {{-- Foto Masuk --}}
                                @if($row->in_foto_exists && $row->in_foto_url)
                                <button type="button"
                                    onclick="openRekapPhotoModal('{{ $row->in_foto_url }}', '{{ addslashes('Foto Masuk • ' . $row->nama_karyawan . ' (Sesi ' . $row->sesi_ke . ' • ' . $row->waktu_masuk . ')') }}')"
                                    class="relative w-10 h-10 rounded-lg overflow-hidden border border-emerald-300 dark:border-emerald-700 shadow-2xs hover:ring-2 hover:ring-emerald-500 transition cursor-pointer shrink-0"
                                    title="Lihat Foto Masuk (Sesi {{ $row->sesi_ke }})">
                                    <img src="{{ $row->in_foto_url }}" alt="Foto Masuk Sesi {{ $row->sesi_ke }}" loading="lazy"
                                        class="w-full h-full object-cover">
                                    <span class="absolute bottom-0 inset-x-0 bg-emerald-900/75 text-white text-[8px] font-bold text-center leading-tight">M</span>
                                </button>
                                @else
                                <span
                                    class="w-10 h-10 rounded-lg border border-dashed border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-800 flex flex-col items-center justify-center text-gray-400 shrink-0"
                                    title="{{ $row->in_foto ? 'Foto masuk diarsipkan' : 'Tidak ada foto masuk' }}">
                                    <span class="material-symbols-outlined text-[14px]">{{ $row->in_foto ? 'inventory_2' : 'no_photography' }}</span>
                                    <span class="text-[7.5px] font-bold">M</span>
                                </span>
                                @endif

                                {{-- Foto Pulang --}}
                                @if(!$row->is_active_session && !$row->is_auto_closed && $row->out_foto_exists && $row->out_foto_url)
                                <button type="button"
                                    onclick="openRekapPhotoModal('{{ $row->out_foto_url }}', '{{ addslashes('Foto Pulang • ' . $row->nama_karyawan . ' (Sesi ' . $row->sesi_ke . ' • ' . $row->waktu_keluar . ')') }}')"
                                    class="relative w-10 h-10 rounded-lg overflow-hidden border border-orange-300 dark:border-orange-700 shadow-2xs hover:ring-2 hover:ring-orange-500 transition cursor-pointer shrink-0"
                                    title="Lihat Foto Pulang (Sesi {{ $row->sesi_ke }})">
                                    <img src="{{ $row->out_foto_url }}" alt="Foto Pulang Sesi {{ $row->sesi_ke }}" loading="lazy"
                                        class="w-full h-full object-cover">
                                    <span class="absolute bottom-0 inset-x-0 bg-orange-800/75 text-white text-[8px] font-bold text-center leading-tight">P</span>
                                </button>
                                @elseif($row->is_auto_closed)
                                <span
                                    class="w-10 h-10 rounded-lg border border-dashed border-rose-300 dark:border-rose-700 bg-rose-50 dark:bg-rose-950/40 flex flex-col items-center justify-center text-rose-500 shrink-0"
                                    title="Auto-Close (tidak ada foto pulang)">
                                    <span class="material-symbols-outlined text-[14px]">warning</span>
                                    <span class="text-[7.5px] font-bold">Auto</span>
                                </span>
                                @elseif($row->is_active_session)
                                <span
                                    class="w-10 h-10 rounded-lg border border-dashed border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 flex flex-col items-center justify-center text-amber-600 shrink-0"
                                    title="Belum absen pulang">
                                    <span class="material-symbols-outlined text-[14px]">schedule</span>
                                    <span class="text-[7.5px] font-bold">Aktif</span>
                                </span>
                                @else
                                <span
                                    class="w-10 h-10 rounded-lg border border-dashed border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-800 flex flex-col items-center justify-center text-gray-400 shrink-0"
                                    title="{{ $row->out_foto ? 'Foto pulang diarsipkan' : 'Tidak ada foto pulang' }}">
                                    <span class="material-symbols-outlined text-[14px]">{{ $row->out_foto ? 'inventory_2' : 'no_photography' }}</span>
                                    <span class="text-[7.5px] font-bold">P</span>
                                </span>
                                @endif
                            </div>
                            @else
                            <div class="text-center text-xs text-gray-400">-</div>
                            @endif
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            @if($row->status_tipe === 'time_off' || $row->status_tipe === 'izin')
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold rounded-md border border-amber-200 dark:border-amber-700">
                                <span class="material-symbols-outlined text-xs">
                                    {{ $row->status_tipe === 'time_off' ? 'event_busy' : 'schedule' }}
                                </span>
                                {{ $row->status_ringkas }}
                            </span>
                            @elseif($row->status_tipe === 'sedang_bekerja')
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold rounded-md border border-amber-200 dark:border-amber-700">
                                Sedang Bekerja
                            </span>
                            @elseif($row->status_tipe === 'auto_close')
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[10px] font-bold rounded-md border border-rose-200 dark:border-rose-700">
                                Auto-Close
                            </span>
                            @elseif($row->status_tipe === 'terlambat')
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[10px] font-bold rounded-md">
                                {{ $row->status_ringkas }}
                            </span>
                            @elseif($row->status_tipe === 'pulang_cepat')
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold rounded-md">
                                {{ $row->status_ringkas }}
                            </span>
                            @elseif($row->status_tipe === 'tepat_waktu')
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[10px] font-bold rounded-md">
                                {{ $row->status_ringkas }}
                            </span>
                            @else
                            <span class="text-xs text-gray-400">{{ $row->status_ringkas }}</span>
                            @endif

                            @if($row->is_out_of_radius)
                            <div class="mt-1">
                                @if($row->approval_status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold rounded-md border border-amber-200 dark:border-amber-700">
                                    Menunggu ACC Luar Radius
                                </span>
                                @elseif($row->approval_status === 'rejected')
                                <span class="inline-flex items-center px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[10px] font-bold rounded-md border border-rose-200 dark:border-rose-700"
                                    title="{{ $row->rejection_reason }}">
                                    Luar Radius Ditolak
                                </span>
                                @else
                                <span class="inline-flex items-center px-2 py-0.5 bg-teal-50 dark:bg-teal-900/40 text-teal-700 dark:text-teal-200 text-[10px] font-bold rounded-md border border-teal-200 dark:border-teal-700">
                                    Luar Radius Disetujui
                                </span>
                                @endif
                            </div>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route($routePrefix . 'absensi.show', $row->daily_id) }}"
                                    class="p-1.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 hover:border-emerald-300 text-emerald-700 dark:text-emerald-400 transition"
                                    title="Detail Absensi">
                                    <span class="material-symbols-outlined text-base block">visibility</span>
                                </a>
                                <button type="button"
                                    class="p-1.5 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/40 hover:bg-red-100 text-red-600 dark:text-red-300 transition cursor-pointer"
                                    title="{{ $row->is_multi_session_day ? 'Hapus seluruh data hari ini (' . $row->session_count . ' sesi)' : 'Hapus' }}"
                                    data-id="{{ $row->daily_id }}"
                                    data-sessions="{{ $row->session_count }}"
                                    data-name="{{ $row->nama_karyawan }}"
                                    data-date="{{ $row->tanggal_absen }}"
                                    onclick="confirmDelete(this)">
                                    <span class="material-symbols-outlined text-base block">delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="py-10 text-center text-gray-400">
                            <span class="material-symbols-outlined text-4xl block mb-2">inbox</span>
                            Tidak ada data absensi
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Single hidden delete forms (dibagikan oleh Mobile Card & Desktop Table tanpa duplikasi ID) --}}
        <div class="hidden" aria-hidden="true">
            @foreach($absensis as $absensi)
            <form id="delete-form-{{ $absensi->id }}"
                action="{{ route($routePrefix . 'absensi.destroy', $absensi->id) }}" method="POST">
                @csrf
                @method('DELETE')
            </form>
            @endforeach
        </div>

        @if($absensis->hasPages())
        <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50/40">
            {{ $absensis->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>

{{-- Modal Export Excel --}}
<div id="exportModal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 hidden">
    <div class="bg-white rounded-3xl p-5 sm:p-6 lg:p-8 max-w-2xl w-full mx-4 shadow-2xl border border-emerald-100 transform transition-colors duration-200 scale-95 opacity-0 max-h-[90vh] overflow-y-auto"
        id="exportModalContent">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-6">
            <div>
                <h2 class="text-lg sm:text-xl font-black text-gray-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-700">table_view</span>
                    Export Excel Rekap Absensi
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Pilih rentang tanggal, divisi, kolom, dan opsi proteksi file.
                </p>
            </div>
            <button type="button" onclick="closeExportModal()"
                class="p-2 rounded-xl hover:bg-gray-100 text-gray-500 transition cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form action="{{ route($routePrefix . 'absensi.export') }}" method="POST" id="exportForm">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Dari
                        Tanggal</label>
                    <input type="date" name="from_date" value="{{ request('from', $from) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Sampai
                        Tanggal</label>
                    <input type="date" name="to_date" value="{{ request('to', $to) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Jenis</label>
                    <select name="jenis" id="exportJenis"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white focus:border-emerald-500 focus:outline-none">
                        <option value="all" {{ request('jenis', $jenis ?? 'all' )==='all' ? 'selected' : '' }}>Semua
                            Data</option>
                        <option value="hadir" {{ request('jenis', $jenis ?? 'all' )==='hadir' ? 'selected' : '' }}>Hadir
                            (Absen)</option>
                        <option value="time_off" {{ request('jenis', $jenis ?? 'all' )==='time_off' ? 'selected' : ''
                            }}>Time Off (Cuti/Izin)</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-700">Divisi (Bisa
                            Beberapa)</span>
                        <div class="flex items-center gap-2 text-xs">
                            <button type="button" onclick="toggleAllDivisions(true)"
                                class="text-emerald-700 hover:underline font-bold cursor-pointer">Pilih Semua</button>
                            <span class="text-gray-300">|</span>
                            <button type="button" onclick="toggleAllDivisions(false)"
                                class="text-gray-500 hover:underline font-semibold cursor-pointer">Reset</button>
                        </div>
                    </div>
                    <div
                        class="border border-gray-200 rounded-xl p-2.5 bg-gray-50/80 max-h-28 overflow-y-auto space-y-1.5">
                        @forelse($divisions ?? [] as $div)
                        <div
                            class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 hover:text-emerald-700 select-none">
                            <input type="checkbox" id="export_div_{{ $div->id }}" name="divisions[]"
                                value="{{ $div->id }}"
                                class="export-division-checkbox w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600 cursor-pointer shrink-0">
                            <label for="export_div_{{ $div->id }}" class="cursor-pointer flex-1">{{ $div->name
                                }}</label>
                        </div>
                        @empty
                        <p class="text-xs text-gray-400">Data divisi tidak tersedia.</p>
                        @endforelse
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1">Jika tidak dicentang, semua divisi akan diexport.</p>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Pilih Kolom yang
                    Diexport</label>
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 bg-gray-50/80 p-4 rounded-xl border border-gray-200 max-h-60 overflow-y-auto">
                    @php
                    $availableColumns = [
                    'nip' => 'NIP',
                    'nama' => 'Nama Karyawan',
                    'jabatan' => 'Jabatan',
                    'divisi' => 'Divisi',
                    'cabang' => 'Cabang',
                    'shift' => 'Shift Kerja',
                    'tanggal' => 'Tanggal Absen',
                    'jumlah_sesi' => 'Jumlah Sesi',
                    'waktu_masuk' => 'Waktu Masuk',
                    'is_terlambat' => 'Keterlambatan',
                    'waktu_keluar' => 'Waktu Pulang',
                    'is_pulang_cepat' => 'Pulang Cepat',
                    'foto_masuk' => 'Foto Masuk',
                    'foto_keluar' => 'Foto Pulang',
                    'durasi' => 'Durasi Kerja',
                    'rincian_sesi' => 'Rincian Sesi',
                    'keterangan_masuk' => 'Keterangan Masuk',
                    'keterangan_keluar' => 'Keterangan Pulang',
                    'nama_jalan_masuk' => 'Alamat Masuk',
                    'nama_jalan_keluar' => 'Alamat Pulang',
                    'status' => 'Status',
                    'approve_by' => 'Di Approve Oleh',
                    ];
                    $defaultColumns = [
                    'nip', 'nama', 'jabatan', 'divisi', 'cabang', 'shift', 'tanggal', 'jumlah_sesi',
                    'waktu_masuk', 'is_terlambat', 'waktu_keluar', 'is_pulang_cepat',
                    'durasi', 'rincian_sesi', 'keterangan_masuk', 'keterangan_keluar', 'nama_jalan_masuk',
                    'nama_jalan_keluar', 'status',
                    ];
                    @endphp
                    @foreach($availableColumns as $key => $label)
                    <label
                        class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 hover:text-emerald-700 cursor-pointer">
                        <input type="checkbox" name="columns[]" value="{{ $key }}" {{ in_array($key, $defaultColumns)
                            ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                        {{ $label }}
                    </label>
                    @endforeach
                </div>
                <p class="text-xs text-emerald-700 mt-2 font-semibold">
                    Format 2 Sheet Otomatis: Sheet 1 "Data Absensi" (1 baris per sesi lengkap dengan Durasi Sesi, Total Hari, Auto-Close, &amp; Link Foto) + Sheet 2 "Rekap Harian" (ringkasan 1 baris/karyawan/hari).
                </p>
                <p class="text-xs text-gray-500 mt-1">
                    Kolom Foto akan otomatis di-resize jadi thumbnail. Kolom Alamat bisa diklik langsung ke Google Maps.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <label class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="protect_sheet" value="1" checked
                        class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                    Proteksi Sheet (Read-Only)
                </label>
                <label class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="protect_structure" value="1" checked
                        class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                    Proteksi Struktur
                </label>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-100">
                <button type="submit" id="btnDownloadExcel"
                    class="flex-1 px-6 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-base">file_download</span>
                    Download Excel
                </button>
                <button type="button" onclick="closeExportModal()"
                    class="flex-1 sm:flex-none px-6 py-3 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200 transition cursor-pointer">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
    const sessionSuccess = document.getElementById('session-success')?.value;
    const sessionError = document.getElementById('session-error')?.value;

    function confirmDelete(element) {
        const id = element.getAttribute('data-id');
        const sessions = parseInt(element.getAttribute('data-sessions') || '0', 10);
        const empName = element.getAttribute('data-name') || 'karyawan ini';
        const tanggal = element.getAttribute('data-date') || '';

        const warningText = sessions > 1
            ? `Baris ini termasuk dalam data harian milik ${empName} (${tanggal}) yang memiliki ${sessions} sesi. Menghapus data ini akan menghapus SELURUH ${sessions} sesi pada tanggal tersebut secara permanen!`
            : `Data absensi milik ${empName} (${tanggal}) akan dihapus permanen!`;

        Swal.fire({
            title: sessions > 1 ? `Hapus Seluruh ${sessions} Sesi Hari Ini?` : 'Yakin ingin menghapus?',
            text: warningText,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: sessions > 1 ? `Ya, hapus ${sessions} sesi!` : 'Ya, hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`delete-form-${id}`).submit();
            }
        });
    }

    function openRekapPhotoModal(url, caption) {
        const modal = document.getElementById('rekapPhotoModal');
        const img = document.getElementById('rekapPhotoModalImg');
        const title = document.getElementById('rekapPhotoModalTitle');
        const link = document.getElementById('rekapPhotoModalLink');
        if (!modal || !img) return;
        img.src = url;
        if (title) title.textContent = caption || 'Foto Absensi';
        if (link) link.href = url;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function closeRekapPhotoModal() {
        const modal = document.getElementById('rekapPhotoModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeRekapPhotoModal();
    });

    if (sessionSuccess) {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: sessionSuccess,
            timer: 4000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end',
            background: '#ecfdf5',
            color: '#065f46',
            iconColor: '#059669'
        });
    }

    if (sessionError) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: sessionError,
            timer: 4000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end',
            background: '#fef2f2',
            color: '#991b1b',
            iconColor: '#ef4444'
        });
    }

    function toggleAllDivisions(checked) {
        document.querySelectorAll('.export-division-checkbox').forEach(cb => {
            cb.checked = checked;
        });
    }

    function openExportModal() {
        const modal = document.getElementById('exportModal');
        const content = document.getElementById('exportModalContent');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 50);
    }

    function closeExportModal() {
        const modal = document.getElementById('exportModal');
        const content = document.getElementById('exportModalContent');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    document.getElementById('exportModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeExportModal();
        }
    });

    document.getElementById('exportForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'Sedang Memproses...',
            html: 'Mohon tunggu, file Excel sedang dibuat.<br><small class="text-slate-500">Jika menyertakan foto, proses akan memakan waktu lebih lama.</small>',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const btn = document.getElementById('btnDownloadExcel');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">refresh</span> Memproses...';
        btn.classList.add('opacity-70', 'cursor-not-allowed');

        try {
            const formData = new FormData(this);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || formData.get('_token');

            const response = await fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            if (response.redirected) {
                throw new Error('Tidak ada data untuk diexport. Coba ubah filter tanggal, jenis, atau divisi.');
            }

            if (!response.ok) {
                throw new Error('Export gagal. Status: ' + response.status);
            }

            const disposition = response.headers.get('content-disposition') || '';
            let filename = 'Absensi_Harian_' + new Date().toISOString().slice(0, 10) + '.xlsx';
            const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
            if (match && match[1]) {
                filename = match[1].replace(/['"]/g, '').trim();
            }

            const blob = await response.blob();

            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);

            setTimeout(() => window.URL.revokeObjectURL(url), 1000);

            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'File Excel sudah di-download.',
                timer: 2500,
                showConfirmButton: false,
                toast: true,
                position: 'top-end',
                background: '#ecfdf5',
                color: '#065f46',
                iconColor: '#059669'
            });

            setTimeout(() => closeExportModal(), 500);

        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Export Gagal',
                text: error.message || 'Terjadi kesalahan saat export.',
                confirmButtonColor: '#dc2626',
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');
        }
    });

    function openImportModal() {
        const modal = document.getElementById('importFingerSpotModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeImportModal() {
        const modal = document.getElementById('importFingerSpotModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }
</script>
@endpush

{{-- LIGHTBOX PREVIEW FOTO REKAP --}}
<div id="rekapPhotoModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 p-4"
    onclick="closeRekapPhotoModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-700"
        onclick="event.stopPropagation()">
        <div class="px-4 py-3 bg-emerald-900 text-white flex items-center justify-between gap-3">
            <h3 id="rekapPhotoModalTitle" class="text-xs sm:text-sm font-bold truncate">Foto Absensi</h3>
            <div class="flex items-center gap-2 shrink-0">
                <a id="rekapPhotoModalLink" href="#" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-white/25">
                    <span class="material-symbols-outlined text-xs">open_in_new</span>
                    Tab Baru
                </a>
                <button type="button" onclick="closeRekapPhotoModal()"
                    class="text-white/80 hover:text-white cursor-pointer" aria-label="Tutup">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>
        <div class="p-3 bg-slate-100 dark:bg-slate-950 flex justify-center items-center">
            <img id="rekapPhotoModalImg" src="" alt="Preview Foto Absensi"
                class="max-h-[75vh] w-auto rounded-xl object-contain">
        </div>
    </div>
</div>

{{-- MODAL IMPORT FINGER SPOT --}}
@if(\Illuminate\Support\Facades\Route::has($routePrefix . 'absensi.import-fingerspot'))
<div id="importFingerSpotModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-800 to-teal-700 px-6 py-4 flex items-center justify-between text-white">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined">fingerprint</span>
                <h3 class="text-base font-bold">Import Excel Mesin Finger Spot</h3>
            </div>
            <button type="button" onclick="closeImportModal()" class="text-white/80 hover:text-white cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form action="{{ route($routePrefix . 'absensi.import-fingerspot') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf

            <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-3.5 text-xs text-emerald-800 space-y-1.5">
                <p class="font-bold">Format yang didukung otomatis:</p>
                <ul class="list-disc pl-4 space-y-0.5 text-emerald-700">
                    <li><strong>Rekap Harian</strong>: kolom <code>PIN/NIP</code>, <code>Tanggal</code>, <code>Jam Masuk</code>, <code>Jam Pulang</code>.</li>
                    <li><strong>Raw Scan Log</strong>: kolom <code>PIN/NIP</code>, <code>Tanggal</code>, <code>Jam</code> (atau <code>Waktu Scan</code>), opsional <code>Status (In/Out)</code>.</li>
                    <li>Pencocokan otomatis via <strong>Finger ID</strong> dengan fallback ke <strong>NIP</strong>, mendukung shift malam, debounce 5 menit, dan aman dari duplikasi upload ulang.</li>
                </ul>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                    Pilih File Excel (.xlsx / .xls / .csv) <span class="text-rose-500">*</span>
                </label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required
                    class="block w-full text-sm text-gray-700 border border-gray-200 rounded-xl cursor-pointer bg-gray-50 p-2.5 focus:outline-none focus:border-emerald-500">
                <p class="text-[11px] text-gray-400 mt-1">Ukuran maksimal file 10 MB.</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 pt-2 border-t border-gray-100">
                @if(\Illuminate\Support\Facades\Route::has($routePrefix . 'absensi.template-fingerspot'))
                <a href="{{ route($routePrefix . 'absensi.template-fingerspot') }}"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-100 transition">
                    <span class="material-symbols-outlined text-sm">download</span>
                    Download Template .xlsx
                </a>
                @endif

                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="closeImportModal()"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800 transition cursor-pointer shadow-sm">
                        <span class="material-symbols-outlined text-sm">upload</span>
                        Mulai Import
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
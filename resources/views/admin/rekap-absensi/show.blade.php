@extends('layouts.app')

@section('title', 'Detail Absensi')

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

$sessions = is_array($absensi->sessions ?? null) ? $absensi->sessions : [];
$sessionCount = count($sessions);
$hasShift = (bool) ($absensi->has_shift ?? ($absensi->user?->employe?->shift !== null));
$shiftDisplay = $hasShift ? ($absensi->shift_name ?: '-') : 'Jadwal Fleksibel (Tanpa Shift)';
@endphp

@section('content')
<div class="w-full space-y-5">

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . 'absensi.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white hover:bg-white/25 transition"
                    title="Kembali ke rekap absensi">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            {{ $absensi->is_full_day_time_off ? 'Detail Time Off (Cuti / Izin)' : 'Detail Absensi' }}
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50">
                            {{ $absensi->is_full_day_time_off ? 'TIME OFF PENUH' : ($sessionCount > 0 ? $sessionCount . ' SESI' : 'REKAP KEHADIRAN') }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Informasi lengkap kehadiran <strong class="text-white font-semibold">{{ $absensi->nama_karyawan }}</strong>
                        &bull; {{ $absensi->tanggal_absen }}
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'absensi.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Absensi
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        {{-- Sidebar Profil & Ringkasan --}}
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-gray-200/80 dark:border-slate-700">
                <div class="text-center">
                    <div
                        class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-emerald-700 to-teal-600 flex items-center justify-center shadow-md">
                        <span class="text-white text-3xl font-black">
                            {{ strtoupper(substr($absensi->nama_karyawan, 0, 1)) }}
                        </span>
                    </div>
                    <h2 class="text-lg font-extrabold text-gray-800 dark:text-slate-100 mt-4">{{ $absensi->nama_karyawan }}</h2>
                    <p class="text-xs font-semibold text-gray-600 dark:text-slate-300 mt-0.5">{{ $absensi->jabatan }}</p>
                    <p class="text-xs text-gray-400 mt-1">NIP: {{ $absensi->nip }}</p>
                </div>

                <div class="mt-5 space-y-2 text-xs sm:text-sm">
                    <div class="flex justify-between gap-2 py-2 border-b border-gray-100 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-slate-400">Divisi</span>
                        <span class="font-semibold text-gray-800 dark:text-slate-100 text-right">{{ $absensi->divisi_name }}</span>
                    </div>
                    <div class="flex justify-between gap-2 py-2 border-b border-gray-100 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-slate-400">Cabang</span>
                        <span class="font-semibold text-gray-800 dark:text-slate-100 text-right">{{ $absensi->cabang_name }}</span>
                    </div>
                    <div class="flex justify-between gap-2 items-center py-2 border-b border-gray-100 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-slate-400 shrink-0">Shift Kerja</span>
                        <span
                            class="font-bold {{ $hasShift ? 'text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800' : 'text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/50 border-sky-200 dark:border-sky-800' }} border px-2.5 py-0.5 rounded-lg text-xs text-right">
                            {{ $shiftDisplay }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2 py-2 border-b border-gray-100 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-slate-400">Zona Waktu</span>
                        <span class="font-semibold text-gray-800 dark:text-slate-100">{{ $absensi->user?->employe?->cabang?->timezone ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2 py-2 border-b border-gray-100 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-slate-400">Tanggal Kerja</span>
                        <span class="font-semibold text-gray-800 dark:text-slate-100">{{ $absensi->tanggal_absen }}</span>
                    </div>
                    @if(!$absensi->is_full_day_time_off)
                    <div class="flex justify-between gap-2 py-2 border-b border-gray-100 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-slate-400">Jumlah Sesi</span>
                        <span class="font-bold text-sky-700 dark:text-sky-300">{{ $sessionCount }} Sesi</span>
                    </div>
                    @endif
                    <div class="flex justify-between gap-2 py-2">
                        <span class="text-gray-500 dark:text-slate-400">Total Durasi Hari</span>
                        <span class="font-extrabold text-emerald-700 dark:text-emerald-400">{{ $absensi->durasi_kerja }}</span>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-gray-100 dark:border-slate-700">
                    <a href="{{ route($routePrefix . 'absensi.index') }}"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 font-bold rounded-xl hover:bg-gray-200 dark:hover:bg-slate-600 transition text-sm">
                        <span class="material-symbols-outlined text-base">arrow_back</span>
                        Kembali ke Rekap
                    </a>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan Harian + Rincian Per Sesi --}}
        <div class="lg:col-span-2 space-y-6">

            @if($absensi->is_full_day_time_off)
            {{-- Kartu Khusus Cuti / Izin Penuh --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-amber-200 dark:border-amber-800/60">
                <h3 class="text-base font-extrabold text-gray-800 dark:text-slate-100 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-amber-600">event_busy</span>
                    Informasi Time Off (Cuti / Izin Penuh)
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-amber-50/80 dark:bg-amber-950/30 rounded-xl border border-amber-200/80 dark:border-amber-800/60">
                        <p class="text-xs text-gray-500 dark:text-slate-400 font-semibold">Jenis Time Off</p>
                        <p class="text-sm font-extrabold text-amber-800 dark:text-amber-200 mt-1">{{ $absensi->time_off_label ?? 'Time Off' }}</p>
                    </div>
                    <div class="p-4 bg-gray-50 dark:bg-slate-900/60 rounded-xl border border-gray-200/70 dark:border-slate-700">
                        <p class="text-xs text-gray-500 dark:text-slate-400 font-semibold">Disetujui Oleh</p>
                        <p class="text-sm font-bold text-gray-800 dark:text-slate-100 mt-1">{{ $absensi->approved_by_name ?? '-' }}</p>
                        <span
                            class="inline-block mt-1.5 px-2.5 py-0.5 bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[11px] font-bold rounded-md">
                            Disetujui
                        </span>
                    </div>
                    @if($absensi->time_off_periode)
                    <div class="p-4 bg-gray-50 dark:bg-slate-900/60 rounded-xl border border-gray-200/70 dark:border-slate-700 md:col-span-2">
                        <p class="text-xs text-gray-500 dark:text-slate-400 font-semibold">Periode Tanggal</p>
                        <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 mt-1">{{ $absensi->time_off_periode }}</p>
                    </div>
                    @endif
                    <div class="p-4 bg-gray-50 dark:bg-slate-900/60 rounded-xl border border-gray-200/70 dark:border-slate-700 md:col-span-2">
                        <p class="text-xs text-gray-500 dark:text-slate-400 font-semibold">Penjelasan / Alasan Pengajuan</p>
                        <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 mt-1">{{ $absensi->time_off_note ?? $absensi->ket_masuk }}</p>
                    </div>
                </div>
            </div>
            @else
            @if($absensi->is_partial_izin)
            <div
                class="bg-amber-50/80 dark:bg-amber-950/30 rounded-2xl p-4 lg:p-5 border border-amber-200 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-2xs">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                        {{ $absensi->time_off_label ?? 'Izin' }} (Disetujui oleh {{ $absensi->approved_by_name ?? '-' }})
                    </p>
                    <p class="text-sm text-gray-700 dark:text-slate-200 mt-0.5">{{ $absensi->time_off_note ?? '-' }}</p>
                </div>
                @if($absensi->time_off_periode)
                <span
                    class="text-xs font-bold text-amber-900 dark:text-amber-200 bg-amber-100 dark:bg-amber-900/50 border border-amber-200 dark:border-amber-700 px-3 py-1 rounded-lg w-max">
                    {{ $absensi->time_off_periode }}
                </span>
                @endif
            </div>
            @endif

            {{-- RINGKASAN HARI KERJA (TANPA FOTO DUPLIKAT) --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm border border-gray-200/80 dark:border-slate-700 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-extrabold text-gray-800 dark:text-slate-100 flex items-center gap-2">
                        <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400">summarize</span>
                        Ringkasan Hari Kerja
                    </h3>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($absensi->is_cross_day ?? false)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-200 text-[11px] font-bold">
                            Lintas Hari
                        </span>
                        @endif
                        @if($absensi->is_active_session ?? false)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[11px] font-bold">
                            Sedang Bekerja
                        </span>
                        @elseif($absensi->is_keluar_auto_closed ?? false)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[11px] font-bold">
                            {{ $absensi->waktu_keluar }}
                        </span>
                        @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[11px] font-bold">
                            Selesai
                        </span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-slate-900/70 border border-emerald-100 dark:border-slate-700">
                        <p class="text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Durasi Bersih</p>
                        <p class="text-lg font-black text-emerald-700 dark:text-emerald-400 mt-1">{{ $absensi->durasi_kerja }}</p>
                        <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5">Akumulasi {{ $sessionCount }} sesi</p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-slate-900/70 border border-gray-200/70 dark:border-slate-700">
                        <p class="text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Ketepatan Shift</p>
                        @if($hasShift)
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @if($absensi->status_terlambat !== 'Tepat Waktu' && $absensi->status_terlambat !== '-')
                            <span class="px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[11px] font-bold rounded-md">
                                {{ $absensi->status_terlambat }}
                            </span>
                            @else
                            <span class="px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[11px] font-bold rounded-md">
                                Tepat Waktu
                            </span>
                            @endif

                            @if($absensi->status_pulang_cepat !== 'Normal' && $absensi->status_pulang_cepat !== '-')
                            <span class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[11px] font-bold rounded-md">
                                {{ $absensi->status_pulang_cepat }}
                            </span>
                            @endif
                        </div>
                        @else
                        <p class="text-xs font-bold text-sky-700 dark:text-sky-300 mt-1.5">Jadwal Fleksibel (Tanpa Shift)</p>
                        <p class="text-[10.5px] text-gray-400 mt-0.5">Tidak menghitung terlambat / pulang cepat</p>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-slate-900/70 border border-gray-200/70 dark:border-slate-700">
                        <p class="text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Approval Harian</p>
                        <div class="mt-1.5">
                            @if($absensi->is_out_of_radius)
                                @if($absensi->approval_status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[11px] font-bold rounded-md">
                                    Menunggu ACC Luar Radius
                                </span>
                                @elseif($absensi->approval_status === 'rejected')
                                <span class="inline-flex items-center px-2 py-0.5 bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 text-[11px] font-bold rounded-md">
                                    Luar Radius Ditolak
                                </span>
                                @if($absensi->rejection_reason)
                                <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-1">{{ $absensi->rejection_reason }}</p>
                                @endif
                                @else
                                <span class="inline-flex items-center px-2 py-0.5 bg-teal-100 dark:bg-teal-900/50 text-teal-800 dark:text-teal-200 text-[11px] font-bold rounded-md">
                                    Luar Radius Disetujui
                                </span>
                                @endif
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[11px] font-bold rounded-md">
                                Dalam Radius / Disetujui
                            </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- RINCIAN SESI ABSENSI (2 KOLOM MASUK & PULANG + FOTO PER SESI) --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm border border-gray-200/80 dark:border-slate-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-extrabold text-gray-800 dark:text-slate-100 flex items-center gap-2">
                        <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400">view_timeline</span>
                        Rincian Sesi Absensi
                    </h3>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sky-100 dark:bg-sky-900/50 text-sky-800 dark:text-sky-200 text-xs font-extrabold">
                        {{ $sessionCount }} Sesi
                    </span>
                </div>

                @if($sessionCount > 0)
                <div class="space-y-4">
                    @foreach($sessions as $sesi)
                    @php
                        $inAddr = ($sesi['in_address'] ?? null) ?: ($sesi['in_location_name'] ?? null);
                        $outAddr = ($sesi['out_address'] ?? null) ?: ($sesi['out_location_name'] ?? null);
                    @endphp
                    <div
                        class="rounded-2xl border p-4 sm:p-5 space-y-4 {{ $sesi['is_auto_closed'] ? 'border-rose-200 dark:border-rose-800/70 bg-rose-50/30 dark:bg-rose-950/15' : ($sesi['is_active'] ? 'border-amber-200 dark:border-amber-800/70 bg-amber-50/30 dark:bg-amber-950/15' : 'border-gray-200/90 dark:border-slate-700 bg-gray-50/50 dark:bg-slate-900/40') }}">
                        {{-- Header Sesi --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-200/70 dark:border-slate-700">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-700 text-white text-xs font-extrabold">
                                    Sesi {{ $sesi['sesi_ke'] }}
                                </span>
                                @if(!empty($sesi['is_cross_day']))
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-200 font-bold text-[11px]">
                                    <span class="material-symbols-outlined text-xs">dark_mode</span>
                                    Lintas Hari (+1 Hari)
                                </span>
                                @endif
                                @if($sesi['is_auto_closed'])
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 font-bold text-[11px]">
                                    <span class="material-symbols-outlined text-xs">warning</span>
                                    Auto-Close (Lupa Pulang)
                                </span>
                                @elseif($sesi['is_active'])
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 font-bold text-[11px]">
                                    Sedang Bekerja
                                </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if($sesi['is_out_of_radius'])
                                    @php
                                        $sesiAcc = $sesi['approval_status'] ?? 'pending';
                                    @endphp
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $sesiAcc === 'approved' ? 'bg-teal-50 dark:bg-teal-900/40 border-teal-200 dark:border-teal-700 text-teal-700 dark:text-teal-200' : ($sesiAcc === 'rejected' ? 'bg-rose-50 dark:bg-rose-900/40 border-rose-200 dark:border-rose-700 text-rose-700 dark:text-rose-200' : 'bg-amber-50 dark:bg-amber-900/40 border-amber-200 dark:border-amber-700 text-amber-800 dark:text-amber-200') }}">
                                        Luar Radius &bull; {{ $sesiAcc === 'approved' ? 'Disetujui' : ($sesiAcc === 'rejected' ? 'Ditolak' : 'Menunggu ACC') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-teal-50 dark:bg-teal-900/40 border border-teal-200 dark:border-teal-700 text-teal-700 dark:text-teal-200 font-bold text-[11px]">
                                        Dalam Radius
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 font-extrabold text-xs">
                                    <span class="material-symbols-outlined text-xs">timer</span>
                                    {{ $sesi['duration_formatted'] }}
                                </span>
                            </div>
                        </div>

                        {{-- Grid 2 Kolom: Absen Masuk & Absen Pulang --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- KOLOM MASUK --}}
                            <div class="rounded-xl border border-emerald-200/70 dark:border-slate-700 bg-white dark:bg-slate-800 p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2 border-b border-emerald-100 dark:border-slate-700 pb-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 dark:text-emerald-400">
                                        <span class="material-symbols-outlined text-base">login</span>
                                        Absen Masuk
                                    </span>
                                    @if($sesi['in_distance_meters'] !== null)
                                    <span class="text-[10.5px] font-bold {{ $sesi['in_is_out_of_radius'] ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ number_format($sesi['in_distance_meters']) }} m
                                    </span>
                                    @endif
                                </div>

                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400">Jam Masuk</p>
                                    <p class="text-lg font-black text-emerald-700 dark:text-emerald-400 mt-0.5">{{ $sesi['jam_masuk'] }}</p>
                                </div>

                                {{-- Foto Masuk Sesi --}}
                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5">Foto Masuk</p>
                                    @if(!empty($sesi['in_foto_exists']) && !empty($sesi['in_foto_url']))
                                    <button type="button"
                                        onclick="openDetailPhotoModal('{{ $sesi['in_foto_url'] }}', '{{ addslashes('Foto Masuk Sesi ' . $sesi['sesi_ke'] . ' • ' . $sesi['jam_masuk']) }}')"
                                        class="block w-full rounded-xl overflow-hidden border border-emerald-200 dark:border-slate-600 hover:ring-2 hover:ring-emerald-500 transition cursor-pointer group relative">
                                        <img src="{{ $sesi['in_foto_url'] }}" alt="Foto Masuk Sesi {{ $sesi['sesi_ke'] }}"
                                            class="w-full h-44 object-cover">
                                        <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-lg bg-black/65 text-white px-2 py-1 text-[10px] font-bold">
                                            <span class="material-symbols-outlined text-xs">zoom_in</span> Perbesar
                                        </span>
                                    </button>
                                    @elseif(!empty($sesi['in_foto']))
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-900/60 border border-dashed border-slate-300 dark:border-slate-600 text-slate-500 dark:text-slate-400 h-28">
                                        <span class="material-symbols-outlined text-xl">inventory_2</span>
                                        <span class="text-[11px] font-semibold">Foto masuk diarsipkan</span>
                                    </div>
                                    @else
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-dashed border-slate-200 dark:border-slate-700 text-slate-400 h-24">
                                        <span class="material-symbols-outlined text-xl">no_photography</span>
                                        <span class="text-[11px] font-semibold">Tidak ada foto masuk</span>
                                    </div>
                                    @endif
                                </div>

                                <div class="space-y-1.5 text-xs">
                                    <div>
                                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400">Keterangan Masuk</p>
                                        <p class="text-gray-700 dark:text-slate-200 font-medium mt-0.5 break-words">{{ $sesi['in_desc'] ?: '-' }}</p>
                                    </div>
                                    <div class="pt-1">
                                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400">Alamat Lokasi</p>
                                        <p class="text-gray-700 dark:text-slate-200 font-medium mt-0.5 leading-relaxed">{{ $inAddr ?: 'Tidak ada lokasi' }}</p>
                                        @if(!empty($sesi['in_maps_url']))
                                        <a href="{{ $sesi['in_maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                            class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                                            <span class="material-symbols-outlined text-sm">map</span>
                                            Lihat di Google Maps
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- KOLOM PULANG --}}
                            <div class="rounded-xl border border-orange-200/70 dark:border-slate-700 bg-white dark:bg-slate-800 p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2 border-b border-orange-100 dark:border-slate-700 pb-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-extrabold {{ $sesi['is_auto_closed'] ? 'text-rose-600 dark:text-rose-400' : 'text-orange-600 dark:text-orange-400' }}">
                                        <span class="material-symbols-outlined text-base">logout</span>
                                        Absen Pulang
                                    </span>
                                    @if(!$sesi['is_auto_closed'] && !$sesi['is_active'] && $sesi['out_distance_meters'] !== null)
                                    <span class="text-[10.5px] font-bold {{ $sesi['out_is_out_of_radius'] ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ number_format($sesi['out_distance_meters']) }} m
                                    </span>
                                    @endif
                                </div>

                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400">Jam Pulang</p>
                                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                        <p class="text-lg font-black {{ $sesi['is_auto_closed'] ? 'text-rose-600 dark:text-rose-400' : ($sesi['is_active'] ? 'text-amber-600 dark:text-amber-400' : 'text-orange-600 dark:text-orange-400') }}">
                                            {{ $sesi['jam_keluar'] }}
                                        </p>
                                        @if(!empty($sesi['is_cross_day']))
                                        <span class="px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-200 text-[10px] font-extrabold">
                                            +1 Hari
                                        </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Foto Pulang Sesi --}}
                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5">Foto Pulang</p>
                                    @if($sesi['is_auto_closed'])
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-dashed border-rose-300 dark:border-rose-800 text-rose-600 dark:text-rose-300 h-28 px-3 text-center">
                                        <span class="material-symbols-outlined text-xl">warning</span>
                                        <span class="text-[11px] font-bold">Auto-Close (Tidak Ada Foto Pulang)</span>
                                        <span class="text-[10px] opacity-85">Sesi ditutup otomatis oleh sistem &bull; Durasi 00:00:00</span>
                                    </div>
                                    @elseif($sesi['is_active'])
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-dashed border-amber-300 dark:border-amber-800 text-amber-700 dark:text-amber-300 h-28 px-3 text-center">
                                        <span class="material-symbols-outlined text-xl">schedule</span>
                                        <span class="text-[11px] font-bold">Sesi Sedang Berlangsung</span>
                                        <span class="text-[10px] opacity-85">Karyawan belum melakukan absen pulang</span>
                                    </div>
                                    @elseif(!empty($sesi['out_foto_exists']) && !empty($sesi['out_foto_url']))
                                    <button type="button"
                                        onclick="openDetailPhotoModal('{{ $sesi['out_foto_url'] }}', '{{ addslashes('Foto Pulang Sesi ' . $sesi['sesi_ke'] . ' • ' . $sesi['jam_keluar']) }}')"
                                        class="block w-full rounded-xl overflow-hidden border border-orange-200 dark:border-slate-600 hover:ring-2 hover:ring-orange-500 transition cursor-pointer group relative">
                                        <img src="{{ $sesi['out_foto_url'] }}" alt="Foto Pulang Sesi {{ $sesi['sesi_ke'] }}"
                                            class="w-full h-44 object-cover">
                                        <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-lg bg-black/65 text-white px-2 py-1 text-[10px] font-bold">
                                            <span class="material-symbols-outlined text-xs">zoom_in</span> Perbesar
                                        </span>
                                    </button>
                                    @elseif(!empty($sesi['out_foto']))
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-900/60 border border-dashed border-slate-300 dark:border-slate-600 text-slate-500 dark:text-slate-400 h-28">
                                        <span class="material-symbols-outlined text-xl">inventory_2</span>
                                        <span class="text-[11px] font-semibold">Foto pulang diarsipkan</span>
                                    </div>
                                    @else
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-dashed border-slate-200 dark:border-slate-700 text-slate-400 h-24">
                                        <span class="material-symbols-outlined text-xl">no_photography</span>
                                        <span class="text-[11px] font-semibold">Tidak ada foto pulang</span>
                                    </div>
                                    @endif
                                </div>

                                <div class="space-y-1.5 text-xs">
                                    <div>
                                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400">Keterangan Pulang</p>
                                        <p class="text-gray-700 dark:text-slate-200 font-medium mt-0.5 break-words">
                                            {{ $sesi['is_active'] ? '-' : ($sesi['out_desc'] ?: ($sesi['is_auto_closed'] ? 'Auto-Close (Lupa Absen Pulang)' : '-')) }}
                                        </p>
                                    </div>
                                    @if(!$sesi['is_active'] && !$sesi['is_auto_closed'])
                                    <div class="pt-1">
                                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-gray-400">Alamat Lokasi</p>
                                        <p class="text-gray-700 dark:text-slate-200 font-medium mt-0.5 leading-relaxed">{{ $outAddr ?: 'Tidak ada lokasi' }}</p>
                                        @if(!empty($sesi['out_maps_url']))
                                        <a href="{{ $sesi['out_maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                            class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-orange-600 dark:text-orange-400 hover:underline">
                                            <span class="material-symbols-outlined text-sm">map</span>
                                            Lihat di Google Maps
                                        </a>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="py-8 text-center text-gray-400 text-xs">
                    Belum ada catatan sesi masuk/pulang pada tanggal ini.
                </div>
                @endif
            </div>
            @endif

        </div>
    </div>
</div>

{{-- LIGHTBOX PREVIEW FOTO --}}
<div id="detailPhotoModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/80 p-4"
    onclick="closeDetailPhotoModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-700"
        onclick="event.stopPropagation()">
        <div class="px-4 py-3 bg-emerald-900 text-white flex items-center justify-between gap-3">
            <h3 id="detailPhotoModalTitle" class="text-xs sm:text-sm font-bold truncate">Foto Absensi</h3>
            <div class="flex items-center gap-2 shrink-0">
                <a id="detailPhotoModalLink" href="#" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-white/25">
                    <span class="material-symbols-outlined text-xs">open_in_new</span>
                    Tab Baru
                </a>
                <button type="button" onclick="closeDetailPhotoModal()"
                    class="text-white/80 hover:text-white cursor-pointer" aria-label="Tutup">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>
        <div class="p-3 bg-slate-100 dark:bg-slate-950 flex justify-center items-center">
            <img id="detailPhotoModalImg" src="" alt="Preview Foto Absensi"
                class="max-h-[75vh] w-auto rounded-xl object-contain">
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openDetailPhotoModal(url, caption) {
        const modal = document.getElementById('detailPhotoModal');
        const img = document.getElementById('detailPhotoModalImg');
        const title = document.getElementById('detailPhotoModalTitle');
        const link = document.getElementById('detailPhotoModalLink');
        if (!modal || !img) return;
        img.src = url;
        if (title) title.textContent = caption || 'Foto Absensi';
        if (link) link.href = url;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function closeDetailPhotoModal() {
        const modal = document.getElementById('detailPhotoModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDetailPhotoModal();
    });
</script>
@endpush
@endsection

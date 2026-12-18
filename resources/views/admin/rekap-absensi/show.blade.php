@extends('layouts.app')

@section('title', 'Detail Absensi')

@php
$roleId = auth()->user()->id_roles;
if ($roleId == 1) {
$routePrefix = 'superadmin.';
} elseif ($roleId == 3) {
$routePrefix = 'management.';
} else {
$routePrefix = 'admin.';
}
@endphp

@section('content')
<div class="w-full space-y-5">

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . 'absensi.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke rekap absensi">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            {{ $absensi->is_full_day_time_off ? 'Detail Time Off (Cuti / Izin)' : 'Detail Absensi' }}
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            {{ $absensi->is_full_day_time_off ? 'TIME OFF PENUH' : 'REKAP KEHADIRAN' }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Informasi lengkap kehadiran <strong class="text-white font-semibold">{{ $absensi->nama_karyawan
                            }}</strong>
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
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200/80">
                <div class="text-center">
                    <div
                        class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-emerald-700 to-teal-600 flex items-center justify-center shadow-md">
                        <span class="text-white text-3xl font-black">
                            {{ strtoupper(substr($absensi->nama_karyawan, 0, 1)) }}
                        </span>
                    </div>
                    <h2 class="text-lg font-extrabold text-gray-800 mt-4">{{ $absensi->nama_karyawan }}</h2>
                    <p class="text-xs font-semibold text-gray-600 mt-0.5">{{ $absensi->jabatan }}</p>
                    <p class="text-xs text-gray-400 mt-1">NIP: {{ $absensi->nip }}</p>
                </div>

                <div class="mt-5 space-y-2 text-xs sm:text-sm">
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <span class="text-gray-500">Divisi</span>
                        <span class="font-semibold text-gray-800">{{ $absensi->divisi_name }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <span class="text-gray-500">Cabang</span>
                        <span class="font-semibold text-gray-800">{{ $absensi->cabang_name }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <span class="text-gray-500">Shift Kerja</span>
                        <span
                            class="font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-lg text-xs">
                            {{ $absensi->shift_name }}
                        </span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <span class="text-gray-500">Zona Waktu</span>
                        <span class="font-semibold text-gray-800">{{ $absensi->user?->employe?->cabang?->timezone ?? '-'
                            }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <span class="text-gray-500">Tanggal</span>
                        <span class="font-semibold text-gray-800">{{ $absensi->tanggal_absen }}</span>
                    </div>
                    <div class="flex justify-between py-2">
                        <span class="text-gray-500">Durasi Kerja</span>
                        <span class="font-bold text-emerald-800">{{ $absensi->durasi_kerja }}</span>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-gray-100">
                    <a href="{{ route($routePrefix . 'absensi.index') }}"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200 transition text-sm">
                        <span class="material-symbols-outlined text-base">arrow_back</span>
                        Kembali ke Rekap
                    </a>
                </div>
            </div>
        </div>

        {{-- Detail Kehadiran / Time Off --}}
        <div class="lg:col-span-2 space-y-6">

            @if($absensi->is_full_day_time_off)
            {{-- Kartu Khusus Cuti / Izin Penuh --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-amber-200">
                <h3 class="text-base font-extrabold text-gray-800 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-amber-600">event_busy</span>
                    Informasi Time Off (Cuti / Izin Penuh)
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-amber-50/80 rounded-xl border border-amber-200/80">
                        <p class="text-xs text-gray-500 font-semibold">Jenis Time Off</p>
                        <p class="text-sm font-extrabold text-amber-800 mt-1">{{ $absensi->time_off_label ?? 'Time Off'
                            }}</p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200/70">
                        <p class="text-xs text-gray-500 font-semibold">Disetujui Oleh</p>
                        <p class="text-sm font-bold text-gray-800 mt-1">{{ $absensi->approved_by_name ?? '-' }}</p>
                        <span
                            class="inline-block mt-1.5 px-2.5 py-0.5 bg-emerald-100 text-emerald-800 text-[11px] font-bold rounded-md">
                            Disetujui
                        </span>
                    </div>
                    @if($absensi->time_off_periode)
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200/70 md:col-span-2">
                        <p class="text-xs text-gray-500 font-semibold">Periode Tanggal</p>
                        <p class="text-sm font-semibold text-gray-800 mt-1">{{ $absensi->time_off_periode }}</p>
                    </div>
                    @endif
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200/70 md:col-span-2">
                        <p class="text-xs text-gray-500 font-semibold">Penjelasan / Alasan Pengajuan</p>
                        <p class="text-sm font-semibold text-gray-800 mt-1">{{ $absensi->time_off_note ??
                            $absensi->ket_masuk }}</p>
                    </div>
                </div>
            </div>
            @else
            @if($absensi->is_partial_izin)
            <div
                class="bg-amber-50/80 rounded-2xl p-4 lg:p-5 border border-amber-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-2xs">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-amber-800">
                        {{ $absensi->time_off_label ?? 'Izin' }} (Disetujui oleh {{ $absensi->approved_by_name ?? '-'
                        }})
                    </p>
                    <p class="text-sm text-gray-700 mt-0.5">{{ $absensi->time_off_note ?? '-' }}</p>
                </div>
                @if($absensi->time_off_periode)
                <span
                    class="text-xs font-bold text-amber-900 bg-amber-100 border border-amber-200 px-3 py-1 rounded-lg w-max">
                    {{ $absensi->time_off_periode }}
                </span>
                @endif
            </div>
            @endif

            {{-- Waktu Masuk --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200/80">
                <h3 class="text-base font-extrabold text-gray-800 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-600">login</span>
                    Waktu Masuk
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70">
                        <p class="text-xs text-gray-500 font-semibold">Jam Masuk</p>
                        <div class="flex flex-col gap-2 mt-1.5">
                            <p class="text-sm font-bold text-gray-800">{{ $absensi->waktu_masuk }}</p>
                            @if($absensi->waktu_masuk !== 'Belum absen masuk' && $absensi->waktu_masuk !== 'Belum Absen
                            Masuk')
                            @if($absensi->status_terlambat !== 'Tepat Waktu' && $absensi->status_terlambat !== '-')
                            <span class="px-2.5 py-1 bg-rose-100 text-rose-700 text-[11px] font-bold rounded-md w-max">
                                {{ $absensi->status_terlambat }}
                            </span>
                            @else
                            <span
                                class="px-2.5 py-1 bg-emerald-100 text-emerald-800 text-[11px] font-bold rounded-md w-max">
                                Tepat Waktu
                            </span>
                            @endif
                            @endif
                        </div>
                    </div>
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70">
                        <p class="text-xs text-gray-500 font-semibold">Keterangan</p>
                        <p class="text-sm font-semibold text-gray-800 mt-1.5">{{ $absensi->ket_masuk ?: '-' }}</p>
                    </div>
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70 md:col-span-2">
                        <p class="text-xs text-gray-500 font-semibold">Lokasi</p>
                        <div class="flex flex-col gap-1.5 mt-1.5">
                            @if($absensi->alamat_masuk)
                            <p class="text-sm font-semibold text-gray-800">{{ $absensi->alamat_masuk }}</p>
                            @endif
                            @if($absensi->lokasi_masuk)
                            <a href="{{ $absensi->lokasi_masuk }}" target="_blank" rel="noopener noreferrer"
                                class="text-sm font-bold text-emerald-700 hover:underline inline-flex items-center gap-1 w-max">
                                <span class="material-symbols-outlined text-base">map</span>
                                Lihat di Maps
                            </a>
                            @elseif(!$absensi->alamat_masuk)
                            <p class="text-sm text-gray-400">Tidak ada lokasi</p>
                            @endif
                        </div>
                    </div>
                    @if($absensi->foto_masuk)
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70 md:col-span-2">
                        <p class="text-xs text-gray-500 font-semibold">Foto Absen Masuk</p>
                        <div class="mt-2.5">
                            <img src="{{ $absensi->foto_masuk }}" alt="Foto Masuk"
                                class="w-48 h-48 object-cover rounded-xl border border-gray-200 shadow-2xs">
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Waktu Pulang --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200/80">
                <h3 class="text-base font-extrabold text-gray-800 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-rose-600">logout</span>
                    Waktu Pulang
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70">
                        <p class="text-xs text-gray-500 font-semibold">Jam Pulang</p>
                        <div class="flex flex-col gap-2 mt-1.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <p class="text-sm font-bold {{ ($absensi->is_active_session ?? false) ? 'text-amber-700' : (($absensi->is_keluar_auto_closed ?? false) ? 'text-rose-600' : 'text-gray-800') }}">{{ $absensi->waktu_keluar }}</p>
                                @if($absensi->is_cross_day ?? false)
                                <span class="px-2 py-0.5 bg-indigo-100 text-indigo-800 text-[10px] font-bold rounded-md">Lintas Hari</span>
                                @endif
                            </div>
                            @if($absensi->status_pulang_cepat !== 'Normal' && $absensi->status_pulang_cepat !== '-')
                            <span
                                class="px-2.5 py-1 bg-amber-100 text-amber-800 text-[11px] font-bold rounded-md w-max">
                                {{ $absensi->status_pulang_cepat }}
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70">
                        <p class="text-xs text-gray-500 font-semibold">Keterangan</p>
                        <p class="text-sm font-semibold text-gray-800 mt-1.5">{{ $absensi->ket_keluar ?: '-' }}</p>
                    </div>
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70 md:col-span-2">
                        <p class="text-xs text-gray-500 font-semibold">Lokasi</p>
                        <div class="flex flex-col gap-1.5 mt-1.5">
                            @if($absensi->alamat_keluar)
                            <p class="text-sm font-semibold text-gray-800">{{ $absensi->alamat_keluar }}</p>
                            @endif
                            @if($absensi->lokasi_keluar)
                            <a href="{{ $absensi->lokasi_keluar }}" target="_blank" rel="noopener noreferrer"
                                class="text-sm font-bold text-emerald-700 hover:underline inline-flex items-center gap-1 w-max">
                                <span class="material-symbols-outlined text-base">map</span>
                                Lihat di Maps
                            </a>
                            @elseif(!$absensi->alamat_keluar)
                            <p class="text-sm text-gray-400">Tidak ada lokasi</p>
                            @endif
                        </div>
                    </div>
                    @if($absensi->foto_keluar)
                    <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-200/70 md:col-span-2">
                        <p class="text-xs text-gray-500 font-semibold">Foto Absen Pulang</p>
                        <div class="mt-2.5">
                            <img src="{{ $absensi->foto_keluar }}" alt="Foto Pulang"
                                class="w-48 h-48 object-cover rounded-xl border border-gray-200 shadow-2xs">
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Rincian Seluruh Sesi (Multi-Sesi & Auto-Close) --}}
            @if(!empty($absensi->sessions) && count($absensi->sessions) > 0)
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200/80">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-extrabold text-gray-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-emerald-700">view_timeline</span>
                        Rincian Sesi Absensi
                    </h3>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-xs font-extrabold">
                        {{ count($absensi->sessions) }} Sesi
                    </span>
                </div>
                <div class="space-y-3">
                    @foreach($absensi->sessions as $sesi)
                    <div class="p-4 rounded-xl border {{ $sesi['is_auto_closed'] ? 'border-rose-200 bg-rose-50/40' : ($sesi['is_active'] ? 'border-amber-200 bg-amber-50/40' : 'border-gray-200/80 bg-gray-50/60') }} text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-700 text-white font-bold">Sesi {{ $sesi['sesi_ke'] }}</span>
                                <span class="font-bold text-gray-800">Masuk {{ $sesi['jam_masuk'] }} – Pulang {{ $sesi['jam_keluar'] }}</span>
                                @if(!empty($sesi['is_cross_day']))
                                <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-bold text-[10px]">Lintas Hari</span>
                                @endif
                                @if($sesi['is_auto_closed'])
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px]">Auto-Close (Lupa Pulang)</span>
                                @elseif($sesi['is_active'])
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">Sedang Bekerja</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @if($sesi['is_out_of_radius'])
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 font-bold text-[10px]">Luar Radius</span>
                                @else
                                <span class="px-2 py-0.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 font-bold text-[10px]">Dalam Radius</span>
                                @endif
                                <span class="font-extrabold text-emerald-700">{{ $sesi['duration_formatted'] }}</span>
                            </div>
                        </div>
                        @if($sesi['in_desc'] || $sesi['out_desc'])
                        <div class="text-gray-600 space-y-0.5">
                            @if($sesi['in_desc'])<p><strong>Ket. Masuk:</strong> {{ $sesi['in_desc'] }}</p>@endif
                            @if($sesi['out_desc'])<p><strong>Ket. Pulang:</strong> {{ $sesi['out_desc'] }}</p>@endif
                        </div>
                        @endif
                        <div class="flex flex-wrap items-center gap-3">
                            @if($sesi['in_maps_url'])
                            <a href="{{ $sesi['in_maps_url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-emerald-700 hover:underline inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">map</span> Maps Masuk
                            </a>
                            @endif
                            @if($sesi['out_maps_url'])
                            <a href="{{ $sesi['out_maps_url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-teal-700 hover:underline inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">map</span> Maps Pulang
                            </a>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
            @endif

        </div>
    </div>
</div>
@endsection
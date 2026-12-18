@extends('layouts.app')

@section('title', 'Detail Approval Absensi Luar Radius')

@php
$tanggalFormatted = \Illuminate\Support\Carbon::parse($daily->tanggal)->locale('id')->translatedFormat('l, d F Y');
$tanggalShort = \Illuminate\Support\Carbon::parse($daily->tanggal)->locale('id')->translatedFormat('d M Y');
$empName = $daily->user?->name ?? '-';
$empNip = $daily->user?->nip ?? '-';
$pendingOorCount = collect($sessions)->filter(fn ($s) => !empty($s['is_out_of_radius']) && ($s['approval_status'] ?? 'pending') === 'pending')->count();
@endphp

@section('content')
<div class="w-full space-y-5">
    {{-- HERO BANNER --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-5 sm:p-6 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . 'out-of-radius-approval.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white hover:bg-white/25 transition-colors"
                    title="Kembali ke daftar approval">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Detail Approval Luar Radius</h1>
                        <span class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50">
                            {{ count($sessions) }} Sesi
                        </span>
                        @if($daily->approval_status === 'pending')
                        <span class="rounded-full bg-amber-400/25 border border-amber-200/40 px-3 py-0.5 text-[11px] font-bold uppercase text-amber-100">
                            Menunggu ACC
                        </span>
                        @elseif($daily->approval_status === 'approved')
                        <span class="rounded-full bg-emerald-400/25 border border-emerald-200/40 px-3 py-0.5 text-[11px] font-bold uppercase text-emerald-50">
                            Disetujui
                        </span>
                        @elseif($daily->approval_status === 'rejected')
                        <span class="rounded-full bg-rose-400/30 border border-rose-200/40 px-3 py-0.5 text-[11px] font-bold uppercase text-rose-100">
                            Ditolak
                        </span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        <strong class="text-white">{{ $empName }}</strong>
                        ({{ $empNip }}) &bull; {{ $tanggalFormatted }}
                    </p>
                </div>
            </div>

            @if($daily->approval_status === 'pending')
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button"
                    data-url="{{ route($routePrefix . 'out-of-radius-approval.approve', $daily->id) }}"
                    data-title="{{ count($sessions) > 1 ? 'Setujui Semua Sesi Luar Radius' : 'Setujui Absensi Luar Radius' }}"
                    data-scope="{{ count($sessions) > 1 ? 'Seluruh Sesi (' . max(1, $pendingOorCount) . ' Sesi Menunggu ACC)' : 'Sesi Hari Ini' }}"
                    data-name="{{ $empName }}"
                    data-date="{{ $tanggalShort }}"
                    data-desc="{{ count($sessions) > 1 ? 'Seluruh sesi luar radius yang menunggu persetujuan pada tanggal ini akan ditandai Disetujui dan dihitung sah pada rekap kehadiran.' : 'Absensi luar radius pada tanggal ini akan ditandai Disetujui dan dihitung sah pada rekap kehadiran.' }}"
                    data-btn="Ya, Setujui {{ count($sessions) > 1 ? 'Semua' : '' }}"
                    onclick="openApproveModal(this)"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-xs font-extrabold text-emerald-800 shadow-sm hover:bg-emerald-50 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    {{ count($sessions) > 1 ? 'Setujui Semua Sesi' : 'Setujui' }}
                </button>
                <button type="button"
                    data-url="{{ route($routePrefix . 'out-of-radius-approval.reject', $daily->id) }}"
                    data-title="{{ count($sessions) > 1 ? 'Tolak Semua Sesi Luar Radius' : 'Tolak Absensi Luar Radius' }}"
                    data-scope="{{ count($sessions) > 1 ? 'Seluruh Sesi Luar Radius' : 'Sesi Hari Ini' }}"
                    data-name="{{ $empName }}"
                    data-date="{{ $tanggalShort }}"
                    data-desc="Seluruh sesi luar radius pada tanggal ini akan ditandai Ditolak dan tidak dihitung sebagai kehadiran sah."
                    data-btn="Ya, Tolak {{ count($sessions) > 1 ? 'Semua' : '' }}"
                    onclick="openRejectModal(this)"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 border border-rose-400/40 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm hover:bg-rose-700 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-base">cancel</span>
                    {{ count($sessions) > 1 ? 'Tolak Semua' : 'Tolak' }}
                </button>
            </div>
            @endif
        </div>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-3 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm text-emerald-800 dark:text-emerald-200 font-medium flex items-center gap-2.5">
        <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 text-[18px] shrink-0">check_circle</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer" aria-label="Tutup">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif
    @if($errors->any())
    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 px-3 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm text-rose-800 dark:text-rose-200 flex items-center gap-2.5">
        <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 text-[18px] shrink-0">error</span>
        <span class="flex-1 min-w-0 leading-snug">{{ $errors->first() }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer" aria-label="Tutup">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    {{-- RINGKASAN KARYAWAN & HARIAN --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Divisi &amp; Cabang</p>
            <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-1">{{ $daily->user?->employe?->division?->name ?? '-' }}</p>
            <p class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold mt-0.5">{{ $daily->user?->employe?->cabang?->name ?? '-' }} (Maks {{ $maxRadius }}m)</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Sesi Hari Ini</p>
            <p class="text-xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ count($sessions) }} Sesi</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ collect($sessions)->where('is_out_of_radius', true)->count() }} sesi di luar radius</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akumulasi Durasi Kerja</p>
            <p class="text-xl font-black text-emerald-700 dark:text-emerald-400 mt-1">{{ $daily->work_time ?? ($daily->status ? 'Sedang Bekerja' : '00:00:00') }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Status: {{ $daily->status ? 'Sesi Aktif' : 'Selesai' }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Persetujuan</p>
            <div class="mt-1.5">
                @if($daily->approval_status === 'pending')
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 px-2.5 py-0.5 text-xs font-extrabold">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu ACC
                </span>
                @elseif($daily->approval_status === 'approved')
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 px-2.5 py-0.5 text-xs font-extrabold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Disetujui
                </span>
                @else
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 dark:bg-rose-900/50 text-rose-800 dark:text-rose-200 px-2.5 py-0.5 text-xs font-extrabold">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Ditolak
                </span>
                @endif
            </div>
            @if($daily->approvedBy)
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Oleh: {{ $daily->approvedBy->name }}</p>
            @endif
            @if($daily->rejection_reason)
            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-semibold">Alasan: {{ $daily->rejection_reason }}</p>
            @endif
        </div>
    </div>

    {{-- RINCIAN LOG SELURUH SESI MASUK & KELUAR --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400">view_timeline</span>
                <h2 class="text-sm font-extrabold text-slate-800 dark:text-slate-100">Rincian Log Sesi Masuk &amp; Keluar ({{ count($sessions) }} Sesi)</h2>
            </div>
            <span class="text-xs text-slate-500 dark:text-slate-400">Zona Waktu: {{ $timezone }}</span>
        </div>

        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($sessions as $sesi)
            @php
                $inAddr = ($sesi['in_address'] ?? null) ?: ($sesi['in_location_name'] ?? null);
                $outAddr = ($sesi['out_address'] ?? null) ?: ($sesi['out_location_name'] ?? null);
            @endphp
            <div class="p-4 sm:p-5 space-y-3.5 {{ $sesi['is_out_of_radius'] ? 'bg-amber-50/25 dark:bg-amber-950/10' : '' }}">
                {{-- Header Baris Sesi + Tombol Aksi Per-Sesi --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-700 text-white text-xs font-extrabold shadow-2xs">
                            Sesi {{ $sesi['sesi_ke'] }}
                        </span>
                        @if($sesi['is_auto_closed'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-900/50 text-rose-800 dark:text-rose-200 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-[13px]">warning</span>
                            Auto-Close (Lupa Pulang)
                        </span>
                        @elseif($sesi['is_active'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[11px] font-bold">
                            Sedang Bekerja
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-[13px]">timer</span>
                            Selesai ({{ $sesi['duration_formatted'] }})
                        </span>
                        @endif

                        @if($sesi['is_out_of_radius'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 dark:bg-rose-900/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-[13px]">wrong_location</span>
                            Luar Radius
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-teal-50 dark:bg-teal-900/40 border border-teal-200 dark:border-teal-800 text-teal-700 dark:text-teal-200 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-[13px]">where_to_vote</span>
                            Dalam Radius
                        </span>
                        @endif

                        @if($sesi['is_cross_day'])
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-200 text-[10.5px] font-bold">Lintas Hari (+1 Hari)</span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($sesi['approval_status'] === 'pending')
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-100/90 dark:bg-amber-900/40 border border-amber-200 dark:border-amber-700 text-amber-800 dark:text-amber-200 text-[11px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Menunggu ACC
                        </span>
                        @if($sesi['is_out_of_radius'])
                        <button type="button"
                            data-url="{{ route($routePrefix . 'out-of-radius-approval.session.approve', ['id' => $daily->id, 'inId' => $sesi['in_id']]) }}"
                            data-title="Setujui Sesi {{ $sesi['sesi_ke'] }}"
                            data-scope="Sesi {{ $sesi['sesi_ke'] }} ({{ $sesi['jam_masuk'] }} – {{ $sesi['jam_keluar'] }})"
                            data-name="{{ $empName }}"
                            data-date="{{ $tanggalShort }}"
                            data-desc="Sesi {{ $sesi['sesi_ke'] }} ini akan disetujui secara individu. Status persetujuan harian akan direkalkulasi otomatis berdasarkan seluruh sesi hari ini."
                            data-btn="Ya, Setujui Sesi {{ $sesi['sesi_ke'] }}"
                            onclick="openApproveModal(this)"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 px-3.5 py-1.5 text-xs font-extrabold text-white shadow-2xs transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">check_circle</span>
                            Setujui Sesi {{ $sesi['sesi_ke'] }}
                        </button>
                        <button type="button"
                            data-url="{{ route($routePrefix . 'out-of-radius-approval.session.reject', ['id' => $daily->id, 'inId' => $sesi['in_id']]) }}"
                            data-title="Tolak Sesi {{ $sesi['sesi_ke'] }}"
                            data-scope="Sesi {{ $sesi['sesi_ke'] }} ({{ $sesi['jam_masuk'] }} – {{ $sesi['jam_keluar'] }})"
                            data-name="{{ $empName }}"
                            data-date="{{ $tanggalShort }}"
                            data-desc="Hanya Sesi {{ $sesi['sesi_ke'] }} ini yang akan ditolak. Sesi lain pada tanggal yang sama tidak terpengaruh."
                            data-btn="Ya, Tolak Sesi {{ $sesi['sesi_ke'] }}"
                            onclick="openRejectModal(this)"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white border border-rose-200 dark:border-rose-800 hover:border-rose-600 px-3.5 py-1.5 text-xs font-extrabold transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">cancel</span>
                            Tolak Sesi {{ $sesi['sesi_ke'] }}
                        </button>
                        @endif
                        @elseif($sesi['approval_status'] === 'rejected')
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-100 dark:bg-rose-900/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-xs font-bold">
                            <span class="material-symbols-outlined text-sm">cancel</span> Ditolak
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-100 dark:bg-emerald-900/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold">
                            <span class="material-symbols-outlined text-sm">check_circle</span> Disetujui
                        </span>
                        @endif
                    </div>
                </div>

                {{-- 2 Kolom Masuk & Pulang --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-xs">
                    {{-- MASUK --}}
                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-700">
                            <span class="font-extrabold text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base">login</span> Masuk: {{ $sesi['jam_masuk'] }}
                            </span>
                            @if($sesi['in_is_out_of_radius'])
                            <span class="text-[10.5px] font-bold text-rose-600 dark:text-rose-400">Luar Radius{{ $sesi['in_distance_meters'] !== null ? ' (' . number_format($sesi['in_distance_meters']) . ' m)' : '' }}</span>
                            @else
                            <span class="text-[10.5px] font-bold text-emerald-600 dark:text-emerald-400">Dalam Radius{{ $sesi['in_distance_meters'] !== null ? ' (' . number_format($sesi['in_distance_meters']) . ' m)' : '' }}</span>
                            @endif
                        </div>
                        <div class="flex items-start gap-3">
                            @if(!empty($sesi['in_foto_exists']) && !empty($sesi['in_foto_url']))
                            <button type="button"
                                onclick="openPhotoModal('{{ $sesi['in_foto_url'] }}', '{{ addslashes('Foto Masuk Sesi ' . $sesi['sesi_ke'] . ' • ' . $empName . ' (' . $sesi['jam_masuk'] . ')') }}')"
                                class="w-16 h-16 rounded-xl overflow-hidden border-2 border-emerald-200 dark:border-emerald-700 hover:ring-2 hover:ring-emerald-500 transition shrink-0 cursor-pointer"
                                title="Klik untuk perbesar Foto Masuk">
                                <img src="{{ $sesi['in_foto_url'] }}" alt="Foto Masuk Sesi {{ $sesi['sesi_ke'] }}" loading="lazy"
                                    class="w-full h-full object-cover">
                            </button>
                            @endif
                            <div class="flex-1 min-w-0 space-y-1.5">
                                <p class="text-slate-600 dark:text-slate-300 leading-relaxed"><strong>Lokasi:</strong> {{ $inAddr ?: '-' }}</p>
                                <p class="text-slate-600 dark:text-slate-300 break-words"><strong>Alasan/Ket:</strong> {{ $sesi['in_desc'] ?: '-' }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if(!empty($sesi['in_foto_url']))
                            <button type="button"
                                onclick="openPhotoModal('{{ $sesi['in_foto_url'] }}', '{{ addslashes('Foto Masuk Sesi ' . $sesi['sesi_ke'] . ' • ' . $empName) }}')"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/60 px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
                                <span class="material-symbols-outlined text-xs">photo_camera</span> Lihat Foto
                            </button>
                            @endif
                            @if(!empty($sesi['in_maps_url']))
                            <a href="{{ $sesi['in_maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                                <span class="material-symbols-outlined text-xs">map</span> Google Maps
                            </a>
                            @endif
                        </div>
                    </div>

                    {{-- PULANG --}}
                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-700">
                            <span class="font-extrabold {{ $sesi['is_auto_closed'] ? 'text-rose-600 dark:text-rose-400' : 'text-teal-700 dark:text-teal-400' }} flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base">logout</span>
                                Pulang: {{ $sesi['jam_keluar'] }}
                            </span>
                            @if($sesi['is_auto_closed'])
                            <span class="text-[10.5px] font-bold text-rose-600 dark:text-rose-400">Durasi 00:00:00</span>
                            @elseif($sesi['out_id'])
                                @if($sesi['out_is_out_of_radius'])
                                <span class="text-[10.5px] font-bold text-rose-600 dark:text-rose-400">Luar Radius{{ $sesi['out_distance_meters'] !== null ? ' (' . number_format($sesi['out_distance_meters']) . ' m)' : '' }}</span>
                                @else
                                <span class="text-[10.5px] font-bold text-emerald-600 dark:text-emerald-400">Dalam Radius{{ $sesi['out_distance_meters'] !== null ? ' (' . number_format($sesi['out_distance_meters']) . ' m)' : '' }}</span>
                                @endif
                            @endif
                        </div>
                        @if($sesi['is_auto_closed'])
                        <p class="text-rose-600 dark:text-rose-400 text-[11.5px] leading-relaxed">
                            {{ $sesi['out_desc'] ?: 'Ditutup otomatis oleh sistem (lupa absen pulang).' }} Durasi sesi ini dihitung 0 detik.
                        </p>
                        @elseif($sesi['out_id'])
                        <div class="flex items-start gap-3">
                            @if(!empty($sesi['out_foto_exists']) && !empty($sesi['out_foto_url']))
                            <button type="button"
                                onclick="openPhotoModal('{{ $sesi['out_foto_url'] }}', '{{ addslashes('Foto Pulang Sesi ' . $sesi['sesi_ke'] . ' • ' . $empName . ' (' . $sesi['jam_keluar'] . ')') }}')"
                                class="w-16 h-16 rounded-xl overflow-hidden border-2 border-orange-200 dark:border-orange-700 hover:ring-2 hover:ring-orange-500 transition shrink-0 cursor-pointer"
                                title="Klik untuk perbesar Foto Pulang">
                                <img src="{{ $sesi['out_foto_url'] }}" alt="Foto Pulang Sesi {{ $sesi['sesi_ke'] }}" loading="lazy"
                                    class="w-full h-full object-cover">
                            </button>
                            @endif
                            <div class="flex-1 min-w-0 space-y-1.5">
                                <p class="text-slate-600 dark:text-slate-300 leading-relaxed"><strong>Lokasi:</strong> {{ $outAddr ?: '-' }}</p>
                                <p class="text-slate-600 dark:text-slate-300 break-words"><strong>Alasan/Ket:</strong> {{ $sesi['out_desc'] ?: '-' }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if(!empty($sesi['out_foto_url']))
                            <button type="button"
                                onclick="openPhotoModal('{{ $sesi['out_foto_url'] }}', '{{ addslashes('Foto Pulang Sesi ' . $sesi['sesi_ke'] . ' • ' . $empName) }}')"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/60 px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
                                <span class="material-symbols-outlined text-xs">photo_camera</span> Lihat Foto
                            </button>
                            @endif
                            @if(!empty($sesi['out_maps_url']))
                            <a href="{{ $sesi['out_maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-[11px] font-bold text-teal-700 dark:text-teal-400 hover:underline">
                                <span class="material-symbols-outlined text-xs">map</span> Google Maps
                            </a>
                            @endif
                        </div>
                        @else
                        <p class="text-slate-400 italic">Belum absen pulang (sesi sedang aktif).</p>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-xs">Tidak ada log sesi pada tanggal ini.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- MODAL KONFIRMASI SETUJUI (CUSTOM MODERN) --}}
<div id="approveModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/60 p-4"
    onclick="closeApproveModal()">
    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden"
        onclick="event.stopPropagation()">
        <div class="px-5 py-3.5 border-b border-emerald-100 dark:border-slate-700 bg-emerald-50/70 dark:bg-emerald-950/30 flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                <span class="material-symbols-outlined text-base">verified</span>
                Konfirmasi Persetujuan
            </span>
            <button type="button" onclick="closeApproveModal()"
                class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <form id="approveForm" method="POST" action="">
            @csrf
            <div class="p-5 space-y-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">check_circle</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 id="approveModalTitle" class="text-base font-extrabold text-slate-900 dark:text-slate-100 leading-snug">Setujui Absensi</h3>
                        <p id="approveModalDesc" class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed"></p>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700 p-3 text-xs space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-semibold">Karyawan</span>
                        <span id="approveModalName" class="font-bold text-slate-800 dark:text-slate-100 truncate"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-semibold">Tanggal</span>
                        <span id="approveModalDate" class="font-bold text-slate-700 dark:text-slate-200"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-semibold">Cakupan</span>
                        <span id="approveModalScope" class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 font-bold text-[11px]"></span>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeApproveModal()"
                    class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="approveSubmitBtn"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">check</span>
                    <span id="approveSubmitText">Ya, Setujui</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL KONFIRMASI TOLAK (CUSTOM MODERN) --}}
<div id="rejectModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/60 p-4"
    onclick="closeRejectModal()">
    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden"
        onclick="event.stopPropagation()">
        <div class="px-5 py-3.5 border-b border-rose-100 dark:border-slate-700 bg-rose-50/80 dark:bg-rose-950/30 flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-rose-700 dark:text-rose-300">
                <span class="material-symbols-outlined text-base">gpp_bad</span>
                Konfirmasi Penolakan
            </span>
            <button type="button" onclick="closeRejectModal()"
                class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <form id="rejectForm" method="POST" action="">
            @csrf
            <div class="p-5 space-y-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-rose-100 dark:bg-rose-900/50 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">cancel</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 id="rejectModalTitle" class="text-base font-extrabold text-slate-900 dark:text-slate-100 leading-snug">Tolak Absensi Luar Radius</h3>
                        <p id="rejectModalDesc" class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed"></p>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700 p-3 text-xs space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-semibold">Karyawan</span>
                        <span id="rejectEmployeeName" class="font-bold text-slate-800 dark:text-slate-100 truncate"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-semibold">Tanggal</span>
                        <span id="rejectModalDate" class="font-bold text-slate-700 dark:text-slate-200"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-semibold">Cakupan</span>
                        <span id="rejectModalScope" class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200 font-bold text-[11px]"></span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label for="rejectReasonInput" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                            Alasan Penolakan <span class="text-rose-500">*</span>
                        </label>
                        <span id="rejectCharHint" class="text-[10.5px] font-semibold text-slate-400">Min. 5 karakter</span>
                    </div>
                    <textarea id="rejectReasonInput" name="rejection_reason" rows="3" required minlength="5"
                        placeholder="Tuliskan alasan penolakan yang jelas untuk karyawan..."
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-xs text-slate-800 dark:text-slate-100 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 focus:outline-none"></textarea>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="applyRejectPreset('Tidak ada izin dinas luar / konfirmasi atasan.')"
                            class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-rose-950/50 text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 cursor-pointer">
                            Tanpa izin dinas luar
                        </button>
                        <button type="button" onclick="applyRejectPreset('Titik lokasi GPS tidak sesuai jadwal kerja.')"
                            class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-rose-950/50 text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 cursor-pointer">
                            Lokasi tidak sesuai
                        </button>
                        <button type="button" onclick="applyRejectPreset('Bukti foto selfie tidak jelas / tidak valid.')"
                            class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-rose-950/50 text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 cursor-pointer">
                            Foto tidak jelas
                        </button>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeRejectModal()"
                    class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="rejectSubmitBtn"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">cancel</span>
                    <span id="rejectSubmitText">Ya, Tolak</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL PREVIEW FOTO (LIGHTBOX) --}}
<div id="photoPreviewModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/80 p-4" onclick="closePhotoModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-700" onclick="event.stopPropagation()">
        <div class="px-4 py-3 bg-emerald-900 text-white flex items-center justify-between gap-3">
            <h3 id="photoModalTitle" class="text-xs sm:text-sm font-bold truncate">Foto Selfie</h3>
            <div class="flex items-center gap-2 shrink-0">
                <a id="photoModalOpenLink" href="#" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-white/25">
                    <span class="material-symbols-outlined text-xs">open_in_new</span> Tab Baru
                </a>
                <button type="button" onclick="closePhotoModal()" class="text-white/75 hover:text-white cursor-pointer" aria-label="Tutup">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>
        <div class="p-3 bg-slate-100 dark:bg-slate-950 flex justify-center">
            <img id="photoModalImg" src="" alt="Preview Selfie" class="max-h-[75vh] w-auto rounded-xl object-contain">
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openPhotoModal(url, title) {
        const img = document.getElementById('photoModalImg');
        const heading = document.getElementById('photoModalTitle');
        const link = document.getElementById('photoModalOpenLink');
        if (img) img.src = url;
        if (heading) heading.textContent = title || 'Foto Selfie';
        if (link) link.href = url;
        const m = document.getElementById('photoPreviewModal');
        if (m) {
            m.classList.remove('hidden');
            m.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closePhotoModal() {
        const m = document.getElementById('photoPreviewModal');
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function openApproveModal(btn) {
        const form = document.getElementById('approveForm');
        if (!form || !btn) return;
        form.action = btn.getAttribute('data-url') || '';
        document.getElementById('approveModalTitle').textContent = btn.getAttribute('data-title') || 'Setujui Absensi';
        document.getElementById('approveModalDesc').textContent = btn.getAttribute('data-desc') || '';
        document.getElementById('approveModalName').textContent = btn.getAttribute('data-name') || '-';
        document.getElementById('approveModalDate').textContent = btn.getAttribute('data-date') || '-';
        document.getElementById('approveModalScope').textContent = btn.getAttribute('data-scope') || '-';
        document.getElementById('approveSubmitText').textContent = btn.getAttribute('data-btn') || 'Ya, Setujui';

        const m = document.getElementById('approveModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function closeApproveModal() {
        const m = document.getElementById('approveModal');
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function openRejectModal(btn) {
        const form = document.getElementById('rejectForm');
        const input = document.getElementById('rejectReasonInput');
        if (!form || !btn) return;
        form.action = btn.getAttribute('data-url') || '';
        document.getElementById('rejectModalTitle').textContent = btn.getAttribute('data-title') || 'Tolak Absensi Luar Radius';
        document.getElementById('rejectModalDesc').textContent = btn.getAttribute('data-desc') || '';
        document.getElementById('rejectEmployeeName').textContent = btn.getAttribute('data-name') || '-';
        document.getElementById('rejectModalDate').textContent = btn.getAttribute('data-date') || '-';
        document.getElementById('rejectModalScope').textContent = btn.getAttribute('data-scope') || '-';
        document.getElementById('rejectSubmitText').textContent = btn.getAttribute('data-btn') || 'Ya, Tolak';
        if (input) {
            input.value = '';
            updateRejectCharHint();
        }

        const m = document.getElementById('rejectModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
        document.body.style.overflow = 'hidden';
        setTimeout(() => input?.focus(), 60);
    }

    function closeRejectModal() {
        const m = document.getElementById('rejectModal');
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function applyRejectPreset(text) {
        const input = document.getElementById('rejectReasonInput');
        if (input) {
            input.value = text;
            input.focus();
            updateRejectCharHint();
        }
    }

    function updateRejectCharHint() {
        const input = document.getElementById('rejectReasonInput');
        const hint = document.getElementById('rejectCharHint');
        if (!input || !hint) return;
        const len = input.value.trim().length;
        if (len >= 5) {
            hint.textContent = `${len} karakter • Siap dikirim`;
            hint.className = 'text-[10.5px] font-semibold text-emerald-600 dark:text-emerald-400';
        } else {
            hint.textContent = `${len}/5 karakter minimum`;
            hint.className = 'text-[10.5px] font-semibold text-slate-400';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('rejectReasonInput');
        if (input) input.addEventListener('input', updateRejectCharHint);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeApproveModal();
            closeRejectModal();
            closePhotoModal();
        }
    });
</script>
@endpush
@endsection

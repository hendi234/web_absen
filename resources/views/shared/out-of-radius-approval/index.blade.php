@extends('layouts.app')

@section('title', 'Approval Absensi Luar Radius GPS')

@section('content')
<div class="w-full space-y-5">
    {{-- HERO BANNER --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">wrong_location</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Approval Absensi Luar Radius GPS</h1>
                        <span class="rounded-full bg-amber-400/25 border border-amber-200/40 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-amber-100">
                            {{ $counts['pending'] }} MENUNGGU ACC
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Verifikasi foto selfie, koordinat GPS, jarak dari cabang, dan alasan dinas luar karyawan kantor.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 border border-emerald-200 dark:border-emerald-800 px-3 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm text-emerald-800 font-medium flex items-center gap-2.5">
        <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0">check_circle</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif
    @if($errors->any())
    <div class="rounded-xl bg-rose-50 border border-rose-200 dark:border-rose-800 px-3 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm text-rose-800 flex items-center gap-2.5">
        <span class="material-symbols-outlined text-rose-600 text-[18px] shrink-0">error</span>
        <span class="flex-1 min-w-0 leading-snug">{{ $errors->first() }}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    {{-- STATUS TABS & SEARCH --}}
    <div class="bg-white rounded-2xl p-4 border border-gray-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @php
                $tabs = [
                    'pending'  => ['label' => 'Menunggu ACC', 'count' => $counts['pending'], 'active' => 'bg-amber-600 text-white', 'idle' => 'bg-amber-50 text-amber-700 hover:bg-amber-100'],
                    'approved' => ['label' => 'Disetujui', 'count' => $counts['approved'], 'active' => 'bg-emerald-700 text-white', 'idle' => 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'],
                    'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected'], 'active' => 'bg-rose-600 text-white', 'idle' => 'bg-rose-50 text-rose-700 hover:bg-rose-100'],
                    'all'      => ['label' => 'Semua', 'count' => $counts['all'], 'active' => 'bg-slate-700 text-white', 'idle' => 'bg-slate-100 text-slate-700 hover:bg-slate-200'],
                ];
            @endphp
            @foreach($tabs as $key => $tab)
            <a href="{{ route($routePrefix . 'out-of-radius-approval.index', ['status' => $key, 'search' => request('search')]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $status === $key ? $tab['active'] : $tab['idle'] }}">
                <span>{{ $tab['label'] }}</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $status === $key ? 'bg-white/20' : 'bg-white/80' }}">{{ $tab['count'] }}</span>
            </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route($routePrefix . 'out-of-radius-approval.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / NIP..."
                class="border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-700 focus:border-emerald-500 focus:outline-none">
            <button type="submit" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-800 transition cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    {{-- MOBILE CARD LIST & DESKTOP TABLE --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        {{-- MOBILE CARD LIST (< 768px) --}}
        <div class="block md:hidden space-y-3 p-3">
            @forelse($records as $item)
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-3.5 shadow-sm space-y-2.5 text-slate-800 dark:text-slate-100">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 truncate">{{ $item->user?->name ?? '-' }}</p>
                        <p class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">NIP: {{ $item->user?->nip ?? '-' }} &bull; {{ $item->user?->employe?->division?->name ?? '-' }}</p>
                        <p class="text-[10px] text-emerald-700 dark:text-emerald-400 truncate">{{ $item->user?->employe?->cabang?->name ?? '-' }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        @if($item->approval_status === 'pending')
                        <span class="inline-flex items-center rounded-full bg-amber-100 dark:bg-amber-900/50 px-2 py-0.5 text-[9.5px] font-bold text-amber-800 dark:text-amber-200">Menunggu ACC</span>
                        @elseif($item->approval_status === 'approved')
                        <span class="inline-flex items-center rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-2 py-0.5 text-[9.5px] font-bold text-emerald-800 dark:text-emerald-200">Disetujui</span>
                        @elseif($item->approval_status === 'rejected')
                        <span class="inline-flex items-center rounded-full bg-rose-100 dark:bg-rose-900/50 px-2 py-0.5 text-[9.5px] font-bold text-rose-800 dark:text-rose-200">Ditolak</span>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-100 dark:border-slate-700/80 p-2.5 space-y-1.5 text-[11px]">
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-slate-800 dark:text-slate-100">{{ \Illuminate\Support\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}</span>
                            @if(($item->session_count ?? 0) > 1)
                            <span class="inline-flex items-center rounded-md bg-sky-100 dark:bg-sky-900/50 px-1.5 py-0.5 text-[9.5px] font-extrabold text-sky-800 dark:text-sky-200">{{ $item->session_count }} Sesi</span>
                            @endif
                            @if($item->has_cross_day ?? false)
                            <span class="inline-flex items-center rounded-md bg-indigo-100 dark:bg-indigo-900/50 px-1.5 py-0.5 text-[9.5px] font-extrabold text-indigo-800 dark:text-indigo-200">Lintas Hari</span>
                            @endif
                        </div>
                        <span class="text-slate-600 dark:text-slate-300 font-semibold">
                            {{ $item->display_jam_masuk ?? '-' }} – {{ $item->display_jam_keluar ?? '-' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-[10.5px]">
                        @if($item->distance_in_meters !== null)
                        <span class="font-bold text-rose-600 dark:text-rose-400">Masuk: {{ number_format($item->distance_in_meters) }} m (maks {{ $item->max_radius }}m)</span>
                        @endif
                        @if($item->distance_out_meters !== null)
                        <span class="font-bold text-amber-600 dark:text-amber-400">Pulang: {{ number_format($item->distance_out_meters) }} m</span>
                        @endif
                    </div>
                    <p class="text-slate-600 dark:text-slate-300 line-clamp-2">{{ $item->desc ?: ($item->absenMasuk?->desc ?? '-') }}</p>
                    @if($item->rejection_reason)
                    <p class="text-[10.5px] text-rose-600 dark:text-rose-400"><strong>Alasan tolak:</strong> {{ $item->rejection_reason }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                        @if($item->foto_in_url)
                        <button type="button" onclick="openPhotoModal('{{ $item->foto_in_url }}', 'Foto Masuk - {{ addslashes($item->user?->name ?? '') }}')"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-2 py-1 text-[10.5px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <span class="material-symbols-outlined text-xs">photo_camera</span> Foto Masuk
                        </button>
                        @endif
                        @if($item->foto_out_url)
                        <button type="button" onclick="openPhotoModal('{{ $item->foto_out_url }}', 'Foto Pulang - {{ addslashes($item->user?->name ?? '') }}')"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-2 py-1 text-[10.5px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <span class="material-symbols-outlined text-xs">photo_camera</span> Foto Pulang
                        </button>
                        @endif
                        @if($item->maps_in_url)
                        <a href="{{ $item->maps_in_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-0.5 text-[10.5px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                            <span class="material-symbols-outlined text-xs">map</span> Maps Masuk
                        </a>
                        @endif
                        @if($item->maps_out_url)
                        <a href="{{ $item->maps_out_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-0.5 text-[10.5px] font-bold text-teal-700 dark:text-teal-400 hover:underline">
                            <span class="material-symbols-outlined text-xs">map</span> Maps Pulang
                        </a>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <a href="{{ route($routePrefix . 'out-of-radius-approval.show', $item->id) }}"
                        class="inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 px-2.5 py-1.5 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100">
                        <span class="material-symbols-outlined text-[14px]">view_timeline</span> Detail Sesi
                    </a>
                    @if($item->approval_status === 'pending')
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route($routePrefix . 'out-of-radius-approval.approve', $item->id) }}" onsubmit="return confirm('Setujui semua sesi luar radius pada tanggal ini?')">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 transition cursor-pointer">
                                <span class="material-symbols-outlined text-[15px]">check</span> {{ ($item->session_count ?? 0) > 1 ? 'Approve Semua' : 'Approve' }}
                            </button>
                        </form>
                        <button type="button" onclick="openRejectModal('{{ route($routePrefix . 'out-of-radius-approval.reject', $item->id) }}', '{{ addslashes($item->user?->name ?? '') }}')"
                            class="inline-flex items-center gap-1 rounded-xl bg-rose-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">close</span> {{ ($item->session_count ?? 0) > 1 ? 'Reject Semua' : 'Reject' }}
                        </button>
                    </div>
                    @elseif($item->approvedBy)
                    <p class="text-[10px] text-right text-slate-400">Diproses oleh: {{ $item->approvedBy->name }}</p>
                    @endif
                </div>
            </div>
            @empty
            <div class="px-4 py-10 text-center text-gray-400 dark:text-slate-500">
                <span class="material-symbols-outlined text-3xl block mb-1">where_to_vote</span>
                <p class="text-xs font-semibold">Tidak ada data absensi luar radius pada kategori ini.</p>
            </div>
            @endforelse
        </div>

        {{-- DESKTOP TABLE (>= 768px) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-gray-50 text-gray-600 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold">Karyawan</th>
                        <th class="px-4 py-3 text-left font-bold">Tanggal &amp; Jam</th>
                        <th class="px-4 py-3 text-left font-bold">Foto Selfie</th>
                        <th class="px-4 py-3 text-left font-bold">Lokasi &amp; Jarak</th>
                        <th class="px-4 py-3 text-left font-bold">Alasan Dinas Luar</th>
                        <th class="px-4 py-3 text-left font-bold">Status</th>
                        <th class="px-4 py-3 text-right font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($records as $item)
                    <tr class="hover:bg-gray-50/70 transition">
                        <td class="px-4 py-3 align-top">
                            <p class="font-bold text-gray-900">{{ $item->user?->name ?? '-' }}</p>
                            <p class="text-[11px] text-gray-500">{{ $item->user?->nip ?? '-' }}</p>
                            <p class="text-[11px] text-emerald-700 mt-0.5">
                                {{ $item->user?->employe?->division?->name ?? '-' }} &bull; {{ $item->user?->employe?->cabang?->name ?? '-' }}
                            </p>
                        </td>
                        <td class="px-4 py-3 align-top whitespace-nowrap">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <p class="font-bold text-gray-800">{{ \Illuminate\Support\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}</p>
                                @if(($item->session_count ?? 0) > 1)
                                <span class="inline-flex items-center rounded-md bg-sky-100 px-1.5 py-0.5 text-[10px] font-extrabold text-sky-800">{{ $item->session_count }} Sesi</span>
                                @endif
                                @if($item->has_cross_day ?? false)
                                <span class="inline-flex items-center rounded-md bg-indigo-100 px-1.5 py-0.5 text-[10px] font-extrabold text-indigo-800">Lintas Hari</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-gray-600 mt-0.5">
                                Masuk: <span class="font-semibold">{{ $item->display_jam_masuk ?? '-' }}</span>
                            </p>
                            <p class="text-[11px] text-gray-600">
                                Pulang: <span class="font-semibold {{ ($item->display_jam_keluar ?? '') === 'Sedang Bekerja' ? 'text-amber-700' : '' }}">{{ $item->display_jam_keluar ?? '-' }}</span>
                            </p>
                            @if(($item->session_count ?? 0) > 1)
                            <div class="mt-1.5 space-y-0.5 text-[10px] text-slate-500">
                                @foreach($item->sessions_list as $sesi)
                                <div class="flex items-center gap-1 flex-wrap">
                                    <span class="font-bold">S{{ $sesi['sesi_ke'] }}:</span>
                                    <span>{{ $sesi['jam_masuk_short'] }}–{{ $sesi['jam_keluar_short'] }}</span>
                                    @if($sesi['is_out_of_radius'])
                                    <span class="font-bold {{ $sesi['approval_status'] === 'approved' ? 'text-emerald-600' : ($sesi['approval_status'] === 'rejected' ? 'text-rose-700 line-through' : 'text-amber-700') }}">({{ $sesi['approval_status'] === 'approved' ? 'ACC' : ($sesi['approval_status'] === 'rejected' ? 'Tolak' : 'Pending') }})</span>
                                    @endif
                                    @if($sesi['is_auto_closed'])
                                    <span class="text-rose-600 font-bold">(Auto)</span>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top">
                            @php
                                $oorPhotoList = [];
                                foreach (($item->oor_sessions ?? []) as $sOor) {
                                    if (!empty($sOor['in_foto_url']) && $sOor['in_is_out_of_radius']) {
                                        $oorPhotoList[] = ['url' => $sOor['in_foto_url'], 'label' => ($item->session_count > 1 ? 'S' . $sOor['sesi_ke'] . ' ' : '') . 'Masuk'];
                                    }
                                    if (!empty($sOor['out_foto_url']) && $sOor['out_is_out_of_radius']) {
                                        $oorPhotoList[] = ['url' => $sOor['out_foto_url'], 'label' => ($item->session_count > 1 ? 'S' . $sOor['sesi_ke'] . ' ' : '') . 'Pulang'];
                                    }
                                }
                                if (empty($oorPhotoList)) {
                                    if ($item->foto_in_url) $oorPhotoList[] = ['url' => $item->foto_in_url, 'label' => 'Masuk'];
                                    if ($item->foto_out_url) $oorPhotoList[] = ['url' => $item->foto_out_url, 'label' => 'Pulang'];
                                }
                            @endphp
                            <div class="flex flex-wrap items-center gap-2">
                                @forelse(array_slice($oorPhotoList, 0, 4) as $ph)
                                <button type="button" onclick="openPhotoModal('{{ $ph['url'] }}', 'Foto {{ $ph['label'] }} - {{ addslashes($item->user?->name ?? '') }}')" class="group relative cursor-pointer">
                                    <img src="{{ $ph['url'] }}" alt="Foto {{ $ph['label'] }}" class="h-11 w-11 rounded-lg object-cover border border-gray-200 group-hover:ring-2 group-hover:ring-emerald-500">
                                    <span class="block text-[9px] text-center text-gray-500 mt-0.5">{{ $ph['label'] }}</span>
                                </button>
                                @empty
                                <span class="text-gray-400">-</span>
                                @endforelse
                                @if(count($oorPhotoList) > 4)
                                <a href="{{ route($routePrefix . 'out-of-radius-approval.show', $item->id) }}" class="text-[10px] font-bold text-emerald-700 hover:underline">+{{ count($oorPhotoList) - 4 }} lagi</a>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 align-top max-w-[230px]">
                            @if(($item->out_of_radius_sessions_count ?? 0) > 1)
                            <div class="space-y-1 text-[10.5px]">
                                @foreach($item->oor_sessions as $sOor)
                                <div>
                                    <span class="font-bold text-slate-700">S{{ $sOor['sesi_ke'] }}:</span>
                                    @if($sOor['in_is_out_of_radius'] && $sOor['in_distance_meters'] !== null)
                                    <span class="font-bold text-rose-600">M {{ number_format($sOor['in_distance_meters']) }}m</span>
                                    @endif
                                    @if($sOor['out_is_out_of_radius'] && $sOor['out_distance_meters'] !== null)
                                    <span class="font-bold text-amber-600">P {{ number_format($sOor['out_distance_meters']) }}m</span>
                                    @endif
                                </div>
                                @endforeach
                                <p class="text-[10px] text-gray-400">(maks {{ $item->max_radius }}m)</p>
                            </div>
                            @else
                            @if($item->distance_in_meters !== null)
                            <p class="text-[11px] font-bold text-rose-600">
                                Masuk: {{ number_format($item->distance_in_meters) }} m <span class="font-normal text-gray-500">(maks {{ $item->max_radius }}m)</span>
                            </p>
                            @endif
                            @if($item->distance_out_meters !== null)
                            <p class="text-[11px] font-bold text-amber-600">
                                Pulang: {{ number_format($item->distance_out_meters) }} m
                            </p>
                            @endif
                            @endif
                            <p class="text-[11px] text-gray-600 mt-0.5 line-clamp-2">{{ $item->absenMasuk?->location_name ?? $item->absenKeluar?->location_name ?? '-' }}</p>
                            <div class="flex flex-wrap gap-2 mt-1">
                                @if($item->maps_in_url)
                                <a href="{{ $item->maps_in_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-emerald-700 hover:underline">
                                    <span class="material-symbols-outlined text-xs">map</span> Maps Masuk
                                </a>
                                @endif
                                @if($item->maps_out_url)
                                <a href="{{ $item->maps_out_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-teal-700 hover:underline">
                                    <span class="material-symbols-outlined text-xs">map</span> Maps Pulang
                                </a>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 align-top max-w-[220px]">
                            @if(($item->out_of_radius_sessions_count ?? 0) > 1)
                            <div class="space-y-1 text-[11px] text-gray-700">
                                @foreach($item->oor_sessions as $sOor)
                                <p class="line-clamp-1"><strong class="text-slate-600">S{{ $sOor['sesi_ke'] }}:</strong> {{ $sOor['in_desc'] ?: ($sOor['out_desc'] ?: '-') }}</p>
                                @endforeach
                            </div>
                            @else
                            <p class="text-gray-700">{{ $item->desc ?: ($item->absenMasuk?->desc ?? '-') }}</p>
                            @endif
                            @if($item->rejection_reason)
                            <p class="text-[11px] text-rose-600 mt-1"><strong>Alasan tolak:</strong> {{ $item->rejection_reason }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top whitespace-nowrap">
                            @if($item->approval_status === 'pending')
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">Menunggu ACC</span>
                            @elseif($item->approval_status === 'approved')
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Disetujui</span>
                            @elseif($item->approval_status === 'rejected')
                            <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">Ditolak</span>
                            @endif
                            @if($item->approvedBy)
                            <p class="text-[10px] text-gray-400 mt-1">Oleh: {{ $item->approvedBy->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route($routePrefix . 'out-of-radius-approval.show', $item->id) }}"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100">
                                    <span class="material-symbols-outlined text-xs">view_timeline</span> Detail
                                </a>
                                @if($item->approval_status === 'pending')
                                <form method="POST" action="{{ route($routePrefix . 'out-of-radius-approval.approve', $item->id) }}" onsubmit="return confirm('Setujui semua sesi luar radius pada tanggal ini?')">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-800 transition cursor-pointer">
                                        <span class="material-symbols-outlined text-xs">check</span> {{ ($item->session_count ?? 0) > 1 ? 'Approve Semua' : 'Approve' }}
                                    </button>
                                </form>
                                <button type="button" onclick="openRejectModal('{{ route($routePrefix . 'out-of-radius-approval.reject', $item->id) }}', '{{ addslashes($item->user?->name ?? '') }}')"
                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                                    <span class="material-symbols-outlined text-xs">close</span> {{ ($item->session_count ?? 0) > 1 ? 'Reject Semua' : 'Reject' }}
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-gray-400">
                            Tidak ada data absensi luar radius pada kategori ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
        <div class="px-4 py-3 border-t border-gray-100">
            {{ $records->links() }}
        </div>
        @endif
    </div>
</div>

{{-- MODAL PREVIEW FOTO --}}
<div id="photoPreviewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4" onclick="closePhotoModal()">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-xl" onclick="event.stopPropagation()">
        <div class="px-4 py-3 bg-gray-900 text-white flex items-center justify-between">
            <h3 id="photoModalTitle" class="text-sm font-bold">Foto Selfie</h3>
            <button type="button" onclick="closePhotoModal()" class="text-white/70 hover:text-white cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="p-3 bg-gray-100 flex justify-center">
            <img id="photoModalImg" src="" alt="Preview Selfie" class="max-h-[70vh] rounded-xl object-contain">
        </div>
    </div>
</div>

{{-- MODAL REJECT --}}
<div id="rejectModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-xl">
        <div class="px-5 py-4 bg-rose-600 text-white flex items-center justify-between">
            <h3 class="text-sm font-bold">Tolak Absensi Luar Radius</h3>
            <button type="button" onclick="closeRejectModal()" class="text-white/80 hover:text-white cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form id="rejectForm" method="POST" action="" class="p-5 space-y-4">
            @csrf
            <p class="text-xs text-gray-600">Anda akan menolak absensi luar radius milik <strong id="rejectEmployeeName"></strong>. Kehadiran yang ditolak tidak akan dihitung di Dashboard.</p>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Alasan Penolakan <span class="text-rose-500">*</span></label>
                <textarea name="rejection_reason" rows="3" required minlength="5" placeholder="Tuliskan alasan penolakan (minimal 5 karakter)..."
                    class="w-full rounded-xl border border-gray-200 px-3 py-2 text-xs text-gray-800 focus:border-rose-500 focus:outline-none"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeRejectModal()" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-50 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer">Tolak Absensi</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openPhotoModal(url, title) {
        document.getElementById('photoModalImg').src = url;
        document.getElementById('photoModalTitle').textContent = title;
        const m = document.getElementById('photoPreviewModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closePhotoModal() {
        const m = document.getElementById('photoPreviewModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
    function openRejectModal(actionUrl, name) {
        document.getElementById('rejectForm').action = actionUrl;
        document.getElementById('rejectEmployeeName').textContent = name;
        const m = document.getElementById('rejectModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeRejectModal() {
        const m = document.getElementById('rejectModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endpush
@endsection

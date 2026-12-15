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
                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ \Illuminate\Support\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}</span>
                        <span class="text-slate-600 dark:text-slate-300 font-semibold">
                            {{ $item->absenMasuk?->time_attendance ? \Illuminate\Support\Carbon::parse($item->absenMasuk->time_attendance)->format('H:i') : '-' }}
                            –
                            {{ $item->absenKeluar?->time_attendance ? \Illuminate\Support\Carbon::parse($item->absenKeluar->time_attendance)->format('H:i') : '-' }}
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

                @if($item->approval_status === 'pending')
                <div class="flex items-center justify-end gap-2 pt-0.5">
                    <form method="POST" action="{{ route($routePrefix . 'out-of-radius-approval.approve', $item->id) }}" onsubmit="return confirm('Setujui absensi luar radius ini?')">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 transition cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">check</span> Approve
                        </button>
                    </form>
                    <button type="button" onclick="openRejectModal('{{ route($routePrefix . 'out-of-radius-approval.reject', $item->id) }}', '{{ addslashes($item->user?->name ?? '') }}')"
                        class="inline-flex items-center gap-1 rounded-xl bg-rose-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">close</span> Reject
                    </button>
                </div>
                @elseif($item->approvedBy)
                <p class="text-[10px] text-right text-slate-400">Diproses oleh: {{ $item->approvedBy->name }}</p>
                @endif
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
                            <p class="font-bold text-gray-800">{{ \Illuminate\Support\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}</p>
                            <p class="text-[11px] text-gray-600 mt-0.5">
                                Masuk: <span class="font-semibold">{{ $item->absenMasuk?->time_attendance ? \Illuminate\Support\Carbon::parse($item->absenMasuk->time_attendance)->format('H:i') : '-' }}</span>
                            </p>
                            <p class="text-[11px] text-gray-600">
                                Pulang: <span class="font-semibold">{{ $item->absenKeluar?->time_attendance ? \Illuminate\Support\Carbon::parse($item->absenKeluar->time_attendance)->format('H:i') : '-' }}</span>
                            </p>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex items-center gap-2">
                                @if($item->foto_in_url)
                                <button type="button" onclick="openPhotoModal('{{ $item->foto_in_url }}', 'Foto Masuk - {{ addslashes($item->user?->name ?? '') }}')" class="group relative cursor-pointer">
                                    <img src="{{ $item->foto_in_url }}" alt="Foto Masuk" class="h-11 w-11 rounded-lg object-cover border border-gray-200 group-hover:ring-2 group-hover:ring-emerald-500">
                                    <span class="block text-[9px] text-center text-gray-500 mt-0.5">Masuk</span>
                                </button>
                                @endif
                                @if($item->foto_out_url)
                                <button type="button" onclick="openPhotoModal('{{ $item->foto_out_url }}', 'Foto Pulang - {{ addslashes($item->user?->name ?? '') }}')" class="group relative cursor-pointer">
                                    <img src="{{ $item->foto_out_url }}" alt="Foto Pulang" class="h-11 w-11 rounded-lg object-cover border border-gray-200 group-hover:ring-2 group-hover:ring-emerald-500">
                                    <span class="block text-[9px] text-center text-gray-500 mt-0.5">Pulang</span>
                                </button>
                                @endif
                                @if(!$item->foto_in_url && !$item->foto_out_url)
                                <span class="text-gray-400">-</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 align-top max-w-[230px]">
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
                            <p class="text-gray-700">{{ $item->desc ?: ($item->absenMasuk?->desc ?? '-') }}</p>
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
                            @if($item->approval_status === 'pending')
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route($routePrefix . 'out-of-radius-approval.approve', $item->id) }}" onsubmit="return confirm('Setujui absensi luar radius ini?')">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-800 transition cursor-pointer">
                                        <span class="material-symbols-outlined text-xs">check</span> Approve
                                    </button>
                                </form>
                                <button type="button" onclick="openRejectModal('{{ route($routePrefix . 'out-of-radius-approval.reject', $item->id) }}', '{{ addslashes($item->user?->name ?? '') }}')"
                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                                    <span class="material-symbols-outlined text-xs">close</span> Reject
                                </button>
                            </div>
                            @else
                            <span class="text-[11px] text-gray-400">Selesai</span>
                            @endif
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

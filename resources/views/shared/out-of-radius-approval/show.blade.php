@extends('layouts.app')

@section('title', 'Detail Approval Absensi Luar Radius')

@section('content')
<div class="w-full space-y-5">
    {{-- HERO BANNER --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 text-white shadow-md">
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
                        <strong class="text-white">{{ $daily->user?->name ?? '-' }}</strong>
                        ({{ $daily->user?->nip ?? '-' }}) &bull;
                        {{ \Illuminate\Support\Carbon::parse($daily->tanggal)->translatedFormat('l, d F Y') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($daily->approval_status === 'pending')
                <form method="POST" action="{{ route($routePrefix . 'out-of-radius-approval.approve', $daily->id) }}"
                    onsubmit="return confirm('Setujui seluruh sesi luar radius pada tanggal ini?')">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-emerald-800 shadow-sm hover:bg-emerald-50 cursor-pointer">
                        <span class="material-symbols-outlined text-base">check_circle</span>
                        Setujui Semua Sesi
                    </button>
                </form>
                <button type="button"
                    onclick="openRejectModal('{{ route($routePrefix . 'out-of-radius-approval.reject', $daily->id) }}', '{{ addslashes($daily->user?->name ?? '') }}')"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm hover:bg-rose-700 cursor-pointer">
                    <span class="material-symbols-outlined text-base">cancel</span>
                    Tolak
                </button>
                @endif
            </div>
        </div>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 border border-emerald-200 dark:border-emerald-800 px-3 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm text-emerald-800 font-medium flex items-center gap-2.5">
        <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0">check_circle</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer" aria-label="Tutup">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif
    @if($errors->any())
    <div class="rounded-xl bg-rose-50 border border-rose-200 dark:border-rose-800 px-3 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm text-rose-800 flex items-center gap-2.5">
        <span class="material-symbols-outlined text-rose-600 text-[18px] shrink-0">error</span>
        <span class="flex-1 min-w-0 leading-snug">{{ $errors->first() }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer" aria-label="Tutup">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    {{-- RINGKASAN KARYAWAN & HARIAN --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Divisi &amp; Cabang</p>
            <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-1">{{ $daily->user?->employe?->division?->name ?? '-' }}</p>
            <p class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold mt-0.5">{{ $daily->user?->employe?->cabang?->name ?? '-' }} (Maks {{ $maxRadius }}m)</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Sesi Hari Ini</p>
            <p class="text-xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ count($sessions) }} Sesi</p>
            <p class="text-xs text-slate-500 mt-0.5">{{ collect($sessions)->where('is_out_of_radius', true)->count() }} sesi di luar radius</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akumulasi Durasi Kerja</p>
            <p class="text-xl font-black text-emerald-700 dark:text-emerald-400 mt-1">{{ $daily->work_time ?? ($daily->status ? 'Sedang Bekerja' : '00:00:00') }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Status: {{ $daily->status ? 'Sesi Aktif' : 'Selesai' }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Persetujuan</p>
            <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-1 uppercase">{{ $daily->approval_status ?? 'pending' }}</p>
            @if($daily->approvedBy)
            <p class="text-xs text-slate-500 mt-0.5">Oleh: {{ $daily->approvedBy->name }}</p>
            @endif
            @if($daily->rejection_reason)
            <p class="text-xs text-rose-600 mt-1 font-semibold">Alasan: {{ $daily->rejection_reason }}</p>
            @endif
        </div>
    </div>

    {{-- RINCIAN LOG SELURUH SESI MASUK & KELUAR --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700">view_timeline</span>
                <h2 class="text-sm font-extrabold text-slate-800 dark:text-slate-100">Rincian Log Sesi Masuk &amp; Keluar ({{ count($sessions) }} Sesi)</h2>
            </div>
            <span class="text-xs text-slate-500">Zona Waktu: {{ $timezone }}</span>
        </div>

        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($sessions as $sesi)
            <div class="p-4 sm:p-5 space-y-3 {{ $sesi['is_out_of_radius'] ? 'bg-amber-50/35 dark:bg-amber-950/15' : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-emerald-700 text-white text-xs font-extrabold">
                            Sesi {{ $sesi['sesi_ke'] }}
                        </span>
                        @if($sesi['is_auto_closed'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-[13px]">warning</span>
                            Auto-Close (Lupa Pulang)
                        </span>
                        @elseif($sesi['is_active'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                            Sedang Bekerja
                        </span>
                        @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                            Selesai ({{ $sesi['duration_formatted'] }})
                        </span>
                        @endif

                        @if($sesi['is_out_of_radius'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-[13px]">wrong_location</span>
                            Luar Radius
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 text-[11px] font-bold">
                            <span class="material-symbols-outlined text-[13px]">where_to_vote</span>
                            Dalam Radius
                        </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($sesi['is_cross_day'])
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-bold">Lintas Hari</span>
                        @endif
                        @if($sesi['approval_status'] === 'pending')
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">Menunggu ACC</span>
                        @if($sesi['is_out_of_radius'])
                        <form method="POST"
                            action="{{ route($routePrefix . 'out-of-radius-approval.session.approve', ['id' => $daily->id, 'inId' => $sesi['in_id']]) }}"
                            onsubmit="return confirm('Setujui Sesi {{ $sesi['sesi_ke'] }} ini?')">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-800 cursor-pointer">
                                <span class="material-symbols-outlined text-xs">check</span> Setujui Sesi {{ $sesi['sesi_ke'] }}
                            </button>
                        </form>
                        <button type="button"
                            onclick="openRejectModal('{{ route($routePrefix . 'out-of-radius-approval.session.reject', ['id' => $daily->id, 'inId' => $sesi['in_id']]) }}', '{{ addslashes(($daily->user?->name ?? '') . ' (Sesi ' . $sesi['sesi_ke'] . ')') }}')"
                            class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-rose-700 cursor-pointer">
                            <span class="material-symbols-outlined text-xs">close</span> Tolak Sesi {{ $sesi['sesi_ke'] }}
                        </button>
                        @endif
                        @elseif($sesi['approval_status'] === 'rejected')
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-xs font-bold">Ditolak</span>
                        @else
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">Disetujui</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    {{-- MASUK --}}
                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-3.5 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-emerald-700 dark:text-emerald-400 flex items-center gap-1">
                                <span class="material-symbols-outlined text-base">login</span> Masuk: {{ $sesi['jam_masuk'] }}
                            </span>
                            @if($sesi['in_is_out_of_radius'])
                            <span class="text-[10px] font-bold text-rose-600">Luar Radius{{ $sesi['in_distance_meters'] !== null ? ' (' . number_format($sesi['in_distance_meters']) . ' m)' : '' }}</span>
                            @else
                            <span class="text-[10px] font-bold text-emerald-600">Dalam Radius{{ $sesi['in_distance_meters'] !== null ? ' (' . number_format($sesi['in_distance_meters']) . ' m)' : '' }}</span>
                            @endif
                        </div>
                        <p class="text-slate-600 dark:text-slate-300"><strong>Lokasi:</strong> {{ $sesi['in_location_name'] ?: '-' }}</p>
                        <p class="text-slate-600 dark:text-slate-300"><strong>Alasan/Ket:</strong> {{ $sesi['in_desc'] ?: '-' }}</p>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if($sesi['in_foto_url'])
                            <button type="button" onclick="openPhotoModal('{{ $sesi['in_foto_url'] }}', 'Foto Masuk Sesi {{ $sesi['sesi_ke'] }}')"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                <span class="material-symbols-outlined text-xs">photo_camera</span> Lihat Foto
                            </button>
                            @endif
                            @if($sesi['in_maps_url'])
                            <a href="{{ $sesi['in_maps_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:underline">
                                <span class="material-symbols-outlined text-xs">map</span> Google Maps
                            </a>
                            @endif
                        </div>
                    </div>

                    {{-- PULANG --}}
                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-3.5 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold {{ $sesi['is_auto_closed'] ? 'text-rose-600' : 'text-teal-700 dark:text-teal-400' }} flex items-center gap-1">
                                <span class="material-symbols-outlined text-base">logout</span>
                                Pulang: {{ $sesi['jam_keluar'] }}
                            </span>
                            @if($sesi['is_auto_closed'])
                            <span class="text-[10px] font-bold text-rose-600">Durasi 00:00:00</span>
                            @elseif($sesi['out_id'])
                                @if($sesi['out_is_out_of_radius'])
                                <span class="text-[10px] font-bold text-rose-600">Luar Radius{{ $sesi['out_distance_meters'] !== null ? ' (' . number_format($sesi['out_distance_meters']) . ' m)' : '' }}</span>
                                @else
                                <span class="text-[10px] font-bold text-emerald-600">Dalam Radius{{ $sesi['out_distance_meters'] !== null ? ' (' . number_format($sesi['out_distance_meters']) . ' m)' : '' }}</span>
                                @endif
                            @endif
                        </div>
                        @if($sesi['is_auto_closed'])
                        <p class="text-rose-600 text-[11px]">Ditutup otomatis oleh sistem saat karyawan melakukan Absen Masuk sesi berikutnya (lupa absen pulang). Durasi sesi ini dihitung 0 detik.</p>
                        @elseif($sesi['out_id'])
                        <p class="text-slate-600 dark:text-slate-300"><strong>Lokasi:</strong> {{ $sesi['out_location_name'] ?: '-' }}</p>
                        <p class="text-slate-600 dark:text-slate-300"><strong>Alasan/Ket:</strong> {{ $sesi['out_desc'] ?: '-' }}</p>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if($sesi['out_foto_url'])
                            <button type="button" onclick="openPhotoModal('{{ $sesi['out_foto_url'] }}', 'Foto Pulang Sesi {{ $sesi['sesi_ke'] }}')"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                <span class="material-symbols-outlined text-xs">photo_camera</span> Lihat Foto
                            </button>
                            @endif
                            @if($sesi['out_maps_url'])
                            <a href="{{ $sesi['out_maps_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-bold text-teal-700 hover:underline">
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
            <p class="text-xs text-gray-600">Anda akan menolak seluruh sesi luar radius milik <strong id="rejectEmployeeName"></strong> pada tanggal ini.</p>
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

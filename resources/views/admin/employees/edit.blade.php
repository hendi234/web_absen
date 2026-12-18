@extends('layouts.app')

@section('title', 'Edit Karyawan / Atasan')

@php
$isSuperAdmin = (int) (auth()->user()->id_roles ?? 0) === 1;
$routePrefix = $isSuperAdmin ? 'superadmin.' : 'admin.';
$customRouteUrl = \Illuminate\Support\Facades\Route::has('superadmin.approval-routes.index')
? route('superadmin.approval-routes.index')
: url('/superadmin/approval-routes');
$initPosition = (string) old('position', $employee->position ?? '');
$initDivision = (string) old('division_id', $employee->division_id ?? '');
$initAtasan = (string) old('atasan_id', $employee->atasan_id ?? '');
$hasRouteOnEdit = in_array((int) $employee->id, $customRouteEmployeIds ?? [], true);
$routingService = app(\App\Services\ApprovalRoutingService::class);

$atasanOptions = collect($atasans ?? [])->map(function ($atasanOpt) use ($routingService) {
$roleBadge = (int) ($atasanOpt->user?->id_roles ?? 0) === 5 ? 'Owner/Management' : 'Atasan';
$lvl = $routingService->resolvePositionLevel($atasanOpt);
$jabatanLabel = trim((string) ($atasanOpt->position ?? '')) ?: $roleBadge;
$jabatanLower = strtolower($jabatanLabel);

$isKepalaGudang = (bool) preg_match('/\b(kepala\s*gudang|kep\.?\s*gudang|ka\.?\s*gudang)\b/i', $jabatanLower);
$isSpvJabatan = (bool) preg_match('/\b(spv|supervisor)\b/i', $jabatanLower)
&& !preg_match('/\b(head|manager|manajer|bm|branch\s*manager|kepala\s*departemen|gm)\b/i', $jabatanLower);

if ($roleBadge === 'Owner/Management') {
$jenjangBadge = 'Owner/Management';
$filterKey = 'Owner/Management';
} elseif ($lvl >= \App\Services\ApprovalRoutingService::LEVEL_MANAGER) {
$jenjangBadge = 'Manager/Head';
$filterKey = 'Manager/Head';
} elseif ($isKepalaGudang) {
$jenjangBadge = 'Kepala Gudang';
$filterKey = 'Kepala Gudang';
} elseif ($isSpvJabatan || $lvl === \App\Services\ApprovalRoutingService::LEVEL_SPV) {
$jenjangBadge = 'SPV';
$filterKey = 'SPV';
} else {
$jenjangBadge = $roleBadge;
$filterKey = $roleBadge;
}

$divisiLabel = $atasanOpt->division?->name ?? '-';
$nipLabel = $atasanOpt->nip ?? '-';

return [
'id' => (string) $atasanOpt->id,
'name' => (string) $atasanOpt->name,
'nip' => (string) $nipLabel,
'position' => (string) $jabatanLabel,
'level_badge' => (string) $jenjangBadge,
'filter_key' => (string) $filterKey,
'division' => (string) $divisiLabel,
'search_text' => strtolower(trim($atasanOpt->name . ' ' . $nipLabel . ' ' . $jabatanLabel . ' ' . $jenjangBadge . ' ' .
$divisiLabel)),
];
})->values()->all();
@endphp

@section('content')
<div class="w-full space-y-5 pb-10" x-data="{
        positionText: @js($initPosition),
        divisionId: '{{ $initDivision }}',
        atasanId: '{{ $initAtasan }}',
        divisionsWithManager: @js($divisionsWithManagerIds ?? []),
        customRouteDivisions: @js($customRouteDivisionIds ?? []),
        hasExistingRoute: @js($hasRouteOnEdit),
        init() {
            const posEl = this.$el.querySelector('input[name=\'position\']');
            const divEl = this.$el.querySelector('select[name=\'division_id\']');
            const atasanEl = this.$el.querySelector('input[name=\'atasan_id\']');

            if (posEl) posEl.addEventListener('input', (e) => this.positionText = String(e.target.value || ''));
            if (divEl) divEl.addEventListener('change', (e) => this.divisionId = String(e.target.value || ''));
            if (atasanEl) atasanEl.addEventListener('change', (e) => this.atasanId = String(e.target.value || ''));
        },
        get isSpvPosition() {
            const p = this.positionText.toLowerCase();
            return /\b(spv|supervisor|leader|lead|kepala\s*gudang|kep\.?\s*gudang|koordinator|coord)\b/i.test(p)
                && !/\b(head|manager|manajer|bm|branch\s*manager|kepala\s*departemen|gm)\b/i.test(p);
        },
        get showSpvWarning() {
            if (!this.isSpvPosition || !this.divisionId || this.atasanId !== '') {
                return false;
            }
            const hasMgr = this.divisionsWithManager.includes(Number(this.divisionId));
            const hasDivRoute = this.customRouteDivisions.includes(Number(this.divisionId));
            return !hasMgr && !hasDivRoute && !this.hasExistingRoute;
        }
    }">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-5 md:p-6 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-3.5">
                <a href="{{ route($routePrefix . 'employees.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white hover:bg-white/25 transition"
                    title="Kembali ke daftar">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Edit Karyawan / Atasan
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50">
                            PERBARUI PROFIL
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Perbarui profil <strong class="text-white">"{{ $employee->name ?? '' }}"</strong>, divisi &amp;
                        posisi/jabatan, shift, lokasi absen, dan akun login.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'employees.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2 text-sm font-semibold text-white hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Karyawan
                </a>
            </div>
        </div>
    </div>

    <!-- PERINGATAN SPV TANPA MANAGER / HEAD -->
    <div x-show="showSpvWarning" x-cloak
        class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-950 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-amber-600 text-xl shrink-0 mt-0.5">warning</span>
                <div class="text-xs sm:text-sm space-y-1">
                    <p class="font-bold text-amber-900">
                        Pengajuan SPV Perlu Jalur ke Owner dengan Persetujuan Super Admin
                    </p>
                    <p class="text-amber-800 leading-relaxed">
                        SPV ini belum memiliki Manager / Head di divisinya dan Atasan Langsung masih kosong.
                        Pengajuannya dapat diarahkan ke <strong>Owner BD</strong> atau <strong>Owner Utama</strong>,
                        tetapi memerlukan persetujuan serta pengaturan jalur oleh <strong>Super Admin</strong> terlebih
                        dahulu agar pengajuan izin, cuti, lembur, dan lainnya memiliki jalur persetujuan yang jelas.
                    </p>
                </div>
            </div>
            @if($isSuperAdmin)
            <a href="{{ $customRouteUrl }}"
                class="inline-flex items-center gap-1.5 shrink-0 rounded-xl bg-amber-600 hover:bg-amber-700 px-3.5 py-2 text-xs font-bold text-white transition">
                <span class="material-symbols-outlined text-sm">alt_route</span>
                Atur Custom Rute
            </a>
            @endif
        </div>
    </div>

    <!-- ALERT ERROR -->
    @if($errors->any())
    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm">
        <div class="flex items-center gap-2 font-bold text-sm mb-1">
            <span class="material-symbols-outlined text-base text-red-600">error</span>
            Terjadi kesalahan pembaruan data:
        </div>
        <ul class="list-disc list-inside text-xs space-y-1 pl-1">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- FORM CONTAINER -->
    <div class="bg-white rounded-2xl p-5 md:p-6 shadow-sm border border-gray-200/80 w-full">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-gray-800">Informasi Akun &amp; Penempatan</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Sesuaikan identitas, posisi/jabatan &amp; divisi, cabang, aturan GPS absen, atau unggah foto baru
                    untuk pemindaian wajah.
                </p>
            </div>
            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                * Wajib diisi
            </span>
        </div>

        <form action="{{ route($routePrefix . 'employees.update', $employee->id) }}" method="POST"
            enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <input type="hidden" name="face_descriptor" id="face_descriptor">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {{-- Nama --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $employee->name ?? '') }}"
                        placeholder="Nama lengkap" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('name') border-red-500 @enderror">
                    <p class="text-[11px] text-gray-400 mt-1">Nama yang tampil di profil, rekap absen, dan daftar
                        persetujuan.</p>
                    @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- NIP --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        NIP <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nip" value="{{ old('nip', $employee->nip ?? '') }}" placeholder="NIP"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('nip') border-red-500 @enderror">
                    <p class="text-[11px] text-gray-400 mt-1">Nomor induk pegawai unik.</p>
                    @error('nip') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        ID Mesin / Finger ID <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <input type="text" name="finger_id" value="{{ old('finger_id', $employee->finger_id ?? '') }}" placeholder="PIN mesin Finger Spot (kosongkan jika sama dengan NIP)"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('finger_id') border-red-500 @enderror">
                    <p class="text-[11px] text-gray-400 mt-1">Digunakan untuk pencocokan saat import Excel mesin Finger Spot. Fallback otomatis ke NIP jika kosong.</p>
                    @error('finger_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Email Login <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" value="{{ old('email', $employee->email ?? '') }}"
                        placeholder="email@domain.com" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('email') border-red-500 @enderror">
                    <p class="text-[11px] text-gray-400 mt-1">Email untuk login akun dan menerima notifikasi.</p>
                    @error('email') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Posisi / Jabatan --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Posisi / Jabatan
                    </label>
                    <input type="text" name="position" value="{{ old('position', $employee->position ?? '') }}"
                        placeholder="Contoh: Teknisi Lapangan, Staff Finance, SPV Finance, Head Of FA and Purchase"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('position') border-red-500 @enderror">
                    <p class="text-[11px] text-gray-400 mt-1">Dipakai untuk identitas profil, laporan, serta pembacaan
                        otomatis jenjang jabatan (SPV / Kepala Gudang / Manager / Head / Staff).
                    </p>
                    @error('position') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Status Pegawai --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Status Pegawai <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('status') border-red-500 @enderror">
                        <option value="Aktif" {{ old('status', $employee->status ?? 'Aktif') == 'Aktif' ? 'selected' :
                            '' }}>Aktif (Bisa login &amp; absen)</option>
                        <option value="Resign" {{ old('status', $employee->status ?? '') == 'Resign' ? 'selected' : ''
                            }}>Resign (Nonaktif operasional)</option>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Status aktif/nonaktif pegawai di sistem.</p>
                    @error('status') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Divisi --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Divisi <span class="text-rose-500">*</span>
                    </label>
                    <select name="division_id" id="division_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('division_id') border-red-500 @enderror">
                        <option value="">Pilih Divisi</option>
                        @foreach($divisions as $division)
                        <option value="{{ $division->id }}"
                            data-is-lapangan="{{ $division->is_lapangan ? '1' : '0' }}"
                            data-name="{{ $division->name }}"
                            {{ old('division_id', $employee->division_id) == $division->id ? 'selected' : '' }}>{{ $division->name }}{{ $division->is_lapangan ? ' (Lapangan)' : '' }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Penggerak utama jalur persetujuan otomatis per divisi
                        dan laporan divisi.</p>
                    @error('division_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Atasan Langsung (Opsional / Override - Searchable Combobox + Quick Jenjang Filter) --}}
                @verbatim
                <div x-data="atasanCombobox({
                        options: window.__atasanOptions || [],
                        initialValue: window.__initAtasanId || '',
                        defaultLabel: '-- Kosongkan (Otomatis per Divisi & Posisi) --'
                    })" @click.outside="close()" @keydown.escape.prevent="close()" class="relative">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Atasan Langsung <span class="text-gray-400 font-normal normal-case">(Opsional / Override)</span>
                    </label>

                    <input type="hidden" name="atasan_id" x-ref="hiddenInput" :value="selectedId">

                    <div class="relative flex items-center">
                        <span
                            class="material-symbols-outlined text-gray-400 text-lg absolute left-3 pointer-events-none">search</span>

                        <input type="text" x-ref="searchInput" :value="open ? search : selectedSummary"
                            @focus="openDropdown()"
                            @input="open = true; search = $event.target.value; highlightedIndex = 0;"
                            @keydown.arrow-down.prevent="moveHighlight(1)" @keydown.arrow-up.prevent="moveHighlight(-1)"
                            @keydown.enter.prevent="selectHighlighted()"
                            placeholder="Ketik nama, NIP, jabatan, atau divisi..." autocomplete="off"
                            class="w-full pl-9 pr-16 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 truncate">

                        <div class="absolute right-2 flex items-center gap-0.5">
                            <button type="button" x-show="selectedId !== ''" x-cloak @click.stop="clearSelection()"
                                title="Kosongkan (Mode Otomatis)" aria-label="Kosongkan pilihan atasan langsung"
                                class="p-1 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 transition">
                                <span class="material-symbols-outlined text-base leading-none">close</span>
                            </button>
                            <button type="button" @click.stop="toggleDropdown()"
                                aria-label="Buka atau tutup daftar atasan langsung"
                                class="p-1 rounded-lg text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 transition">
                                <span
                                    class="material-symbols-outlined text-lg leading-none transition-transform duration-150"
                                    :class="open ? 'rotate-180' : ''">expand_more</span>
                            </button>
                        </div>
                    </div>

                    <!-- Dropdown List -->
                    <div x-show="open" x-cloak
                        class="absolute z-40 mt-1.5 w-full rounded-2xl border border-gray-200 bg-white shadow-xl overflow-hidden">

                        <!-- Quick Filter Jenjang Chips -->
                        <div
                            class="px-3 py-2 bg-slate-50/90 border-b border-gray-100 flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-1 flex-wrap">
                                <button type="button" @click="setJenjangFilter('ALL')"
                                    :class="jenjangFilter === 'ALL' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    Semua
                                </button>
                                <button type="button" @click="setJenjangFilter('SPV')"
                                    :class="jenjangFilter === 'SPV' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    SPV
                                </button>
                                <button type="button" @click="setJenjangFilter('Kepala Gudang')"
                                    :class="jenjangFilter === 'Kepala Gudang' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    Kepala Gudang
                                </button>
                                <button type="button" @click="setJenjangFilter('Manager/Head')"
                                    :class="jenjangFilter === 'Manager/Head' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                                    class="px-2 py-0.5 rounded-lg text-[10px] font-bold transition">
                                    Head / Manager
                                </button>
                            </div>
                            <span class="text-[10px] font-semibold text-gray-500"
                                x-text="filteredOptions.length + ' hasil'"></span>
                        </div>

                        <div x-ref="listContainer" class="max-h-64 overflow-y-auto divide-y divide-gray-100">
                            <!-- Opsi Otomatis / Kosongkan -->
                            <button type="button" @click="clearSelection()"
                                :class="selectedId === '' ? 'bg-emerald-50/80 text-emerald-900' : 'text-gray-700 hover:bg-gray-50'"
                                class="w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-2 transition">
                                <div>
                                    <div class="text-xs font-bold flex items-center gap-1.5">
                                        <span
                                            class="material-symbols-outlined text-sm text-emerald-600">auto_awesome</span>
                                        <span>-- Kosongkan (Otomatis per Divisi &amp; Posisi) --</span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5 pl-5">
                                        Gunakan jalur jenjang otomatis &amp; custom rute aktif
                                    </div>
                                </div>
                                <span x-show="selectedId === ''"
                                    class="material-symbols-outlined text-base text-emerald-600 shrink-0">check_circle</span>
                            </button>

                            <!-- Hasil Pencarian -->
                            <template x-for="(opt, idx) in filteredOptions" :key="opt.id">
                                <button type="button" :data-idx="idx" @click="selectOption(opt)"
                                    @mouseenter="highlightedIndex = idx" :class="{ 'bg-emerald-50 text-emerald-950': selectedId === opt.id, 'bg-gray-100/80': selectedId !== opt.id && highlightedIndex === idx, 'hover:bg-gray-50': selectedId !== opt.id && highlightedIndex !== idx }"
                                    class="w-full text-left px-3.5 py-2.5 transition flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-bold text-gray-900" x-text="opt.name"></span>
                                            <span class="text-[11px] font-medium text-gray-500"
                                                x-text="'(' + opt.nip + ')'"></span>
                                        </div>
                                        <div class="mt-1 flex items-center gap-1.5 flex-wrap text-[11px]">
                                            <span class="font-semibold text-gray-700" x-text="opt.position"></span>
                                            <span class="text-gray-300">&bull;</span>
                                            <span
                                                :class="opt.filter_key === 'Kepala Gudang' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100/80 text-emerald-800'"
                                                class="px-1.5 py-0.5 rounded-md font-semibold text-[10px]"
                                                x-text="opt.level_badge"></span>
                                            <span
                                                class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-medium text-[10px]"
                                                x-text="opt.division"></span>
                                        </div>
                                    </div>
                                    <span x-show="selectedId === opt.id"
                                        class="material-symbols-outlined text-base text-emerald-600 shrink-0 mt-0.5">check_circle</span>
                                </button>
                            </template>

                            <!-- Empty State -->
                            <div x-show="filteredOptions.length === 0"
                                class="px-4 py-6 text-center text-xs text-gray-500">
                                Tidak ada atasan yang cocok dengan filter/pencarian ini.
                            </div>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-500 mt-1">
                        Kosongkan untuk mengikuti alur otomatis per <strong>Divisi &amp; Posisi Jabatan</strong>. Isi
                        hanya jika perlu override / pemisah tim khusus.
                    </p>
                </div>
                @endverbatim

                {{-- Cabang --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Cabang <span class="text-rose-500">*</span>
                    </label>
                    @php
                    $currentCabangId = old('cabang_id', $employee->cabang_id ?? ($employee->user->cabang_id ?? ''));
                    @endphp
                    <select name="cabang_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('cabang_id') border-red-500 @enderror">
                        <option value="">Pilih Cabang</option>
                        @foreach($cabangs as $cabang)
                        <option value="{{ $cabang->id }}" {{ (string) $currentCabangId===(string) $cabang->id ?
                            'selected' : '' }}>{{ $cabang->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Menentukan radius lokasi kantor, zona waktu, dan rekap
                        cabang.</p>
                    @error('cabang_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Shift Kerja --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Shift Kerja <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <select name="shift_id" id="shift_id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('shift_id') border-red-500 @enderror">
                        <option value="">-- Tanpa Shift / Jadwal Fleksibel --</option>
                        @foreach($shifts as $shift)
                        @php
                            $optMasuk = \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i');
                            $optPulang = \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i');
                            $optCrossDay = \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i:s') < \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i:s');
                        @endphp
                        <option value="{{ $shift->id }}"
                            data-name="{{ $shift->nama_shift }}"
                            data-hours="{{ $optMasuk }} - {{ $optPulang }}"
                            data-cross-day="{{ $optCrossDay ? '1' : '0' }}"
                            data-session-mode="{{ $shift->session_mode ?? 'follow_division' }}"
                            {{ old('shift_id', $employee->shift_id ?? '') == $shift->id ? 'selected' : '' }}>
                            {{ $shift->nama_shift }} ({{ $optMasuk }} - {{ $optPulang }}){{ $optCrossDay ? ' — Lintas Hari' : '' }}
                        </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Dipakai untuk menghitung keterlambatan dan pulang cepat.
                    </p>
                    @error('shift_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Role --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Role Akses Sistem <span class="text-rose-500">*</span>
                    </label>
                    <select name="role_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('role_id') border-red-500 @enderror">
                        <option value="">Pilih Role</option>
                        @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ old('role_id', $employee->user->id_roles ?? '') == $role->id
                            ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">
                        <strong>Karyawan</strong>: hanya pengajuan &amp; data sendiri. <strong>Atasan</strong>:
                        pengajuan sendiri + menu persetujuan &amp; cek tim.
                    </p>
                    @error('role_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Catatan Alur Persetujuan --}}
                <div class="md:col-span-2 lg:col-span-2 flex items-center">
                    <div
                        class="w-full rounded-2xl border border-emerald-200/80 bg-emerald-50/60 p-3.5 text-xs text-emerald-950">
                        <div class="flex items-start gap-2.5">
                            <span
                                class="material-symbols-outlined text-emerald-700 text-lg shrink-0 mt-0.5">route</span>
                            <div class="space-y-1">
                                <p class="font-bold text-emerald-900">Cara Kerja Jalur Persetujuan</p>
                                <p class="text-emerald-800 leading-relaxed">
                                    1. <strong>Custom Rute Approval</strong> aktif diprioritaskan paling awal.
                                    2. Jika <strong>Atasan Langsung</strong> diisi, jalur mengikuti rantai atasan
                                    tersebut.
                                    3. Jika <strong>Atasan Langsung</strong> dikosongkan, sistem membaca jenjang dari
                                    <strong>Posisi / Jabatan</strong> &amp; <strong>Divisi</strong> yang sama
                                    (Staff/Lapangan &rarr; SPV/Kepala Gudang/Manager; SPV/Kepala Gudang &rarr;
                                    Manager/Head), lalu ke <strong>Owner BD</strong> atau <strong>Owner Utama</strong>
                                    (atau menggunakan <strong>Custom Rute Approval</strong> bila SPV/Kepala Gudang belum
                                    memiliki Manager/Head di divisinya).
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Lokasi Absen --}}
                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Pengaturan Lokasi Absen (GPS) <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="is_office_bound" value="1" class="peer sr-only" {{
                                old('is_office_bound', $employee->is_office_bound ?? 1) == 1 ? 'checked' : '' }}>
                            <div
                                class="p-3.5 rounded-2xl border-2 border-gray-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/50 transition-colors">
                                <p class="font-bold text-gray-800 text-sm">On Lokasi (Kantor)</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Wajib absen di dalam radius GPS cabang (meskipun Divisi Lapangan / Multi-Sesi). Di luar radius otomatis menunggu approval &amp; wajib alasan.
                                </p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="is_office_bound" value="0" class="peer sr-only" {{
                                old('is_office_bound', $employee->is_office_bound ?? 1) == 0 ? 'checked' : '' }}>
                            <div
                                class="p-3.5 rounded-2xl border-2 border-gray-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/50 transition-colors">
                                <p class="font-bold text-gray-800 text-sm">Off Lokasi (Lapangan)</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Bisa absen di luar radius kantor tanpa approval; titik GPS tetap dicatat untuk pemantauan.
                                </p>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Mode Sesi Absen (Override per Karyawan) --}}
                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Mode Sesi Absen (Harian)
                    </label>
                    @php
                    $selectedSessionMode = old('session_mode', $employee->session_mode ?? 'follow_division');
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="session_mode" value="follow_division" class="peer sr-only" {{
                                $selectedSessionMode === 'follow_division' ? 'checked' : '' }}>
                            <div
                                class="p-3.5 rounded-2xl border-2 border-gray-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/50 transition-colors h-full">
                                <p class="font-bold text-gray-800 text-sm">Ikuti Aturan Divisi</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Otomatis mengikuti pengaturan Shift atau status Divisi Lapangan.
                                </p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="session_mode" value="single" class="peer sr-only" {{
                                $selectedSessionMode === 'single' ? 'checked' : '' }}>
                            <div
                                class="p-3.5 rounded-2xl border-2 border-gray-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/50 transition-colors h-full">
                                <p class="font-bold text-gray-800 text-sm">1x Masuk - Pulang (Reguler)</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Dibatasi maksimal 1 sesi masuk &amp; pulang per hari (meski di Divisi Lapangan).
                                </p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="session_mode" value="multi" class="peer sr-only" {{
                                $selectedSessionMode === 'multi' ? 'checked' : '' }}>
                            <div
                                class="p-3.5 rounded-2xl border-2 border-gray-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/50 transition-colors h-full">
                                <p class="font-bold text-gray-800 text-sm">Multi-Sesi / Berkali-kali</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Boleh absen masuk–keluar berkali-kali dalam sehari setelah check-out.
                                </p>
                            </div>
                        </label>
                    </div>
                    @error('session_mode') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror

                    {{-- Ringkasan Aturan Absensi Efektif (Dinamis) --}}
                    <div id="attendance-rule-summary"
                        class="mt-3.5 rounded-2xl border border-sky-200/80 bg-sky-50/70 p-4 text-xs text-slate-800">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-sky-700 text-lg shrink-0 mt-0.5">fact_check</span>
                            <div class="flex-1 space-y-1.5">
                                <p class="font-bold text-sky-900">Ringkasan Aturan Absensi Efektif Karyawan Ini</p>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 pt-0.5">
                                    <div class="rounded-xl bg-white/90 border border-sky-100 px-3 py-2">
                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Jadwal Kerja</span>
                                        <span id="rule-summary-schedule" class="font-bold text-slate-800">-</span>
                                    </div>
                                    <div class="rounded-xl bg-white/90 border border-sky-100 px-3 py-2">
                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Mode Sesi Efektif</span>
                                        <span id="rule-summary-session" class="font-bold text-slate-800">-</span>
                                    </div>
                                    <div class="rounded-xl bg-white/90 border border-sky-100 px-3 py-2">
                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Validasi Radius GPS</span>
                                        <span id="rule-summary-gps" class="font-bold text-slate-800">-</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pendidikan --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Pendidikan Terakhir
                    </label>
                    <input type="text" name="education" value="{{ old('education', $employee->education ?? '') }}"
                        placeholder="Contoh: S1 Teknik"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('education') border-red-500 @enderror">
                    @error('education') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Tanggal Bergabung --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Tanggal Bergabung
                    </label>
                    <input type="date" name="join_date"
                        value="{{ old('join_date', $employee->join_date ? \Carbon\Carbon::parse($employee->join_date)->format('Y-m-d') : date('Y-m-d')) }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('join_date') border-red-500 @enderror">
                    <p class="text-[11px] text-gray-400 mt-1">Dipakai sebagai acuan masa kerja dan hitungan cuti.</p>
                    @error('join_date') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Password Baru --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Password Baru <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <div class="relative">
                        <input type="password" name="password" id="password"
                            placeholder="Kosongkan jika tidak ingin mengganti" autocomplete="new-password"
                            class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800 @error('password') border-red-500 @enderror">
                        <button type="button" onclick="togglePasswordVisibility('password', 'icon-password')"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-emerald-700 transition focus:outline-none"
                            title="Lihat / Sembunyikan Password Baru" aria-label="Lihat atau sembunyikan password baru">
                            <span id="icon-password" class="material-symbols-outlined text-xl">visibility</span>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">Isi hanya jika ingin mengganti password login.</p>
                    @error('password') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Konfirmasi Password --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                        Konfirmasi Password Baru
                    </label>
                    <div class="relative">
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            placeholder="Ulangi password baru" autocomplete="new-password"
                            class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800">
                        <button type="button"
                            onclick="togglePasswordVisibility('password_confirmation', 'icon-password-confirmation')"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-emerald-700 transition focus:outline-none"
                            title="Lihat / Sembunyikan Konfirmasi Password Baru"
                            aria-label="Lihat atau sembunyikan konfirmasi password baru">
                            <span id="icon-password-confirmation"
                                class="material-symbols-outlined text-xl">visibility</span>
                        </button>
                    </div>
                </div>

                {{-- Avatar & Face API --}}
                <div class="md:col-span-2 lg:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                            Foto Profil &amp; Referensi Wajah
                        </label>
                        @if(!empty($employee->face_descriptor))
                        <span
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                            <span class="material-symbols-outlined text-[14px]">verified_user</span>
                            Wajah Terverifikasi
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">
                            <span class="material-symbols-outlined text-[14px]">face_retouching_off</span>
                            Wajah Belum Terdaftar
                        </span>
                        @endif
                    </div>
                    <div
                        class="flex flex-col sm:flex-row items-center gap-4 p-4 bg-gray-50/80 rounded-2xl border border-gray-200/80">
                        @php
                        $avatarUrl = $employee->user && $employee->user->avatar_url
                        ? asset('storage/karyawan/' . $employee->user->avatar_url)
                        : 'https://ui-avatars.com/api/?name=' . urlencode($employee->name ?? '') .
                        '&background=047857&color=fff&size=80';
                        @endphp
                        <img src="{{ $avatarUrl }}" alt="Avatar"
                            class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-sm shrink-0"
                            id="avatarPreview">
                        <div class="flex-1 w-full">
                            <input type="file" name="avatar_url" accept="image/*" id="avatarInput"
                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 cursor-pointer">
                            <p class="text-xs text-gray-400 mt-1">
                                Maksimal 2MB, format: JPG, PNG, WebP. Unggah foto baru jika ingin mengganti foto profil
                                dan data pemindaian wajah.
                            </p>
                            <div id="face-loading-text" class="hidden mt-2 p-2.5 rounded-xl border text-xs font-medium">
                            </div>
                            @error('avatar_url') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                            @error('face_descriptor') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-wrap items-center justify-end gap-3 pt-5 border-t border-gray-100">
                <a href="{{ route($routePrefix . 'employees.index') }}"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-600 font-semibold hover:bg-gray-50 transition-colors text-sm">
                    <span class="material-symbols-outlined text-base">close</span>
                    Batal
                </a>
                <button type="submit" id="submitBtn"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl shadow-sm transition-colors text-sm">
                    <span class="material-symbols-outlined text-base">save</span>
                    Update Data
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script type="application/json"
    id="atasan-options-data">{!! json_encode($atasanOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
<script type="application/json"
    id="init-atasan-data">{!! json_encode($initAtasan, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
<script defer src="{{ asset('js/face-api.min.js') }}"></script>
<script>
    (function hydrateAtasanGlobals() {
        const optionsEl = document.getElementById('atasan-options-data');
        const initEl = document.getElementById('init-atasan-data');
        try {
            window.__atasanOptions = optionsEl ? JSON.parse(optionsEl.textContent || '[]') : [];
        } catch (e) {
            window.__atasanOptions = [];
        }
        try {
            window.__initAtasanId = initEl ? JSON.parse(initEl.textContent || '""') : '';
        } catch (e) {
            window.__initAtasanId = '';
        }
    })();

    function atasanCombobox({ options, initialValue, defaultLabel }) {
        return {
            options: Array.isArray(options) ? options : [],
            selectedId: String(initialValue || ''),
            defaultLabel: defaultLabel || '-- Kosongkan (Otomatis per Divisi & Posisi) --',
            open: false,
            search: '',
            jenjangFilter: 'ALL',
            highlightedIndex: 0,
            get selectedOption() {
                return this.options.find((item) => String(item.id) === String(this.selectedId)) || null;
            },
            get selectedSummary() {
                if (!this.selectedOption) return this.defaultLabel;
                return `${this.selectedOption.name} (${this.selectedOption.nip}) · [${this.selectedOption.level_badge}] ${this.selectedOption.division}`;
            },
            get filteredOptions() {
                const q = String(this.search || '').trim().toLowerCase();
                const terms = q ? q.split(/\s+/).filter(Boolean) : [];

                return this.options.filter((item) => {
                    if (this.jenjangFilter !== 'ALL' && item.filter_key !== this.jenjangFilter) {
                        return false;
                    }
                    if (terms.length > 0) {
                        return terms.every((t) => item.search_text.includes(t));
                    }
                    return true;
                });
            },
            setJenjangFilter(filterKey) {
                this.jenjangFilter = filterKey;
                this.highlightedIndex = 0;
                this.$nextTick(() => this.scrollHighlightedIntoView());
            },
            openDropdown() {
                this.open = true;
                this.search = '';
                this.jenjangFilter = 'ALL';
                this.highlightedIndex = 0;
            },
            toggleDropdown() {
                if (this.open) {
                    this.close();
                } else {
                    this.openDropdown();
                    this.$nextTick(() => this.$refs.searchInput?.focus());
                }
            },
            close() {
                this.open = false;
                this.search = '';
            },
            emitChange() {
                this.$nextTick(() => {
                    if (this.$refs.hiddenInput) {
                        this.$refs.hiddenInput.value = this.selectedId;
                        this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            },
            selectOption(opt) {
                this.selectedId = String(opt.id);
                this.close();
                this.emitChange();
            },
            clearSelection() {
                this.selectedId = '';
                this.close();
                this.emitChange();
            },
            scrollHighlightedIntoView() {
                const container = this.$refs.listContainer;
                if (!container) return;
                const el = container.querySelector(`[data-idx="${this.highlightedIndex}"]`);
                if (el) el.scrollIntoView({ block: 'nearest' });
            },
            moveHighlight(step) {
                if (!this.open) this.open = true;
                const total = this.filteredOptions.length;
                if (total === 0) return;
                this.highlightedIndex = (this.highlightedIndex + step + total) % total;
                this.$nextTick(() => this.scrollHighlightedIntoView());
            },
            selectHighlighted() {
                if (!this.open) return;
                const target = this.filteredOptions[this.highlightedIndex];
                if (target) {
                    this.selectOption(target);
                }
            }
        };
    }

    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.textContent = 'visibility_off';
        } else {
            input.type = 'password';
            icon.textContent = 'visibility';
        }
    }

    const avatarInput = document.getElementById('avatarInput');
    const avatarPreview = document.getElementById('avatarPreview');
    const faceLoadingText = document.getElementById('face-loading-text');
    const submitBtn = document.getElementById('submitBtn');

    document.addEventListener('DOMContentLoaded', () => {
        function updateAttendanceRuleSummary() {
            const divSelect = document.getElementById('division_id');
            const shiftSelect = document.getElementById('shift_id');
            const scheduleEl = document.getElementById('rule-summary-schedule');
            const sessionEl = document.getElementById('rule-summary-session');
            const gpsEl = document.getElementById('rule-summary-gps');
            if (!scheduleEl || !sessionEl || !gpsEl) return;

            const shiftOpt = shiftSelect && shiftSelect.selectedIndex >= 0 ? shiftSelect.options[shiftSelect.selectedIndex] : null;
            const hasShift = !!(shiftSelect && shiftSelect.value);
            const isCrossDay = shiftOpt?.dataset?.crossDay === '1';
            const shiftMode = shiftOpt?.dataset?.sessionMode || 'follow_division';

            if (hasShift && shiftOpt) {
                const name = shiftOpt.dataset.name || shiftOpt.textContent.trim();
                const hours = shiftOpt.dataset.hours || '';
                scheduleEl.textContent = isCrossDay
                    ? `${name} (${hours}) • Lintas Hari (+1 Hari)`
                    : `${name} (${hours})`;
            } else {
                scheduleEl.textContent = 'Jadwal Fleksibel (Tanpa Shift • Bebas jam, tanpa TL/PC, reset 16 jam)';
            }

            const empModeInput = document.querySelector('input[name="session_mode"]:checked');
            const empMode = empModeInput ? empModeInput.value : 'follow_division';
            const divOpt = divSelect && divSelect.selectedIndex >= 0 ? divSelect.options[divSelect.selectedIndex] : null;
            const isDivLapangan = divOpt?.dataset?.isLapangan === '1';

            let effectiveMulti = false;
            let sourceText = 'Mengikuti Divisi';
            if (empMode === 'multi' || empMode === 'single') {
                effectiveMulti = (empMode === 'multi');
                sourceText = 'Override Karyawan';
            } else if (hasShift && (shiftMode === 'multi' || shiftMode === 'single')) {
                effectiveMulti = (shiftMode === 'multi');
                sourceText = 'Override Shift';
            } else {
                effectiveMulti = isDivLapangan;
                sourceText = divSelect && divSelect.value ? 'Mengikuti Divisi' : 'Default (Pilih Divisi)';
            }
            sessionEl.textContent = (effectiveMulti ? 'Multi-Sesi / Berkali-kali' : '1x Masuk - Pulang (Reguler)') + ` (${sourceText})`;

            const gpsInput = document.querySelector('input[name="is_office_bound"]:checked');
            const isOfficeBound = gpsInput ? gpsInput.value === '1' : true;
            gpsEl.textContent = isOfficeBound
                ? 'On Lokasi (Wajib dalam radius cabang / approval jika di luar)'
                : 'Off Lokasi (Bebas radius cabang, titik GPS tetap dicatat)';
        }

        const divSelect = document.getElementById('division_id');
        const shiftSelect = document.getElementById('shift_id');
        if (divSelect) divSelect.addEventListener('change', updateAttendanceRuleSummary);
        if (shiftSelect) shiftSelect.addEventListener('change', updateAttendanceRuleSummary);
        document.querySelectorAll('input[name="session_mode"], input[name="is_office_bound"]').forEach((el) => {
            el.addEventListener('change', updateAttendanceRuleSummary);
        });
        updateAttendanceRuleSummary();

        if (!avatarInput || !avatarPreview || !faceLoadingText || !submitBtn) return;

        const MODEL_URL = '{{ asset("face-api-model") }}';
        let faceModelsPromise = null;

        function ensureFaceModels() {
            if (faceModelsPromise) return faceModelsPromise;
            faceModelsPromise = (async () => {
                if (typeof faceapi === 'undefined') throw new Error('Face API belum dimuat');
                if (faceapi.tf) {
                    try {
                        if (faceapi.tf.getBackend() !== 'webgl') {
                            await faceapi.tf.setBackend('webgl');
                            await faceapi.tf.ready();
                        }
                    } catch (_) { }
                }
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                    faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                    faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
                ]);
                return true;
            })().catch((err) => {
                faceModelsPromise = null;
                throw err;
            });
            return faceModelsPromise;
        }

        function downscaleImageToCanvas(img, maxDim = 320) {
            const origW = img.naturalWidth || img.width || 320;
            const origH = img.naturalHeight || img.height || 320;
            const scale = Math.min(1, maxDim / Math.max(origW, origH));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(origW * scale));
            canvas.height = Math.max(1, Math.round(origH * scale));
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            return canvas;
        }

        // Preload paralel di latar belakang agar siap saat admin memilih foto
        ensureFaceModels().catch((error) => console.error('Gagal memuat model Face API', error));

        avatarInput.addEventListener('change', async function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) { avatarPreview.src = event.target.result; };
                reader.readAsDataURL(file);

                submitBtn.disabled = true;
                faceLoadingText.classList.remove('hidden');
                faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-medium';
                faceLoadingText.innerHTML = 'Sedang memindai wajah...';
                document.getElementById('face_descriptor').value = "";

                try {
                    await ensureFaceModels();
                    const img = await faceapi.bufferToImage(file);
                    const aiCanvas = downscaleImageToCanvas(img, 320);
                    const opts = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.45 });
                    const detection = await faceapi
                        .detectSingleFace(aiCanvas, opts)
                        .withFaceLandmarks(true)
                        .withFaceDescriptor();

                    if (detection) {
                        document.getElementById('face_descriptor').value = JSON.stringify(Array.from(detection.descriptor));
                        submitBtn.disabled = false;
                        faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-medium';
                        faceLoadingText.innerHTML = 'Wajah berhasil dideteksi!';
                    } else {
                        submitBtn.disabled = true;
                        faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs font-medium';
                        faceLoadingText.innerHTML = 'Wajah tidak terdeteksi. Gunakan foto yang lebih jelas.';
                    }
                } catch (err) {
                    submitBtn.disabled = true;
                    faceLoadingText.className = 'mt-2 p-2.5 rounded-xl border border-amber-200 bg-amber-50 text-amber-700 text-xs font-medium';
                    faceLoadingText.innerHTML = 'Gagal memproses gambar.';
                }
            } else {
                submitBtn.disabled = false;
                faceLoadingText.classList.add('hidden');
                document.getElementById('face_descriptor').value = "";
            }
        });
    });
</script>
@endpush
@endsection
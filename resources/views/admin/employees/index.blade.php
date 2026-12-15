@extends('layouts.app')

@section('title', 'Manajemen Karyawan')

@php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
$totalEmployees = $employees->total();
$activeOnPage = $employees->getCollection()->where('status', 'Aktif')->count();
$officeBoundOnPage = $employees->getCollection()->where('is_office_bound', true)->count();
@endphp

@section('content')
<div class="w-full space-y-6">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">groups</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Manajemen Karyawan &amp; Atasan
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            MASTER DATA
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Kelola data karyawan dan atasan, penempatan cabang/divisi, shift, serta status lokasi absen.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'employees.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">add</span>
                    Tambah Karyawan / Atasan
                </a>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
    <div
        class="flex items-center gap-2.5 rounded-xl sm:rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 px-3.5 py-2.5 sm:p-4 text-xs sm:text-sm font-medium text-emerald-800 shadow-sm">
        <span class="material-symbols-outlined text-[18px] sm:text-base text-emerald-600 shrink-0">check_circle</span>
        <span class="flex-1 min-w-0 leading-snug">{!! session('success') !!}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div
        class="flex items-center gap-2.5 rounded-xl sm:rounded-2xl border border-red-200 dark:border-red-800 bg-red-50 px-3.5 py-2.5 sm:p-4 text-xs sm:text-sm font-medium text-red-700 shadow-sm">
        <span class="material-symbols-outlined text-[18px] sm:text-base text-red-600 shrink-0">error</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    <!-- SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div
            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">TOTAL PEGAWAI</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $totalEmployees }}</p>
                <p class="mt-1 text-xs text-gray-500">Karyawan &amp; atasan terdaftar</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">badge</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-teal-100 bg-teal-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">STATUS AKTIF</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $activeOnPage }}</p>
                <p class="mt-1 text-xs text-gray-500">Pegawai aktif di halaman ini</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">verified_user</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-blue-100 bg-blue-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">ON LOKASI</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $officeBoundOnPage }}</p>
                <p class="mt-1 text-xs text-gray-500">Wajib radius kantor (halaman ini)</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">location_on</span>
            </div>
        </div>
    </div>

    <!-- SECTION HEADER & FILTER BAR -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">DAFTAR KARYAWAN &amp; ATASAN
                </h2>
            </div>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                {{ $totalEmployees }} data &bull; Halaman {{ $employees->currentPage() }}
            </span>
        </div>

        <div class="rounded-2xl border border-gray-200/80 bg-white p-3.5 shadow-sm">
            <form method="GET" action="{{ route($routePrefix . 'employees.index') }}"
                class="flex flex-col sm:flex-row gap-3 items-center">
                <div class="relative flex-1 w-full">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-gray-400">
                        <span class="material-symbols-outlined text-base">search</span>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari berdasarkan nama, NIP, posisi, divisi, atau cabang..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/70 py-2 pl-10 pr-4 text-xs text-gray-700 placeholder-gray-400 focus:border-emerald-500 focus:bg-white focus:outline-none">
                </div>
                <div class="flex gap-2 w-full sm:w-auto">
                    <button type="submit"
                        class="flex-1 sm:flex-none px-4 py-2 bg-emerald-700 text-white font-bold rounded-xl hover:bg-emerald-800 transition text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                        <span class="material-symbols-outlined text-sm">search</span> Cari
                    </button>
                    @if(request('search'))
                    <a href="{{ route($routePrefix . 'employees.index') }}"
                        class="flex-1 sm:flex-none px-4 py-2 bg-white border border-gray-200 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition text-xs flex items-center justify-center gap-1">
                        <span class="material-symbols-outlined text-sm">close</span> Reset
                    </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- TABLE / CARD LIST -->
    <div class="overflow-hidden rounded-2xl border border-gray-200/80 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
        {{-- MOBILE CARD LIST (< 768px) --}}
        <div class="block md:hidden space-y-3 p-3">
            @forelse($employees as $employee)
            @php
            $mAvatarUrl = $employee->user ? $employee->user->getAvatarUrl() : null;
            if (!$mAvatarUrl) {
                $mAvatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($employee->name ?? '') . '&background=047857&color=fff&size=40';
            }
            @endphp
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-3.5 shadow-sm space-y-2.5 text-slate-800 dark:text-slate-100">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ $mAvatarUrl }}" alt="Avatar"
                            class="w-10 h-10 rounded-full object-cover border border-gray-200 dark:border-slate-600 shrink-0">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 truncate">{{ $employee->name ?? '-' }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">NIP: {{ $employee->nip ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        @if($employee->status == 'Aktif')
                        <span class="inline-flex items-center rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-200">Aktif</span>
                        @else
                        <span class="inline-flex items-center rounded-full bg-red-100 dark:bg-red-900/50 px-2 py-0.5 text-[10px] font-bold text-red-700 dark:text-red-200">Resign</span>
                        @endif

                        @if($employee->is_office_bound)
                        <span class="inline-flex items-center rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[9.5px] font-bold text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700">On Lokasi</span>
                        @else
                        <span class="inline-flex items-center rounded-full bg-orange-50 dark:bg-orange-950/60 px-2 py-0.5 text-[9.5px] font-bold text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-700">Off Lokasi</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-100 dark:border-slate-700/80 px-2.5 py-2 text-[11px]">
                    <div class="min-w-0">
                        <p class="text-[9.5px] font-semibold text-slate-400 uppercase">Role &amp; Divisi</p>
                        <p class="font-bold text-slate-700 dark:text-slate-200 truncate mt-0.5">
                            {{ $employee->user?->role?->name ? ucfirst(strtolower($employee->user->role->name)) : '-' }}
                        </p>
                        <p class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">{{ $employee->division?->name ?? '-' }}</p>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[9.5px] font-semibold text-slate-400 uppercase">Cabang &amp; Shift</p>
                        <p class="font-bold text-slate-700 dark:text-slate-200 truncate mt-0.5">
                            {{ $employee->cabang?->name ?? $employee->user?->cabang?->name ?? '-' }}
                        </p>
                        <p class="text-[10.5px] text-emerald-700 dark:text-emerald-400 font-semibold truncate">
                            {{ $employee->shift?->nama_shift ?? 'Tanpa Shift' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 pt-0.5">
                    <a href="{{ route($routePrefix . 'employees.show', $employee->id) }}"
                        class="inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-2.5 py-1.5 text-[11px] font-bold text-slate-700 dark:text-slate-100 hover:bg-emerald-50 transition">
                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                        Detail
                    </a>
                    <a href="{{ route($routePrefix . 'employees.edit', $employee->id) }}"
                        class="inline-flex items-center gap-1 rounded-xl border border-amber-200 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/50 px-2.5 py-1.5 text-[11px] font-bold text-amber-700 dark:text-amber-300 hover:bg-amber-100 transition">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                        Edit
                    </a>
                    <button type="button"
                        onclick="openDeleteModal('{{ $employee->id }}', '{{ addslashes($employee->name) }}')"
                        class="inline-flex items-center gap-1 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/50 px-2.5 py-1.5 text-[11px] font-bold text-red-600 dark:text-red-300 hover:bg-red-100 transition cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">delete</span>
                        Hapus
                    </button>
                </div>
            </div>
            @empty
            <div class="px-4 py-10 text-center text-gray-400 dark:text-slate-500">
                <span class="material-symbols-outlined text-4xl block mb-2">folder_off</span>
                <p class="text-xs font-bold text-gray-700 dark:text-slate-300">Belum ada data karyawan atau atasan</p>
            </div>
            @endforelse
        </div>

        {{-- DESKTOP TABLE (>= 768px) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-emerald-800 text-[11px] font-bold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-5 py-3.5 w-14">NO</th>
                        <th class="px-5 py-3.5">FOTO</th>
                        <th class="px-5 py-3.5">NAMA / NIP</th>
                        <th class="px-5 py-3.5">ROLE, DIVISI &amp; SHIFT</th>
                        <th class="px-5 py-3.5">CABANG</th>
                        <th class="px-5 py-3.5 text-center">STATUS</th>
                        <th class="px-5 py-3.5 text-center">LOKASI</th>
                        <th class="px-5 py-3.5 text-center w-36">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($employees as $index => $employee)
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="px-5 py-4 font-semibold text-gray-500">{{ $employees->firstItem() + $index }}</td>
                        <td class="px-5 py-4">
                            @php
                            $avatarUrl = $employee->user ? $employee->user->getAvatarUrl() : null;
                            if (!$avatarUrl) {
                            $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($employee->name ?? '') .
                            '&background=047857&color=fff&size=36';
                            }
                            @endphp
                            <img src="{{ $avatarUrl }}" alt="Avatar"
                                class="w-9 h-9 rounded-full object-cover border border-gray-200 shadow-2xs">
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-bold text-gray-800">{{ $employee->name ?? '-' }}</p>
                            <p class="text-xs text-gray-500">{{ $employee->nip ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-gray-800 text-xs">{{ $employee->user?->role?->name ?
                                ucfirst(strtolower($employee->user->role->name)) : '-' }}</p>
                            <p class="text-xs text-gray-500">{{ $employee->division?->name ?? '-' }}</p>
                            <p
                                class="text-[11px] font-bold mt-1 inline-flex items-center gap-1 {{ $employee->shift ? 'text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md' : 'text-gray-400' }}">
                                <span class="material-symbols-outlined text-[12px]">schedule</span>
                                {{ $employee->shift?->nama_shift ?? 'Tanpa Shift' }}
                            </p>
                        </td>
                        <td class="px-5 py-4 text-xs font-medium text-gray-700">
                            {{ $employee->cabang?->name ?? $employee->user?->cabang?->name ?? '-' }}
                        </td>
                        <td class="px-5 py-4 text-center">
                            @if($employee->status == 'Aktif')
                            <span
                                class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">Aktif</span>
                            @else
                            <span
                                class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-700">Resign</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-center">
                            @if($employee->is_office_bound)
                            <span
                                class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 border border-emerald-200">On
                                Lokasi</span>
                            @else
                            <span
                                class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-1 text-xs font-bold text-orange-700 border border-orange-200">Off
                                Lokasi</span>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route($routePrefix . 'employees.show', $employee->id) }}"
                                    class="rounded-xl border border-gray-200 bg-white p-1.5 text-gray-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 transition"
                                    title="Detail">
                                    <span class="material-symbols-outlined text-base block">visibility</span>
                                </a>
                                <a href="{{ route($routePrefix . 'employees.edit', $employee->id) }}"
                                    class="rounded-xl border border-gray-200 bg-white p-1.5 text-amber-600 hover:border-amber-300 hover:bg-amber-50 transition"
                                    title="Edit">
                                    <span class="material-symbols-outlined text-base block">edit</span>
                                </a>
                                <button type="button"
                                    onclick="openDeleteModal('{{ $employee->id }}', '{{ addslashes($employee->name) }}')"
                                    class="rounded-xl border border-red-200 bg-red-50 p-1.5 text-red-600 hover:bg-red-100 transition"
                                    title="Hapus">
                                    <span class="material-symbols-outlined text-base block">delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-5 py-12 text-center text-gray-400">
                            <span class="material-symbols-outlined text-4xl block mb-2">folder_off</span>
                            <p class="text-sm font-bold text-gray-700">Belum ada data karyawan atau atasan</p>
                            <p class="text-xs text-gray-500 mt-1">Klik tombol <strong class="text-emerald-700">+ Tambah
                                    Karyawan / Atasan</strong> untuk menambahkan data baru.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
        <div class="border-t border-gray-100 bg-gray-50/40 px-5 py-3.5">
            {{ $employees->onEachSide(1)->links() }}
        </div>
        @endif
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div id="deleteModal"
    class="fixed inset-0 z-[99999] hidden items-center justify-center bg-gray-900/40 backdrop-blur-xs opacity-0 transition-opacity duration-200">
    <div class="bg-white rounded-2xl p-6 w-full max-w-md mx-4 shadow-2xl border border-gray-100 transform scale-95 transition-transform duration-200"
        id="deleteModalContent">
        <div
            class="flex items-center justify-center w-14 h-14 rounded-2xl bg-red-50 border border-red-100 mb-4 mx-auto">
            <span class="material-symbols-outlined text-3xl text-red-600">warning</span>
        </div>
        <h3 class="text-lg font-bold text-center text-gray-800 mb-1.5">Hapus Data?</h3>
        <p class="text-center text-gray-500 mb-6 text-xs leading-relaxed">
            Apakah Anda yakin ingin menghapus data <strong id="deleteEmployeeName"
                class="text-gray-800 text-sm"></strong>?
            <br>Tindakan ini tidak dapat dibatalkan.
        </p>
        <div class="flex gap-3 justify-center">
            <button type="button" onclick="closeDeleteModal()"
                class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition flex-1 text-xs">
                Batal
            </button>
            <form id="deleteForm" method="POST" class="flex-1 m-0">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="w-full px-5 py-2.5 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition shadow-2xs text-xs">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openDeleteModal(id, name) {
        const modal = document.getElementById('deleteModal');
        const content = document.getElementById('deleteModalContent');
        const nameSpan = document.getElementById('deleteEmployeeName');
        const form = document.getElementById('deleteForm');

        nameSpan.textContent = name;
        const baseUrl = "{{ route($routePrefix . 'employees.destroy', ':id') }}";
        form.action = baseUrl.replace(':id', id);

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        setTimeout(() => {
            modal.classList.remove('opacity-0');
            content.classList.remove('scale-95');
            content.classList.add('scale-100');
        }, 10);
    }

    function closeDeleteModal() {
        const modal = document.getElementById('deleteModal');
        const content = document.getElementById('deleteModalContent');

        modal.classList.add('opacity-0');
        content.classList.remove('scale-100');
        content.classList.add('scale-95');

        setTimeout(() => {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }, 200);
    }
</script>
@endpush
@endsection
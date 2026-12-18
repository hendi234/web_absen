@extends('layouts.app')

@section('title', 'Detail Karyawan')

@php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
@endphp

@section('content')
<div class="w-full space-y-6">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . 'employees.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Detail Karyawan / Atasan
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            {{ strtoupper($employee->status ?? 'AKTIF') }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Informasi lengkap <strong class="text-white">"{{ $employee->name ?? '' }}"</strong> beserta
                        divisi, cabang, dan shift kerja.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'employees.edit', $employee->id) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">edit</span>
                    Edit Data
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI: PROFIL RINGKAS (4 KOLOM) -->
        <div class="lg:col-span-4 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
            <div class="bg-emerald-700 px-5 py-3 text-center">
                <span class="text-xs font-bold uppercase tracking-wider text-white">PROFIL PEGAWAI</span>
            </div>

            <div class="p-6">
                <div class="text-center pb-5 border-b border-gray-100">
                    @php
                    $avatarUrl = $employee->user && $employee->user->avatar_url
                    ? asset('storage/karyawan/' . $employee->user->avatar_url)
                    : 'https://ui-avatars.com/api/?name=' . urlencode($employee->name ?? '') .
                    '&background=047857&color=fff&size=120';
                    @endphp
                    <img src="{{ $avatarUrl }}" alt="Avatar"
                        class="w-24 h-24 mx-auto rounded-full object-cover border-2 border-emerald-200 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-800 mt-3">{{ $employee->name ?? '-' }}</h2>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $employee->position ?? '-' }}</p>
                    <div class="mt-2 flex flex-wrap items-center justify-center gap-1.5">
                        <span
                            class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">
                            {{ $employee->user?->role?->name ? ucfirst(strtolower($employee->user->role->name)) : 'Pegawai'
                            }}
                        </span>
                        @if(!empty($employee->face_descriptor))
                        <span
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                            <span class="material-symbols-outlined text-[13px]">verified_user</span>
                            Wajah Terverifikasi
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">
                            <span class="material-symbols-outlined text-[13px]">face_retouching_off</span>
                            Wajah Belum Terdaftar
                        </span>
                        @endif
                    </div>
                </div>

                <div class="mt-4 space-y-2.5 text-xs">
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500">NIP</span>
                        <span class="font-bold text-gray-800">{{ $employee->nip ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500">Email</span>
                        <span class="font-medium text-gray-800 text-right break-all">{{ $employee->email ?? '-'
                            }}</span>
                    </div>
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500">Divisi</span>
                        <span class="font-semibold text-gray-800 text-right">{{ $employee->division?->name ?? '-'
                            }}</span>
                    </div>
                    <div class="flex justify-between gap-3 py-2">
                        <span class="text-gray-500">Cabang</span>
                        <span class="font-semibold text-gray-800 text-right">{{ $employee->user?->cabang?->name ?? '-'
                            }}</span>
                    </div>
                </div>

                <div class="mt-5 flex gap-2">
                    <a href="{{ route($routePrefix . 'employees.edit', $employee->id) }}"
                        class="flex-1 text-center rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-800 transition">
                        Edit
                    </a>
                    <a href="{{ route($routePrefix . 'employees.index') }}"
                        class="flex-1 text-center rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-xs font-bold text-gray-700 hover:bg-gray-100 transition">
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: INFORMASI LENGKAP (8 KOLOM) -->
        <div class="lg:col-span-8 bg-white rounded-2xl p-6 shadow-sm border border-gray-200/80">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-5">
                <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-700">info</span>
                    Informasi Lengkap
                </h3>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                    ID #{{ $employee->id }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Nama Lengkap</p>
                    <p class="text-sm font-bold text-gray-800 mt-1">{{ $employee->name ?? '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">NIP</p>
                    <p class="text-sm font-bold text-gray-800 mt-1">{{ $employee->nip ?? '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Email</p>
                    <p class="text-sm font-semibold text-gray-800 mt-1 break-all">{{ $employee->email ?? '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Posisi / Jabatan</p>
                    <p class="text-sm font-semibold text-gray-800 mt-1">{{ $employee->position ?? '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Divisi</p>
                    <p class="text-sm font-semibold text-gray-800 mt-1">{{ $employee->division?->name ?? '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Cabang</p>
                    <p class="text-sm font-semibold text-gray-800 mt-1">{{ $employee->user?->cabang?->name ?? '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Shift Kerja</p>
                    @if($employee->shift)
                    <p class="text-sm font-bold text-emerald-700 mt-1">{{ $employee->shift->nama_shift }}</p>
                    @else
                    <p class="text-sm font-medium text-gray-400 mt-1">Tanpa Shift (Lapangan)</p>
                    @endif
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Role</p>
                    <p class="text-sm font-semibold text-gray-800 mt-1">
                        {{ $employee->user?->role?->name ? ucfirst(strtolower($employee->user->role->name)) : '-' }}
                    </p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Status Pegawai</p>
                    <span
                        class="inline-block mt-1.5 px-2.5 py-1 {{ $employee->status == 'Aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }} text-xs font-bold rounded-full">
                        {{ $employee->status ?? 'Aktif' }}
                    </span>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Lokasi Absen</p>
                    <span
                        class="inline-block mt-1.5 px-2.5 py-1 {{ $employee->is_office_bound ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-orange-50 text-orange-700 border border-orange-200' }} text-xs font-bold rounded-full">
                        {{ $employee->is_office_bound ? 'On Lokasi (Kantor)' : 'Off Lokasi (Lapangan)' }}
                    </span>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Mode Sesi Absen</p>
                    @php
                        $effectiveMulti = app(\App\Services\AttendanceService::class)->isMultiSessionAllowed($employee);
                    @endphp
                    <span
                        class="inline-block mt-1.5 px-2.5 py-1 {{ $effectiveMulti ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }} text-xs font-bold rounded-full">
                        {{ $employee->session_mode_label }}
                    </span>
                    <p class="text-[11px] text-gray-400 mt-1">
                        Efektif: {{ $effectiveMulti ? 'Multi-Sesi (Berkali-kali)' : '1x Masuk - Pulang (Reguler)' }}
                    </p>
                </div>

                <div class="p-4 bg-gray-50/80 rounded-xl border border-gray-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Verifikasi Wajah</p>
                    @if(!empty($employee->face_descriptor))
                    <span
                        class="inline-flex items-center gap-1.5 mt-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-full">
                        <span class="material-symbols-outlined text-sm">verified_user</span>
                        Wajah Terverifikasi
                    </span>
                    @else
                    <span
                        class="inline-flex items-center gap-1.5 mt-1.5 px-3 py-1 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold rounded-full">
                        <span class="material-symbols-outlined text-sm">face_retouching_off</span>
                        Wajah Belum Terdaftar
                    </span>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
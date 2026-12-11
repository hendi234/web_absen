@extends('layouts.app')

@section('title', 'Edit Divisi')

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
                <a href="{{ route($routePrefix . 'divisions.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Edit Divisi
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            PERBARUI DIVISI
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Perbarui data divisi <strong class="text-white">"{{ $division->name }}"</strong> beserta
                        pengaturan operasionalnya.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'divisions.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Divisi
                </a>
            </div>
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

    <!-- FORM 2 KOLOM -->
    <form action="{{ route($routePrefix . 'divisions.update', $division->id) }}" method="POST"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        <!-- KOLOM KIRI: FORM UTAMA (8 KOLOM) -->
        <div class="lg:col-span-8 space-y-6 rounded-2xl border border-gray-200/80 bg-white p-6 md:p-7 shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-gray-800">Informasi & Pengaturan Divisi</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Sesuaikan nama divisi dan opsi tipe absensi atau approval.
                    </p>
                </div>
                <span
                    class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                    * Wajib diisi
                </span>
            </div>

            <div>
                <label for="name" class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Nama Divisi <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $division->name) }}" required
                    placeholder="Contoh: Teknologi Informasi, HRD"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 placeholder-gray-400 outline-none transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 @error('name') border-red-500 @enderror">
                @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-3.5 pt-2">
                <label
                    class="flex items-start gap-3.5 rounded-xl border border-gray-200 bg-gray-50/60 p-4 cursor-pointer hover:border-emerald-300 hover:bg-emerald-50/20 transition">
                    <input type="checkbox" name="is_lapangan" id="is_lapangan" value="1" {{ old('is_lapangan',
                        $division->is_lapangan) ? 'checked' : '' }}
                    class="mt-0.5 h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500
                    cursor-pointer">
                    <div class="select-none">
                        <span class="block text-sm font-bold text-gray-800">Tandai sebagai Divisi Lapangan</span>
                        <span class="mt-0.5 block text-xs text-gray-500 leading-relaxed">
                            Jika dicentang, karyawan di divisi ini dapat melakukan absen masuk &amp; keluar berkali-kali
                            dalam sehari (sesi kerja). Jika tidak dicentang, karyawan hanya bisa absen 1x sehari.
                        </span>
                    </div>
                </label>

                <label
                    class="flex items-start gap-3.5 rounded-xl border border-amber-200 bg-amber-50/50 p-4 cursor-pointer hover:border-amber-300 transition">
                    <input type="checkbox" name="is_bd" id="is_bd" value="1" {{ old('is_bd', $division->is_bd) ?
                    'checked' : '' }}
                    class="mt-0.5 h-4 w-4 rounded border-amber-300 text-amber-600 focus:ring-amber-500 cursor-pointer">
                    <div class="select-none">
                        <span class="block text-sm font-bold text-gray-800">Tandai sebagai Divisi BD (Business
                            Development)</span>
                        <span class="mt-0.5 block text-xs text-gray-600 leading-relaxed">
                            Jika dicentang, seluruh pengajuan dan payroll karyawan divisi ini akan diarahkan ke Owner BD
                            untuk approval.
                        </span>
                    </div>
                </label>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-5">
                <a href="{{ route($routePrefix . 'divisions.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition">
                    <span class="material-symbols-outlined text-base">close</span>
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-800 transition">
                    <span class="material-symbols-outlined text-base">save</span>
                    Update Divisi
                </button>
            </div>
        </div>

        <!-- KOLOM KANAN: RINGKASAN (4 KOLOM) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                <div class="bg-emerald-700 px-5 py-3 text-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-white">INFORMASI DIVISI</span>
                </div>
                <div class="p-5 space-y-2.5 text-xs">
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <span class="text-gray-500">ID Divisi</span>
                        <span class="font-bold text-gray-800">#{{ $division->id }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <span class="text-gray-500">Karyawan Terdaftar</span>
                        <span class="font-bold text-emerald-700">{{ $division->employes_count ??
                            $division->employes->count() }} Orang</span>
                    </div>
                    <div class="flex justify-between py-2">
                        <span class="text-gray-500">Dibuat</span>
                        <span class="font-medium text-gray-800">{{ $division->created_at ?
                            $division->created_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
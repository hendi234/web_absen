@extends('layouts.app')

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
                <a href="{{ route($routePrefix . 'pengumuman.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Tambah Pengumuman
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            KONTEN BARU
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Publikasikan informasi, motivasi, atau pengumuman resmi kepada karyawan dan manager.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'pengumuman.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    Daftar Pengumuman
                </a>
            </div>
        </div>
    </div>

    <!-- ALERT ERROR -->
    @if($errors->any())
    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm">
        <div class="flex items-center gap-2 font-bold text-sm mb-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-600" viewBox="0 0 20 20"
                fill="currentColor">
                <path fill-rule="evenodd"
                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                    clip-rule="evenodd" />
            </svg>
            Terjadi kesalahan pengisian data:
        </div>
        <ul class="list-inside list-disc text-xs space-y-1 pl-1">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- GRID 2 KOLOM -->
    <form action="{{ route($routePrefix . 'pengumuman.store') }}" method="POST" enctype="multipart/form-data"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <!-- KOLOM KIRI: FORM UTAMA (8 KOLOM) -->
        <div class="lg:col-span-8 space-y-6 rounded-2xl border border-gray-200/80 bg-white p-6 md:p-7 shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-gray-800">Informasi Pengumuman</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Lengkapi detail konten, target penerima, dan lampiran
                        pendukung.</p>
                </div>
                <span
                    class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                    * Wajib diisi
                </span>
            </div>

            <!-- Judul -->
            <div>
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Judul Pengumuman <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="judul" value="{{ old('judul') }}" required maxlength="255"
                    placeholder="Contoh: Jadwal Libur Nasional & Cuti Bersama"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 placeholder-gray-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition">
            </div>

            <!-- Kategori & Target Role -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select name="kategori" required
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="MOTIVASI" @selected(old('kategori')==='MOTIVASI' )>Motivasi</option>
                        <option value="INFO" @selected(old('kategori')==='INFO' )>Info</option>
                        <option value="PENGUMUMAN" @selected(old('kategori')==='PENGUMUMAN' )>Pengumuman</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Target Penerima (Role) <span class="text-rose-500">*</span>
                    </label>
                    <select name="target_role" required
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition">
                        <option value="semua" @selected(old('target_role', 'semua' )==='semua' )>Semua Role (Karyawan &
                            Manager)</option>
                        <option value="karyawan" @selected(old('target_role')==='karyawan' )>Hanya Karyawan</option>
                        <option value="manager" @selected(old('target_role')==='manager' )>Hanya Manager</option>
                    </select>
                </div>
            </div>

            <!-- Target Divisi -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Target Divisi (Pilih satu atau lebih)
                    </label>
                    <label
                        class="inline-flex items-center gap-1.5 cursor-pointer bg-emerald-50 text-emerald-700 px-3 py-1 rounded-lg border border-emerald-200 hover:bg-emerald-100 transition">
                        <input type="checkbox" id="select_all_divisions"
                            class="w-3.5 h-3.5 rounded text-emerald-600 focus:ring-emerald-500 border-emerald-300">
                        <span class="text-xs font-bold">Pilih Semua</span>
                    </label>
                </div>

                <div
                    class="grid grid-cols-2 md:grid-cols-3 gap-2.5 p-3.5 border border-gray-200 rounded-xl bg-gray-50/60 max-h-56 overflow-y-auto">
                    @foreach($divisions ?? [] as $div)
                    <label
                        class="flex items-center gap-2 cursor-pointer p-2 rounded-lg bg-white border border-gray-100 hover:border-emerald-300 hover:bg-emerald-50/30 transition">
                        <input type="checkbox" name="target_division_ids[]" value="{{ $div->id }}"
                            @checked(in_array($div->id, old('target_division_ids', [])))
                        class="division-checkbox w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500
                        border-gray-300">
                        <span class="text-xs font-medium text-gray-700">{{ $div->name }}</span>
                    </label>
                    @endforeach
                </div>
                <p class="mt-1.5 text-xs text-gray-500">Biarkan kosong (tidak dicentang) jika pengumuman ditujukan untuk
                    semua divisi.</p>
            </div>

            <!-- Isi Pengumuman -->
            <div>
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Isi Pengumuman <span class="text-rose-500">*</span>
                </label>
                <textarea name="isi" rows="6" required placeholder="Tuliskan isi pengumuman secara lengkap dan jelas..."
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 placeholder-gray-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition">{{ old('isi') }}</textarea>
            </div>

            <!-- Lampiran Media (Gambar & PDF) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
                <div>
                    <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Gambar Pengumuman (Opsional)
                    </label>
                    <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 p-2.5 text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-emerald-700 transition">
                    <p class="mt-1.5 text-[11px] text-gray-500">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                        File PDF Lampiran (Opsional)
                    </label>
                    <input type="file" name="file_pdf" accept="application/pdf"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 p-2.5 text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-emerald-700 transition">
                    <p class="mt-1.5 text-[11px] text-gray-500">Format PDF. Maksimal 5 MB.</p>
                </div>
            </div>

            <!-- Link Video -->
            <div>
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Link Video YouTube / Google Drive (Opsional)
                </label>
                <input type="url" name="link_video" value="{{ old('link_video') }}"
                    placeholder="Contoh: https://www.youtube.com/watch?v=xxxx"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 placeholder-gray-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition">
                <p class="mt-1.5 text-xs text-gray-500">Jika menggunakan Google Drive, pastikan akses diatur ke "Siapa
                    saja yang memiliki link".</p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-5">
                <a href="{{ route($routePrefix . 'pengumuman.index') }}"
                    class="rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Simpan Pengumuman
                </button>
            </div>
        </div>

        <!-- KOLOM KANAN: PENGATURAN PUBLIKASI & CATATAN (4 KOLOM) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                <div class="bg-emerald-700 px-5 py-3 text-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-white">PENGATURAN PUBLIKASI</span>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                            Tanggal Publikasi
                        </label>
                        <input type="datetime-local" name="tanggal_publikasi" value="{{ old('tanggal_publikasi') }}"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-800 focus:border-emerald-500 focus:bg-white focus:outline-none transition">
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                            Status Tayang <span class="text-rose-500">*</span>
                        </label>
                        <select name="status_aktif" required
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm font-semibold text-gray-800 focus:border-emerald-500 focus:bg-white focus:outline-none transition">
                            <option value="1" @selected(old('status_aktif', '1' )==='1' )>Aktif (Langsung Tayang)
                            </option>
                            <option value="0" @selected(old('status_aktif')==='0' )>Nonaktif (Draft)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                <div class="flex items-center gap-2 text-sm font-bold text-gray-800 mb-3">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20"
                            fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                clip-rule="evenodd" />
                        </svg>
                    </span>
                    Catatan Publikasi
                </div>
                <ul class="space-y-2.5 text-xs text-gray-600 leading-relaxed">
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600"></span>
                        <span>Pengumuman berstatus <strong class="text-gray-800">Aktif</strong> akan langsung muncul di
                            dashboard karyawan sesuai target role dan divisi.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600"></span>
                        <span>Jika tidak ada divisi yang dicentang, informasi otomatis dikirimkan ke <strong
                                class="text-gray-800">seluruh divisi</strong>.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600"></span>
                        <span>Gunakan gambar rasio lanskap (16:9) agar tampilan banner tetap proporsional di
                            aplikasi.</span>
                    </li>
                </ul>
            </div>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectAll = document.getElementById('select_all_divisions');
        const checkboxes = document.querySelectorAll('.division-checkbox');

        if (selectAll && checkboxes.length > 0) {
            selectAll.addEventListener('change', function () {
                checkboxes.forEach(cb => {
                    cb.checked = this.checked;
                });
            });

            checkboxes.forEach(cb => {
                cb.addEventListener('change', function () {
                    const allChecked = Array.from(checkboxes).every(c => c.checked);
                    selectAll.checked = allChecked;
                });
            });
        }
    });
</script>
@endsection
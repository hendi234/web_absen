@extends('layouts.app')

@section('title', 'Edit Role')

@section('content')
<div class="w-full space-y-6">

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-5 sm:p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route('superadmin.roles.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white hover:bg-white/25 transition-colors"
                    title="Kembali ke daftar role">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Edit Role</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50">
                            PERBARUI DATA
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Perbarui informasi role <span class="font-bold text-white">"{{ $role->name }}"</span>.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route('superadmin.roles.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/25 transition-colors">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Role
                </a>
            </div>
        </div>
    </div>

    {{-- ALERT ERROR --}}
    @if($errors->any())
    <div
        class="rounded-2xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 p-4 text-rose-700 dark:text-rose-200 shadow-sm">
        <div class="flex items-center gap-2 font-bold text-sm mb-1.5">
            <span class="material-symbols-outlined text-lg text-rose-600 dark:text-rose-400">error</span>
            Terjadi kesalahan pembaruan data:
        </div>
        <ul class="list-inside list-disc text-xs space-y-1 pl-1">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- GRID 2 KOLOM --}}
    <form action="{{ route('superadmin.roles.update', $role->id) }}" method="POST"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        {{-- KOLOM KIRI: FORM UTAMA --}}
        <div
            class="lg:col-span-8 space-y-5 rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-5 sm:p-6 md:p-7 shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-700 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Informasi Role</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Sesuaikan nama role, guard, dan deskripsi sesuai kebutuhan.
                    </p>
                </div>
                <span
                    class="rounded-full bg-rose-50 dark:bg-rose-950/60 px-3 py-1 text-xs font-semibold text-rose-600 dark:text-rose-300 border border-rose-100 dark:border-rose-800 shrink-0">
                    * Wajib diisi
                </span>
            </div>

            {{-- Nama Role --}}
            <div>
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                    Nama Role <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name', $role->name) }}" required maxlength="255"
                    placeholder="Contoh: Super Admin, Manager, Staff"
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900 px-4 py-3 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-950 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition-colors @error('name') border-rose-500 @enderror">
                <p class="mt-1.5 text-xs text-slate-400 dark:text-slate-400">Nama role digunakan untuk mengidentifikasi hak akses user.</p>
                @error('name')
                <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Guard Name --}}
            <div>
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                    Guard Name
                </label>
                <input type="text" name="guard_name" value="{{ old('guard_name', $role->guard_name ?? 'web') }}" maxlength="255"
                    placeholder="web"
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900 px-4 py-3 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-950 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition-colors @error('guard_name') border-rose-500 @enderror">
                <p class="mt-1.5 text-xs text-slate-400 dark:text-slate-400">Default: <code class="font-semibold">web</code>. Biarkan default jika tidak yakin.</p>
                @error('guard_name')
                <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Deskripsi --}}
            <div>
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                    Deskripsi
                </label>
                <textarea name="desc" rows="4" placeholder="Deskripsi role (opsional)"
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900 px-4 py-3 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-950 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition-colors @error('desc') border-rose-500 @enderror">{{ old('desc', $role->desc) }}</textarea>
                @error('desc')
                <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 dark:border-slate-700 pt-5">
                <a href="{{ route('superadmin.roles.index') }}"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-5 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-base">save</span>
                    Update Role
                </button>
            </div>
        </div>

        {{-- KOLOM KANAN: INFO PENGGUNAAN --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm">
                <div class="bg-emerald-700 px-5 py-3 text-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-white">STATUS PENGGUNAAN</span>
                </div>
                <div class="p-5 space-y-3 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    <div class="flex items-center justify-between rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-800 p-3">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">Total Pengguna</span>
                        <span class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300">{{ $role->users()->count() }} user</span>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-base text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5">info</span>
                        <span>Perubahan nama atau deskripsi role tidak akan menghapus keterikatan user yang sudah memakai role ini.</span>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>
@endsection

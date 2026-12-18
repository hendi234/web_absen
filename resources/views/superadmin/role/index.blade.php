@extends('layouts.app')

@section('title', 'Manajemen Role')

@section('content')
<div class="w-full space-y-5">

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-5 sm:p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15">
                    <span class="material-symbols-outlined text-2xl text-white">admin_panel_settings</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Manajemen Role</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50">
                            AKSES &amp; HAK
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Kelola data role dan pembagian hak akses pengguna sistem.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route('superadmin.roles.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition-colors">
                    <span class="material-symbols-outlined text-base">add_circle</span>
                    Tambah Role
                </a>
            </div>
        </div>
    </div>

    {{-- FLASH MESSAGES --}}
    @if(session('success'))
    <div
        class="flex items-center gap-3 p-3.5 sm:p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-2xl text-emerald-800 dark:text-emerald-200 text-xs sm:text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-lg text-emerald-600 dark:text-emerald-400 shrink-0">check_circle</span>
        <span class="flex-1 min-w-0">{{ session('success') }}</span>
        <button type="button" onclick="this.closest('div').remove()"
            class="shrink-0 p-1 rounded-lg opacity-65 hover:opacity-100 cursor-pointer" aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-base">close</span>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div
        class="flex items-center gap-3 p-3.5 sm:p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-2xl text-rose-800 dark:text-rose-200 text-xs sm:text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-lg text-rose-600 dark:text-rose-400 shrink-0">error</span>
        <span class="flex-1 min-w-0">{{ session('error') }}</span>
        <button type="button" onclick="this.closest('div').remove()"
            class="shrink-0 p-1 rounded-lg opacity-65 hover:opacity-100 cursor-pointer" aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-base">close</span>
        </button>
    </div>
    @endif

    {{-- DATA CARD (DUAL LAYOUT: MOBILE CARD LIST + DESKTOP TABLE) --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden w-full">
        <div class="px-4 sm:px-5 py-3.5 border-b border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">DAFTAR ROLE SISTEM</h2>
            </div>
            <span class="rounded-full bg-slate-100 dark:bg-slate-700 px-3 py-1 text-xs font-semibold text-slate-600 dark:text-slate-300">
                {{ $roles->total() }} role
            </span>
        </div>

        {{-- MOBILE (< 768px): CARD LIST --}}
        <div class="block md:hidden p-3 space-y-3">
            @forelse($roles as $index => $role)
            @php
                $userCount = $role->users_count ?? $role->users->count();
            @endphp
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/50 p-3.5 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-950/60 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                {{ $roles->firstItem() + $index }}
                            </span>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">{{ $role->name }}</h3>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 line-clamp-2">
                            {{ $role->desc ?: 'Tidak ada deskripsi role.' }}
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                        {{ $userCount }} user
                    </span>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/70 dark:border-slate-700 text-xs">
                    <div class="flex items-center gap-2 text-slate-500 dark:text-slate-400">
                        <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold text-[11px] text-slate-600 dark:text-slate-300">
                            {{ $role->guard_name ?? 'web' }}
                        </span>
                        <span class="text-[11px]">{{ $role->created_at ? $role->created_at->translatedFormat('d M Y') : '-' }}</span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('superadmin.roles.show', $role->id) }}"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-emerald-700 dark:text-emerald-400 font-semibold text-xs hover:bg-emerald-50 dark:hover:bg-slate-700 transition-colors">
                            <span class="material-symbols-outlined text-sm">visibility</span>
                            Detail
                        </a>
                        <a href="{{ route('superadmin.roles.edit', $role->id) }}"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300 font-semibold text-xs hover:bg-amber-100 transition-colors">
                            <span class="material-symbols-outlined text-sm">edit</span>
                            Edit
                        </a>
                        @if($role->trashed())
                        <form action="{{ route('superadmin.roles.restore', $role->id) }}" method="POST" class="inline">
                            @csrf
                            @method('PUT')
                            <button type="submit"
                                class="inline-flex items-center p-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300"
                                title="Pulihkan"
                                onclick="return confirm('Pulihkan role {{ $role->name }}?')">
                                <span class="material-symbols-outlined text-sm">restore</span>
                            </button>
                        </form>
                        @else
                        <form action="{{ route('superadmin.roles.destroy', $role->id) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center p-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400"
                                title="Hapus"
                                onclick="return confirm('Yakin ingin menghapus role {{ $role->name }}?')">
                                <span class="material-symbols-outlined text-sm">delete</span>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="py-10 text-center text-slate-400 dark:text-slate-500">
                <span class="material-symbols-outlined text-4xl block mb-2">folder_off</span>
                <p class="text-sm font-medium">Belum ada data role</p>
            </div>
            @endforelse
        </div>

        {{-- DESKTOP (>= 768px): TABLE --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="bg-emerald-800 text-white">
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider w-14">#</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Nama Role</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Guard</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Jumlah User</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Dibuat</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 bg-white dark:bg-slate-800">
                    @forelse($roles as $index => $role)
                    @php
                        $userCount = $role->users_count ?? $role->users->count();
                    @endphp
                    <tr class="hover:bg-emerald-50/40 dark:hover:bg-slate-700/40 transition-colors">
                        <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 font-semibold text-xs">
                            {{ $roles->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span>
                                <div>
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $role->name }}</div>
                                    @if($role->desc)
                                    <div class="text-xs text-slate-400 dark:text-slate-400 line-clamp-1 max-w-xs">{{ $role->desc }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-0.5 bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-full text-xs font-semibold">
                                {{ $role->guard_name ?? 'web' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800 rounded-full text-xs font-bold">
                                {{ $userCount }} user
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 text-xs whitespace-nowrap">
                            {{ $role->created_at ? $role->created_at->translatedFormat('d M Y, H:i') : '-' }}
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center justify-center gap-1">
                                <a href="{{ route('superadmin.roles.show', $role->id) }}"
                                    class="p-1.5 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 transition-colors"
                                    title="Detail Role">
                                    <span class="material-symbols-outlined text-[18px]">visibility</span>
                                </a>
                                <a href="{{ route('superadmin.roles.edit', $role->id) }}"
                                    class="p-1.5 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-950/60 text-amber-600 dark:text-amber-400 transition-colors"
                                    title="Edit Role">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </a>
                                @if($role->trashed())
                                <form action="{{ route('superadmin.roles.restore', $role->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit"
                                        class="p-1.5 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 transition-colors cursor-pointer"
                                        title="Pulihkan"
                                        onclick="return confirm('Pulihkan role {{ $role->name }}?')">
                                        <span class="material-symbols-outlined text-[18px]">restore</span>
                                    </button>
                                </form>
                                @else
                                <form action="{{ route('superadmin.roles.destroy', $role->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="p-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/60 text-rose-500 dark:text-rose-400 transition-colors cursor-pointer"
                                        title="Hapus Role"
                                        onclick="return confirm('Yakin ingin menghapus role {{ $role->name }}?')">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-400 dark:text-slate-500">
                            <span class="material-symbols-outlined text-4xl block mb-2">folder_off</span>
                            Belum ada data role
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if($roles->hasPages())
        <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-700 bg-slate-50/40 dark:bg-slate-900/30">
            {{ $roles->links() }}
        </div>
        @endif
    </div>

</div>
@endsection

@extends('layouts.app')

@section('title', 'Manajemen Akun Sistem')

@section('content')
<div class="w-full space-y-5">

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">manage_accounts</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Manajemen Akun Sistem</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            AKSES &amp; ROLE
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Kelola akun akses Super Admin, Admin, Finance, dan Owner / Owner BD.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route('superadmin.users.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">person_add</span>
                    Tambah Akun Manajemen
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div
        class="flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div
        class="flex items-center gap-3 p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-base text-rose-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    {{-- Search Bar --}}
    <div class="bg-white rounded-2xl p-4 border border-gray-200/80 shadow-sm">
        <form method="GET" action="{{ route('superadmin.users.index') }}"
            class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <div class="relative flex-1 w-full">
                <span
                    class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari berdasarkan nama atau email..."
                    class="w-full pl-10 pr-4 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:bg-white outline-none text-sm text-gray-700 transition">
            </div>
            <div class="flex gap-2 w-full sm:w-auto">
                <button type="submit"
                    class="flex-1 sm:flex-none px-5 py-2.5 bg-emerald-700 text-white font-bold rounded-xl hover:bg-emerald-800 text-sm inline-flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-sm">search</span> Cari
                </button>
                @if(request('search'))
                <a href="{{ route('superadmin.users.index') }}"
                    class="flex-1 sm:flex-none px-4 py-2.5 bg-white border border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 text-sm inline-flex items-center justify-center gap-1.5 transition">
                    <span class="material-symbols-outlined text-sm">close</span> Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden w-full">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">DAFTAR AKUN MANAJEMEN</h2>
            </div>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                {{ $users->total() }} akun
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="bg-emerald-800 text-white">
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider w-14">#</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Nama</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Email Login</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Role &amp; Scope</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider">Cabang</th>
                        <th class="py-3.5 px-4 font-bold text-[11px] uppercase tracking-wider text-center w-28">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($users as $index => $user)
                    @php
                    $rawP = is_array($user->permissions) ? $user->permissions : (json_decode((string)
                    $user->permissions, true) ?? []);
                    $rNameLower = strtolower(trim($user->role?->name ?? ''));
                    $isMgmtRow = (int) ($user->id_roles ?? 0) === 5 || str_contains($rNameLower, 'owner') ||
                    str_contains($rNameLower, 'management') || str_contains($rNameLower, 'direktur');
                    $hasNonBd = !empty($rawP['scope_non_bd']);
                    $hasBd = !empty($rawP['scope_bd']);
                    @endphp
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="py-3.5 px-4 text-gray-500 font-semibold text-xs">{{ $users->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-4 font-bold text-gray-800 text-xs sm:text-sm">{{ $user->name }}</td>
                        <td class="py-3.5 px-4 text-gray-600 text-xs sm:text-sm">{{ $user->email }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span
                                    class="px-2.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold rounded-lg">
                                    {{ $user->role?->name ?? '-' }}
                                </span>
                                @if($isMgmtRow)
                                @if($hasBd)
                                <span class="px-2 py-0.5 bg-teal-100 text-teal-800 text-[11px] font-bold rounded-lg">
                                    Owner BD
                                </span>
                                @elseif($hasNonBd)
                                <span
                                    class="px-2 py-0.5 bg-emerald-100 text-emerald-800 text-[11px] font-bold rounded-lg">
                                    Owner
                                </span>
                                @endif
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-gray-600 text-xs sm:text-sm">{{ $user->cabang?->name ?? 'Semua
                            Cabang' }}</td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('superadmin.users.edit', $user->id) }}"
                                    class="p-1.5 rounded-xl border border-gray-200 bg-white hover:bg-amber-50 hover:border-amber-300 text-amber-600 transition"
                                    title="Edit">
                                    <span class="material-symbols-outlined text-base block">edit</span>
                                </a>
                                @if($user->id != auth()->id())
                                <form action="{{ route('superadmin.users.destroy', $user->id) }}" method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus akun manajemen ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="p-1.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 transition cursor-pointer"
                                        title="Hapus">
                                        <span class="material-symbols-outlined text-base block">delete</span>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-gray-400 text-xs">
                            Belum ada data akun manajemen
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50/40">
            {{ $users->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
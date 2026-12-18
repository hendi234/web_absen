@extends('layouts.app')

@section('title', 'Detail Role')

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
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Detail Role</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50">
                            #{{ $role->id }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Informasi lengkap dan daftar pengguna untuk role <span class="font-bold text-white">"{{ $role->name }}"</span>.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('superadmin.roles.edit', $role->id) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition-colors">
                    <span class="material-symbols-outlined text-base">edit</span>
                    Edit Role
                </a>
                <a href="{{ route('superadmin.roles.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/25 transition-colors">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Role
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- KARTU RINGKASAN ROLE --}}
        <div class="lg:col-span-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 p-5 sm:p-6 shadow-sm">
                <div class="text-center pb-5 border-b border-slate-100 dark:border-slate-700">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-emerald-700 to-teal-600 flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-3xl text-white">admin_panel_settings</span>
                    </div>
                    <h2 class="text-lg font-extrabold text-slate-800 dark:text-slate-100 mt-3.5">{{ $role->name }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Guard: {{ $role->guard_name ?? 'web' }}</p>
                    <div class="mt-3 inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800 rounded-full text-xs font-bold">
                        <span class="material-symbols-outlined text-sm">group</span>
                        {{ $role->users->count() }} User
                    </div>
                </div>

                @if($role->desc)
                <div class="py-3.5 border-b border-slate-100 dark:border-slate-700">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400 mb-1">Deskripsi</p>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $role->desc }}</p>
                </div>
                @endif

                <div class="mt-3 space-y-1 text-xs">
                    <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-700">
                        <span class="text-slate-500 dark:text-slate-400">ID Role</span>
                        <span class="font-bold text-slate-700 dark:text-slate-200">#{{ $role->id }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-700">
                        <span class="text-slate-500 dark:text-slate-400">Dibuat</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $role->created_at ? $role->created_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-700">
                        <span class="text-slate-500 dark:text-slate-400">Diperbarui</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $role->updated_at ? $role->updated_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                    </div>
                    @if($role->created_by)
                    <div class="flex justify-between py-2">
                        <span class="text-slate-500 dark:text-slate-400">Dibuat oleh</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-200">User ID #{{ $role->created_by }}</span>
                    </div>
                    @endif
                </div>

                <div class="mt-5 flex gap-2.5">
                    <a href="{{ route('superadmin.roles.edit', $role->id) }}"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl transition-colors text-xs sm:text-sm">
                        <span class="material-symbols-outlined text-base">edit</span>
                        Edit
                    </a>
                    <a href="{{ route('superadmin.roles.index') }}"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold rounded-xl hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors text-xs sm:text-sm">
                        <span class="material-symbols-outlined text-base">arrow_back</span>
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        {{-- DAFTAR USER DENGAN ROLE INI --}}
        <div class="lg:col-span-8">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-lg text-emerald-700 dark:text-emerald-400">people</span>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                            User dengan Role "{{ $role->name }}"
                        </h3>
                    </div>
                    <span class="rounded-full bg-slate-100 dark:bg-slate-700 px-3 py-1 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        {{ $role->users->count() }} user
                    </span>
                </div>

                @if($role->users->count() > 0)
                {{-- Mobile Card List --}}
                <div class="block md:hidden p-3 space-y-2.5">
                    @foreach($role->users as $user)
                    <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/50 p-3">
                        <div class="font-bold text-sm text-slate-800 dark:text-slate-100">{{ $user->name }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 break-all">{{ $user->email }}</div>
                        <div class="mt-1.5 inline-flex items-center px-2 py-0.5 rounded-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                            NIP: {{ $user->nip ?? '-' }}
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="bg-emerald-800 text-white">
                                <th class="py-3 px-4 font-bold text-[11px] uppercase tracking-wider">Nama</th>
                                <th class="py-3 px-4 font-bold text-[11px] uppercase tracking-wider">Email</th>
                                <th class="py-3 px-4 font-bold text-[11px] uppercase tracking-wider">NIP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700 bg-white dark:bg-slate-800">
                            @foreach($role->users as $user)
                            <tr class="hover:bg-emerald-50/40 dark:hover:bg-slate-700/40 transition-colors">
                                <td class="py-3 px-4 font-bold text-slate-800 dark:text-slate-100">{{ $user->name }}</td>
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-300">{{ $user->email }}</td>
                                <td class="py-3 px-4 text-slate-500 dark:text-slate-400 font-mono text-xs">{{ $user->nip ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-10 text-slate-400 dark:text-slate-500">
                    <span class="material-symbols-outlined text-4xl block mb-2">person_off</span>
                    <p class="text-sm font-medium">Belum ada user dengan role ini</p>
                </div>
                @endif
            </div>
        </div>

    </div>

</div>
@endsection

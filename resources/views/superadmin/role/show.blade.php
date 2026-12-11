@extends('layouts.superadmin')

@section('title', 'Detail Role')

@section('content')

<div class="space-y-4 lg:space-y-6">

    {{-- Header --}}
    <div class="animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out">
        <div class="flex items-center gap-3">
            <a href="{{ route('superadmin.roles.index') }}" class="p-1.5 rounded-lg hover:bg-slate-100 transition-all duration-300 hover:scale-110 hover:rotate-12">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>
            <div>
                <h1 class="text-2xl lg:text-3xl font-black text-slate-800">Detail Role</h1>
                <p class="text-slate-500 text-sm mt-0.5">Informasi lengkap role <span class="font-semibold text-slate-700">"{{ $role->name }}"</span></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Sidebar Info --}}
        <div class="animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out lg:col-span-1" style="transition-delay: 0.1s">
            <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-2">
                <div class="text-center">
                    <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-blue-500 to-cyan-400 flex items-center justify-center shadow-lg">
                        <span class="material-symbols-outlined text-3xl text-white">admin_panel_settings</span>
                    </div>
                    <h2 class="text-xl font-bold text-slate-800 mt-4">{{ $role->name }}</h2>
                    <p class="text-sm text-slate-500">Guard: {{ $role->guard_name ?? 'web' }}</p>
                    <div class="mt-3 inline-block px-3 py-1 bg-blue-50 text-blue-600 rounded-full text-xs font-medium">
                        {{ $role->users()->count() }} User
                    </div>
                </div>

                <div class="mt-5 space-y-2 text-sm">
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">ID</span>
                        <span class="font-medium text-slate-700">#{{ $role->id }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Dibuat</span>
                        <span class="font-medium text-slate-700">{{ $role->created_at ? $role->created_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Diperbarui</span>
                        <span class="font-medium text-slate-700">{{ $role->updated_at ? $role->updated_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                    </div>
                    @if($role->created_by)
                    <div class="flex justify-between py-2">
                        <span class="text-slate-500">Dibuat oleh</span>
                        <span class="font-medium text-slate-700">User ID #{{ $role->created_by }}</span>
                    </div>
                    @endif
                </div>

                <div class="mt-5 flex gap-2">
                    <a href="{{ route('superadmin.roles.edit', $role->id) }}" class="flex-1 text-center px-4 py-2.5 bg-gradient-to-r from-blue-600 to-cyan-500 text-white font-bold rounded-xl hover:shadow-lg transition-all duration-300 hover:scale-105 text-sm">
                        <span class="material-symbols-outlined text-sm align-middle mr-1">edit</span>
                        Edit
                    </a>
                    <a href="{{ route('superadmin.roles.index') }}" class="flex-1 text-center px-4 py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300 text-sm">
                        <span class="material-symbols-outlined text-sm align-middle mr-1">arrow_back</span>
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        {{-- List User dengan Role Ini --}}
        <div class="lg:col-span-2 animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out" style="transition-delay: 0.2s">
            <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-500">people</span>
                    User dengan Role "{{ $role->name }}"
                    <span class="ml-auto text-sm font-normal text-slate-400 bg-slate-100 px-3 py-0.5 rounded-full">
                        {{ $role->users()->count() }} user
                    </span>
                </h3>

                @if($role->users()->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th class="text-left py-2 px-3 font-semibold text-slate-600 text-xs uppercase">Nama</th>
                                <th class="text-left py-2 px-3 font-semibold text-slate-600 text-xs uppercase">Email</th>
                                <th class="text-left py-2 px-3 font-semibold text-slate-600 text-xs uppercase">NIP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($role->users as $user)
                            <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors duration-200">
                                <td class="py-2 px-3 font-medium text-slate-800">{{ $user->name }}</td>
                                <td class="py-2 px-3 text-slate-600">{{ $user->email }}</td>
                                <td class="py-2 px-3 text-slate-500">{{ $user->nip ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-8 text-slate-400">
                    <span class="material-symbols-outlined text-3xl block mb-2">person_off</span>
                    Belum ada user dengan role ini
                </div>
                @endif
            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
    (function() {
        function startStaggeredAnimation() {
            const animatedItems = document.querySelectorAll('.animate-item');
            animatedItems.forEach((item, index) => {
                const existingDelay = item.style.transitionDelay;
                if (!existingDelay || existingDelay === '0s') {
                    const delay = index === 0 ? 0.05 : (index * 0.12);
                    item.style.transitionDelay = `${delay}s`;
                }
                setTimeout(() => {
                    item.classList.remove('translate-y-8', '-translate-x-8', 'opacity-0');
                    item.classList.add('translate-y-0', 'translate-x-0', 'opacity-100');
                }, 50);
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startStaggeredAnimation);
        } else {
            startStaggeredAnimation();
        }
    })();
</script>
@endpush

@push('styles')
<style>
    .animate-item { transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1); }
    .translate-y-8 { transform: translateY(2rem); }
    .-translate-x-8 { transform: translateX(-2rem); }
    .translate-y-0 { transform: translateY(0); }
    .translate-x-0 { transform: translateX(0); }
    .opacity-0 { opacity: 0; }
    .opacity-100 { opacity: 1; }
    .hover\:scale-105:hover { transform: scale(1.05); }
    .hover\:-translate-y-2:hover { transform: translateY(-0.5rem); }
    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #3b82f6, #06b6d4, transparent);
        animation: loadingBar 0.5s ease-out forwards;
        z-index: 9999;
        pointer-events: none;
    }
    @keyframes loadingBar {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
</style>
@endpush
@endsection
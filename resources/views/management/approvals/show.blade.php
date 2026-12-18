@extends('layouts.app')

@section('title', 'Detail Request - Approval')

@section('content')
<div class="space-y-4 lg:space-y-6">
    @if(isset($request))
    @include('management.approvals.partials.header', ['request' => $request])
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Sidebar --}}
        @include('management.approvals.partials.sidebar', ['request' => $request])
        
        {{-- Detail --}}
        <div class="lg:col-span-2 space-y-6">
            @include('management.approvals.partials.detail_request', ['request' => $request])
            @include('management.approvals.partials.status_approval', ['request' => $request, 'currentLevel' => $currentLevel ?? 1])
            
            {{-- Info Read Only --}}
            <div class="transition-colors">
                <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm">
                    <div class="p-4 bg-slate-50 rounded-xl text-center">
                        <span class="material-symbols-outlined text-4xl text-slate-400 block mb-2">visibility</span>
                        <p class="text-sm text-slate-600">
                            <strong>Mode View Only</strong><br>
                            <span class="text-xs text-slate-400">Anda hanya dapat melihat detail request ini</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if(isset($sessions) && count($sessions) > 0)
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700">view_timeline</span>
                Rincian Log Sesi Absensi ({{ count($sessions) }} Sesi)
            </h3>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($sessions as $sesi)
            <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-700 text-white font-bold">Sesi {{ $sesi['sesi_ke'] }}</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">Masuk {{ $sesi['jam_masuk'] }} – Pulang {{ $sesi['jam_keluar'] }}</span>
                    @if($sesi['is_auto_closed'])
                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px]">Auto-Close (Lupa Pulang)</span>
                    @elseif($sesi['is_active'])
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">Sedang Bekerja</span>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @if($sesi['is_out_of_radius'])
                    <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 font-bold text-[10px]">Luar Radius</span>
                    @else
                    <span class="px-2 py-0.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 font-bold text-[10px]">Dalam Radius</span>
                    @endif
                    <span class="font-semibold text-slate-600 dark:text-slate-300">{{ $sesi['duration_formatted'] }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
</script>
@endpush

@push('styles')
<style>
    .translate-y-8 { transform: translateY(2rem); }
    .-translate-x-8 { transform: translateX(-2rem); }
    .translate-y-0 { transform: translateY(0); }
    .translate-x-0 { transform: translateX(0); }
    .opacity-0 { opacity: 0; }
    .opacity-100 { opacity: 1; }
</style>
@endpush

@endsection
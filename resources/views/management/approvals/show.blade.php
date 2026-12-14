@extends('layouts.admin')

@section('title', 'Detail Request - Approval')

@section('content')
<div class="space-y-4 lg:space-y-6">
    @include('admin.approvals.partials.header', ['request' => $request])
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Sidebar --}}
        @include('admin.approvals.partials.sidebar', ['request' => $request])
        
        {{-- Detail --}}
        <div class="lg:col-span-2 space-y-6">
            @include('admin.approvals.partials.detail_request', ['request' => $request])
            @include('admin.approvals.partials.status_approval', ['request' => $request, 'currentLevel' => $currentLevel])
            
            {{-- Info Read Only --}}
            <div class="transition-all">
                <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm">
                    <div class="p-4 bg-slate-50 rounded-xl text-center">
                        <span class="material-symbols-outlined text-4xl text-slate-400 block mb-2">visibility</span>
                        <p class="text-sm text-slate-600">
                            <strong>Mode View Only</strong><br>
                            <span class="text-xs text-slate-400">Anda hanya dapat melihat detail request ini</span>
                        </p>
                    </div>
                    
                    <div class="mt-4">
                        <a href="{{ route('admin.approvals.index', ['tab' => request('tab', 'manager'), 'level' => $currentLevel]) }}" 
                           class="w-full block text-center px-4 py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300 text-sm">
                            <span class="material-symbols-outlined text-sm align-middle mr-1">arrow_back</span>
                            Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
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
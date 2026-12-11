<div class="animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.approvals.index', ['level' => request('level', 'manager'), 'tab' => request('tab', 'manager')]) }}" 
           class="p-1.5 rounded-lg hover:bg-slate-100 transition-all duration-300 hover:scale-110 hover:rotate-12">
            <span class="material-symbols-outlined text-xl">arrow_back</span>
        </a>
        <div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800">Detail Request</h1>
            <p class="text-slate-500 text-sm mt-0.5">
                Informasi lengkap request dari 
                <span class="font-semibold text-slate-700">{{ $request->employes->user->name ?? '-' }}</span>
                @php
                    $divisi = $request->employes->division->name ?? '';
                    $isOperational = strtoupper($divisi) === 'OPERATIONAL';
                @endphp
                <span class="text-xs px-2 py-0.5 rounded-full 
                    {{ $isOperational ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700' }}">
                    {{ $divisi ? 'Divisi ' . $divisi : '' }}
                    @if($isOperational)
                        🔵
                    @endif
                </span>
            </p>
        </div>
    </div>
</div>
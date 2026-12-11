@php
$pemohonDivision = $request->employes->division->name ?? '';
$isOperational = strtoupper($pemohonDivision) === 'OPERATIONAL';
$pemohonRole = $request->employes->user->id_roles ?? 0;
$isPemohonStaff = ($pemohonRole == 5 || $pemohonRole == 2);
$isPemohonManager = ($pemohonRole == 4 || $pemohonRole == 3);

// Tentukan status saat ini berdasarkan role pemohon
if ($isPemohonManager) {
$currentStatusValue = $request->owner_status ?? 'pending';
$alurLabel = '👑 Owner Utama (Selesai)';
} else {
$currentStatusValue = $request->manager_status ?? 'pending';
$alurLabel = $isOperational ? '👑 Owner BD (Selesai)' : '👤 Atasan Langsung (Selesai)';
}

$isProcessed = in_array($currentStatusValue, ['approved', 'rejected']);
@endphp

@if($canApprove || $canReject || in_array($roleName, ['owner', 'ceo']))
<div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
    style="transition-delay: 0.4s">
    <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300">
        <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-blue-500">gavel</span>
            Aksi Persetujuan
        </h3>

        {{-- Info Alur Sederhana --}}
        <div class="mb-4 p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs">
            <span class="font-semibold">👤 Pemohon:</span>
            {{ $isPemohonManager ? 'Atasan / Manager' : 'Karyawan' }}
            <span class="text-slate-400 mx-1">→</span>
            <span class="font-medium text-blue-700">{{ $alurLabel }}</span>
            <span class="text-slate-400 ml-1">(1 Tahap)</span>
        </div>

        <div class="flex flex-wrap gap-3">
            {{-- Tombol Approve --}}
            @if($canApprove && !$isProcessed)
            <button onclick="openApproveModal()"
                class="px-6 py-3 bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-600 hover:to-green-600 text-white font-bold rounded-xl transition-all duration-300 hover:scale-105 shadow-lg shadow-emerald-500/25 flex items-center gap-2">
                <span class="material-symbols-outlined text-base">check_circle</span>
                Approve
            </button>
            @endif

            {{-- Tombol Reject --}}
            @if($canReject && !$isProcessed)
            <button onclick="openRejectModal()"
                class="px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold rounded-xl transition-all duration-300 hover:scale-105 shadow-lg shadow-red-500/25 flex items-center gap-2">
                <span class="material-symbols-outlined text-base">block</span>
                Reject
            </button>
            @endif

            {{-- Tombol Reset (Hanya Owner/CEO yang bisa reset) --}}
            @if(in_array($roleName, ['owner', 'ceo']) && $isProcessed)
            <button onclick="openResetModal()"
                class="px-6 py-3 bg-gradient-to-r from-yellow-500 to-orange-500 hover:from-yellow-600 hover:to-orange-600 text-white font-bold rounded-xl transition-all duration-300 hover:scale-105 shadow-lg shadow-yellow-500/25 flex items-center gap-2">
                <span class="material-symbols-outlined text-base">refresh</span>
                Reset
            </button>
            @endif

            <a href="{{ route('admin.approvals.index', ['tab' => request('tab', 'manager')]) }}"
                class="px-6 py-3 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300">
                Kembali
            </a>
        </div>

        {{-- Status saat ini --}}
        @if($isProcessed)
        <div class="mt-4 p-3 bg-slate-50 rounded-xl text-sm text-slate-600">
            <span class="font-semibold">Status:</span>
            @if($currentStatusValue == 'approved')
            <span class="text-green-600 font-semibold">✅ Approved</span>
            @else
            <span class="text-red-600 font-semibold">❌ Rejected</span>
            @endif
        </div>
        @else
        <div class="mt-4 p-3 bg-yellow-50 rounded-xl text-sm text-yellow-700">
            <span class="font-semibold">⏳ Status: Pending</span>
            <span class="text-xs text-yellow-600 ml-2">(Menunggu tindakan Anda)</span>
        </div>
        @endif
    </div>
</div>
@endif
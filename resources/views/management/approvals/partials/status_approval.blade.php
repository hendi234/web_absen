@php
$pemohonDivision = $request->employes->division->name ?? '';
$isOperational = strtoupper($pemohonDivision) === 'OPERATIONAL';
$pemohonRole = $request->employes->user->id_roles ?? 0;

// Role 5 = Karyawan, Role 4 = Atasan/Manager, Role 3 = Owner
$isPemohonStaff = ($pemohonRole == 5 || $pemohonRole == 2);
$isPemohonManager = ($pemohonRole == 4 || $pemohonRole == 3);

// ⭐ LOGIKA FINAL: HANYA 1 LEVEL APPROVAL (TANPA ADMIN HRD)
if ($isPemohonStaff && !$isOperational) {
// Karyawan Biasa (Non-BD) -> Hanya Atasan Langsung
$displayLevels = [
['key' => 'manager', 'label' => 'Atasan Langsung', 'icon' => '👤', 'number' => 1],
];
$alurLabel = '👤 Atasan Langsung (Selesai)';
} elseif ($isPemohonStaff && $isOperational) {
// Karyawan BD -> Langsung Owner BD
$displayLevels = [
['key' => 'manager', 'label' => 'Owner BD', 'icon' => '👑', 'number' => 1],
];
$alurLabel = '👑 Owner BD (Selesai)';
} else {
// Atasan / Manager -> Langsung Owner Utama
$displayLevels = [
['key' => 'owner', 'label' => 'Owner Utama', 'icon' => '👑', 'number' => 1],
];
$alurLabel = '👑 Owner Utama (Selesai)';
}

function getStatusBadge($status) {
if ($status == 'approved') return '<span class="text-emerald-600 font-bold">✅ Approved</span>';
if ($status == 'rejected') return '<span class="text-red-600 font-bold">❌ Rejected</span>';
return '<span class="text-yellow-600 font-bold">⏳ Pending</span>';
}
function getStatusCardClass($status) {
if ($status == 'approved') return 'bg-green-50 border border-green-200';
if ($status == 'rejected') return 'bg-red-50 border border-red-200';
return 'bg-yellow-50 border border-yellow-200';
}
function getStatusBadgeClass($status) {
if ($status == 'approved') return 'bg-green-200 text-green-700';
if ($status == 'rejected') return 'bg-red-200 text-red-700';
return 'bg-yellow-200 text-yellow-700';
}
@endphp

<div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
    style="transition-delay: 0.3s">
    <div
        class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
        <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-green-500">verified</span>
            Status Approval
        </h3>

        {{-- Info Pemohon & Alur --}}
        <div class="mb-4 p-3 rounded-xl bg-blue-50 border border-blue-200">
            <p class="text-xs flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">info</span>
                <span>
                    <strong>Pemohon:</strong>
                    {{ $isPemohonManager ? 'Atasan / Manager' : 'Karyawan' }}
                    <span class="text-slate-500 ml-2">→ Alur: {{ $alurLabel }}</span>
                </span>
            </p>
        </div>

        {{-- Grid Status --}}
        <div class="grid grid-cols-1 gap-4">
            @foreach($displayLevels as $level)
            @php
            // Ambil status berdasarkan key
            if ($level['key'] === 'owner') {
            $status = $request->owner_status ?? 'pending';
            $approvedAt = $request->owner_approved_at ?? null;
            $rejectedReason = $request->owner_rejected_reason ?? null;
            $approver = $request->ownerApprover ?? null;
            } else {
            // Key 'manager' dipakai untuk Atasan Langsung maupun Owner BD
            $status = $request->manager_status ?? 'pending';
            $approvedAt = $request->manager_approved_at ?? null;
            $rejectedReason = $request->manager_rejected_reason ?? null;
            $approver = $request->managerApprover ?? null;
            }
            @endphp

            <div class="p-4 rounded-xl {{ getStatusCardClass($status) }}">
                <div class="flex items-center justify-between">
                    <p class="text-xs text-slate-400">{{ $level['icon'] }} {{ $level['label'] }}</p>
                </div>
                <p class="text-sm font-bold mt-1">
                    {!! getStatusBadge($status) !!}
                </p>

                @if($approvedAt)
                <p class="text-xs text-slate-400 mt-1">📅 {{ Carbon\Carbon::parse($approvedAt)->translatedFormat('d M Y
                    H:i') }}</p>
                @endif

                @if($rejectedReason)
                <p class="text-xs text-red-500 mt-1">📝 Alasan: {{ $rejectedReason }}</p>
                @endif

                @if($approver && $approver->user)
                <p class="text-xs text-slate-400 mt-1">👤 Oleh: {{ $approver->user->name ?? '-' }}</p>
                @endif
            </div>
            @endforeach
        </div>

        {{-- Info status final --}}
        @php
        $finalStatus = $request->status ?? 'pending';
        $currentLevelStatus = ($displayLevels[0]['key'] === 'owner')
        ? ($request->owner_status ?? 'pending')
        : ($request->manager_status ?? 'pending');
        @endphp

        <div
            class="mt-4 p-3 rounded-xl {{ $currentLevelStatus == 'approved' ? 'bg-emerald-50 border border-emerald-200' : ($currentLevelStatus == 'rejected' ? 'bg-red-50 border border-red-200' : 'bg-blue-50 border border-blue-100') }}">
            <p
                class="text-xs flex items-center gap-1 {{ $currentLevelStatus == 'approved' ? 'text-emerald-700' : ($currentLevelStatus == 'rejected' ? 'text-red-700' : 'text-blue-700') }}">
                <span class="material-symbols-outlined text-sm">
                    {{ $currentLevelStatus == 'approved' ? 'check_circle' : ($currentLevelStatus == 'rejected' ?
                    'cancel' : 'info') }}
                </span>
                <span>
                    <strong>Status Final:</strong>
                    @if($currentLevelStatus == 'approved')
                    <span class="font-bold text-emerald-600">✅ Disetujui</span>
                    @elseif($currentLevelStatus == 'rejected')
                    <span class="font-bold text-red-600">❌ Ditolak</span>
                    @else
                    <span class="font-bold text-yellow-600">⏳ Menunggu Persetujuan</span>
                    @endif
                </span>
            </p>
        </div>
    </div>
</div>
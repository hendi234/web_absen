@extends('layouts.app')

@section('title', 'Persetujuan Pengajuan - Management')

@section('content')
@php
$isReadOnly = $isReadOnly ?? ((int) (auth()->user()->id_roles ?? 0) === 1);
$currentStatus = $currentStatus ?? request('status', 'pending');
$currentType = request('type', 'all');
$currentSearch = request('search', '');

$timeOffMap = [
'CT' => ['icon' => '🏖️', 'text' => 'Cuti Tahunan (CT)', 'badge' => 'bg-emerald-100 text-emerald-700'],
'UL' => ['icon' => '📄', 'text' => 'Unpaid Leave (UL)', 'badge' => 'bg-slate-100 text-slate-700'],
'SDS' => ['icon' => '🤒', 'text' => 'Sakit Dokter (SDS)', 'badge' => 'bg-blue-100 text-blue-700'],
'IDT' => ['icon' => '🏢', 'text' => 'Dinas Luar (IDT)', 'badge' => 'bg-blue-100 text-blue-700'],
'IPC' => ['icon' => '⏰', 'text' => 'Izin Jam Kerja (IPC)', 'badge' => 'bg-blue-100 text-blue-700'],
'CMLKO' => ['icon' => '🤱', 'text' => 'Cuti Melahirkan (CMLKO)', 'badge' => 'bg-emerald-100 text-emerald-700'],
'CMALK' => ['icon' => '💍', 'text' => 'Cuti Khusus (CMALK)', 'badge' => 'bg-emerald-100 text-emerald-700'],
'CKALK' => ['icon' => '🕊️', 'text' => 'Cuti Duka (CKALK)', 'badge' => 'bg-emerald-100 text-emerald-700'],
'CBALK' => ['icon' => '✝️', 'text' => 'Cuti Baptis (CBALK)', 'badge' => 'bg-emerald-100 text-emerald-700'],
'CKMLK' => ['icon' => '🧳', 'text' => 'Cuti Mendesak LK (CKMLK)', 'badge' => 'bg-emerald-100 text-emerald-700'],
'CKM1LK' => ['icon' => '🧳', 'text' => 'Cuti 1 Hari LK (CKM1LK)', 'badge' => 'bg-emerald-100 text-emerald-700'],
'CIKMLK' => ['icon' => '📋', 'text' => 'Izin Mendesak LK (CIKMLK)', 'badge' => 'bg-blue-100 text-blue-700'],
'Load' => ['icon' => '⚖️', 'text' => 'Load Saldo', 'badge' => 'bg-blue-100 text-blue-700'],
'cuti_tahunan' => ['icon' => '🏖️', 'text' => 'Cuti Tahunan', 'badge' => 'bg-emerald-100 text-emerald-700'],
'cuti_bersama' => ['icon' => '🎉', 'text' => 'Cuti Bersama', 'badge' => 'bg-emerald-100 text-emerald-700'],
'sakit' => ['icon' => '🤒', 'text' => 'Sakit', 'badge' => 'bg-blue-100 text-blue-700'],
'dinas' => ['icon' => '🏢', 'text' => 'Dinas Luar', 'badge' => 'bg-blue-100 text-blue-700'],
'lain_lain' => ['icon' => '📝', 'text' => 'Lain-lain', 'badge' => 'bg-slate-100 text-slate-700'],
];
@endphp

<div id="mgmtApprovalApp" data-csrf="{{ csrf_token() }}" data-index-url="{{ route('management.approval.index') }}"
    class="container mx-auto px-4 py-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                <span class="material-symbols-outlined text-3xl text-indigo-600">verified_user</span>
                Persetujuan Pengajuan (Management)
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola persetujuan akhir pengajuan izin / time off dan lembur dalam 1 tahap approval.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            @if($isReadOnly)
            <span
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                <span class="material-symbols-outlined text-sm">visibility</span>
                Mode Read-Only (Monitoring)
            </span>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('management.approval.export'))
            <a href="{{ route('management.approval.export', request()->query()) }}" target="_blank"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-sm">
                <span class="material-symbols-outlined text-base">picture_as_pdf</span>
                Export PDF
            </a>
            @endif
        </div>
    </div>

    {{-- Info Alur 1 Tahap --}}
    <div class="bg-indigo-50 border border-indigo-200 rounded-2xl p-4">
        <div class="flex items-start gap-3 text-xs sm:text-sm text-indigo-900">
            <span class="material-symbols-outlined text-indigo-600 mt-0.5">account_tree</span>
            <div class="space-y-1">
                <p class="font-bold">Alur Persetujuan 1 Tahap</p>
                <p class="text-xs text-indigo-800">
                    • <strong>Karyawan Non-BD</strong> → Atasan Langsung (Selesai)[cite: 20] &nbsp;|&nbsp;
                    • <strong>Karyawan BD</strong> → Owner BD (Selesai)[cite: 20] &nbsp;|&nbsp;
                    • <strong>Atasan / Manager</strong> → Owner Utama (Selesai)[cite: 20]
                </p>
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
    <div
        class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-xl flex items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">
            <span class="material-symbols-outlined text-sm">close</span>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div
        class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-xl flex items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-red-600">error</span>
            <span>{{ session('error') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900">
            <span class="material-symbols-outlined text-sm">close</span>
        </button>
    </div>
    @endif

    {{-- Status Tabs --}}
    <div class="bg-white rounded-2xl p-2 shadow-sm border border-slate-100 flex flex-wrap gap-1.5">
        @php
        $tabs = [
        'pending' => ['label' => '⏳ Menunggu', 'active' => 'bg-amber-500 text-white shadow-sm'],
        'approved' => ['label' => '✅ Disetujui', 'active' => 'bg-emerald-600 text-white shadow-sm'],
        'rejected' => ['label' => '❌ Ditolak', 'active' => 'bg-red-600 text-white shadow-sm'],
        'all' => ['label' => '📋 Semua', 'active' => 'bg-indigo-600 text-white shadow-sm'],
        ];
        @endphp
        @foreach($tabs as $tabKey => $tabMeta)
        <button type="button" data-status="{{ $tabKey }}"
            class="js-tab-status px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $currentStatus === $tabKey ? $tabMeta['active'] : 'text-slate-600 hover:bg-slate-100' }}">
            {{ $tabMeta['label'] }}
        </button>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-5">
                <label for="mgmtSearchInput" class="block text-xs font-semibold text-slate-600 mb-1">Cari Karyawan /
                    NIP</label>
                <input type="text" id="mgmtSearchInput" value="{{ $currentSearch }}"
                    placeholder="Ketik nama atau NIP..."
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div class="md:col-span-3">
                <label for="mgmtTypeFilter" class="block text-xs font-semibold text-slate-600 mb-1">Tipe
                    Pengajuan</label>
                <select id="mgmtTypeFilter"
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="all" {{ $currentType==='all' ? 'selected' : '' }}>Semua Tipe</option>
                    <option value="izin" {{ $currentType==='izin' ? 'selected' : '' }}>Izin / Time Off</option>
                    <option value="lembur" {{ $currentType==='lembur' ? 'selected' : '' }}>Lembur</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="mgmtStatusFilter" class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                <select id="mgmtStatusFilter"
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="pending" {{ $currentStatus==='pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="approved" {{ $currentStatus==='approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ $currentStatus==='rejected' ? 'selected' : '' }}>Ditolak</option>
                    <option value="all" {{ $currentStatus==='all' ? 'selected' : '' }}>Semua</option>
                </select>
            </div>

            <div class="md:col-span-2 flex gap-2">
                <button type="button" id="mgmtResetBtn"
                    class="w-full px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl text-sm hover:bg-slate-200 transition flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-base">refresh</span>
                    Reset
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile Cards --}}
    <div class="block md:hidden space-y-3">
        @forelse($requests as $index => $item)
        @php
        $empName = $item->employes?->user?->name ?? $item->employes?->name ?? 'Karyawan';
        $empNip = $item->employes?->user?->nip ?? $item->employes?->nik ?? '-';
        $divName = $item->employes?->division?->name ?? '-';
        $code = $item->leave_type ?? optional($item->leaveType)->code;
        $relName = optional($item->leaveType)->name;
        $meta = $timeOffMap[$code] ?? [
        'icon' => '📋',
        'text' => $relName ? ($relName . ($code ? " ({$code})" : '')) : ($code ?: 'Izin'),
        'badge' => 'bg-blue-100 text-blue-700',
        ];
        $canAction = !$isReadOnly && ($item->status === 'pending');
        @endphp

        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-xs font-bold text-slate-400">#{{ $requests->firstItem() + $index }}</span>
                        @if($item->type === 'izin')
                        <span
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $meta['badge'] }}">
                            {{ $meta['icon'] }} {{ $meta['text'] }}
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-purple-100 text-purple-700">
                            ⏰ Lembur
                        </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        {{ $item->created_at ? $item->created_at->format('d/m/Y H:i') : '-' }}
                    </p>
                </div>

                @if($item->status === 'approved')
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">✅
                    Disetujui</span>
                @elseif($item->status === 'rejected')
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-100 text-red-700">❌
                    Ditolak</span>
                @else
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">⏳
                    Menunggu</span>
                @endif
            </div>

            <div class="border-t border-b border-slate-100 py-2.5 flex items-center justify-between gap-2">
                <div>
                    <p class="text-sm font-bold text-slate-800">{{ $empName }}</p>
                    <p class="text-[11px] text-slate-500">NIP: {{ $empNip }} • {{ $divName }}</p>
                </div>
            </div>

            <div class="text-xs space-y-1 text-slate-600">
                @if($item->type === 'izin' && $item->start_date)
                <p>
                    <span class="text-slate-400">Tanggal:</span>
                    <span class="font-medium text-slate-800">
                        {{ \Carbon\Carbon::parse($item->start_date)->format('d/m/Y') }}
                        @if($item->end_date && $item->end_date != $item->start_date)
                        → {{ \Carbon\Carbon::parse($item->end_date)->format('d/m/Y') }}
                        @endif
                    </span>
                </p>
                @elseif($item->type === 'lembur')
                <p>
                    <span class="text-slate-400">Lembur:</span>
                    <span class="font-medium text-slate-800">
                        {{ $item->overtime_date ? \Carbon\Carbon::parse($item->overtime_date)->format('d/m/Y') : '-' }}
                        ({{ substr($item->time_start ?? '-', 0, 5) }} - {{ substr($item->time_end ?? '-', 0, 5) }})
                    </span>
                </p>
                @endif
                <p class="line-clamp-2"><span class="text-slate-400">Alasan:</span> {{ $item->reason ?? '-' }}</p>
            </div>

            <div class="pt-2 flex items-center gap-2">
                <a href="{{ route('management.approval.show', $item->id) }}"
                    class="flex-1 text-center px-3 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold transition">
                    Detail
                </a>
                @if($canAction)
                <button type="button" data-id="{{ $item->id }}"
                    class="js-mgmt-approve-btn flex-1 px-3 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold transition">
                    Setujui
                </button>
                <button type="button" data-id="{{ $item->id }}"
                    class="js-mgmt-reject-btn flex-1 px-3 py-2 rounded-xl bg-red-600 text-white hover:bg-red-700 text-xs font-semibold transition">
                    Tolak
                </button>
                @endif
            </div>
        </div>
        @empty
        <div class="bg-white rounded-2xl p-8 text-center text-slate-400 shadow-sm border border-slate-100">
            <span class="material-symbols-outlined text-4xl block mb-2">inbox</span>
            <p class="text-sm font-medium text-slate-500">Tidak ada pengajuan</p>
        </div>
        @endforelse
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">No</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Pemohon</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Divisi</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Jenis / Detail</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Tanggal</th>
                        <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $index => $item)
                    @php
                    $empName = $item->employes?->user?->name ?? $item->employes?->name ?? 'Karyawan';
                    $empNip = $item->employes?->user?->nip ?? $item->employes?->nik ?? '-';
                    $divName = $item->employes?->division?->name ?? '-';
                    $code = $item->leave_type ?? optional($item->leaveType)->code;
                    $relName = optional($item->leaveType)->name;
                    $meta = $timeOffMap[$code] ?? [
                    'icon' => '📋',
                    'text' => $relName ? ($relName . ($code ? " ({$code})" : '')) : ($code ?: 'Izin'),
                    'badge' => 'bg-blue-100 text-blue-700',
                    ];
                    $canAction = !$isReadOnly && ($item->status === 'pending');
                    @endphp

                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $requests->firstItem() + $index }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-blue-500 text-white text-xs font-bold flex items-center justify-center">
                                    {{ strtoupper(substr($empName, 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-800 text-xs">{{ $empName }}</p>
                                    <p class="text-[11px] text-slate-400">NIP: {{ $empNip }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $divName }}</td>
                        <td class="px-4 py-3 text-xs">
                            @if($item->type === 'izin')
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $meta['badge'] }}">
                                {{ $meta['icon'] }} {{ $meta['text'] }}
                            </span>
                            @if($item->start_date)
                            <div class="text-[11px] text-slate-500 mt-1">
                                📅 {{ \Carbon\Carbon::parse($item->start_date)->format('d/m/Y') }}
                                @if($item->end_date && $item->end_date != $item->start_date)
                                → {{ \Carbon\Carbon::parse($item->end_date)->format('d/m/Y') }}
                                @endif
                            </div>
                            @endif
                            @else
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-purple-100 text-purple-700">
                                ⏰ Lembur
                            </span>
                            <div class="text-[11px] text-slate-500 mt-1">
                                📅 {{ $item->overtime_date ?
                                \Carbon\Carbon::parse($item->overtime_date)->format('d/m/Y') : '-' }}
                                • {{ substr($item->time_start ?? '-', 0, 5) }} - {{ substr($item->time_end ?? '-', 0, 5)
                                }}
                            </div>
                            @endif
                            <div class="text-[11px] text-slate-400 truncate max-w-[220px] mt-0.5">
                                {{ $item->reason ?? '-' }}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if($item->status === 'approved')
                            <span
                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">✅
                                Disetujui</span>
                            @elseif($item->status === 'rejected')
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-100 text-red-700">❌
                                Ditolak</span>
                            @else
                            <span
                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">⏳
                                Menunggu</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                            {{ $item->created_at ? $item->created_at->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <a href="{{ route('management.approval.show', $item->id) }}"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold transition">
                                    Detail
                                </a>
                                @if($canAction)
                                <button type="button" data-id="{{ $item->id }}"
                                    class="js-mgmt-approve-btn px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold transition">
                                    Setujui
                                </button>
                                <button type="button" data-id="{{ $item->id }}"
                                    class="js-mgmt-reject-btn px-2.5 py-1.5 rounded-lg bg-red-600 text-white hover:bg-red-700 text-xs font-semibold transition">
                                    Tolak
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-400">
                            <span class="material-symbols-outlined text-4xl block mb-2">inbox</span>
                            Tidak ada pengajuan pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $requests->links() }}
        </div>
        @endif
    </div>
</div>

{{-- Modal Approve --}}
<div id="mgmtApproveModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl max-w-md w-full mx-4 overflow-hidden shadow-2xl">
        <div class="bg-emerald-600 px-5 py-4 text-white font-bold flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            Konfirmasi Persetujuan Final
        </div>
        <div class="p-5 space-y-4">
            <p class="text-sm text-slate-600">Apakah Anda yakin ingin menyetujui pengajuan ini secara final?</p>
            <div class="flex gap-3">
                <button type="button" id="mgmtConfirmApproveBtn"
                    class="flex-1 px-4 py-2.5 bg-emerald-600 text-white font-semibold rounded-xl hover:bg-emerald-700 text-sm transition">
                    Ya, Setujui
                </button>
                <button type="button" data-close-modal="mgmtApproveModal"
                    class="js-close-modal flex-1 px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 text-sm transition">
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Reject --}}
<div id="mgmtRejectModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl max-w-md w-full mx-4 overflow-hidden shadow-2xl">
        <div class="bg-red-600 px-5 py-4 text-white font-bold flex items-center gap-2">
            <span class="material-symbols-outlined">cancel</span>
            Konfirmasi Penolakan Final
        </div>
        <div class="p-5 space-y-4">
            <div>
                <label for="mgmtRejectReason" class="block text-xs font-bold text-slate-700 mb-1.5">Alasan Penolakan
                    (Opsional)</label>
                <textarea id="mgmtRejectReason" rows="3" placeholder="Masukkan alasan penolakan..."
                    class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-red-500"></textarea>
            </div>
            <div class="flex gap-3">
                <button type="button" id="mgmtConfirmRejectBtn"
                    class="flex-1 px-4 py-2.5 bg-red-600 text-white font-semibold rounded-xl hover:bg-red-700 text-sm transition">
                    Ya, Tolak
                </button>
                <button type="button" data-close-modal="mgmtRejectModal"
                    class="js-close-modal flex-1 px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 text-sm transition">
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const appEl = document.getElementById('mgmtApprovalApp');
        const csrfToken = appEl ? (appEl.dataset.csrf || '') : '';
        const indexUrl = appEl ? (appEl.dataset.indexUrl || '/management/approval') : '/management/approval';

        let selectedId = null;
        let searchTimer = null;

        function openModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            el.classList.add('flex');
        }

        function closeModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        }

        function goWithFilters(overrideStatus = null) {
            const search = document.getElementById('mgmtSearchInput')?.value || '';
            const type = document.getElementById('mgmtTypeFilter')?.value || 'all';
            const status = overrideStatus || (document.getElementById('mgmtStatusFilter')?.value || 'pending');

            const params = new URLSearchParams();
            params.set('status', status);
            params.set('type', type);
            if (search.trim() !== '') {
                params.set('search', search.trim());
            }

            window.location.href = `${indexUrl}?${params.toString()}`;
        }

        document.querySelectorAll('.js-tab-status').forEach(btn => {
            btn.addEventListener('click', () => goWithFilters(btn.dataset.status));
        });

        document.getElementById('mgmtSearchInput')?.addEventListener('keyup', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => goWithFilters(), 450);
        });

        document.getElementById('mgmtTypeFilter')?.addEventListener('change', () => goWithFilters());
        document.getElementById('mgmtStatusFilter')?.addEventListener('change', () => goWithFilters());

        document.getElementById('mgmtResetBtn')?.addEventListener('click', () => {
            window.location.href = `${indexUrl}?status=pending&type=all`;
        });

        document.addEventListener('click', (e) => {
            const approveBtn = e.target.closest('.js-mgmt-approve-btn');
            if (approveBtn) {
                selectedId = approveBtn.dataset.id;
                openModal('mgmtApproveModal');
                return;
            }

            const rejectBtn = e.target.closest('.js-mgmt-reject-btn');
            if (rejectBtn) {
                selectedId = rejectBtn.dataset.id;
                const reasonEl = document.getElementById('mgmtRejectReason');
                if (reasonEl) reasonEl.value = '';
                openModal('mgmtRejectModal');
                return;
            }

            const closeBtn = e.target.closest('.js-close-modal');
            if (closeBtn) {
                closeModal(closeBtn.dataset.closeModal);
                return;
            }

            if (e.target.id === 'mgmtApproveModal') closeModal('mgmtApproveModal');
            if (e.target.id === 'mgmtRejectModal') closeModal('mgmtRejectModal');
        });

        document.getElementById('mgmtConfirmApproveBtn')?.addEventListener('click', () => {
            if (!selectedId) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/management/approval/${selectedId}/approve`;
            form.innerHTML = `<input type="hidden" name="_token" value="${csrfToken}">`;
            document.body.appendChild(form);
            form.submit();
        });

        document.getElementById('mgmtConfirmRejectBtn')?.addEventListener('click', () => {
            if (!selectedId) return;
            const reason = document.getElementById('mgmtRejectReason')?.value || '';
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/management/approval/${selectedId}/reject`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="${csrfToken}">
                <input type="hidden" name="reason" value="${reason.replace(/"/g, '&quot;')}">
            `;
            document.body.appendChild(form);
            form.submit();
        });
    })();
</script>
@endsection
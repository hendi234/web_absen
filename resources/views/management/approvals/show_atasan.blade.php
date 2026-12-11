@extends('layouts.app')

@section('title', 'Detail Persetujuan - Management')

@section('content')
@php
$req = $request ?? $requestData ?? null;
$isReadOnly = $isReadOnly ?? ((int) (auth()->user()->id_roles ?? 0) === 1);
$canApprove = $canApprove ?? (!$isReadOnly && ($req?->status === 'pending'));
$canReject = $canReject ?? (!$isReadOnly && ($req?->status === 'pending'));

$emp = $req?->employes;
$empName = $emp?->user?->name ?? $emp?->name ?? '-';
$empNip = $emp?->user?->nip ?? $emp?->nik ?? '-';
$empPosition = $emp?->position ?? '-';
$divName = $emp?->division?->name ?? '-';
$cabangName = $emp?->cabang?->name ?? '-';
$isBd = (bool) ($emp?->division?->is_bd ?? str_contains(strtoupper($divName), 'BD'));
$pemohonRole = (int) ($emp?->user?->id_roles ?? 0);
$isPemohonManager = in_array($pemohonRole, [3, 4], true);

if ($isPemohonManager) {
$alurLabel = '👑 Owner Utama (Selesai)';
$approverLabel = 'Owner Utama';
$stageStatus = $req?->owner_status ?? 'pending';
$stageApprovedAt = $req?->owner_approved_at ?? null;
$stageRejectedReason = $req?->owner_rejected_reason ?? null;
$stageApproverName = $req?->ownerApprover?->user?->name ?? $req?->ownerApprover?->name ?? null;
} elseif ($isBd) {
$alurLabel = '👑 Owner BD (Selesai)';
$approverLabel = 'Owner BD';
$stageStatus = $req?->manager_status ?? $req?->owner_status ?? 'pending';
$stageApprovedAt = $req?->manager_approved_at ?? $req?->owner_approved_at ?? null;
$stageRejectedReason = $req?->manager_rejected_reason ?? $req?->owner_rejected_reason ?? null;
$stageApproverName = $req?->managerApprover?->user?->name ?? $req?->ownerApprover?->user?->name ?? null;
} else {
$alurLabel = '👤 Atasan Langsung (Selesai)';
$approverLabel = 'Atasan Langsung';
$stageStatus = $req?->manager_status ?? 'pending';
$stageApprovedAt = $req?->manager_approved_at ?? null;
$stageRejectedReason = $req?->manager_rejected_reason ?? null;
$stageApproverName = $req?->managerApprover?->user?->name ?? $req?->managerApprover?->name ?? null;
}

$timeOffLabels = [
'CT' => 'Cuti Tahunan (CT)',
'UL' => 'Unpaid Leave (UL)',
'SDS' => 'Sakit Dengan Surat Dokter (SDS)',
'IDT' => 'Izin Dinas / Tugas Luar (IDT)',
'IPC' => 'Izin Pulang Cepat / Datang Terlambat (IPC)',
'CMLKO' => 'Cuti Melahirkan / Keguguran (CMLKO)',
'CMALK' => 'Cuti Menikah / Anak Menikah / Khitan (CMALK)',
'CKALK' => 'Cuti Kematian Anggota Keluarga (CKALK)',
'CBALK' => 'Cuti Baptis Anak (CBALK)',
'CKMLK' => 'Cuti Keperluan Mendesak Luar Kota (CKMLK)',
'CKM1LK' => 'Cuti Keperluan Mendesak 1 Hari Luar Kota (CKM1LK)',
'CIKMLK' => 'Cuti Izin Keperluan Mendesak Luar Kota (CIKMLK)',
'Load' => 'Load / Penyesuaian Saldo (Load)',
'cuti_tahunan' => 'Cuti Tahunan',
'cuti_bersama' => 'Cuti Bersama',
'sakit' => 'Sakit',
'tidak_masuk' => 'Tidak Masuk Kantor',
'dinas' => 'Dinas Luar',
'pulang_cepat' => 'Pulang Cepat',
'terlambat' => 'Terlambat',
'off_bulanan' => 'Off Bulanan',
'pribadi' => 'Keperluan Pribadi',
'lain_lain' => 'Lain-lain',
];

$code = $req?->leave_type ?? optional($req?->leaveType)->code ?? $req?->izin_type;
$relName = optional($req?->leaveType)->name;
$jenisIzinText = $relName
? ($relName . ($code ? " ({$code})" : ''))
: ($timeOffLabels[$code] ?? ($code ? ucfirst(str_replace('_', ' ', $code)) : '-'));

$photos = [];
if ($req && $req->photos) {
if (is_string($req->photos)) {
$photos = json_decode($req->photos, true) ?: [];
} elseif (is_array($req->photos)) {
$photos = $req->photos;
}
}
@endphp

<div class="max-w-5xl mx-auto px-4 py-6 space-y-6">
    {{-- Top Navigation --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <a href="{{ route('management.approval.index', ['status' => request('status', 'pending')]) }}"
            class="inline-flex items-center gap-2 text-slate-600 hover:text-indigo-600 transition text-sm font-medium">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            <span>Kembali ke Daftar Persetujuan</span>
        </a>

        @if($isReadOnly)
        <span
            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
            <span class="material-symbols-outlined text-sm">visibility</span>
            Mode Read-Only
        </span>
        @endif
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
    <div
        class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-xl flex items-center gap-2 text-sm shadow-sm">
        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div
        class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-xl flex items-center gap-2 text-sm shadow-sm">
        <span class="material-symbols-outlined text-red-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Sidebar Info Pemohon & Alur 1 Tahap --}}
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
                <div class="text-center pb-4 border-b border-slate-100">
                    <div
                        class="w-16 h-16 mx-auto rounded-full bg-gradient-to-br from-indigo-600 to-blue-500 text-white text-2xl font-bold flex items-center justify-center shadow">
                        {{ strtoupper(substr($empName, 0, 1)) }}
                    </div>
                    <h2 class="text-lg font-bold text-slate-800 mt-3">{{ $empName }}</h2>
                    <p class="text-xs text-slate-500">{{ $empPosition }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">NIP: {{ $empNip }}</p>
                </div>

                <div class="mt-4 space-y-2.5 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Divisi</span>
                        <span class="font-semibold text-slate-800">{{ $divName }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Cabang</span>
                        <span class="font-semibold text-slate-800">{{ $cabangName }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Tipe Pengajuan</span>
                        <span class="font-semibold text-slate-800">{{ ucfirst($req?->type ?? '-') }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Tanggal Dibuat</span>
                        <span class="font-semibold text-slate-800">
                            {{ $req?->created_at ? \Carbon\Carbon::parse($req->created_at)->format('d/m/Y H:i') : '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-slate-500">Status Final</span>
                        @if($req?->status === 'approved')
                        <span class="font-bold text-emerald-600">✅ Disetujui</span>
                        @elseif($req?->status === 'rejected')
                        <span class="font-bold text-red-600">❌ Ditolak</span>
                        @else
                        <span class="font-bold text-amber-600">⏳ Menunggu</span>
                        @endif
                    </div>
                </div>

                {{-- Ringkasan Alur 1 Tahap --}}
                <div class="mt-4 p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900">
                    <p class="font-bold mb-1">Alur Persetujuan (1 Tahap)</p>
                    <p class="text-[11px]">
                        {{ $isPemohonManager ? 'Atasan / Manager' : 'Karyawan' }}
                        <span class="mx-1">→</span>
                        <span class="font-semibold">{{ $alurLabel }}</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Konten Detail & Aksi --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Detail Pengajuan --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-indigo-600">description</span>
                        Detail Pengajuan #{{ $req?->id }}
                    </h3>
                </div>

                @if($req?->type === 'izin')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 bg-slate-50 rounded-xl">
                        <p class="text-xs text-slate-400">Jenis Izin / Time Off</p>
                        <p class="font-bold text-slate-800 mt-0.5">{{ $jenisIzinText }}</p>
                    </div>

                    <div class="p-3.5 bg-slate-50 rounded-xl">
                        <p class="text-xs text-slate-400">Sisa Saldo Cuti Tahunan (CT)</p>
                        <p class="font-bold text-emerald-700 mt-0.5">
                            {{ !is_null($req?->sisa_cuti) ? ($req->sisa_cuti . ' hari') : '-' }}
                        </p>
                    </div>

                    <div class="p-3.5 bg-slate-50 rounded-xl">
                        <p class="text-xs text-slate-400">Tanggal Mulai</p>
                        <p class="font-semibold text-slate-800 mt-0.5">
                            {{ $req?->start_date ? \Carbon\Carbon::parse($req->start_date)->translatedFormat('d M Y') :
                            '-' }}
                        </p>
                    </div>

                    <div class="p-3.5 bg-slate-50 rounded-xl">
                        <p class="text-xs text-slate-400">Tanggal Selesai</p>
                        <p class="font-semibold text-slate-800 mt-0.5">
                            {{ $req?->end_date ? \Carbon\Carbon::parse($req->end_date)->translatedFormat('d M Y') : '-'
                            }}
                        </p>
                    </div>
                </div>
                @elseif($req?->type === 'lembur')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 bg-slate-50 rounded-xl">
                        <p class="text-xs text-slate-400">Tanggal Lembur</p>
                        <p class="font-semibold text-slate-800 mt-0.5">
                            {{ $req?->overtime_date ? \Carbon\Carbon::parse($req->overtime_date)->translatedFormat('d M
                            Y') : '-' }}
                        </p>
                    </div>

                    <div class="p-3.5 bg-slate-50 rounded-xl">
                        <p class="text-xs text-slate-400">Jam Lembur</p>
                        <p class="font-semibold text-slate-800 mt-0.5">
                            {{ substr($req?->time_start ?? '-', 0, 5) }} - {{ substr($req?->time_end ?? '-', 0, 5) }}
                        </p>
                    </div>
                </div>

                @if($req?->location_address || ($req?->latitude && $req?->longitude))
                <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-xl text-sm">
                    <p class="text-xs font-semibold text-blue-700 mb-1">Lokasi Lembur</p>
                    <p class="text-slate-800 text-xs">{{ $req->location_address ?? 'Lokasi GPS Terkirim' }}</p>
                    @if($req->latitude && $req->longitude)
                    <a href="https://www.google.com/maps?q={{ $req->latitude }},{{ $req->longitude }}" target="_blank"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline mt-1.5">
                        <span class="material-symbols-outlined text-sm">map</span>
                        Lihat di Google Maps
                    </a>
                    @endif
                </div>
                @endif
                @endif

                <div class="p-3.5 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Alasan / Keterangan</p>
                    <p class="text-sm font-medium text-slate-800 mt-0.5">{{ $req?->reason ?? '-' }}</p>
                </div>

                @if(count($photos) > 0)
                <div class="p-3.5 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400 mb-2">Lampiran / Foto ({{ count($photos) }})</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($photos as $photo)
                        @php
                        $photoUrl = filter_var($photo, FILTER_VALIDATE_URL)
                        ? $photo
                        : (str_starts_with($photo, '/storage') ? $photo : asset('storage/' . ltrim($photo, '/')));
                        @endphp
                        <a href="{{ $photoUrl }}" target="_blank" class="block">
                            <img src="{{ $photoUrl }}" alt="Lampiran"
                                class="w-24 h-24 object-cover rounded-xl border border-slate-200 hover:opacity-90 transition">
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            {{-- Status Tahap Persetujuan --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 space-y-3">
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-600">verified</span>
                    Status Persetujuan ({{ $approverLabel }})
                </h3>

                <div
                    class="p-4 rounded-xl border {{ $stageStatus === 'approved' ? 'bg-emerald-50 border-emerald-200' : ($stageStatus === 'rejected' ? 'bg-red-50 border-red-200' : 'bg-amber-50 border-amber-200') }}">
                    <p
                        class="text-sm font-bold {{ $stageStatus === 'approved' ? 'text-emerald-700' : ($stageStatus === 'rejected' ? 'text-red-700' : 'text-amber-700') }}">
                        @if($stageStatus === 'approved')
                        ✅ Disetujui
                        @elseif($stageStatus === 'rejected')
                        ❌ Ditolak
                        @else
                        ⏳ Menunggu Persetujuan
                        @endif
                    </p>
                    @if($stageApprovedAt)
                    <p class="text-xs text-slate-500 mt-1">
                        Waktu: {{ \Carbon\Carbon::parse($stageApprovedAt)->translatedFormat('d M Y H:i') }}
                    </p>
                    @endif
                    @if($stageApproverName)
                    <p class="text-xs text-slate-500 mt-0.5">Oleh: {{ $stageApproverName }}</p>
                    @endif
                    @if($stageRejectedReason)
                    <p class="text-xs text-red-600 mt-1.5 font-medium">Alasan Penolakan: {{ $stageRejectedReason }}</p>
                    @endif
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                @if($canApprove || $canReject)
                <div class="flex flex-wrap gap-3">
                    @if($canApprove)
                    <button type="button" id="showDetailApproveBtn"
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition flex items-center gap-2 shadow-sm">
                        <span class="material-symbols-outlined text-base">check_circle</span>
                        Setujui Pengajuan
                    </button>
                    @endif

                    @if($canReject)
                    <button type="button" id="showDetailRejectBtn"
                        class="px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-sm transition flex items-center gap-2 shadow-sm">
                        <span class="material-symbols-outlined text-base">cancel</span>
                        Tolak Pengajuan
                    </button>
                    @endif
                </div>
                @else
                <p class="text-xs text-slate-500">
                    {{ $isReadOnly ? 'Akun dalam mode read-only (monitoring).' : 'Pengajuan ini sudah diproses atau
                    tidak memerlukan tindakan lanjutan.' }}
                </p>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Modal Approve --}}
<div id="detailApproveModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl max-w-md w-full mx-4 overflow-hidden shadow-2xl">
        <div class="bg-emerald-600 px-5 py-4 text-white font-bold flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            Konfirmasi Persetujuan
        </div>
        <form action="{{ route('management.approval.approve', $req?->id) }}" method="POST" class="p-5 space-y-4">
            @csrf
            <p class="text-sm text-slate-600">Apakah Anda yakin ingin menyetujui pengajuan ini?</p>
            <div class="flex gap-3">
                <button type="submit"
                    class="flex-1 px-4 py-2.5 bg-emerald-600 text-white font-bold rounded-xl hover:bg-emerald-700 text-sm transition">
                    Ya, Setujui
                </button>
                <button type="button" data-close="detailApproveModal"
                    class="js-detail-close flex-1 px-4 py-2.5 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 text-sm transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Reject --}}
<div id="detailRejectModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl max-w-md w-full mx-4 overflow-hidden shadow-2xl">
        <div class="bg-red-600 px-5 py-4 text-white font-bold flex items-center gap-2">
            <span class="material-symbols-outlined">cancel</span>
            Konfirmasi Penolakan
        </div>
        <form action="{{ route('management.approval.reject', $req?->id) }}" method="POST" class="p-5 space-y-4">
            @csrf
            <div>
                <label for="detailRejectReason" class="block text-xs font-bold text-slate-700 mb-1.5">Alasan Penolakan
                    (Opsional)</label>
                <textarea id="detailRejectReason" name="reason" rows="3"
                    class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-red-500"
                    placeholder="Masukkan alasan penolakan..."></textarea>
            </div>
            <div class="flex gap-3">
                <button type="submit"
                    class="flex-1 px-4 py-2.5 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 text-sm transition">
                    Ya, Tolak
                </button>
                <button type="button" data-close="detailRejectModal"
                    class="js-detail-close flex-1 px-4 py-2.5 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 text-sm transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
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

        document.getElementById('showDetailApproveBtn')?.addEventListener('click', () => openModal('detailApproveModal'));
        document.getElementById('showDetailRejectBtn')?.addEventListener('click', () => openModal('detailRejectModal'));

        document.querySelectorAll('.js-detail-close').forEach(btn => {
            btn.addEventListener('click', () => closeModal(btn.dataset.close));
        });

        document.getElementById('detailApproveModal')?.addEventListener('click', e => {
            if (e.target === e.currentTarget) closeModal('detailApproveModal');
        });
        document.getElementById('detailRejectModal')?.addEventListener('click', e => {
            if (e.target === e.currentTarget) closeModal('detailRejectModal');
        });
    })();
</script>
@endsection
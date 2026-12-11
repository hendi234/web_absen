@extends('layouts.app')

@section('title', 'Detail Persetujuan - Management')

@section('content')
<div class="max-w-5xl mx-auto px-3 sm:px-4 py-4 sm:py-6">

    {{-- Tombol Kembali --}}
    <div class="mb-4 sm:mb-6">
        <a href="{{ route('management.approvalskaryawan.index') }}"
            class="inline-flex items-center gap-2 text-slate-500 hover:text-indigo-600 transition-colors bg-white px-3 py-1.5 rounded-lg shadow-sm border border-slate-200">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            <span class="text-sm font-medium">Kembali ke Daftar</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- KOLOM KIRI: Info Karyawan --}}
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="bg-gradient-to-r from-indigo-600 to-blue-500 h-24"></div>
                <div class="px-6 pb-6 relative">
                    <div
                        class="w-20 h-20 bg-white rounded-full p-1 absolute -top-10 left-1/2 transform -translate-x-1/2 shadow-md">
                        <div
                            class="w-full h-full rounded-full bg-gradient-to-br from-indigo-100 to-blue-100 flex items-center justify-center border-2 border-white">
                            <span class="text-indigo-600 text-2xl font-black">
                                {{ strtoupper(substr($requestModel->employes?->name ?? '-', 0, 1)) }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-12 text-center">
                        <h2 class="text-lg font-bold text-slate-800">{{ $requestModel->employes?->name ?? 'Karyawan' }}
                        </h2>
                        <p class="text-sm text-slate-500">{{ $requestModel->employes?->position ?? 'Jabatan' }}</p>

                        <div
                            class="mt-3 inline-flex items-center gap-2 px-3 py-1 bg-slate-100 rounded-full text-xs font-medium text-slate-600">
                            <span class="material-symbols-outlined text-sm">badge</span>
                            NIP: {{ $requestModel->employes?->nip ?? '-' }}
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 space-y-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-500">Divisi</span>
                            <span class="font-semibold text-slate-800">{{ $requestModel->employes?->division?->name ??
                                '-' }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-500">Cabang</span>
                            <span class="font-semibold text-slate-800">{{ $requestModel->employes?->cabang?->name ?? '-'
                                }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-500">Tanggal Pengajuan</span>
                            <span class="font-semibold text-slate-800">{{
                                \Carbon\Carbon::parse($requestModel->created_at)->translatedFormat('d M Y') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: Detail Pengajuan & Aksi --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Card Detail Pengajuan --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                    <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-indigo-500">description</span>
                        Detail Pengajuan
                    </h3>
                    <span
                        class="px-3 py-1 rounded-full text-xs font-bold {{ $requestModel->type == 'izin' ? 'bg-purple-100 text-purple-700' : 'bg-orange-100 text-orange-700' }}">
                        {{ $requestModel->type == 'izin' ? '📋 IZIN / CUTI' : '⏱️ LEMBUR' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if($requestModel->type == 'izin')
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 col-span-1 sm:col-span-2">
                        <p class="text-xs text-slate-500 mb-1">Kategori Izin</p>
                        <p class="text-base font-bold text-indigo-700">{{ ucfirst(str_replace('_', ' ',
                            $requestModel->leave_type ?? '-')) }}</p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs text-slate-500 mb-1">Tanggal Mulai</p>
                        <p class="text-sm font-bold text-slate-800">{{
                            \Carbon\Carbon::parse($requestModel->start_date)->translatedFormat('l, d F Y') }}</p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs text-slate-500 mb-1">Tanggal Selesai</p>
                        <p class="text-sm font-bold text-slate-800">{{
                            \Carbon\Carbon::parse($requestModel->end_date)->translatedFormat('l, d F Y') }}</p>
                    </div>
                    @else
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 col-span-1 sm:col-span-2">
                        <p class="text-xs text-slate-500 mb-1">Tanggal Lembur</p>
                        <p class="text-base font-bold text-indigo-700">{{
                            \Carbon\Carbon::parse($requestModel->overtime_date)->translatedFormat('l, d F Y') }}</p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs text-slate-500 mb-1">Jam Mulai</p>
                        <p class="text-sm font-bold text-slate-800">{{ substr($requestModel->time_start ?? '-', 0, 5) }}
                            WIB</p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs text-slate-500 mb-1">Jam Selesai</p>
                        <p class="text-sm font-bold text-slate-800">{{ substr($requestModel->time_end ?? '-', 0, 5) }}
                            WIB</p>
                    </div>

                    {{-- Lokasi & Foto Lembur --}}
                    @if($requestModel->location_address || $requestModel->latitude)
                    <div
                        class="bg-blue-50 p-4 rounded-xl border border-blue-100 col-span-1 sm:col-span-2 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <p class="text-xs text-blue-600 font-semibold mb-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">location_on</span> Lokasi Lembur
                            </p>
                            <p class="text-sm text-slate-700">{{ $requestModel->location_address ?? 'Lokasi GPS
                                Terkirim' }}</p>
                        </div>
                        @if($requestModel->latitude && $requestModel->longitude)
                        <a href="https://www.google.com/maps?q={{ $requestModel->latitude }},{{ $requestModel->longitude }}"
                            target="_blank"
                            class="px-3 py-1.5 bg-blue-600 text-white text-xs font-bold rounded-lg hover:bg-blue-700 transition flex items-center gap-1 shrink-0">
                            <span class="material-symbols-outlined text-sm">map</span> Buka Maps
                        </a>
                        @endif
                    </div>
                    @endif

                    @if($requestModel->photos)
                    @php
                    $photos = is_string($requestModel->photos) ? json_decode($requestModel->photos, true) :
                    $requestModel->photos;
                    @endphp
                    @if(is_array($photos) && count($photos) > 0)
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 col-span-1 sm:col-span-2">
                        <p class="text-xs text-slate-500 mb-2 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">photo_camera</span> Foto Dokumentasi
                        </p>
                        <div class="flex gap-2 overflow-x-auto pb-2">
                            @foreach($photos as $photo)
                            @php
                            $photoUrl = str_starts_with($photo, 'http') ? $photo : asset('storage/' . $photo);
                            @endphp
                            <img src="{{ $photoUrl }}"
                                class="w-20 h-20 object-cover rounded-lg border border-slate-200 cursor-pointer hover:opacity-80"
                                onclick="window.open('{{ $photoUrl }}', '_blank')" alt="Foto">
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @endif
                    @endif

                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 col-span-1 sm:col-span-2">
                        <p class="text-xs text-slate-500 mb-1">📝 Keterangan / Alasan</p>
                        <p class="text-sm text-slate-800 font-medium whitespace-pre-line">{{ $requestModel->reason ??
                            '-' }}</p>
                    </div>
                </div>
            </div>

            {{-- Card Aksi & Status --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6">
                <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2 mb-4">
                    <span class="material-symbols-outlined text-indigo-500">gavel</span>
                    Keputusan Management
                </h3>

                {{-- Status Alert --}}
                <div class="p-4 rounded-xl mb-4 
                    @if($requestModel->owner_status == 'approved') bg-green-50 border border-green-200
                    @elseif($requestModel->owner_status == 'rejected') bg-red-50 border border-red-200
                    @else bg-yellow-50 border border-yellow-200 @endif">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-xl
                            @if($requestModel->owner_status == 'approved') text-green-600
                            @elseif($requestModel->owner_status == 'rejected') text-red-600
                            @else text-yellow-600 @endif">
                            @if($requestModel->owner_status == 'approved') check_circle
                            @elseif($requestModel->owner_status == 'rejected') cancel
                            @else pending_actions @endif
                        </span>
                        <div>
                            <p class="text-sm font-bold 
                                @if($requestModel->owner_status == 'approved') text-green-700
                                @elseif($requestModel->owner_status == 'rejected') text-red-700
                                @else text-yellow-700 @endif">
                                Status: {{ ucfirst($requestModel->owner_status ?? 'pending') }}
                            </p>
                            @if($requestModel->owner_rejected_reason)
                            <p class="text-xs text-red-600 mt-1">Alasan: {{ $requestModel->owner_rejected_reason }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tombol Aksi --}}
                <div class="flex flex-wrap gap-3">
                    @if($requestModel->owner_status == 'pending')
                    <button type="button" onclick="showApproveModal()"
                        class="flex-1 min-w-[150px] bg-gradient-to-r from-emerald-500 to-green-500 text-white py-3 rounded-xl font-bold hover:shadow-lg transition-all duration-300 flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">check_circle</span>
                        Setujui (ACC)
                    </button>
                    <button type="button" onclick="showRejectModal()"
                        class="flex-1 min-w-[150px] bg-gradient-to-r from-red-500 to-rose-500 text-white py-3 rounded-xl font-bold hover:shadow-lg transition-all duration-300 flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">cancel</span>
                        Tolak
                    </button>
                    @else
                    <button type="button" onclick="showResetModal()"
                        class="flex-1 bg-slate-100 text-slate-600 py-3 rounded-xl font-bold hover:bg-slate-200 transition-all duration-300 flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">refresh</span>
                        Reset ke Pending
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ========================================== --}}
{{-- MODAL APPROVE --}}
{{-- ========================================== --}}
<div id="approveModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full mx-4 overflow-hidden animate-scale-up">
        <div class="bg-gradient-to-r from-emerald-500 to-green-500 px-6 py-4">
            <h3 class="text-white font-bold flex items-center gap-2">
                <span class="material-symbols-outlined">check_circle</span> Konfirmasi Persetujuan
            </h3>
        </div>
        <div class="p-6 text-center">
            <p class="text-slate-600 mb-6">Apakah Anda yakin ingin <strong>menyetujui</strong> pengajuan ini?</p>
            <div class="flex gap-3">
                <form action="{{ route('management.approvalskaryawan.approve', $requestModel->id) }}" method="POST"
                    class="flex-1">
                    @csrf @method('PUT')
                    <button type="submit"
                        class="w-full py-2.5 bg-green-600 text-white font-bold rounded-xl hover:bg-green-700 transition">Ya,
                        Setujui</button>
                </form>
                <button onclick="closeModal('approveModal')"
                    class="flex-1 py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition">Batal</button>
            </div>
        </div>
    </div>
</div>

{{-- ========================================== --}}
{{-- MODAL REJECT --}}
{{-- ========================================== --}}
<div id="rejectModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full mx-4 overflow-hidden animate-scale-up">
        <div class="bg-gradient-to-r from-red-500 to-rose-500 px-6 py-4">
            <h3 class="text-white font-bold flex items-center gap-2">
                <span class="material-symbols-outlined">cancel</span> Konfirmasi Penolakan
            </h3>
        </div>
        <form action="{{ route('management.approvalskaryawan.reject', $requestModel->id) }}" method="POST">
            @csrf @method('PUT')
            <div class="p-6">
                <label class="block text-sm font-bold text-slate-700 mb-2">Alasan Penolakan <span
                        class="text-red-500">*</span></label>
                <textarea name="rejected_reason" rows="3"
                    class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm"
                    placeholder="Tulis alasan penolakan..." required></textarea>
                <div class="flex gap-3 mt-5">
                    <button type="submit"
                        class="flex-1 py-2.5 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition">Ya,
                        Tolak</button>
                    <button type="button" onclick="closeModal('rejectModal')"
                        class="flex-1 py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition">Batal</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ========================================== --}}
{{-- MODAL RESET --}}
{{-- ========================================== --}}
<div id="resetModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full mx-4 overflow-hidden animate-scale-up">
        <div class="bg-gradient-to-r from-yellow-500 to-orange-500 px-6 py-4">
            <h3 class="text-white font-bold flex items-center gap-2">
                <span class="material-symbols-outlined">refresh</span> Konfirmasi Reset
            </h3>
        </div>
        <div class="p-6 text-center">
            <p class="text-slate-600 mb-2">Reset pengajuan ke status <strong>Pending</strong>?</p>
            <p class="text-xs text-slate-400 mb-6">Tindakan ini akan membatalkan persetujuan/penolakan sebelumnya.</p>
            <div class="flex gap-3">
                <form action="{{ route('management.approvalskaryawan.reset', $requestModel->id) }}" method="POST"
                    class="flex-1">
                    @csrf @method('PUT')
                    <button type="submit"
                        class="w-full py-2.5 bg-yellow-600 text-white font-bold rounded-xl hover:bg-yellow-700 transition">Ya,
                        Reset</button>
                </form>
                <button onclick="closeModal('resetModal')"
                    class="flex-1 py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition">Batal</button>
            </div>
        </div>
    </div>
</div>

<style>
    .modal-open {
        overflow: hidden;
    }

    .animate-scale-up {
        animation: scaleUp 0.2s ease-out;
    }

    @keyframes scaleUp {
        from {
            opacity: 0;
            transform: scale(0.95);
        }

        to {
            opacity: 1;
            transform: scale(1);
        }
    }
</style>

<script>
    function showApproveModal() { toggleModal('approveModal', true); }
    function showRejectModal() { toggleModal('rejectModal', true); }
    function showResetModal() { toggleModal('resetModal', true); }

    function closeModal(modalId) { toggleModal(modalId, false); }

    function toggleModal(modalId, show) {
        const modal = document.getElementById(modalId);
        if (show) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('modal-open');
        } else {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('modal-open');
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModal('approveModal');
            closeModal('rejectModal');
            closeModal('resetModal');
        }
    });
</script>
@endsection
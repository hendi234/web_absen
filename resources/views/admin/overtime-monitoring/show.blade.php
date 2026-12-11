@extends('layouts.app')

@section('title', 'Detail Monitoring Lembur')

@php
$routePrefix = request()->routeIs('superadmin.*') ? 'superadmin' : 'admin';
$tgl = $overtimeRequest->overtime_date
? \Carbon\Carbon::parse($overtimeRequest->overtime_date)->translatedFormat('d F Y')
: '-';
$isDayoff = $overtimeRequest->shift_type === 'dayoff';
$calculatedHours = (float) ($overtimeRequest->calculated_hours > 0
? $overtimeRequest->calculated_hours
: $overtimeRequest->overtime_duration);
$durasiText = app(\App\Services\OvertimeService::class)->formatDurationText($calculatedHours);
$attachmentUrls = $overtimeRequest->attachment_urls ?? [];

$statusLabelsId = [
'approved' => 'DISETUJUI',
'rejected' => 'DITOLAK',
'pending' => 'MENUNGGU',
];

$rawMainStatus = strtolower((string) ($overtimeRequest->status ?? 'pending'));
$mainStatusId = $statusLabelsId[$rawMainStatus] ?? strtoupper($rawMainStatus);
$mgrStatusId = $statusLabelsId[strtolower((string) ($overtimeRequest->manager_status ?? 'pending'))]
?? strtoupper((string) ($overtimeRequest->manager_status ?? 'pending'));
$ownStatusId = $statusLabelsId[strtolower((string) ($overtimeRequest->owner_status ?? 'pending'))]
?? strtoupper((string) ($overtimeRequest->owner_status ?? 'pending'));

$mainBadgeClass = match ($rawMainStatus) {
'approved' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
'rejected' => 'bg-rose-100 text-rose-900 border-rose-300',
default => 'bg-amber-100 text-amber-900 border-amber-300',
};

$resetRouteName = $routePrefix . '.overtime-monitoring.reset';
$hasResetRoute = \Illuminate\Support\Facades\Route::has($resetRouteName);
$canResetOvertime = $rawMainStatus !== 'pending' && $hasResetRoute;
@endphp

@section('content')
<div x-data="{ openResetModal: false, isSubmitting: false }"
    @keydown.escape.window="if (!isSubmitting) openResetModal = false" class="w-full space-y-5">

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . '.overtime-monitoring.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke monitoring lembur">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold tracking-wide">
                            <span class="material-symbols-outlined text-xs">monitoring</span>
                            <span>DETAIL LEMBUR &bull; {{ strtoupper($routePrefix) }}</span>
                        </span>
                    </div>
                    <h1 class="text-xl md:text-2xl font-extrabold tracking-tight">Detail Monitoring Lembur</h1>
                    <p class="text-xs md:text-sm text-emerald-100">
                        Rincian jam lembur, durasi bersih, kompensasi, lampiran bukti, dan status persetujuan.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <span
                    class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold uppercase border shadow-2xs {{ $mainBadgeClass }}">
                    {{ $mainStatusId }}
                </span>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div
        class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-900 p-4 rounded-2xl text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div
        class="flex items-center gap-3 bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-rose-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
            <div>
                <h2 class="text-lg font-extrabold text-gray-800">{{ $overtimeRequest->employes->name ?? '-' }}</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Divisi: <strong class="text-emerald-800 font-semibold">{{ $overtimeRequest->employes->division->name
                        ?? '-' }}</strong>
                    &bull; Jabatan: <strong class="text-gray-700 font-semibold">{{ $overtimeRequest->employes->position
                        ?? '-' }}</strong>
                </p>
            </div>
            <span
                class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                {{ $overtimeRequest->compensation_type === 'leave' ? 'Cuti Pengganti (GH)' : 'Lembur Berbayar (Uang)' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div class="bg-gray-50/80 rounded-2xl p-4 border border-gray-200/80">
                <p class="text-xs text-gray-500 font-semibold">Tanggal Lembur</p>
                <p class="font-extrabold text-gray-800 mt-1">{{ $tgl }}</p>
                <p class="text-xs text-emerald-700 font-bold mt-1">{{ $isDayoff ? 'Hari Libur' : 'Hari Kerja' }}</p>
            </div>

            <div class="bg-gray-50/80 rounded-2xl p-4 border border-gray-200/80">
                <p class="text-xs text-gray-500 font-semibold">Kompensasi</p>
                <p class="font-extrabold text-gray-800 mt-1">
                    {{ $overtimeRequest->compensation_type === 'leave' ? 'Cuti Pengganti (GH)' : 'Lembur Berbayar' }}
                </p>
                <p class="text-[11px] text-gray-500 mt-1">
                    {{ $overtimeRequest->compensation_type === 'leave' ? '6 Jam = 1 Hari Libur (3 Bln)' : 'Dihitung di
                    Penggajian' }}
                </p>
            </div>

            <div class="bg-emerald-50/60 rounded-2xl p-4 border border-emerald-200/80">
                <p class="text-xs text-emerald-800 font-bold">Durasi Lembur Bersih</p>
                <p class="font-black text-emerald-900 text-base mt-1">{{ $durasiText }}</p>
                <p class="text-[11px] text-emerald-700 mt-1">Minimal &gt; 30m &bull; Pembulatan 30m</p>
            </div>
        </div>

        {{-- RINCIAN LEMBUR --}}
        <div class="bg-gray-50/80 rounded-2xl p-4 border border-gray-200/80 space-y-1.5 text-xs">
            <p class="font-extrabold text-gray-700 uppercase tracking-wider text-[11px]">Rincian Jam Lembur</p>
            @if($isDayoff)
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1 text-gray-700">
                <div>Jam Masuk: <strong>{{ substr((string) $overtimeRequest->time_start, 0, 5) }}</strong></div>
                <div>Jam Pulang: <strong>{{ substr((string) $overtimeRequest->time_end, 0, 5) }}</strong></div>
                <div>Istirahat: <strong>{{ $overtimeRequest->break_duration_minutes ?? 0 }} menit</strong></div>
            </div>
            @else
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1 text-gray-700">
                <div>Sebelum Shift: <strong>{{ $overtimeRequest->overtime_before_minutes ?? 0 }} mnt</strong>
                    (Istirahat: {{ $overtimeRequest->overtime_before_break_minutes ?? 0 }} mnt)</div>
                <div>Sesudah Shift: <strong>{{ $overtimeRequest->overtime_after_minutes ?? 0 }} mnt</strong>
                    (Istirahat: {{ $overtimeRequest->overtime_after_break_minutes ?? 0 }} mnt)</div>
                <div>Istirahat Lembur: <strong>{{ $overtimeRequest->overtime_break_minutes ?? 0 }} mnt</strong></div>
            </div>
            @endif
        </div>

        <div class="bg-gray-50/80 rounded-2xl p-4 border border-gray-200/80">
            <p class="text-xs font-extrabold text-gray-600 uppercase tracking-wider">Alasan Lembur</p>
            <p class="text-sm text-gray-700 mt-1.5 whitespace-pre-line leading-relaxed">{{ $overtimeRequest->reason ?:
                '-' }}</p>
        </div>

        @if(!empty($attachmentUrls))
        <div>
            <p class="text-xs font-extrabold text-gray-700 uppercase tracking-wider mb-2.5">Lampiran Bukti</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($attachmentUrls as $url)
                @php
                $isPdf = str_ends_with(strtolower((string) $url), '.pdf');
                @endphp
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                    class="block rounded-xl overflow-hidden border border-gray-200 bg-gray-50 hover:border-emerald-500 transition">
                    @if($isPdf)
                    <div
                        class="flex items-center justify-center h-28 text-center text-xs font-bold text-emerald-800 px-2">
                        Lihat PDF
                    </div>
                    @else
                    <img src="{{ $url }}" alt="Lampiran" class="w-full h-28 object-cover">
                    @endif
                </a>
                @endforeach
            </div>
        </div>
        @endif

        {{-- STATUS APPROVER --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2 text-xs">
            <div class="bg-gray-50/80 rounded-2xl p-3.5 border border-gray-200/80">
                <span class="text-gray-500 block font-semibold">Persetujuan Atasan Langsung</span>
                <strong class="text-gray-800 text-sm mt-0.5 block">{{ $mgrStatusId }}</strong>
                @if($overtimeRequest->managerApprover)
                <span class="block text-[11px] text-gray-500 mt-0.5">Oleh: {{ $overtimeRequest->managerApprover->name
                    }}</span>
                @endif
            </div>
            <div class="bg-gray-50/80 rounded-2xl p-3.5 border border-gray-200/80">
                <span class="text-gray-500 block font-semibold">Persetujuan Pimpinan / Manajemen</span>
                <strong class="text-gray-800 text-sm mt-0.5 block">{{ $ownStatusId }}</strong>
                @if($overtimeRequest->ownerApprover)
                <span class="block text-[11px] text-gray-500 mt-0.5">Oleh: {{ $overtimeRequest->ownerApprover->name
                    }}</span>
                @endif
            </div>
        </div>

        {{-- TOMBOL RESET STATUS KHUSUS ADMIN HRD --}}
        @if($canResetOvertime)
        <div class="pt-4 border-t border-gray-100 flex justify-end">
            <button type="button" @click="openResetModal = true"
                class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 transition shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-base">restart_alt</span>
                <span>Reset ke Menunggu (Admin HRD)</span>
            </button>
        </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Reset Status Lembur --}}
    @if($canResetOvertime)
    <div x-show="openResetModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
        aria-labelledby="resetOvertimeModalTitle">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="openResetModal" x-transition.opacity
                class="fixed inset-0 transition-opacity bg-gray-900/60 backdrop-blur-xs"
                @click="if (!isSubmitting) openResetModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="openResetModal" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="inline-block w-full max-w-md overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl border border-emerald-100 relative z-10">
                <div
                    class="bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 px-5 py-4 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">restart_alt</span>
                        </div>
                        <div>
                            <h3 id="resetOvertimeModalTitle" class="text-sm font-extrabold tracking-tight">Konfirmasi
                                Reset Status Lembur</h3>
                            <p class="text-[11px] text-emerald-100/90">Kembalikan pengajuan ke status Menunggu</p>
                        </div>
                    </div>
                    <button type="button" @click="if (!isSubmitting) openResetModal = false" :disabled="isSubmitting"
                        class="text-emerald-100 hover:text-white rounded-lg p-1 transition cursor-pointer disabled:opacity-50">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div
                        class="bg-emerald-50/70 border border-emerald-200/80 rounded-xl p-3.5 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-extrabold text-gray-900 text-sm">{{ $overtimeRequest->employes->name ?? '-'
                                }}</p>
                            <p class="text-[11px] text-gray-600 mt-0.5">{{ $tgl }} &bull; {{ $durasiText }}</p>
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase border {{ $mainBadgeClass }}">
                            {{ $mainStatusId }}
                        </span>
                    </div>

                    <div class="bg-amber-50/80 border border-amber-200/90 rounded-xl p-3.5 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-amber-600 text-base shrink-0 mt-0.5">info</span>
                        <p class="text-amber-950 leading-relaxed font-medium">
                            Reset status pengajuan lembur ini kembali ke <strong>Menunggu</strong>? Kompensasi cuti
                            pengganti (jika ada) akan ditarik kembali.
                        </p>
                    </div>

                    <form action="{{ route($resetRouteName, $overtimeRequest->id) }}" method="POST"
                        @submit="isSubmitting = true"
                        class="pt-2 border-t border-gray-100 flex items-center justify-end gap-2">
                        @csrf
                        <button type="button" @click="openResetModal = false" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 font-bold hover:bg-gray-50 transition cursor-pointer disabled:opacity-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-extrabold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer disabled:opacity-60">
                            <span class="material-symbols-outlined text-sm" :class="isSubmitting ? 'animate-spin' : ''"
                                x-text="isSubmitting ? 'progress_activity' : 'check_circle'">check_circle</span>
                            <span x-text="isSubmitting ? 'Memproses...' : 'Ya, Reset ke Menunggu'">Ya, Reset ke
                                Menunggu</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
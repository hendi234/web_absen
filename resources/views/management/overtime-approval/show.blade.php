@extends('layouts.app')

@section('title', 'Review Final Lembur (Owner / Management)')

@php
$tgl = $overtimeRequest->overtime_date
    ? \Carbon\Carbon::parse($overtimeRequest->overtime_date)->translatedFormat('l, d F Y')
    : '-';
$isDayoff = $overtimeRequest->shift_type === 'dayoff';
$calculatedHours = (float) ($overtimeRequest->calculated_hours > 0 ? $overtimeRequest->calculated_hours : $overtimeRequest->overtime_duration);
$durasiText = app(\App\Services\OvertimeService::class)->formatDurationText($calculatedHours);
$attachmentUrls = $overtimeRequest->attachment_urls ?? [];
@endphp

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6 space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('management.overtime-approval.index') }}"
            class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-blue-600 font-semibold">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            <span>Kembali ke Daftar ACC Final Lembur</span>
        </a>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $overtimeRequest->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($overtimeRequest->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
            {{ strtoupper($overtimeRequest->status ?? 'pending') }}
        </span>
    </div>

    @if(session('error'))
    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-xl text-sm">
        {{ session('error') }}
    </div>
    @endif
    @if(session('success'))
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-xl text-sm">
        {{ session('success') }}
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-5">
        <div class="border-b border-slate-100 pb-4">
            <h1 class="text-lg font-bold text-slate-800">{{ $overtimeRequest->employes->name ?? '-' }}</h1>
            <p class="text-xs text-slate-500">Divisi: {{ $overtimeRequest->employes->division->name ?? '-' }} | Jabatan: {{ $overtimeRequest->employes->position ?? '-' }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div class="bg-slate-50 rounded-xl p-3.5">
                <p class="text-xs text-slate-500">Tanggal Lembur</p>
                <p class="font-bold text-slate-800 mt-1">{{ $tgl }}</p>
                <p class="text-xs text-blue-600 font-medium mt-0.5">{{ $isDayoff ? 'Hari Libur (Dayoff)' : 'Hari Kerja (Workday)' }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-3.5">
                <p class="text-xs text-slate-500">Kompensasi</p>
                <p class="font-bold text-slate-800 mt-1">
                    {{ $overtimeRequest->compensation_type === 'leave' ? 'Cuti Pengganti (GH)' : 'Paid Overtime (Uang)' }}
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $overtimeRequest->compensation_type === 'leave' ? '6 Jam = 1 Hari Libur (3 Bln)' : 'Flat Multiplier 1x' }}</p>
            </div>
            <div class="bg-blue-50 rounded-xl p-3.5">
                <p class="text-xs text-blue-700">Durasi Lembur Bersih</p>
                <p class="font-bold text-blue-800 mt-1">{{ $durasiText }}</p>
                <p class="text-[11px] text-blue-600 mt-0.5">Minimal > 30m • Rounding 30m</p>
            </div>
        </div>

        {{-- RINCIAN LEMBUR --}}
        <div class="bg-slate-50 rounded-xl p-4 border border-slate-100 space-y-1.5 text-xs">
            <p class="font-bold text-slate-700 uppercase tracking-wider text-[11px]">Rincian Jam Lembur</p>
            @if($isDayoff)
            <div class="grid grid-cols-3 gap-2 pt-1 text-slate-700">
                <div>Jam Masuk: <strong>{{ substr((string)$overtimeRequest->time_start, 0, 5) }}</strong></div>
                <div>Jam Pulang: <strong>{{ substr((string)$overtimeRequest->time_end, 0, 5) }}</strong></div>
                <div>Istirahat: <strong>{{ $overtimeRequest->break_duration_minutes ?? 0 }} menit</strong></div>
            </div>
            @else
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1 text-slate-700">
                <div>Before Shift: <strong>{{ $overtimeRequest->overtime_before_minutes ?? 0 }} mnt</strong> (Istirahat: {{ $overtimeRequest->overtime_before_break_minutes ?? 0 }} mnt)</div>
                <div>After Shift: <strong>{{ $overtimeRequest->overtime_after_minutes ?? 0 }} mnt</strong> (Istirahat: {{ $overtimeRequest->overtime_after_break_minutes ?? 0 }} mnt)</div>
                <div>Break Hours: <strong>{{ $overtimeRequest->overtime_break_minutes ?? 0 }} mnt</strong></div>
            </div>
            @endif
        </div>

        <div class="bg-slate-50 rounded-xl p-4">
            <p class="text-xs font-bold text-slate-500 uppercase">Alasan Lembur</p>
            <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ $overtimeRequest->reason }}</p>
        </div>

        @if(!empty($attachmentUrls))
        <div>
            <p class="text-xs font-bold text-slate-700 uppercase mb-2">Lampiran Bukti</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($attachmentUrls as $url)
                @php
                    $isPdf = str_ends_with(strtolower((string)$url), '.pdf');
                @endphp
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                    class="block rounded-xl overflow-hidden border border-slate-200 bg-slate-50 hover:border-blue-500 transition">
                    @if($isPdf)
                    <div class="flex items-center justify-center h-28 text-center text-xs font-bold text-blue-600 px-2">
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

        @if($overtimeRequest->status === 'pending')
        <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <form action="{{ route('management.overtime-approval.approve', $overtimeRequest->id) }}" method="POST"
                onsubmit="return confirm('Setujui pengajuan lembur ini secara final?');">
                @csrf
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold flex items-center gap-1.5 shadow-sm transition">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>Setujui Final</span>
                </button>
            </form>

            <form action="{{ route('management.overtime-approval.reject', $overtimeRequest->id) }}" method="POST"
                class="flex flex-wrap items-center gap-2"
                onsubmit="return confirm('Tolak pengajuan lembur ini?');">
                @csrf
                <input type="text" name="reason" placeholder="Alasan penolakan (opsional)"
                    class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold flex items-center gap-1.5 transition">
                    <span class="material-symbols-outlined text-base">cancel</span>
                    <span>Tolak Final</span>
                </button>
            </form>
        </div>
        @else
        <div class="pt-4 border-t border-slate-100 space-y-3">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 text-xs text-slate-600">
                Pengajuan ini sudah diproses dengan status <strong class="uppercase text-slate-800">{{ $overtimeRequest->status }}</strong>
                pada {{ $overtimeRequest->updated_at?->translatedFormat('d F Y H:i') ?? '-' }}.
                @if($overtimeRequest->owner_rejected_reason)
                <p class="mt-1 text-red-600 font-semibold">Alasan Penolakan: {{ $overtimeRequest->owner_rejected_reason }}</p>
                @endif
            </div>

            {{-- TOMBOL RESET STATUS --}}
            <form action="{{ route('management.overtime-approval.reset', $overtimeRequest->id) }}" method="POST"
                onsubmit="return confirm('Reset status pengajuan lembur ini kembali ke Pending? Kompensasi cuti (jika ada) akan ditarik.');">
                @csrf
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold flex items-center gap-1.5 transition shadow-sm">
                    <span class="material-symbols-outlined text-base">restart_alt</span>
                    <span>Reset ke Pending</span>
                </button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection

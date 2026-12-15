@extends('layouts.app')

@section('title', 'Detail Pengajuan Lembur')

@section('content')
@php
$statusBadge = match($overtimeRequest->status) {
'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
default => 'bg-amber-50 text-amber-700 border-amber-200',
};
$statusLabel = match($overtimeRequest->status) {
'approved' => 'Disetujui (ACC)',
'rejected' => 'Ditolak',
default => 'Menunggu Persetujuan',
};

$hours = (float) ($overtimeRequest->calculated_hours ?: $overtimeRequest->overtime_duration);
$durasiText = ($hours == floor($hours)) ? (int)$hours . ' Jam' : number_format($hours, 1) . ' Jam';
$compLabel = $overtimeRequest->compensation_type === 'leave'
? 'Overtime Leave (Cuti Pengganti / GH)'
: 'Paid Overtime (Dibayar Uang)';
@endphp

<div
    class="relative min-h-screen bg-[#f5f6f8] -mx-3 -mt-4 sm:-mt-3 md:mx-0 md:mt-0 pb-24 md:pb-10 overflow-x-hidden text-slate-800">

    {{-- MOBILE HEADER --}}
    <div
        class="md:hidden sticky top-0 bg-white border-b border-slate-200/80 text-slate-900 z-20 px-4 h-14 flex items-center justify-between">
        <a href="{{ route('shared.overtime.index') }}"
            class="w-9 h-9 -ml-1.5 rounded-full flex items-center justify-center text-slate-700 hover:bg-slate-100 transition">
            <span class="material-symbols-outlined text-[22px]">arrow_back</span>
        </a>
        <h1 class="text-[16px] font-bold tracking-tight text-slate-900">Detail Lembur</h1>
        <span class="w-9"></span>
    </div>

    {{-- DESKTOP HEADER --}}
    <div class="hidden md:flex max-w-4xl mx-auto px-4 sm:px-6 pt-5 pb-3 items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('shared.overtime.index') }}"
                class="w-9 h-9 rounded-xl border border-slate-200 bg-white flex items-center justify-center text-slate-600 hover:text-emerald-700 hover:border-emerald-300 transition shadow-2xs">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
            </a>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight leading-none">
                    Detail Pengajuan Lembur
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Rincian jadwal, kompensasi, lampiran, dan status persetujuan lembur.
                </p>
            </div>
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-3.5 sm:px-6 pt-3 md:pt-2 space-y-4">

        @if(session('success'))
        <div
            class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs sm:text-sm flex items-center gap-2 shadow-2xs">
            <span class="material-symbols-outlined text-lg text-emerald-600">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if(session('error'))
        <div
            class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs sm:text-sm flex items-center gap-2 shadow-2xs">
            <span class="material-symbols-outlined text-lg text-rose-600">error</span>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        {{-- KARTU RINGKASAN --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $overtimeRequest->shift_type === 'dayoff' ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                            {{ $overtimeRequest->shift_type === 'dayoff' ? 'Hari Libur (Dayoff)' : 'Hari Kerja
                            (Workday)' }}
                        </span>
                        <span class="text-xs text-slate-400">•</span>
                        <span class="text-xs text-slate-500 font-medium">
                            Diajukan {{ $overtimeRequest->created_at?->format('d M Y, H:i') }}
                        </span>
                    </div>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900 mt-1.5">
                        {{ $overtimeRequest->overtime_date?->translatedFormat('l, d F Y') }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Shift: <strong class="text-slate-700">{{ $overtimeRequest->shift?->nama_shift ??
                            ($overtimeRequest->shift_type === 'dayoff' ? 'Dayoff' : 'Reguler') }}</strong>
                    </p>
                </div>

                <span class="px-3 py-1 rounded-full text-xs font-extrabold border {{ $statusBadge }}">
                    {{ $statusLabel }}
                </span>
            </div>

            {{-- DURASI & KOMPENSASI --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="bg-emerald-50/70 rounded-xl p-4 border border-emerald-200/80">
                    <p class="text-xs text-emerald-800 font-semibold">Durasi Lembur Bersih</p>
                    <p class="text-lg font-black text-[#0F6A3A] mt-1">{{ $durasiText }}</p>
                    <p class="text-[11px] text-emerald-700 mt-0.5">Minimal 30 menit • Pembulatan ke bawah 30m</p>
                </div>

                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80">
                    <p class="text-xs text-slate-500 font-semibold">Jenis Kompensasi</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">{{ $compLabel }}</p>
                    @if($overtimeRequest->compensation_type === 'leave')
                    <p class="text-[11px] text-emerald-700 mt-0.5">
                        Konversi saldo GH: +{{ number_format($hours / 6, 2) }} hari (6 jam = 1 hari)
                    </p>
                    @else
                    <p class="text-[11px] text-slate-500 mt-0.5">Dihitung pada periode payroll berjalan</p>
                    @endif
                </div>
            </div>

            {{-- RINCIAN WAKTU LEMBUR --}}
            <div class="border-t border-slate-100 pt-4 space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Rincian Waktu Lembur</h3>

                @if($overtimeRequest->shift_type === 'dayoff')
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                        <span class="text-slate-500 block">Jadwal Masuk Lembur</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{
                            substr((string)$overtimeRequest->time_start, 0, 5) }}</span>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                        <span class="text-slate-500 block">Jadwal Keluar Lembur</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{
                            substr((string)$overtimeRequest->time_end, 0, 5) }}</span>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                        <span class="text-slate-500 block">Istirahat Lembur</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{
                            (int)$overtimeRequest->break_duration_minutes }} Menit</span>
                    </div>
                </div>
                @else
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                        <span class="text-slate-500 block">Sebelum Shift</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{
                            (int)$overtimeRequest->overtime_before_minutes }} mnt</span>
                        <span class="text-[11px] text-slate-500">Istirahat: {{
                            (int)$overtimeRequest->overtime_before_break_minutes }} mnt</span>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                        <span class="text-slate-500 block">Sesudah Shift</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{
                            (int)$overtimeRequest->overtime_after_minutes }} mnt</span>
                        <span class="text-[11px] text-slate-500">Istirahat: {{
                            (int)$overtimeRequest->overtime_after_break_minutes }} mnt</span>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                        <span class="text-slate-500 block">Di Jam Istirahat</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{
                            (int)$overtimeRequest->overtime_break_minutes }} mnt</span>
                    </div>
                </div>
                @endif
            </div>

            {{-- ALASAN --}}
            <div class="border-t border-slate-100 pt-4 space-y-1.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Alasan Lembur</h3>
                <p
                    class="text-sm text-slate-800 bg-slate-50 p-3.5 rounded-xl border border-slate-200/60 leading-relaxed">
                    {{ $overtimeRequest->reason ?: '-' }}
                </p>
            </div>

            {{-- LAMPIRAN BERKAS --}}
            @if(!empty($overtimeRequest->attachments) && is_array($overtimeRequest->attachments))
            <div class="border-t border-slate-100 pt-4 space-y-2">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Lampiran Berkas</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($overtimeRequest->attachments as $idx => $path)
                    <a href="{{ asset('storage/' . ltrim($path, '/')) }}" target="_blank"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 text-xs font-semibold text-slate-700 hover:text-emerald-800 transition">
                        <span class="material-symbols-outlined text-base text-[#0F6A3A]">attachment</span>
                        <span>Berkas #{{ $idx + 1 }}</span>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- STATUS APPROVAL BERJENJANG --}}
            <div class="border-t border-slate-100 pt-4 space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Status Persetujuan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-700">1. Persetujuan Atasan</span>
                            <span
                                class="font-extrabold uppercase {{ $overtimeRequest->manager_status === 'approved' ? 'text-emerald-600' : ($overtimeRequest->manager_status === 'rejected' ? 'text-rose-600' : 'text-amber-600') }}">
                                {{ $overtimeRequest->manager_status ?? 'pending' }}
                            </span>
                        </div>
                        @if($overtimeRequest->manager_notes)
                        <p class="text-[11px] text-slate-600 mt-1">Catatan: {{ $overtimeRequest->manager_notes }}</p>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-700">2. Persetujuan Management</span>
                            <span
                                class="font-extrabold uppercase {{ $overtimeRequest->owner_status === 'approved' ? 'text-emerald-600' : ($overtimeRequest->owner_status === 'rejected' ? 'text-rose-600' : 'text-amber-600') }}">
                                {{ $overtimeRequest->owner_status ?? 'pending' }}
                            </span>
                        </div>
                        @if($overtimeRequest->owner_notes)
                        <p class="text-[11px] text-slate-600 mt-1">Catatan: {{ $overtimeRequest->owner_notes }}</p>
                        @endif
                    </div>
                </div>

                @if($overtimeRequest->status === 'rejected' && $overtimeRequest->rejection_reason)
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800">
                    <strong>Alasan Penolakan:</strong> {{ $overtimeRequest->rejection_reason }}
                </div>
                @endif
            </div>

            {{-- BATALKAN PENGAJUAN (JIKA MASIH PENDING) --}}
            @if($overtimeRequest->status === 'pending')
            <div class="border-t border-slate-100 pt-4 flex justify-end">
                <form action="{{ route('shared.overtime.destroy', $overtimeRequest->id) }}" method="POST"
                    onsubmit="return confirm('Batalkan pengajuan lembur ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer">
                        <span class="material-symbols-outlined text-base">cancel</span>
                        <span>Batalkan Pengajuan</span>
                    </button>
                </form>
            </div>
            @endif
        </div>

    </div>
</div>
@endsection
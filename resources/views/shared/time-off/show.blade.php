@extends('layouts.app')

@section('title', 'Detail Cuti & Izin')

@section('content')
@php
$formatHariAngka = function ($val) {
$num = (float) ($val ?? 0);
$trimmed = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
return $trimmed === '' ? '0' : $trimmed;
};

$code = $timeOffRequest->leave_type ?? optional($timeOffRequest->leaveType)->code;
$upperCode = strtoupper(trim((string) ($code ?? '')));
$category = strtolower(trim((string) (optional($timeOffRequest->leaveType)->category ?? '')));

if ($category === 'government_special' || str_starts_with($upperCode, 'GOV_') || in_array($upperCode, ['CMALK', 'CKALK',
'CBALK', 'CKMLK', 'CKM1LK', 'CIKMLK'], true)) {
$balanceImpactLabel = 'Cuti Khusus / Peraturan • Tidak potong cuti tahunan';
} elseif ($category === 'without_balance' || in_array($upperCode, ['IDT', 'IPC', 'LOAD'], true)) {
$balanceImpactLabel = 'Tanpa Potong Saldo • Tidak potong cuti tahunan';
} elseif ($category === 'with_balance' || in_array($upperCode, ['CT', 'CUTI_TAHUNAN', 'ANNUAL'], true)) {
$balanceImpactLabel = 'Potong Saldo Cuti Tahunan';
} else {
$balanceImpactLabel = 'Sesuai ketentuan jenis cuti / izin';
}

$name = optional($timeOffRequest->leaveType)->name ?? $code ?? 'Cuti & Izin';
$durasiFormatted = $formatHariAngka($timeOffRequest->total_days ?? 1);
$startStr = $timeOffRequest->start_date
? \Carbon\Carbon::parse($timeOffRequest->start_date)->translatedFormat('l, d F Y')
: '-';
$endStr = $timeOffRequest->end_date
? \Carbon\Carbon::parse($timeOffRequest->end_date)->translatedFormat('l, d F Y')
: $startStr;
$photoUrls = is_array($timeOffRequest->photo_urls ?? null) ? $timeOffRequest->photo_urls : [];

$rawStatus = strtolower((string) ($timeOffRequest->status ?? 'pending'));
$statusMap = [
'pending' => [
'label' => 'Menunggu',
'badge' => 'bg-amber-100 text-amber-900 border-amber-200',
'header_badge' => 'bg-white/15 text-white border border-white/25',
'dot' => 'bg-amber-500',
],
'approved' => [
'label' => 'Disetujui',
'badge' => 'bg-emerald-100 text-emerald-900 border-emerald-200',
'header_badge' => 'bg-white/15 text-white border border-white/25',
'dot' => 'bg-emerald-600',
],
'rejected' => [
'label' => 'Ditolak',
'badge' => 'bg-rose-100 text-rose-900 border-rose-200',
'header_badge' => 'bg-white/15 text-white border border-white/25',
'dot' => 'bg-rose-600',
],
'cancelled' => [
'label' => 'Dibatalkan',
'badge' => 'bg-slate-200 text-slate-800 border-slate-300',
'header_badge' => 'bg-white/15 text-white border border-white/25',
'dot' => 'bg-slate-500',
],
];
$statusInfo = $statusMap[$rawStatus] ?? [
'label' => ucfirst($rawStatus),
'badge' => 'bg-slate-100 text-slate-800 border-slate-200',
'header_badge' => 'bg-white/15 text-white border border-white/25',
'dot' => 'bg-slate-500',
];

$reqType = $timeOffRequest->request_type ?? 'full_day';
$reqTypeLabels = [
'full_day' => 'Sehari Penuh',
'half_day_before_break' => 'Setengah Hari - Sebelum Istirahat',
'half_day_after_break' => 'Setengah Hari - Setelah Istirahat',
'hourly' => 'Jam Tertentu (Izin Jam)',
];
$reqTypeLabel = $reqTypeLabels[$reqType] ?? 'Sehari Penuh';
@endphp

<div
    class="relative min-h-screen bg-[#f8fafc] -mx-3 -mt-4 sm:-mt-3 md:mx-0 md:mt-0 pb-36 md:pb-12 overflow-x-clip text-slate-800">

    {{-- BACKGROUND HIJAU MEMANJANG KE BAWAH (Mobile) --}}
    <div
        class="md:hidden absolute -top-2 inset-x-0 h-[185px] bg-gradient-to-br from-[#0F6A3A] to-emerald-800 rounded-b-[32px] pointer-events-none z-0 shadow-md">
    </div>

    {{-- TOP MOBILE HEADER HIJAU --}}
    <div class="md:hidden relative z-10 text-white pt-1.5">
        <div class="flex items-center justify-between px-4 h-12">
            <a href="{{ route('shared.time-off.index') }}"
                class="w-9 h-9 -ml-1.5 rounded-full flex items-center justify-center text-white hover:bg-white/15 active:scale-95 transition"
                aria-label="Kembali">
                <span class="material-symbols-outlined text-[22px]">arrow_back</span>
            </a>
            <h1 class="text-[17px] font-bold tracking-tight">Detail Cuti &amp; Izin</h1>
            <span class="w-9"></span>
        </div>
    </div>

    {{-- DESKTOP HEADER BANNER --}}
    <div class="hidden md:block w-full max-w-[1400px] mx-auto px-4 lg:px-6 pt-4">
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex items-center justify-between gap-4">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
            </div>
            <div
                class="pointer-events-none absolute right-36 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
            </div>

            <div class="flex items-center gap-3.5 relative z-10 min-w-0">
                <a href="{{ route('shared.time-off.index') }}"
                    class="w-11 h-11 rounded-2xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center border border-white/20 shrink-0 transition"
                    aria-label="Kembali">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                            Detail Cuti &amp; Izin
                        </h1>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $statusInfo['header_badge'] }}">
                            {{ $statusInfo['label'] }}
                        </span>
                    </div>
                    <p class="text-xs lg:text-sm text-emerald-50/90 mt-1">
                        Diajukan pada {{ optional($timeOffRequest->created_at)->translatedFormat('d F Y, H:i') }}
                    </p>
                </div>
            </div>

            <a href="{{ route('shared.time-off.index') }}"
                class="relative z-10 inline-flex items-center gap-1.5 px-4 py-2.5 bg-white hover:bg-emerald-50 text-[#0F6A3A] text-xs lg:text-sm font-extrabold rounded-xl shadow-sm transition shrink-0">
                <span class="material-symbols-outlined text-[18px]">list_alt</span>
                <span>Kembali ke Riwayat</span>
            </a>
        </div>
    </div>

    <div class="relative z-10 w-full max-w-[1400px] mx-auto px-3.5 sm:px-4 lg:px-6 pt-2.5 md:pt-5">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 md:gap-6 items-start">

            {{-- KOLOM KIRI / UTAMA --}}
            <div class="lg:col-span-8 space-y-4 md:space-y-5 min-w-0">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 overflow-hidden">
                    <div
                        class="bg-gradient-to-r from-[#0F6A3A] to-emerald-700 px-4 sm:px-6 py-4 text-white flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] sm:text-xs text-emerald-100/90 font-medium">
                                Diajukan {{ optional($timeOffRequest->created_at)->translatedFormat('d F Y H:i') }}
                            </p>
                            <p class="text-base sm:text-lg font-extrabold mt-0.5 truncate">
                                {{ $name }} @if($code && optional($timeOffRequest->leaveType)->name)({{ $code }})@endif
                            </p>
                        </div>
                        <span
                            class="px-3 py-1 rounded-full text-xs font-extrabold shrink-0 {{ $statusInfo['header_badge'] }}">
                            {{ $statusInfo['label'] }}
                        </span>
                    </div>

                    <div class="p-4 sm:p-6 space-y-4 sm:space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            <div class="bg-slate-50/90 rounded-2xl p-4 border border-slate-200/70">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Jenis
                                    Pengajuan</p>
                                <p class="text-sm sm:text-base font-extrabold text-slate-900 mt-1.5">
                                    {{ $name }} @if($code && optional($timeOffRequest->leaveType)->name)({{ $code
                                    }})@endif
                                </p>
                                <p class="text-xs font-semibold text-emerald-700 mt-1">
                                    {{ $balanceImpactLabel }}
                                </p>
                            </div>

                            <div class="bg-emerald-50/60 rounded-2xl p-4 border border-emerald-200/70">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Durasi
                                    &amp; Tipe</p>
                                <p class="text-sm sm:text-base font-extrabold text-[#0F6A3A] mt-1.5">
                                    {{ $durasiFormatted }} Hari
                                    <span class="text-xs font-semibold text-slate-600">• {{ $reqTypeLabel }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="bg-slate-50/90 rounded-2xl p-4 border border-slate-200/70">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Periode
                                Tanggal</p>
                            <p class="text-sm font-extrabold text-slate-900 mt-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base text-[#0F6A3A]">calendar_month</span>
                                <span>{{ $startStr === $endStr ? $startStr : "{$startStr} - {$endStr}" }}</span>
                            </p>
                            @if(!empty($timeOffRequest->time_start) && !empty($timeOffRequest->time_end))
                            <p class="text-xs text-slate-600 mt-1.5">
                                Jam Izin: <strong class="font-bold text-slate-800">{{ $timeOffRequest->time_start }} -
                                    {{ $timeOffRequest->time_end }}</strong>
                            </p>
                            @elseif(!empty($timeOffRequest->time_start))
                            <p class="text-xs text-slate-600 mt-1.5">
                                Jam Masuk Kerja: <strong class="font-bold text-slate-800">{{ $timeOffRequest->time_start
                                    }}</strong>
                            </p>
                            @elseif(!empty($timeOffRequest->time_end))
                            <p class="text-xs text-slate-600 mt-1.5">
                                Jam Pulang Kerja: <strong class="font-bold text-slate-800">{{ $timeOffRequest->time_end
                                    }}</strong>
                            </p>
                            @endif
                        </div>

                        <div class="bg-slate-50/90 rounded-2xl p-4 border border-slate-200/70">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Alasan /
                                Keterangan</p>
                            <p class="text-sm text-slate-700 mt-1.5 whitespace-pre-line leading-relaxed">{{
                                $timeOffRequest->reason }}</p>
                        </div>

                        @if(!empty($photoUrls))
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2.5">Lampiran
                                Bukti</p>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                @foreach($photoUrls as $url)
                                @php
                                $isPdf = str_ends_with(strtolower((string) $url), '.pdf');
                                @endphp
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                    class="group block rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 hover:border-[#0F6A3A] hover:shadow-sm transition">
                                    @if($isPdf)
                                    <div
                                        class="flex flex-col items-center justify-center gap-1 h-32 px-3 text-center text-xs font-bold text-[#0F6A3A] group-hover:bg-emerald-50/50 transition">
                                        <span class="material-symbols-outlined text-2xl">picture_as_pdf</span>
                                        <span>Lihat Dokumen PDF</span>
                                    </div>
                                    @else
                                    <img src="{{ $url }}" alt="Lampiran Bukti"
                                        class="w-full h-32 object-cover group-hover:scale-[1.02] transition">
                                    @endif
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        @if($timeOffRequest->status === 'pending')
                        <div
                            class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-2.5">
                            <a href="{{ route('shared.time-off.edit', $timeOffRequest->id) }}"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs sm:text-sm font-extrabold transition">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                                <span>Edit Pengajuan</span>
                            </a>
                            <form action="{{ route('shared.time-off.destroy', $timeOffRequest->id) }}" method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus pengajuan ini?');"
                                class="w-full sm:w-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-extrabold shadow-sm shadow-rose-600/20 transition cursor-pointer">
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                    <span>Hapus Pengajuan</span>
                                </button>
                            </form>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN (Desktop) --}}
            <div class="hidden lg:block lg:col-span-4 space-y-4">
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-extrabold text-slate-900">Status Pengajuan</h2>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold border {{ $statusInfo['badge'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $statusInfo['dot'] }}"></span>
                            {{ $statusInfo['label'] }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        @if($timeOffRequest->status === 'pending')
                        Pengajuan masih berstatus menunggu. Anda dapat mengedit atau menghapusnya sebelum diproses.
                        @elseif($timeOffRequest->status === 'approved')
                        Pengajuan telah disetujui.
                        @elseif($timeOffRequest->status === 'rejected')
                        Pengajuan ditolak. Silakan cek kembali keterangan atau ajukan ulang jika diperlukan.
                        @else
                        Status pengajuan: <strong class="text-slate-800">{{ $statusInfo['label'] }}</strong>.
                        @endif
                    </p>
                </div>

                <div
                    class="bg-gradient-to-br from-emerald-50 via-white to-teal-50 border border-emerald-200/90 rounded-2xl p-5 space-y-3 shadow-sm">
                    <h2 class="text-sm font-extrabold text-[#0F6A3A] flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base">verified_user</span>
                        <span>Ringkasan Data</span>
                    </h2>
                    <div class="text-xs text-slate-700 space-y-2.5 divide-y divide-emerald-100/80">
                        <div class="flex items-center justify-between gap-2 pt-1 first:pt-0">
                            <span class="text-slate-500 font-medium">Jenis</span>
                            <span class="font-extrabold text-slate-900 text-right">{{ $name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2">
                            <span class="text-slate-500 font-medium">Efek Saldo</span>
                            <span class="font-extrabold text-[#0F6A3A] text-right">{{ $balanceImpactLabel }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2">
                            <span class="text-slate-500 font-medium">Durasi</span>
                            <span class="font-extrabold text-[#0F6A3A]">{{ $durasiFormatted }} Hari</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2">
                            <span class="text-slate-500 font-medium">Tipe</span>
                            <span class="font-extrabold text-slate-900 text-right">{{ $reqTypeLabel }}</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
@extends('layouts.app')

@section('title', 'Ajukan Lembur')

@section('content')
@php
$shifts = $shifts ?? collect();
$currentShiftId = old('shift_id', $currentShift?->id ?? '');
$currentShiftType = old('shift_type', 'workday');
@endphp

<div
    class="relative md:min-h-screen bg-[#f5f6f8] -mx-3 -mt-4 sm:-mt-3 md:mx-0 md:mt-0 pb-4 md:pb-10 overflow-x-clip text-slate-800">

    {{-- MOBILE GREEN CURVED HEADER + FLOATING MINT SUMMARY CARD --}}
    <div class="md:hidden relative">
        <div class="bg-[#0F6A3A] text-white pt-2 pb-16 px-4 rounded-b-[2rem] shadow-xs">
            <div class="relative flex items-center justify-center h-12">
                <a href="{{ route('shared.overtime.index') }}"
                    class="absolute left-0 w-9 h-9 -ml-1 rounded-full flex items-center justify-center text-white hover:bg-white/15 active:scale-95 transition"
                    aria-label="Kembali">
                    <span class="material-symbols-outlined text-[22px]">arrow_back</span>
                </a>
                <h1 class="text-[16px] font-bold tracking-tight text-white">Permohonan Lembur</h1>
            </div>
        </div>

        <div class="px-3.5 -mt-12 relative z-10">
            <div class="bg-[#EBF6EF] border border-emerald-200/80 rounded-2xl p-3.5 shadow-sm space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span
                            class="w-8 h-8 rounded-xl bg-emerald-100/90 text-[#0F6A3A] flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">timer</span>
                        </span>
                        <span class="text-[13px] font-bold text-slate-900 truncate">
                            Estimasi Lembur &bull; Durasi Bersih
                        </span>
                    </div>

                    <span id="mobile_preview_duration"
                        class="px-3 py-1 rounded-xl bg-white border border-emerald-200/90 text-sm font-black text-[#0F6A3A] tabular-nums shrink-0 shadow-2xs">
                        0 Jam
                    </span>
                </div>

                <p id="mobile_rounding_note" class="text-[11.5px] text-slate-600 leading-snug">
                    Minimal <strong class="text-slate-800">30 menit</strong> bersih &bull; Pembulatan ke bawah per 30
                    menit. <strong class="text-slate-800">Hari kerja</strong> &amp; <strong class="text-slate-800">hari
                        libur</strong> memiliki aturan isian tersendiri.
                </p>
            </div>
        </div>
    </div>

    {{-- DESKTOP BANNER HEADER HIJAU (SELARAS DENGAN PERMOHONAN CUTI & IZIN) --}}
    <div class="hidden md:block max-w-7xl mx-auto px-4 sm:px-6 pt-5">
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-emerald-800 text-white p-6 shadow-md flex items-center justify-between gap-4">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
            </div>
            <div
                class="pointer-events-none absolute right-44 -bottom-16 w-40 h-40 rounded-full bg-emerald-300/15 blur-lg">
            </div>

            <div class="flex items-center gap-4 relative z-10">
                <a href="{{ route('shared.overtime.index') }}"
                    class="w-11 h-11 rounded-2xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center border border-white/20 shrink-0 transition shadow-2xs"
                    title="Kembali">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl lg:text-2xl font-extrabold text-white tracking-tight leading-none">
                            Permohonan Lembur
                        </h1>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-emerald-50 border border-white/20">
                            Pengajuan Baru
                        </span>
                    </div>
                    <p class="text-xs lg:text-sm text-emerald-50/90 mt-1.5">
                        Pilih jadwal lembur hari kerja atau hari libur, jenis kompensasi, dan lampiran pendukung Anda.
                    </p>
                </div>
            </div>

            <div class="shrink-0 relative z-10">
                <a href="{{ route('shared.overtime.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white text-xs lg:text-sm font-bold rounded-xl border border-white/25 transition">
                    <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                    <span>Riwayat Pengajuan</span>
                </a>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 pt-3 md:pt-5 space-y-2.5 md:space-y-4">

        {{-- FLASH & VALIDATION ERRORS --}}
        @if(session('error'))
        <div
            class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs sm:text-sm flex items-center gap-2.5 shadow-2xs">
            <span class="material-symbols-outlined text-lg text-rose-600 shrink-0">error</span>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div
            class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs sm:text-sm space-y-1 shadow-2xs">
            <p class="font-bold">Mohon periksa kembali isian berikut:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('shared.overtime.store') }}" method="POST" enctype="multipart/form-data"
            id="overtimeForm" class="grid grid-cols-1 lg:grid-cols-12 gap-3 lg:gap-5 items-start">
            @csrf

            {{-- KOLOM UTAMA (8/12): FORM PENGAJUAN LEMBUR --}}
            <div class="lg:col-span-8 space-y-2.5 md:space-y-4">

                {{-- 1. INFORMASI PENGAJUAN / JADWAL LEMBUR --}}
                <div
                    class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-3.5 sm:p-6 space-y-3 md:space-y-4">
                    <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-2.5">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Informasi Pengajuan</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Lengkapi detail tanggal dan shift lembur dengan
                                benar.</p>
                        </div>
                        <span class="text-xs font-semibold text-slate-400 shrink-0">
                            <span class="text-rose-500">*</span> Wajib
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                        {{-- TANGGAL LEMBUR --}}
                        <div class="space-y-1">
                            <label for="overtime_date" class="block text-xs font-bold text-slate-800">
                                Tanggal Lembur <span class="text-rose-500">*</span>
                            </label>
                            <div
                                class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2 focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                                <span
                                    class="w-8 h-8 rounded-xl bg-emerald-50 text-[#0F6A3A] flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">calendar_today</span>
                                </span>
                                <input type="date" id="overtime_date" name="overtime_date"
                                    value="{{ old('overtime_date', now()->toDateString()) }}" required
                                    class="w-full text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                            </div>
                        </div>

                        {{-- SHIFT --}}
                        <div class="space-y-1">
                            <label for="shift_select" class="block text-xs font-bold text-slate-800">
                                Shift <span class="text-rose-500">*</span>
                            </label>
                            <div
                                class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2 focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                                <span
                                    class="w-8 h-8 rounded-xl bg-emerald-50 text-[#0F6A3A] flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                                </span>
                                <input type="hidden" name="shift_type" id="shift_type_input"
                                    value="{{ $currentShiftType }}">
                                <select id="shift_select" name="shift_id"
                                    class="w-full text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                                    <optgroup label="Hari Kerja (Workday)">
                                        @foreach($shifts as $s)
                                        @php
                                        $in = substr((string)$s->jam_masuk, 0, 5);
                                        $out = substr((string)$s->jam_pulang, 0, 5);
                                        $bStart = substr((string)$s->jam_istirahat_mulai, 0, 5);
                                        $bEnd = substr((string)$s->jam_istirahat_selesai, 0, 5);
                                        @endphp
                                        <option value="{{ $s->id }}" data-type="workday"
                                            data-break-hours="{{ ($bStart && $bEnd) ? " {$bStart} - {$bEnd}"
                                            : '12:00 - 13:00' }}" {{ (string)$currentShiftId===(string)$s->id &&
                                            $currentShiftType === 'workday' ? 'selected' : '' }}>
                                            {{ $s->nama_shift ?? 'Reguler' }} ({{ $in }} - {{ $out }})
                                        </option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Hari Libur">
                                        <option value="" data-type="dayoff" {{ $currentShiftType==='dayoff' ? 'selected'
                                            : '' }}>
                                            dayoff (00:00 - 00:00)
                                        </option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- INFO PERBEDAAN HARI KERJA VS HARI LIBUR --}}
                    <div
                        class="bg-emerald-50/50 border border-emerald-200/70 rounded-xl px-3 py-2 text-xs text-slate-600 flex items-start gap-2">
                        <span class="material-symbols-outlined text-[#0F6A3A] text-base shrink-0 mt-0.5">info</span>
                        <p class="leading-snug">
                            Perlu Anda ketahui bahwa terdapat perbedaan data yang harus Anda isi saat mengajukan lembur
                            di
                            <strong class="text-slate-800">hari kerja</strong> dan <strong class="text-slate-800">hari
                                libur</strong>.
                        </p>
                    </div>
                </div>

                {{-- 2A. MODE HARI KERJA (WORKDAY) --}}
                <div id="workday_container" class="space-y-2.5 md:space-y-4">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 md:gap-4">
                        {{-- LEMBUR SEBELUM SHIFT --}}
                        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-3.5 sm:p-5 space-y-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-7 h-7 rounded-lg bg-emerald-50 text-[#0F6A3A] flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[17px]">wb_twilight</span>
                                </span>
                                <h3 class="text-sm font-extrabold text-slate-900">Lembur sebelum shift</h3>
                            </div>
                            <div class="rounded-xl border border-slate-200 divide-y divide-slate-200 overflow-hidden">
                                <div class="px-3 py-1.5 bg-white focus-within:bg-emerald-50/20 transition">
                                    <label for="overtime_before_minutes"
                                        class="block text-[11px] font-semibold text-slate-500">
                                        Durasi lembur (menit)
                                    </label>
                                    <input type="number" name="overtime_before_minutes" id="overtime_before_minutes"
                                        min="0" step="5" value="{{ old('overtime_before_minutes', 0) }}" placeholder="0"
                                        class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                                </div>
                                <div class="px-3 py-1.5 bg-white focus-within:bg-emerald-50/20 transition">
                                    <div class="flex items-center justify-between">
                                        <label for="overtime_before_break_minutes"
                                            class="block text-[11px] font-semibold text-slate-500">
                                            Durasi istirahat lembur (menit)
                                        </label>
                                        <span class="text-[10px] text-slate-400">Opsional</span>
                                    </div>
                                    <input type="number" name="overtime_before_break_minutes"
                                        id="overtime_before_break_minutes" min="0" step="5"
                                        value="{{ old('overtime_before_break_minutes', 0) }}" placeholder="0"
                                        class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                                </div>
                            </div>
                        </div>

                        {{-- LEMBUR SESUDAH SHIFT --}}
                        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-3.5 sm:p-5 space-y-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-7 h-7 rounded-lg bg-emerald-50 text-[#0F6A3A] flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[17px]">nights_stay</span>
                                </span>
                                <h3 class="text-sm font-extrabold text-slate-900">Lembur sesudah shift</h3>
                            </div>
                            <div class="rounded-xl border border-slate-200 divide-y divide-slate-200 overflow-hidden">
                                <div class="px-3 py-1.5 bg-white focus-within:bg-emerald-50/20 transition">
                                    <label for="overtime_after_minutes"
                                        class="block text-[11px] font-semibold text-slate-500">
                                        Durasi lembur (menit)
                                    </label>
                                    <input type="number" name="overtime_after_minutes" id="overtime_after_minutes"
                                        min="0" step="5" value="{{ old('overtime_after_minutes', 0) }}" placeholder="0"
                                        class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                                </div>
                                <div class="px-3 py-1.5 bg-white focus-within:bg-emerald-50/20 transition">
                                    <div class="flex items-center justify-between">
                                        <label for="overtime_after_break_minutes"
                                            class="block text-[11px] font-semibold text-slate-500">
                                            Durasi istirahat lembur (menit)
                                        </label>
                                        <span class="text-[10px] text-slate-400">Opsional</span>
                                    </div>
                                    <input type="number" name="overtime_after_break_minutes"
                                        id="overtime_after_break_minutes" min="0" step="5"
                                        value="{{ old('overtime_after_break_minutes', 0) }}" placeholder="0"
                                        class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- LEMBUR DI JAM ISTIRAHAT --}}
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-3.5 sm:p-5 space-y-2">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-7 h-7 rounded-lg bg-emerald-50 text-[#0F6A3A] flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[17px]">free_breakfast</span>
                                </span>
                                <h3 class="text-sm font-extrabold text-slate-900">Lembur di jam istirahat</h3>
                            </div>
                            <span id="break_hours_badge"
                                class="text-[11px] px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
                                Jam istirahat: 12:00 - 13:00
                            </span>
                        </div>
                        <div
                            class="rounded-xl border border-slate-200 px-3 py-1.5 bg-white focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                            <label for="overtime_break_minutes" class="block text-[11px] font-semibold text-slate-500">
                                Durasi lembur (menit)
                            </label>
                            <input type="number" name="overtime_break_minutes" id="overtime_break_minutes" min="0"
                                step="5" value="{{ old('overtime_break_minutes', 0) }}" placeholder="0"
                                class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                        </div>
                    </div>
                </div>

                {{-- 2B. MODE HARI LIBUR (DAYOFF) --}}
                <div id="dayoff_container"
                    class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-3.5 sm:p-6 space-y-2.5 hidden">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-emerald-50 text-[#0F6A3A] flex items-center justify-center">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </span>
                        <h3 class="text-sm font-extrabold text-slate-900">Jadwal lembur hari libur</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
                        <div
                            class="rounded-xl border border-slate-200 px-3 py-1.5 bg-white focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                            <label for="time_start" class="block text-[11px] font-semibold text-slate-500">
                                Jadwal masuk lembur <span class="text-rose-500">*</span>
                            </label>
                            <input type="time" name="time_start" id="time_start"
                                value="{{ old('time_start', '08:00') }}"
                                class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                        </div>

                        <div
                            class="rounded-xl border border-slate-200 px-3 py-1.5 bg-white focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                            <label for="time_end" class="block text-[11px] font-semibold text-slate-500">
                                Jadwal keluar lembur <span class="text-rose-500">*</span>
                            </label>
                            <input type="time" name="time_end" id="time_end" value="{{ old('time_end', '17:00') }}"
                                class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                        </div>

                        <div
                            class="rounded-xl border border-slate-200 px-3 py-1.5 bg-white focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                            <div class="flex items-center justify-between">
                                <label for="break_duration_minutes"
                                    class="block text-[11px] font-semibold text-slate-500">
                                    Istirahat (menit)
                                </label>
                                <span class="text-[10px] text-slate-400">Opsional</span>
                            </div>
                            <input type="number" name="break_duration_minutes" id="break_duration_minutes" min="0"
                                step="5" value="{{ old('break_duration_minutes', 60) }}" placeholder="60"
                                class="w-full mt-0.5 text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                        </div>
                    </div>
                </div>

                {{-- 3. INFORMASI TAMBAHAN --}}
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-3.5 pb-3 sm:p-6 space-y-2.5">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-base font-extrabold text-slate-900">Informasi Tambahan</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih jenis kompensasi, uraian pekerjaan, dan bukti
                            pendukung.</p>
                    </div>

                    {{-- KOMPENSASI --}}
                    <div class="space-y-1">
                        <label for="compensation_type" class="block text-xs font-bold text-slate-800">
                            Kompensasi <span class="text-rose-500">*</span>
                        </label>
                        <div
                            class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-1.5 focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                            <span
                                class="w-8 h-8 rounded-xl bg-emerald-50 text-[#0F6A3A] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">payments</span>
                            </span>
                            <select id="compensation_type" name="compensation_type" required
                                class="w-full text-sm font-semibold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                                <option value="paid" {{ old('compensation_type', 'paid' )==='paid' ? 'selected' : '' }}>
                                    Paid overtime (Dibayar Uang)
                                </option>
                                <option value="leave" {{ old('compensation_type')==='leave' ? 'selected' : '' }}>
                                    Overtime leave (Cuti Pengganti / GH: 6 Jam = 1 Hari)
                                </option>
                            </select>
                        </div>
                        <p class="text-[11px] text-slate-500 px-0.5" id="compensation_hint">
                            Uang lembur akan dihitung di payroll bulanan.
                        </p>
                    </div>

                    {{-- ALASAN (MAX 200 KARAKTER) --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label for="reason" class="text-xs font-bold text-slate-800">
                                Alasan Lembur <span class="text-rose-500">*</span>
                            </label>
                            <span id="reason_counter" class="text-[11px] text-slate-400 font-mono">0/200</span>
                        </div>
                        <div
                            class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 focus-within:border-[#0F6A3A] focus-within:ring-2 focus-within:ring-emerald-600/15 transition">
                            <textarea id="reason" name="reason" rows="2" maxlength="200" required
                                placeholder="Tuliskan alasan dan pekerjaan lembur secara jelas..."
                                class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none resize-none">{{ old('reason') }}</textarea>
                        </div>
                    </div>

                    {{-- LAMPIRAN BERKAS --}}
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-800">
                            Lampiran Berkas <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <div class="flex items-start gap-2.5">
                            <label for="attachment_files"
                                class="w-14 h-14 shrink-0 rounded-xl border-2 border-dashed border-slate-300 hover:border-[#0F6A3A] bg-slate-50 hover:bg-emerald-50/40 flex flex-col items-center justify-center cursor-pointer transition">
                                <span class="material-symbols-outlined text-lg text-[#0F6A3A]">add_circle_outline</span>
                                <span class="text-[10px] font-bold text-slate-500">Unggah</span>
                            </label>
                            <div class="text-xs text-slate-500 leading-snug">
                                <p id="file_label" class="font-bold text-slate-700">Belum ada berkas dipilih</p>
                                <p class="text-[11px] mt-0.5">
                                    Maksimal 5 berkas (PDF, JPG, PNG, XLSX, XLS, JPEG, DOCX, DOC; maks. 10 MB).
                                </p>
                            </div>
                        </div>
                        <input type="file" id="attachment_files" name="attachment_files[]" multiple
                            accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx" class="hidden">
                    </div>

                    {{-- TOMBOL SUBMIT & BATAL (MOBILE / TABLET) --}}
                    <div class="pt-1 space-y-1.5 lg:hidden">
                        <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white font-bold text-sm shadow-xs transition active:scale-[0.99]">
                            Ajukan Lembur
                        </button>
                        <a href="{{ route('shared.overtime.index') }}"
                            class="block w-full py-2 px-4 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-center font-bold text-xs transition">
                            Batal
                        </a>
                    </div>
                </div>

            </div>

            {{-- KOLOM KANAN (4/12): RINGKASAN ESTIMASI & CATATAN PENGAJUAN (DESKTOP) --}}
            <div class="hidden lg:block lg:col-span-4 lg:sticky lg:top-4 space-y-4">

                {{-- CARD 1: ESTIMASI DURASI LEMBUR --}}
                <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-2xs">
                    <div
                        class="bg-[#0F6A3A] text-white py-2.5 px-4 text-xs font-extrabold uppercase tracking-wider flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-emerald-200">timer</span>
                            <span>Estimasi Lembur</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-white/15">
                            Flat 1x
                        </span>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                                Durasi Lembur Bersih
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-[#0F6A3A] border border-emerald-200">
                                Otomatis
                            </span>
                        </div>

                        <div id="preview_duration" class="text-3xl font-black text-[#0F6A3A] tabular-nums">
                            0 Jam
                        </div>

                        <p id="rounding_note" class="text-xs text-slate-500 leading-relaxed">
                            Minimal 30 menit • Pembulatan ke bawah per 30 menit (0,5 jam)
                        </p>

                        <div class="pt-2 space-y-2 border-t border-slate-100">
                            <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl bg-[#0F6A3A] hover:bg-[#0c552e] text-white font-bold text-sm shadow-xs transition active:scale-[0.99] flex items-center justify-center gap-1.5 cursor-pointer">
                                <span class="material-symbols-outlined text-[18px]">send</span>
                                <span>Ajukan Lembur</span>
                            </button>
                            <a href="{{ route('shared.overtime.index') }}"
                                class="block w-full py-2 px-4 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-center font-bold text-xs sm:text-sm transition">
                                Batal
                            </a>
                        </div>
                    </div>
                </div>

                {{-- CARD 2: CATATAN PENGAJUAN --}}
                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#0F6A3A] text-[18px]">info</span>
                        <h3 class="text-sm font-extrabold text-slate-900">Catatan Pengajuan</h3>
                    </div>

                    <ul class="text-xs text-slate-600 space-y-2 pl-4 list-disc marker:text-[#0F6A3A] leading-relaxed">
                        <li>
                            Durasi bersih <strong class="text-slate-800">&lt; 30 menit</strong> dihitung <strong
                                class="text-slate-800">0 jam</strong> dan tidak dapat diajukan.
                        </li>
                        <li>
                            Perhitungan dimulai dari <strong class="text-slate-800">30 menit</strong> dan dibulatkan
                            <strong class="text-slate-800">ke bawah</strong> per 30 menit (contoh: 55 menit = <strong
                                class="text-slate-800">0,5 jam</strong>, 60 menit = <strong class="text-slate-800">1
                                jam</strong>).
                        </li>
                        <li>
                            Kompensasi <strong class="text-slate-800">Cuti Pengganti (GH)</strong>: setiap 6 jam lembur
                            = 1 hari libur (berlaku 3 bulan).
                        </li>
                        <li>
                            Pengajuan berstatus <strong class="text-amber-700">Menunggu</strong> masih dapat dibatalkan
                            sebelum diproses oleh atasan.
                        </li>
                    </ul>
                </div>

            </div>

        </form>
    </div>
</div>

<script>
    (function () {
        const shiftSelect = document.getElementById('shift_select');
        const shiftTypeInput = document.getElementById('shift_type_input');
        const workdayContainer = document.getElementById('workday_container');
        const dayoffContainer = document.getElementById('dayoff_container');
        const breakBadge = document.getElementById('break_hours_badge');

        const beforeMin = document.getElementById('overtime_before_minutes');
        const beforeBreak = document.getElementById('overtime_before_break_minutes');
        const afterMin = document.getElementById('overtime_after_minutes');
        const afterBreak = document.getElementById('overtime_after_break_minutes');
        const breakMin = document.getElementById('overtime_break_minutes');

        const timeStart = document.getElementById('time_start');
        const timeEnd = document.getElementById('time_end');
        const dayoffBreak = document.getElementById('break_duration_minutes');

        const previewDuration = document.getElementById('preview_duration');
        const mobilePreviewDuration = document.getElementById('mobile_preview_duration');
        const roundingNote = document.getElementById('rounding_note');
        const mobileRoundingNote = document.getElementById('mobile_rounding_note');

        const compSelect = document.getElementById('compensation_type');
        const compHint = document.getElementById('compensation_hint');
        const reasonArea = document.getElementById('reason');
        const reasonCounter = document.getElementById('reason_counter');
        const fileInput = document.getElementById('attachment_files');
        const fileLabel = document.getElementById('file_label');

        function updateShiftMode() {
            const selectedOpt = shiftSelect.options[shiftSelect.selectedIndex];
            const type = selectedOpt ? (selectedOpt.getAttribute('data-type') || 'workday') : 'workday';
            shiftTypeInput.value = type;

            if (type === 'dayoff') {
                workdayContainer.classList.add('hidden');
                dayoffContainer.classList.remove('hidden');
            } else {
                workdayContainer.classList.remove('hidden');
                dayoffContainer.classList.add('hidden');
                const breakHours = selectedOpt?.getAttribute('data-break-hours') || '12:00 - 13:00';
                if (breakBadge) breakBadge.textContent = 'Jam istirahat: ' + breakHours;
            }
            calculatePreview();
        }

        function calculatePreview() {
            const type = shiftTypeInput.value;
            let netMinutes = 0;

            if (type === 'dayoff') {
                const startVal = timeStart.value;
                const endVal = timeEnd.value;
                const breakM = parseInt(dayoffBreak.value) || 0;

                if (startVal && endVal) {
                    const s = startVal.split(':').map(Number);
                    const e = endVal.split(':').map(Number);
                    let startM = s[0] * 60 + s[1];
                    let endM = e[0] * 60 + e[1];
                    if (endM < startM) endM += 24 * 60;
                    netMinutes = Math.max(0, (endM - startM) - breakM);
                }
            } else {
                const b = Math.max(0, (parseInt(beforeMin.value) || 0) - (parseInt(beforeBreak.value) || 0));
                const a = Math.max(0, (parseInt(afterMin.value) || 0) - (parseInt(afterBreak.value) || 0));
                const brk = Math.max(0, parseInt(breakMin.value) || 0);
                netMinutes = b + a + brk;
            }

            let calculated = 0;
            let noteText = '';
            if (netMinutes < 30) {
                calculated = 0;
                noteText = netMinutes > 0
                    ? 'Total ' + netMinutes + ' menit (< 30 mnt belum memenuhi minimal lembur)'
                    : 'Minimal 30 menit • Pembulatan ke bawah per 30 menit (0,5 jam)';
            } else {
                const halfHours = Math.floor(netMinutes / 30);
                calculated = Number((halfHours * 0.5).toFixed(1));
                noteText = 'Total ' + netMinutes + ' menit • Dibulatkan ke bawah menjadi ' + calculated + ' jam';
            }

            if (previewDuration) previewDuration.textContent = calculated + ' Jam';
            if (mobilePreviewDuration) mobilePreviewDuration.textContent = calculated + ' Jam';
            if (roundingNote) roundingNote.textContent = noteText;
            if (mobileRoundingNote) mobileRoundingNote.textContent = noteText;
        }

        shiftSelect?.addEventListener('change', updateShiftMode);

        [beforeMin, beforeBreak, afterMin, afterBreak, breakMin, timeStart, timeEnd, dayoffBreak].forEach(el => {
            el?.addEventListener('input', calculatePreview);
            el?.addEventListener('change', calculatePreview);
        });

        compSelect?.addEventListener('change', function () {
            if (this.value === 'leave') {
                compHint.textContent = 'Lembur akan dikonversi menjadi saldo cuti pengganti (GH): 6 jam = 1 hari cuti, berlaku 3 bulan.';
            } else {
                compHint.textContent = 'Uang lembur akan dihitung di payroll bulanan.';
            }
        });

        reasonArea?.addEventListener('input', function () {
            reasonCounter.textContent = this.value.length + '/200';
        });

        fileInput?.addEventListener('change', function () {
            const count = this.files.length;
            if (count > 0) {
                const names = Array.from(this.files).map(f => f.name).join(', ');
                fileLabel.textContent = count + ' berkas dipilih: ' + names;
            } else {
                fileLabel.textContent = 'Belum ada berkas dipilih';
            }
        });

        if (reasonArea && reasonCounter) {
            reasonCounter.textContent = reasonArea.value.length + '/200';
        }
        updateShiftMode();
    })();
</script>
@endsection
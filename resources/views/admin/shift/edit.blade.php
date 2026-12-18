@extends('layouts.app')

@section('title', 'Edit Shift')

@php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
$polaKerjaSaatIni = old('hari_kerja', is_array($shift->pola_kerja) ? $shift->pola_kerja :
(json_decode($shift->pola_kerja, true) ?? []));
@endphp

@section('content')
<div class="w-full space-y-6 pb-12">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . 'shift.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar shift">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Edit Shift: {{ $shift->nama_shift }}
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            PERBARUI SHIFT
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Perbarui jam kerja, waktu istirahat, pola hari, toleransi keterlambatan, dan lembur otomatis.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'shift.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Shift
                </a>
            </div>
        </div>
    </div>

    <!-- ALERT ERROR -->
    @if($errors->any())
    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm">
        <div class="flex items-center gap-2 font-bold text-sm mb-1">
            <span class="material-symbols-outlined text-base text-red-600">error</span>
            Periksa kembali isian formulir shift:
        </div>
        <ul class="list-disc list-inside text-xs space-y-1 pl-1">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- FORM CARD -->
    <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-gray-200/80 w-full">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 mb-6">
            <div>
                <h2 class="text-base font-bold text-gray-800">Pengaturan Jadwal Shift</h2>
                <p class="text-xs text-gray-500 mt-0.5">Perubahan jadwal akan berlaku sesuai konfigurasi shift yang
                    disimpan.</p>
            </div>
            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                * Wajib diisi
            </span>
        </div>

        <form action="{{ route($routePrefix . 'shift.update', $shift->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                {{-- Nama Shift --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Nama Shift <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_shift" value="{{ old('nama_shift', $shift->nama_shift) }}"
                        placeholder="Contoh: Office Normal, Security Malam"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 @error('nama_shift') border-red-500 @enderror">
                    @error('nama_shift') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Jam Masuk --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Jam Masuk <span class="text-rose-500">*</span>
                    </label>
                    <input type="time" id="jam_masuk" name="jam_masuk"
                        value="{{ old('jam_masuk', \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')) }}"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 @error('jam_masuk') border-red-500 @enderror">
                    @error('jam_masuk') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Jam Pulang --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Jam Pulang <span class="text-rose-500">*</span>
                    </label>
                    <input type="time" id="jam_pulang" name="jam_pulang"
                        value="{{ old('jam_pulang', \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i')) }}"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 @error('jam_pulang') border-red-500 @enderror">
                    @error('jam_pulang') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Auto-Deteksi Shift Lintas Hari --}}
                <div id="cross-day-shift-alert"
                    class="hidden md:col-span-2 rounded-2xl border border-indigo-200 bg-indigo-50/90 p-4 text-xs text-indigo-900">
                    <div class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-indigo-600 text-lg shrink-0 mt-0.5">dark_mode</span>
                        <div class="space-y-1">
                            <p class="font-bold text-indigo-900">
                                Shift Lintas Hari (+1 Hari <span id="cross-day-duration-label"></span>) Terdeteksi
                            </p>
                            <p class="text-indigo-800 leading-relaxed">
                                Jam pulang berada di hari berikutnya. Pilih <strong>Pola Kerja</strong> berdasarkan hari <strong>MULAI masuk shift</strong> (misalnya shift Jumat 17:00 – Sabtu 07:00 cukup centang hari Jumat). Sistem otomatis mengaitkan pulang pagi &amp; absen dini hari ke tanggal kerja mulai shift, serta membuka absen masuk mulai 3 jam sebelum jam masuk.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Istirahat Mulai --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Jam Istirahat Mulai <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <input type="time" name="jam_istirahat_mulai"
                        value="{{ old('jam_istirahat_mulai', $shift->jam_istirahat_mulai ? \Carbon\Carbon::parse($shift->jam_istirahat_mulai)->format('H:i') : '') }}"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                </div>

                {{-- Istirahat Selesai --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Jam Istirahat Selesai <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <input type="time" name="jam_istirahat_selesai"
                        value="{{ old('jam_istirahat_selesai', $shift->jam_istirahat_selesai ? \Carbon\Carbon::parse($shift->jam_istirahat_selesai)->format('H:i') : '') }}"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                </div>

                {{-- Pola Kerja --}}
                <div class="md:col-span-2 bg-gray-50/80 p-4 rounded-2xl border border-gray-200/80">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                            Pola Kerja (Pilih Hari) <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="toggleAllHari(true)"
                                class="text-[11px] font-bold text-emerald-700 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-2.5 py-1 rounded-lg transition">
                                Pilih Semua
                            </button>
                            <button type="button" onclick="toggleAllHari(false)"
                                class="text-[11px] font-bold text-gray-600 hover:text-gray-800 bg-white hover:bg-gray-100 border border-gray-200 px-2.5 py-1 rounded-lg transition">
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        @foreach($hari as $h)
                        <label
                            class="cursor-pointer flex items-center gap-2 px-3.5 py-2 bg-white rounded-xl border border-gray-200 hover:border-emerald-400 transition-colors">
                            <input type="checkbox" name="hari_kerja[]" value="{{ $h }}" id="hari_{{ $h }}"
                                class="hari-checkbox w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-gray-300"
                                {{ in_array($h, $polaKerjaSaatIni) ? 'checked' : '' }}>
                            <span class="text-xs font-semibold text-gray-700">{{ $h }}</span>
                        </label>
                        @endforeach
                    </div>
                    @error('hari_kerja') <p class="text-xs text-red-500 mt-2">{{ $message }}</p> @enderror
                </div>

                {{-- Toleransi --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Toleransi Keterlambatan (Menit) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" name="toleransi_menit" min="0"
                        value="{{ old('toleransi_menit', $shift->toleransi_menit) }}"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800 @error('toleransi_menit') border-red-500 @enderror">
                    @error('toleransi_menit') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Auto Overtime --}}
                <div class="flex items-end">
                    <label
                        class="flex items-center gap-3 cursor-pointer p-3.5 bg-gray-50/80 rounded-xl border border-gray-200/80 w-full hover:bg-emerald-50/40 hover:border-emerald-300 transition-colors">
                        <input type="checkbox" name="is_auto_overtime" id="auto_ot" value="1" {{ old('is_auto_overtime',
                            $shift->is_auto_overtime) ? 'checked' : '' }}
                        class="w-5 h-5 rounded text-emerald-600 focus:ring-emerald-500 border-gray-300">
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wider text-gray-800">Auto
                                Overtime</span>
                            <span class="block text-xs text-gray-500">Otomatis hitung lembur jika lewat jam
                                pulang</span>
                        </div>
                    </label>
                </div>

                {{-- Mode Sesi Absen (Opsional) --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Mode Sesi Absen Shift
                    </label>
                    @php
                    $currentShiftSessionMode = old('session_mode', $shift->session_mode ?? 'follow_division');
                    @endphp
                    <select name="session_mode"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-colors outline-none text-sm text-gray-800">
                        <option value="follow_division" {{ $currentShiftSessionMode === 'follow_division' ? 'selected' : '' }}>
                            Ikuti Aturan Divisi (Default)
                        </option>
                        <option value="single" {{ $currentShiftSessionMode === 'single' ? 'selected' : '' }}>
                            1x Masuk - Pulang (Reguler)
                        </option>
                        <option value="multi" {{ $currentShiftSessionMode === 'multi' ? 'selected' : '' }}>
                            Multi-Sesi / Berkali-kali
                        </option>
                    </select>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        Berlaku untuk karyawan pada shift ini jika pengaturan <strong>Mode Sesi</strong> di data karyawan disetel ke "Ikuti Aturan Divisi".
                    </p>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap items-center justify-end gap-3 pt-6 border-t border-gray-100">
                <a href="{{ route($routePrefix . 'shift.index') }}"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-600 font-semibold hover:bg-gray-50 transition-all text-sm">
                    <span class="material-symbols-outlined text-base">close</span>
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl shadow-sm transition-all text-sm">
                    <span class="material-symbols-outlined text-base">save</span>
                    Update Shift
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleAllHari(checked) {
        document.querySelectorAll('.hari-checkbox').forEach(cb => {
            cb.checked = checked;
        });
    }

    function updateCrossDayShiftNotice() {
        const masukEl = document.getElementById('jam_masuk');
        const pulangEl = document.getElementById('jam_pulang');
        const alertEl = document.getElementById('cross-day-shift-alert');
        const durationEl = document.getElementById('cross-day-duration-label');
        if (!masukEl || !pulangEl || !alertEl) return;

        const masukVal = (masukEl.value || '').trim();
        const pulangVal = (pulangEl.value || '').trim();
        if (!masukVal || !pulangVal) {
            alertEl.classList.add('hidden');
            return;
        }

        const [mH, mM] = masukVal.split(':').map(Number);
        const [pH, pM] = pulangVal.split(':').map(Number);
        const startMin = (mH * 60) + (mM || 0);
        const endMin = (pH * 60) + (pM || 0);

        if (endMin < startMin) {
            const totalMinutes = (endMin + 1440) - startMin;
            const hours = Math.floor(totalMinutes / 60);
            const mins = totalMinutes % 60;
            if (durationEl) {
                durationEl.textContent = mins > 0 ? `• ${hours} Jam ${mins} Menit` : `• ${hours} Jam`;
            }
            alertEl.classList.remove('hidden');
        } else {
            alertEl.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const masukEl = document.getElementById('jam_masuk');
        const pulangEl = document.getElementById('jam_pulang');
        if (masukEl) {
            masukEl.addEventListener('input', updateCrossDayShiftNotice);
            masukEl.addEventListener('change', updateCrossDayShiftNotice);
        }
        if (pulangEl) {
            pulangEl.addEventListener('input', updateCrossDayShiftNotice);
            pulangEl.addEventListener('change', updateCrossDayShiftNotice);
        }
        updateCrossDayShiftNotice();
    });
</script>
@endpush
@endsection
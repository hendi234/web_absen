@extends('layouts.app')

@section('content')

@php
$isLapangan = $isLapangan ?? app(\App\Services\AttendanceService::class)->isMultiSessionAllowed(Auth::user()->employe);
$isDivisiLapangan = (bool) (Auth::user()?->employe?->division?->is_lapangan ?? false);
$dashboardHomeUrl = route(Auth::user()?->dashboardRouteName() ?? 'dashboard');
$timezone = Auth::user()->employe?->cabang?->timezone ?? config('app.timezone');
$serverTimeIso = \Carbon\Carbon::now($timezone)->toIso8601String();
$isSedangBekerja = $isSedangBekerja ?? false;
$adaAbsenHariIni = isset($absenMasukToday) && $absenMasukToday;
$shift = Auth::user()->employe?->shift;
$hasFace = !empty(Auth::user()->employe?->face_descriptor);

$isBlockedByTimeOffHariIni = $isBlockedByTimeOffHariIni ?? false;
$approvedLeaveHariIni = $approvedLeaveHariIni ?? null;
$timeOffLabelHariIni = $approvedLeaveHariIni
? ($approvedLeaveHariIni->leaveType?->name
?? ($approvedLeaveHariIni->leave_type ? strtoupper((string) $approvedLeaveHariIni->leave_type) : 'Cuti / Izin'))
: 'Cuti / Izin';

$timeOffPeriodeHariIni = null;
if ($approvedLeaveHariIni && $approvedLeaveHariIni->start_date) {
$startTgl = \Carbon\Carbon::parse($approvedLeaveHariIni->start_date, $timezone)->translatedFormat('d M Y');
$endRaw = $approvedLeaveHariIni->end_date ?: $approvedLeaveHariIni->start_date;
$endTgl = \Carbon\Carbon::parse($endRaw, $timezone)->translatedFormat('d M Y');
$timeOffPeriodeHariIni = $startTgl === $endTgl ? $startTgl : "{$startTgl} s.d. {$endTgl}";
}

$sessionError = session('error');
$isDuplicateTimeOffError = $sessionError && $isBlockedByTimeOffHariIni
&& (str_contains(strtolower($sessionError), strtolower($timeOffLabelHariIni))
|| str_contains(strtolower($sessionError), 'cuti')
|| str_contains(strtolower($sessionError), 'izin'));

$isSesiBaruHariIni = $isLapangan && $adaAbsenHariIni &&
\Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->isToday();
$sudahSelesai = !$isLapangan && $adaAbsenHariIni && !$isSedangBekerja;
$isCrossDay = $isCrossDay ?? false;
$isCrossDayShift = $shift
? (\Carbon\Carbon::parse($shift->jam_pulang)->format('H:i:s') < \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i:s'))
: false;
$isWindowOpen = (bool) ($checkInWindowStatus['is_open'] ?? true);
$windowOpensAt = $checkInWindowStatus['opens_at_formatted'] ?? null;
$activeCheckInDateFormatted = ($isSedangBekerja && $absenMasukToday)
? \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->locale('id')->translatedFormat('d M Y')
: null;
$activeCheckInTimeFormatted = ($isSedangBekerja && $absenMasukToday)
? \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')
: null;

$hour = now($timezone)->format('H');
if ($hour < 12) { $greeting='Selamat Pagi' ; } elseif ($hour < 18) { $greeting='Selamat Siang' ; } else {
    $greeting='Selamat Malam' ; } @endphp {{-- MOBILE (< md) --}} <div
    class="block md:hidden -mx-3 -mt-3 bg-slate-50 min-h-screen pb-6 relative">
    {{-- HEADER HIJAU GELAP --}}
    <div
        class="bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 rounded-b-[2rem] {{ $shift ? 'pt-6 pb-20' : 'pt-6 pb-8' }} px-5 shadow-lg relative">
        <div class="flex justify-center items-center mb-4 relative min-h-[36px]">
            @if($isDivisiLapangan)
            <a href="{{ $dashboardHomeUrl }}"
                class="absolute left-0 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 border border-white/20 flex items-center justify-center text-white transition-colors"
                aria-label="Kembali ke Home" title="Kembali ke Home">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>
            </a>
            @endif
            <div
                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/15 border border-white/20 rounded-full {{ $isDivisiLapangan ? 'max-w-[calc(100%-5rem)]' : '' }} whitespace-nowrap">
                <span class="material-symbols-outlined text-yellow-300 text-sm shrink-0">wb_sunny</span>
                <span class="text-[10px] text-white uppercase tracking-widest font-semibold truncate">{{ $greeting }}, {{
                    Auth::user()->name }}</span>
            </div>
        </div>
        <h1 class="text-center text-5xl font-black text-white tracking-tight" id="clock-mobile">{{
            now($timezone)->format('H:i') }}</h1>
        <p class="text-center text-[11px] text-white/75 uppercase tracking-widest font-medium mt-2">{{
            now($timezone)->translatedFormat('l, d F Y') }}</p>
        <div class="flex justify-center mt-3">
            <span class="text-[10px] text-white/70 flex items-center gap-1">
                <span class="material-symbols-outlined text-xs">rocket_launch</span>
                {{ ($isDivisiLapangan || $isLapangan) ? 'Divisi Lapangan 🛠️' : 'Semangat Kerja 🚀' }}
            </span>
        </div>
        @if($shift)
        <div class="flex justify-center mt-2">
            <span
                class="px-3 py-1 bg-white/15 border border-white/25 rounded-lg text-[10px] text-white flex items-center gap-1.5 shadow-sm flex-wrap justify-center">
                <span class="material-symbols-outlined text-xs">schedule</span>
                <span>Shift: <strong>{{ $shift->nama_shift }}</strong> ({{
                \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }} - {{
                \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') }})</span>
                @if($isCrossDayShift)
                <span class="px-1.5 py-0.5 rounded bg-indigo-500/80 text-white text-[9px] font-bold">Lintas Hari</span>
                @endif
            </span>
        </div>
        @else
        <div class="flex justify-center mt-2">
            <span
                class="px-3 py-1 bg-white/15 border border-white/25 rounded-lg text-[10px] text-white flex items-center gap-1 shadow-sm">
                <span class="material-symbols-outlined text-xs">all_inclusive</span>
                <strong>Jadwal Fleksibel (Tanpa Shift)</strong>
            </span>
        </div>
        @endif

        @if($isSedangBekerja && $isCrossDay && $activeCheckInDateFormatted)
        <div class="flex justify-center mt-2.5">
            <div class="px-3 py-1.5 bg-amber-400/20 border border-amber-300/40 rounded-xl text-[10px] text-amber-100 flex items-center gap-1.5 text-center">
                <span class="material-symbols-outlined text-xs text-amber-200 shrink-0">dark_mode</span>
                <span>Sesi aktif sejak kemarin (<strong>{{ $activeCheckInDateFormatted }} &bull; {{ $activeCheckInTimeFormatted }}</strong>)</span>
            </div>
        </div>
        @endif

        @if($shift)
        <div class="flex items-center justify-center mt-6 px-2">
            <div class="flex flex-col items-center">
                <div
                    class="w-7 h-7 rounded-full flex items-center justify-center border-2 {{ ($isLapangan ? !$isSedangBekerja : ($adaAbsenHariIni || $isSedangBekerja)) ? 'bg-white border-white' : 'bg-white/20 border-white/40' }}">
                    @if($isLapangan)
                    @if(!$isSedangBekerja)
                    <span class="w-2 h-2 rounded-full bg-[#0F6A3A]"></span>
                    @else
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    @endif
                    @else
                    @if($adaAbsenHariIni || $isSedangBekerja)
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    @else
                    <span class="w-2 h-2 rounded-full bg-white"></span>
                    @endif
                    @endif
                </div>
                <span class="text-[9px] text-white/85 mt-1.5 font-medium">{{ $isLapangan ? 'Standby' : 'Belum' }}</span>
            </div>
            <div
                class="flex-1 h-[2px] mx-3 mb-5 {{ ($isLapangan ? $isSedangBekerja : ($adaAbsenHariIni || $isSedangBekerja)) ? 'bg-white' : 'bg-white/25' }}">
            </div>
            <div class="flex flex-col items-center">
                <div
                    class="w-7 h-7 rounded-full flex items-center justify-center border-2 {{ $isSedangBekerja ? 'bg-white border-white' : ($isLapangan ? 'bg-white/20 border-white/40' : ($adaAbsenHariIni ? 'bg-white border-white' : 'bg-white/20 border-white/40')) }}">
                    @if($isSedangBekerja)
                    <span class="w-2 h-2 rounded-full bg-[#0F6A3A]"></span>
                    @elseif(!$isLapangan && $adaAbsenHariIni)
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    @else
                    <span class="w-2 h-2 rounded-full bg-white/70"></span>
                    @endif
                </div>
                <span class="text-[9px] text-white/85 mt-1.5 font-medium">Masuk</span>
            </div>
            <div class="flex-1 h-[2px] mx-3 mb-5 {{ $sudahSelesai ? 'bg-white' : 'bg-white/25' }}"></div>
            <div class="flex flex-col items-center">
                <div
                    class="w-7 h-7 rounded-full flex items-center justify-center border-2 {{ $sudahSelesai ? 'bg-white border-white' : 'bg-white/20 border-white/40' }}">
                    @if($sudahSelesai)
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    @else
                    <span class="w-2 h-2 rounded-full bg-white/70"></span>
                    @endif
                </div>
                <span class="text-[9px] text-white/85 mt-1.5 font-medium">Pulang</span>
            </div>
        </div>
        @else
        <div class="mt-8 bg-white rounded-2xl p-2 shadow-lg flex gap-2">
            @if(!$hasFace)
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed">
                <span class="material-symbols-outlined text-base">no_photography</span> Wajah Belum Terdaftar
            </div>
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed">
                <span class="material-symbols-outlined text-base">no_photography</span> Wajah Belum Terdaftar
            </div>
            @elseif($isBlockedByTimeOffHariIni)
            <div
                class="flex-1 bg-gradient-to-r from-indigo-600 to-violet-600 text-white rounded-xl py-3 px-2 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed shadow-sm">
                <span class="material-symbols-outlined text-base">event_available</span> {{ $timeOffLabelHariIni }}
            </div>
            <div
                class="flex-1 bg-slate-100 text-slate-500 rounded-xl py-3 px-2 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed">
                <span class="material-symbols-outlined text-base">block</span> Absen Dinonaktifkan
            </div>
            @else
            @if(!$isLapangan && ($isSedangBekerja || $adaAbsenHariIni))
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed">
                <span class="material-symbols-outlined text-base">{{ $sudahSelesai ? 'check_circle' : 'login' }}</span>
                {{ $sudahSelesai ? 'Selesai' : 'Sudah Masuk' }}
            </div>
            @else
            <a href="{{ route('shared.absensi.form-masuk') }}"
                class="flex-1 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] hover:opacity-95 transition-colors">
                <span class="material-symbols-outlined text-base">login</span> {{ $isLapangan && $adaAbsenHariIni ? 'Sesi Baru' : 'Absen Masuk' }}
            </a>
            @endif

            @if($isSedangBekerja)
            <a href="{{ route('shared.absensi.form-keluar') }}"
                class="flex-1 bg-gradient-to-r from-orange-500 to-red-500 text-white rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] hover:opacity-95 transition-colors">
                <span class="material-symbols-outlined text-base">logout</span> Absen Pulang
            </a>
            @else
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px]">
                <span class="material-symbols-outlined text-base">logout</span> Absen Pulang
            </div>
            @endif
            @endif
        </div>
        @endif
    </div>

    @if($shift)
    <div class="flex flex-col items-center justify-center -mt-14 relative z-10">
        @if(!$hasFace)
        <div
            class="w-28 h-28 rounded-full bg-slate-300 shadow-xl border-4 border-white flex flex-col items-center justify-center text-center cursor-not-allowed relative">
            <span class="material-symbols-outlined text-slate-500 text-4xl">no_photography</span>
            <div class="font-black text-slate-600 text-[10px] mt-1 px-2 leading-tight">Wajah Belum<br>Terdaftar</div>
        </div>
        @elseif($isBlockedByTimeOffHariIni)
        <div
            class="w-28 h-28 rounded-full bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 text-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center cursor-not-allowed relative px-2">
            <span class="material-symbols-outlined text-indigo-100 text-3xl">event_available</span>
            <div class="font-black text-white text-[10px] mt-1 leading-tight line-clamp-2">{{ $timeOffLabelHariIni }}
            </div>
            <div class="text-[8px] text-indigo-100/90 mt-0.5 font-medium">Disetujui</div>
        </div>
        @elseif($sudahSelesai)
        <div
            class="w-28 h-28 rounded-full bg-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center relative">
            <div class="absolute inset-0 rounded-full border-4 border-[#0F6A3A]/30"></div>
            <span class="material-symbols-outlined text-[#0F6A3A] text-4xl">task_alt</span>
            <div class="font-black text-[#0F6A3A] text-xs mt-1 tracking-wide">SELESAI</div>
            <div class="text-[8px] text-slate-400 mt-0.5">Absen hari ini selesai</div>
        </div>
        @elseif(!$isSedangBekerja && !$isLapangan && !$isWindowOpen && $windowOpensAt)
        <div
            class="w-28 h-28 rounded-full bg-slate-200 shadow-xl border-4 border-white flex flex-col items-center justify-center text-center cursor-not-allowed relative px-2">
            <span class="material-symbols-outlined text-slate-500 text-3xl">schedule</span>
            <div class="font-black text-slate-600 text-[10px] mt-1 leading-tight">DIBUKA<br>{{ $windowOpensAt }}</div>
            <div class="text-[8px] text-slate-500 mt-0.5 leading-tight">Belum waktu masuk</div>
        </div>
        @elseif(!$isSedangBekerja)
        <a href="{{ route('shared.absensi.form-masuk') }}"
            class="group w-28 h-28 rounded-full bg-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center transition-colors duration-200 relative overflow-hidden">
            <div
                class="absolute inset-0 bg-gradient-to-br from-[#0F6A3A]/0 to-[#0F6A3A]/5 group-hover:to-[#0F6A3A]/15 transition-colors">
            </div>
            <span class="material-symbols-outlined text-[#0F6A3A] text-4xl relative z-10">login</span>
            <div class="font-black text-[#0F6A3A] text-xs mt-1 relative z-10">{{ $isSesiBaruHariIni ? 'SESI BARU' :
                'ABSEN MASUK' }}</div>
            <div class="text-[8px] text-slate-400 mt-0.5 relative z-10">Klik untuk mulai</div>
        </a>
        @else
        <a href="{{ route('shared.absensi.form-keluar') }}"
            class="group w-28 h-28 rounded-full bg-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center transition-colors duration-200 relative overflow-hidden">
            <div
                class="absolute inset-0 bg-gradient-to-br from-orange-500/0 to-orange-500/10 group-hover:to-orange-500/20 transition-colors">
            </div>
            <span class="material-symbols-outlined text-orange-500 text-4xl relative z-10">logout</span>
            <div class="font-black text-orange-500 text-xs mt-1 relative z-10">ABSEN PULANG</div>
            <div class="text-[8px] text-slate-400 mt-0.5 relative z-10">Klik untuk selesai</div>
        </a>
        @if($isLapangan)
        <a href="{{ route('shared.absensi.form-masuk') }}"
            class="mt-2 inline-flex items-center gap-1 rounded-full bg-white px-3 py-1 text-[10px] font-bold text-emerald-700 shadow-sm border border-emerald-200 hover:bg-emerald-50">
            <span class="material-symbols-outlined text-xs">login</span> Lupa pulang? Mulai Sesi Baru
        </a>
        @endif
        @endif
    </div>
    @endif

    <div class="px-4 {{ $shift ? 'mt-5' : 'mt-6' }} space-y-4">
        @if(!$hasFace)
        <div class="bg-red-50 border-l-4 border-red-500 p-3 rounded-r-xl shadow-sm">
            <div class="flex items-start gap-2">
                <span class="material-symbols-outlined text-red-500 text-lg mt-0.5">face_retouching_off</span>
                <div>
                    <p class="font-bold text-red-800 text-xs">Absensi Diblokir!</p>
                    <p class="text-[10px] text-red-700 mt-1 leading-relaxed">Wajah Anda belum terdaftar di sistem. Anda
                        tidak dapat melakukan absensi. Silakan hubungi <b>HRD</b> untuk melakukan pendaftaran wajah.</p>
                </div>
            </div>
        </div>
        @endif

        @if($isBlockedByTimeOffHariIni)
        <div
            class="bg-gradient-to-r from-indigo-600 via-indigo-700 to-violet-700 text-white p-3.5 rounded-2xl shadow-md">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-white text-base">event_available</span>
                </div>
                <div>
                    <p class="font-bold text-white text-xs">Tercatat {{ $timeOffLabelHariIni }} Disetujui</p>
                    <p class="text-[10px] text-indigo-100 mt-1 leading-relaxed">
                        Anda sedang dalam masa <b class="text-white">{{ $timeOffLabelHariIni }}</b> periode
                        <b class="text-white">{{ $timeOffPeriodeHariIni }}</b>, sehingga tidak perlu melakukan absensi.
                    </p>
                </div>
            </div>
        </div>
        @elseif($sessionError && !str_contains(strtolower($sessionError), 'wajah'))
        <div
            class="bg-red-50 border border-red-200 dark:border-red-800 text-red-800 rounded-xl px-3 py-2.5 flex items-start gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-red-500 text-[18px] shrink-0 mt-0.5">error</span>
            <div class="flex-1 min-w-0">
                <p class="font-bold leading-tight">Perhatian</p>
                <p class="text-red-700 mt-0.5 leading-snug">{{ $sessionError }}</p>
            </div>
            <button type="button" onclick="this.parentElement.remove()"
                class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
                aria-label="Tutup notifikasi">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>
        @endif

        @if(session('warning'))
        <div
            class="bg-amber-50 border border-amber-200 dark:border-amber-800 text-amber-800 rounded-xl px-3 py-2.5 flex items-start gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-amber-500 text-[18px] shrink-0 mt-0.5">warning</span>
            <div class="flex-1 min-w-0">
                <p class="font-bold leading-tight">Pemberitahuan</p>
                <p class="text-amber-700 mt-0.5 leading-snug">{{ session('warning') }}</p>
            </div>
            <button type="button" onclick="this.parentElement.remove()"
                class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
                aria-label="Tutup notifikasi">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>
        @endif

        @if(session('success'))
        <div
            class="bg-emerald-50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 rounded-xl px-3 py-2.5 flex items-center gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0">check_circle</span>
            <p class="flex-1 min-w-0 font-medium leading-snug">{{ session('success') }}</p>
            <button type="button" onclick="this.parentElement.remove()"
                class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
                aria-label="Tutup notifikasi">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>
        @endif

        @if(session('info'))
        <div
            class="bg-blue-50 border border-blue-200 dark:border-blue-800 text-blue-800 rounded-xl px-3 py-2.5 flex items-center gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-blue-500 text-[18px] shrink-0">info</span>
            <p class="flex-1 min-w-0 font-medium leading-snug">{{ session('info') }}</p>
            <button type="button" onclick="this.parentElement.remove()"
                class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
                aria-label="Tutup notifikasi">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#0F6A3A] text-base">history</span> Riwayat Absensi
                    </h3>
                    <p class="text-[10px] text-slate-400 mt-0.5">7 hari terakhir</p>
                </div>
                @if(isset($historyAbsensi) && $historyAbsensi->count() > 0)
                <a href="{{ route('shared.absensi.history') }}"
                    class="text-[10px] text-[#0F6A3A] font-semibold hover:underline flex items-center gap-0.5">
                    Lihat semua <span class="material-symbols-outlined text-xs">arrow_forward</span>
                </a>
                @endif
            </div>
            <div class="p-3 space-y-3 max-h-96 overflow-y-auto">
                @forelse($historyAbsensi ?? [] as $index => $row)
                @php
                $descStr = (string) ($row->desc ?? '');
                $isTimeOffRow = preg_match('/^\[Time Off:\s*([^\]]+)\](.*)$/i', $descStr, $timeOffMatch);
                $timeOffBadgeText = $isTimeOffRow ? trim($timeOffMatch[1]) : null;
                $timeOffReasonText = $isTimeOffRow ? trim(ltrim((string) ($timeOffMatch[2] ?? ''), " \t\n\r\0\x0B-–—"))
                : null;
                $keteranganTampil = $isTimeOffRow
                ? ($timeOffReasonText !== '' ? "{$timeOffBadgeText} - {$timeOffReasonText}" : $timeOffBadgeText)
                : ($descStr !== '' ? $descStr : 'Tidak ada keterangan');

                $hasAbsenMasukFisik = $row->absenMasuk && $row->absenMasuk->time_attendance;

                $isAutoClosed = false;
                if ($row->absenKeluar) {
                $foto = $row->absenKeluar->foto ?? '';
                $descKeluar = $row->absenKeluar->desc ?? '';
                if ((bool) ($row->absenKeluar->is_auto_closed ?? false) || $foto === 'auto_closed_atasan.jpg' || str_contains($descKeluar, 'Belum absen pulang') || str_contains($descKeluar, 'Auto-Close')) {
                $isAutoClosed = true;
                }
                }

                $jamMasukText = $hasAbsenMasukFisik
                ? \Carbon\Carbon::parse($row->absenMasuk->time_attendance)->timezone($timezone)->format('H:i')
                : ($isTimeOffRow ? '--:--' : '-');

                $jamPulangText = ($isTimeOffRow && !$row->absenKeluar?->time_attendance) ? '--:--' : ($row->status ? 'Sedang bekerja' : 'Belum absen');
                $jamPulangColor = 'text-slate-400';
                if (!$row->status && $row->absenKeluar && $row->absenKeluar->time_attendance && !$isAutoClosed) {
                $jamPulangText =
                \Carbon\Carbon::parse($row->absenKeluar->time_attendance)->timezone($timezone)->format('H:i')
                . (!empty($row->is_cross_day_out) && !empty($row->keluar_date_label) ? ' (' . $row->keluar_date_label . ')' : '');
                $jamPulangColor = 'text-orange-600';
                } elseif (!$row->status && $isAutoClosed) {
                $jamPulangText = 'Auto-Close';
                $jamPulangColor = 'text-rose-600';
                }

                $durasiText = ($isTimeOffRow && !$row->work_time) ? '-' : '-';
                if ($row->work_time && !$isAutoClosed) {
                $durasiText = $row->work_time;
                }

                $todayStr = \Carbon\Carbon::now($timezone)->format('Y-m-d');
                $rowDateStr = \Carbon\Carbon::parse($row->tanggal)->format('Y-m-d');
                $isToday = ($rowDateStr === $todayStr);
                $hasManualKeluar = $row->absenKeluar && !$isAutoClosed;
                $isDailyClosedNoOut = !$hasManualKeluar && ($isAutoClosed || str_contains($descStr, 'Belum absen pulang') || (!$isToday && $hasAbsenMasukFisik && !$row->status));
                if ($hasManualKeluar) {
                $statusText = 'Selesai';
                $statusBadge = 'bg-green-100 text-green-700';
                } elseif ($isDailyClosedNoOut) {
                $statusText = 'Tidak Absen Pulang';
                $statusBadge = 'bg-rose-100 text-rose-700';
                } elseif ($isSedangBekerja && ($isToday || $row->status)) {
                $statusText = 'Sedang Bekerja';
                $statusBadge = 'bg-yellow-100 text-yellow-700';
                } else {
                $statusText = 'Tidak Absen Pulang';
                $statusBadge = 'bg-rose-100 text-rose-700';
                }
                @endphp
                <div
                    class="{{ $isTimeOffRow ? 'bg-gradient-to-r from-indigo-50/90 via-sky-50/70 to-teal-50/60 border-indigo-200/90' : 'bg-slate-50 border-slate-100' }} rounded-xl p-3 border shadow-xs">
                    <div class="flex justify-between items-center mb-2 gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div
                                class="w-8 h-8 rounded-full {{ $isTimeOffRow ? 'bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-[#0F6A3A]/10 text-[#0F6A3A]' }} flex items-center justify-center overflow-hidden shrink-0">
                                @if($isTimeOffRow)
                                <span class="material-symbols-outlined text-sm">event_available</span>
                                @elseif($row->user && $row->user->avatar_url)
                                <img src="{{ asset('storage/karyawan/' . $row->user->avatar_url) }}"
                                    class="w-full h-full object-cover"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <span class="material-symbols-outlined text-sm" style="display: none;">person</span>
                                @else
                                <span class="material-symbols-outlined text-sm">person</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $row->user->name ??
                                    Auth::user()->name }}</p>
                                <p class="text-[9px] text-slate-500">{{
                                    \Carbon\Carbon::parse($row->tanggal)->translatedFormat('l, d F Y') }}</p>
                            </div>
                        </div>
                        @if($isTimeOffRow)
                        <span
                            class="text-[9px] px-2.5 py-0.5 rounded-full font-bold bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs shrink-0">{{
                            $timeOffBadgeText }}</span>
                        @else
                        <span class="text-[9px] px-2 py-0.5 rounded-full font-bold shrink-0 {{ $statusBadge }}">{{
                            $statusText }}</span>
                        @endif
                    </div>
                    @if($row->is_out_of_radius)
                    <div class="mt-1">
                        @if($row->approval_status === 'pending')
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-bold">Menunggu ACC Luar Radius</span>
                        @elseif($row->approval_status === 'rejected')
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[9px] font-bold">Luar Radius Ditolak{{ $row->rejection_reason ? ': ' . $row->rejection_reason : '' }}</span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-teal-100 text-teal-800 text-[9px] font-bold">Luar Radius Disetujui</span>
                        @endif
                    </div>
                    @endif
                    <div class="grid grid-cols-3 gap-2 text-[10px] mt-2">
                        <div>
                            <p class="text-slate-400">Jam Masuk</p>
                            <p class="{{ $hasAbsenMasukFisik ? 'text-green-700' : 'text-slate-500' }} font-bold">{{
                                $jamMasukText }}</p>
                            @if($row->status_terlambat_boolean && !$isAutoClosed)
                            <span class="block text-[8px] text-red-600 font-bold leading-tight mt-0.5">{{
                                $row->status_terlambat_teks }}</span>
                            @endif
                        </div>
                        <div>
                            <p class="text-slate-400">Jam Pulang</p>
                            <p class="font-bold {{ $jamPulangColor }}">{{ $jamPulangText }}</p>
                            @if($row->status_pulang_cepat_boolean && !$isAutoClosed)
                            <span class="block text-[8px] text-yellow-600 font-bold leading-tight mt-0.5">{{
                                $row->status_pulang_cepat_teks }}</span>
                            @endif
                        </div>
                        <div>
                            <p class="text-slate-400">Durasi</p>
                            <p class="text-slate-700 font-bold">{{ $durasiText }}</p>
                        </div>
                    </div>
                    @if($isTimeOffRow)
                    <p class="text-[10px] text-indigo-900 mt-2 pt-2 border-t border-indigo-200/60 truncate">
                        <span class="font-semibold text-indigo-700">Keterangan:</span> {{ $keteranganTampil }}
                    </p>
                    @endif
                </div>
                @empty
                <div class="text-center py-10">
                    <span class="material-symbols-outlined text-4xl text-slate-300">event_busy</span>
                    <p class="text-xs text-slate-400 mt-2">Belum ada riwayat absensi</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
    </div>

    {{-- DESKTOP / TABLET (>= md) --}}
    <div class="hidden md:block">
        <div id="main-content">
            <section
                class="transition-colors text-center space-y-2 py-6 px-3">
                <div
                    class="inline-flex items-center px-3.5 py-1 bg-gradient-to-r from-[#0F6A3A] via-emerald-600 to-teal-600 text-white rounded-full shadow-md">
                    <span class="material-symbols-outlined text-xs mr-1">wb_sunny</span>
                    <span class="text-[10px] md:text-xs uppercase tracking-widest font-medium">{{ $greeting }}, {{
                        Auth::user()->name }}</span>
                </div>
                <h2 class="text-3xl md:text-6xl font-bold text-slate-800" id="clock">{{ now($timezone)->format('H:i') }}
                </h2>
                <p class="text-[11px] md:text-sm text-slate-500 font-medium">{{
                    strtoupper(now($timezone)->translatedFormat('l, d F Y')) }}</p>
                @if($shift)
                <div
                    class="mt-2 inline-flex items-center gap-2 px-4 py-1.5 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 text-emerald-800 rounded-full text-xs font-semibold shadow-2xs">
                    <span class="material-symbols-outlined text-sm text-emerald-700">schedule</span>
                    <span>Shift: {{ $shift->nama_shift }} ({{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }} - {{
                    \Carbon\Carbon::parse($shift->jam_pulang)->format('H:i') }})</span>
                    @if($isCrossDayShift)
                    <span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-bold">Lintas Hari</span>
                    @endif
                </div>
                @else
                <div
                    class="mt-2 inline-flex items-center gap-2 px-4 py-1.5 bg-gradient-to-r from-sky-50 to-indigo-50 border border-sky-200 text-sky-800 rounded-full text-xs font-semibold shadow-2xs">
                    <span class="material-symbols-outlined text-sm text-sky-700">all_inclusive</span>
                    <span>Jadwal Fleksibel (Tanpa Shift)</span>
                </div>
                @endif
            </section>

            @if($isSedangBekerja && $isCrossDay && $activeCheckInDateFormatted)
            <div
                class="max-w-2xl mx-auto mb-4 bg-indigo-50 border border-indigo-200 text-indigo-900 px-4 py-3 rounded-2xl shadow-xs flex items-center gap-3">
                <span class="material-symbols-outlined text-indigo-600 text-xl shrink-0">dark_mode</span>
                <p class="text-xs sm:text-sm">
                    <strong>Sesi Lintas Hari Aktif:</strong> Anda tercatat masuk pada <strong>{{ $activeCheckInDateFormatted }} pukul {{ $activeCheckInTimeFormatted }}</strong>. Silakan gunakan tombol <strong>Absen Pulang</strong> untuk menyelesaikan sesi tersebut.
                </p>
            </div>
            @endif

            @if($isBlockedByTimeOffHariIni)
            <div
                class="max-w-2xl mx-auto mb-6 bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-5 rounded-2xl shadow-lg">
                <div class="flex items-start gap-3.5">
                    <div
                        class="w-11 h-11 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0 mt-0.5">
                        <span class="material-symbols-outlined text-white text-2xl">event_available</span>
                    </div>
                    <div>
                        <div
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-semibold uppercase tracking-wider text-emerald-100 mb-1">
                            Status Cuti Aktif
                        </div>
                        <h3 class="text-base font-bold text-white">Tercatat {{ $timeOffLabelHariIni }} Disetujui</h3>
                        <p class="text-sm text-emerald-50/95 mt-1 leading-relaxed">
                            Anda sedang dalam masa <b class="text-white">{{ $timeOffLabelHariIni }}</b> periode
                            <b class="text-white">{{ $timeOffPeriodeHariIni }}</b>, sehingga Anda tidak perlu melakukan
                            absensi.
                        </p>
                    </div>
                </div>
            </div>
            @elseif($sessionError && !str_contains(strtolower($sessionError), 'wajah') && !$isDuplicateTimeOffError)
            <div
                class="max-w-2xl mx-auto mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-red-500 mt-0.5 text-xl">error</span>
                    <div>
                        <h3 class="text-sm font-bold text-red-800">Perhatian</h3>
                        <p class="text-sm text-red-700 mt-0.5">{{ $sessionError }}</p>
                    </div>
                </div>
            </div>
            @endif

            @if(session('warning'))
            <div
                class="max-w-2xl mx-auto mb-4 bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-xl shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-amber-500 mt-0.5 text-xl">warning</span>
                    <div>
                        <h3 class="text-sm font-bold text-amber-800">Pemberitahuan</h3>
                        <p class="text-sm text-amber-700 mt-0.5">{{ session('warning') }}</p>
                    </div>
                </div>
            </div>
            @endif

            @if(session('success'))
            <div
                class="max-w-2xl mx-auto mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-xl shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-emerald-600 mt-0.5 text-xl">check_circle</span>
                    <p class="text-sm font-medium text-emerald-800 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            @endif

            @if(session('info'))
            <div
                class="max-w-2xl mx-auto mb-4 bg-blue-50 border-l-4 border-blue-500 p-4 rounded-r-xl shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-blue-500 mt-0.5 text-xl">info</span>
                    <p class="text-sm font-medium text-blue-800 mt-0.5">{{ session('info') }}</p>
                </div>
            </div>
            @endif

            @if(!$hasFace)
            <div
                class="max-w-2xl mx-auto mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-red-500 mt-0.5 text-xl">face_retouching_off</span>
                    <div>
                        <h3 class="text-sm font-bold text-red-800">Absensi Diblokir!</h3>
                        <p class="text-sm text-red-700 mt-1 leading-relaxed">Wajah Anda belum terdaftar di sistem. Anda
                            tidak dapat melakukan absensi. Silakan hubungi <b>HRD</b> untuk melakukan pendaftaran wajah.
                        </p>
                    </div>
                </div>
            </div>
            @endif

            <div class="transition-colors">
                <div
                    class="bg-white/90 rounded-2xl md:rounded-3xl p-3 md:p-6 shadow-md border border-slate-100">
                    <div class="flex justify-between items-center relative max-w-md mx-auto">
                        <div class="absolute top-1/2 left-0 w-full h-[2px] bg-slate-200 -translate-y-1/2"></div>
                        @if($isLapangan)
                        @php
                        $stepStandby = !$isSedangBekerja;
                        $stepBekerja = $isSedangBekerja;
                        $steps = [
                        ['label' => 'Standby', 'active' => $stepStandby, 'completed' => true, 'icon' => 'home'],
                        ['label' => 'Bekerja', 'active' => $stepBekerja, 'completed' => $stepBekerja, 'icon' =>
                        'engineering'],
                        ['label' => 'Selesai Sesi', 'active' => false, 'completed' => $isSesiBaruHariIni &&
                        !$isSedangBekerja, 'icon' => 'check_circle'],
                        ];
                        @endphp
                        @else
                        @php
                        $stepBelum = !$adaAbsenHariIni && !$isSedangBekerja;
                        $stepMasuk = $isSedangBekerja;
                        $stepPulang = $sudahSelesai;
                        $steps = [
                        ['label' => 'Belum', 'active' => $stepBelum, 'completed' => $adaAbsenHariIni ||
                        $isSedangBekerja, 'icon' => ($adaAbsenHariIni || $isSedangBekerja) ? 'check_circle' :
                        'radio_button_checked'],
                        ['label' => 'Masuk', 'active' => $stepMasuk, 'completed' => $adaAbsenHariIni, 'icon' =>
                        $adaAbsenHariIni ? 'check_circle' : 'login'],
                        ['label' => 'Pulang', 'active' => $stepPulang, 'completed' => $sudahSelesai, 'icon' =>
                        $sudahSelesai ? 'check_circle' : 'logout'],
                        ];
                        @endphp
                        @endif
                        @foreach($steps as $index => $step)
                        <div class="flex flex-col items-center relative z-10 flex-1 group">
                            <div
                                class="flex items-center justify-center rounded-full transition-colors duration-500 ease-out transform w-8 h-8 text-sm sm:w-10 sm:h-10 sm:text-base md:w-14 md:h-14 md:text-xl {{ $step['completed'] ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-lg ring-2 ring-emerald-300' : ($step['active'] ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-lg ring-4 ring-emerald-200' : 'bg-slate-100 text-slate-400 border border-slate-200') }}">
                                <span class="material-symbols-outlined text-sm md:text-2xl">{{ $step['icon'] }}</span>
                            </div>
                            <span
                                class="mt-2 text-[9px] sm:text-xs md:text-sm text-center font-medium {{ $step['completed'] ? 'text-[#0F6A3A] font-bold' : ($step['active'] ? 'text-[#0F6A3A] font-bold' : 'text-slate-400') }}">{{
                                $step['label'] }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="transition-colors mt-6 md:mt-8 flex flex-col items-center">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 w-full max-w-2xl px-4 md:px-0">
                    @if(!$hasFace)
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-slate-200 text-slate-400 cursor-not-allowed opacity-80">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-300 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">no_photography</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN MASUK</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium text-red-500">Wajah belum
                                terdaftar</div>
                        </div>
                    </div>
                    @elseif($isBlockedByTimeOffHariIni)
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 text-white cursor-not-allowed">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/15 border border-white/25 flex items-center justify-center mb-4 shadow-inner">
                                <span
                                    class="material-symbols-outlined text-4xl sm:text-5xl text-white">event_available</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide text-white">ABSEN MASUK</div>
                            <div
                                class="mt-2 px-3 py-1 rounded-full bg-white/15 text-xs sm:text-sm font-semibold text-indigo-50">
                                Tercatat {{ $timeOffLabelHariIni }}</div>
                        </div>
                    </div>
                    @elseif(!$isLapangan && ($isSedangBekerja || $adaAbsenHariIni))
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-slate-200 text-slate-400 cursor-not-allowed opacity-80 select-none">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/40 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">login</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN MASUK</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium">
                                @if($adaAbsenHariIni)
                                Sudah Masuk: {{
                                \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')
                                }}
                                @else
                                Sesi sedang aktif
                                @endif
                            </div>
                        </div>
                    </div>
                    @elseif(!$isLapangan && !$isWindowOpen && $windowOpensAt)
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-slate-200 text-slate-500 cursor-not-allowed opacity-85 select-none">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/50 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">schedule</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN MASUK</div>
                            <div class="text-xs sm:text-sm opacity-95 mt-2 font-semibold text-slate-600">
                                Absen Masuk Dibuka Pukul {{ $windowOpensAt }}
                            </div>
                        </div>
                    </div>
                    @else
                    <a href="{{ route('shared.absensi.form-masuk') }}"
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-gradient-to-br from-[#0F6A3A] via-emerald-600 to-teal-700 text-white hover:shadow-emerald-600/35">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/20 flex items-center justify-center mb-4 transition-transform">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">login</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">{{ $isSesiBaruHariIni ? 'SESI BARU' : 'ABSEN MASUK' }}</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium">
                                @if($adaAbsenHariIni)
                                Sesi Sebelumnya: {{
                                \Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')
                                }}
                                @else
                                Klik untuk mulai bekerja
                                @endif
                            </div>
                        </div>
                    </a>
                    @endif

                    @if(!$hasFace)
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-slate-200 text-slate-400 cursor-not-allowed opacity-80">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-300 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">no_photography</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN PULANG</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium text-red-500">Wajah belum
                                terdaftar</div>
                        </div>
                    </div>
                    @elseif($isBlockedByTimeOffHariIni)
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-gradient-to-br from-slate-700 via-slate-800 to-indigo-900 text-white cursor-not-allowed">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/15 border border-white/25 flex items-center justify-center mb-4 shadow-inner">
                                <span
                                    class="material-symbols-outlined text-4xl sm:text-5xl text-indigo-200">block</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide text-white">ABSEN PULANG</div>
                            <div
                                class="mt-2 px-3 py-1 rounded-full bg-white/15 text-xs sm:text-sm font-semibold text-indigo-100">
                                Tercatat {{ $timeOffLabelHariIni }}</div>
                        </div>
                    </div>
                    @elseif(!$isSedangBekerja)
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-slate-200 text-slate-400 cursor-not-allowed opacity-80 select-none">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/40 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">logout</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN PULANG</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium">
                                @if($absenKeluarToday)
                                Sudah Pulang: {{
                                \Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i')
                                }}
                                @else
                                Belum ada sesi aktif
                                @endif
                            </div>
                        </div>
                    </div>
                    @else
                    <a href="{{ route('shared.absensi.form-keluar') }}"
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-colors duration-200 overflow-hidden shadow-lg bg-gradient-to-br from-orange-500 to-red-600 text-white hover:shadow-orange-500/40">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/20 flex items-center justify-center mb-4 transition-transform">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">logout</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN PULANG</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium">
                                @if($isCrossDay && $activeCheckInDateFormatted)
                                Masuk {{ $activeCheckInDateFormatted }} ({{ $activeCheckInTimeFormatted }}) &bull; Klik untuk pulang
                                @else
                                Klik untuk selesai sesi
                                @endif
                            </div>
                        </div>
                    </a>
                    @endif
                </div>
            </div>

            <div class="transition-colors mt-8">
                <div class="bg-white/90 rounded-2xl shadow-md border border-slate-100 overflow-hidden">
                    <div
                        class="p-4 border-b border-slate-100 bg-gradient-to-r from-emerald-50/60 via-white to-teal-50/40 flex justify-between items-center">
                        <div>
                            <h3 class="font-bold text-slate-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[#0F6A3A] text-base">history</span> Riwayat
                                Absensi
                            </h3>
                            <p class="text-[10px] text-slate-400">7 hari terakhir</p>
                        </div>
                        @if(isset($historyAbsensi) && $historyAbsensi->count() > 0)
                        <a href="{{ route('shared.absensi.history') }}"
                            class="text-[10px] text-[#0F6A3A] hover:text-emerald-800 font-semibold inline-flex items-center gap-1">
                            Lihat semua <span class="material-symbols-outlined text-xs">arrow_forward</span>
                        </a>
                        @endif
                    </div>
                    <div class="p-4 space-y-3 max-h-96 overflow-y-auto custom-scrollbar">
                        @forelse($historyAbsensi ?? [] as $index => $row)
                        @php
                        $descStr = (string) ($row->desc ?? '');
                        $isTimeOffRow = preg_match('/^\[Time Off:\s*([^\]]+)\](.*)$/i', $descStr, $timeOffMatch);
                        $timeOffBadgeText = $isTimeOffRow ? trim($timeOffMatch[1]) : null;
                        $timeOffReasonText = $isTimeOffRow ? trim(ltrim((string) ($timeOffMatch[2] ?? ''), "
                        \t\n\r\0\x0B-–—")) : null;
                        $keteranganTampil = $isTimeOffRow
                        ? ($timeOffReasonText !== '' ? "{$timeOffBadgeText} - {$timeOffReasonText}" : $timeOffBadgeText)
                        : ($descStr !== '' ? $descStr : 'Tidak ada keterangan');

                        $hasAbsenMasukFisik = $row->absenMasuk && $row->absenMasuk->time_attendance;

                        $isAutoClosed = false;
                        if ($row->absenKeluar && empty($row->work_time)) {
                            $foto = $row->absenKeluar->foto ?? '';
                            $descKeluar = $row->absenKeluar->desc ?? '';
                            if ((bool) ($row->absenKeluar->is_auto_closed ?? false) || $foto === 'auto_closed_atasan.jpg' || str_contains($descKeluar, 'Belum absen pulang') || str_contains($descKeluar, 'Auto-Close')) {
                                $isAutoClosed = true;
                            }
                        }

                        $rowSessions = is_array($row->sessions ?? null) ? $row->sessions : [];
                        $rowSessionCount = (int) ($row->session_count ?? count($rowSessions));

                        $jamMasukText = $hasAbsenMasukFisik
                        ? \Carbon\Carbon::parse($row->absenMasuk->time_attendance)->timezone($timezone)->format('H:i')
                        : ($isTimeOffRow ? '--:--' : 'Belum absen masuk');

                        $jamPulangText = ($isTimeOffRow && !$row->absenKeluar?->time_attendance) ? '--:--' : ($row->status ? 'Sedang bekerja' : 'Belum absen pulang');
                        $jamPulangColor = 'text-slate-400';
                        if (!$row->status && $row->absenKeluar && $row->absenKeluar->time_attendance && !$isAutoClosed && !($row->absenKeluar->is_auto_closed ?? false)) {
                            $jamPulangText = \Carbon\Carbon::parse($row->absenKeluar->time_attendance)->timezone($timezone)->format('H:i')
                                . (!empty($row->is_cross_day_out) && !empty($row->keluar_date_label) ? ' (' . $row->keluar_date_label . ')' : '');
                            $jamPulangColor = 'text-green-700';
                        } elseif ($isAutoClosed || ($row->absenKeluar?->is_auto_closed ?? false)) {
                            $jamPulangText = 'Auto-Close';
                            $jamPulangColor = 'text-rose-600';
                        }

                        $durasiText = ($isTimeOffRow && !$row->work_time) ? '-' : ($row->durasi_kerja_teks ?? 'Belum Selesai');
                        if ($row->work_time) {
                            $durasiText = $row->work_time;
                        }

                        $todayStr = \Carbon\Carbon::now($timezone)->format('Y-m-d');
                        $rowDateStr = \Carbon\Carbon::parse($row->tanggal)->format('Y-m-d');
                        $isToday = ($rowDateStr === $todayStr);
                        $hasManualKeluar = $row->absenKeluar && !$isAutoClosed;
                        $isDailyClosedNoOut = !$hasManualKeluar && ($isAutoClosed || str_contains($descStr, 'Belum absen pulang') || (!$isToday && $hasAbsenMasukFisik && !$row->status));
                        if ((bool) $row->status) {
                            $statusText = 'Sedang Bekerja';
                            $statusBadge = 'bg-amber-100 text-amber-700';
                        } elseif ($hasManualKeluar) {
                            $statusText = 'Selesai';
                            $statusBadge = 'bg-emerald-100 text-emerald-700';
                        } elseif ($isDailyClosedNoOut) {
                            $statusText = $isAutoClosed ? 'Auto-Close (Lupa Pulang)' : 'Tidak Absen Pulang';
                            $statusBadge = 'bg-rose-100 text-rose-700';
                        } else {
                            $statusText = 'Tidak Absen Pulang';
                            $statusBadge = 'bg-rose-100 text-rose-700';
                        }
                        @endphp
                        <div
                            class="history-item {{ $isTimeOffRow ? 'bg-gradient-to-r from-indigo-50/90 via-sky-50/70 to-teal-50/60 border-indigo-200/90' : 'bg-white border-slate-200/80' }} rounded-2xl border p-4 shadow-xs hover:shadow-md transition-colors duration-200">
                            <div class="flex justify-between items-center mb-2 gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-10 h-10 rounded-full {{ $isTimeOffRow ? 'bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-emerald-50 text-[#0F6A3A]' }} flex items-center justify-center overflow-hidden shrink-0">
                                        @if($isTimeOffRow)
                                        <span class="material-symbols-outlined text-lg">event_available</span>
                                        @elseif($row->user && $row->user->avatar_url)
                                        <img src="{{ asset('storage/karyawan/' . $row->user->avatar_url) }}"
                                            class="w-full h-full object-cover"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <span class="material-symbols-outlined" style="display: none;">person</span>
                                        @else
                                        <span class="material-symbols-outlined">person</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800 truncate">{{ $row->user->name ??
                                            Auth::user()->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-500 flex items-center gap-1.5 flex-wrap">
                                            <span>{{ \Carbon\Carbon::parse($row->tanggal)->translatedFormat('l, d F Y') }}</span>
                                            @if($rowSessionCount > 1)
                                            <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-extrabold">{{ $rowSessionCount }} Sesi</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                @if($isTimeOffRow)
                                <span
                                    class="text-[11px] px-3 py-1 rounded-full font-bold bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs shrink-0">{{
                                    $timeOffBadgeText }}</span>
                                @else
                                <span
                                    class="text-[10px] px-2.5 py-1 rounded-full font-semibold shrink-0 {{ $statusBadge }}">{{
                                    $statusText }}</span>
                                @endif
                            </div>
                            @if($row->is_out_of_radius)
                            <div>
                                @if($row->approval_status === 'pending')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Menunggu ACC Luar Radius</span>
                                @elseif($row->approval_status === 'rejected')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">Luar Radius Ditolak{{ $row->rejection_reason ? ' (' . $row->rejection_reason . ')' : '' }}</span>
                                @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-teal-100 text-teal-800 text-[10px] font-bold">Luar Radius Disetujui</span>
                                @endif
                            </div>
                            @endif
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs pt-1">
                                <div>
                                    <p class="text-slate-400">Jam Masuk</p>
                                    <p
                                        class="{{ $hasAbsenMasukFisik ? 'text-green-700' : 'text-slate-500' }} font-semibold">
                                        {{ $jamMasukText }}</p>
                                    @if($row->status_terlambat_boolean && !$isAutoClosed)
                                    <span class="block text-[9px] text-red-600 font-bold mt-1">{{
                                        $row->status_terlambat_teks }}</span>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-slate-400">Jam Pulang</p>
                                    <p class="{{ $jamPulangColor }} font-semibold">{{ $jamPulangText }}</p>
                                    @if($row->status_pulang_cepat_boolean && !$isAutoClosed)
                                    <span class="block text-[9px] text-yellow-600 font-bold mt-1">{{
                                        $row->status_pulang_cepat_teks }}</span>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-slate-400">Durasi</p>
                                    <p
                                        class="font-semibold {{ in_array($durasiText, ['Tidak tersedia', '-']) ? 'text-slate-500' : 'text-slate-700' }}">
                                        {{ $durasiText }}</p>
                                </div>
                                <div>
                                    <p class="text-slate-400">Keterangan</p>
                                    <p
                                        class="{{ $isTimeOffRow ? 'text-indigo-950 font-semibold' : 'text-slate-600' }} truncate">
                                        {{ Str::limit($keteranganTampil, 40) }}</p>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-14">
                            <span class="material-symbols-outlined text-4xl text-slate-300">event_busy</span>
                            <p class="font-medium text-slate-400 mt-2">Belum ada riwayat absensi</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
    </style>

    <script>
        const branchTimezone = '{{ $timezone }}';
        const serverBaseTime = new Date('{{ $serverTimeIso }}').getTime();
        const clientBaseTime = new Date().getTime();
        const timeOffset = clientBaseTime - serverBaseTime;

        function updateClock() {
            var now = new Date(new Date().getTime() - timeOffset);
            var timeString = now.toLocaleTimeString('id-ID', {
                timeZone: branchTimezone,
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).replace(/\./g, ':');
            var clockEl = document.getElementById('clock');
            if (clockEl) clockEl.textContent = timeString;
            var clockMobile = document.getElementById('clock-mobile');
            if (clockMobile) clockMobile.textContent = timeString;
        }
        setInterval(updateClock, 60000);
        updateClock();

    </script>
    @endsection
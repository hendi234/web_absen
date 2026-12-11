@extends('layouts.app')

@section('title', 'Kalender Absensi, Cuti & Lembur')

@push('styles')
<style>
    :root {
        --calendar-green: #078653;
        --calendar-green-dark: #075c3b;
        --calendar-mint: #dff8ec;
        --calendar-navy: #172b49;
        --calendar-muted: #71829c;
        --calendar-border: #e5eee9;
    }

    .custom-scroll {
        scrollbar-width: thin;
        scrollbar-color: #b8d7c8 transparent;
    }

    .custom-scroll::-webkit-scrollbar {
        width: 5px;
        height: 5px;
    }

    .custom-scroll::-webkit-scrollbar-track {
        background: transparent;
    }

    .custom-scroll::-webkit-scrollbar-thumb {
        background: #b8d7c8;
        border-radius: 999px;
    }

    @keyframes fadeInScale {
        from {
            opacity: 0;
            transform: translateY(10px) scale(.98);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .animate-modal {
        animation: fadeInScale .22s ease-out forwards;
    }

    @media (max-width: 767px) {
        .block.md\:hidden.-mx-4.-mt-4 {
            background: radial-gradient(circle at 100% 0%, rgba(167, 243, 208, .28), transparent 35%), linear-gradient(180deg, #f2fbf6 0%, #f8fafc 45%) !important;
            padding-bottom: 40px;
        }

        .block.md\:hidden.-mx-4.-mt-4>div:first-child {
            position: relative;
            margin: 12px 12px 0;
            padding: 15px 14px;
            border: 1px solid rgba(16, 185, 129, .18);
            border-radius: 22px;
            background: linear-gradient(120deg, #ffffff 0%, #effcf5 55%, #d8f6e7 100%);
            box-shadow: 0 6px 20px rgba(15, 90, 61, .08);
        }

        .block.md\:hidden.-mx-4.-mt-4>div:first-child h1 {
            color: #123b2b !important;
            font-size: 21px !important;
            line-height: 1.2;
            font-weight: 900;
            letter-spacing: -.6px;
        }

        .block.md\:hidden.-mx-4.-mt-4>div:first-child p {
            color: #5d7a70 !important;
            font-size: 11.5px !important;
            margin-top: 3px;
        }

        .block.md\:hidden.-mx-4.-mt-4>div:first-child a {
            width: 40px;
            height: 40px;
            color: #087b50 !important;
            background: #fff !important;
            border: 1px solid #dcefe4 !important;
            box-shadow: 0 3px 10px rgba(15, 90, 61, .08);
        }

        .block.md\:hidden.-mx-4.-mt-4>div:nth-child(2) {
            margin-top: 15px !important;
            padding-left: 12px !important;
            padding-right: 12px !important;
        }

        .block.md\:hidden.-mx-4.-mt-4>div:nth-child(2)>div {
            padding: 20px 15px 17px !important;
            border: 1px solid rgba(255, 255, 255, .25);
            border-radius: 27px !important;
            background: radial-gradient(circle at 100% 0%, rgba(110, 231, 183, .24), transparent 36%), linear-gradient(145deg, #065534 0%, #077d4d 50%, #089472 100%) !important;
            box-shadow: 0 16px 30px rgba(5, 91, 57, .18), 0 4px 10px rgba(5, 91, 57, .08) !important;
        }

        #mobTabCurrent {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            min-height: 38px;
            padding: 7px 14px !important;
            border-radius: 15px !important;
            background: rgba(255, 255, 255, .18) !important;
            border: 1px solid rgba(255, 255, 255, .42) !important;
            color: white !important;
            font-size: 13.5px !important;
            font-weight: 850 !important;
            white-space: nowrap;
        }

        #mobileCalendarGrid {
            row-gap: 7px !important;
        }

        #mobileCalendarGrid button {
            width: 39px !important;
            height: 43px !important;
            min-width: 35px;
            border-radius: 14px !important;
            font-size: 15px !important;
            font-weight: 800 !important;
            line-height: 1;
            -webkit-tap-highlight-color: transparent;
        }

        #mobileCalendarGrid button.bg-white {
            background: #ffffff !important;
            color: #067447 !important;
            border: 2px solid #baf5d7;
            border-radius: 50% !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .16) !important;
            transform: scale(1.04);
        }

        #mobileCalendarGrid button.text-rose-200 {
            color: #ffc4d0 !important;
        }
    }

    @media (min-width: 768px) {
        #desktopCalendarGrid>div {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        #desktopCalendarGrid button:focus-visible,
        #deskMiniGrid button:focus-visible {
            outline: 2px solid #059669;
            outline-offset: 2px;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        *,
        *::before,
        *::after {
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
            scroll-behavior: auto !important;
            transition-duration: .01ms !important;
        }
    }
</style>
@endpush

@section('content')
@php
$userRole = (int) (auth()->user()->id_roles ?? auth()->user()->role_id ?? 4);
$isManagerView = isset($isManager) ? (bool) $isManager : in_array($userRole, [1, 2, 3], true);
$backDashboardRoute = $userRole === 3
? route('atasan.dashboard')
: route('karyawan.dashboard');
$timeOffCreateBase = route('shared.time-off.create');
$overtimeCreateBase = route('shared.overtime.create');
@endphp

{{-- ============================================================== --}}
{{-- 1. MOBILE EXPERIENCE (< md) --}} {{--==============================================================--}} <div
    class="block md:hidden -mx-4 -mt-4 pb-12 bg-slate-50 min-h-screen">
    <div class="px-5 pt-5 pb-3 flex items-center justify-between relative">
        <div class="flex items-center gap-3">
            <a href="{{ $backDashboardRoute }}"
                class="w-9 h-9 rounded-full bg-white shadow-sm border border-slate-200/80 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition active:scale-95">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
            </a>
            <div>
                <h1 class="text-xl font-black text-slate-800 tracking-tight">Calendar</h1>
                <p class="text-[11px] text-slate-400 font-medium">Absen, Time Off & Lembur</p>
            </div>
        </div>
        <span
            class="text-[10px] px-2.5 py-1 rounded-full font-bold uppercase tracking-wider {{ !empty($isLapangan) ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200' }}">
            {{ !empty($isLapangan) ? 'Lapangan' : 'Kantor' }}
        </span>
    </div>

    <div class="px-4 mt-2">
        <div class="rounded-[2.2rem] p-5 text-white shadow-xl shadow-emerald-900/15 relative overflow-hidden transition-all duration-300"
            style="background: linear-gradient(135deg, #094a28 0%, #0d7042 35%, #059669 70%, #0d9488 100%);">
            <div class="absolute -right-8 -top-8 w-44 h-44 rounded-full bg-white/5 pointer-events-none blur-xl"></div>
            <div class="absolute -left-8 -bottom-8 w-44 h-44 rounded-full bg-teal-400/10 pointer-events-none blur-xl">
            </div>

            <div class="flex items-center justify-between mb-5 relative z-10">
                <button type="button" onclick="mobilePrevMonth()"
                    class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition active:scale-90">
                    <span class="material-symbols-outlined text-base">chevron_left</span>
                </button>
                <div class="flex items-center justify-center gap-2 text-center overflow-x-auto py-1">
                    <button type="button" onclick="mobilePrevMonth()" id="mobTabPrev"
                        class="text-xs text-white/50 hover:text-white/80 transition font-medium hidden sm:inline-block"></button>
                    <span class="text-white/40 hidden sm:inline-block">•</span>
                    <button type="button" onclick="mobileGoToday()" id="mobTabCurrent"
                        class="text-sm font-black tracking-wide text-white px-3 py-1 bg-white/15 rounded-full border border-white/25 shadow-sm"></button>
                    <span class="text-white/40 hidden sm:inline-block">•</span>
                    <button type="button" onclick="mobileNextMonth()" id="mobTabNext"
                        class="text-xs text-white/50 hover:text-white/80 transition font-medium hidden sm:inline-block"></button>
                </div>
                <button type="button" onclick="mobileNextMonth()"
                    class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition active:scale-90">
                    <span class="material-symbols-outlined text-base">chevron_right</span>
                </button>
            </div>

            <div
                class="grid grid-cols-7 text-center text-[11px] font-semibold tracking-wider text-white/70 mb-2 relative z-10">
                <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
            </div>
            <div id="mobileCalendarGrid"
                class="grid grid-cols-7 gap-y-2 text-center text-sm font-semibold relative z-10"></div>

            <div
                class="flex items-center justify-center flex-wrap gap-3.5 mt-5 pt-3 border-t border-white/15 text-[10px] text-white/85 relative z-10">
                <div class="flex items-center gap-1.5"><span
                        class="w-2 h-2 rounded-full bg-white shadow-sm"></span><span>Terpilih</span></div>
                <div class="flex items-center gap-1.5"><span
                        class="w-2 h-2 rounded-full bg-emerald-300"></span><span>Hadir</span></div>
                <div class="flex items-center gap-1.5"><span
                        class="w-2 h-2 rounded-full bg-sky-300"></span><span>Cuti/Izin</span></div>
                <div class="flex items-center gap-1.5"><span
                        class="w-2 h-2 rounded-full bg-purple-300"></span><span>Lembur</span></div>
                <div class="flex items-center gap-1.5"><span
                        class="w-2 h-2 rounded-full bg-rose-300"></span><span>Libur</span></div>
            </div>
        </div>
    </div>

    <div class="px-5 mt-4 grid grid-cols-2 gap-2.5">
        <a id="mobQuickTimeOffLink" href="{{ $timeOffCreateBase }}"
            class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-2xl bg-gradient-to-r from-sky-50 to-cyan-50 hover:from-sky-100 hover:to-cyan-100 text-sky-800 border border-sky-200/80 text-xs font-bold shadow-xs transition active:scale-95">
            <span class="material-symbols-outlined text-base text-sky-600">event_busy</span>
            <span>Ajukan Cuti/Izin</span>
        </a>
        <a id="mobQuickOvertimeLink" href="{{ $overtimeCreateBase }}"
            class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-2xl bg-gradient-to-r from-purple-50 to-fuchsia-50 hover:from-purple-100 hover:to-fuchsia-100 text-purple-800 border border-purple-200/80 text-xs font-bold shadow-xs transition active:scale-95">
            <span class="material-symbols-outlined text-base text-purple-600">bolt</span>
            <span>Ajukan Lembur</span>
        </a>
    </div>

    <div class="px-5 mt-5">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-sm font-black text-slate-800 tracking-wide uppercase">Daily Schedule</h2>
                <p id="mobSelectedDateLabel" class="text-xs text-slate-500 font-medium mt-0.5">Memuat jadwal...</p>
            </div>
            <button type="button" onclick="mobileOpenDetailModal()" id="mobBtnDetailModal"
                class="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-xl hover:bg-emerald-100 transition active:scale-95 flex items-center gap-1">
                <span>Detail</span><span class="material-symbols-outlined text-sm">open_in_new</span>
            </button>
        </div>
        <div id="mobDailyScheduleContainer"
            class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100 min-h-[140px]"></div>
    </div>

    <div class="px-5 mt-6">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-xs font-black text-slate-700 tracking-wider uppercase">Agenda & Libur Bulan Ini</h2>
                <p id="mobMonthlyEventsSubtitle" class="text-[11px] text-slate-400 font-medium"></p>
            </div>
            <span
                class="text-[10px] text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full font-semibold">Per
                Bulan</span>
        </div>
        <div id="mobMonthlyEventsContainer"
            class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 divide-y divide-slate-100"></div>
    </div>
    </div>

    {{-- ============================================================== --}}
    {{-- 2. DESKTOP / WEBSITE EXPERIENCE (>= md) --}}
    {{-- ============================================================== --}}
    <div class="hidden md:block space-y-6">
        <div
            class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-gradient-to-r from-white via-emerald-50/45 to-teal-50/40 rounded-3xl p-6 shadow-sm border border-emerald-100/90">
            <div>
                <div class="flex items-center gap-3.5">
                    <div
                        class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-700 via-green-600 to-teal-500 text-white flex items-center justify-center shadow-md shadow-emerald-900/15">
                        <span class="material-symbols-outlined text-2xl">calendar_month</span>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-2xl font-black text-slate-800 tracking-tight">Kalender Kehadiran, Cuti &
                                Lembur</h1>
                            <span
                                class="text-[10px] px-2.5 py-0.5 rounded-full font-extrabold uppercase tracking-wider {{ !empty($isLapangan) ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                                {{ !empty($isLapangan) ? 'Lapangan' : 'Kantor' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $isManagerView ? 'Pantau riwayat absensi, pengajuan time off & lembur Anda' : 'Pantau
                            riwayat absensi, durasi kerja, pengajuan time off & lembur' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <a id="deskQuickTimeOffLink" href="{{ $timeOffCreateBase }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl bg-gradient-to-r from-sky-500 to-cyan-600 hover:from-sky-600 hover:to-cyan-700 text-white text-xs font-bold shadow-sm shadow-sky-900/15 transition">
                    <span class="material-symbols-outlined text-base">event_busy</span>
                    <span>Ajukan Time Off</span>
                </a>
                <a id="deskQuickOvertimeLink" href="{{ $overtimeCreateBase }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white text-xs font-bold shadow-sm shadow-purple-900/15 transition">
                    <span class="material-symbols-outlined text-base">bolt</span>
                    <span>Ajukan Lembur</span>
                </a>

                <div class="inline-flex items-center bg-white/90 p-1 rounded-2xl border border-slate-200/90 shadow-2xs">
                    <button type="button" onclick="desktopPrevMonth()"
                        class="p-2 rounded-xl text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 transition">
                        <span class="material-symbols-outlined text-base">chevron_left</span>
                    </button>
                    <button type="button" onclick="desktopGoToday()"
                        class="px-3 py-1.5 text-xs font-bold text-emerald-800 bg-emerald-50/80 hover:bg-emerald-100 rounded-xl transition">Hari
                        Ini</button>
                    <button type="button" onclick="desktopNextMonth()"
                        class="p-2 rounded-xl text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 transition">
                        <span class="material-symbols-outlined text-base">chevron_right</span>
                    </button>
                </div>

                <div class="px-4 py-2 bg-white border border-emerald-200/80 rounded-2xl shadow-2xs">
                    <span id="desktopCurrentMonthHeading" class="text-sm font-black text-emerald-950"></span>
                </div>

                <div class="inline-flex items-center bg-slate-100/90 p-1 rounded-2xl border border-slate-200/80">
                    <button type="button" id="tabBtnGrid" onclick="setDesktopView('grid')"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-xl transition bg-white text-emerald-700 shadow-sm">
                        <span class="material-symbols-outlined text-sm">calendar_view_month</span><span>Kalender</span>
                    </button>
                    <button type="button" id="tabBtnList" onclick="setDesktopView('list')"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-xl transition text-slate-600 hover:text-slate-800">
                        <span class="material-symbols-outlined text-sm">view_agenda</span><span>Agenda</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div
                class="bg-gradient-to-br from-white to-emerald-50/40 rounded-3xl p-5 shadow-sm border border-emerald-100/90 border-t-4 border-t-emerald-500 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700/80">Total Hadir
                        </p>
                        <h3 id="statTotalHadir" class="text-2xl font-black text-slate-800 mt-1">{{ $hadirBulanIni ?? 0
                            }} Hari</h3>
                        <span
                            class="inline-flex items-center gap-1 text-[11px] text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full font-semibold mt-1.5">✓
                            Bulan ini</span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-green-600 text-white flex items-center justify-center shadow-sm shadow-emerald-900/15">
                        <span class="material-symbols-outlined text-2xl">check_circle</span>
                    </div>
                </div>
            </div>

            <div
                class="bg-gradient-to-br from-white to-blue-50/40 rounded-3xl p-5 shadow-sm border border-blue-100/90 border-t-4 border-t-blue-500 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-blue-700/80">Total Jam Kerja
                        </p>
                        <h3 id="statTotalJamKerja" class="text-2xl font-black text-slate-800 mt-1">{{
                            $totalJamKerjaFormatted ?? '0 Jam 0 Menit' }}</h3>
                        <span
                            class="inline-flex items-center gap-1 text-[11px] text-blue-700 bg-blue-100/80 px-2 py-0.5 rounded-full font-semibold mt-1.5">⏱
                            Durasi tercatat</span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center shadow-sm shadow-blue-900/15">
                        <span class="material-symbols-outlined text-2xl">schedule</span>
                    </div>
                </div>
            </div>

            <div
                class="bg-gradient-to-br from-white to-sky-50/50 rounded-3xl p-5 shadow-sm border border-sky-100/90 border-t-4 border-t-sky-500 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-sky-700/80">Izin / Cuti</p>
                        <h3 id="statTotalIzin" class="text-2xl font-black text-slate-800 mt-1">{{ $cutiIzinBulanIni ?? 0
                            }} Hari</h3>
                        <span
                            class="inline-flex items-center gap-1 text-[11px] text-sky-700 bg-sky-100/80 px-2 py-0.5 rounded-full font-semibold mt-1.5">📋
                            Time off bulan ini</span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center shadow-sm shadow-sky-900/15">
                        <span class="material-symbols-outlined text-2xl">event_busy</span>
                    </div>
                </div>
            </div>

            <div
                class="bg-gradient-to-br from-white to-purple-50/50 rounded-3xl p-5 shadow-sm border border-purple-100/90 border-t-4 border-t-purple-500 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-purple-700/80">Lembur Bulan
                            Ini</p>
                        <h3 id="statTotalLembur" class="text-2xl font-black text-slate-800 mt-1">{{
                            $lemburBulanIniFormatted ?? '0 Jam' }}</h3>
                        <span
                            class="inline-flex items-center gap-1 text-[11px] text-purple-700 bg-purple-100/80 px-2 py-0.5 rounded-full font-semibold mt-1.5">⚡
                            {{ !empty($isLapangan) ? 'Lapangan · Libur Min' : 'Kantor · Libur Sab/Min' }}</span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-gradient-to-br from-purple-500 to-fuchsia-600 text-white flex items-center justify-center shadow-sm shadow-purple-900/15">
                        <span class="material-symbols-outlined text-2xl">bolt</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
                    <div class="flex items-center justify-between mb-4">
                        <h3 id="deskMiniCalendarHeading"
                            class="text-sm font-black text-emerald-950 bg-emerald-50 px-3 py-1 rounded-xl border border-emerald-100">
                        </h3>
                        <div class="flex items-center gap-1">
                            <button type="button" onclick="desktopPrevMonth()"
                                class="p-1.5 rounded-lg hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 transition">
                                <span class="material-symbols-outlined text-sm">chevron_left</span>
                            </button>
                            <button type="button" onclick="desktopNextMonth()"
                                class="p-1.5 rounded-lg hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 transition">
                                <span class="material-symbols-outlined text-sm">chevron_right</span>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 text-center text-[10px] font-extrabold text-slate-400 mb-2">
                        <span>Sn</span><span>Sl</span><span>Rb</span><span>Km</span><span>Jm</span>
                        <span class="{{ !empty($isLapangan) ? '' : 'text-rose-400' }}">Sb</span>
                        <span class="text-rose-400">Mn</span>
                    </div>
                    <div id="deskMiniGrid" class="grid grid-cols-7 gap-1 text-center text-xs font-semibold"></div>
                </div>

                <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-3 flex items-center gap-2">
                        <span class="w-2 h-4 rounded-full bg-emerald-600"></span>
                        <span>Filter Tampilan</span>
                    </h3>
                    <div class="space-y-2 text-xs font-semibold text-slate-700">
                        <label
                            class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-emerald-50/60 cursor-pointer transition">
                            <input type="checkbox" id="filterHadir" checked onchange="applyFilters()"
                                class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-200"></span>
                            <span class="flex-1 text-emerald-950">Hadir Bekerja</span>
                        </label>
                        <label
                            class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-sky-50/70 cursor-pointer transition">
                            <input type="checkbox" id="filterIzin" checked onchange="applyFilters()"
                                class="w-4 h-4 rounded text-sky-600 focus:ring-sky-500 border-slate-300">
                            <span class="w-2.5 h-2.5 rounded-full bg-sky-500 ring-2 ring-sky-200"></span>
                            <span class="flex-1 text-sky-950">Time Off (Cuti / Izin / Sakit)</span>
                        </label>
                        <label
                            class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-purple-50/70 cursor-pointer transition">
                            <input type="checkbox" id="filterLembur" checked onchange="applyFilters()"
                                class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500 border-slate-300">
                            <span class="w-2.5 h-2.5 rounded-full bg-purple-500 ring-2 ring-purple-200"></span>
                            <span class="flex-1 text-purple-950">Lembur (Overtime)</span>
                        </label>
                        <label
                            class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-rose-50/70 cursor-pointer transition">
                            <input type="checkbox" id="filterLibur" checked onchange="applyFilters()"
                                class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500 border-slate-300">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-rose-200"></span>
                            <span class="flex-1 text-rose-950">Hari Libur & Weekend</span>
                        </label>
                    </div>
                </div>

                <div
                    class="bg-gradient-to-b from-white to-emerald-50/30 rounded-3xl p-5 shadow-sm border border-emerald-100/80">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-600">Info Tanggal Dipilih</h3>
                        <button type="button" onclick="desktopOpenDetailModal()" id="deskBtnFullModal"
                            class="text-[11px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 rounded-lg transition">Detail
                            Modal</button>
                    </div>
                    <div id="deskSelectedDayCard"></div>
                </div>

                <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-3 flex items-center gap-2">
                        <span class="w-2 h-4 rounded-full bg-rose-500"></span>
                        <span>Libur Nasional Bulan Ini</span>
                    </h3>
                    <div id="deskMonthlyHolidaysList" class="space-y-2 text-xs"></div>
                </div>
            </div>

            <div class="lg:col-span-8">
                <div id="desktopGridView"
                    class="bg-white rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div
                        class="grid grid-cols-7 bg-gradient-to-r from-emerald-50/90 via-teal-50/60 to-emerald-50/90 border-b border-emerald-100 text-center py-3.5 text-xs font-extrabold text-emerald-950 uppercase tracking-wider">
                        <span>Senin</span><span>Selasa</span><span>Rabu</span><span>Kamis</span><span>Jumat</span>
                        <span class="{{ !empty($isLapangan) ? 'text-emerald-950' : 'text-rose-600' }}">Sabtu</span>
                        <span class="text-rose-600">Minggu</span>
                    </div>
                    <div id="desktopCalendarGrid" class="grid grid-cols-7 border-collapse"></div>
                </div>

                <div id="desktopListView"
                    class="hidden bg-white rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div
                        class="p-5 bg-gradient-to-r from-emerald-50/80 to-white border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="font-black text-slate-800 text-sm">Daftar Agenda Kehadiran, Cuti & Lembur</h3>
                            <p id="deskListSubtitle" class="text-xs text-emerald-700 font-semibold"></p>
                        </div>
                    </div>
                    <div id="desktopAgendaListContainer"
                        class="p-4 space-y-3 max-h-[720px] overflow-y-auto custom-scroll"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- 3. DETAIL MODAL (Mobile & Desktop) --}}
    {{-- ============================================================== --}}
    <div id="detailModalBackdrop"
        class="hidden fixed inset-0 z-[999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div id="detailModalBox"
            class="bg-white rounded-3xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-hidden flex flex-col border border-slate-100 animate-modal">
            <div
                class="p-5 bg-gradient-to-r from-emerald-800 via-green-700 to-teal-700 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center">
                        <span class="material-symbols-outlined text-xl">event_available</span>
                    </div>
                    <div>
                        <h3 id="modalDateTitle" class="text-base font-black tracking-wide leading-tight">Detail
                            Kehadiran</h3>
                        <p id="modalDateSubtitle" class="text-xs text-emerald-100"></p>
                    </div>
                </div>
                <button type="button" onclick="closeDetailModal()"
                    class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/25 flex items-center justify-center text-white transition">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>

            <div id="modalBodyContent" class="p-6 overflow-y-auto custom-scroll space-y-5 flex-1"></div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                <div class="flex items-center gap-2">
                    <a id="modalTimeOffLink" href="{{ $timeOffCreateBase }}"
                        class="px-3.5 py-2 bg-sky-100 hover:bg-sky-200 text-sky-800 rounded-xl font-bold text-xs transition">
                        + Time Off
                    </a>
                    <a id="modalOvertimeLink" href="{{ $overtimeCreateBase }}"
                        class="px-3.5 py-2 bg-purple-100 hover:bg-purple-200 text-purple-800 rounded-xl font-bold text-xs transition">
                        + Lembur
                    </a>
                </div>
                <button type="button" onclick="closeDetailModal()"
                    class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl font-bold text-xs transition">Tutup</button>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- 4. PHOTO LIGHTBOX MODAL --}}
    {{-- ============================================================== --}}
    <div id="photoLightbox"
        class="hidden fixed inset-0 z-[1000] bg-black/90 backdrop-blur-md flex flex-col items-center justify-center p-4"
        onclick="closePhotoLightbox()">
        <button type="button" onclick="closePhotoLightbox()"
            class="absolute top-5 right-5 w-10 h-10 rounded-full bg-white/20 text-white flex items-center justify-center hover:bg-white/30 transition">
            <span class="material-symbols-outlined text-xl">close</span>
        </button>
        <img id="photoLightboxImg" src="" alt="Foto Absensi"
            class="max-w-full max-h-[80vh] rounded-2xl shadow-2xl object-contain border-2 border-white/20">
        <p id="photoLightboxCaption" class="text-white text-xs mt-3 font-semibold"></p>
    </div>
    @endsection

    @push('scripts')
    <script id="calendarPayloadJson" type="application/json">{!! json_encode([
    'attendance' => $attendanceMap ?? [],
    'requests' => $requestsMap ?? [],
    'holidays' => $holidays ?? [],
    'isLapangan' => !empty($isLapangan),
    'isManager' => $isManagerView ?? false,
    'timezone' => $timezone ?? config('app.timezone'),
    'timeOffBaseUrl' => $timeOffCreateBase,
    'overtimeBaseUrl' => $overtimeCreateBase,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script>
        const payloadEl = document.getElementById('calendarPayloadJson');
        const CALENDAR_PAYLOAD = JSON.parse((payloadEl && payloadEl.textContent) ? payloadEl.textContent : '{}');

        const ATTENDANCE_DATA = CALENDAR_PAYLOAD.attendance || {};
        const REQUESTS_DATA = CALENDAR_PAYLOAD.requests || {};
        const HOLIDAYS_DATA = CALENDAR_PAYLOAD.holidays || {};
        const IS_LAPANGAN = Boolean(CALENDAR_PAYLOAD.isLapangan);
        const IS_MANAGER = Boolean(CALENDAR_PAYLOAD.isManager);
        const TIME_OFF_BASE_URL = CALENDAR_PAYLOAD.timeOffBaseUrl || '';
        const OVERTIME_BASE_URL = CALENDAR_PAYLOAD.overtimeBaseUrl || '';

        const today = new Date();
        let currentYear = today.getFullYear();
        let currentMonth = today.getMonth();
        let selectedDateStr = formatDateYMD(today);

        let showHadir = true;
        let showIzin = true;
        let showLembur = true;
        let showLibur = true;

        const MONTH_NAMES = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const MONTH_SHORT_NAMES = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        const DAY_NAMES = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        function formatDateYMD(d) {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        }

        function formatIndonesianDate(dateStr) {
            if (!dateStr) return '';
            const parts = dateStr.split('-');
            const y = parseInt(parts[0], 10);
            const m = parseInt(parts[1], 10) - 1;
            const d = parseInt(parts[2], 10);
            const dateObj = new Date(y, m, d);
            return `${DAY_NAMES[dateObj.getDay()]}, ${d} ${MONTH_NAMES[dateObj.getMonth()]} ${y}`;
        }

        function isWeekend(dateObj) {
            const day = dateObj.getDay();
            if (IS_LAPANGAN) return day === 0;
            return day === 0 || day === 6;
        }

        function getFilteredRequests(dateStr) {
            const list = REQUESTS_DATA[dateStr] || [];
            return list.filter((r) => {
                if (r.type === 'lembur') return showLembur;
                if (r.type === 'izin') return showIzin;
                return true;
            });
        }

        function getStatusBadgeClass(status) {
            const s = (status || '').toLowerCase();
            if (s === 'approved') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
            if (s === 'rejected') return 'bg-rose-100 text-rose-800 border-rose-200';
            return 'bg-amber-100 text-amber-800 border-amber-200';
        }

        function syncQuickActionLinks() {
            const toUrl = TIME_OFF_BASE_URL ? `${TIME_OFF_BASE_URL}?start_date=${encodeURIComponent(selectedDateStr)}` : '#';
            const ovUrl = OVERTIME_BASE_URL ? `${OVERTIME_BASE_URL}?overtime_date=${encodeURIComponent(selectedDateStr)}` : '#';

            ['mobQuickTimeOffLink', 'deskQuickTimeOffLink', 'modalTimeOffLink'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.href = toUrl;
            });

            ['mobQuickOvertimeLink', 'deskQuickOvertimeLink', 'modalOvertimeLink'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.href = ovUrl;
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderAll();
        });

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('.js-select-date');
            if (!trigger) return;
            const dateStr = trigger.getAttribute('data-date');
            if (dateStr) {
                selectDate(dateStr);
            }
        });

        function renderAll() {
            syncQuickActionLinks();
            renderMobileView();
            renderDesktopView();
        }

        function renderMobileView() {
            const prevMonthIdx = (currentMonth + 11) % 12;
            const nextMonthIdx = (currentMonth + 1) % 12;

            const tabPrev = document.getElementById('mobTabPrev');
            const tabCurrent = document.getElementById('mobTabCurrent');
            const tabNext = document.getElementById('mobTabNext');

            if (tabPrev) tabPrev.textContent = MONTH_NAMES[prevMonthIdx];
            if (tabCurrent) tabCurrent.textContent = `${MONTH_NAMES[currentMonth]} ${currentYear}`;
            if (tabNext) tabNext.textContent = MONTH_NAMES[nextMonthIdx];

            const grid = document.getElementById('mobileCalendarGrid');
            if (!grid) return;
            grid.innerHTML = '';

            const firstDayObj = new Date(currentYear, currentMonth, 1);
            const startDayIndex = firstDayObj.getDay();
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            const prevDaysInMonth = new Date(currentYear, currentMonth, 0).getDate();

            for (let i = startDayIndex - 1; i >= 0; i--) {
                const pDay = prevDaysInMonth - i;
                const padDiv = document.createElement('div');
                padDiv.className = 'h-[43px] flex items-center justify-center text-white/30 select-none text-sm font-semibold';
                padDiv.textContent = pDay;
                grid.appendChild(padDiv);
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const dateObj = new Date(currentYear, currentMonth, day);
                const dateStr = formatDateYMD(dateObj);
                const isSelected = (dateStr === selectedDateStr);
                const isToday = (dateStr === formatDateYMD(today));

                const att = showHadir ? ATTENDANCE_DATA[dateStr] : null;
                const reqList = getFilteredRequests(dateStr);
                const hasLeave = reqList.some((r) => r.type === 'izin');
                const hasOvertime = reqList.some((r) => r.type === 'lembur');
                const isHol = showLibur && Boolean(HOLIDAYS_DATA[dateStr]);
                const isWk = showLibur && isWeekend(dateObj);

                const dayBtn = document.createElement('button');
                dayBtn.type = 'button';
                dayBtn.onclick = () => selectDate(dateStr);

                let btnClass = 'w-9 h-9 mx-auto rounded-full flex flex-col items-center justify-center transition relative ';
                if (isSelected) {
                    btnClass += 'bg-white text-emerald-950 font-black shadow-lg scale-105 ';
                } else if (att) {
                    btnClass += 'bg-emerald-500 text-white font-black shadow-md scale-105 ';
                } else if (isToday) {
                    btnClass += 'bg-white/25 text-white font-bold ring-2 ring-white/60 ';
                } else if (isHol || isWk) {
                    btnClass += 'text-rose-200 hover:bg-white/10 ';
                } else {
                    btnClass += 'text-white hover:bg-white/15 ';
                }

                let dotsHtml = '';
                if (!isSelected && !att && (hasLeave || hasOvertime || isHol)) {
                    const dotColor = hasLeave
                        ? 'bg-sky-300'
                        : (hasOvertime ? 'bg-purple-300' : 'bg-rose-400');
                    dotsHtml = `<span class="w-1.5 h-1.5 rounded-full ${dotColor} absolute bottom-1"></span>`;
                }

                dayBtn.className = btnClass;
                dayBtn.innerHTML = `<span>${day}</span>${dotsHtml}`;

                const colWrapper = document.createElement('div');
                colWrapper.className = 'flex justify-center items-center min-w-0';
                colWrapper.appendChild(dayBtn);
                grid.appendChild(colWrapper);
            }

            renderMobileSchedule();
            renderMobileMonthlyEvents();
        }

        function renderMobileMonthlyEvents() {
            const container = document.getElementById('mobMonthlyEventsContainer');
            const subtitle = document.getElementById('mobMonthlyEventsSubtitle');
            if (subtitle) subtitle.textContent = `${MONTH_NAMES[currentMonth]} ${currentYear}`;
            if (!container) return;

            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            const items = [];

            for (let day = 1; day <= daysInMonth; day++) {
                const dateObj = new Date(currentYear, currentMonth, day);
                const dateStr = formatDateYMD(dateObj);
                const holiday = showLibur ? HOLIDAYS_DATA[dateStr] : null;
                const reqList = getFilteredRequests(dateStr);
                const att = showHadir ? ATTENDANCE_DATA[dateStr] : null;

                if (holiday) {
                    items.push({
                        date: dateStr,
                        dayNum: String(day).padStart(2, '0'),
                        monthShort: MONTH_SHORT_NAMES[currentMonth],
                        year: currentYear,
                        title: holiday,
                        badge: 'Libur Nasional',
                        badgeClass: 'bg-rose-50 text-rose-600 border-rose-200',
                    });
                }

                reqList.forEach((r) => {
                    const isOvertime = r.type === 'lembur';
                    items.push({
                        date: dateStr,
                        dayNum: String(day).padStart(2, '0'),
                        monthShort: MONTH_SHORT_NAMES[currentMonth],
                        year: currentYear,
                        title: r.type_label || (isOvertime ? 'Lembur' : 'Cuti / Izin'),
                        badge: r.status_label || (isOvertime ? 'Lembur' : 'Time Off'),
                        badgeClass: isOvertime
                            ? 'bg-purple-50 text-purple-700 border-purple-200'
                            : 'bg-sky-50 text-sky-700 border-sky-200',
                    });
                });

                if (att) {
                    items.push({
                        date: dateStr,
                        dayNum: String(day).padStart(2, '0'),
                        monthShort: MONTH_SHORT_NAMES[currentMonth],
                        year: currentYear,
                        title: `Hadir (${att.masuk_time || '--:--'} - ${att.keluar_time || '--:--'})`,
                        badge: att.work_time_formatted || 'Hadir',
                        badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    });
                }
            }

            if (items.length === 0) {
                container.innerHTML = `<div class="py-5 text-center text-xs text-slate-400">Tidak ada agenda atau libur di ${MONTH_NAMES[currentMonth]} ${currentYear}.</div>`;
                return;
            }

            container.innerHTML = items.map((evt, idx) => {
                const spacingClass = idx === 0 ? 'pt-1' : (idx === items.length - 1 ? 'pb-1' : '');
                return `
                <div class="py-3 ${spacingClass} flex items-center gap-4 cursor-pointer hover:bg-slate-50/70 rounded-xl px-1 transition js-select-date"
                     data-date="${evt.date}">
                    <div class="w-12 text-center shrink-0 bg-emerald-50/70 border border-emerald-100 rounded-xl py-1">
                        <span class="block text-lg font-black text-emerald-900 leading-tight">${evt.dayNum}</span>
                        <span class="block text-[10px] font-bold text-emerald-600 uppercase">${evt.monthShort}</span>
                        <span class="block text-[9px] font-extrabold text-slate-400">${evt.year}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate">${evt.title}</p>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-[10px] px-2 py-0.5 rounded-md font-semibold border ${evt.badgeClass}">${evt.badge}</span>
                        </div>
                    </div>
                </div>
            `;
            }).join('');
        }

        function renderMobileSchedule() {
            const label = document.getElementById('mobSelectedDateLabel');
            if (label) label.textContent = formatIndonesianDate(selectedDateStr);

            const container = document.getElementById('mobDailyScheduleContainer');
            if (!container) return;

            const att = showHadir ? ATTENDANCE_DATA[selectedDateStr] : null;
            const reqList = getFilteredRequests(selectedDateStr);
            const holiday = showLibur ? HOLIDAYS_DATA[selectedDateStr] : null;

            const parts = selectedDateStr.split('-');
            const dateObj = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
            const wk = isWeekend(dateObj);

            let html = '';

            if (holiday) {
                html += `
                <div class="mb-4 p-3 bg-rose-50 border border-rose-200 rounded-2xl flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-lg">celebration</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-rose-800">${holiday}</p>
                        <p class="text-[10px] text-rose-600">Hari Libur Nasional</p>
                    </div>
                </div>
            `;
            }

            if (reqList.length) {
                reqList.forEach((r) => {
                    const isOvertime = r.type === 'lembur';
                    const cardStyle = isOvertime
                        ? 'bg-purple-50/80 border-purple-200 text-purple-950'
                        : 'bg-sky-50/80 border-sky-200 text-sky-950';
                    const iconName = isOvertime ? 'bolt' : 'assignment';
                    const iconColor = isOvertime ? 'text-purple-600' : 'text-sky-600';

                    html += `
                    <div class="mb-3.5 p-3.5 border rounded-2xl ${cardStyle}">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-xs font-bold flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base ${iconColor}">${iconName}</span>
                                ${r.type_label}
                            </span>
                            <span class="text-[10px] px-2 py-0.5 rounded-md font-bold border ${getStatusBadgeClass(r.status)}">
                                ${r.status_label}
                            </span>
                        </div>
                        ${r.time_info ? `<p class="text-[11px] font-semibold opacity-80 mt-0.5">Jam: ${r.time_info}</p>` : ''}
                        ${r.reason ? `<p class="text-xs opacity-80 italic mt-1">"${r.reason}"</p>` : ''}
                        ${r.detail_url ? `
                            <div class="mt-2 pt-1.5 border-t border-black/5 flex justify-end">
                                <a href="${r.detail_url}" class="text-[11px] font-bold underline">Lihat Pengajuan</a>
                            </div>
                        ` : ''}
                    </div>
                `;
                });
            }

            if (att) {
                html += `
                <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-3 before:bottom-3 before:w-0.5 before:bg-slate-200">
                    <div class="relative">
                        <span class="absolute -left-[19px] top-1 w-4 h-4 rounded-full bg-emerald-500 border-2 border-white shadow-sm"></span>
                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-emerald-600 text-sm">login</span>
                                    Absen Masuk
                                </span>
                                <span class="text-xs font-black text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-lg">
                                    ${att.masuk_time || '--:--'} WIB
                                </span>
                            </div>
                            <div class="mt-2 text-xs text-slate-600 space-y-1">
                                ${att.masuk_desc ? `<p class="text-[11px] text-slate-500">📝 ${att.masuk_desc}</p>` : ''}
                                ${att.masuk_maps ? `
                                    <a href="${att.masuk_maps}" target="_blank" class="inline-flex items-start gap-1 text-[11px] text-blue-600 hover:underline w-full">
                                        <span class="material-symbols-outlined text-xs mt-0.5 shrink-0">location_on</span>
                                        <span class="line-clamp-2 text-left">${att.masuk_location_name || 'Lihat Lokasi di Google Maps'}</span>
                                    </a>` : ''}
                            </div>
                            ${att.masuk_foto ? `
                                <div class="mt-2.5 flex items-center gap-2">
                                    <img src="${att.masuk_foto}" alt="Selfie Masuk"
                                         onclick="openPhotoLightbox('${att.masuk_foto}', 'Selfie Absen Masuk - ${selectedDateStr}')"
                                         class="w-12 h-12 rounded-xl object-cover border border-slate-200 shadow-sm cursor-pointer">
                                    <span class="text-[10px] text-slate-400">Klik foto untuk perbesar</span>
                                </div>` : ''}
                        </div>
                    </div>

                    ${att.work_time_formatted ? `
                    <div class="relative">
                        <span class="absolute -left-[17px] top-1 w-3 h-3 rounded-full bg-slate-300 border border-white"></span>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 border border-blue-100 rounded-xl text-xs font-bold text-blue-700">
                            <span class="material-symbols-outlined text-sm">timer</span>
                            <span>Durasi Kerja: ${att.work_time_formatted}</span>
                        </div>
                    </div>` : ''}

                    <div class="relative">
                        <span class="absolute -left-[19px] top-1 w-4 h-4 rounded-full ${att.has_keluar ? 'bg-orange-500' : 'bg-slate-300'} border-2 border-white shadow-sm"></span>
                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined ${att.has_keluar ? 'text-orange-600' : 'text-slate-400'} text-sm">logout</span>
                                    Absen Pulang
                                </span>
                                <span class="text-xs font-black ${att.has_keluar ? 'text-orange-700 bg-orange-100/80' : 'text-slate-400 bg-slate-200/80'} px-2 py-0.5 rounded-lg">
                                    ${att.keluar_time ? att.keluar_time + ' WIB' : (att.is_sedang_bekerja ? 'Sedang Bekerja' : 'Belum Absen')}
                                </span>
                            </div>
                            ${att.has_keluar ? `
                            <div class="mt-2 text-xs text-slate-600 space-y-1">
                                ${att.keluar_desc ? `<p class="text-[11px] text-slate-500">📝 ${att.keluar_desc}</p>` : ''}
                                ${att.keluar_maps ? `
                                    <a href="${att.keluar_maps}" target="_blank" class="inline-flex items-start gap-1 text-[11px] text-blue-600 hover:underline w-full">
                                        <span class="material-symbols-outlined text-xs mt-0.5 shrink-0">location_on</span>
                                        <span class="line-clamp-2 text-left">${att.keluar_location_name || 'Lihat Lokasi di Google Maps'}</span>
                                    </a>` : ''}
                            </div>
                            ${att.keluar_foto ? `
                                <div class="mt-2.5 flex items-center gap-2">
                                    <img src="${att.keluar_foto}" alt="Selfie Keluar"
                                         onclick="openPhotoLightbox('${att.keluar_foto}', 'Selfie Absen Pulang - ${selectedDateStr}')"
                                         class="w-12 h-12 rounded-xl object-cover border border-slate-200 shadow-sm cursor-pointer">
                                    <span class="text-[10px] text-slate-400">Klik foto untuk perbesar</span>
                                </div>` : ''}
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
            } else if (!holiday && !reqList.length) {
                html += wk
                    ? `<div class="py-6 text-center text-rose-500 bg-rose-50/50 rounded-2xl border border-rose-100">
                       <span class="material-symbols-outlined text-3xl text-rose-300">weekend</span>
                       <p class="text-xs font-bold mt-1">Hari Libur Akhir Pekan</p>
                       <p class="text-[11px] text-rose-400 mt-0.5">Tidak ada jadwal kerja reguler</p>
                   </div>`
                    : `<div class="py-6 text-center text-slate-400 bg-slate-50/70 rounded-2xl border border-slate-100">
                       <span class="material-symbols-outlined text-3xl text-emerald-300">event_available</span>
                       <p class="text-xs font-semibold text-slate-600 mt-1">Tidak Ada Catatan Pada Tanggal Ini</p>
                       <p class="text-[11px] text-slate-400 mt-0.5">Gunakan tombol di atas jika ingin mengajukan Cuti/Izin atau Lembur</p>
                   </div>`;
            }

            container.innerHTML = html;
        }

        function renderDesktopView() {
            const heading = document.getElementById('desktopCurrentMonthHeading');
            if (heading) heading.textContent = `${MONTH_NAMES[currentMonth]} ${currentYear}`;

            const miniHeading = document.getElementById('deskMiniCalendarHeading');
            if (miniHeading) miniHeading.textContent = `${MONTH_NAMES[currentMonth]} ${currentYear}`;

            renderDesktopBigGrid();
            renderDesktopMiniGrid();
            renderDesktopSelectedDayCard();
            renderDesktopMonthlyHolidays();
            renderDesktopAgendaList();
        }

        function renderDesktopBigGrid() {
            const grid = document.getElementById('desktopCalendarGrid');
            if (!grid) return;
            grid.innerHTML = '';

            const firstDayObj = new Date(currentYear, currentMonth, 1);
            const startDayIdx = (firstDayObj.getDay() + 6) % 7;
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            const prevDaysInMonth = new Date(currentYear, currentMonth, 0).getDate();

            for (let i = startDayIdx - 1; i >= 0; i--) {
                const pDay = prevDaysInMonth - i;
                const padCell = document.createElement('div');
                padCell.className = 'min-h-[112px] p-2.5 bg-slate-50/70 border-r border-b border-slate-100 text-slate-300 text-xs font-semibold select-none';
                padCell.innerHTML = `<span class="opacity-50">${pDay}</span>`;
                grid.appendChild(padCell);
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const dateObj = new Date(currentYear, currentMonth, day);
                const dateStr = formatDateYMD(dateObj);
                const isSelected = (dateStr === selectedDateStr);
                const isToday = (dateStr === formatDateYMD(today));

                const att = showHadir ? ATTENDANCE_DATA[dateStr] : null;
                const reqList = getFilteredRequests(dateStr);
                const holiday = showLibur ? HOLIDAYS_DATA[dateStr] : null;
                const isWk = showLibur && isWeekend(dateObj);

                const cell = document.createElement('div');
                cell.onclick = () => selectDate(dateStr);

                let cellClass = 'min-h-[118px] p-2.5 border-r border-b border-slate-100 flex flex-col justify-between cursor-pointer transition relative group ';
                if (isSelected) {
                    cellClass += 'bg-gradient-to-br from-emerald-50/90 via-teal-50/50 to-white ring-2 ring-emerald-500 ring-inset z-10 ';
                } else if (att) {
                    cellClass += 'bg-gradient-to-br from-emerald-50/60 to-white hover:bg-emerald-50/90 ';
                } else if (holiday) {
                    cellClass += 'bg-gradient-to-br from-rose-50/60 to-white hover:bg-rose-50/80 ';
                } else if (isWeekend(dateObj)) {
                    cellClass += 'bg-rose-50/25 hover:bg-rose-50/45 ';
                } else {
                    cellClass += 'bg-white hover:bg-slate-50/90 ';
                }

                let numClass = 'w-7 h-7 rounded-full flex items-center justify-center text-xs font-extrabold transition ';
                if (isSelected) {
                    numClass += 'bg-gradient-to-br from-emerald-700 to-green-600 text-white shadow-sm';
                } else if (att) {
                    numClass += 'bg-emerald-500 text-white shadow-2xs';
                } else if (isToday) {
                    numClass += 'bg-emerald-600 text-white font-black ring-2 ring-emerald-200 shadow-2xs';
                } else if (holiday || isWk) {
                    numClass += 'bg-rose-50 text-rose-600';
                } else {
                    numClass += 'text-slate-700 group-hover:bg-emerald-50 group-hover:text-emerald-700';
                }

                let eventsHtml = '<div class="space-y-1 mt-1.5 overflow-hidden">';

                if (holiday) {
                    eventsHtml += `
                    <div class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-rose-100/80 text-rose-800 border border-rose-200/80 truncate" title="${holiday}">
                        🎉 ${holiday}
                    </div>
                `;
                }

                if (att) {
                    eventsHtml += `
                    <div class="px-2 py-1 rounded-lg text-[10px] font-bold bg-emerald-100/90 text-emerald-900 border border-emerald-300/80 flex items-center justify-between truncate" title="Hadir: ${att.masuk_time || ''} - ${att.keluar_time || ''}">
                        <span class="truncate">✓ Hadir ${att.masuk_time || ''}</span>
                        ${att.work_time ? '<span class="text-[9px] text-emerald-700 shrink-0 ml-1">⏱</span>' : ''}
                    </div>
                `;
                }

                reqList.forEach((r) => {
                    if (r.type === 'lembur') {
                        eventsHtml += `
                        <div class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-purple-100/80 text-purple-900 border border-purple-200/90 truncate" title="${r.type_label} (${r.status_label})">
                            ⚡ ${r.type_label}
                        </div>
                    `;
                    } else if (r.type === 'izin') {
                        eventsHtml += `
                        <div class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-sky-100/80 text-sky-900 border border-sky-200/90 truncate" title="${r.type_label} (${r.status_label})">
                            🏖 ${r.type_label}
                        </div>
                    `;
                    }
                });

                eventsHtml += '</div>';

                cell.className = cellClass;
                cell.innerHTML = `
                <div class="flex items-center justify-between gap-1">
                    <span class="${numClass}">${day}</span>
                    ${isToday ? '<span class="text-[9px] font-extrabold uppercase tracking-wide text-emerald-800 bg-emerald-100 border border-emerald-200/80 px-1.5 py-0.5 rounded-md">Hari Ini</span>' : ''}
                </div>
                ${eventsHtml}
            `;

                grid.appendChild(cell);
            }

            const totalFilled = startDayIdx + daysInMonth;
            const remainder = totalFilled % 7;
            if (remainder !== 0) {
                const nextPad = 7 - remainder;
                for (let i = 1; i <= nextPad; i++) {
                    const padCell = document.createElement('div');
                    padCell.className = 'min-h-[112px] p-2.5 bg-slate-50/70 border-r border-b border-slate-100 text-slate-300 text-xs font-semibold select-none';
                    padCell.innerHTML = `<span class="opacity-50">${i}</span>`;
                    grid.appendChild(padCell);
                }
            }
        }

        function renderDesktopMiniGrid() {
            const miniGrid = document.getElementById('deskMiniGrid');
            if (!miniGrid) return;
            miniGrid.innerHTML = '';

            const firstDayObj = new Date(currentYear, currentMonth, 1);
            const startDayIdx = (firstDayObj.getDay() + 6) % 7;
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

            for (let i = 0; i < startDayIdx; i++) {
                const pad = document.createElement('div');
                pad.className = 'w-7 h-7';
                miniGrid.appendChild(pad);
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const dateObj = new Date(currentYear, currentMonth, day);
                const dateStr = formatDateYMD(dateObj);
                const isSelected = (dateStr === selectedDateStr);
                const isToday = (dateStr === formatDateYMD(today));
                const hasAtt = showHadir && Boolean(ATTENDANCE_DATA[dateStr]);
                const reqList = getFilteredRequests(dateStr);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.onclick = () => selectDate(dateStr);

                let cls = 'w-7 h-7 mx-auto rounded-lg flex items-center justify-center transition text-[11px] font-semibold relative ';
                if (isSelected) {
                    cls += 'bg-gradient-to-br from-emerald-700 to-green-600 text-white font-bold shadow-sm';
                } else if (hasAtt) {
                    cls += 'bg-emerald-500 text-white font-bold hover:bg-emerald-600 shadow-2xs';
                } else if (isToday) {
                    cls += 'bg-emerald-100 text-emerald-900 font-extrabold ring-1 ring-emerald-300';
                } else {
                    cls += 'text-slate-600 hover:bg-emerald-50/70 hover:text-emerald-800';
                }

                btn.className = cls;
                const dotHtml = (!isSelected && !hasAtt && reqList.length)
                    ? `<span class="w-1 h-1 rounded-full ${reqList[0].type === 'lembur' ? 'bg-purple-500' : 'bg-sky-500'} absolute bottom-0.5"></span>`
                    : '';
                btn.innerHTML = `<span>${day}</span>${dotHtml}`;
                miniGrid.appendChild(btn);
            }
        }

        function renderDesktopSelectedDayCard() {
            const container = document.getElementById('deskSelectedDayCard');
            if (!container) return;

            const att = showHadir ? ATTENDANCE_DATA[selectedDateStr] : null;
            const reqList = getFilteredRequests(selectedDateStr);
            const holiday = showLibur ? HOLIDAYS_DATA[selectedDateStr] : null;

            let html = `
            <div class="mb-3 px-3 py-2 rounded-2xl bg-slate-50 border border-slate-100">
                <p class="text-sm font-black text-slate-800">${formatIndonesianDate(selectedDateStr)}</p>
            </div>
        `;

            if (holiday) {
                html += `
                <div class="mb-2.5 p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm text-rose-600">celebration</span>
                    <span>${holiday}</span>
                </div>
            `;
            }

            if (reqList.length) {
                html += '<div class="space-y-2 mb-3">';
                reqList.forEach((r) => {
                    const isOvertime = r.type === 'lembur';
                    html += `
                    <div class="p-2.5 rounded-xl border ${isOvertime ? 'bg-purple-50/90 border-purple-200' : 'bg-sky-50/90 border-sky-200'} text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold ${isOvertime ? 'text-purple-950' : 'text-sky-950'} truncate">${r.type_label}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded font-bold border ${getStatusBadgeClass(r.status)} shrink-0">${r.status_label}</span>
                        </div>
                        ${r.time_info ? `<p class="text-[11px] opacity-80 mt-0.5">Jam: ${r.time_info}</p>` : ''}
                    </div>
                `;
                });
                html += '</div>';
            }

            if (att) {
                html += `
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between p-2.5 bg-emerald-50/60 rounded-xl border border-emerald-100">
                        <span class="text-slate-600 flex items-center gap-1.5 font-medium">
                            <span class="material-symbols-outlined text-emerald-600 text-sm">login</span> Masuk:
                        </span>
                        <span class="font-bold text-emerald-900">${att.masuk_time || '-'} WIB</span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 bg-orange-50/50 rounded-xl border border-orange-100">
                        <span class="text-slate-600 flex items-center gap-1.5 font-medium">
                            <span class="material-symbols-outlined text-orange-600 text-sm">logout</span> Pulang:
                        </span>
                        <span class="font-bold text-orange-900">${att.keluar_time || (att.is_sedang_bekerja ? 'Sedang Bekerja' : '-')}</span>
                    </div>
                    ${att.work_time_formatted ? `
                    <div class="flex items-center justify-between p-2.5 bg-blue-50 rounded-xl border border-blue-100 text-blue-800">
                        <span class="font-medium flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm">timer</span> Durasi:
                        </span>
                        <span class="font-bold">${att.work_time_formatted}</span>
                    </div>` : ''}
                </div>
            `;
            } else if (!holiday && !reqList.length) {
                html += `
                <div class="py-3 px-2 text-center text-xs text-slate-400 bg-slate-50/80 rounded-2xl border border-dashed border-slate-200">
                    Tidak ada catatan pada tanggal ini.
                </div>
            `;
            }

            html += `
            <div class="pt-3">
                <button type="button" onclick="desktopOpenDetailModal()"
                        class="w-full py-2.5 bg-gradient-to-r from-emerald-700 via-green-600 to-teal-600 hover:from-emerald-800 hover:to-teal-700 text-white font-bold rounded-xl text-xs transition shadow-sm shadow-emerald-900/15 flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">visibility</span>
                    <span>Buka Detail Lengkap</span>
                </button>
            </div>
        `;

            container.innerHTML = html;
        }

        function renderDesktopMonthlyHolidays() {
            const container = document.getElementById('deskMonthlyHolidaysList');
            if (!container) return;

            const currentMonthPrefix = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}`;
            const entries = Object.entries(HOLIDAYS_DATA).sort((a, b) => a[0].localeCompare(b[0]));
            const monthlyEntries = entries.filter(([dateStr]) => dateStr.startsWith(currentMonthPrefix));

            if (monthlyEntries.length > 0) {
                container.innerHTML = monthlyEntries.map(([dateStr, name]) => {
                    const dayNum = parseInt(dateStr.split('-')[2], 10);
                    return `
                    <div class="p-2 rounded-xl bg-rose-50/60 border border-rose-100 flex items-center gap-2.5 cursor-pointer hover:bg-rose-100/70 transition js-select-date"
                         data-date="${dateStr}">
                        <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 font-bold text-xs flex items-center justify-center shrink-0">
                            ${dayNum}
                        </span>
                        <span class="text-xs text-rose-950 font-semibold truncate">${name}</span>
                    </div>
                `;
                }).join('');
                return;
            }

            const refDateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-01`;
            const nextHoliday = entries.find(([dateStr]) => dateStr >= refDateStr) || entries[entries.length - 1];

            if (nextHoliday) {
                const nDate = nextHoliday[0];
                const nName = nextHoliday[1];
                const parts = nDate.split('-');
                const ny = parseInt(parts[0], 10);
                const nm = parseInt(parts[1], 10) - 1;
                const nd = parseInt(parts[2], 10);
                const formattedNext = `${nd} ${MONTH_NAMES[nm]} ${ny}`;

                container.innerHTML = `
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-2">
                    <p class="text-[11px] text-slate-500">Tidak ada libur nasional di ${MONTH_NAMES[currentMonth]} ${currentYear}.</p>
                    <div class="p-2 rounded-lg bg-rose-50/70 border border-rose-100 cursor-pointer hover:bg-rose-100/70 transition js-select-date"
                         data-date="${nDate}">
                        <span class="block text-[10px] font-bold uppercase text-rose-600">Libur Terdekat · ${formattedNext}</span>
                        <span class="block text-xs font-semibold text-rose-950 truncate mt-0.5">${nName}</span>
                    </div>
                </div>
            `;
                return;
            }

            container.innerHTML = '<p class="text-xs text-slate-400 bg-slate-50 rounded-xl p-3 text-center">Tidak ada data libur nasional.</p>';
        }

        function renderDesktopAgendaList() {
            const container = document.getElementById('desktopAgendaListContainer');
            const subtitle = document.getElementById('deskListSubtitle');
            if (subtitle) subtitle.textContent = `${MONTH_NAMES[currentMonth]} ${currentYear}`;
            if (!container) return;

            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            let html = '';
            let foundAny = false;

            for (let day = 1; day <= daysInMonth; day++) {
                const dateObj = new Date(currentYear, currentMonth, day);
                const dateStr = formatDateYMD(dateObj);
                const att = showHadir ? ATTENDANCE_DATA[dateStr] : null;
                const reqList = getFilteredRequests(dateStr);
                const holiday = showLibur ? HOLIDAYS_DATA[dateStr] : null;

                if (att || reqList.length || holiday) {
                    foundAny = true;
                    const isSelected = (dateStr === selectedDateStr);
                    const reqBadgesHtml = reqList.map((r) => {
                        const badgeCls = r.type === 'lembur'
                            ? 'bg-purple-50 border-purple-200 text-purple-800'
                            : 'bg-sky-50 border-sky-200 text-sky-800';
                        return `<span class="px-2 py-0.5 border text-[10px] font-bold rounded-md ${badgeCls}">${r.type_label} · ${r.status_label}</span>`;
                    }).join('');

                    html += `
                    <div class="p-4 rounded-2xl border ${isSelected ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-400' : 'border-slate-200/90 bg-white'} hover:shadow-sm transition cursor-pointer flex flex-col md:flex-row md:items-center justify-between gap-3"
                         onclick="selectDate('${dateStr}')">
                        <div class="flex items-center gap-3">
                            <div class="w-12 text-center shrink-0 bg-emerald-50/70 border border-emerald-100 rounded-xl py-1">
                                <span class="block text-lg font-black text-emerald-900">${day}</span>
                                <span class="block text-[10px] uppercase font-bold text-emerald-700">${DAY_NAMES[dateObj.getDay()]}</span>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">${formatIndonesianDate(dateStr)}</h4>
                                <div class="flex items-center flex-wrap gap-1.5 mt-1">
                                    ${holiday ? `<span class="px-2 py-0.5 bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold rounded-md">🎉 ${holiday}</span>` : ''}
                                    ${att ? '<span class="px-2 py-0.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold rounded-md">✓ Hadir</span>' : ''}
                                    ${reqBadgesHtml}
                                </div>
                            </div>
                        </div>

                        ${att ? `
                        <div class="flex items-center gap-4 text-xs">
                            <div>
                                <span class="text-slate-400 text-[10px] block">Masuk</span>
                                <span class="font-bold text-slate-700">${att.masuk_time || '-'}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] block">Pulang</span>
                                <span class="font-bold text-slate-700">${att.keluar_time || '-'}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] block">Durasi</span>
                                <span class="font-bold text-blue-600">${att.work_time_formatted || '-'}</span>
                            </div>
                            <button type="button" onclick="event.stopPropagation(); openDetailModal('${dateStr}')"
                                    class="px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold rounded-xl text-xs transition">
                                Detail
                            </button>
                        </div>
                        ` : ''}
                    </div>
                `;
                }
            }

            if (!foundAny) {
                html = '<div class="py-12 text-center text-xs text-slate-400">Tidak ada riwayat sesuai filter pada bulan ini.</div>';
            }

            container.innerHTML = html;
        }

        function selectDate(dateStr) {
            selectedDateStr = dateStr;
            const parts = dateStr.split('-');
            const selYear = parseInt(parts[0], 10);
            const selMonth = parseInt(parts[1], 10) - 1;
            if (selYear !== currentYear || selMonth !== currentMonth) {
                currentYear = selYear;
                currentMonth = selMonth;
            }
            renderAll();
        }

        function mobilePrevMonth() {
            if (currentMonth === 0) {
                currentMonth = 11;
                currentYear--;
            } else {
                currentMonth--;
            }
            renderAll();
        }

        function mobileNextMonth() {
            if (currentMonth === 11) {
                currentMonth = 0;
                currentYear++;
            } else {
                currentMonth++;
            }
            renderAll();
        }

        function mobileGoToday() {
            currentYear = today.getFullYear();
            currentMonth = today.getMonth();
            selectedDateStr = formatDateYMD(today);
            renderAll();
        }

        function desktopPrevMonth() { mobilePrevMonth(); }
        function desktopNextMonth() { mobileNextMonth(); }
        function desktopGoToday() { mobileGoToday(); }

        function setDesktopView(view) {
            const gridView = document.getElementById('desktopGridView');
            const listView = document.getElementById('desktopListView');
            const btnGrid = document.getElementById('tabBtnGrid');
            const btnList = document.getElementById('tabBtnList');

            if (view === 'grid') {
                gridView.classList.remove('hidden');
                listView.classList.add('hidden');
                btnGrid.className = 'flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-xl transition bg-white text-emerald-700 shadow-sm';
                btnList.className = 'flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-xl transition text-slate-600 hover:text-slate-800';
            } else {
                gridView.classList.add('hidden');
                listView.classList.remove('hidden');
                btnList.className = 'flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-xl transition bg-white text-emerald-700 shadow-sm';
                btnGrid.className = 'flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-xl transition text-slate-600 hover:text-slate-800';
            }
        }

        function applyFilters() {
            const fHadir = document.getElementById('filterHadir');
            const fIzin = document.getElementById('filterIzin');
            const fLembur = document.getElementById('filterLembur');
            const fLibur = document.getElementById('filterLibur');

            showHadir = fHadir ? fHadir.checked : true;
            showIzin = fIzin ? fIzin.checked : true;
            showLembur = fLembur ? fLembur.checked : true;
            showLibur = fLibur ? fLibur.checked : true;
            renderAll();
        }

        function mobileOpenDetailModal() { openDetailModal(selectedDateStr); }
        function desktopOpenDetailModal() { openDetailModal(selectedDateStr); }

        function openDetailModal(dateStr) {
            selectedDateStr = dateStr;
            syncQuickActionLinks();

            const backdrop = document.getElementById('detailModalBackdrop');
            const title = document.getElementById('modalDateTitle');
            const subtitle = document.getElementById('modalDateSubtitle');
            const body = document.getElementById('modalBodyContent');

            if (!backdrop || !body) return;

            title.textContent = 'Detail Kehadiran, Cuti & Lembur';
            subtitle.textContent = formatIndonesianDate(dateStr);

            const att = ATTENDANCE_DATA[dateStr];
            const reqList = REQUESTS_DATA[dateStr] || [];
            const holiday = HOLIDAYS_DATA[dateStr];

            let content = '';

            if (holiday) {
                content += `
                <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-2xl flex items-center gap-3">
                    <span class="material-symbols-outlined text-rose-600 text-2xl">celebration</span>
                    <div>
                        <p class="text-xs font-bold text-rose-800">${holiday}</p>
                        <p class="text-[11px] text-rose-600">Hari Libur Resmi Nasional</p>
                    </div>
                </div>
            `;
            }

            if (reqList.length) {
                reqList.forEach((r) => {
                    const isOvertime = r.type === 'lembur';
                    content += `
                    <div class="p-4 rounded-2xl border ${isOvertime ? 'bg-purple-50/80 border-purple-200' : 'bg-sky-50/80 border-sky-200'}">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-xs font-black ${isOvertime ? 'text-purple-950' : 'text-sky-950'}">${r.type_label}</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-md font-bold border ${getStatusBadgeClass(r.status)} uppercase">${r.status_label}</span>
                        </div>
                        ${r.time_info ? `<p class="text-xs font-semibold opacity-80">Jam: ${r.time_info}</p>` : ''}
                        ${r.compensation ? `<p class="text-xs opacity-80">Kompensasi: ${r.compensation}</p>` : ''}
                        ${r.reason ? `<p class="text-xs opacity-80 mt-1">Alasan: ${r.reason}</p>` : ''}
                        ${r.detail_url ? `<a href="${r.detail_url}" class="inline-block mt-2 text-xs font-bold underline ${isOvertime ? 'text-purple-700' : 'text-sky-700'}">Buka Halaman Detail →</a>` : ''}
                    </div>
                `;
                });
            }

            if (att) {
                content += `
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-emerald-600 text-sm">login</span>
                                    Absen Masuk
                                </h4>
                                <span class="text-xs font-black text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-lg">
                                    ${att.masuk_time_full || att.masuk_time || '-'}
                                </span>
                            </div>
                            ${att.masuk_foto ? `
                            <div class="mb-3">
                                <img src="${att.masuk_foto}" alt="Selfie Masuk"
                                     onclick="openPhotoLightbox('${att.masuk_foto}', 'Selfie Absen Masuk - ${dateStr}')"
                                     class="w-full h-36 object-cover rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:opacity-90 transition">
                            </div>` : ''}
                            <div class="space-y-1.5 text-xs text-slate-600">
                                ${att.masuk_desc ? `<p><span class="font-bold">Keterangan:</span> ${att.masuk_desc}</p>` : ''}
                                ${att.masuk_maps ? `
                                    <a href="${att.masuk_maps}" target="_blank" class="inline-flex items-start gap-1.5 text-xs text-blue-600 font-bold hover:underline w-full">
                                        <span class="material-symbols-outlined text-sm shrink-0 mt-0.5">location_on</span>
                                        <span class="line-clamp-2 text-left">${att.masuk_location_name || 'Lihat Lokasi di Google Maps'}</span>
                                    </a>` : ''}
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-orange-600 text-sm">logout</span>
                                    Absen Pulang
                                </h4>
                                <span class="text-xs font-black ${att.has_keluar ? 'text-orange-700 bg-orange-100' : 'text-slate-400 bg-slate-200'} px-2 py-0.5 rounded-lg">
                                    ${att.keluar_time_full || att.keluar_time || (att.is_sedang_bekerja ? 'Sedang Bekerja' : 'Belum')}
                                </span>
                            </div>
                            ${att.keluar_foto ? `
                            <div class="mb-3">
                                <img src="${att.keluar_foto}" alt="Selfie Keluar"
                                     onclick="openPhotoLightbox('${att.keluar_foto}', 'Selfie Absen Pulang - ${dateStr}')"
                                     class="w-full h-36 object-cover rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:opacity-90 transition">
                            </div>` : ''}
                            <div class="space-y-1.5 text-xs text-slate-600">
                                ${att.work_time_formatted ? `<p><span class="font-bold text-blue-700">Durasi:</span> ${att.work_time_formatted}</p>` : ''}
                                ${att.keluar_desc ? `<p><span class="font-bold">Keterangan:</span> ${att.keluar_desc}</p>` : ''}
                                ${att.keluar_maps ? `
                                    <a href="${att.keluar_maps}" target="_blank" class="inline-flex items-start gap-1.5 text-xs text-blue-600 font-bold hover:underline w-full">
                                        <span class="material-symbols-outlined text-sm shrink-0 mt-0.5">location_on</span>
                                        <span class="line-clamp-2 text-left">${att.keluar_location_name || 'Lihat Lokasi di Google Maps'}</span>
                                    </a>` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            } else if (!holiday && !reqList.length) {
                content += `
                <div class="py-8 text-center text-slate-400">
                    <span class="material-symbols-outlined text-4xl text-slate-300">event_busy</span>
                    <p class="text-sm font-bold text-slate-700 mt-2">Tidak Ada Data</p>
                    <p class="text-xs text-slate-400 mt-0.5">Tidak ada riwayat absensi, cuti/izin, atau lembur pada tanggal ini.</p>
                </div>
            `;
            }

            body.innerHTML = content;
            backdrop.classList.remove('hidden');
        }

        function closeDetailModal() {
            const backdrop = document.getElementById('detailModalBackdrop');
            if (backdrop) backdrop.classList.add('hidden');
        }

        function openPhotoLightbox(imgSrc, caption) {
            const box = document.getElementById('photoLightbox');
            const img = document.getElementById('photoLightboxImg');
            const cap = document.getElementById('photoLightboxCaption');
            if (!box || !img) return;
            img.src = imgSrc;
            if (cap) cap.textContent = caption || '';
            box.classList.remove('hidden');
        }

        function closePhotoLightbox() {
            const box = document.getElementById('photoLightbox');
            if (box) box.classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDetailModal();
                closePhotoLightbox();
            }
        });
    </script>
    @endpush
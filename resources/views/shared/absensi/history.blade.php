@extends('layouts.app')

@section('title', 'Riwayat Absensi')

@php
$timezone = Auth::user()->employe?->cabang?->timezone ?? config('app.timezone');
@endphp

@section('content')
{{-- MOBILE VIEW --}}
<div class="md:hidden -mx-4 -mt-4 w-[calc(100%+2rem)] bg-[#f8fafc] relative overflow-hidden pb-10">
    <div
        class="bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 text-white pt-10 pb-16 rounded-b-[2rem] px-4 text-center relative z-10 shadow-md">
        <div
            class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-md ring-4 ring-white/20">
            <span class="material-symbols-outlined text-[#0F6A3A] text-[28px]">calendar_today</span>
        </div>
        <span
            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white/15 text-emerald-50 border border-white/20 mb-1">
            Riwayat Kehadiran
        </span>
        <h2 class="text-xl font-extrabold tracking-tight">Riwayat Absensi</h2>
    </div>

    <div
        class="mx-4 -mt-10 bg-white rounded-2xl shadow-lg border border-emerald-100/80 p-4 relative z-20 mb-4 animate-item">
        <div class="mb-4">
            <label class="block text-xs font-bold text-slate-600 mb-2">Rentang Tanggal</label>
            <div
                class="flex items-center justify-between bg-slate-50 border border-slate-200 focus-within:border-emerald-600 focus-within:bg-white rounded-xl px-3 py-2.5 transition">
                <input type="date" id="start_date_mobile"
                    class="bg-transparent border-none text-[13px] font-semibold text-slate-700 focus:ring-0 p-0 w-[43%] outline-none">
                <span class="text-emerald-600 text-sm font-bold">-</span>
                <input type="date" id="end_date_mobile"
                    class="bg-transparent border-none text-[13px] font-semibold text-slate-700 focus:ring-0 p-0 w-[43%] text-right outline-none">
            </div>
        </div>
        <div class="flex gap-2">
            <button type="button" id="filterBtnMobile"
                class="flex-1 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0b502b] hover:to-emerald-700 text-white rounded-xl py-2.5 text-sm font-bold flex items-center justify-center gap-1.5 shadow-xs transition-all">
                <span class="material-symbols-outlined text-[18px]">filter_list</span> Filter
            </button>
            <button type="button" id="resetBtnMobile"
                class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-xl py-2.5 text-sm font-bold flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[18px]">refresh</span> Reset
            </button>
        </div>
    </div>

    <div class="px-4 space-y-4" id="mobileCardContainer">
        <div class="text-center py-10 bg-white rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex flex-col items-center gap-2 text-emerald-600">
                <span class="material-symbols-outlined text-4xl animate-spin">progress_activity</span>
                <p class="text-sm font-medium text-slate-500">Memuat data...</p>
            </div>
        </div>
    </div>

    <div class="px-4 mt-6 mb-4">
        <div class="flex justify-between items-center bg-white rounded-xl p-3 shadow-sm border border-emerald-100/80">
            <span class="text-xs text-slate-600 font-semibold" id="paginationInfoMobile"></span>
            <div class="flex gap-1" id="paginationButtonsMobile"></div>
        </div>
    </div>
</div>

{{-- DESKTOP VIEW --}}
<div class="hidden md:block max-w-7xl mx-auto px-4 py-6 space-y-6">
    {{-- Header Banner Bergradasi --}}
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out">
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
            </div>
            <div class="pointer-events-none absolute right-32 -bottom-16 w-40 h-40 rounded-full bg-teal-300/15 blur-lg">
            </div>

            <div class="relative z-10 space-y-1.5">
                <div
                    class="inline-flex items-center px-3 py-1 bg-white/15 backdrop-blur-xs border border-white/20 text-emerald-50 rounded-full">
                    <span class="material-symbols-outlined text-sm mr-1.5 animate-pulse">history</span>
                    <span class="text-xs font-bold tracking-wide">Riwayat</span>
                </div>
                <h2 class="text-2xl lg:text-3xl font-extrabold text-white tracking-tight">
                    Riwayat Absensi
                </h2>
                <p class="text-xs lg:text-sm text-emerald-50/90">
                    Pantau rekap jam masuk, jam pulang, durasi kerja, dan status kehadiran Anda berdasarkan rentang
                    tanggal.
                </p>
            </div>

            <div
                class="relative z-10 self-start sm:self-center inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/15 border border-white/20 backdrop-blur-xs text-xs font-bold text-emerald-50">
                <span class="material-symbols-outlined text-[18px] text-emerald-200">schedule</span>
                <span>Zona Waktu: {{ $timezone }}</span>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
        style="transition-delay: 0.1s">
        <div
            class="bg-white/90 backdrop-blur-xl rounded-2xl shadow-sm border border-emerald-100/90 overflow-hidden hover:shadow-md transition-all duration-300">
            <div class="p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row gap-3.5 items-end">
                    <div class="flex-1 w-full group">
                        <label
                            class="block text-xs font-bold text-slate-700 mb-1.5 group-hover:text-emerald-700 transition-colors">Dari
                            Tanggal</label>
                        <div class="relative">
                            <input type="date" id="start_date"
                                class="w-full px-3.5 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-700 focus:ring-2 focus:ring-emerald-600/30 focus:border-emerald-600 transition-all duration-300 group-hover:border-emerald-300">
                        </div>
                    </div>
                    <div class="flex-1 w-full group">
                        <label
                            class="block text-xs font-bold text-slate-700 mb-1.5 group-hover:text-emerald-700 transition-colors">Sampai
                            Tanggal</label>
                        <div class="relative">
                            <input type="date" id="end_date"
                                class="w-full px-3.5 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-700 focus:ring-2 focus:ring-emerald-600/30 focus:border-emerald-600 transition-all duration-300 group-hover:border-emerald-300">
                        </div>
                    </div>
                    <div class="flex gap-2.5 w-full sm:w-auto">
                        <button type="button" id="filterBtn"
                            class="group flex-1 sm:flex-none px-5 py-2.5 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0b502b] hover:to-emerald-700 text-white font-bold rounded-xl transition-all duration-300 flex items-center justify-center gap-2 text-sm shadow-xs hover:shadow-md cursor-pointer">
                            <span
                                class="material-symbols-outlined text-base group-hover:rotate-12 transition-transform">filter_list</span>
                            <span>Filter</span>
                        </button>
                        <button type="button" id="resetBtn"
                            class="group flex-1 sm:flex-none px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-bold rounded-xl transition-all duration-300 flex items-center justify-center gap-2 text-sm cursor-pointer">
                            <span
                                class="material-symbols-outlined text-base group-hover:rotate-180 transition-transform">refresh</span>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
        style="transition-delay: 0.2s">
        <div
            class="bg-white/95 backdrop-blur-xl rounded-2xl shadow-sm border border-slate-200/90 overflow-hidden hover:shadow-md transition-all duration-300">
            <div
                class="px-5 py-4 border-b border-emerald-100 bg-gradient-to-r from-emerald-50/70 via-slate-50/60 to-white">
                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#0F6A3A] to-emerald-600 text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[20px]">list_alt</span>
                        </span>
                        <div>
                            <h3 class="font-extrabold text-slate-800 text-sm sm:text-base leading-tight">
                                Daftar Absensi
                            </h3>
                            <p class="text-[11px] font-semibold text-emerald-700 mt-0.5" id="totalRecordDesktop">0
                                records</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px]">
                    <thead class="bg-slate-50/90 border-b border-slate-200">
                        <tr>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                No</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Tanggal</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Hari</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Jam Masuk</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Jam Pulang</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Durasi</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Keterangan Masuk</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Keterangan Keluar</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Status</th>
                            <th
                                class="px-4 py-3 text-left text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="historyTableDesktop" class="divide-y divide-slate-100">
                        <tr>
                            <td colspan="10" class="text-center py-12">
                                <div class="flex flex-col items-center gap-2 text-emerald-600">
                                    <span
                                        class="material-symbols-outlined text-4xl animate-spin">progress_activity</span>
                                    <p class="text-sm font-medium text-slate-500">Memuat data...</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="px-5 py-3.5 border-t border-slate-100 bg-gradient-to-r from-emerald-50/40 via-slate-50/50 to-white">
                <div class="flex flex-col sm:flex-row justify-between items-center gap-3">
                    <div class="text-xs font-medium text-slate-600" id="paginationInfoDesktop"></div>
                    <div class="flex gap-2 flex-wrap justify-center" id="paginationButtonsDesktop"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detail --}}
<div id="detailModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm transition-all duration-300">
    <div
        class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 overflow-hidden animate-modal-pop border border-emerald-100">
        <div
            class="bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 px-5 py-3.5 flex justify-between items-center">
            <h3 class="text-white font-bold flex items-center gap-2 text-sm">
                <span class="material-symbols-outlined text-base animate-pulse">info</span>
                Detail Absensi
            </h3>
            <button onclick="closeDetailModal()"
                class="text-white/80 hover:text-white hover:rotate-90 transition-transform duration-300 cursor-pointer">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>
        <div class="p-5 max-h-[80vh] overflow-y-auto custom-scrollbar" id="detailContent">
            <div class="text-center py-4">
                <span class="material-symbols-outlined animate-spin text-emerald-600">progress_activity</span>
                <p class="text-sm text-slate-500 mt-2">Loading...</p>
            </div>
        </div>
    </div>
</div>

<style>
    @keyframes fade-in {
        from {
            opacity: 0;
            transform: scale(0.95);
        }

        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes spin-slow {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    @keyframes modal-pop {
        0% {
            opacity: 0;
            transform: scale(0.9) translateY(-20px);
        }

        100% {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(30px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    .animate-fade-in {
        animation: fade-in 0.2s ease-out;
    }

    .animate-spin-slow {
        animation: spin-slow 3s linear infinite;
    }

    .animate-modal-pop {
        animation: modal-pop 0.3s ease-out;
    }

    .animate-item {
        transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .translate-y-8 {
        transform: translateY(2rem);
    }

    .translate-y-0 {
        transform: translateY(0);
    }

    .opacity-0 {
        opacity: 0;
    }

    .opacity-100 {
        opacity: 1;
    }

    .card-hover {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .card-hover:active {
        transform: scale(0.98);
    }

    .card-hover:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px -5px rgba(15, 106, 58, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
    }

    .table-row {
        animation: slideInRight 0.3s ease-out forwards;
        opacity: 0;
    }

    .custom-scrollbar::-webkit-scrollbar {
        width: 4px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .text-truncate {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    .tooltip {
        position: relative;
        cursor: help;
    }

    .tooltip:hover::after {
        content: attr(data-tooltip);
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        background: #0f172a;
        color: white;
        font-size: 11px;
        padding: 6px 10px;
        border-radius: 8px;
        white-space: nowrap;
        z-index: 100;
        margin-bottom: 8px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        pointer-events: none;
    }

    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #0F6A3A, #059669, transparent);
        animation: loadingBar 0.5s ease-out forwards;
        z-index: 9999;
        pointer-events: none;
    }

    @keyframes loadingBar {
        0% {
            transform: translateX(-100%);
        }

        100% {
            transform: translateX(100%);
        }
    }

    .break-word {
        word-break: break-word;
        overflow-wrap: break-word;
    }

    #paginationButtonsMobile {
        display: flex;
        align-items: center;
        gap: 4px;
        flex-wrap: nowrap;
        overflow: hidden;
        max-width: 100%;
    }

    #paginationButtonsMobile button {
        min-width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        font-weight: 600;
        border-radius: 8px;
        background-color: white;
        border: 1.5px solid #e2e8f0;
        color: #1e293b;
        padding: 0 10px;
        cursor: pointer;
        transition: all 0.15s ease;
        touch-action: manipulation;
        user-select: none;
        flex-shrink: 0;
        line-height: 1;
    }

    #paginationButtonsMobile button:active {
        transform: scale(0.92);
        background-color: #f1f5f9;
    }

    #paginationButtonsMobile button.bg-gradient-to-r {
        background: linear-gradient(to right, #0F6A3A, #059669) !important;
        color: white !important;
        border-color: transparent !important;
        box-shadow: 0 2px 6px rgba(15, 106, 58, 0.2);
    }

    #paginationButtonsMobile .current-page {
        min-width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 700;
        color: #0F6A3A;
        background: #ecfdf5;
        border: 1.5px solid #0F6A3A;
        border-radius: 8px;
        padding: 0 4px;
        flex-shrink: 0;
        box-shadow: 0 2px 4px rgba(15, 106, 58, 0.1);
    }

    #paginationInfoMobile {
        font-size: 12px;
        color: #475569;
        font-weight: 600;
        white-space: nowrap;
    }

    @media (max-width: 380px) {
        #paginationButtonsMobile button {
            min-width: 30px;
            height: 30px;
            font-size: 14px;
            padding: 0 6px;
            border-radius: 6px;
        }

        #paginationButtonsMobile .current-page {
            min-width: 30px;
            height: 30px;
            font-size: 12px;
        }

        #paginationInfoMobile {
            font-size: 10px;
        }
    }
</style>

@push('scripts')
<script>
    let currentPage = 1;
    let totalPages = 1;
    let totalRecords = 0;
    let perPage = 10;
    const timezone = '{{ $timezone }}';

    function parseSafeDate(dateString) {
        if (!dateString) return new Date();
        const str = String(dateString).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(str)) {
            return new Date(str + 'T00:00:00');
        }
        return new Date(str);
    }

    function getTodayDateString() { return new Date().toLocaleDateString('en-CA', { timeZone: timezone }); }
    function getFirstDayOfMonthString() { const todayStr = getTodayDateString(); const dateObj = new Date(todayStr + 'T00:00:00'); dateObj.setDate(1); return dateObj.toLocaleDateString('en-CA', { timeZone: timezone }); }
    function getLastDayOfMonthString() { const todayStr = getTodayDateString(); const dateObj = new Date(todayStr + 'T00:00:00'); dateObj.setMonth(dateObj.getMonth() + 1); dateObj.setDate(0); return dateObj.toLocaleDateString('en-CA', { timeZone: timezone }); }

    document.getElementById('start_date').value = getFirstDayOfMonthString();
    document.getElementById('end_date').value = getLastDayOfMonthString();
    if (document.getElementById('start_date_mobile')) document.getElementById('start_date_mobile').value = getFirstDayOfMonthString();
    if (document.getElementById('end_date_mobile')) document.getElementById('end_date_mobile').value = getLastDayOfMonthString();

    function formatDateDisplay(dateString) { const date = parseSafeDate(dateString); const day = String(date.getDate()).padStart(2, '0'); const month = String(date.getMonth() + 1).padStart(2, '0'); const year = date.getFullYear(); return `${day}/${month}/${year}`; }
    function formatDateDisplayIndo(dateString) { const date = parseSafeDate(dateString); const day = date.getDate(); const month = date.toLocaleDateString('id-ID', { month: 'long' }); const year = date.getFullYear(); return `${day} ${month} ${year}`; }
    function getDayName(dateString) { const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']; const date = parseSafeDate(dateString); return days[date.getDay()]; }
    function formatTime(timeString) { if (!timeString) return '-'; const date = new Date(timeString); return date.toLocaleTimeString('id-ID', { timeZone: timezone, hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':'); }
    function truncateText(text, maxLength = 30) { if (!text || text === '-') return text; if (text.length <= maxLength) return text; return text.substring(0, maxLength) + '...'; }
    function escapeHtml(text) { if (!text) return text; const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }
    function isAutoClosed(item) { if (!item.absen_keluar) return false; const foto = item.absen_keluar.foto || ''; const descKeluar = item.absen_keluar.desc || ''; const descHarian = item.desc || ''; return (foto === 'auto_closed_atasan.jpg' || descKeluar === 'Belum absen pulang' || descHarian.toLowerCase().includes('otomatis')); }

    function parseTimeOffItem(item) {
        const rawDesc = String(item.desc || '').trim();
        const match = rawDesc.match(/^\[Time Off:\s*([^\]]+)\](.*)$/i);
        if (!match || item.absen_masuk?.time_attendance) {
            return { isTimeOff: false, label: null, reason: null, formatted: null };
        }
        const label = match[1].trim();
        const reason = String(match[2] || '').replace(/^[\s\-–—]+/, '').trim();
        const formatted = reason ? `${label} - ${reason}` : label;
        return { isTimeOff: true, label, reason, formatted };
    }

    async function loadHistory(page = 1) {
        const isMobile = window.innerWidth < 768;
        const startDate = isMobile ? document.getElementById('start_date_mobile').value : document.getElementById('start_date').value;
        const endDate = isMobile ? document.getElementById('end_date_mobile').value : document.getElementById('end_date').value;
        if (!startDate || !endDate) return;

        currentPage = page;
        const desktopBody = document.getElementById('historyTableDesktop');
        const mobileContainer = document.getElementById('mobileCardContainer');

        if (desktopBody) desktopBody.innerHTML = `<tr><td colspan="10" class="text-center py-12"><div class="flex flex-col items-center gap-2 text-emerald-600"><span class="material-symbols-outlined text-4xl animate-spin">progress_activity</span><p class="text-sm font-medium text-slate-500">Memuat data...</p></div></td></tr>`;
        if (mobileContainer) mobileContainer.innerHTML = `<div class="text-center py-10 bg-white rounded-2xl border border-slate-200/80"><div class="flex flex-col items-center gap-2 text-emerald-600"><span class="material-symbols-outlined text-4xl animate-spin">progress_activity</span><p class="text-sm font-medium text-slate-500">Memuat data...</p></div></div>`;

        try {
            const response = await fetch(`{{ route("shared.absensi.history") }}?page=${page}&start_date=${startDate}&end_date=${endDate}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();
            perPage = result.per_page || 10;

            if (result.data && result.data.length > 0) {
                renderTableDesktop(result.data);
                renderCardsMobile(result.data);
                renderPagination(result);
            } else {
                const emptyHtml = `<tr><td colspan="10" class="text-center py-14"><div class="flex flex-col items-center justify-center max-w-sm mx-auto space-y-2"><div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100"><span class="material-symbols-outlined text-2xl">history</span></div><p class="text-sm font-bold text-slate-600">Tidak ada data absensi</p><p class="text-xs text-slate-400">Belum ada catatan absensi pada rentang tanggal yang dipilih.</p></div></td></tr>`;
                if (desktopBody) desktopBody.innerHTML = emptyHtml;
                if (mobileContainer) mobileContainer.innerHTML = `<div class="text-center py-10 bg-white rounded-2xl border border-slate-200/80 shadow-2xs"><div class="flex flex-col items-center gap-2 space-y-1"><div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100"><span class="material-symbols-outlined text-2xl">history</span></div><p class="text-sm font-bold text-slate-600">Tidak ada data absensi</p><p class="text-xs text-slate-400">Coba ubah rentang tanggal filter.</p></div></div>`;
                document.getElementById('totalRecordDesktop').innerText = '0 records';
                if (document.getElementById('paginationInfoDesktop')) document.getElementById('paginationInfoDesktop').innerText = '';
                if (document.getElementById('paginationButtonsDesktop')) document.getElementById('paginationButtonsDesktop').innerHTML = '';
                if (document.getElementById('paginationInfoMobile')) document.getElementById('paginationInfoMobile').innerText = '0 data';
                if (document.getElementById('paginationButtonsMobile')) document.getElementById('paginationButtonsMobile').innerHTML = '';
            }
        } catch (error) {
            console.error('Error loading history:', error);
            const errorHtml = `<tr><td colspan="10" class="text-center py-12"><div class="flex flex-col items-center gap-2 text-rose-500"><span class="material-symbols-outlined text-4xl">error</span><p class="text-sm font-semibold">Gagal memuat data</p></div></td></tr>`;
            if (desktopBody) desktopBody.innerHTML = errorHtml;
            if (mobileContainer) mobileContainer.innerHTML = `<div class="text-center py-10 bg-white rounded-2xl border border-rose-200"><div class="flex flex-col items-center gap-2 text-rose-500"><span class="material-symbols-outlined text-4xl">error</span><p class="text-sm font-semibold">Gagal memuat data</p></div></div>`;
        }
    }

    function renderTableDesktop(data) {
        const tbody = document.getElementById('historyTableDesktop');
        tbody.innerHTML = '';
        const todayStr = getTodayDateString();

        data.forEach((item, index) => {
            const row = tbody.insertRow();
            const timeOff = parseTimeOffItem(item);
            row.className = `${timeOff.isTimeOff ? 'bg-indigo-50/45 hover:bg-indigo-50/80' : 'hover:bg-emerald-50/35'} transition-colors table-row`;
            row.style.animationDelay = `${index * 0.03}s`;

            const no = (currentPage - 1) * perPage + index + 1;
            const tanggal = item.tanggal;
            const dayName = getDayName(tanggal);
            const auto = isAutoClosed(item);

            let jamMasuk = item.absen_masuk
                ? formatTime(item.absen_masuk.time_attendance)
                : (timeOff.isTimeOff ? '--:--' : 'Belum absen masuk');

            let fullKeteranganMasuk = timeOff.isTimeOff
                ? timeOff.formatted
                : (item.absen_masuk?.desc || 'Tidak ada keterangan');
            let keteranganMasuk = truncateText(fullKeteranganMasuk, 28);

            let jamKeluar = item.absen_keluar
                ? (auto ? 'Belum absen pulang' : formatTime(item.absen_keluar.time_attendance))
                : (timeOff.isTimeOff ? '--:--' : 'Belum absen pulang');

            let fullKeteranganKeluar = timeOff.isTimeOff
                ? '-'
                : (item.absen_keluar?.desc || 'Tidak ada keterangan');
            if (!timeOff.isTimeOff && auto) fullKeteranganKeluar = 'Tidak absen pulang';
            let keteranganKeluar = truncateText(fullKeteranganKeluar, 25);

            let durasi = item.durasi_kerja_teks || (timeOff.isTimeOff ? '-' : 'Belum Selesai');
            if (!timeOff.isTimeOff && auto) durasi = 'Tidak tersedia';

            const isToday = (tanggal === todayStr);
            const hasManualKeluar = item.absen_keluar && !auto;

            let status, statusColor;
            if (timeOff.isTimeOff) {
                status = timeOff.label;
                statusColor = 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-2xs';
            } else if (hasManualKeluar) {
                status = 'Selesai';
                statusColor = 'bg-emerald-100 text-emerald-800 border border-emerald-200/70';
            } else {
                status = isToday ? 'Sedang Bekerja' : 'Selesai';
                statusColor = isToday
                    ? 'bg-amber-100 text-amber-800 border border-amber-200/70'
                    : 'bg-emerald-100 text-emerald-800 border border-emerald-200/70';
            }

            const showTooltipMasuk = fullKeteranganMasuk && fullKeteranganMasuk !== 'Tidak ada keterangan';
            const showTooltipKeluar = fullKeteranganKeluar && fullKeteranganKeluar !== 'Tidak ada keterangan' && fullKeteranganKeluar !== 'Tidak absen pulang' && fullKeteranganKeluar !== '-';
            const masukTooltip = showTooltipMasuk ? `data-tooltip="${escapeHtml(fullKeteranganMasuk)}"` : '';
            const keluarTooltip = showTooltipKeluar ? `data-tooltip="${escapeHtml(fullKeteranganKeluar)}"` : '';

            let masukColor = item.absen_masuk
                ? 'text-emerald-700'
                : (timeOff.isTimeOff ? 'text-indigo-700' : 'text-slate-400');
            let keluarColor = (item.absen_keluar && !auto)
                ? 'text-emerald-700'
                : (timeOff.isTimeOff ? 'text-indigo-700' : 'text-slate-400');

            let statusTerlambat = '';
            if (!timeOff.isTimeOff) {
                if (item.status_terlambat_boolean && item.absen_masuk) {
                    statusTerlambat = `<span class="block text-[10px] text-rose-600 font-bold mt-1">${item.status_terlambat_teks}</span>`;
                } else if (item.absen_masuk) {
                    statusTerlambat = `<span class="block text-[10px] text-emerald-600 font-bold mt-1">Tepat Waktu</span>`;
                }
            }

            let statusPulangCepat = '';
            if (!timeOff.isTimeOff && item.status_pulang_cepat_boolean && item.absen_keluar && !auto) {
                statusPulangCepat = `<span class="block text-[10px] text-amber-600 font-bold mt-1">${item.status_pulang_cepat_teks}</span>`;
            }

            const actionCell = timeOff.isTimeOff
                ? `<span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-100/80 text-indigo-700 border border-indigo-200/70" title="${escapeHtml(timeOff.formatted)}"><span class="material-symbols-outlined text-[18px]">event_available</span></span>`
                : `<button onclick="showDetail(${item.id})" class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/70 transition-all duration-300 hover:scale-105 cursor-pointer" title="Lihat Detail"><span class="material-symbols-outlined text-[18px]">visibility</span></button>`;

            row.innerHTML = `
            <td class="px-4 py-3.5 text-xs font-semibold text-slate-400">${no}</td>
            <td class="px-4 py-3.5 text-xs font-extrabold text-slate-800 whitespace-nowrap">${formatDateDisplay(tanggal)}</td>
            <td class="px-4 py-3.5 text-xs font-medium text-slate-500 whitespace-nowrap">${dayName}</td>
            <td class="px-4 py-3.5 text-xs ${masukColor} font-bold whitespace-nowrap">${jamMasuk}${statusTerlambat}</td>
            <td class="px-4 py-3.5 text-xs ${keluarColor} font-bold whitespace-nowrap">${jamKeluar}${statusPulangCepat}</td>
            <td class="px-4 py-3.5 text-xs font-semibold ${durasi === 'Tidak tersedia' || durasi === '-' ? 'text-slate-400' : 'text-slate-700'} whitespace-nowrap">${durasi}</td>
            <td class="px-4 py-3.5 text-xs ${timeOff.isTimeOff ? 'text-indigo-900 font-semibold' : 'text-slate-600'} max-w-[170px]"><span class="${showTooltipMasuk ? 'tooltip cursor-help' : ''}" ${masukTooltip}>${escapeHtml(keteranganMasuk)}</span></td>
            <td class="px-4 py-3.5 text-xs text-slate-600 max-w-[150px]"><span class="${showTooltipKeluar ? 'tooltip cursor-help' : ''}" ${keluarTooltip}>${escapeHtml(keteranganKeluar)}</span></td>
            <td class="px-4 py-3.5 whitespace-nowrap"><span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold ${statusColor}">${escapeHtml(status)}</span></td>
            <td class="px-4 py-3.5 whitespace-nowrap">${actionCell}</td>`;
        });
        document.getElementById('totalRecordDesktop').innerText = totalRecords + ' records';
    }

    function renderCardsMobile(data) {
        const container = document.getElementById('mobileCardContainer');
        container.innerHTML = '';

        data.forEach((item, index) => {
            const tanggal = item.tanggal;
            const timeOff = parseTimeOffItem(item);
            const auto = isAutoClosed(item);

            let jamMasuk = item.absen_masuk
                ? formatTime(item.absen_masuk.time_attendance)
                : (timeOff.isTimeOff ? '--:--' : '-');
            let jamKeluar = item.absen_keluar
                ? (auto ? '-' : formatTime(item.absen_keluar.time_attendance))
                : (timeOff.isTimeOff ? '--:--' : '-');
            let durasi = item.durasi_kerja_teks || '-';
            if (!timeOff.isTimeOff && auto) durasi = '-';

            let masukColor = item.absen_masuk
                ? 'text-emerald-700'
                : (timeOff.isTimeOff ? 'text-indigo-700' : 'text-slate-400');
            let keluarColor = (item.absen_keluar && !auto)
                ? 'text-slate-800'
                : (timeOff.isTimeOff ? 'text-indigo-700' : 'text-slate-400');

            let statusTerlambatMobile = '';
            if (!timeOff.isTimeOff) {
                if (item.status_terlambat_boolean && item.absen_masuk) {
                    statusTerlambatMobile = `<div class="text-[9px] text-rose-600 font-bold mt-0.5 leading-tight">${item.status_terlambat_teks}</div>`;
                } else if (item.absen_masuk) {
                    statusTerlambatMobile = `<div class="text-[9px] text-emerald-600 font-bold mt-0.5">Tepat Waktu</div>`;
                }
            }

            let statusPulangCepatMobile = '';
            if (!timeOff.isTimeOff && item.status_pulang_cepat_boolean && item.absen_keluar && !auto) {
                statusPulangCepatMobile = `<div class="text-[9px] text-amber-600 font-bold mt-0.5 leading-tight">${item.status_pulang_cepat_teks}</div>`;
            }

            const card = document.createElement('div');
            card.className = `${timeOff.isTimeOff ? 'bg-gradient-to-r from-indigo-50/90 via-white to-violet-50/70 border-indigo-200/90' : 'bg-white border-emerald-100/90'} rounded-2xl shadow-sm border p-4 mb-3 card-hover transform transition-all duration-500 opacity-0 translate-y-4 relative overflow-hidden`;
            card.style.animation = `slideInRight 0.4s ease-out ${0.1 + (index * 0.05)}s forwards`;

            const stripeClass = timeOff.isTimeOff
                ? 'from-indigo-600 to-violet-600'
                : 'from-[#0F6A3A] to-emerald-500';

            const rightBadgeOrButton = timeOff.isTimeOff
                ? `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-gradient-to-r from-indigo-600 to-violet-600 text-white text-[10px] font-extrabold shadow-2xs">${escapeHtml(timeOff.label)}</span>`
                : `<button onclick="showDetail(${item.id})" class="inline-flex items-center gap-0.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 text-xs font-bold hover:bg-emerald-100 transition-colors">
                    <span>Detail</span>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                </button>`;

            const timeOffFooter = timeOff.isTimeOff
                ? `<div class="mt-2.5 pl-2 text-[11px] text-indigo-900 font-medium truncate"><span class="font-bold text-indigo-700">Keterangan:</span> ${escapeHtml(timeOff.formatted)}</div>`
                : '';

            card.innerHTML = `
            <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b ${stripeClass} rounded-l-2xl"></div>
            <div class="flex justify-between items-center mb-3.5 pl-2 gap-2">
                <span class="text-sm font-extrabold text-slate-800">${formatDateDisplayIndo(tanggal)}</span>
                ${rightBadgeOrButton}
            </div>
            <div class="grid grid-cols-3 gap-2 pl-2 bg-slate-50/80 rounded-xl p-2.5 border border-slate-100">
                <div><div class="text-[10px] font-bold text-slate-400 mb-1">Check In</div><div class="text-[13px] font-extrabold ${masukColor}">${jamMasuk}</div>${statusTerlambatMobile}</div>
                <div><div class="text-[10px] font-bold text-slate-400 mb-1">Check Out</div><div class="text-[13px] font-extrabold ${keluarColor}">${jamKeluar}</div>${statusPulangCepatMobile}</div>
                <div><div class="text-[10px] font-bold text-slate-400 mb-1">Jam kerja</div><div class="text-[13px] font-extrabold ${durasi === '-' ? 'text-slate-400' : 'text-slate-800'}">${durasi}</div></div>
            </div>
            ${timeOffFooter}`;
            container.appendChild(card);
        });
    }

    function renderPagination(result) {
        totalPages = result.last_page; totalRecords = result.total; perPage = result.per_page || 10;
        const paginationInfoDesktop = document.getElementById('paginationInfoDesktop');
        const paginationButtonsDesktop = document.getElementById('paginationButtonsDesktop');
        const paginationInfoMobile = document.getElementById('paginationInfoMobile');
        const paginationButtonsMobile = document.getElementById('paginationButtonsMobile');
        const from = (result.current_page - 1) * result.per_page + 1;
        const to = Math.min(result.current_page * result.per_page, result.total);
        if (paginationInfoDesktop) paginationInfoDesktop.innerText = `Menampilkan ${from} - ${to} dari ${result.total} data`;
        if (paginationInfoMobile) paginationInfoMobile.innerText = `${from}-${to} dari ${result.total}`;
        if (paginationButtonsDesktop) paginationButtonsDesktop.innerHTML = generatePaginationButtons(result, false);
        if (paginationButtonsMobile) paginationButtonsMobile.innerHTML = generatePaginationButtons(result, true);
    }

    function generatePaginationButtons(result, isMobile = false) {
        let html = '';
        if (isMobile) {
            if (result.current_page > 1) html += `<button onclick="loadHistory(${result.current_page - 1})">‹</button>`;
            html += `<span class="current-page">${result.current_page}</span>`;
            if (result.current_page < result.last_page) html += `<button onclick="loadHistory(${result.current_page + 1})">›</button>`;
            return html;
        }
        if (result.current_page > 1) html += `<button onclick="loadHistory(${result.current_page - 1})" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-bold bg-white text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 transition-colors cursor-pointer">← Prev</button>`;
        const maxButtons = 3;
        let startPage = Math.max(1, result.current_page - Math.floor(maxButtons / 2));
        let endPage = Math.min(result.last_page, startPage + maxButtons - 1);
        if (endPage - startPage < maxButtons - 1) startPage = Math.max(1, endPage - maxButtons + 1);
        if (startPage > 1) { html += `<button onclick="loadHistory(1)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-bold bg-white text-slate-700 hover:bg-emerald-50 transition-colors cursor-pointer">1</button>`; if (startPage > 2) html += `<span class="px-2 text-slate-400">…</span>`; }
        for (let i = startPage; i <= endPage; i++) { const active = i === result.current_page ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white border-0 shadow-xs font-extrabold' : 'bg-white border border-slate-200 text-slate-700 hover:bg-emerald-50 font-semibold'; html += `<button onclick="loadHistory(${i})" class="px-3 py-1.5 rounded-lg text-xs transition-colors cursor-pointer ${active}">${i}</button>`; }
        if (endPage < result.last_page) { if (endPage < result.last_page - 1) html += `<span class="px-2 text-slate-400">…</span>`; html += `<button onclick="loadHistory(${result.last_page})" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-bold bg-white text-slate-700 hover:bg-emerald-50 transition-colors cursor-pointer">${result.last_page}</button>`; }
        if (result.current_page < result.last_page) html += `<button onclick="loadHistory(${result.current_page + 1})" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-bold bg-white text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 transition-colors cursor-pointer">Next →</button>`;
        return html;
    }

    async function showDetail(id) {
        const modal = document.getElementById('detailModal');
        const detailContent = document.getElementById('detailContent');
        modal.style.display = 'flex';
        detailContent.innerHTML = '<div class="text-center py-4"><span class="material-symbols-outlined animate-spin text-emerald-600">progress_activity</span><p class="text-sm text-slate-500 mt-2">Loading...</p></div>';
        try {
            const response = await fetch(`/absensi/detail/${id}`);
            const text = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(text, 'text/html');
            const content = doc.querySelector('.modal-content') || doc.querySelector('main');
            if (content) {
                detailContent.innerHTML = content.innerHTML;
                detailContent.querySelectorAll('*').forEach((el, idx) => {
                    el.style.animation = `fade-in 0.3s ease-out ${idx * 0.02}s forwards`; el.style.opacity = '0';
                });
            } else { detailContent.innerHTML = text; }
        } catch (error) { detailContent.innerHTML = '<div class="text-center py-4 text-rose-500 font-semibold">Gagal memuat detail</div>'; }
    }

    function closeDetailModal() { document.getElementById('detailModal').style.display = 'none'; }

    (function () {
        function startStaggeredAnimation() {
            document.querySelectorAll('.animate-item').forEach((item, index) => {
                const existingDelay = item.style.transitionDelay;
                if (!existingDelay || existingDelay === '0s') { item.style.transitionDelay = `${index === 0 ? 0.05 : (index * 0.1)}s`; }
                setTimeout(() => { item.classList.remove('translate-y-8', 'opacity-0'); item.classList.add('translate-y-0', 'opacity-100'); }, 50);
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startStaggeredAnimation); else startStaggeredAnimation();
    })();

    document.getElementById('filterBtn').addEventListener('click', () => loadHistory(1));
    document.getElementById('resetBtn').addEventListener('click', () => { document.getElementById('start_date').value = getFirstDayOfMonthString(); document.getElementById('end_date').value = getLastDayOfMonthString(); loadHistory(1); });
    if (document.getElementById('filterBtnMobile')) { document.getElementById('filterBtnMobile').addEventListener('click', () => loadHistory(1)); document.getElementById('resetBtnMobile').addEventListener('click', () => { document.getElementById('start_date_mobile').value = getFirstDayOfMonthString(); document.getElementById('end_date_mobile').value = getLastDayOfMonthString(); loadHistory(1); }); }
    document.getElementById('detailModal').addEventListener('click', function (e) { if (e.target === this) closeDetailModal(); });
    loadHistory(1);
</script>
@endpush
@endsection
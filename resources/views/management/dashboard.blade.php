@extends('layouts.app')

@section('title', 'Dashboard Management & Executive')

@php
$routePrefix = 'management.';
$materialIcon = [
'bell-alert' => 'notifications_active',
'users' => 'group',
'users-cog' => 'supervisor_account',
'calendar-days' => 'calendar_month',
'building-office' => 'corporate_fare',
'clock' => 'schedule',
'check-circle' => 'check_circle',
'x-circle' => 'cancel',
'business_center' => 'business_center',
];
$analyticsJson = json_encode($chartDataResult ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$authDashUser = auth()->user();
$canDashRequests = $authDashUser ? $authDashUser->hasPermission('requests') : true;
$activeScopeBadge = $ownerLabel ?? ($scopeLabel ?? 'Owner');
@endphp

@section('content')
<div id="dashboard-root" data-analytics="{{ $analyticsJson }}" class="space-y-6 max-w-[1600px] mx-auto animate-fade-in">

    {{-- HEADER & SWITCH TAMPILAN --}}
    <div
        class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-4 md:p-5 rounded-2xl border border-slate-200/60 shadow-sm">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-xl md:text-2xl font-black text-slate-800 tracking-tight">Dashboard Management</h1>
                <span
                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    {{ $activeScopeBadge }}
                </span>
            </div>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">
                Hari ini: <span class="font-semibold text-slate-700">{{ $tanggal }}</span> pukul <span
                    class="font-semibold text-blue-600" id="live-clock">{{ $jam }}</span>
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full xl:w-auto">
            {{-- PINTASAN APPROVAL OWNER --}}
            @if($canDashRequests)
            <div class="flex items-center gap-2 flex-wrap">
                @if(\Illuminate\Support\Facades\Route::has('management.time-off-approval.index'))
                <a href="{{ route('management.time-off-approval.index') }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">event_available</span>
                    <span>Time Off ({{ $pendingTimeOff ?? 0 }})</span>
                </a>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('management.overtime-approval.index'))
                <a href="{{ route('management.overtime-approval.index') }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">timer</span>
                    <span>Lembur ({{ $pendingOvertime ?? 0 }})</span>
                </a>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('management.finance-approval.index'))
                <a href="{{ route('management.finance-approval.index') }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">paid</span>
                    <span>Rembes/Kasbon ({{ $pendingFinance ?? 0 }})</span>
                </a>
                @endif
            </div>
            @endif

            {{-- TOMBOL SWITCH TAMPILAN --}}
            <div
                class="flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80 shrink-0 justify-center flex-wrap">
                <button type="button" onclick="switchDashboardView('all')" id="btn-view-all"
                    class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">dashboard</span>
                    <span>Semua</span>
                </button>
                <button type="button" onclick="switchDashboardView('stats')" id="btn-view-stats"
                    class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">grid_view</span>
                    <span>Ringkasan</span>
                </button>
                <button type="button" onclick="switchDashboardView('chart')" id="btn-view-chart"
                    class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">show_chart</span>
                    <span>Grafik</span>
                </button>
                <button type="button" onclick="switchDashboardView('table')" id="btn-view-table"
                    class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">table_chart</span>
                    <span>Tabel</span>
                </button>
            </div>
        </div>
    </div>

    {{-- STATS CARDS RINGKAS --}}
    <div id="section-stats" style="display: none;"
        class="grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 transition-all duration-300">
        @foreach($stats as $stat)
        <div
            class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/60 flex flex-col justify-between hover:shadow-md hover:border-slate-300 transition-all duration-300">
            <div class="flex justify-between items-start mb-3 gap-2">
                <div class="space-y-1 min-w-0 flex-1">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block truncate">{{
                        $stat->label }}</span>
                    <h3 class="text-base md:text-lg font-black text-slate-800 tracking-tight truncate">{{ $stat->value
                        }}</h3>
                </div>

                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-sm
                    {{ $stat->color === 'success' ? 'bg-emerald-50 text-emerald-600' : '' }}
                    {{ $stat->color === 'warning' ? 'bg-amber-50 text-amber-600' : '' }}
                    {{ $stat->color === 'danger' ? 'bg-rose-50 text-rose-600' : '' }}
                    {{ $stat->color === 'primary' ? 'bg-blue-50 text-blue-600' : '' }}
                    {{ $stat->color === 'info' ? 'bg-cyan-50 text-cyan-600' : '' }}">
                    <span class="material-symbols-outlined text-xl font-medium">
                        {{ $materialIcon[$stat->icon] ?? 'analytics' }}
                    </span>
                </div>
            </div>

            <div class="pt-2.5 border-t border-slate-100">
                <span class="text-xs text-slate-500 block truncate">{{ $stat->description }}</span>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ============================================================== --}}
    {{-- SECTION ANALYTICS & MULTI-GRAFIK PROFESIONAL --}}
    {{-- ============================================================== --}}
    <div id="section-chart" class="space-y-5 transition-all duration-300">

        {{-- FILTER BAR GLOBAL UNTUK SELURUH GRAFIK --}}
        <div class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-slate-200/60">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                        <h3 class="font-black text-base md:text-lg text-slate-800">Analitik &amp; Visualisasi Performa
                            SDM</h3>
                    </div>
                    <p class="text-slate-500 text-xs mt-0.5">
                        Scope aktif: <strong class="text-slate-700">{{ $activeScopeBadge }}</strong>. Data izin &amp;
                        lembur dihitung setelah <strong class="text-slate-700">di-ACC (approved)</strong>.
                    </p>
                </div>

                {{-- TAB KATEGORI --}}
                <div class="flex bg-slate-100 p-1 rounded-xl border border-slate-200/70 self-start lg:self-auto flex-wrap"
                    id="chartFilterTabs">
                    <button type="button" data-filter="attendance" onclick="changeChartFilter('attendance')"
                        class="chart-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 bg-white text-blue-600 shadow-sm">
                        <span class="material-symbols-outlined text-sm">fact_check</span>
                        Kehadiran
                    </button>
                    <button type="button" data-filter="terlambat" onclick="changeChartFilter('terlambat')"
                        class="chart-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-slate-500 hover:text-slate-700">
                        <span class="material-symbols-outlined text-sm">schedule</span>
                        Terlambat
                    </button>
                    <button type="button" data-filter="pulang_cepat" onclick="changeChartFilter('pulang_cepat')"
                        class="chart-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-slate-500 hover:text-slate-700">
                        <span class="material-symbols-outlined text-sm">directions_walk</span>
                        Pulang Cepat
                    </button>
                    <button type="button" data-filter="izin" onclick="changeChartFilter('izin')"
                        class="chart-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-slate-500 hover:text-slate-700">
                        <span class="material-symbols-outlined text-sm">assignment_late</span>
                        Izin &amp; Cuti
                    </button>
                    <button type="button" data-filter="lembur" onclick="changeChartFilter('lembur')"
                        class="chart-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-slate-500 hover:text-slate-700">
                        <span class="material-symbols-outlined text-sm">timer</span>
                        Lembur
                    </button>
                </div>
            </div>

            {{-- KONTROL RENTANG TANGGAL & DIVISI GRAFIK --}}
            <div
                class="bg-slate-50 rounded-xl p-3.5 border border-slate-200/60 flex flex-wrap gap-3 items-end justify-between">
                <div class="flex flex-wrap gap-3 items-end">
                    <div class="flex flex-col gap-1">
                        <label for="startDate"
                            class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Dari Tanggal</label>
                        <input type="date" id="startDate" name="start_date" value="{{ $startDate ?? '' }}"
                            class="px-3 py-1.5 text-xs md:text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="endDate"
                            class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Sampai Tanggal</label>
                        <input type="date" id="endDate" name="end_date" value="{{ $endDate ?? '' }}"
                            class="px-3 py-1.5 text-xs md:text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
                    </div>

                    <div class="flex flex-col gap-1 min-w-[165px]">
                        <label for="divisionFilter"
                            class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Divisi</label>
                        <select id="divisionFilter" name="division_id" onchange="updateChartWithDateRange()"
                            class="px-3 py-1.5 text-xs md:text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700 font-medium">
                            <option value="">Semua Divisi ({{ $activeScopeBadge }})</option>
                            @foreach(($divisions ?? []) as $div)
                            <option value="{{ $div->id }}" {{ (request('division_id')==$div->id) ? 'selected' : '' }}>
                                {{ $div->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="button" onclick="updateChartWithDateRange()"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs md:text-sm font-bold transition flex items-center gap-1.5 shadow-sm">
                            <span class="material-symbols-outlined text-base">search</span>
                            <span>Tampilkan</span>
                        </button>
                        <button type="button" onclick="resetDateFilter()"
                            class="px-4 py-2 bg-slate-500 hover:bg-slate-600 text-white rounded-lg text-xs md:text-sm font-bold transition flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base">refresh</span>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                {{-- KPI RINGKAS PERIODE TERPILIH --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 w-full xl:w-auto">
                    <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase">Tingkat Hadir</span>
                        <span id="kpi-attendance-rate" class="text-sm font-black text-blue-600">0%</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase">Tepat Waktu</span>
                        <span id="kpi-ontime-rate" class="text-sm font-black text-emerald-600">0%</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase">Terlambat</span>
                        <span id="kpi-total-late" class="text-sm font-black text-rose-600">0x</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase">Pulang Cepat</span>
                        <span id="kpi-early-leave" class="text-sm font-black text-orange-600">0x</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80 col-span-2 sm:col-span-1">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase">Izin / Lembur (ACC)</span>
                        <span id="kpi-izin-lembur" class="text-sm font-black text-amber-600">0 / 0</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- BARIS GRAFIK 1: TREN UTAMA (8 KOLOM) + KOMPOSISI STATUS DOUGHNUT (4 KOLOM) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div
                class="lg:col-span-8 bg-white rounded-2xl p-5 shadow-sm border border-slate-200/60 flex flex-col justify-between">
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                        <div>
                            <h4 class="font-bold text-sm md:text-base text-slate-800" id="chartTitle">
                                Perbandingan Tren Tepat Waktu, Terlambat &amp; Pulang Cepat
                            </h4>
                            <p class="text-slate-500 text-xs" id="chartSubtitle">
                                Grafik garis komparasi kedisiplinan harian sesuai scope aktif
                            </p>
                        </div>
                        <span id="badge-main-period"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-100 self-start">
                            7 Hari Terakhir
                        </span>
                    </div>

                    <div class="h-64 md:h-72 relative">
                        <canvas id="attendanceChart" class="w-full h-full"></canvas>
                    </div>
                </div>

                <div class="mt-4 bg-slate-50 border border-slate-200/70 rounded-xl p-3.5 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-blue-600 text-lg shrink-0 mt-0.5">insights</span>
                    <div class="text-xs text-slate-600 leading-relaxed" id="insight-main-chart">
                        Memuat analisis tren kehadiran harian...
                    </div>
                </div>
            </div>

            <div
                class="lg:col-span-4 bg-white rounded-2xl p-5 shadow-sm border border-slate-200/60 flex flex-col justify-between">
                <div>
                    <div class="mb-3">
                        <h4 class="font-bold text-sm md:text-base text-slate-800">Komposisi Kedisiplinan</h4>
                        <p class="text-slate-500 text-xs">Proporsi Tepat Waktu, Terlambat, Pulang Cepat, Izin &amp;
                            Lembur</p>
                    </div>

                    <div class="h-52 relative flex items-center justify-center">
                        <canvas id="compositionChart"></canvas>
                    </div>

                    <div class="grid grid-cols-2 gap-2 mt-3 text-[11px]">
                        <div
                            class="flex items-center justify-between bg-emerald-50/70 px-2.5 py-1.5 rounded-lg border border-emerald-100">
                            <span class="font-semibold text-emerald-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>Tepat Waktu
                            </span>
                            <strong id="legend-ontime" class="text-emerald-700">0</strong>
                        </div>
                        <div
                            class="flex items-center justify-between bg-rose-50/70 px-2.5 py-1.5 rounded-lg border border-rose-100">
                            <span class="font-semibold text-rose-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>Terlambat
                            </span>
                            <strong id="legend-late" class="text-rose-700">0</strong>
                        </div>
                        <div
                            class="flex items-center justify-between bg-orange-50/70 px-2.5 py-1.5 rounded-lg border border-orange-100">
                            <span class="font-semibold text-orange-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-orange-500"></span>Pulang Cepat
                            </span>
                            <strong id="legend-early" class="text-orange-700">0</strong>
                        </div>
                        <div
                            class="flex items-center justify-between bg-amber-50/70 px-2.5 py-1.5 rounded-lg border border-amber-100">
                            <span class="font-semibold text-amber-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>Izin / Cuti
                            </span>
                            <strong id="legend-izin" class="text-amber-700">0</strong>
                        </div>
                        <div
                            class="flex items-center justify-between bg-purple-50/70 px-2.5 py-1.5 rounded-lg border border-purple-100 col-span-2">
                            <span class="font-semibold text-purple-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-purple-500"></span>Lembur (ACC)
                            </span>
                            <strong id="legend-lembur" class="text-purple-700">0</strong>
                        </div>
                    </div>
                </div>

                <div class="mt-4 bg-emerald-50/60 border border-emerald-200/70 rounded-xl p-3 flex items-start gap-2">
                    <span class="material-symbols-outlined text-emerald-600 text-base shrink-0 mt-0.5">pie_chart</span>
                    <p class="text-[11px] text-slate-700 leading-relaxed" id="insight-composition-chart">
                        Memuat analisis komposisi kehadiran...
                    </p>
                </div>
            </div>
        </div>

        {{-- BARIS GRAFIK 2: IZIN VS LEMBUR (6 KOLOM) + PERFORMA PER CABANG (6 KOLOM) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div
                class="lg:col-span-6 bg-white rounded-2xl p-5 shadow-sm border border-slate-200/60 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div>
                            <h4 class="font-bold text-sm md:text-base text-slate-800">Perbandingan Pengajuan Izin &amp;
                                Lembur (ACC)</h4>
                            <p class="text-slate-500 text-xs">Frekuensi harian izin/cuti &amp; lembur yang sudah
                                disetujui</p>
                        </div>
                        <span
                            class="material-symbols-outlined text-amber-500 bg-amber-50 p-2 rounded-xl text-lg">compare_arrows</span>
                    </div>

                    <div class="h-56 relative">
                        <canvas id="izinLemburChart"></canvas>
                    </div>
                </div>

                <div class="mt-4 bg-amber-50/50 border border-amber-200/70 rounded-xl p-3.5 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-amber-600 text-lg shrink-0 mt-0.5">info</span>
                    <p class="text-xs text-slate-600 leading-relaxed" id="insight-izin-lembur-chart">
                        Memuat analisis pengajuan izin dan lembur yang telah disetujui...
                    </p>
                </div>
            </div>

            <div
                class="lg:col-span-6 bg-white rounded-2xl p-5 shadow-sm border border-slate-200/60 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div>
                            <h4 class="font-bold text-sm md:text-base text-slate-800">Aktivitas Kehadiran per Cabang
                            </h4>
                            <p class="text-slate-500 text-xs">Distribusi total hadir, keterlambatan &amp; pulang cepat
                                per cabang</p>
                        </div>
                        <span
                            class="material-symbols-outlined text-indigo-600 bg-indigo-50 p-2 rounded-xl text-lg">apartment</span>
                    </div>

                    <div class="h-56 relative">
                        <canvas id="branchChart"></canvas>
                    </div>
                </div>

                <div class="mt-4 bg-indigo-50/50 border border-indigo-200/70 rounded-xl p-3.5 flex items-start gap-2.5">
                    <span
                        class="material-symbols-outlined text-indigo-600 text-lg shrink-0 mt-0.5">corporate_fare</span>
                    <p class="text-xs text-slate-600 leading-relaxed" id="insight-branch-chart">
                        Memuat analisis perbandingan antar cabang...
                    </p>
                </div>
            </div>
        </div>

        {{-- GRAFIK PER DIVISI --}}
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/60">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h4 id="divisionChartTitle"
                        class="font-bold text-sm md:text-base text-slate-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-blue-600 text-lg">groups</span>
                        Perbandingan Divisi — Kehadiran
                    </h4>
                    <p id="divisionChartSubtitle" class="text-slate-500 text-xs">
                        Divisi mana yang paling tinggi pada kategori terpilih (rentang tanggal &amp; filter aktif)
                    </p>
                </div>
                <span id="divisionChartBadge"
                    class="text-[11px] font-bold text-blue-700 bg-blue-50 border border-blue-100 px-2.5 py-1 rounded-lg self-start">
                    Per Divisi
                </span>
            </div>

            <div class="h-56 relative">
                <canvas id="divisionChart"></canvas>
            </div>
        </div>

        {{-- TABEL RINGKAS: PALING SERING TERLAMBAT --}}
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/60">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                <div>
                    <h4 class="font-bold text-sm md:text-base text-slate-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-rose-500 text-lg">leaderboard</span>
                        Rekap Paling Sering Terlambat
                    </h4>
                    <p class="text-slate-500 text-xs">Menampilkan nama, divisi, atasan, dan frekuensi terlambat pada
                        periode terpilih</p>
                </div>
                <span
                    class="text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-100 px-2.5 py-1 rounded-lg self-start">
                    Top 10 Terlambat
                </span>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                <table class="w-full text-left border-collapse min-w-[650px]">
                    <thead>
                        <tr
                            class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-2.5 px-3.5 w-12">#</th>
                            <th class="py-2.5 px-3.5">Nama &amp; NIP</th>
                            <th class="py-2.5 px-3.5">Divisi</th>
                            <th class="py-2.5 px-3.5">Atasan</th>
                            <th class="py-2.5 px-3.5 text-right">Frekuensi</th>
                        </tr>
                    </thead>
                    <tbody id="top-late-tbody" class="divide-y divide-slate-100 text-xs text-slate-700 bg-white">
                        <tr>
                            <td colspan="5" class="py-5 text-center text-slate-400 italic">
                                Belum ada data keterlambatan pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- RANKING LIST: IZIN / LEMBUR --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5" id="section-top">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60 p-5">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-orange-500">assignment_late</span>
                        <span>Paling Sering Izin / Cuti Disetujui <span id="top-izin-period"
                                class="text-orange-600 font-semibold">(Periode Filter)</span></span>
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-400 shrink-0">Data ACC</span>
                </div>
                <div id="top-izin-list" class="space-y-2.5">
                    @forelse($topIzin ?? [] as $index => $item)
                    <div
                        class="flex items-center justify-between p-3 bg-orange-50/60 rounded-xl border border-orange-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                class="w-6 h-6 rounded-full bg-orange-200 text-orange-800 text-xs font-bold flex items-center justify-center shrink-0">{{
                                $index + 1 }}</span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-slate-800 truncate">{{
                                    $item->employes?->user?->name ?? $item->employes?->name ?? 'Karyawan' }}</p>
                                <p class="text-[10px] text-slate-500 truncate">{{ $item->employes?->division?->name ??
                                    '-' }}</p>
                            </div>
                        </div>
                        <span
                            class="text-xs font-bold text-orange-700 bg-white px-2.5 py-1 rounded-lg shadow-xs border border-orange-100 shrink-0">{{
                            $item->total }} Kali</span>
                    </div>
                    @empty
                    <p class="text-xs text-slate-400 text-center py-6 italic">Belum ada data izin yang disetujui pada
                        periode ini.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60 p-5">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-purple-500">timer</span>
                        <span>Paling Sering Lembur Disetujui <span id="top-lembur-period"
                                class="text-purple-600 font-semibold">(Periode Filter)</span></span>
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-400 shrink-0">Data ACC</span>
                </div>
                <div id="top-lembur-list" class="space-y-2.5">
                    @forelse($topLembur ?? [] as $index => $item)
                    <div
                        class="flex items-center justify-between p-3 bg-purple-50/60 rounded-xl border border-purple-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                class="w-6 h-6 rounded-full bg-purple-200 text-purple-800 text-xs font-bold flex items-center justify-center shrink-0">{{
                                $index + 1 }}</span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-slate-800 truncate">{{
                                    $item->employes?->user?->name ?? $item->employes?->name ?? 'Karyawan' }}</p>
                                <p class="text-[10px] text-slate-500 truncate">{{ $item->employes?->division?->name ??
                                    '-' }}</p>
                            </div>
                        </div>
                        <span
                            class="text-xs font-bold text-purple-700 bg-white px-2.5 py-1 rounded-lg shadow-xs border border-purple-100 shrink-0">{{
                            $item->total }} Kali</span>
                    </div>
                    @empty
                    <p class="text-xs text-slate-400 text-center py-6 italic">Belum ada data lembur yang disetujui pada
                        periode ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- SECTION DATA TABLE LOGS --}}
    {{-- ============================================================== --}}
    <div id="section-table"
        class="bg-white rounded-2xl shadow-sm border border-slate-200/60 overflow-hidden transition-all duration-300">
        <div
            class="p-4 md:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-sm md:text-base font-bold text-slate-800">Log Rekap Absensi Terkini</h2>
                <p class="text-xs text-slate-400">Menampilkan log absensi sesuai scope aktif ({{ $activeScopeBadge }})
                </p>
            </div>

            <form method="GET" action="{{ route($routePrefix . 'dashboard') }}" class="w-full sm:w-64 relative">
                <span
                    class="material-symbols-outlined text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 text-lg">search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari NIP atau nama..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2 text-xs outline-none focus:border-blue-500 focus:bg-white transition-all text-slate-700">
            </form>
        </div>

        <div class="w-full overflow-x-auto scrollbar-hide">
            <table class="w-full text-left border-collapse min-w-[900px]">
                <thead>
                    <tr
                        class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Karyawan / Atasan</th>
                        <th class="py-3.5 px-4">Cabang, Divisi &amp; Shift</th>
                        <th class="py-3.5 px-4">Tanggal</th>
                        <th class="py-3.5 px-4">Absen Masuk</th>
                        <th class="py-3.5 px-4">Absen Keluar</th>
                        <th class="py-3.5 px-4 text-center">Durasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-600">
                    @forelse($absensis as $absen)
                    @php
                    $todayStr = now($timezone)->toDateString();
                    $isToday = ($absen->tanggal_absen == \Carbon\Carbon::parse($todayStr)->translatedFormat('d M Y'));
                    $hasKeluar = !in_array($absen->waktu_keluar, ['Belum absen keluar', '-', null]);
                    $isAutoClosed = in_array($absen->ket_keluar, ['Belum absen pulang', 'Tidak absen pulang'])
                    || str_contains(strtolower((string) $absen->ket_keluar), 'otomatis');

                    if ($hasKeluar && !$isAutoClosed) {
                    $durasiDisplay = ($absen->durasi_kerja && $absen->durasi_kerja !== 'Belum selesai' &&
                    $absen->durasi_kerja !== 'Belum absen masuk')
                    ? $absen->durasi_kerja
                    : 'Selesai';
                    $badgeColor = 'bg-blue-50 text-blue-600 border-blue-100';
                    } else {
                    $durasiDisplay = $isToday ? 'Belum selesai' : 'Selesai';
                    $badgeColor = $isToday
                    ? 'bg-amber-50 text-amber-600 border-amber-200'
                    : 'bg-blue-50 text-blue-600 border-blue-100';
                    }
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-bold text-slate-800">{{ $absen->nama_karyawan }}</span>
                                <span class="text-[10px] text-slate-400 font-medium">NIP: {{ $absen->nip }}</span>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-medium text-slate-700">{{ $absen->divisi_name }}</span>
                                <span class="text-[10px] text-slate-400">{{ $absen->cabang_name }}</span>
                                <span class="text-[10px] text-blue-600 font-bold mt-0.5">
                                    <span
                                        class="material-symbols-outlined text-[10px] align-middle mr-0.5">schedule</span>
                                    {{ $absen->shift_name }}
                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap text-slate-500 font-medium">
                            {{ $absen->tanggal_absen }}
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-semibold text-slate-800">{{ $absen->waktu_masuk }}</span>
                                <span class="text-[10px] text-slate-400 max-w-[130px] truncate"
                                    title="{{ $absen->ket_masuk }}">{{ $absen->ket_masuk }}</span>
                                @if($absen->is_terlambat)
                                <span class="inline-block mt-1 text-[10px] font-extrabold text-rose-600 tracking-wide">
                                    {{ $absen->teks_terlambat }}
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-semibold text-slate-800">{{ $absen->waktu_keluar }}</span>
                                <span class="text-[10px] text-slate-400 max-w-[130px] truncate"
                                    title="{{ $absen->ket_keluar }}">{{ $absen->ket_keluar }}</span>
                                @if(!empty($absen->is_pulang_cepat))
                                <span class="inline-block mt-1 text-[10px] font-extrabold text-amber-600 leading-snug">
                                    {{ $absen->teks_pulang_cepat }}
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold tracking-wide inline-block border {{ $badgeColor }}">
                                {{ $durasiDisplay }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-10 text-slate-400 font-medium text-xs">
                            Belum ada data absensi pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($absensis->hasPages())
        <div class="p-4 border-t border-slate-100 bg-slate-50/30">
            {{ $absensis->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .animate-fade-in {
        animation: fadeIn 0.3s ease forwards;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(5px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    const rootEl = document.getElementById('dashboard-root');
    const chartUrl = "{{ route($routePrefix . 'chart-data') }}";
    const csrfToken = "{{ csrf_token() }}";
    const branchTimezone = "{{ $timezone ?? 'Asia/Jakarta' }}";
    const serverBaseTimeStr = "{{ $serverTimeIso ?? now()->toIso8601String() }}";
    const defaultStartDate = "{{ $startDate ?? '' }}";
    const defaultEndDate = "{{ $endDate ?? '' }}";
    const initialFilterType = "{{ $filterType ?? 'attendance' }}";

    let initialAnalytics = {};
    try {
        initialAnalytics = JSON.parse(rootEl?.getAttribute('data-analytics') || '{}');
    } catch (e) {
        initialAnalytics = {};
    }

    const parsedServerMs = Date.parse(serverBaseTimeStr);
    const serverBaseTime = Number.isNaN(parsedServerMs) ? Date.now() : parsedServerMs;
    const clientBaseTime = Date.now();
    const timeOffset = clientBaseTime - serverBaseTime;

    let mainChartInstance = null;
    let compositionChartInstance = null;
    let izinLemburChartInstance = null;
    let branchChartInstance = null;
    let divisionChartInstance = null;

    function updateClock() {
        const now = new Date(Date.now() - timeOffset);
        const timeElement = document.getElementById('live-clock');
        if (timeElement) {
            timeElement.textContent = now.toLocaleTimeString('id-ID', {
                timeZone: branchTimezone,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            }).replace(/\./g, ':');
        }
    }
    updateClock();
    setInterval(updateClock, 1000);

    function switchDashboardView(mode) {
        const statsSec = document.getElementById('section-stats');
        const chartSec = document.getElementById('section-chart');
        const tableSec = document.getElementById('section-table');

        const btnAll = document.getElementById('btn-view-all');
        const btnStats = document.getElementById('btn-view-stats');
        const btnChart = document.getElementById('btn-view-chart');
        const btnTable = document.getElementById('btn-view-table');

        const activeClass = "bg-white text-blue-600 shadow-sm";
        const inactiveClass = "text-slate-500 hover:text-slate-700 bg-transparent shadow-none";

        [btnAll, btnStats, btnChart, btnTable].forEach(btn => {
            if (btn) {
                btn.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 ${inactiveClass}`;
            }
        });

        const showStats = (mode === 'all' || mode === 'stats');
        const showChart = (mode === 'all' || mode === 'chart');
        const showTable = (mode === 'all' || mode === 'table');

        if (statsSec) statsSec.style.display = showStats ? 'grid' : 'none';
        if (chartSec) chartSec.classList.toggle('hidden', !showChart);
        if (tableSec) tableSec.classList.toggle('hidden', !showTable);

        const activeBtnMap = { all: btnAll, stats: btnStats, chart: btnChart, table: btnTable };
        const activeBtn = activeBtnMap[mode] || btnChart;
        if (activeBtn) {
            activeBtn.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 ${activeClass}`;
        }

        localStorage.setItem('management_dashboard_view', mode);
        setTimeout(() => {
            [mainChartInstance, compositionChartInstance, izinLemburChartInstance, branchChartInstance, divisionChartInstance].forEach(c => {
                if (c) c.resize();
            });
        }, 80);
    }

    function setActiveFilterTab(filter) {
        document.querySelectorAll('.chart-filter-btn').forEach(btn => {
            btn.classList.remove('bg-white', 'text-blue-600', 'text-rose-600', 'text-orange-600', 'text-amber-600', 'text-purple-600', 'shadow-sm');
            btn.classList.add('text-slate-500');
            if (btn.dataset.filter === filter) {
                btn.classList.remove('text-slate-500');
                btn.classList.add('bg-white', 'shadow-sm');
                if (filter === 'attendance') btn.classList.add('text-blue-600');
                if (filter === 'terlambat') btn.classList.add('text-rose-600');
                if (filter === 'pulang_cepat') btn.classList.add('text-orange-600');
                if (filter === 'izin') btn.classList.add('text-amber-600');
                if (filter === 'lembur') btn.classList.add('text-purple-600');
            }
        });
    }

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatShortDateId(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function renderTopIzinAndLembur(topIzin, topLembur, startDate, endDate) {
        const izinContainer = document.getElementById('top-izin-list');
        const lemburContainer = document.getElementById('top-lembur-list');
        const izinPeriodEl = document.getElementById('top-izin-period');
        const lemburPeriodEl = document.getElementById('top-lembur-period');

        const sVal = startDate || document.getElementById('startDate')?.value || defaultStartDate;
        const eVal = endDate || document.getElementById('endDate')?.value || defaultEndDate;
        const periodLabel = (sVal && eVal)
            ? `(${formatShortDateId(sVal)} - ${formatShortDateId(eVal)})`
            : '(Periode Filter)';

        if (izinPeriodEl) izinPeriodEl.textContent = periodLabel;
        if (lemburPeriodEl) lemburPeriodEl.textContent = periodLabel;

        if (izinContainer) {
            if (!Array.isArray(topIzin) || !topIzin.length) {
                izinContainer.innerHTML = `<p class="text-xs text-slate-400 text-center py-6 italic">Belum ada data izin yang disetujui pada periode ini.</p>`;
            } else {
                izinContainer.innerHTML = topIzin.slice(0, 5).map((item, idx) => `
                    <div class="flex items-center justify-between p-3 bg-orange-50/60 rounded-xl border border-orange-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full bg-orange-200 text-orange-800 text-xs font-bold flex items-center justify-center shrink-0">${idx + 1}</span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-slate-800 truncate">${escapeHtml(item.name || 'Karyawan')}</p>
                                <p class="text-[10px] text-slate-500 truncate">${escapeHtml(item.division || '-')}</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-orange-700 bg-white px-2.5 py-1 rounded-lg shadow-xs border border-orange-100 shrink-0">${Number(item.total) || 0} Kali</span>
                    </div>
                `).join('');
            }
        }

        if (lemburContainer) {
            if (!Array.isArray(topLembur) || !topLembur.length) {
                lemburContainer.innerHTML = `<p class="text-xs text-slate-400 text-center py-6 italic">Belum ada data lembur yang disetujui pada periode ini.</p>`;
            } else {
                lemburContainer.innerHTML = topLembur.slice(0, 5).map((item, idx) => `
                    <div class="flex items-center justify-between p-3 bg-purple-50/60 rounded-xl border border-purple-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full bg-purple-200 text-purple-800 text-xs font-bold flex items-center justify-center shrink-0">${idx + 1}</span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-slate-800 truncate">${escapeHtml(item.name || 'Karyawan')}</p>
                                <p class="text-[10px] text-slate-500 truncate">${escapeHtml(item.division || '-')}</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-purple-700 bg-white px-2.5 py-1 rounded-lg shadow-xs border border-purple-100 shrink-0">${Number(item.total) || 0} Kali</span>
                    </div>
                `).join('');
            }
        }
    }

    function renderTopLateTable(topLate) {
        const tbody = document.getElementById('top-late-tbody');
        if (!tbody) return;

        if (!Array.isArray(topLate) || !topLate.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="py-5 text-center text-slate-400 italic">
                        Belum ada data keterlambatan pada periode ini.
                    </td>
                </tr>`;
            return;
        }

        tbody.innerHTML = topLate.slice(0, 10).map((item, idx) => `
            <tr class="hover:bg-rose-50/40 transition-colors">
                <td class="py-2.5 px-3.5">
                    <span class="w-6 h-6 rounded-full bg-rose-100 text-rose-800 text-[11px] font-bold inline-flex items-center justify-center">${idx + 1}</span>
                </td>
                <td class="py-2.5 px-3.5">
                    <div class="font-bold text-slate-800">${escapeHtml(item.name || 'Karyawan')}</div>
                    <div class="text-[10px] text-slate-400">NIP: ${escapeHtml(item.nip || '-')}</div>
                </td>
                <td class="py-2.5 px-3.5 font-medium text-slate-700">${escapeHtml(item.division || '-')}</td>
                <td class="py-2.5 px-3.5 text-slate-700">${escapeHtml(item.atasan || '-')}</td>
                <td class="py-2.5 px-3.5 text-right">
                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-100 text-[11px] font-bold">
                        ${Number(item.total) || 0} Kali
                    </span>
                </td>
            </tr>
        `).join('');
    }

    function getFilterTheme(filter) {
        if (filter === 'terlambat') {
            return {
                label: 'Terlambat',
                title: 'Perbandingan Divisi — Terlambat',
                subtitle: 'Divisi dengan jumlah keterlambatan tertinggi pada periode terpilih',
                bg: 'rgba(225, 29, 72, 0.82)',
                badgeClass: 'text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-100 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-rose-500'
            };
        }
        if (filter === 'pulang_cepat') {
            return {
                label: 'Pulang Cepat',
                title: 'Perbandingan Divisi — Pulang Cepat',
                subtitle: 'Divisi dengan frekuensi pulang sebelum jadwal shift tertinggi pada periode terpilih',
                bg: 'rgba(234, 88, 12, 0.82)',
                badgeClass: 'text-[11px] font-bold text-orange-700 bg-orange-50 border border-orange-100 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-orange-500'
            };
        }
        if (filter === 'izin') {
            return {
                label: 'Izin / Cuti (ACC)',
                title: 'Perbandingan Divisi — Izin & Cuti Disetujui',
                subtitle: 'Divisi dengan jumlah izin/cuti yang sudah di-ACC tertinggi pada periode terpilih',
                bg: 'rgba(245, 158, 11, 0.82)',
                badgeClass: 'text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-100 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-amber-500'
            };
        }
        if (filter === 'lembur') {
            return {
                label: 'Lembur (ACC)',
                title: 'Perbandingan Divisi — Lembur Disetujui',
                subtitle: 'Divisi dengan aktivitas lembur yang sudah di-ACC tertinggi pada periode terpilih',
                bg: 'rgba(147, 51, 234, 0.82)',
                badgeClass: 'text-[11px] font-bold text-purple-700 bg-purple-50 border border-purple-100 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-purple-500'
            };
        }
        return {
            label: 'Kehadiran',
            title: 'Perbandingan Divisi — Kehadiran',
            subtitle: 'Divisi dengan akumulasi kehadiran tertinggi pada periode terpilih',
            bg: 'rgba(37, 99, 235, 0.82)',
            badgeClass: 'text-[11px] font-bold text-blue-700 bg-blue-50 border border-blue-100 px-2.5 py-1 rounded-lg self-start',
            iconClass: 'text-blue-600'
        };
    }

    function updateSummaryAndInsights(payload, filter) {
        const s = payload.summary || {};
        const comp = payload.composition || {};
        const topLate = payload.top_late || [];
        const theme = getFilterTheme(filter);

        const kpiAtt = document.getElementById('kpi-attendance-rate');
        const kpiOnTime = document.getElementById('kpi-ontime-rate');
        const kpiLate = document.getElementById('kpi-total-late');
        const kpiEarly = document.getElementById('kpi-early-leave');
        const kpiIzinLembur = document.getElementById('kpi-izin-lembur');
        const badgePeriod = document.getElementById('badge-main-period');

        const dayCount = Number(s.day_count) || 0;
        const activeUsers = Number(s.total_active_users) || 0;
        const sumLate = Number(s.sum_terlambat) || 0;
        const sumEarly = Number(s.sum_pulang_cepat) || 0;
        const sumIzin = Number(s.sum_izin) || 0;
        const sumLembur = Number(s.sum_lembur) || 0;
        const avgHadir = Number(s.avg_hadir) || 0;
        const attRate = Number(s.attendance_rate) || 0;
        const onTimeRate = Number(s.on_time_rate) || 0;

        if (kpiAtt) kpiAtt.textContent = `${attRate}%`;
        if (kpiOnTime) kpiOnTime.textContent = `${onTimeRate}%`;
        if (kpiLate) kpiLate.textContent = `${sumLate}x`;
        if (kpiEarly) kpiEarly.textContent = `${sumEarly}x`;
        if (kpiIzinLembur) kpiIzinLembur.textContent = `${sumIzin} / ${sumLembur}`;
        if (badgePeriod) badgePeriod.textContent = `${dayCount} Hari • ${activeUsers} User Aktif`;

        const compTepat = Number(comp.tepat_waktu) || 0;
        const compLate = Number(comp.terlambat) || 0;
        const compEarly = Number(comp.pulang_cepat) || 0;
        const compIzin = Number(comp.izin) || 0;

        const lOn = document.getElementById('legend-ontime');
        const lLate = document.getElementById('legend-late');
        const lEarly = document.getElementById('legend-early');
        const lIzin = document.getElementById('legend-izin');
        const lLembur = document.getElementById('legend-lembur');
        if (lOn) lOn.textContent = `${compTepat}`;
        if (lLate) lLate.textContent = `${compLate}`;
        if (lEarly) lEarly.textContent = `${compEarly}`;
        if (lIzin) lIzin.textContent = `${compIzin}`;
        if (lLembur) lLembur.textContent = `${sumLembur}`;

        const divTitleEl = document.getElementById('divisionChartTitle');
        const divSubEl = document.getElementById('divisionChartSubtitle');
        const divBadgeEl = document.getElementById('divisionChartBadge');
        if (divTitleEl) {
            divTitleEl.innerHTML = `<span class="material-symbols-outlined ${escapeHtml(theme.iconClass)} text-lg">groups</span>${escapeHtml(theme.title)}`;
        }
        if (divSubEl) {
            const topDivVal = Number(s.top_division_value) || 0;
            const topDivInfo = (s.top_division_label && s.top_division_label !== '-' && topDivVal > 0)
                ? `Tertinggi: <strong>${escapeHtml(s.top_division_label)}</strong> (${topDivVal} ${escapeHtml(theme.label.toLowerCase())})`
                : 'Belum ada aktivitas pada kategori ini di periode terpilih';
            divSubEl.innerHTML = `${escapeHtml(theme.subtitle)} • ${topDivInfo}`;
        }
        if (divBadgeEl) {
            divBadgeEl.className = theme.badgeClass;
            divBadgeEl.textContent = theme.label;
        }

        const topLatePerson = topLate[0]?.name
            ? ` Paling sering terlambat: <strong>${escapeHtml(topLate[0].name)}</strong> (${Number(topLate[0].total) || 0}x, divisi ${escapeHtml(topLate[0].division || '-')}, atasan ${escapeHtml(topLate[0].atasan || '-')}).`
            : '';

        const peakDayLabel = escapeHtml(s.peak_day_label ?? '-');
        const peakDayVal = Number(s.peak_day_value) || 0;

        const mainInsight = document.getElementById('insight-main-chart');
        if (mainInsight) {
            if (filter === 'terlambat') {
                mainInsight.innerHTML = `Selama periode <strong>${dayCount} hari</strong>, tercatat total <strong>${sumLate} keterlambatan</strong>. Puncak keterlambatan terjadi pada <strong>${peakDayLabel}</strong>.${topLatePerson}`;
            } else if (filter === 'pulang_cepat') {
                mainInsight.innerHTML = `Selama periode <strong>${dayCount} hari</strong>, tercatat total <strong>${sumEarly} kejadian pulang cepat</strong>. Puncak tertinggi terjadi pada <strong>${peakDayLabel}</strong> sebanyak <strong>${peakDayVal} kejadian</strong>.`;
            } else if (filter === 'izin') {
                mainInsight.innerHTML = `Selama periode <strong>${dayCount} hari</strong>, tercatat total <strong>${sumIzin} pengajuan izin/cuti yang sudah di-ACC</strong>. Puncak tertinggi terjadi pada <strong>${peakDayLabel}</strong> sebanyak <strong>${peakDayVal} pengajuan</strong>.`;
            } else if (filter === 'lembur') {
                mainInsight.innerHTML = `Selama periode <strong>${dayCount} hari</strong>, tercatat total <strong>${sumLembur} pengajuan lembur yang sudah di-ACC</strong>. Puncak tertinggi terjadi pada <strong>${peakDayLabel}</strong> sebanyak <strong>${peakDayVal} pengajuan</strong>.`;
            } else {
                mainInsight.innerHTML = `Rata-rata kehadiran mencapai <strong>${avgHadir} user/hari</strong> (<strong>${attRate}%</strong> dari ${activeUsers} user aktif). Tercatat <strong>${sumLate} terlambat</strong> dan <strong>${sumEarly} pulang cepat</strong>.${topLatePerson}`;
            }
        }

        const compInsight = document.getElementById('insight-composition-chart');
        if (compInsight) {
            const statusTone = onTimeRate >= 85
                ? 'Kedisiplinan kerja tergolong sangat baik.'
                : (onTimeRate >= 70 ? 'Tingkat ketepatan waktu cukup stabil, pantau keterlambatan & pulang cepat.' : 'Perlu perhatian khusus karena rasio keterlambatan / pulang cepat cukup tinggi.');
            compInsight.innerHTML = `Tercatat <strong>${onTimeRate}% tepat waktu</strong> (${compTepat}), <strong>${compLate} terlambat</strong>, <strong>${compEarly} pulang cepat</strong>, <strong>${compIzin} izin (ACC)</strong> &amp; <strong>${sumLembur} lembur (ACC)</strong>. ${statusTone}`;
        }

        const ilInsight = document.getElementById('insight-izin-lembur-chart');
        if (ilInsight) {
            ilInsight.innerHTML = `Tercatat <strong>${sumIzin} izin/cuti</strong> dan <strong>${sumLembur} lembur</strong> yang sudah <strong>di-ACC</strong> pada rentang tanggal ini (dihitung berdasarkan tanggal persetujuan).`;
        }

        const branchInsight = document.getElementById('insight-branch-chart');
        if (branchInsight) {
            const topBranchLabel = escapeHtml(s.top_branch_label ?? '-');
            const topBranchVal = Number(s.top_branch_value) || 0;
            branchInsight.innerHTML = `Cabang dengan akumulasi kehadiran tertinggi pada periode ini adalah <strong>${topBranchLabel}</strong> dengan total <strong>${topBranchVal} kehadiran</strong>. Batang merah menunjukkan terlambat dan oranye menunjukkan pulang cepat.`;
        }
    }

    function renderAllCharts(payload, filter) {
        if (typeof Chart === 'undefined' || !payload) return;

        const labels = payload.labels || [];
        const totals = (payload.totals || []).map(v => Number(v) || 0);
        const terlambats = (payload.terlambats || []).map(v => Number(v) || 0);
        const pulangCepats = (payload.pulang_cepats || []).map(v => Number(v) || 0);
        const izins = (payload.izins || []).map(v => Number(v) || 0);
        const lemburs = (payload.lemburs || []).map(v => Number(v) || 0);
        const tepatWaktus = (payload.tepat_waktus || []).map(v => Number(v) || 0);
        const topLate = payload.top_late || [];
        const divisionsBreakdown = payload.divisions_breakdown || [];

        renderTopLateTable(topLate);
        renderTopIzinAndLembur(
            payload.top_izin || [],
            payload.top_lembur || [],
            payload.start_date,
            payload.end_date
        );

        const mainCanvas = document.getElementById('attendanceChart');
        if (mainCanvas) {
            const ctx = mainCanvas.getContext('2d');
            if (mainChartInstance) mainChartInstance.destroy();

            const titleEl = document.getElementById('chartTitle');
            const subEl = document.getElementById('chartSubtitle');

            let datasets = [];
            if (filter === 'terlambat') {
                if (titleEl) titleEl.textContent = 'Tren Keterlambatan Harian';
                if (subEl) subEl.textContent = 'Pergerakan harian jumlah yang masuk terlambat pada scope aktif';
                datasets = [{
                    type: 'line',
                    label: 'Terlambat',
                    data: terlambats,
                    borderColor: '#e11d48',
                    backgroundColor: 'rgba(225, 29, 72, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    tension: 0.25,
                    fill: true
                }];
            } else if (filter === 'pulang_cepat') {
                if (titleEl) titleEl.textContent = 'Tren Pulang Cepat Harian';
                if (subEl) subEl.textContent = 'Pergerakan harian jumlah yang pulang sebelum jadwal shift pada scope aktif';
                datasets = [{
                    type: 'line',
                    label: 'Pulang Cepat',
                    data: pulangCepats,
                    borderColor: '#ea580c',
                    backgroundColor: 'rgba(234, 88, 12, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    tension: 0.25,
                    fill: true
                }];
            } else if (filter === 'izin') {
                if (titleEl) titleEl.textContent = 'Tren Pengajuan Izin & Cuti Disetujui';
                if (subEl) subEl.textContent = 'Pergerakan harian izin/cuti yang telah di-ACC pada scope aktif';
                datasets = [{
                    type: 'line',
                    label: 'Izin / Cuti (ACC)',
                    data: izins,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    tension: 0.25,
                    fill: true
                }];
            } else if (filter === 'lembur') {
                if (titleEl) titleEl.textContent = 'Tren Pengajuan Lembur Disetujui';
                if (subEl) subEl.textContent = 'Pergerakan harian lembur yang telah di-ACC pada scope aktif';
                datasets = [{
                    type: 'line',
                    label: 'Lembur (ACC)',
                    data: lemburs,
                    borderColor: '#9333ea',
                    backgroundColor: 'rgba(147, 51, 234, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    tension: 0.25,
                    fill: true
                }];
            } else {
                if (titleEl) titleEl.textContent = 'Perbandingan Tren Tepat Waktu, Terlambat & Pulang Cepat';
                if (subEl) subEl.textContent = 'Grafik garis komparasi kedisiplinan harian sesuai scope aktif';
                datasets = [
                    {
                        type: 'line',
                        label: 'Tepat Waktu',
                        data: tepatWaktus,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.10)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.25,
                        fill: true
                    },
                    {
                        type: 'line',
                        label: 'Terlambat',
                        data: terlambats,
                        borderColor: '#e11d48',
                        backgroundColor: 'rgba(225, 29, 72, 0.12)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.25,
                        fill: true
                    },
                    {
                        type: 'line',
                        label: 'Pulang Cepat',
                        data: pulangCepats,
                        borderColor: '#ea580c',
                        backgroundColor: 'rgba(234, 88, 12, 0.08)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.25,
                        fill: false
                    }
                ];

                if (totals.some(v => v > 0)) {
                    datasets.push({
                        type: 'line',
                        label: 'Kapasitas Scope',
                        data: totals,
                        borderColor: '#059669',
                        backgroundColor: 'transparent',
                        borderWidth: 1.8,
                        borderDash: [4, 4],
                        pointRadius: 2.5,
                        tension: 0.25,
                        fill: false
                    });
                }
            }

            mainChartInstance = new Chart(ctx, {
                type: 'line',
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            align: 'start',
                            labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, font: { size: 11, weight: 'bold' } }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, precision: 0, font: { size: 10, weight: '600' }, color: '#64748b' },
                            grid: { color: '#e2e8f0', borderDash: [4, 4] }
                        },
                        x: {
                            ticks: { font: { size: 10, weight: '600' }, color: '#64748b' },
                            grid: { color: '#f1f5f9' }
                        }
                    }
                }
            });
        }

        const compCanvas = document.getElementById('compositionChart');
        if (compCanvas) {
            const ctxComp = compCanvas.getContext('2d');
            if (compositionChartInstance) compositionChartInstance.destroy();

            const comp = payload.composition || {};
            const sum = payload.summary || {};
            const compValues = [
                Number(comp.tepat_waktu) || 0,
                Number(comp.terlambat) || 0,
                Number(comp.pulang_cepat) || 0,
                Number(comp.izin) || 0,
                Number(sum.sum_lembur) || 0
            ];

            compositionChartInstance = new Chart(ctxComp, {
                type: 'doughnut',
                data: {
                    labels: ['Tepat Waktu', 'Terlambat', 'Pulang Cepat', 'Izin / Cuti (ACC)', 'Lembur (ACC)'],
                    datasets: [{
                        data: compValues,
                        backgroundColor: [
                            'rgba(16, 185, 129, 0.85)',
                            'rgba(244, 63, 94, 0.85)',
                            'rgba(234, 88, 12, 0.85)',
                            'rgba(245, 158, 11, 0.85)',
                            'rgba(147, 51, 234, 0.85)'
                        ],
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: { legend: { display: false } }
                }
            });
        }

        const ilCanvas = document.getElementById('izinLemburChart');
        if (ilCanvas) {
            const ctxIl = ilCanvas.getContext('2d');
            if (izinLemburChartInstance) izinLemburChartInstance.destroy();

            izinLemburChartInstance = new Chart(ctxIl, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        { label: 'Izin / Cuti (ACC)', data: izins, backgroundColor: 'rgba(245, 158, 11, 0.8)', borderRadius: 6, maxBarThickness: 28 },
                        { label: 'Lembur (ACC)', data: lemburs, backgroundColor: 'rgba(147, 51, 234, 0.8)', borderRadius: 6, maxBarThickness: 28 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', labels: { usePointStyle: true, font: { size: 11, weight: 'bold' } } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 10 } } },
                        x: { ticks: { font: { size: 10 } }, grid: { display: false } }
                    }
                }
            });
        }

        const branchCanvas = document.getElementById('branchChart');
        if (branchCanvas) {
            const ctxBranch = branchCanvas.getContext('2d');
            if (branchChartInstance) branchChartInstance.destroy();

            const bData = payload.branches || {};
            branchChartInstance = new Chart(ctxBranch, {
                type: 'bar',
                data: {
                    labels: bData.labels || [],
                    datasets: [
                        { label: 'Total Hadir', data: (bData.hadir || []).map(v => Number(v) || 0), backgroundColor: 'rgba(79, 70, 229, 0.85)', borderRadius: 5, maxBarThickness: 16 },
                        { label: 'Terlambat', data: (bData.terlambat || []).map(v => Number(v) || 0), backgroundColor: 'rgba(244, 63, 94, 0.85)', borderRadius: 5, maxBarThickness: 16 },
                        { label: 'Pulang Cepat', data: (bData.pulang_cepat || []).map(v => Number(v) || 0), backgroundColor: 'rgba(234, 88, 12, 0.85)', borderRadius: 5, maxBarThickness: 16 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', align: 'start', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11, weight: 'bold' } } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 10 } } },
                        x: { ticks: { font: { size: 10, weight: '700' } }, grid: { display: false } }
                    }
                }
            });
        }

        const divCanvas = document.getElementById('divisionChart');
        if (divCanvas) {
            const ctxDiv = divCanvas.getContext('2d');
            if (divisionChartInstance) divisionChartInstance.destroy();

            const theme = getFilterTheme(filter);
            const metricKey = filter === 'terlambat'
                ? 'terlambat'
                : (filter === 'pulang_cepat' ? 'pulang_cepat' : (filter === 'izin' ? 'izin' : (filter === 'lembur' ? 'lembur' : 'hadir')));

            divisionChartInstance = new Chart(ctxDiv, {
                type: 'bar',
                data: {
                    labels: divisionsBreakdown.map(d => d.name || '-'),
                    datasets: [{
                        label: `${theme.label} per Divisi`,
                        data: divisionsBreakdown.map(d => Number(d[metricKey]) || 0),
                        backgroundColor: theme.bg,
                        borderRadius: 6,
                        maxBarThickness: 44
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: true, position: 'top', align: 'start', labels: { usePointStyle: true, font: { size: 11, weight: 'bold' } } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 10 } } },
                        x: { ticks: { font: { size: 10, weight: '700' } }, grid: { display: false } }
                    }
                }
            });
        }

        updateSummaryAndInsights(payload, filter);
    }

    function loadChartData(filter, startDate, endDate, divisionId = '', updateUrl = true) {
        const activeFilter = filter || initialFilterType || 'attendance';
        setActiveFilterTab(activeFilter);

        const params = new URLSearchParams({
            filter: activeFilter,
            start_date: startDate || '',
            end_date: endDate || ''
        });
        if (divisionId) params.set('division_id', divisionId);

        fetch(`${chartUrl}?${params.toString()}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
            .then(response => response.json())
            .then(data => {
                if (data && data.success) {
                    renderAllCharts(data, activeFilter);
                    if (updateUrl) {
                        const url = new URL(window.location.href);
                        url.searchParams.set('filter', activeFilter);
                        url.searchParams.set('start_date', startDate);
                        url.searchParams.set('end_date', endDate);
                        if (divisionId) {
                            url.searchParams.set('division_id', divisionId);
                        } else {
                            url.searchParams.delete('division_id');
                        }
                        window.history.pushState({}, '', url);
                    }
                }
            })
            .catch(error => console.error('Error:', error));
    }

    function changeChartFilter(filter) {
        const startDate = document.getElementById('startDate')?.value || defaultStartDate;
        const endDate = document.getElementById('endDate')?.value || defaultEndDate;
        const divisionId = document.getElementById('divisionFilter')?.value || '';
        loadChartData(filter, startDate, endDate, divisionId, true);
    }

    function updateChartWithDateRange() {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        const divisionId = document.getElementById('divisionFilter')?.value || '';
        if (!startDate || !endDate || startDate > endDate) return;
        const urlParams = new URLSearchParams(window.location.search);
        const currentFilter = urlParams.get('filter') || initialFilterType || 'attendance';
        loadChartData(currentFilter, startDate, endDate, divisionId, true);
    }

    function resetDateFilter() {
        const now = new Date(Date.now() - timeOffset);
        const today = new Date(now.toLocaleString('en-US', { timeZone: branchTimezone }));
        const sevenDaysAgo = new Date(today);
        sevenDaysAgo.setDate(today.getDate() - 6);

        const startStr = sevenDaysAgo.toISOString().split('T')[0];
        const endStr = today.toISOString().split('T')[0];

        document.getElementById('startDate').value = startStr;
        document.getElementById('endDate').value = endStr;
        const divSelect = document.getElementById('divisionFilter');
        if (divSelect) divSelect.value = '';

        const urlParams = new URLSearchParams(window.location.search);
        const currentFilter = urlParams.get('filter') || initialFilterType || 'attendance';
        loadChartData(currentFilter, startStr, endStr, '', false);

        const url = new URL(window.location.href);
        url.searchParams.delete('start_date');
        url.searchParams.delete('end_date');
        url.searchParams.delete('division_id');
        window.history.pushState({}, '', url);
    }

    document.addEventListener("DOMContentLoaded", function () {
        const startDateInput = document.getElementById('startDate');
        const endDateInput = document.getElementById('endDate');
        if (startDateInput && !startDateInput.value) startDateInput.value = defaultStartDate;
        if (endDateInput && !endDateInput.value) endDateInput.value = defaultEndDate;

        renderAllCharts(initialAnalytics, initialFilterType);
        setActiveFilterTab(initialFilterType);

        const savedViewMode = localStorage.getItem('management_dashboard_view') || 'chart';
        switchDashboardView(savedViewMode);
    });
</script>
@endpush
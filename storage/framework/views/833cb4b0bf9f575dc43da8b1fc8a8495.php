<?php $__env->startSection('title', 'Dashboard'); ?>

<?php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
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
?>

<?php $__env->startSection('content'); ?>
<div id="dashboard-root" data-analytics="<?php echo e($analyticsJson); ?>" class="w-full space-y-6 animate-fade-in">

    
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-5 md:p-7 text-white shadow-md">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">dashboard</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Dashboard Utama</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            HRIS ANALYTICS
                        </span>
                    </div>
                    <p class="mt-1 text-xs md:text-sm text-emerald-100">
                        Hari ini: <span class="font-semibold text-white"><?php echo e($tanggal); ?></span> pukul
                        <span class="font-mono font-bold text-emerald-100 bg-black/15 px-2 py-0.5 rounded-md"
                            id="live-clock"><?php echo e($jam); ?></span>
                    </p>
                </div>
            </div>

            
            <div
                class="flex items-center bg-black/15 p-1 rounded-xl border border-white/15 shrink-0 justify-center flex-wrap gap-1 backdrop-blur-sm">
                <button type="button" onclick="switchDashboardView('all')" id="btn-view-all"
                    class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">dashboard</span>
                    <span>Semua</span>
                </button>
                <button type="button" onclick="switchDashboardView('chart')" id="btn-view-chart"
                    class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">show_chart</span>
                    <span>Grafik</span>
                </button>
                <button type="button" onclick="switchDashboardView('summary_table')" id="btn-view-summary-table"
                    class="view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">table_chart</span>
                    <span>Ringkasan &amp; Tabel</span>
                </button>
            </div>
        </div>
    </div>

    
    <div id="section-stats" style="display: none;"
        class="grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 transition-all duration-300">
        <?php $__currentLoopData = $stats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
        $maxChartVal = max(1, max($stat->chart));
        ?>
        <div
            class="bg-white rounded-2xl p-4 shadow-sm border border-gray-200/80 flex flex-col justify-between hover:shadow-md hover:border-emerald-200 transition-all duration-300 group">
            <div class="flex justify-between items-start mb-4 gap-2">
                <div class="space-y-1 min-w-0 flex-1">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block truncate"><?php echo e($stat->label); ?></span>
                    <h3 class="text-base md:text-lg font-black text-gray-800 tracking-tight truncate"><?php echo e($stat->value); ?>

                    </h3>
                </div>

                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-xs
                        <?php echo e($stat->color === 'success' ? 'bg-emerald-50 text-emerald-600' : ''); ?>

                        <?php echo e($stat->color === 'warning' ? 'bg-amber-50 text-amber-600' : ''); ?>

                        <?php echo e($stat->color === 'danger' ? 'bg-rose-50 text-rose-600' : ''); ?>

                        <?php echo e($stat->color === 'primary' ? 'bg-teal-50 text-teal-700' : ''); ?>

                        <?php echo e($stat->color === 'info' ? 'bg-cyan-50 text-cyan-600' : ''); ?>">
                    <span class="material-symbols-outlined text-xl font-medium">
                        <?php echo e($materialIcon[$stat->icon] ?? 'analytics'); ?>

                    </span>
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                <span class="text-xs text-gray-500 truncate pr-2"><?php echo e($stat->description); ?></span>
                <div
                    class="w-14 h-6 flex items-end gap-[2px] opacity-70 group-hover:opacity-100 transition-opacity shrink-0">
                    <?php $__currentLoopData = $stat->chart; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                    $barPct = max(15, min(100, ($val / $maxChartVal) * 100));
                    ?>
                    <div class="stat-mini-bar w-full rounded-t-sm transition-all duration-300
                                <?php echo e($stat->color === 'success' ? 'bg-emerald-400' : ''); ?>

                                <?php echo e($stat->color === 'warning' ? 'bg-amber-400' : ''); ?>

                                <?php echo e($stat->color === 'danger' ? 'bg-rose-400' : ''); ?>

                                <?php echo e($stat->color === 'primary' ? 'bg-teal-500' : ''); ?>

                                <?php echo e($stat->color === 'info' ? 'bg-cyan-400' : ''); ?>" data-height="<?php echo e($barPct); ?>">
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    
    
    
    <div id="section-chart" class="space-y-5 transition-all duration-300">

        
        <div class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-200/80">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                        <h3 class="font-extrabold text-base md:text-lg text-gray-800">Analitik &amp; Visualisasi
                            Performa SDM</h3>
                    </div>
                    <p class="text-gray-500 text-xs mt-0.5">
                        Mencakup seluruh <strong class="text-gray-700">Karyawan &amp; Atasan</strong>. Data izin &amp;
                        lembur dihitung setelah <strong class="text-gray-700">di-ACC (approved)</strong>.
                    </p>
                </div>

                
                <div class="flex bg-gray-100 p-1 rounded-xl border border-gray-200/80 self-start lg:self-auto flex-wrap gap-1"
                    id="chartFilterTabs">
                    <button type="button" data-filter="attendance" onclick="changeChartFilter('attendance')"
                        class="chart-filter-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 bg-white text-emerald-700 shadow-xs">
                        <span class="material-symbols-outlined text-sm">fact_check</span>
                        Kehadiran
                    </button>
                    <button type="button" data-filter="terlambat" onclick="changeChartFilter('terlambat')"
                        class="chart-filter-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-gray-500 hover:text-gray-700">
                        <span class="material-symbols-outlined text-sm">schedule</span>
                        Terlambat
                    </button>
                    <button type="button" data-filter="pulang_cepat" onclick="changeChartFilter('pulang_cepat')"
                        class="chart-filter-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-gray-500 hover:text-gray-700">
                        <span class="material-symbols-outlined text-sm">directions_walk</span>
                        Pulang Cepat
                    </button>
                    <button type="button" data-filter="izin" onclick="changeChartFilter('izin')"
                        class="chart-filter-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-gray-500 hover:text-gray-700">
                        <span class="material-symbols-outlined text-sm">assignment_late</span>
                        Izin &amp; Cuti
                    </button>
                    <button type="button" data-filter="lembur" onclick="changeChartFilter('lembur')"
                        class="chart-filter-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-gray-500 hover:text-gray-700">
                        <span class="material-symbols-outlined text-sm">timer</span>
                        Lembur
                    </button>
                </div>
            </div>

            
            <div
                class="bg-gray-50/80 rounded-xl p-3.5 border border-gray-200/70 flex flex-wrap gap-3 items-end justify-between">
                <div class="flex flex-wrap gap-3 items-end">
                    <div class="flex flex-col gap-1">
                        <label for="startDate" class="text-[11px] text-gray-500 font-bold uppercase tracking-wider">Dari
                            Tanggal</label>
                        <input type="date" id="startDate" name="start_date" value="<?php echo e($startDate ?? ''); ?>"
                            class="px-3 py-1.5 text-xs md:text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 bg-white text-gray-700">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="endDate" class="text-[11px] text-gray-500 font-bold uppercase tracking-wider">Sampai
                            Tanggal</label>
                        <input type="date" id="endDate" name="end_date" value="<?php echo e($endDate ?? ''); ?>"
                            class="px-3 py-1.5 text-xs md:text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 bg-white text-gray-700">
                    </div>

                    <div class="flex flex-col gap-1 min-w-[165px]">
                        <label for="divisionFilter"
                            class="text-[11px] text-gray-500 font-bold uppercase tracking-wider">Divisi</label>
                        <select id="divisionFilter" name="division_id" onchange="updateChartWithDateRange()"
                            class="px-3 py-1.5 text-xs md:text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 bg-white text-gray-700 font-medium">
                            <option value="">Semua Divisi</option>
                            <?php $__currentLoopData = ($divisions ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $div): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($div->id); ?>" <?php echo e((request('division_id')==$div->id) ? 'selected' : ''); ?>>
                                <?php echo e($div->name); ?>

                            </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="button" onclick="updateChartWithDateRange()"
                            class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs md:text-sm font-bold transition flex items-center gap-1.5 shadow-xs">
                            <span class="material-symbols-outlined text-base">search</span>
                            <span>Tampilkan</span>
                        </button>
                        <button type="button" onclick="resetDateFilter()"
                            class="px-4 py-2 bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 rounded-xl text-xs md:text-sm font-bold transition flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base">refresh</span>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 w-full xl:w-auto">
                    <div class="bg-white px-3 py-2 rounded-xl border border-gray-200/80">
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Tingkat Hadir</span>
                        <span id="kpi-attendance-rate" class="text-sm font-black text-emerald-700">0%</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-gray-200/80">
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Tepat Waktu</span>
                        <span id="kpi-ontime-rate" class="text-sm font-black text-teal-700">0%</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-gray-200/80">
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Terlambat</span>
                        <span id="kpi-total-late" class="text-sm font-black text-rose-600">0x</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-gray-200/80">
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Pulang Cepat</span>
                        <span id="kpi-early-leave" class="text-sm font-black text-orange-600">0x</span>
                    </div>
                    <div class="bg-white px-3 py-2 rounded-xl border border-gray-200/80 col-span-2 sm:col-span-1">
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Izin / Lembur (ACC)</span>
                        <span id="kpi-izin-lembur" class="text-sm font-black text-amber-600">0 / 0</span>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div
                class="lg:col-span-8 bg-white rounded-2xl p-5 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                        <div>
                            <h4 class="font-bold text-sm md:text-base text-gray-800" id="chartTitle">
                                Perbandingan Tren Tepat Waktu vs Terlambat
                            </h4>
                            <p class="text-gray-500 text-xs" id="chartSubtitle">
                                Grafik garis komparasi kedisiplinan harian (Karyawan + Atasan)
                            </p>
                        </div>
                        <span id="badge-main-period"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 self-start">
                            7 Hari Terakhir
                        </span>
                    </div>

                    <div class="h-64 md:h-72 relative">
                        <canvas id="attendanceChart" class="w-full h-full"></canvas>
                    </div>
                </div>

                <div
                    class="mt-4 bg-emerald-50/50 border border-emerald-200/70 rounded-xl p-3.5 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-emerald-700 text-lg shrink-0 mt-0.5">insights</span>
                    <div class="text-xs text-gray-700 leading-relaxed" id="insight-main-chart">
                        Memuat analisis tren kehadiran harian...
                    </div>
                </div>
            </div>

            <div
                class="lg:col-span-4 bg-white rounded-2xl p-5 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="mb-3">
                        <h4 class="font-bold text-sm md:text-base text-gray-800">Komposisi Kedisiplinan</h4>
                        <p class="text-gray-500 text-xs">Proporsi Tepat Waktu, Terlambat, Pulang Cepat, Izin &amp;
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
                    <span class="material-symbols-outlined text-emerald-700 text-base shrink-0 mt-0.5">pie_chart</span>
                    <p class="text-[11px] text-gray-700 leading-relaxed" id="insight-composition-chart">
                        Memuat analisis komposisi kehadiran...
                    </p>
                </div>
            </div>
        </div>

        
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div
                class="lg:col-span-6 bg-white rounded-2xl p-5 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div>
                            <h4 class="font-bold text-sm md:text-base text-gray-800">Perbandingan Pengajuan Izin &amp;
                                Lembur (ACC)</h4>
                            <p class="text-gray-500 text-xs">Frekuensi harian izin/cuti &amp; lembur yang sudah
                                disetujui</p>
                        </div>
                        <span
                            class="material-symbols-outlined text-amber-600 bg-amber-50 p-2 rounded-xl text-lg">compare_arrows</span>
                    </div>

                    <div class="h-56 relative">
                        <canvas id="izinLemburChart"></canvas>
                    </div>
                </div>

                <div class="mt-4 bg-amber-50/50 border border-amber-200/70 rounded-xl p-3.5 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-amber-600 text-lg shrink-0 mt-0.5">info</span>
                    <p class="text-xs text-gray-700 leading-relaxed" id="insight-izin-lembur-chart">
                        Memuat analisis pengajuan izin dan lembur yang telah disetujui...
                    </p>
                </div>
            </div>

            <div
                class="lg:col-span-6 bg-white rounded-2xl p-5 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div>
                            <h4 class="font-bold text-sm md:text-base text-gray-800">Aktivitas Kehadiran per Cabang</h4>
                            <p class="text-gray-500 text-xs">Distribusi total hadir, keterlambatan &amp; pulang cepat
                                per cabang</p>
                        </div>
                        <span
                            class="material-symbols-outlined text-teal-700 bg-teal-50 p-2 rounded-xl text-lg">apartment</span>
                    </div>

                    <div class="h-56 relative">
                        <canvas id="branchChart"></canvas>
                    </div>
                </div>

                <div class="mt-4 bg-teal-50/50 border border-teal-200/70 rounded-xl p-3.5 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-teal-700 text-lg shrink-0 mt-0.5">corporate_fare</span>
                    <p class="text-xs text-gray-700 leading-relaxed" id="insight-branch-chart">
                        Memuat analisis perbandingan antar cabang...
                    </p>
                </div>
            </div>
        </div>

        
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-200/80">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h4 id="divisionChartTitle"
                        class="font-bold text-sm md:text-base text-gray-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-emerald-700 text-lg">groups</span>
                        Perbandingan Divisi — Kehadiran
                    </h4>
                    <p id="divisionChartSubtitle" class="text-gray-500 text-xs">
                        Divisi mana yang paling tinggi pada kategori terpilih (rentang tanggal &amp; filter aktif)
                    </p>
                </div>
                <span id="divisionChartBadge"
                    class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg self-start">
                    Per Divisi
                </span>
            </div>

            <div class="h-56 relative">
                <canvas id="divisionChart"></canvas>
            </div>
        </div>

        
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-200/80 overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                <div>
                    <h4 class="font-bold text-sm md:text-base text-gray-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-rose-500 text-lg">leaderboard</span>
                        Rekap Paling Sering Terlambat
                    </h4>
                    <p class="text-gray-500 text-xs">Menampilkan nama, divisi, atasan, dan frekuensi terlambat pada
                        periode terpilih</p>
                </div>
                <span
                    class="text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg self-start">
                    Top 10 Terlambat
                </span>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200/80">
                <table class="w-full text-left border-collapse min-w-[650px]">
                    <thead>
                        <tr class="bg-emerald-800 text-[10px] font-bold text-white uppercase tracking-wider">
                            <th class="py-2.5 px-3.5 w-12">#</th>
                            <th class="py-2.5 px-3.5">Nama &amp; NIP</th>
                            <th class="py-2.5 px-3.5">Divisi</th>
                            <th class="py-2.5 px-3.5">Atasan</th>
                            <th class="py-2.5 px-3.5 text-right">Frekuensi</th>
                        </tr>
                    </thead>
                    <tbody id="top-late-tbody" class="divide-y divide-gray-100 text-xs text-gray-700 bg-white">
                        <tr>
                            <td colspan="5" class="py-5 text-center text-gray-400 italic">
                                Belum ada data keterlambatan pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5" id="section-top">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-5">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h3 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-orange-500">assignment_late</span>
                        <span>Paling Sering Izin / Cuti Disetujui <span id="top-izin-period"
                                class="text-orange-600 font-semibold">(Periode Filter)</span></span>
                    </h3>
                    <span class="text-[11px] font-semibold text-gray-400 shrink-0">Karyawan &amp; Atasan</span>
                </div>
                <div id="top-izin-list" class="space-y-2.5">
                    <?php $__empty_1 = true; $__currentLoopData = $topIzin ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div
                        class="flex items-center justify-between p-3 bg-orange-50/60 rounded-xl border border-orange-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                class="w-6 h-6 rounded-full bg-orange-200 text-orange-800 text-xs font-bold flex items-center justify-center shrink-0"><?php echo e($index + 1); ?></span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-gray-800 truncate"><?php echo e($item->employes?->user?->name ?? $item->employes?->name ?? 'Karyawan'); ?></p>
                                <p class="text-[10px] text-gray-500 truncate"><?php echo e($item->employes?->division?->name ??
                                    '-'); ?></p>
                            </div>
                        </div>
                        <span
                            class="text-xs font-bold text-orange-700 bg-white px-2.5 py-1 rounded-lg shadow-2xs border border-orange-100 shrink-0"><?php echo e($item->total); ?> Kali</span>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-xs text-gray-400 text-center py-6 italic">Belum ada data izin yang disetujui pada
                        periode ini.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-5">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h3 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                        <span class="material-symbols-outlined text-purple-500">timer</span>
                        <span>Paling Sering Lembur Disetujui <span id="top-lembur-period"
                                class="text-purple-600 font-semibold">(Periode Filter)</span></span>
                    </h3>
                    <span class="text-[11px] font-semibold text-gray-400 shrink-0">Karyawan &amp; Atasan</span>
                </div>
                <div id="top-lembur-list" class="space-y-2.5">
                    <?php $__empty_1 = true; $__currentLoopData = $topLembur ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div
                        class="flex items-center justify-between p-3 bg-purple-50/60 rounded-xl border border-purple-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                class="w-6 h-6 rounded-full bg-purple-200 text-purple-800 text-xs font-bold flex items-center justify-center shrink-0"><?php echo e($index + 1); ?></span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-gray-800 truncate"><?php echo e($item->employes?->user?->name ?? $item->employes?->name ?? 'Karyawan'); ?></p>
                                <p class="text-[10px] text-gray-500 truncate"><?php echo e($item->employes?->division?->name ??
                                    '-'); ?></p>
                            </div>
                        </div>
                        <span
                            class="text-xs font-bold text-purple-700 bg-white px-2.5 py-1 rounded-lg shadow-2xs border border-purple-100 shrink-0"><?php echo e($item->total); ?> Kali</span>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-xs text-gray-400 text-center py-6 italic">Belum ada data lembur yang disetujui pada
                        periode ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    
    
    
    <div id="section-table"
        class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden transition-all duration-300">
        <div
            class="p-4 md:p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-sm md:text-base font-bold text-gray-800">Log Rekap Absensi Terkini</h2>
                <p class="text-xs text-gray-500">
                    Menampilkan absensi terbaru karyawan &amp; atasan periode
                    <?php if(!empty($startDate) && !empty($endDate)): ?>
                    <strong class="text-gray-700"><?php echo e(\Carbon\Carbon::parse($startDate)->translatedFormat('d M Y')); ?></strong>
                    s/d
                    <strong class="text-gray-700"><?php echo e(\Carbon\Carbon::parse($endDate)->translatedFormat('d M Y')); ?></strong>
                    <?php else: ?>
                    <strong class="text-gray-700">Periode Aktif</strong>
                    <?php endif; ?>
                </p>
            </div>

            <form method="GET" action="<?php echo e(route($routePrefix . 'dashboard')); ?>" class="w-full sm:w-64 relative">
                <input type="hidden" name="start_date" value="<?php echo e($startDate); ?>">
                <input type="hidden" name="end_date" value="<?php echo e($endDate); ?>">
                <input type="hidden" name="division_id" value="<?php echo e(request('division_id')); ?>">
                <input type="hidden" name="filter" value="<?php echo e($filterType); ?>">
                <span
                    class="material-symbols-outlined text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 text-lg">search</span>
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Cari NIP atau nama..."
                    class="w-full bg-gray-50/70 border border-gray-200 rounded-xl pl-9 pr-4 py-2 text-xs outline-none focus:border-emerald-500 focus:bg-white transition-all text-gray-700">
            </form>
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">
                <thead>
                    <tr class="bg-emerald-800 text-[11px] font-bold text-white uppercase tracking-wider">
                        <th class="py-3.5 px-4">Karyawan &amp; Atasan</th>
                        <th class="py-3.5 px-4">Cabang, Divisi &amp; Shift</th>
                        <th class="py-3.5 px-4">Tanggal</th>
                        <th class="py-3.5 px-4">Absen Masuk</th>
                        <th class="py-3.5 px-4">Absen Keluar</th>
                        <th class="py-3.5 px-4 text-center">Durasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs text-gray-600">
                    <?php $__empty_1 = true; $__currentLoopData = $absensis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $absen): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                    $todayStr = now($timezone)->toDateString();
                    $isToday = ($absen->tanggal_absen == \Carbon\Carbon::parse($todayStr)->translatedFormat('d M Y'));
                    $hasKeluar = !in_array($absen->waktu_keluar, ['Belum absen keluar', '-', null]);
                    $isAutoClosed = false;
                    if (in_array($absen->ket_keluar, ['Belum absen pulang', 'Tidak absen pulang'])
                    || str_contains(strtolower($absen->ket_keluar), 'otomatis')) {
                    $isAutoClosed = true;
                    }

                    if ($hasKeluar && !$isAutoClosed) {
                    $durasiDisplay = ($absen->durasi_kerja && $absen->durasi_kerja !== 'Belum selesai' &&
                    $absen->durasi_kerja !== 'Belum absen masuk')
                    ? $absen->durasi_kerja
                    : 'Selesai';
                    $badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    } else {
                    if ($isToday) {
                    $durasiDisplay = 'Belum selesai';
                    $badgeColor = 'bg-amber-50 text-amber-600 border-amber-200';
                    } else {
                    $durasiDisplay = 'Selesai';
                    $badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    }
                    }
                    ?>
                    <tr class="hover:bg-emerald-50/30 transition-colors">
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-gray-800"><?php echo e($absen->nama_karyawan); ?></span>
                                    <span
                                        class="px-1.5 py-0.5 rounded text-[9px] font-bold <?php echo e(($absen->role_label ?? 'Karyawan') === 'Atasan' ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'bg-gray-100 text-gray-600'); ?>">
                                        <?php echo e($absen->role_label ?? 'Karyawan'); ?>

                                    </span>
                                </div>
                                <span class="text-[10px] text-gray-400 font-medium">NIP: <?php echo e($absen->nip); ?></span>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-medium text-gray-700"><?php echo e($absen->divisi_name); ?></span>
                                <span class="text-[10px] text-gray-400"><?php echo e($absen->cabang_name); ?></span>
                                <span class="text-[10px] text-emerald-700 font-bold mt-0.5">
                                    <span
                                        class="material-symbols-outlined text-[10px] align-middle mr-0.5">schedule</span>
                                    <?php echo e($absen->shift_name); ?>

                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap text-gray-500 font-medium">
                            <?php echo e($absen->tanggal_absen); ?>

                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-semibold text-gray-800"><?php echo e($absen->waktu_masuk); ?></span>
                                <span class="text-[10px] text-gray-400 max-w-[130px] truncate"
                                    title="<?php echo e($absen->ket_masuk); ?>"><?php echo e($absen->ket_masuk); ?></span>

                                <?php if($absen->is_terlambat): ?>
                                <span class="inline-block mt-1 text-[10px] font-extrabold text-rose-600 tracking-wide">
                                    <?php echo e($absen->teks_terlambat); ?>

                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-semibold text-gray-800"><?php echo e($absen->waktu_keluar); ?></span>
                                <span class="text-[10px] text-gray-400 max-w-[130px] truncate"
                                    title="<?php echo e($absen->ket_keluar); ?>"><?php echo e($absen->ket_keluar); ?></span>

                                <?php if(!empty($absen->is_pulang_cepat)): ?>
                                <span class="inline-block mt-1 text-[10px] font-extrabold text-amber-600 leading-snug">
                                    <?php echo e($absen->teks_pulang_cepat); ?>

                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold tracking-wide inline-block border <?php echo e($badgeColor); ?>">
                                <?php echo e($durasiDisplay); ?>

                            </span>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="text-center py-10 text-gray-400 font-medium text-xs">
                            Tidak ada absensi karyawan atau atasan pada rentang tanggal / filter ini.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($absensis->hasPages()): ?>
        <div class="p-4 border-t border-gray-100 bg-gray-50/40">
            <?php echo e($absensis->appends(request()->query())->links()); ?>

        </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('styles'); ?>
<style>
    .animate-fade-in {
        animation: fadeIn 0.25s ease forwards;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(4px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const rootEl = document.getElementById('dashboard-root');
    const chartUrl = "<?php echo e(route($routePrefix . 'chart-data')); ?>";
    const csrfToken = "<?php echo e(csrf_token()); ?>";
    const branchTimezone = "<?php echo e($timezone); ?>";
    const serverBaseTimeStr = "<?php echo e($serverTimeIso); ?>";
    const defaultStartDate = "<?php echo e($startDate); ?>";
    const defaultEndDate = "<?php echo e($endDate); ?>";
    const initialFilterType = "<?php echo e($filterType ?? 'attendance'); ?>";

    let initialAnalytics = {};
    try {
        initialAnalytics = JSON.parse(rootEl?.getAttribute('data-analytics') || '{}');
    } catch (e) {
        initialAnalytics = {};
    }

    let serverBaseTime = new Date(serverBaseTimeStr).getTime();
    let clientBaseTime = new Date().getTime();
    const timeOffset = clientBaseTime - serverBaseTime;

    let mainChartInstance = null;
    let compositionChartInstance = null;
    let izinLemburChartInstance = null;
    let branchChartInstance = null;
    let divisionChartInstance = null;

    function updateClock() {
        const now = new Date(new Date().getTime() - timeOffset);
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

    function normalizeViewMode(mode) {
        if (mode === 'stats' || mode === 'table' || mode === 'summary_table') {
            return 'summary_table';
        }
        if (mode === 'all' || mode === 'chart') {
            return mode;
        }
        return 'chart';
    }

    function switchDashboardView(mode) {
        const normalizedMode = normalizeViewMode(mode);

        const statsSec = document.getElementById('section-stats');
        const chartSec = document.getElementById('section-chart');
        const tableSec = document.getElementById('section-table');

        const btnAll = document.getElementById('btn-view-all');
        const btnChart = document.getElementById('btn-view-chart');
        const btnSummaryTable = document.getElementById('btn-view-summary-table');

        const activeClass = "bg-white text-emerald-800 shadow-xs";
        const inactiveClass = "text-emerald-50 hover:text-white hover:bg-white/10 bg-transparent shadow-none";

        [btnAll, btnChart, btnSummaryTable].forEach(btn => {
            if (btn) {
                btn.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 ${inactiveClass}`;
            }
        });

        const showStats = (normalizedMode === 'all' || normalizedMode === 'summary_table');
        const showChart = (normalizedMode === 'all' || normalizedMode === 'chart');
        const showTable = (normalizedMode === 'all' || normalizedMode === 'summary_table');

        if (statsSec) statsSec.style.display = showStats ? 'grid' : 'none';
        if (chartSec) chartSec.classList.toggle('hidden', !showChart);
        if (tableSec) tableSec.classList.toggle('hidden', !showTable);

        const activeBtnMap = {
            all: btnAll,
            chart: btnChart,
            summary_table: btnSummaryTable
        };
        const activeBtn = activeBtnMap[normalizedMode] || btnChart;
        if (activeBtn) {
            activeBtn.className = `view-btn flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 ${activeClass}`;
        }

        localStorage.setItem('dashboard_preferred_view', normalizedMode);
        setTimeout(() => {
            [mainChartInstance, compositionChartInstance, izinLemburChartInstance, branchChartInstance, divisionChartInstance].forEach(c => {
                if (c) c.resize();
            });
        }, 80);
    }

    function setActiveFilterTab(filter) {
        document.querySelectorAll('.chart-filter-btn').forEach(btn => {
            btn.classList.remove('bg-white', 'text-emerald-700', 'text-rose-600', 'text-orange-600', 'text-amber-600', 'text-purple-600', 'shadow-xs');
            btn.classList.add('text-gray-500');
            if (btn.dataset.filter === filter) {
                btn.classList.remove('text-gray-500');
                btn.classList.add('bg-white', 'shadow-xs');
                if (filter === 'attendance') btn.classList.add('text-emerald-700');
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
                izinContainer.innerHTML = `<p class="text-xs text-gray-400 text-center py-6 italic">Belum ada data izin yang disetujui pada periode ini.</p>`;
            } else {
                izinContainer.innerHTML = topIzin.slice(0, 5).map((item, idx) => `
                    <div class="flex items-center justify-between p-3 bg-orange-50/60 rounded-xl border border-orange-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full bg-orange-200 text-orange-800 text-xs font-bold flex items-center justify-center shrink-0">${idx + 1}</span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-gray-800 truncate">${escapeHtml(item.name || 'Karyawan')}</p>
                                <p class="text-[10px] text-gray-500 truncate">${escapeHtml(item.division || '-')}</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-orange-700 bg-white px-2.5 py-1 rounded-lg shadow-2xs border border-orange-100 shrink-0">${Number(item.total) || 0} Kali</span>
                    </div>
                `).join('');
            }
        }

        if (lemburContainer) {
            if (!Array.isArray(topLembur) || !topLembur.length) {
                lemburContainer.innerHTML = `<p class="text-xs text-gray-400 text-center py-6 italic">Belum ada data lembur yang disetujui pada periode ini.</p>`;
            } else {
                lemburContainer.innerHTML = topLembur.slice(0, 5).map((item, idx) => `
                    <div class="flex items-center justify-between p-3 bg-purple-50/60 rounded-xl border border-purple-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full bg-purple-200 text-purple-800 text-xs font-bold flex items-center justify-center shrink-0">${idx + 1}</span>
                            <div class="min-w-0">
                                <p class="text-xs md:text-sm font-bold text-gray-800 truncate">${escapeHtml(item.name || 'Karyawan')}</p>
                                <p class="text-[10px] text-gray-500 truncate">${escapeHtml(item.division || '-')}</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-purple-700 bg-white px-2.5 py-1 rounded-lg shadow-2xs border border-purple-100 shrink-0">${Number(item.total) || 0} Kali</span>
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
                    <td colspan="5" class="py-5 text-center text-gray-400 italic">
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
                    <div class="font-bold text-gray-800">${escapeHtml(item.name || 'Karyawan')}</div>
                    <div class="text-[10px] text-gray-400">NIP: ${escapeHtml(item.nip || '-')}</div>
                </td>
                <td class="py-2.5 px-3.5 font-medium text-gray-700">${escapeHtml(item.division || '-')}</td>
                <td class="py-2.5 px-3.5 text-gray-700">${escapeHtml(item.atasan || '-')}</td>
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
                shortLabel: 'TELAT',
                title: 'Perbandingan Divisi — Terlambat',
                subtitle: 'Divisi dengan jumlah keterlambatan tertinggi pada periode terpilih',
                color: '#e11d48',
                bg: 'rgba(225, 29, 72, 0.82)',
                badgeClass: 'text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-rose-500'
            };
        }
        if (filter === 'pulang_cepat') {
            return {
                label: 'Pulang Cepat',
                shortLabel: 'PULANG CEPAT',
                title: 'Perbandingan Divisi — Pulang Cepat',
                subtitle: 'Divisi dengan frekuensi pulang sebelum jadwal shift tertinggi pada periode terpilih',
                color: '#ea580c',
                bg: 'rgba(234, 88, 12, 0.82)',
                badgeClass: 'text-[11px] font-bold text-orange-700 bg-orange-50 border border-orange-200 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-orange-500'
            };
        }
        if (filter === 'izin') {
            return {
                label: 'Izin / Cuti (ACC)',
                shortLabel: 'IZIN',
                title: 'Perbandingan Divisi — Izin & Cuti Disetujui',
                subtitle: 'Divisi dengan jumlah izin/cuti yang sudah di-ACC tertinggi pada periode terpilih',
                color: '#f59e0b',
                bg: 'rgba(245, 158, 11, 0.82)',
                badgeClass: 'text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-amber-500'
            };
        }
        if (filter === 'lembur') {
            return {
                label: 'Lembur (ACC)',
                shortLabel: 'LEMBUR',
                title: 'Perbandingan Divisi — Lembur Disetujui',
                subtitle: 'Divisi dengan aktivitas lembur yang sudah di-ACC tertinggi pada periode terpilih',
                color: '#9333ea',
                bg: 'rgba(147, 51, 234, 0.82)',
                badgeClass: 'text-[11px] font-bold text-purple-700 bg-purple-50 border border-purple-200 px-2.5 py-1 rounded-lg self-start',
                iconClass: 'text-purple-500'
            };
        }
        return {
            label: 'Kehadiran',
            shortLabel: 'HADIR',
            title: 'Perbandingan Divisi — Kehadiran',
            subtitle: 'Divisi dengan akumulasi kehadiran tertinggi pada periode terpilih',
            color: '#059669',
            bg: 'rgba(5, 150, 105, 0.85)',
            badgeClass: 'text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg self-start',
            iconClass: 'text-emerald-700'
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

        if (kpiAtt) kpiAtt.textContent = `${s.attendance_rate ?? 0}%`;
        if (kpiOnTime) kpiOnTime.textContent = `${s.on_time_rate ?? 0}%`;
        if (kpiLate) kpiLate.textContent = `${s.sum_terlambat ?? 0}x`;
        if (kpiEarly) kpiEarly.textContent = `${s.sum_pulang_cepat ?? 0}x`;
        if (kpiIzinLembur) kpiIzinLembur.textContent = `${s.sum_izin ?? 0} / ${s.sum_lembur ?? 0}`;
        if (badgePeriod) badgePeriod.textContent = `${s.day_count ?? 0} Hari • ${s.total_active_users ?? 0} User Aktif`;

        const lOn = document.getElementById('legend-ontime');
        const lLate = document.getElementById('legend-late');
        const lEarly = document.getElementById('legend-early');
        const lIzin = document.getElementById('legend-izin');
        const lLembur = document.getElementById('legend-lembur');
        if (lOn) lOn.textContent = `${comp.tepat_waktu ?? 0}`;
        if (lLate) lLate.textContent = `${comp.terlambat ?? 0}`;
        if (lEarly) lEarly.textContent = `${comp.pulang_cepat ?? 0}`;
        if (lIzin) lIzin.textContent = `${comp.izin ?? 0}`;
        if (lLembur) lLembur.textContent = `${s.sum_lembur ?? 0}`;

        const divTitleEl = document.getElementById('divisionChartTitle');
        const divSubEl = document.getElementById('divisionChartSubtitle');
        const divBadgeEl = document.getElementById('divisionChartBadge');
        if (divTitleEl) {
            divTitleEl.innerHTML = `<span class="material-symbols-outlined ${theme.iconClass} text-lg">groups</span>${escapeHtml(theme.title)}`;
        }
        if (divSubEl) {
            const topDivInfo = (s.top_division_label && s.top_division_label !== '-' && (s.top_division_value ?? 0) > 0)
                ? `Tertinggi: <strong>${escapeHtml(s.top_division_label)}</strong> (${s.top_division_value} ${theme.label.toLowerCase()})`
                : 'Belum ada aktivitas pada kategori ini di periode terpilih';
            divSubEl.innerHTML = `${escapeHtml(theme.subtitle)} • ${topDivInfo}`;
        }
        if (divBadgeEl) {
            divBadgeEl.className = theme.badgeClass;
            divBadgeEl.textContent = theme.label;
        }

        const topLatePerson = topLate[0]?.name
            ? ` Paling sering terlambat: <strong>${escapeHtml(topLate[0].name)}</strong> (${topLate[0].total}x, divisi ${escapeHtml(topLate[0].division || '-')}, atasan ${escapeHtml(topLate[0].atasan || '-')}).`
            : '';

        const mainInsight = document.getElementById('insight-main-chart');
        if (mainInsight) {
            if (filter === 'terlambat') {
                mainInsight.innerHTML = `Selama periode <strong>${s.day_count ?? 0} hari</strong>, tercatat total <strong>${s.sum_terlambat ?? 0} keterlambatan</strong>. Puncak keterlambatan terjadi pada <strong>${s.peak_day_label ?? '-'}</strong>.${topLatePerson}`;
            } else if (filter === 'pulang_cepat') {
                mainInsight.innerHTML = `Selama periode <strong>${s.day_count ?? 0} hari</strong>, tercatat total <strong>${s.sum_pulang_cepat ?? 0} kejadian pulang cepat</strong>. Puncak tertinggi terjadi pada <strong>${s.peak_day_label ?? '-'}</strong> sebanyak <strong>${s.peak_day_value ?? 0} kejadian</strong>.`;
            } else if (filter === 'izin') {
                mainInsight.innerHTML = `Selama periode <strong>${s.day_count ?? 0} hari</strong>, tercatat total <strong>${s.sum_izin ?? 0} pengajuan izin/cuti yang sudah di-ACC</strong>. Puncak tertinggi terjadi pada <strong>${s.peak_day_label ?? '-'}</strong> sebanyak <strong>${s.peak_day_value ?? 0} pengajuan</strong>.`;
            } else if (filter === 'lembur') {
                mainInsight.innerHTML = `Selama periode <strong>${s.day_count ?? 0} hari</strong>, tercatat total <strong>${s.sum_lembur ?? 0} pengajuan lembur yang sudah di-ACC</strong>. Puncak tertinggi terjadi pada <strong>${s.peak_day_label ?? '-'}</strong> sebanyak <strong>${s.peak_day_value ?? 0} pengajuan</strong>.`;
            } else {
                mainInsight.innerHTML = `Rata-rata kehadiran mencapai <strong>${s.avg_hadir ?? 0} user/hari</strong> (<strong>${s.attendance_rate ?? 0}%</strong> dari ${s.total_active_users ?? 0} karyawan &amp; atasan). Tercatat <strong>${s.sum_terlambat ?? 0} terlambat</strong> dan <strong>${s.sum_pulang_cepat ?? 0} pulang cepat</strong>.${topLatePerson}`;
            }
        }

        const compInsight = document.getElementById('insight-composition-chart');
        if (compInsight) {
            const onTimePct = s.on_time_rate ?? 0;
            const statusTone = onTimePct >= 85
                ? 'Kedisiplinan kerja tergolong sangat baik.'
                : (onTimePct >= 70 ? 'Tingkat ketepatan waktu cukup stabil, pantau keterlambatan & pulang cepat.' : 'Perlu perhatian khusus karena rasio keterlambatan / pulang cepat cukup tinggi.');
            compInsight.innerHTML = `Tercatat <strong>${onTimePct}% tepat waktu</strong> (${comp.tepat_waktu ?? 0}), <strong>${comp.terlambat ?? 0} terlambat</strong>, <strong>${comp.pulang_cepat ?? 0} pulang cepat</strong>, <strong>${comp.izin ?? 0} izin (ACC)</strong> &amp; <strong>${s.sum_lembur ?? 0} lembur (ACC)</strong>. ${statusTone}`;
        }

        const ilInsight = document.getElementById('insight-izin-lembur-chart');
        if (ilInsight) {
            ilInsight.innerHTML = `Tercatat <strong>${s.sum_izin ?? 0} izin/cuti</strong> dan <strong>${s.sum_lembur ?? 0} lembur</strong> yang sudah <strong>di-ACC</strong> pada rentang tanggal ini (dihitung berdasarkan tanggal persetujuan).`;
        }

        const branchInsight = document.getElementById('insight-branch-chart');
        if (branchInsight) {
            branchInsight.innerHTML = `Cabang dengan akumulasi kehadiran tertinggi pada periode ini adalah <strong>${s.top_branch_label ?? '-'}</strong> dengan total <strong>${s.top_branch_value ?? 0} kehadiran</strong>. Batang merah menunjukkan terlambat dan oranye menunjukkan pulang cepat.`;
        }
    }

    function renderAllCharts(payload, filter) {
        if (typeof Chart === 'undefined' || !payload) return;

        const labels = payload.labels || [];
        const totals = payload.totals || [];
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

            const endValueBadgePlugin = {
                id: 'endValueBadge',
                afterDatasetsDraw(chart) {
                    const { ctx, chartArea } = chart;
                    chart.data.datasets.forEach((dataset, i) => {
                        const meta = chart.getDatasetMeta(i);
                        if (meta.hidden || !meta.data.length) return;

                        const lastPoint = meta.data[meta.data.length - 1];
                        const lastVal = dataset.data[dataset.data.length - 1] ?? 0;
                        const labelText = `${dataset.shortLabel || dataset.label}: ${lastVal}`;

                        ctx.save();
                        ctx.font = 'bold 10px system-ui, -apple-system, sans-serif';
                        const textWidth = ctx.measureText(labelText).width;
                        const padX = 7;
                        const boxH = 18;
                        const boxW = textWidth + padX * 2;

                        let x = lastPoint.x + 8;
                        if (x + boxW > chartArea.right) {
                            x = lastPoint.x - boxW - 8;
                        }
                        let y = lastPoint.y - boxH / 2;
                        y = Math.max(chartArea.top + 2, Math.min(chartArea.bottom - boxH - 2, y));

                        ctx.beginPath();
                        ctx.setLineDash([3, 3]);
                        ctx.strokeStyle = dataset.borderColor;
                        ctx.lineWidth = 1;
                        ctx.moveTo(chartArea.left, lastPoint.y);
                        ctx.lineTo(lastPoint.x, lastPoint.y);
                        ctx.stroke();
                        ctx.setLineDash([]);

                        ctx.fillStyle = dataset.borderColor;
                        ctx.beginPath();
                        ctx.roundRect(x, y, boxW, boxH, 5);
                        ctx.fill();

                        ctx.fillStyle = '#ffffff';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(labelText, x + padX, y + boxH / 2);
                        ctx.restore();
                    });
                }
            };

            let datasets = [];

            if (filter === 'terlambat') {
                if (titleEl) titleEl.textContent = 'Tren Keterlambatan Harian (Karyawan + Atasan)';
                if (subEl) subEl.textContent = 'Pergerakan harian jumlah karyawan & atasan yang masuk terlambat';
                datasets = [{
                    type: 'line',
                    label: 'Terlambat',
                    shortLabel: 'TELAT',
                    data: terlambats,
                    borderColor: '#e11d48',
                    backgroundColor: 'rgba(225, 29, 72, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#e11d48',
                    tension: 0,
                    fill: true
                }];
            } else if (filter === 'pulang_cepat') {
                if (titleEl) titleEl.textContent = 'Tren Pulang Cepat Harian (Karyawan + Atasan)';
                if (subEl) subEl.textContent = 'Pergerakan harian jumlah karyawan & atasan yang pulang sebelum jadwal shift';
                datasets = [{
                    type: 'line',
                    label: 'Pulang Cepat',
                    shortLabel: 'PULANG CEPAT',
                    data: pulangCepats,
                    borderColor: '#ea580c',
                    backgroundColor: 'rgba(234, 88, 12, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#ea580c',
                    tension: 0,
                    fill: true
                }];
            } else if (filter === 'izin') {
                if (titleEl) titleEl.textContent = 'Tren Pengajuan Izin & Cuti Disetujui (Karyawan + Atasan)';
                if (subEl) subEl.textContent = 'Pergerakan harian izin/cuti yang telah di-ACC (berdasarkan tanggal persetujuan)';
                datasets = [{
                    type: 'line',
                    label: 'Izin / Cuti (ACC)',
                    shortLabel: 'IZIN',
                    data: izins,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#f59e0b',
                    tension: 0,
                    fill: true
                }];
            } else if (filter === 'lembur') {
                if (titleEl) titleEl.textContent = 'Tren Pengajuan Lembur Disetujui (Karyawan + Atasan)';
                if (subEl) subEl.textContent = 'Pergerakan harian lembur yang telah di-ACC (berdasarkan tanggal persetujuan)';
                datasets = [{
                    type: 'line',
                    label: 'Lembur (ACC)',
                    shortLabel: 'LEMBUR',
                    data: lemburs,
                    borderColor: '#9333ea',
                    backgroundColor: 'rgba(147, 51, 234, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#9333ea',
                    tension: 0,
                    fill: true
                }];
            } else {
                if (titleEl) titleEl.textContent = 'Perbandingan Tren Tepat Waktu, Terlambat & Pulang Cepat';
                if (subEl) subEl.textContent = 'Grafik garis komparasi kedisiplinan harian (Karyawan + Atasan)';
                datasets = [
                    {
                        type: 'line',
                        label: 'Tepat Waktu',
                        shortLabel: 'TEPAT',
                        data: tepatWaktus,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.10)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#059669',
                        tension: 0,
                        fill: true
                    },
                    {
                        type: 'line',
                        label: 'Terlambat',
                        shortLabel: 'TELAT',
                        data: terlambats,
                        borderColor: '#e11d48',
                        backgroundColor: 'rgba(225, 29, 72, 0.12)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#e11d48',
                        tension: 0,
                        fill: true
                    },
                    {
                        type: 'line',
                        label: 'Pulang Cepat',
                        shortLabel: 'PLG CEPAT',
                        data: pulangCepats,
                        borderColor: '#ea580c',
                        backgroundColor: 'rgba(234, 88, 12, 0.08)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#ea580c',
                        tension: 0,
                        fill: false
                    }
                ];
            }

            mainChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: datasets
                },
                plugins: [endValueBadgePlugin],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { right: 16 } },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            align: 'start',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                font: { size: 11, weight: 'bold' }
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 10,
                            callbacks: {
                                label: function (context) {
                                    const label = context.dataset.label || '';
                                    const value = Number(context.raw) || 0;
                                    const total = totals[context.dataIndex] || 0;
                                    if (filter === 'attendance' && total > 0) {
                                        const pct = Math.round((value / total) * 100);
                                        return `${label}: ${value} user (${pct}% dari ${total} user)`;
                                    }
                                    return `${label}: ${value} user`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            position: 'right',
                            ticks: {
                                stepSize: 1,
                                precision: 0,
                                font: { size: 10, weight: '600' },
                                color: '#64748b'
                            },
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
                        borderWidth: 2,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const total = compValues.reduce((a, b) => a + b, 0);
                                    const val = Number(context.raw) || 0;
                                    const pct = total > 0 ? Math.round((val / total) * 100) : 0;
                                    return `${context.label}: ${val} (${pct}%)`;
                                }
                            }
                        }
                    }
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
                    labels: labels,
                    datasets: [
                        {
                            label: 'Izin / Cuti (ACC)',
                            data: izins,
                            backgroundColor: 'rgba(245, 158, 11, 0.8)',
                            borderRadius: 6,
                            maxBarThickness: 28
                        },
                        {
                            label: 'Lembur (ACC)',
                            data: lemburs,
                            backgroundColor: 'rgba(147, 51, 234, 0.8)',
                            borderRadius: 6,
                            maxBarThickness: 28
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { usePointStyle: true, font: { size: 11, weight: 'bold' } }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, precision: 0, font: { size: 10 } },
                            grid: { color: '#e2e8f0' }
                        },
                        x: {
                            ticks: { font: { size: 10 } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        const branchCanvas = document.getElementById('branchChart');
        if (branchCanvas) {
            const ctxBranch = branchCanvas.getContext('2d');
            if (branchChartInstance) branchChartInstance.destroy();

            const bData = payload.branches || {};
            const bLabels = bData.labels || [];
            const bHadir = (bData.hadir || []).map(v => Number(v) || 0);
            const bTerlambat = (bData.terlambat || []).map(v => Number(v) || 0);
            const bPulangCepat = (bData.pulang_cepat || []).map(v => Number(v) || 0);
            const maxBranchVal = Math.max(1, ...bHadir, ...bTerlambat, ...bPulangCepat);

            const branchValueLabelPlugin = {
                id: 'branchValueLabel',
                afterDatasetsDraw(chart) {
                    const { ctx } = chart;
                    const labelColors = ['#047857', '#be123c', '#c2410c'];
                    chart.data.datasets.forEach((dataset, datasetIndex) => {
                        const meta = chart.getDatasetMeta(datasetIndex);
                        if (meta.hidden) return;

                        meta.data.forEach((bar, index) => {
                            const val = Number(dataset.data[index]) || 0;
                            if (val <= 0) return;

                            ctx.save();
                            ctx.font = 'bold 10px system-ui, -apple-system, sans-serif';
                            ctx.fillStyle = labelColors[datasetIndex] || '#334155';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'bottom';
                            ctx.fillText(String(val), bar.x, bar.y - 3);
                            ctx.restore();
                        });
                    });
                }
            };

            branchChartInstance = new Chart(ctxBranch, {
                type: 'bar',
                data: {
                    labels: bLabels,
                    datasets: [
                        {
                            label: 'Total Hadir',
                            data: bHadir,
                            backgroundColor: 'rgba(5, 150, 105, 0.85)',
                            borderRadius: 5,
                            maxBarThickness: 16,
                            categoryPercentage: 0.72,
                            barPercentage: 0.82
                        },
                        {
                            label: 'Terlambat',
                            data: bTerlambat,
                            backgroundColor: 'rgba(244, 63, 94, 0.85)',
                            borderRadius: 5,
                            maxBarThickness: 16,
                            categoryPercentage: 0.72,
                            barPercentage: 0.82
                        },
                        {
                            label: 'Pulang Cepat',
                            data: bPulangCepat,
                            backgroundColor: 'rgba(234, 88, 12, 0.85)',
                            borderRadius: 5,
                            maxBarThickness: 16,
                            categoryPercentage: 0.72,
                            barPercentage: 0.82
                        }
                    ]
                },
                plugins: [branchValueLabelPlugin],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 14 } },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'start',
                            labels: { usePointStyle: true, boxWidth: 8, font: { size: 11, weight: 'bold' } }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 10
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxBranchVal + 1,
                            ticks: { stepSize: 1, precision: 0, font: { size: 10, weight: '600' }, color: '#64748b' },
                            grid: { color: '#e2e8f0', borderDash: [4, 4] }
                        },
                        x: {
                            ticks: {
                                font: { size: 10, weight: '700' },
                                color: '#334155',
                                maxRotation: 25,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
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
                : (filter === 'pulang_cepat'
                    ? 'pulang_cepat'
                    : (filter === 'izin' ? 'izin' : (filter === 'lembur' ? 'lembur' : 'hadir')));

            const divLabels = divisionsBreakdown.map(d => d.name || '-');
            const divValues = divisionsBreakdown.map(d => Number(d[metricKey]) || 0);

            divisionChartInstance = new Chart(ctxDiv, {
                type: 'bar',
                data: {
                    labels: divLabels,
                    datasets: [{
                        label: `${theme.label} per Divisi`,
                        data: divValues,
                        backgroundColor: theme.bg,
                        borderRadius: 6,
                        barThickness: 'flex',
                        maxBarThickness: 44,
                        categoryPercentage: 0.45,
                        barPercentage: 0.75
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            align: 'start',
                            labels: { usePointStyle: true, font: { size: 11, weight: 'bold' } }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 10,
                            callbacks: {
                                label: function (context) {
                                    const row = divisionsBreakdown[context.dataIndex] || {};
                                    const val = Number(context.raw) || 0;
                                    return `${theme.label}: ${val} (Hadir: ${row.hadir ?? 0}, Telat: ${row.terlambat ?? 0}, Plg Cepat: ${row.pulang_cepat ?? 0}, Izin ACC: ${row.izin ?? 0}, Lembur ACC: ${row.lembur ?? 0})`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                precision: 0,
                                font: { size: 10, weight: '600' },
                                color: '#64748b'
                            },
                            grid: { color: '#e2e8f0', borderDash: [4, 4] }
                        },
                        x: {
                            ticks: {
                                font: { size: 10, weight: '700' },
                                color: '#334155'
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        updateSummaryAndInsights(payload, filter);
    }

    function syncTableWithFilter(filter, startDate, endDate, divisionId = '') {
        const tableSec = document.getElementById('section-table');
        if (!tableSec) return;

        const params = new URLSearchParams(window.location.search);
        params.set('filter', filter);
        params.set('start_date', startDate);
        params.set('end_date', endDate);
        params.delete('page');
        if (divisionId) {
            params.set('division_id', divisionId);
        } else {
            params.delete('division_id');
        }

        const targetUrl = `${window.location.pathname}?${params.toString()}`;
        fetch(targetUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const freshTable = doc.getElementById('section-table');
                if (freshTable) {
                    tableSec.innerHTML = freshTable.innerHTML;
                }
            })
            .catch(err => console.error('Sync log table error:', err));
    }

    function loadChartData(filter, startDate, endDate, divisionId = '', updateUrl = true, syncTable = true) {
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
                    if (syncTable) {
                        syncTableWithFilter(activeFilter, startDate, endDate, divisionId);
                    }
                } else {
                    alert('Gagal memuat data grafik');
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }

    function changeChartFilter(filter) {
        const startDate = document.getElementById('startDate')?.value || defaultStartDate;
        const endDate = document.getElementById('endDate')?.value || defaultEndDate;
        const divisionId = document.getElementById('divisionFilter')?.value || '';
        loadChartData(filter, startDate, endDate, divisionId, true, false);
    }

    function updateChartWithDateRange() {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        const divisionId = document.getElementById('divisionFilter')?.value || '';
        if (!startDate || !endDate) {
            alert('Tanggal mulai dan akhir harus diisi!');
            return;
        }
        if (startDate > endDate) {
            alert('Tanggal mulai tidak boleh lebih besar dari tanggal akhir!');
            return;
        }
        const urlParams = new URLSearchParams(window.location.search);
        const currentFilter = urlParams.get('filter') || initialFilterType || 'attendance';
        loadChartData(currentFilter, startDate, endDate, divisionId, true, true);
    }

    function resetDateFilter() {
        const now = new Date(new Date().getTime() - timeOffset);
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
        loadChartData(currentFilter, startStr, endStr, '', false, true);

        const url = new URL(window.location.href);
        url.searchParams.delete('start_date');
        url.searchParams.delete('end_date');
        url.searchParams.delete('division_id');
        window.history.pushState({}, '', url);
    }

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll('.stat-mini-bar[data-height]').forEach(bar => {
            const pct = parseFloat(bar.getAttribute('data-height'));
            if (!Number.isNaN(pct)) {
                bar.style.height = `${Math.max(15, Math.min(100, pct))}%`;
            }
        });

        const startDateInput = document.getElementById('startDate');
        const endDateInput = document.getElementById('endDate');
        if (startDateInput && !startDateInput.value) startDateInput.value = defaultStartDate;
        if (endDateInput && !endDateInput.value) endDateInput.value = defaultEndDate;

        renderAllCharts(initialAnalytics, initialFilterType);
        setActiveFilterTab(initialFilterType);

        const savedViewMode = localStorage.getItem('dashboard_preferred_view') || 'chart';
        switchDashboardView(savedViewMode);
    });
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/admin/dashboard/index.blade.php ENDPATH**/ ?>
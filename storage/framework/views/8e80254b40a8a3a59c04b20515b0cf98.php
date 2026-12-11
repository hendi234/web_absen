

<?php $__env->startSection('title', 'Dashboard Sistem'); ?>

<?php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
$materialIcon = [
'bell-alert' => 'notifications_active',
'users' => 'group',
'calendar-days' => 'calendar_month',
'building-office' => 'corporate_fare',
'clock' => 'schedule',
'check-circle' => 'check_circle',
'x-circle' => 'cancel',
'globe' => 'public',
'server' => 'dns',
'shield' => 'security',
'activity' => 'monitoring',
'business_center' => 'business_center',
];

$health = $systemHealth ?? [
'status_label' => 'SISTEM NORMAL',
'db_connected' => true,
'db_latency_ms' => 12,
'app_latency_ms' => 35,
'storage_used_percent' => 50,
'storage_free_gb' => 0,
'log_size_kb' => 0,
'audit_today' => 0,
'trash_count' => 0,
'php_version' => PHP_VERSION,
'laravel_version' => app()->version(),
'environment' => app()->environment(),
'debug_mode' => config('app.debug'),
];

$rolesChartData = $roleDistribution ?? ['labels' => [], 'counts' => []];
$compositionChartData = $recordComposition ?? [
'labels' => ['Akun Terdaftar', 'Master Pegawai', 'Recycle Bin'],
'counts' => [0, 0, 0],
];

$dbBarWidth = !empty($health['db_connected']) ? 100 : 15;
$storageBarWidth = max(0, min(100, (int) ($health['storage_used_percent'] ?? 0)));

$quickShortcuts = [
['label' => 'Audit Log', 'desc' => 'Jejak aktivitas', 'icon' => 'history', 'route' => 'superadmin.audit-log.index',
'badge' => null],
['label' => 'Recycle Bin', 'desc' => 'Soft delete', 'icon' => 'delete_sweep', 'route' => 'superadmin.recycle-bin.index',
'badge' => (int) ($health['trash_count'] ?? 0)],
['label' => 'Backup & Restore', 'desc' => 'Cadangan DB', 'icon' => 'backup', 'route' => 'superadmin.backup.index',
'badge' => null],
['label' => 'Role & Akses', 'desc' => 'Hak akses 1-6', 'icon' => 'admin_panel_settings', 'route' =>
'superadmin.roles.index', 'badge' => null],
['label' => 'Akun Pejabat', 'desc' => 'Kelola user', 'icon' => 'manage_accounts', 'route' => 'superadmin.users.index',
'badge' => null],
['label' => 'Pengaturan', 'desc' => 'Konfigurasi', 'icon' => 'settings', 'route' => 'superadmin.settings.index', 'badge'
=> null],
];
?>

<?php $__env->startSection('content'); ?>
<div id="superadmin-dashboard-root" data-chart-url="<?php echo e(route($routePrefix . 'chart-data')); ?>"
    data-storage-used="<?php echo e($storageBarWidth); ?>" data-role-labels='<?php echo json_encode($rolesChartData["labels"], 15, 512) ?>'
    data-role-counts='<?php echo json_encode($rolesChartData["counts"], 15, 512) ?>' data-comp-labels='<?php echo json_encode($compositionChartData["labels"], 15, 512) ?>'
    data-comp-counts='<?php echo json_encode($compositionChartData["counts"], 15, 512) ?>' class="w-full space-y-5">

    
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">monitoring</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Dashboard Kesehatan &amp; Kinerja
                            Sistem</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            SUPERADMIN IT
                        </span>
                    </div>
                    <p class="mt-1 text-xs sm:text-sm text-emerald-100">
                        Hari ini: <strong class="text-white font-semibold"><?php echo e($tanggal ??
                            \Carbon\Carbon::now()->translatedFormat('d M Y')); ?></strong>
                        pukul <strong class="text-white font-semibold" id="live-clock"><?php echo e($jam ??
                            \Carbon\Carbon::now()->format('H:i:s')); ?></strong>
                        <span class="hidden sm:inline text-emerald-200/70 mx-1.5">&bull;</span>
                        <span class="hidden sm:inline">PHP <?php echo e($health['php_version']); ?> &bull; Laravel <?php echo e($health['laravel_version']); ?></span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3.5 py-2 text-xs font-bold text-emerald-50 backdrop-blur-sm border border-white/15">
                    <span
                        class="h-2 w-2 rounded-full <?php echo e(!empty($health['db_connected']) ? 'bg-emerald-300' : 'bg-rose-300'); ?>"></span>
                    <?php echo e($health['status_label']); ?>

                </span>
            </div>
        </div>
    </div>

    
    <div
        class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-sm flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            
            <div class="relative">
                <button type="button" onclick="toggleCardSettingsMenu()"
                    class="px-3.5 py-2 bg-gray-50 hover:bg-emerald-50 text-gray-700 hover:text-emerald-800 rounded-xl text-xs font-bold transition flex items-center gap-1.5 border border-gray-200 hover:border-emerald-300 cursor-pointer">
                    <span class="material-symbols-outlined text-base text-emerald-700">tune</span>
                    <span>Atur Kartu</span>
                </button>

                <div id="cardSettingsDropdown"
                    class="hidden absolute left-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-gray-200 p-4 z-50 text-left">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-gray-100">
                        <span class="text-xs font-bold text-gray-800">Tampilkan Kartu Sistem</span>
                        <button type="button" onclick="resetCardVisibility()"
                            class="text-[11px] text-emerald-700 font-bold hover:underline cursor-pointer">Reset
                            Semua</button>
                    </div>
                    <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1" id="cardCheckboxesContainer"></div>
                </div>
            </div>

            
            <div class="flex items-center bg-gray-100 p-1 rounded-xl border border-gray-200/80">
                <button type="button" onclick="switchDashboardView('all')" id="btn-view-all"
                    class="view-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">dashboard</span>
                    <span>Semua</span>
                </button>
                <button type="button" onclick="switchDashboardView('chart')" id="btn-view-chart"
                    class="view-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">show_chart</span>
                    <span>Grafik</span>
                </button>
                <button type="button" onclick="switchDashboardView('table')" id="btn-view-table"
                    class="view-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">receipt_long</span>
                    <span>Audit Log</span>
                </button>
            </div>
        </div>

        
        <form method="GET" action="<?php echo e(route($routePrefix . 'dashboard')); ?>"
            class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full xl:w-auto">
            <?php if(request('search')): ?>
            <input type="hidden" name="search" value="<?php echo e(request('search')); ?>">
            <?php endif; ?>

            <div
                class="flex items-center justify-between bg-gray-50 border border-gray-200 rounded-xl px-3 py-1.5 focus-within:ring-2 focus-within:ring-emerald-500/20 focus-within:border-emerald-500 focus-within:bg-white transition text-xs gap-2">
                <input type="date" name="from" value="<?php echo e($from ?? ''); ?>"
                    class="bg-transparent border-0 p-0 focus:ring-0 text-gray-700 font-medium outline-none flex-1 min-w-[100px]">
                <span class="text-gray-400 shrink-0 text-[10px] font-bold uppercase tracking-wider">s/d</span>
                <input type="date" name="to" value="<?php echo e($to ?? ''); ?>"
                    class="bg-transparent border-0 p-0 focus:ring-0 text-gray-700 font-medium outline-none flex-1 min-w-[100px]">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                    class="bg-emerald-700 hover:bg-emerald-800 text-white px-4 h-[34px] rounded-xl text-xs font-bold shadow-2xs transition flex-1 sm:flex-none whitespace-nowrap cursor-pointer">
                    Filter
                </button>
                <?php if(isset($from) || isset($to) || request('search')): ?>
                <a href="<?php echo e(route($routePrefix . 'dashboard')); ?>"
                    class="bg-white border border-gray-200 text-gray-700 px-3 h-[34px] rounded-xl text-xs font-bold hover:bg-gray-50 transition flex items-center justify-center whitespace-nowrap">
                    Reset
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4" id="statsCardsContainer">
        <?php if(isset($stats)): ?>
        <?php $__currentLoopData = $stats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $stat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
        $chartValues = is_array($stat->chart) ? $stat->chart : (array) $stat->chart;
        $chartMax = count($chartValues) > 0 ? max(1, max($chartValues)) : 1;
        $cardSlug = 'stat-card-' . $index;
        ?>
        <div data-card-id="<?php echo e($cardSlug); ?>" data-card-title="<?php echo e($stat->label); ?>"
            class="stat-card bg-white rounded-2xl p-4 shadow-sm border border-gray-200/80 flex flex-col justify-between hover:shadow-md hover:border-emerald-300/80 transition-all duration-200 group">
            <div class="flex justify-between items-start mb-3 gap-2">
                <div class="space-y-0.5 min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block truncate">
                        <?php echo e($stat->label); ?>

                    </span>
                    <h3 class="text-base md:text-lg font-black text-gray-800 tracking-tight truncate">
                        <?php echo e($stat->value); ?>

                    </h3>
                </div>

                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0
                    <?php echo e($stat->color === 'success' ? 'bg-emerald-50 text-emerald-700' : ''); ?>

                    <?php echo e($stat->color === 'warning' ? 'bg-amber-50 text-amber-600' : ''); ?>

                    <?php echo e($stat->color === 'danger' ? 'bg-rose-50 text-rose-600' : ''); ?>

                    <?php echo e($stat->color === 'primary' ? 'bg-emerald-50 text-emerald-800' : ''); ?>

                    <?php echo e($stat->color === 'info' ? 'bg-teal-50 text-teal-700' : ''); ?>">
                    <span class="material-symbols-outlined text-lg">
                        <?php echo e($materialIcon[$stat->icon] ?? 'analytics'); ?>

                    </span>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2.5 border-t border-gray-100">
                <span class="text-[11px] text-gray-500 truncate pr-2"><?php echo e($stat->description); ?></span>
                <div
                    class="w-12 h-5 flex items-end gap-[2px] opacity-70 group-hover:opacity-100 transition-opacity shrink-0">
                    <?php $__currentLoopData = $chartValues; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                    $barHeight = max(15, min(100, (int) round(($val / $chartMax) * 100)));
                    ?>
                    <div data-bar-height="<?php echo e($barHeight); ?>" class="mini-bar w-full rounded-t-sm transition-all duration-300
                        <?php echo e($stat->color === 'success' ? 'bg-emerald-500' : ''); ?>

                        <?php echo e($stat->color === 'warning' ? 'bg-amber-400' : ''); ?>

                        <?php echo e($stat->color === 'danger' ? 'bg-rose-500' : ''); ?>

                        <?php echo e($stat->color === 'primary' ? 'bg-emerald-600' : ''); ?>

                        <?php echo e($stat->color === 'info' ? 'bg-teal-500' : ''); ?>">
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </div>

    
    <div class="bg-white rounded-2xl p-4 md:p-5 shadow-sm border border-gray-200/80">
        <div class="flex items-center justify-between gap-2 mb-3.5">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">
                        Pintasan Modul Sistem &amp; Keamanan
                    </h2>
                    <p class="text-[11px] text-gray-400">Akses cepat administrasi inti SuperAdmin</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
            <?php $__currentLoopData = $quickShortcuts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
            $targetUrl = \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : '#';
            ?>
            <a href="<?php echo e($targetUrl); ?>"
                class="flex items-center justify-between gap-2 p-3 rounded-xl border border-gray-200/80 bg-gray-50/60 hover:bg-emerald-50/70 hover:border-emerald-300 transition group">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div
                        class="w-8 h-8 rounded-lg bg-white border border-gray-200/80 flex items-center justify-center text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition-colors shrink-0">
                        <span class="material-symbols-outlined text-base"><?php echo e($item['icon']); ?></span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-gray-800 truncate"><?php echo e($item['label']); ?></div>
                        <div class="text-[10px] text-gray-400 truncate"><?php echo e($item['desc']); ?></div>
                    </div>
                </div>
                <?php if(!is_null($item['badge']) && $item['badge'] > 0): ?>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black bg-amber-100 text-amber-800 shrink-0">
                    <?php echo e($item['badge']); ?>

                </span>
                <?php endif; ?>
            </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>

    
    <div id="section-chart" class="space-y-5 transition-all duration-300">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            
            <div
                class="lg:col-span-2 bg-white rounded-2xl p-5 md:p-6 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-3">
                        <div>
                            <h4 class="font-bold text-sm lg:text-base text-gray-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-emerald-700">login</span>
                                Tren Aktivitas Login &amp; Jejak Sistem
                            </h4>
                            <p class="text-gray-500 text-xs mt-0.5" id="chartSubtitleText">
                                Memantau aktivitas login masuk ke website dari semua role, catatan audit log, dan
                                pembaruan akun per hari.
                            </p>
                        </div>
                        <div
                            class="flex items-center gap-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-1 rounded-xl text-xs font-bold shrink-0">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            Aktivitas Website
                        </div>
                    </div>

                    <div
                        class="bg-emerald-50/60 border border-emerald-200/70 rounded-xl px-3.5 py-2.5 mb-3 text-[11px] text-gray-700 leading-relaxed">
                        <strong class="text-gray-800">Cara membaca grafik ini:</strong> Garis
                        <span class="font-bold text-indigo-600">Aktivitas Login</span> menunjukkan jumlah login pengguna
                        (semua role) per tanggal; garis
                        <span class="font-bold text-emerald-800">Event Audit Log</span> menunjukkan catatan
                        aksi/perubahan data di sistem; dan garis
                        <span class="font-bold text-teal-700">Update Akun User</span> menunjukkan akun yang diperbarui
                        pada tanggal tersebut.
                    </div>

                    <div class="bg-gray-50/80 rounded-xl p-3 mb-4 border border-gray-200/70">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-center">
                            <div class="flex items-center gap-2">
                                <label for="startDate" class="text-xs font-semibold text-gray-600 w-14">Mulai</label>
                                <input type="date" id="startDate" name="start_date" value="<?php echo e($startDate ?? ''); ?>"
                                    class="flex-1 px-3 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 bg-white text-gray-700 font-medium">
                            </div>
                            <div class="flex items-center gap-2">
                                <label for="endDate" class="text-xs font-semibold text-gray-600 w-14">Sampai</label>
                                <input type="date" id="endDate" name="end_date" value="<?php echo e($endDate ?? ''); ?>"
                                    class="flex-1 px-3 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 bg-white text-gray-700 font-medium">
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 mt-2.5">
                            <button type="button" onclick="resetDateFilter()"
                                class="px-3 py-1 bg-white border border-gray-200 hover:bg-gray-100 text-gray-700 rounded-lg text-xs font-bold transition cursor-pointer">
                                Reset (7 Hari)
                            </button>
                            <button type="button" onclick="updateChartWithDateRange()"
                                class="px-3.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold transition inline-flex items-center gap-1 cursor-pointer">
                                <span class="material-symbols-outlined text-xs">search</span> Terapkan
                            </button>
                        </div>
                    </div>
                </div>

                <div class="h-64 lg:h-72 w-full">
                    <canvas id="systemActivityChart" class="w-full h-full"></canvas>
                </div>

                <div
                    class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                    <div class="flex flex-wrap items-center gap-4">
                        <span>Total Login: <strong class="text-indigo-600" id="totalLoginCount">0</strong></span>
                        <span>Total Audit Log: <strong class="text-gray-800" id="totalAuditCount">0</strong></span>
                        <span>Pembaruan Akun: <strong class="text-emerald-700"
                                id="totalUserActivityCount">0</strong></span>
                    </div>
                    <span class="text-[11px] text-gray-400" id="loginTrackingNote">Data langsung dari database</span>
                </div>
            </div>

            
            <div
                class="bg-white rounded-2xl p-5 md:p-6 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div>
                            <h4 class="font-bold text-sm lg:text-base text-gray-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-emerald-700">monitor_heart</span>
                                Kesehatan Sistem
                            </h4>
                            <p class="text-gray-500 text-xs mt-0.5">
                                Koneksi database, ruang penyimpanan (storage), dan ukuran log aplikasi.
                            </p>
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase border shrink-0
                            <?php echo e($health['db_connected'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'); ?>">
                            <?php echo e($health['status_label']); ?>

                        </span>
                    </div>

                    <div class="space-y-3 my-3">
                        <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/70">
                            <div class="flex justify-between items-center text-xs mb-1.5">
                                <span class="font-semibold text-gray-600">Koneksi Database &amp; Ping</span>
                                <span
                                    class="font-bold <?php echo e($health['db_connected'] ? 'text-emerald-700' : 'text-rose-600'); ?>">
                                    <?php echo e($health['db_connected'] ? 'Terhubung (' . $health['db_latency_ms'] . ' ms)' :
                                    'Terputus'); ?>

                                </span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div data-bar-width="<?php echo e($dbBarWidth); ?>"
                                    class="health-progress-bar <?php echo e($health['db_connected'] ? 'bg-emerald-600' : 'bg-rose-500'); ?> h-2 rounded-full transition-all duration-300">
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/70">
                            <div class="flex justify-between items-center text-xs mb-1.5">
                                <span class="font-semibold text-gray-600">Pemakaian Disk Storage</span>
                                <span
                                    class="font-bold <?php echo e($storageBarWidth >= 85 ? 'text-rose-600' : ($storageBarWidth >= 70 ? 'text-amber-600' : 'text-emerald-700')); ?>">
                                    <?php echo e($storageBarWidth); ?>% Terpakai
                                    <?php if(($health['storage_free_gb'] ?? 0) > 0): ?>
                                    (<?php echo e($health['storage_free_gb']); ?> GB sisa)
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div data-bar-width="<?php echo e($storageBarWidth); ?>"
                                    class="health-progress-bar <?php echo e($storageBarWidth >= 85 ? 'bg-rose-500' : ($storageBarWidth >= 70 ? 'bg-amber-400' : 'bg-emerald-600')); ?> h-2 rounded-full transition-all duration-300">
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/70">
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-semibold text-gray-600">Ukuran File Log (laravel.log)</span>
                                <span class="font-bold text-gray-800"><?php echo e(number_format($health['log_size_kb'], 1)); ?>

                                    KB</span>
                            </div>
                            <div
                                class="flex justify-between items-center text-[11px] text-gray-500 mt-1.5 pt-1.5 border-t border-gray-200/70">
                                <span>Env: <strong class="uppercase text-gray-700"><?php echo e($health['environment']); ?></strong></span>
                                <span>Debug: <strong
                                        class="<?php echo e($health['debug_mode'] ? 'text-amber-600' : 'text-emerald-700'); ?>"><?php echo e($health['debug_mode'] ? 'ON' : 'OFF'); ?></strong></span>
                                <span>Render: <strong class="text-gray-700"><?php echo e($health['app_latency_ms']); ?>

                                        ms</strong></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <p class="text-[11px] text-gray-500 text-center mb-1.5">
                        Ringkasan kapasitas penyimpanan server (bagian hijau = terpakai).
                    </p>
                    <div class="h-32 relative">
                        <canvas id="storageHealthChart" class="w-full h-full"></canvas>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div
                class="bg-white rounded-2xl p-5 md:p-6 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div>
                            <h4 class="font-bold text-sm lg:text-base text-gray-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-emerald-700">admin_panel_settings</span>
                                Distribusi Akun per Role
                            </h4>
                            <p class="text-gray-500 text-xs mt-0.5">
                                Sebaran jumlah akun terdaftar di tiap peran/jabatan pada sistem.
                            </p>
                        </div>
                        <span
                            class="px-2.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-lg text-[10px] font-bold shrink-0">
                            Peran Akun
                        </span>
                    </div>
                </div>

                <div class="h-56 lg:h-60 w-full mt-2">
                    <canvas id="roleDistributionChart" class="w-full h-full"></canvas>
                </div>
            </div>

            <div
                class="bg-white rounded-2xl p-5 md:p-6 shadow-sm border border-gray-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div>
                            <h4 class="font-bold text-sm lg:text-base text-gray-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-amber-600">delete_sweep</span>
                                Komposisi Akun, Pegawai &amp; Recycle Bin
                            </h4>
                            <p class="text-gray-500 text-xs mt-0.5">
                                Perbandingan jumlah akun login, master pegawai, dan data di Recycle Bin.
                            </p>
                        </div>
                        <span
                            class="px-2.5 py-1 bg-amber-50 text-amber-800 border border-amber-200 rounded-lg text-[10px] font-bold shrink-0">
                            Status Data
                        </span>
                    </div>
                </div>

                <div class="h-56 lg:h-60 w-full mt-2">
                    <canvas id="recordCompositionChart" class="w-full h-full"></canvas>
                </div>
            </div>
        </div>
    </div>

    
    <div id="section-table"
        class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden transition-all duration-300">
        <div
            class="p-4 md:p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <div>
                    <h2 class="text-sm md:text-base font-extrabold text-gray-800">
                        Log Aktivitas &amp; Perubahan Sistem (Audit Log)
                    </h2>
                    <p class="text-xs text-gray-400">
                        Catatan pelaku aksi, modul terkait, serta waktu kejadian di sistem
                    </p>
                </div>
            </div>

            <form method="GET" action="<?php echo e(route($routePrefix . 'dashboard')); ?>" class="w-full sm:w-64 relative">
                <?php if(isset($from)): ?> <input type="hidden" name="from" value="<?php echo e($from); ?>"> <?php endif; ?>
                <?php if(isset($to)): ?> <input type="hidden" name="to" value="<?php echo e($to); ?>"> <?php endif; ?>

                <span
                    class="material-symbols-outlined text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 text-base">search</span>
                <input type="text" name="search" value="<?php echo e($search ?? request('search')); ?>"
                    placeholder="Cari aksi, modul, atau user..."
                    class="w-full bg-gray-50/70 border border-gray-200 rounded-xl pl-9 pr-4 py-2 text-xs text-gray-700 outline-none focus:border-emerald-500 focus:bg-white transition">
            </form>
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[820px]">
                <thead>
                    <tr class="bg-emerald-800 text-white text-[11px] font-bold uppercase tracking-wider">
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4">Pelaku / User</th>
                        <th class="py-3.5 px-4">Modul &amp; Aksi</th>
                        <th class="py-3.5 px-4">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs text-gray-600 bg-white">
                    <?php $__empty_1 = true; $__currentLoopData = $auditLogs ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                    $actionText = strtoupper((string) ($log->action ?? 'EVENT'));
                    $actionBadge = 'bg-gray-100 text-gray-700 border-gray-200';
                    if (str_contains($actionText, 'DELETE') || str_contains($actionText, 'HAPUS') ||
                    str_contains($actionText, 'FORCE')) {
                    $actionBadge = 'bg-rose-50 text-rose-700 border-rose-200';
                    } elseif (str_contains($actionText, 'CREATE') || str_contains($actionText, 'STORE') ||
                    str_contains($actionText, 'RESTORE')) {
                    $actionBadge = 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    } elseif (str_contains($actionText, 'UPDATE') || str_contains($actionText, 'EDIT') ||
                    str_contains($actionText, 'LOGIN')) {
                    $actionBadge = 'bg-teal-50 text-teal-800 border-teal-200';
                    }
                    ?>
                    <tr class="hover:bg-emerald-50/30 transition-colors">
                        <td class="py-3 px-4 whitespace-nowrap text-gray-500 font-medium">
                            <?php echo e(!empty($log->created_at) ? \Carbon\Carbon::parse($log->created_at)->translatedFormat('d M
                            Y H:i:s') : '-'); ?>

                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-800"><?php echo e($log->actor_name ?? 'Sistem'); ?></span>
                                <span class="text-[10px] text-gray-400">
                                    <?php echo e(!empty($log->actor_nip) ? 'NIP: ' . $log->actor_nip :
                                    (!empty($log->actor_role_id) ? 'Role #' . $log->actor_role_id : 'Internal')); ?>

                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 text-gray-700">
                                    <?php echo e($log->module ?? 'system'); ?>

                                </span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border <?php echo e($actionBadge); ?>">
                                    <?php echo e($log->action ?? 'ACTIVITY'); ?>

                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-gray-600 max-w-md">
                            <?php echo e($log->description ?? $log->message ?? '-'); ?>

                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="4" class="text-center py-10 text-gray-400 font-medium text-xs">
                            Belum ada data audit log pada periode / filter ini.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const dashboardRoot = document.getElementById('superadmin-dashboard-root');
    const chartUrl = dashboardRoot ? dashboardRoot.dataset.chartUrl : '';
    const storageUsedPercent = dashboardRoot ? Number(dashboardRoot.dataset.storageUsed || 0) : 0;
    const storageFreePercent = Math.max(0, 100 - storageUsedPercent);

    function parseJsonDataset(attrName, fallback = []) {
        if (!dashboardRoot) return fallback;
        try {
            const raw = dashboardRoot.getAttribute(attrName);
            const parsed = JSON.parse(raw || '[]');
            return Array.isArray(parsed) ? parsed : fallback;
        } catch (e) {
            return fallback;
        }
    }

    const roleLabels = parseJsonDataset('data-role-labels', []);
    const roleCounts = parseJsonDataset('data-role-counts', []);
    const compLabels = parseJsonDataset('data-comp-labels', ['Akun Terdaftar', 'Master Pegawai', 'Recycle Bin']);
    const compCounts = parseJsonDataset('data-comp-counts', [0, 0, 0]);

    function applyDynamicDimensions() {
        document.querySelectorAll('.mini-bar[data-bar-height]').forEach(el => {
            const h = Number(el.getAttribute('data-bar-height') || 15);
            el.style.height = `${Math.max(15, Math.min(100, h))}%`;
        });

        document.querySelectorAll('.health-progress-bar[data-bar-width]').forEach(el => {
            const w = Number(el.getAttribute('data-bar-width') || 0);
            el.style.width = `${Math.max(0, Math.min(100, w))}%`;
        });
    }

    function toggleCardSettingsMenu() {
        const dropdown = document.getElementById('cardSettingsDropdown');
        if (dropdown) dropdown.classList.toggle('hidden');
    }

    window.addEventListener('click', function (e) {
        const dropdown = document.getElementById('cardSettingsDropdown');
        if (!dropdown) return;
        const button = e.target.closest('button');
        if (!dropdown.contains(e.target) && (!button || !button.getAttribute('onclick')?.includes('toggleCardSettingsMenu'))) {
            dropdown.classList.add('hidden');
        }
    });

    function initCardVisibilityManager() {
        const cards = document.querySelectorAll('.stat-card');
        const container = document.getElementById('cardCheckboxesContainer');
        if (!container) return;

        container.innerHTML = '';
        let savedSettings = JSON.parse(localStorage.getItem('superadmin_dashboard_cards_visibility') || '{}');

        cards.forEach((card) => {
            const cardId = card.getAttribute('data-card-id');
            const cardTitle = card.getAttribute('data-card-title');

            if (savedSettings[cardId] === undefined) {
                savedSettings[cardId] = true;
            }

            if (savedSettings[cardId]) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }

            const label = document.createElement('label');
            label.className = "flex items-center gap-2.5 text-xs text-gray-700 cursor-pointer hover:bg-gray-50 p-1.5 rounded-lg transition";
            label.innerHTML = `
                <input type="checkbox" data-card-target="${cardId}" ${savedSettings[cardId] ? 'checked' : ''}
                    class="rounded border-gray-300 text-emerald-700 focus:ring-emerald-600 w-4 h-4">
                <span class="font-medium truncate">${cardTitle}</span>
            `;

            const checkbox = label.querySelector('input');
            checkbox.addEventListener('change', function () {
                savedSettings[cardId] = this.checked;
                localStorage.setItem('superadmin_dashboard_cards_visibility', JSON.stringify(savedSettings));
                card.classList.toggle('hidden', !this.checked);
            });

            container.appendChild(label);
        });
    }

    function resetCardVisibility() {
        localStorage.removeItem('superadmin_dashboard_cards_visibility');
        initCardVisibilityManager();
    }

    function switchDashboardView(mode) {
        const chartSec = document.getElementById('section-chart');
        const tableSec = document.getElementById('section-table');
        const btnAll = document.getElementById('btn-view-all');
        const btnChart = document.getElementById('btn-view-chart');
        const btnTable = document.getElementById('btn-view-table');

        const activeClass = "bg-white text-emerald-800 shadow-2xs";
        const inactiveClass = "text-gray-500 hover:text-gray-800 bg-transparent shadow-none";

        [btnAll, btnChart, btnTable].forEach(btn => {
            if (btn) {
                btn.className = `view-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer ${inactiveClass}`;
            }
        });

        if (mode === 'chart') {
            chartSec?.classList.remove('hidden');
            tableSec?.classList.add('hidden');
            if (btnChart) btnChart.className = `view-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer ${activeClass}`;
        } else if (mode === 'table') {
            chartSec?.classList.add('hidden');
            tableSec?.classList.remove('hidden');
            if (btnTable) btnTable.className = `view-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer ${activeClass}`;
        } else {
            chartSec?.classList.remove('hidden');
            tableSec?.classList.remove('hidden');
            if (btnAll) btnAll.className = `view-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer ${activeClass}`;
        }

        localStorage.setItem('superadmin_dashboard_preferred_view', mode);
        setTimeout(() => { window.dispatchEvent(new Event('resize')); }, 100);
    }

    let systemActivityChartInstance = null;
    let storageHealthChartInstance = null;
    let roleDistributionChartInstance = null;
    let recordCompositionChartInstance = null;

    function renderSystemActivityChart(labels, auditData, userActivityData, loginData, hasAuditTable, hasLoginTracking) {
        const canvas = document.getElementById('systemActivityChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        if (systemActivityChartInstance) {
            systemActivityChartInstance.destroy();
        }

        const safeLoginData = Array.isArray(loginData) ? loginData : [];
        const totalLogin = safeLoginData.reduce((a, b) => a + b, 0);
        const totalAudit = auditData.reduce((a, b) => a + b, 0);
        const totalUserAct = userActivityData.reduce((a, b) => a + b, 0);

        const loginEl = document.getElementById('totalLoginCount');
        const auditEl = document.getElementById('totalAuditCount');
        const userActEl = document.getElementById('totalUserActivityCount');
        const noteEl = document.getElementById('loginTrackingNote');

        if (loginEl) loginEl.innerText = totalLogin.toLocaleString('id-ID');
        if (auditEl) auditEl.innerText = totalAudit.toLocaleString('id-ID');
        if (userActEl) userActEl.innerText = totalUserAct.toLocaleString('id-ID');

        if (noteEl) {
            noteEl.innerText = hasLoginTracking
                ? 'Sumber: Riwayat login & database sistem'
                : 'Tabel audit_logs belum tersedia untuk mencatat riwayat login';
        }

        const datasets = [
            {
                label: 'Aktivitas Login',
                data: safeLoginData,
                backgroundColor: 'rgba(79, 70, 229, 0.12)',
                borderColor: 'rgb(79, 70, 229)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.35,
                pointBackgroundColor: 'rgb(79, 70, 229)',
                pointRadius: 4,
                pointHoverRadius: 6
            }
        ];

        if (hasAuditTable) {
            datasets.push({
                label: 'Event Audit Log',
                data: auditData,
                backgroundColor: 'rgba(5, 150, 105, 0.10)',
                borderColor: 'rgb(5, 150, 105)',
                borderWidth: 2.2,
                fill: false,
                tension: 0.35,
                pointBackgroundColor: 'rgb(5, 150, 105)',
                pointRadius: 3.5,
                pointHoverRadius: 5.5
            });
        }

        datasets.push({
            label: 'Update Akun User',
            data: userActivityData,
            backgroundColor: 'rgba(13, 148, 136, 0.08)',
            borderColor: 'rgb(13, 148, 136)',
            borderWidth: 2,
            borderDash: [4, 4],
            fill: false,
            tension: 0.35,
            pointBackgroundColor: 'rgb(13, 148, 136)',
            pointRadius: 3.5,
            pointHoverRadius: 5.5
        });

        systemActivityChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            boxWidth: 12,
                            font: { size: 11, weight: 'bold' }
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            font: { size: 10 }
                        },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {
                            maxRotation: 35,
                            minRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 10,
                            font: { size: 10 }
                        }
                    }
                }
            }
        });
    }

    function renderStorageHealthChart() {
        const canvas = document.getElementById('storageHealthChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        if (storageHealthChartInstance) {
            storageHealthChartInstance.destroy();
        }

        storageHealthChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Disk Terpakai (%)', 'Disk Tersedia (%)'],
                datasets: [{
                    data: [storageUsedPercent, storageFreePercent],
                    backgroundColor: [
                        storageUsedPercent >= 85 ? '#ef4444' : (storageUsedPercent >= 70 ? '#f59e0b' : '#059669'),
                        '#e5e7eb'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            font: { size: 10 }
                        }
                    }
                }
            }
        });
    }

    function renderRoleDistributionChart() {
        const canvas = document.getElementById('roleDistributionChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        if (roleDistributionChartInstance) {
            roleDistributionChartInstance.destroy();
        }

        roleDistributionChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: roleLabels,
                datasets: [{
                    label: 'Jumlah Akun',
                    data: roleCounts,
                    backgroundColor: [
                        '#065f46',
                        '#059669',
                        '#0d9488',
                        '#d97706',
                        '#4f46e5',
                        '#0284c7'
                    ],
                    borderRadius: 8,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 10 } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    }
                }
            }
        });
    }

    function renderRecordCompositionChart() {
        const canvas = document.getElementById('recordCompositionChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        if (recordCompositionChartInstance) {
            recordCompositionChartInstance.destroy();
        }

        recordCompositionChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: compLabels,
                datasets: [{
                    label: 'Jumlah Data',
                    data: compCounts,
                    backgroundColor: ['#059669', '#0d9488', '#f59e0b'],
                    borderRadius: 8,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 10 } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    }
                }
            }
        });
    }

    function loadChartData(startDate, endDate) {
        if (!chartUrl) return;
        const params = new URLSearchParams({ start_date: startDate, end_date: endDate });
        fetch(`${chartUrl}?${params.toString()}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => response.json())
            .then(res => {
                if (res.success) {
                    renderSystemActivityChart(
                        res.labels || [],
                        res.audit_data || [],
                        res.user_activity_data || [],
                        res.login_data || [],
                        Boolean(res.has_audit_table),
                        Boolean(res.has_login_tracking)
                    );
                }
            })
            .catch(err => console.error('Error loading system chart:', err));
    }

    function updateChartWithDateRange() {
        const startDate = document.getElementById('startDate')?.value;
        const endDate = document.getElementById('endDate')?.value;
        if (!startDate || !endDate) {
            alert('Tanggal mulai dan tanggal akhir harus diisi.');
            return;
        }
        loadChartData(startDate, endDate);
    }

    function resetDateFilter() {
        const today = new Date();
        const sevenDaysAgo = new Date();
        sevenDaysAgo.setDate(today.getDate() - 6);

        const startInput = document.getElementById('startDate');
        const endInput = document.getElementById('endDate');

        if (startInput) startInput.value = sevenDaysAgo.toISOString().split('T')[0];
        if (endInput) endInput.value = today.toISOString().split('T')[0];

        if (startInput && endInput) {
            loadChartData(startInput.value, endInput.value);
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        applyDynamicDimensions();
        initCardVisibilityManager();

        const savedViewMode = localStorage.getItem('superadmin_dashboard_preferred_view') || 'all';
        switchDashboardView(savedViewMode);

        const startDateInput = document.getElementById('startDate');
        const endDateInput = document.getElementById('endDate');

        if (startDateInput && endDateInput) {
            const today = new Date();
            const sevenDaysAgo = new Date();
            sevenDaysAgo.setDate(today.getDate() - 6);

            if (!startDateInput.value) startDateInput.value = sevenDaysAgo.toISOString().split('T')[0];
            if (!endDateInput.value) endDateInput.value = today.toISOString().split('T')[0];

            loadChartData(startDateInput.value, endDateInput.value);
        }

        renderStorageHealthChart();
        renderRoleDistributionChart();
        renderRecordCompositionChart();

        setInterval(() => {
            const timeElement = document.getElementById('live-clock');
            if (timeElement) {
                const now = new Date();
                timeElement.innerText = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                }).replace(/\./g, ':');
            }
        }, 1000);
    });
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/superadmin/dashboard/index.blade.php ENDPATH**/ ?>
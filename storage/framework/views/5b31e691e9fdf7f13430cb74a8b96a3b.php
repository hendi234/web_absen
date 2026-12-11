<?php $__env->startSection('title', 'Monitoring Time Off (Read-Only)'); ?>

<?php $__env->startSection('content'); ?>
<?php
$routePrefix = request()->routeIs('superadmin.*') ? 'superadmin' : 'admin';

$totalAll = $totalRequestsCount ?? 0;
$pendingTotal = $pendingCount ?? 0;
$approvedTotal = $approvedCount ?? 0;
$rejectedTotal = $rejectedCount ?? 0;

$perPageOptions = $allowedPerPage ?? [10, 25, 50, 100];
$currentPerPage = $perPage ?? (int) request('per_page', 10);

$trendJson = json_encode($chartTrendData ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$statusLabelsId = [
'approved' => 'DISETUJUI',
'rejected' => 'DITOLAK',
'pending' => 'MENUNGGU',
];
?>

<div id="timeoff-monitoring-root" data-trend="<?php echo e($trendJson); ?>" class="w-full space-y-5">

    
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">event_available</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Monitoring Cuti &amp; Izin</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            HRD / ADMIN READ-ONLY
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Tampilan pantau pengajuan cuti &amp; izin, tren persetujuan, serta pengelolaan saldo cuti
                        karyawan.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="<?php echo e(route($routePrefix . '.time-off-monitoring.balances')); ?>"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                    Kelola Saldo Cuti
                </a>
            </div>
        </div>
    </div>

    <?php if(session('success')): ?>
    <div
        class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3.5 rounded-2xl text-sm font-medium shadow-sm">
        <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
        <span><?php echo e(session('success')); ?></span>
    </div>
    <?php endif; ?>

    
    <div class="border-b border-gray-200">
        <nav class="-mb-px flex items-center gap-6">
            <a href="<?php echo e(route($routePrefix . '.time-off-monitoring.index')); ?>"
                class="border-b-2 border-emerald-700 py-2.5 px-1 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">
                <span class="material-symbols-outlined text-base">list_alt</span>
                <span>Daftar Pengajuan</span>
            </a>
            <a href="<?php echo e(route($routePrefix . '.time-off-monitoring.balances')); ?>"
                class="border-b-2 border-transparent hover:border-gray-300 py-2.5 px-1 inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-800 transition">
                <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                <span>Kelola Saldo Cuti (CT)</span>
            </a>
        </nav>
    </div>

    
    <form method="GET"
        class="bg-white rounded-2xl p-3.5 border border-gray-200/80 shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center gap-2.5">
        <input type="hidden" name="per_page" value="<?php echo e($currentPerPage); ?>">

        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                <span class="material-symbols-outlined text-base">search</span>
            </span>
            <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Cari nama atau alasan..."
                class="w-full pl-9 pr-3.5 py-2 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:bg-white transition">
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
            <input type="date" name="start_date" value="<?php echo e($startDate); ?>"
                class="px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-medium text-gray-700 focus:outline-none focus:border-emerald-500">

            <input type="date" name="end_date" value="<?php echo e($endDate); ?>"
                class="px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-medium text-gray-700 focus:outline-none focus:border-emerald-500">

            <select name="status"
                class="w-full sm:w-auto px-3.5 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm font-medium text-gray-700 focus:outline-none focus:border-emerald-500">
                <option value="all" <?php echo e(request('status', 'all' )==='all' ? 'selected' : ''); ?>>Semua Status</option>
                <option value="pending" <?php echo e(request('status')==='pending' ? 'selected' : ''); ?>>Menunggu</option>
                <option value="approved" <?php echo e(request('status')==='approved' ? 'selected' : ''); ?>>Disetujui</option>
                <option value="rejected" <?php echo e(request('status')==='rejected' ? 'selected' : ''); ?>>Ditolak</option>
            </select>

            <?php if(!empty($divisions) && $divisions->isNotEmpty()): ?>
            <select name="division_id"
                class="w-full sm:w-auto px-3.5 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm font-medium text-gray-700 focus:outline-none focus:border-emerald-500">
                <option value="all" <?php echo e(request('division_id', 'all' )==='all' ? 'selected' : ''); ?>>Pilih Divisi</option>
                <?php $__currentLoopData = $divisions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $div): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($div->id); ?>" <?php echo e((string) request('division_id')===(string) $div->id ? 'selected' : ''); ?>>
                    <?php echo e($div->name); ?>

                </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php endif; ?>

            <button type="submit"
                class="w-full sm:w-auto px-6 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold shadow-2xs transition cursor-pointer">
                Filter
            </button>

            <?php if((request('search') || request('status', 'all') !== 'all' || request('division_id', 'all') !== 'all' ||
            request('start_date') || request('end_date') || (int) request('per_page', 10) !== 10)): ?>
            <a href="<?php echo e(route($routePrefix . '.time-off-monitoring.index')); ?>"
                class="px-3.5 py-2 rounded-xl bg-white border border-gray-200 hover:bg-gray-50 text-gray-600 text-xs font-bold transition text-center">
                Reset
            </a>
            <?php endif; ?>
        </div>
    </form>

    
    <div class="bg-white rounded-2xl p-5 border border-gray-200/80 shadow-sm flex flex-col justify-between w-full">
        <div>
            <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-base font-extrabold text-gray-800 tracking-tight">
                        Perbandingan Tren Disetujui vs Ditolak
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Grafik garis komparasi harian pengajuan cuti &amp; izin (Disetujui vs Ditolak)
                    </p>
                </div>

                <span id="badge-timeoff-period"
                    class="px-3 py-1 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 shrink-0">
                    <?php echo e($chartTrendData['summary']['day_count'] ?? 7); ?> Hari Terpilih
                </span>
            </div>

            <div class="h-64 relative">
                <canvas id="timeOffTrendChart" class="w-full h-full"></canvas>
            </div>
        </div>

        <div class="mt-4 bg-emerald-50/50 border border-emerald-200/70 rounded-xl p-3.5 flex items-start gap-2.5">
            <span class="material-symbols-outlined text-emerald-700 text-lg shrink-0 mt-0.5">insights</span>
            <p id="insight-timeoff-trend" class="text-xs text-gray-700 leading-relaxed">
                Memuat ringkasan tren pengajuan cuti &amp; izin...
            </p>
        </div>
    </div>

    
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div
            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 shadow-sm">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Total Pengajuan</p>
                <p class="mt-1 text-2xl font-extrabold text-gray-800"><?php echo e($totalAll); ?></p>
            </div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-2xs">
                <span class="material-symbols-outlined text-lg">event_note</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-amber-100 bg-amber-50/40 p-4 shadow-sm">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Sedang Diproses</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-700"><?php echo e($pendingTotal); ?></p>
            </div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500 text-white shadow-2xs">
                <span class="material-symbols-outlined text-lg">schedule</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-teal-100 bg-teal-50/40 p-4 shadow-sm">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Disetujui</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-700"><?php echo e($approvedTotal); ?></p>
            </div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-600 text-white shadow-2xs">
                <span class="material-symbols-outlined text-lg">check_circle</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-rose-100 bg-rose-50/40 p-4 shadow-sm">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Ditolak</p>
                <p class="mt-1 text-2xl font-extrabold text-rose-600"><?php echo e($rejectedTotal); ?></p>
            </div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-600 text-white shadow-2xs">
                <span class="material-symbols-outlined text-lg">cancel</span>
            </div>
        </div>
    </div>

    
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden w-full">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-extrabold text-gray-800">Daftar Pengajuan Terkini</h2>
                <?php if(method_exists($requests, 'total') && $requests->total() > 0): ?>
                <p class="text-[11px] text-gray-400">
                    Menampilkan <?php echo e($requests->firstItem()); ?>–<?php echo e($requests->lastItem()); ?> dari <?php echo e($requests->total()); ?>

                    data
                </p>
                <?php endif; ?>
            </div>

            <form method="GET" class="flex items-center gap-2 text-xs">
                <?php if(request('search')): ?> <input type="hidden" name="search" value="<?php echo e(request('search')); ?>"> <?php endif; ?>
                <?php if(request('start_date')): ?> <input type="hidden" name="start_date" value="<?php echo e(request('start_date')); ?>">
                <?php endif; ?>
                <?php if(request('end_date')): ?> <input type="hidden" name="end_date" value="<?php echo e(request('end_date')); ?>"> <?php endif; ?>
                <?php if(request('status')): ?> <input type="hidden" name="status" value="<?php echo e(request('status')); ?>"> <?php endif; ?>
                <?php if(request('division_id')): ?> <input type="hidden" name="division_id"
                    value="<?php echo e(request('division_id')); ?>"> <?php endif; ?>

                <label for="perPageSelect" class="font-semibold text-gray-500 whitespace-nowrap">Tampilkan:</label>
                <select id="perPageSelect" name="per_page" onchange="this.form.submit()"
                    class="px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-bold text-gray-700 focus:outline-none focus:border-emerald-500 cursor-pointer">
                    <?php $__currentLoopData = $perPageOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($opt); ?>" <?php echo e((int) $currentPerPage===(int) $opt ? 'selected' : ''); ?>>
                        <?php echo e($opt); ?> / hal
                    </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead>
                    <tr class="bg-emerald-800 text-white">
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider whitespace-nowrap">
                            Karyawan</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider whitespace-nowrap">
                            Divisi</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider whitespace-nowrap">
                            Jenis</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider whitespace-nowrap">
                            Periode</th>
                        <th
                            class="px-4 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider whitespace-nowrap">
                            Status</th>
                        <th
                            class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider whitespace-nowrap">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <?php $__empty_1 = true; $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                    $start = $item->start_date ? \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') :
                    '-';
                    $end = $item->end_date ? \Carbon\Carbon::parse($item->end_date)->translatedFormat('d M Y') : $start;
                    $periodeText = $start === $end ? $start : "{$start} s/d {$end}";
                    $durasiText = ($item->total_days ?? 1) . ' hr';
                    $statusKey = strtolower((string) $item->status);
                    $statusTextId = $statusLabelsId[$statusKey] ?? strtoupper((string) $item->status);
                    ?>
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="px-4 py-3.5 text-xs font-bold text-gray-800 uppercase whitespace-nowrap">
                            <?php echo e($item->employes->name ?? '-'); ?>

                        </td>
                        <td class="px-4 py-3.5 text-xs font-medium text-gray-600 whitespace-nowrap">
                            <?php echo e($item->employes->division->name ?? '-'); ?>

                        </td>
                        <td class="px-4 py-3.5 text-xs text-gray-700 font-medium whitespace-nowrap">
                            <?php echo e(optional($item->leaveType)->name ?? $item->leave_type ?? '-'); ?>

                        </td>
                        <td class="px-4 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                            <span class="font-medium text-gray-700"><?php echo e($periodeText); ?></span>
                            <span class="text-[11px] text-gray-400 ml-1">(<?php echo e($durasiText); ?>)</span>
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <span
                                class="px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wide <?php echo e($statusKey === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($statusKey === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800')); ?>">
                                <?php echo e($statusTextId); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-center whitespace-nowrap">
                            <a href="<?php echo e(route($routePrefix . '.time-off-monitoring.show', $item->id)); ?>"
                                class="inline-block px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold transition">
                                Detail
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-xs text-gray-400">
                            Tidak ada data cuti &amp; izin.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if(method_exists($requests, 'hasPages') && $requests->hasPages()): ?>
        <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/40">
            <?php echo e($requests->links()); ?>

        </div>
        <?php endif; ?>
    </div>
</div>

<?php $__env->startPush('scripts'); ?>
<script>
    (function () {
        if (window.__timeOffMonitoringScriptLoaded) {
            if (typeof window.__initTimeOffMonitoringChart === 'function') {
                window.__initTimeOffMonitoringChart();
            }
            return;
        }
        window.__timeOffMonitoringScriptLoaded = true;

        function ensureChartJs(callback) {
            if (typeof window.Chart !== 'undefined') {
                callback();
                return;
            }

            const existingScript = document.querySelector('script[data-chartjs-loader="true"]');
            if (existingScript) {
                existingScript.addEventListener('load', callback, { once: true });
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
            script.async = true;
            script.setAttribute('data-chartjs-loader', 'true');
            script.onload = callback;
            document.head.appendChild(script);
        }

        function drawRoundedRect(ctx, x, y, w, h, r) {
            if (typeof ctx.roundRect === 'function') {
                ctx.beginPath();
                ctx.roundRect(x, y, w, h, r);
                ctx.fill();
                return;
            }
            const radius = Math.min(r, w / 2, h / 2);
            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.arcTo(x + w, y, x + w, y + h, radius);
            ctx.arcTo(x + w, y + h, x, y + h, radius);
            ctx.arcTo(x, y + h, x, y, radius);
            ctx.arcTo(x, y, x + w, y, radius);
            ctx.closePath();
            ctx.fill();
        }

        function renderTimeOffTrendChart(payload) {
            const canvas = document.getElementById('timeOffTrendChart');
            if (!canvas || typeof window.Chart === 'undefined' || !payload) return;

            if (window.__timeOffTrendChartInstance) {
                window.__timeOffTrendChartInstance.destroy();
                window.__timeOffTrendChartInstance = null;
            }

            const labels = payload.labels || [];
            const approvedData = (payload.approved || []).map(v => Number(v) || 0);
            const rejectedData = (payload.rejected || []).map(v => Number(v) || 0);
            const summary = payload.summary || {};

            const insightEl = document.getElementById('insight-timeoff-trend');
            if (insightEl) {
                insightEl.innerHTML =
                    `Selama <strong>${summary.day_count ?? 0} hari</strong>, tercatat <strong>${summary.sum_approved ?? 0} pengajuan disetujui</strong> (rata-rata <strong>${summary.avg_approved ?? 0}/hari</strong>, puncak pada <strong>${summary.peak_acc_label ?? '-'}</strong> sebanyak <strong>${summary.peak_acc_value ?? 0}</strong>) dan <strong>${summary.sum_rejected ?? 0} pengajuan ditolak</strong>.`;
            }

            const endValueBadgePlugin = {
                id: 'endValueBadgeTimeOff',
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
                        drawRoundedRect(ctx, x, y, boxW, boxH, 5);

                        ctx.fillStyle = '#ffffff';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(labelText, x + padX, y + boxH / 2);
                        ctx.restore();
                    });
                }
            };

            window.__timeOffTrendChartInstance = new window.Chart(canvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            type: 'line',
                            label: 'Disetujui',
                            shortLabel: 'DISETUJUI',
                            data: approvedData,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.12)',
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#059669',
                            tension: 0.35,
                            fill: true
                        },
                        {
                            type: 'line',
                            label: 'Ditolak',
                            shortLabel: 'DITOLAK',
                            data: rejectedData,
                            borderColor: '#e11d48',
                            backgroundColor: 'rgba(225, 29, 72, 0.12)',
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#e11d48',
                            tension: 0.35,
                            fill: true
                        }
                    ]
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
                            cornerRadius: 10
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

        window.__initTimeOffMonitoringChart = function () {
            const root = document.getElementById('timeoff-monitoring-root');
            if (!root) return;

            ensureChartJs(function () {
                try {
                    const payload = JSON.parse(root.getAttribute('data-trend') || '{}');
                    renderTimeOffTrendChart(payload);
                } catch (e) {
                    console.error(e);
                }
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', window.__initTimeOffMonitoringChart, { once: true });
        } else {
            window.__initTimeOffMonitoringChart();
        }
    })();
</script>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/admin/time-off-monitoring/index.blade.php ENDPATH**/ ?>
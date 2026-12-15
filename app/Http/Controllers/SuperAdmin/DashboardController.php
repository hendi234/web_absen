<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    protected function hasAuditLogsTable(): bool
    {
        return (bool) Cache::remember('schema_has_audit_logs', 300, fn () => Schema::hasTable('audit_logs'));
    }
    protected function getSoftDeletedCount(): int
    {
        $total = 0;

        $models = [
            User::class,
            Employe::class,
        ];

        foreach ($models as $modelClass) {
            if (class_exists($modelClass) && method_exists($modelClass, 'onlyTrashed')) {
                $total += (int) $modelClass::onlyTrashed()->count();
            }
        }

        return $total;
    }

    protected function getRoleDistribution(): array
    {
        $defaultNames = [
            1 => 'SuperAdmin',
            2 => 'Admin HRD',
            3 => 'Management / Owner',
            4 => 'Atasan / Manager',
            5 => 'Karyawan',
            6 => 'Finance',
        ];

        $roleRows = DB::table('roles')->get();
        foreach ($roleRows as $roleRow) {
            $id = (int) ($roleRow->id ?? 0);
            $label = $roleRow->name ?? $roleRow->nama_role ?? $roleRow->title ?? null;
            if ($id > 0 && $label) {
                $defaultNames[$id] = (string) $label;
            }
        }

        $grouped = User::query()
            ->select('id_roles', DB::raw('COUNT(*) as total'))
            ->groupBy('id_roles')
            ->orderBy('id_roles')
            ->get();

        $labels = [];
        $counts = [];

        foreach ($grouped as $item) {
            $roleId = (int) ($item->id_roles ?? 0);
            $labels[] = $defaultNames[$roleId] ?? ('Role #' . $roleId);
            $counts[] = (int) $item->total;
        }

        return [
            'labels' => $labels,
            'counts' => $counts,
        ];
    }

    protected function getSystemHealthMetrics(): array
    {
        $dbConnected = false;
        $dbLatencyMs = 0;

        try {
            $startDb = microtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = (int) round((microtime(true) - $startDb) * 1000);
            $dbConnected = true;
        } catch (\Throwable $e) {
            $dbConnected = false;
            $dbLatencyMs = 0;
        }

        $storagePath = storage_path();
        $totalSpace = @disk_total_space($storagePath) ?: 0;
        $freeSpace = @disk_free_space($storagePath) ?: 0;
        $usedPercent = 0;

        if ($totalSpace > 0) {
            $usedPercent = (int) round((($totalSpace - $freeSpace) / $totalSpace) * 100);
            $usedPercent = max(0, min(100, $usedPercent));
        }

        $logFile = storage_path('logs/laravel.log');
        $logSizeKb = File::exists($logFile) ? round(File::size($logFile) / 1024, 1) : 0;

        $auditToday = $this->hasAuditLogsTable()
            ? (int) DB::table('audit_logs')->whereBetween('created_at', [today()->startOfDay(), today()->endOfDay()])->count()
            : 0;

        $trashCount = $this->getSoftDeletedCount();
        $laravelStart = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);
        $appLatencyMs = max(1, (int) round((microtime(true) - $laravelStart) * 1000));

        return [
            'status_label' => $dbConnected ? 'SISTEM NORMAL' : 'GANGGUAN DB',
            'db_connected' => $dbConnected,
            'db_latency_ms' => $dbLatencyMs,
            'app_latency_ms' => $appLatencyMs,
            'storage_used_percent' => $usedPercent,
            'storage_free_gb' => $freeSpace > 0 ? round($freeSpace / (1024 ** 3), 2) : 0,
            'log_size_kb' => $logSizeKb,
            'audit_today' => $auditToday,
            'trash_count' => $trashCount,
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => app()->environment(),
            'debug_mode' => (bool) config('app.debug'),
        ];
    }

    protected function getLoginCountForDate(string $dateStr, bool $hasAuditTable, bool $hasLastLoginCol): int
    {
        if ($hasAuditTable) {
            $auditLoginCount = (int) DB::table('audit_logs')
                ->whereDate('created_at', $dateStr)
                ->where(function ($q) {
                    $q->whereRaw('UPPER(COALESCE(action, "")) LIKE ?', ['%LOGIN%'])
                        ->orWhereRaw('UPPER(COALESCE(action, "")) LIKE ?', ['%MASUK%']);
                })
                ->count();

            if ($auditLoginCount > 0) {
                return $auditLoginCount;
            }
        }

        if ($hasLastLoginCol) {
            return (int) DB::table('users')
                ->whereNotNull('last_login_at')
                ->whereDate('last_login_at', $dateStr)
                ->count();
        }

        return 0;
    }

    protected function getRecentAuditLogs(string $search = '', ?string $from = null, ?string $to = null)
    {
        if (!$this->hasAuditLogsTable()) {
            return collect();
        }

        $query = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.user_id')
            ->select([
                'al.*',
                'u.name as actor_name',
                'u.nip as actor_nip',
                'u.id_roles as actor_role_id',
            ]);

        if ($from && $to) {
            $query->whereBetween('al.created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ]);
        } elseif ($from) {
            $query->where('al.created_at', '>=', Carbon::parse($from)->startOfDay());
        } elseif ($to) {
            $query->where('al.created_at', '<=', Carbon::parse($to)->endOfDay());
        } else {
            if ($search === '') {
                $query->whereDate('al.created_at', today());
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('al.action', 'LIKE', "%{$search}%")
                    ->orWhere('al.module', 'LIKE', "%{$search}%")
                    ->orWhere('al.description', 'LIKE', "%{$search}%")
                    ->orWhere('u.name', 'LIKE', "%{$search}%")
                    ->orWhere('u.nip', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderByDesc('al.created_at')->limit(25)->get();
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $now = Carbon::now();
        $tanggal = $now->translatedFormat('d M Y');
        $jam = $now->format('H:i:s');

        $systemHealth = $this->getSystemHealthMetrics();
        $totalAkun = (int) User::count();
        $totalPegawai = (int) Employe::count();
        $auditHariIni = (int) ($systemHealth['audit_today'] ?? 0);
        $dataSoftDelete = (int) ($systemHealth['trash_count'] ?? 0);

        $last7DaysTrend = [];
        $auditCounts7d = [];
        if ($this->hasAuditLogsTable()) {
            $auditCounts7d = DB::table('audit_logs')
                ->whereBetween('created_at', [Carbon::now()->subDays(6)->startOfDay(), Carbon::now()->endOfDay()])
                ->selectRaw('DATE(created_at) as dt, COUNT(*) as total')
                ->groupBy('dt')
                ->pluck('total', 'dt')
                ->toArray();
        }
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $last7DaysTrend[] = (int) ($auditCounts7d[$day->toDateString()] ?? 0);
        }

        $stats = [
            (object) [
                'label' => 'Status Sistem & DB',
                'value' => $systemHealth['db_connected']
                    ? 'Online (' . $systemHealth['db_latency_ms'] . ' ms)'
                    : 'Gangguan DB',
                'description' => 'Ping DB & render ' . $systemHealth['app_latency_ms'] . ' ms',
                'icon' => 'server',
                'color' => $systemHealth['db_connected'] ? 'success' : 'danger',
                'chart' => [85, 92, 88, 95, 90, 96, $systemHealth['db_connected'] ? 100 : 20],
            ],
            (object) [
                'label' => 'Audit Log Hari Ini',
                'value' => number_format($auditHariIni) . ' Event',
                'description' => 'Jejak aktivitas & perubahan sistem',
                'icon' => 'activity',
                'color' => 'info',
                'chart' => $last7DaysTrend,
            ],
            (object) [
                'label' => 'Akun & Master Pegawai',
                'value' => number_format($totalAkun) . ' Akun',
                'description' => number_format($totalPegawai) . ' rekaman pegawai di DB',
                'icon' => 'users',
                'color' => 'primary',
                'chart' => [
                    max(1, (int) ($totalAkun * 0.75)),
                    max(1, (int) ($totalAkun * 0.85)),
                    max(1, (int) ($totalAkun * 0.92)),
                    $totalAkun,
                    $totalAkun,
                    $totalAkun,
                    $totalAkun,
                ],
            ],
            (object) [
                'label' => 'Recycle Bin (Soft Delete)',
                'value' => number_format($dataSoftDelete) . ' Item',
                'description' => 'Data terhapus siap restore / hapus',
                'icon' => 'shield',
                'color' => $dataSoftDelete > 0 ? 'warning' : 'success',
                'chart' => [0, 0, max(0, $dataSoftDelete - 1), $dataSoftDelete, $dataSoftDelete, $dataSoftDelete, $dataSoftDelete],
            ],
        ];

        $roleDistribution = $this->getRoleDistribution();
        $recordComposition = [
            'labels' => ['Akun Terdaftar', 'Master Pegawai', 'Recycle Bin'],
            'counts' => [$totalAkun, $totalPegawai, $dataSoftDelete],
        ];

        $from = $request->input('from');
        $to = $request->input('to');
        $search = trim((string) $request->input('search', ''));
        $auditLogs = $this->getRecentAuditLogs($search, $from, $to);

        $startDate = $request->get('start_date', Carbon::now()->subDays(6)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));

        return view('superadmin.dashboard.index', compact(
            'user',
            'stats',
            'systemHealth',
            'roleDistribution',
            'recordComposition',
            'auditLogs',
            'from',
            'to',
            'search',
            'tanggal',
            'jam',
            'startDate',
            'endDate'
        ));
    }

    public function chartData(Request $request): JsonResponse
    {
        $startDate = $request->get('start_date', Carbon::now()->subDays(6)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        if ($start->greaterThan($end)) {
            $temp = $start->copy()->startOfDay();
            $start = $end->copy()->startOfDay();
            $end = $temp->endOfDay();
        }

        if ($start->diffInDays($end) > 90) {
            $start = $end->copy()->subDays(89)->startOfDay();
        }

        $hasAuditTable = $this->hasAuditLogsTable();
        $hasLastLoginCol = false;

        $auditByDate = $hasAuditTable
            ? DB::table('audit_logs')
                ->whereBetween('created_at', [$start, $end])
                ->selectRaw('DATE(created_at) as dt, COUNT(*) as total')
                ->groupBy('dt')
                ->pluck('total', 'dt')
                ->toArray()
            : [];

        $loginByDate = $hasAuditTable
            ? DB::table('audit_logs')
                ->whereBetween('created_at', [$start, $end])
                ->where(function ($q) {
                    $q->whereRaw('UPPER(COALESCE(action, "")) LIKE ?', ['%LOGIN%'])
                        ->orWhereRaw('UPPER(COALESCE(action, "")) LIKE ?', ['%MASUK%']);
                })
                ->selectRaw('DATE(created_at) as dt, COUNT(*) as total')
                ->groupBy('dt')
                ->pluck('total', 'dt')
                ->toArray()
            : [];

        $userActivityByDate = DB::table('users')
            ->whereBetween('updated_at', [$start, $end])
            ->selectRaw('DATE(updated_at) as dt, COUNT(*) as total')
            ->groupBy('dt')
            ->pluck('total', 'dt')
            ->toArray();

        $labels = [];
        $auditSeries = [];
        $userActivitySeries = [];
        $loginSeries = [];

        $current = $start->copy();
        while ($current->lte($end)) {
            $dateStr = $current->format('Y-m-d');
            $labels[] = $current->locale('id')->isoFormat('dddd, D MMM');

            $auditSeries[] = (int) ($auditByDate[$dateStr] ?? 0);
            $userActivitySeries[] = (int) ($userActivityByDate[$dateStr] ?? 0);
            $loginSeries[] = (int) ($loginByDate[$dateStr] ?? 0);

            $current->addDay();
        }

        return response()->json([
            'success' => true,
            'has_audit_table' => $hasAuditTable,
            'has_login_tracking' => $hasAuditTable || $hasLastLoginCol,
            'labels' => $labels,
            'audit_data' => $auditSeries,
            'user_activity_data' => $userActivitySeries,
            'login_data' => $loginSeries,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);
    }
}

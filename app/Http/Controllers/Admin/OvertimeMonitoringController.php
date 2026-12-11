<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\OvertimeRequest;
use App\Services\OvertimeService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OvertimeMonitoringController extends Controller
{
    public function __construct(protected OvertimeService $overtimeService) {}

    private function applyActionDateFilter(Builder|Relation $query, string $tableName, string $dateFormatted): Builder|Relation
    {
        $hasApprovedAt = Schema::hasColumn($tableName, 'approved_at');

        return $query->where(function ($q) use ($dateFormatted, $hasApprovedAt) {
            if ($hasApprovedAt) {
                $q->where(function ($sub) use ($dateFormatted) {
                    $sub->whereNotNull('approved_at')
                        ->whereDate('approved_at', $dateFormatted);
                })->orWhere(function ($sub) use ($dateFormatted) {
                    $sub->whereNull('approved_at')
                        ->whereDate('updated_at', $dateFormatted);
                });
            } else {
                $q->whereDate('updated_at', $dateFormatted);
            }
        });
    }

    public function index(Request $request)
    {
        $authUser = $request->user();
        $timezone = $authUser?->employe?->cabang?->timezone ?? config('app.timezone');
        $nowTz = Carbon::now($timezone);

        $startDate = $request->get('start_date') ?: $nowTz->copy()->subDays(6)->format('Y-m-d');
        $endDate = $request->get('end_date') ?: $nowTz->format('Y-m-d');

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
            [$startDate, $endDate] = [$start->format('Y-m-d'), $end->format('Y-m-d')];
        }

        $query = OvertimeRequest::with(['employes.division', 'shift'])->latest('overtime_date');

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'in_progress') {
                $query->whereNull('time_end');
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('division_id') && $request->division_id !== 'all') {
            $query->whereHas('employes', function ($q) use ($request) {
                $q->where('division_id', $request->division_id);
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('overtime_date', $request->date);
        }

        if ($request->filled('compensation_type') && $request->compensation_type !== 'all') {
            $query->where('compensation_type', $request->compensation_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'LIKE', "%{$search}%")
                    ->orWhereHas('employes', fn($e) => $e->where('name', 'LIKE', "%{$search}%"));
            });
        }

        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $requests = $query->paginate($perPage)->withQueryString();

        // Kartu Ringkasan
        $inProgressCount = OvertimeRequest::whereNull('time_end')->count();
        $pendingCount = OvertimeRequest::where('status', 'pending')->count();
        $approvedCount = OvertimeRequest::where('status', 'approved')->count();
        $rejectedCount = OvertimeRequest::where('status', 'rejected')->count();
        $approvedHoursTotal = (float) OvertimeRequest::where('status', 'approved')
            ->sum(DB::raw('COALESCE(NULLIF(calculated_hours, 0), overtime_duration)'));

        // Data Tren Garis: Disetujui vs Ditolak per hari pada rentang terpilih
        $labels = [];
        $approvedSeries = [];
        $rejectedSeries = [];

        $current = $start->copy();
        while ($current->lte($end)) {
            $dateFormatted = $current->format('Y-m-d');
            $dayName = $current->locale('id')->isoFormat('dddd');
            $labels[] = $dayName . ', ' . $current->format('j') . ' ' . $current->locale('id')->isoFormat('MMM');

            $accQuery = OvertimeRequest::where('status', 'approved');
            if ($request->filled('division_id') && $request->division_id !== 'all') {
                $accQuery->whereHas('employes', fn($q) => $q->where('division_id', $request->division_id));
            }
            $accCount = (int) $this->applyActionDateFilter($accQuery, 'overtime_requests', $dateFormatted)->count();

            $rejQuery = OvertimeRequest::where('status', 'rejected');
            if ($request->filled('division_id') && $request->division_id !== 'all') {
                $rejQuery->whereHas('employes', fn($q) => $q->where('division_id', $request->division_id));
            }
            $rejCount = (int) $this->applyActionDateFilter($rejQuery, 'overtime_requests', $dateFormatted)->count();

            $approvedSeries[] = $accCount;
            $rejectedSeries[] = $rejCount;

            $current->addDay();
        }

        $dayCount = max(1, count($labels));
        $sumApprovedPeriod = array_sum($approvedSeries);
        $sumRejectedPeriod = array_sum($rejectedSeries);
        $avgApprovedPerDay = round($sumApprovedPeriod / $dayCount, 1);

        $peakAccLabel = '-';
        $peakAccVal = 0;
        foreach ($labels as $idx => $lbl) {
            $val = $approvedSeries[$idx] ?? 0;
            if ($val >= $peakAccVal) {
                $peakAccVal = $val;
                $peakAccLabel = $lbl;
            }
        }

        $chartTrendData = [
            'labels' => $labels,
            'approved' => $approvedSeries,
            'rejected' => $rejectedSeries,
            'summary' => [
                'day_count' => $dayCount,
                'sum_approved' => $sumApprovedPeriod,
                'sum_rejected' => $sumRejectedPeriod,
                'avg_approved' => $avgApprovedPerDay,
                'peak_acc_label' => $peakAccLabel,
                'peak_acc_value' => $peakAccVal,
            ],
        ];

        $divisions = class_exists(Division::class) ? Division::orderBy('name')->get() : collect();

        return view('admin.overtime-monitoring.index', compact(
            'requests',
            'inProgressCount',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'approvedHoursTotal',
            'chartTrendData',
            'startDate',
            'endDate',
            'divisions',
            'perPage',
            'allowedPerPage'
        ));
    }

    public function show(int $id)
    {
        $overtimeRequest = OvertimeRequest::with([
            'employes.division',
            'shift',
            'managerApprover',
            'adminApprover',
            'ownerApprover',
        ])->findOrFail($id);

        return view('admin.overtime-monitoring.show', compact('overtimeRequest'));
    }

    /**
     * Reset status pengajuan lembur (khusus Admin HRD / SuperAdmin).
     */
    public function reset(int $id)
    {
        $overtimeRequest = OvertimeRequest::findOrFail($id);

        DB::transaction(function () use ($overtimeRequest) {
            if ($overtimeRequest->status === 'approved') {
                $this->overtimeService->restoreOvertime($overtimeRequest);
            }

            $overtimeRequest->update([
                'status' => 'pending',
                'manager_status' => 'pending',
                'manager_approved_by' => null,
                'manager_approved_at' => null,
                'manager_rejected_reason' => null,
                'owner_status' => 'pending',
                'owner_approved_by' => null,
                'owner_approved_at' => null,
                'owner_rejected_reason' => null,
                'hrd_status' => 'pending',
            ]);
        });

        return back()->with('success', 'Status pengajuan lembur berhasil di-reset ke Menunggu oleh Admin HRD.');
    }
}

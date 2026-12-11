<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Employe;
use App\Models\LeaveType;
use App\Models\TimeOffRequest;
use App\Services\TimeOffService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TimeOffMonitoringController extends Controller
{
    public function __construct(protected TimeOffService $timeOffService) {}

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

        $query = TimeOffRequest::with(['employes.division', 'leaveType'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $statusFilter = strtolower((string) $request->status);
            if ($statusFilter === 'approved') {
                $query->where(function ($q) {
                    $q->where('status', 'approved')
                        ->orWhere('owner_status', 'approved')
                        ->orWhere('manager_status', 'approved');
                });
            } elseif ($statusFilter === 'rejected') {
                $query->where(function ($q) {
                    $q->where('status', 'rejected')
                        ->orWhere('owner_status', 'rejected')
                        ->orWhere('manager_status', 'rejected');
                });
            } elseif ($statusFilter === 'pending') {
                $query->where('status', 'pending')
                    ->where(function ($q) {
                        $q->whereNull('owner_status')->orWhere('owner_status', 'pending');
                    })
                    ->where(function ($q) {
                        $q->whereNull('manager_status')->orWhere('manager_status', 'pending');
                    });
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('division_id') && $request->division_id !== 'all') {
            $query->whereHas('employes', function ($q) use ($request) {
                $q->where('division_id', $request->division_id);
            });
        }

        if ($request->filled('leave_type_id')) {
            $query->where('leave_type_id', $request->leave_type_id);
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

        // 4 Kartu Ringkasan
        $totalRequestsCount = TimeOffRequest::count();
        $approvedCount = TimeOffRequest::where(function ($q) {
            $q->where('status', 'approved')
                ->orWhere('owner_status', 'approved')
                ->orWhere('manager_status', 'approved');
        })->count();
        $rejectedCount = TimeOffRequest::where(function ($q) {
            $q->where('status', 'rejected')
                ->orWhere('owner_status', 'rejected')
                ->orWhere('manager_status', 'rejected');
        })->count();
        $pendingCount = max(0, $totalRequestsCount - $approvedCount - $rejectedCount);

        // Data Tren Garis: Di-ACC vs Tidak Di-ACC per hari pada rentang terpilih
        $labels = [];
        $approvedSeries = [];
        $rejectedSeries = [];

        $current = $start->copy();
        while ($current->lte($end)) {
            $dateFormatted = $current->format('Y-m-d');
            $dayName = $current->locale('id')->isoFormat('dddd');
            $labels[] = $dayName . ', ' . $current->format('j') . ' ' . $current->locale('id')->isoFormat('MMM');

            $accQuery = TimeOffRequest::where(function ($q) {
                $q->where('status', 'approved')
                    ->orWhere('owner_status', 'approved')
                    ->orWhere('manager_status', 'approved');
            });
            if ($request->filled('division_id') && $request->division_id !== 'all') {
                $accQuery->whereHas('employes', fn($q) => $q->where('division_id', $request->division_id));
            }
            $accCount = (int) $this->applyActionDateFilter($accQuery, 'time_off_requests', $dateFormatted)->count();

            $rejQuery = TimeOffRequest::where(function ($q) {
                $q->where('status', 'rejected')
                    ->orWhere('owner_status', 'rejected')
                    ->orWhere('manager_status', 'rejected');
            });
            if ($request->filled('division_id') && $request->division_id !== 'all') {
                $rejQuery->whereHas('employes', fn($q) => $q->where('division_id', $request->division_id));
            }
            $rejCount = (int) $this->applyActionDateFilter($rejQuery, 'time_off_requests', $dateFormatted)->count();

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

        return view('admin.time-off-monitoring.index', compact(
            'requests',
            'totalRequestsCount',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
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
        $timeOffRequest = TimeOffRequest::with([
            'employes.division',
            'employes.cabang',
            'leaveType',
            'managerApprover',
            'adminApprover',
            'ownerApprover',
        ])->findOrFail($id);

        $activeBalance = null;
        if ($timeOffRequest->leaveType?->category === 'with_balance' && $timeOffRequest->employes) {
            $startDate = $timeOffRequest->start_date ? Carbon::parse($timeOffRequest->start_date) : now();
            $activeBalance = $this->timeOffService->getActiveBalance($timeOffRequest->employes, $timeOffRequest->leaveType, $startDate);
        }

        return view('admin.time-off-monitoring.show', compact('timeOffRequest', 'activeBalance'));
    }

    public function balances(Request $request)
    {
        $ctType = LeaveType::where('code', 'CT')->first();

        $query = Employe::with(['division', 'user', 'leaveBalances' => function ($q) use ($ctType) {
            if ($ctType) {
                $q->where('leave_type_id', $ctType->id);
            }
            $q->orderBy('period_year', 'desc');
        }]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('nip', 'LIKE', "%{$search}%");
            });
        }

        $employees = $query->orderBy('name', 'asc')->paginate(15);

        return view('admin.time-off-monitoring.balances', compact('employees', 'ctType'));
    }

    public function updateBalance(Request $request, int $employeId)
    {
        $validated = $request->validate([
            'period_year'           => ['required', 'integer', 'min:2020', 'max:2099'],
            'initial_quota'         => ['required', 'numeric', 'min:0', 'max:12'],
            'expired_date'          => ['required', 'date'],
            'emerge_date'           => ['nullable', 'date'],
            'extended_expired_date' => ['nullable', 'date'],
            'is_manual_first_year'  => ['nullable', 'boolean'],
            'notes'                 => ['nullable', 'string', 'max:500'],
        ]);

        $employe = Employe::findOrFail($employeId);
        $ctType  = LeaveType::where('code', 'CT')->firstOrFail();

        $this->timeOffService->createOrUpdateBalance(
            $employe,
            $ctType,
            (int) $validated['period_year'],
            (float) $validated['initial_quota'],
            $validated['expired_date'],
            $validated['emerge_date'] ?? null,
            $validated['extended_expired_date'] ?? null,
            !empty($validated['is_manual_first_year']),
            $validated['notes'] ?? null
        );

        return back()->with('success', "Saldo cuti {$employe->name} untuk periode {$validated['period_year']} berhasil disimpan.");
    }

    public function reset(int $id)
    {
        $timeOffRequest = TimeOffRequest::with(['employes', 'leaveType'])->findOrFail($id);

        DB::transaction(function () use ($timeOffRequest) {
            $wasApproved = strtolower((string) $timeOffRequest->status) === 'approved'
                || strtolower((string) $timeOffRequest->owner_status) === 'approved'
                || strtolower((string) $timeOffRequest->manager_status) === 'approved';

            if ($wasApproved) {
                $this->timeOffService->restoreBalanceForCancelledOrRejectedRequest($timeOffRequest);
            }

            $timeOffRequest->update([
                'status'                  => 'pending',
                'manager_status'          => 'pending',
                'manager_approved_by'     => null,
                'manager_approved_at'     => null,
                'manager_rejected_reason' => null,
                'owner_status'            => 'pending',
                'owner_approved_by'       => null,
                'owner_approved_at'       => null,
                'owner_rejected_reason'   => null,
                'hrd_status'              => 'pending',
            ]);
        });

        return redirect()->route('admin.time-off-monitoring.show', $timeOffRequest->id)
            ->with('success', 'Status pengajuan berhasil di-reset ke Pending oleh Admin HRD.');
    }
}

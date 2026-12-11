<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\TimeOffRequest;
use App\Services\ApprovalRoutingService;
use App\Services\TimeOffService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TimeOffApprovalController extends Controller
{
    public function __construct(
        protected TimeOffService $timeOffService,
        protected ApprovalRoutingService $routingService
    ) {}

    public function index(Request $request)
    {
        $atasan = $this->resolveEmploye(Auth::user());
        $subordinateIds = $this->resolveSubordinateIds($atasan);
        $hasCurrentApproverCol = Schema::hasColumn('time_off_requests', 'current_approver_id');

        $basePendingQuery = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
            ->where('status', 'pending')
            ->where(function ($q) {
                $q->where('manager_status', 'pending')
                    ->orWhereNull('manager_status');
            });

        $this->applyAtasanPendingScope($basePendingQuery, $atasan, $subordinateIds, $hasCurrentApproverCol);

        $baseApprovedQuery = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
            ->whereIn('status', ['approved', 'disetujui'])
            ->where(function ($q) use ($atasan, $subordinateIds) {
                $q->where('manager_approved_by', $atasan?->id ?? 0)
                    ->orWhere(function ($sub) use ($atasan, $subordinateIds) {
                        $sub->whereIn('employes_id', $subordinateIds->isEmpty() ? [0] : $subordinateIds);
                        $this->applyNonOverriddenCustomRouteWhere($sub, $atasan, 'time_off');
                    });
            });

        if ($search = trim((string) $request->input('search'))) {
            $applySearch = function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reason', 'LIKE', "%{$search}%")
                        ->orWhere('leave_type', 'LIKE', "%{$search}%")
                        ->orWhereHas('leaveType', function ($lq) use ($search) {
                            $lq->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('code', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('employes', function ($eq) use ($search) {
                            $eq->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('nip', 'LIKE', "%{$search}%")
                                ->orWhere('position', 'LIKE', "%{$search}%")
                                ->orWhereHas('user', function ($uq) use ($search) {
                                    $uq->where('name', 'LIKE', "%{$search}%")
                                        ->orWhere('nip', 'LIKE', "%{$search}%");
                                });
                        });
                });
            };

            $applySearch($basePendingQuery);
            $applySearch($baseApprovedQuery);
        }

        if ($month = trim((string) $request->input('month'))) {
            try {
                $startOfMonth = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
                $endOfMonth = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

                $applyMonth = function ($query) use ($startOfMonth, $endOfMonth) {
                    $query->whereDate('start_date', '<=', $endOfMonth)
                        ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                            $q->whereDate('end_date', '>=', $startOfMonth)
                                ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                                    $sub->whereNull('end_date')
                                        ->whereBetween('start_date', [$startOfMonth, $endOfMonth]);
                                });
                        });
                };

                $applyMonth($basePendingQuery);
                $applyMonth($baseApprovedQuery);
            } catch (\Throwable $e) {
                // Abaikan format bulan yang tidak valid
            }
        }

        $requests = (clone $basePendingQuery)
            ->latest()
            ->paginate(15);

        $approvedRequests = (clone $baseApprovedQuery)
            ->latest('manager_approved_at')
            ->latest()
            ->paginate(10, ['*'], 'approved_page');

        $approvedCollection = method_exists($approvedRequests, 'getCollection')
            ? $approvedRequests->getCollection()
            : collect($approvedRequests);

        $approverIds = $approvedCollection
            ->pluck('manager_approved_by')
            ->filter(fn($id) => !empty($id) && (int) $id > 0)
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $approversById = $approverIds->isNotEmpty()
            ? Employe::with(['division', 'user'])->whereIn('id', $approverIds)->get()->keyBy('id')
            : collect();

        return view('atasan.time-off-approval.index', compact('requests', 'approvedRequests', 'approversById'));
    }

    public function show(int $id)
    {
        $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])->findOrFail($id);

        $activeBalance = null;
        if ($timeOffRequest->leaveType?->category === 'with_balance' && $timeOffRequest->employes) {
            $startDate = $timeOffRequest->start_date ? Carbon::parse($timeOffRequest->start_date) : now();
            $activeBalance = $this->timeOffService->getActiveBalance($timeOffRequest->employes, $timeOffRequest->leaveType, $startDate);
        }

        return view('atasan.time-off-approval.show', compact('timeOffRequest', 'activeBalance'));
    }

    public function approve(int $id)
    {
        $atasan = $this->resolveEmploye(Auth::user());
        $alreadyProcessed = false;
        $routedToOwner = false;
        $unauthorized = false;
        $successMessage = 'Pengajuan Time Off berhasil disetujui (Final) dan saldo cuti telah diperbarui.';
        $hasCurrentApproverCol = Schema::hasColumn('time_off_requests', 'current_approver_id');

        DB::transaction(function () use ($id, $atasan, &$alreadyProcessed, &$routedToOwner, &$unauthorized, &$successMessage, $hasCurrentApproverCol) {
            $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($this->isRoutedToOwnerOrManagement($timeOffRequest, 'time_off')) {
                $routedToOwner = true;
                return;
            }

            $assignedApproverId = $hasCurrentApproverCol && $timeOffRequest->current_approver_id
                ? (int) $timeOffRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $timeOffRequest->employes, $assignedApproverId)) {
                $unauthorized = true;
                return;
            }

            if ($timeOffRequest->status !== 'pending') {
                $alreadyProcessed = true;
                return;
            }

            $next = $timeOffRequest->employes
                ? $this->routingService->resolveNextApprover($timeOffRequest->employes, $atasan, 'time_off')
                : ['stage' => 'completed', 'approver_employe_id' => null, 'is_final' => true];

            if ($next['stage'] === 'atasan' && !empty($next['approver_employe_id']) && (int) $next['approver_employe_id'] !== (int) ($atasan?->id ?? 0)) {
                $updateData = [
                    'manager_status' => 'pending',
                    'manager_approved_by' => $atasan?->id,
                    'manager_approved_at' => now(),
                    'manager_rejected_reason' => null,
                ];
                if ($hasCurrentApproverCol) {
                    $updateData['current_approver_id'] = $next['approver_employe_id'];
                }
                $timeOffRequest->update($updateData);
                $successMessage = 'Pengajuan Time Off disetujui dan diteruskan ke atasan berikutnya.';
                return;
            }

            if ($next['stage'] === 'management') {
                $updateData = [
                    'manager_status' => 'approved',
                    'manager_approved_by' => $atasan?->id,
                    'manager_approved_at' => now(),
                    'manager_rejected_reason' => null,
                ];
                if ($hasCurrentApproverCol) {
                    $updateData['current_approver_id'] = $next['approver_employe_id'];
                }
                $timeOffRequest->update($updateData);
                $successMessage = 'Pengajuan Time Off disetujui dan diteruskan ke Owner (Management).';
                return;
            }

            $updateData = [
                'manager_status' => 'approved',
                'manager_approved_by' => $atasan?->id,
                'manager_approved_at' => now(),
                'manager_rejected_reason' => null,
                'status' => 'approved',
                'hrd_status' => 'approved',
            ];
            if ($hasCurrentApproverCol) {
                $updateData['current_approver_id'] = null;
            }
            $timeOffRequest->update($updateData);

            $this->timeOffService->applyApprovedTimeOff($timeOffRequest);
        });

        if ($unauthorized) {
            return back()->with('error', 'Anda tidak memiliki hak atau bukan approver aktif untuk pengajuan ini.');
        }

        if ($routedToOwner) {
            return back()->with('error', 'Pengajuan ini diarahkan langsung ke Owner / Management sesuai rute.');
        }

        if ($alreadyProcessed) {
            return back()->with('error', 'Pengajuan sudah diproses sebelumnya.');
        }

        return redirect()->route('atasan.time-off-approval.index')
            ->with('success', $successMessage);
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $atasan = $this->resolveEmploye(Auth::user());
        $alreadyProcessed = false;
        $unauthorized = false;
        $hasCurrentApproverCol = Schema::hasColumn('time_off_requests', 'current_approver_id');

        DB::transaction(function () use ($request, $id, $atasan, &$alreadyProcessed, &$unauthorized, $hasCurrentApproverCol) {
            $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            $assignedApproverId = $hasCurrentApproverCol && $timeOffRequest->current_approver_id
                ? (int) $timeOffRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $timeOffRequest->employes, $assignedApproverId)) {
                $unauthorized = true;
                return;
            }

            if ($timeOffRequest->status !== 'pending') {
                $alreadyProcessed = true;
                return;
            }

            $rejectData = [
                'manager_status' => 'rejected',
                'manager_approved_by' => $atasan?->id,
                'manager_approved_at' => now(),
                'manager_rejected_reason' => $request->input('reason'),
                'status' => 'rejected',
                'hrd_status' => 'rejected',
            ];
            if ($hasCurrentApproverCol) {
                $rejectData['current_approver_id'] = null;
            }
            $timeOffRequest->update($rejectData);

            $this->timeOffService->restoreBalanceForCancelledOrRejectedRequest($timeOffRequest);
        });

        if ($unauthorized) {
            return back()->with('error', 'Anda tidak memiliki hak untuk menolak pengajuan ini.');
        }

        if ($alreadyProcessed) {
            return back()->with('error', 'Pengajuan sudah diproses sebelumnya.');
        }

        return redirect()->route('atasan.time-off-approval.index')
            ->with('success', 'Pengajuan Time Off ditolak.');
    }

    public function reset(int $id)
    {
        if (!$this->canResetRequest(Auth::user())) {
            return redirect()->route('atasan.time-off-approval.show', $id)
                ->with('error', 'Hanya Admin dan Super Admin yang memiliki hak untuk me-reset status pengajuan.');
        }

        DB::transaction(function () use ($id) {
            $timeOffRequest = TimeOffRequest::with(['employes', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($timeOffRequest->status === 'approved') {
                $this->timeOffService->restoreBalanceForCancelledOrRejectedRequest($timeOffRequest);
            }

            $initialRoute = $timeOffRequest->employes
                ? $this->routingService->resolveInitialApprover($timeOffRequest->employes, 'time_off')
                : null;

            $resetData = [
                'status' => 'pending',
                'manager_status' => 'pending',
                'manager_approved_by' => null,
                'manager_approved_at' => null,
                'manager_rejected_reason' => null,
                'hrd_status' => 'pending',
                'owner_status' => 'pending',
            ];

            if (Schema::hasColumn('time_off_requests', 'current_approver_id')) {
                $resetData['current_approver_id'] = $initialRoute['approver_employe_id'] ?? null;
            }

            if (Schema::hasColumn('time_off_requests', 'owner_scope') && $initialRoute) {
                $resetData['owner_scope'] = $initialRoute['owner_scope'] ?? null;
            }

            $timeOffRequest->update($resetData);
        });

        return redirect()->route('atasan.time-off-approval.show', $id)
            ->with('success', 'Status pengajuan berhasil di-reset kembali ke Pending.');
    }

    protected function canResetRequest($user): bool
    {
        if (!$user) {
            return false;
        }

        $allowedRoles = ['admin', 'super_admin'];

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['admin', 'super_admin', 'super admin'])) {
            return true;
        }

        if (isset($user->role)) {
            $normalizedRole = strtolower(str_replace(['-', ' '], '_', trim((string) $user->role)));
            if (in_array($normalizedRole, $allowedRoles, true)) {
                return true;
            }
        }

        if (method_exists($user, 'roles')) {
            return $user->roles
                ->pluck('name')
                ->map(fn($r) => strtolower(str_replace(['-', ' '], '_', trim((string) $r))))
                ->intersect($allowedRoles)
                ->isNotEmpty();
        }

        return false;
    }

    protected function applyAtasanPendingScope($query, ?Employe $atasan, $subordinateIds, bool $hasCurrentApproverCol): void
    {
        $atasanId = (int) ($atasan?->id ?? 0);
        $ids = $subordinateIds->isEmpty() ? [0] : $subordinateIds->all();

        $query->where(function ($outer) use ($atasan, $atasanId, $ids, $hasCurrentApproverCol) {
            if ($hasCurrentApproverCol) {
                $outer->where('current_approver_id', $atasanId)
                    ->orWhere(function ($teamBranch) use ($atasan, $ids) {
                        $teamBranch->whereIn('employes_id', $ids)
                            ->where(function ($approverFilter) use ($atasan) {
                                $approverFilter->whereNull('current_approver_id');
                                if ($this->isManagerOrHead($atasan)) {
                                    $approverFilter->orWhereNotNull('current_approver_id');
                                }
                            });
                        $this->applyNonOverriddenCustomRouteWhere($teamBranch, $atasan, 'time_off');
                    });
            } else {
                $outer->whereIn('employes_id', $ids);
                $this->applyNonOverriddenCustomRouteWhere($outer, $atasan, 'time_off');
            }
        });
    }

    protected function isManagerOrHead(?Employe $atasan): bool
    {
        if (!$atasan) {
            return false;
        }

        $level = $this->routingService->resolvePositionLevel($atasan);
        if (defined(ApprovalRoutingService::class . '::LEVEL_MANAGER') && $level >= ApprovalRoutingService::LEVEL_MANAGER) {
            return true;
        }
        if (defined(ApprovalRoutingService::class . '::LEVEL_HEAD') && $level >= ApprovalRoutingService::LEVEL_HEAD) {
            return true;
        }

        $position = strtolower(trim((string) ($atasan->position ?? $atasan->jabatan ?? '')));
        return str_contains($position, 'manager') || str_contains($position, 'head');
    }

    protected function applyNonOverriddenCustomRouteWhere($query, ?Employe $atasan, string $requestType): void
    {
        if (!Schema::hasTable('approval_routes')) {
            return;
        }

        $atasanId = (int) ($atasan?->id ?? 0);
        $hasActiveCol = Schema::hasColumn('approval_routes', 'is_active');
        $hasEmployeCol = Schema::hasColumn('approval_routes', 'employe_id');
        $hasDivCol = Schema::hasColumn('approval_routes', 'division_id');
        $hasReqTypeCol = Schema::hasColumn('approval_routes', 'request_type');
        $hasTargetTypeCol = Schema::hasColumn('approval_routes', 'target_type');

        $query->whereHas('employes', function ($eq) use ($atasanId, $requestType, $hasActiveCol, $hasEmployeCol, $hasDivCol, $hasReqTypeCol, $hasTargetTypeCol) {
            if ($hasEmployeCol) {
                $eq->whereNotIn('id', function ($sub) use ($atasanId, $requestType, $hasActiveCol, $hasReqTypeCol, $hasTargetTypeCol) {
                    $sub->select('employe_id')
                        ->from('approval_routes')
                        ->whereNotNull('employe_id');
                    if ($hasActiveCol) {
                        $sub->where('is_active', 1);
                    }
                    if ($hasReqTypeCol) {
                        $sub->whereIn('request_type', [$requestType, 'all']);
                    }
                    if ($hasTargetTypeCol) {
                        $sub->where(function ($rule) use ($atasanId) {
                            $rule->whereIn('target_type', ['owner_bd', 'owner_utama', 'management'])
                                ->orWhere(function ($empTarget) use ($atasanId) {
                                    $empTarget->where('target_type', 'employe')
                                        ->where('approver_employe_id', '!=', $atasanId);
                                });
                        });
                    }
                });
            }

            if ($hasDivCol && $hasEmployeCol) {
                $eq->whereNotIn('division_id', function ($sub) use ($atasanId, $requestType, $hasActiveCol, $hasReqTypeCol, $hasTargetTypeCol) {
                    $sub->select('division_id')
                        ->from('approval_routes')
                        ->whereNull('employe_id')
                        ->whereNotNull('division_id');
                    if ($hasActiveCol) {
                        $sub->where('is_active', 1);
                    }
                    if ($hasReqTypeCol) {
                        $sub->whereIn('request_type', [$requestType, 'all']);
                    }
                    if ($hasTargetTypeCol) {
                        $sub->where(function ($rule) use ($atasanId) {
                            $rule->whereIn('target_type', ['owner_bd', 'owner_utama', 'management'])
                                ->orWhere(function ($empTarget) use ($atasanId) {
                                    $empTarget->where('target_type', 'employe')
                                        ->where('approver_employe_id', '!=', $atasanId);
                                });
                        });
                    }
                });
            }
        });
    }

    protected function isRoutedToOwnerOrManagement(TimeOffRequest $request, string $requestType): bool
    {
        if (($request->owner_scope ?? null) === 'bd') {
            return true;
        }

        $employe = $request->employes;
        if (!$employe) {
            return false;
        }

        if (Schema::hasTable('approval_routes') && method_exists($this->routingService, 'findActiveCustomRoute')) {
            $route = $this->routingService->findActiveCustomRoute($employe, $requestType);
            if ($route && in_array($route->target_type ?? '', ['owner_bd', 'owner_utama', 'management'], true)) {
                return true;
            }
        }

        return false;
    }

    protected function canAtasanApproveRequester(?Employe $atasan, ?Employe $requester, ?int $assignedApproverId = null): bool
    {
        if (!$atasan || !$requester || (int) $atasan->id === (int) $requester->id) {
            return false;
        }

        if ($this->routingService->canApproveFor($atasan, $requester, 'time_off', $assignedApproverId)) {
            return true;
        }

        if (Schema::hasColumn('employes', 'atasan_id') && (int) ($requester->atasan_id ?? 0) === (int) $atasan->id) {
            return true;
        }

        if (Schema::hasColumn('employes', 'manager_id') && (int) ($requester->manager_id ?? 0) === (int) $atasan->id) {
            return true;
        }

        $hasExplicitOtherAtasan = (Schema::hasColumn('employes', 'atasan_id') && !empty($requester->atasan_id) && (int) $requester->atasan_id !== (int) $atasan->id)
            || (Schema::hasColumn('employes', 'manager_id') && !empty($requester->manager_id) && (int) $requester->manager_id !== (int) $atasan->id);

        if ($hasExplicitOtherAtasan && !$this->isManagerOrHead($atasan)) {
            return false;
        }

        if ($atasan->division_id && (int) $atasan->division_id === (int) $requester->division_id) {
            $atasanLevel = $this->routingService->resolvePositionLevel($atasan);
            $requesterLevel = $this->routingService->resolvePositionLevel($requester);

            return $atasanLevel >= $requesterLevel;
        }

        return false;
    }

    protected function resolveEmploye($user): ?Employe
    {
        if (!$user) {
            return null;
        }

        $employeId = $user->id_employes ?? $user->employe_id ?? null;

        return $user->employe ?? ($employeId ? Employe::with(['division', 'user'])->find($employeId) : null);
    }

    protected function resolveSubordinateIds(?Employe $atasan)
    {
        if (!$atasan) {
            return collect();
        }

        $ids = collect($this->routingService->getSubordinateEmployeIds($atasan));
        $atasanLevel = $this->routingService->resolvePositionLevel($atasan);
        $isMgrOrHead = $this->isManagerOrHead($atasan);

        $candidates = Employe::with('user')
            ->where('id', '!=', $atasan->id)
            ->get();

        foreach ($candidates as $emp) {
            $hasExplicitDirect = (Schema::hasColumn('employes', 'atasan_id') && (int) ($emp->atasan_id ?? 0) === (int) $atasan->id)
                || (Schema::hasColumn('employes', 'manager_id') && (int) ($emp->manager_id ?? 0) === (int) $atasan->id);

            if ($hasExplicitDirect) {
                $ids->push((int) $emp->id);
                continue;
            }

            $hasExplicitOtherAtasan = (Schema::hasColumn('employes', 'atasan_id') && !empty($emp->atasan_id) && (int) $emp->atasan_id !== (int) $atasan->id)
                || (Schema::hasColumn('employes', 'manager_id') && !empty($emp->manager_id) && (int) $emp->manager_id !== (int) $atasan->id);

            if ($hasExplicitOtherAtasan && !$isMgrOrHead) {
                continue;
            }

            if ($atasan->division_id && (int) $emp->division_id === (int) $atasan->division_id) {
                $empLevel = $this->routingService->resolvePositionLevel($emp);
                if ($atasanLevel >= $empLevel) {
                    $ids->push((int) $emp->id);
                }
            }
        }

        return $ids->map(fn($id) => (int) $id)
            ->reject(fn($id) => $id === (int) $atasan->id)
            ->unique()
            ->values();
    }
}

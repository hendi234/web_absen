<?php

namespace App\Http\Controllers\Management;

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
    /**
     * Jabatan puncak/manajerial yang naik ke Owner pada jalur non-BD standar.
     */
    private array $managerKeywords = [
        'manager',
        'manajer',
        'head',
        'kepala departemen',
        'gm',
        'general manager',
        'direktur',
        'director',
    ];

    public function __construct(
        protected TimeOffService $timeOffService,
        protected ApprovalRoutingService $routingService
    ) {}

    public function index()
    {
        $user = Auth::user();
        $allowedBdFlags = $this->allowedBdFlags($user);
        $isOwnerBd = $this->isOwnerBd($allowedBdFlags);
        $scopeLabel = $this->resolveScopeLabel($allowedBdFlags);

        $statusFilter = strtolower(trim((string) request('status', 'pending')));
        if (!in_array($statusFilter, ['pending', 'processed', 'approved', 'rejected', 'all'], true)) {
            $statusFilter = 'pending';
        }

        $scopedQuery = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType', 'ownerApprover']);
        $this->applyScopeFilter($scopedQuery, $allowedBdFlags);

        if ($search = trim((string) request('search'))) {
            $scopedQuery->where(function ($q) use ($search) {
                $q->where('reason', 'LIKE', "%{$search}%")
                    ->orWhereHas('employes', function ($eq) use ($search) {
                        $eq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('nip', 'LIKE', "%{$search}%")
                            ->orWhereHas('user', function ($uq) use ($search) {
                                $uq->where('name', 'LIKE', "%{$search}%")
                                    ->orWhere('nip', 'LIKE', "%{$search}%");
                            });
                    })
                    ->orWhereHas('ownerApprover', function ($oq) use ($search) {
                        $oq->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        if (request('start_date')) {
            $scopedQuery->whereDate('start_date', '>=', request('start_date'));
        }

        if (request('end_date')) {
            $scopedQuery->whereDate('end_date', '<=', request('end_date'));
        }

        $pendingQuery = (clone $scopedQuery)
            ->where('status', 'pending')
            ->where('owner_status', 'pending');

        $processedQuery = (clone $scopedQuery)
            ->where(function ($q) {
                $q->whereIn('status', ['approved', 'rejected'])
                    ->orWhereIn('owner_status', ['approved', 'rejected']);
            });

        $pendingCount = (clone $pendingQuery)->count();
        $processedCount = (clone $processedQuery)->count();
        $approvedCount = (clone $scopedQuery)->where('status', 'approved')->count();
        $rejectedCount = (clone $scopedQuery)->where('status', 'rejected')->count();

        $activeListQuery = match ($statusFilter) {
            'processed' => $processedQuery,
            'approved'  => (clone $scopedQuery)->where('status', 'approved'),
            'rejected'  => (clone $scopedQuery)->where('status', 'rejected'),
            'all'       => $scopedQuery,
            default     => $pendingQuery,
        };

        $totalDaysQueued = (float) (clone $activeListQuery)->sum('total_days');
        $withBalanceCount = (clone $activeListQuery)->whereHas('leaveType', function ($lq) {
            $lq->where('category', 'with_balance');
        })->count();

        $requests = (clone $activeListQuery)
            ->orderByRaw("CASE WHEN status = 'pending' AND owner_status = 'pending' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->latest('id')
            ->paginate(15);

        return view('management.time-off-approval.index', compact(
            'requests',
            'isOwnerBd',
            'scopeLabel',
            'allowedBdFlags',
            'statusFilter',
            'pendingCount',
            'processedCount',
            'approvedCount',
            'rejectedCount',
            'totalDaysQueued',
            'withBalanceCount'
        ));
    }

    public function show(int $id)
    {
        $user = Auth::user();
        $allowedBdFlags = $this->allowedBdFlags($user);
        $isOwnerBd = $this->isOwnerBd($allowedBdFlags);
        $scopeLabel = $this->resolveScopeLabel($allowedBdFlags);

        $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType', 'ownerApprover'])
            ->findOrFail($id);

        if (!$this->isRequestInScope($timeOffRequest, $allowedBdFlags)) {
            abort(403, 'Pengajuan Time Off ini berada di luar scope Anda.');
        }

        $activeBalance = null;
        if ($timeOffRequest->leaveType?->category === 'with_balance' && $timeOffRequest->employes) {
            $startDate = $timeOffRequest->start_date ? Carbon::parse($timeOffRequest->start_date) : now();
            $activeBalance = $this->timeOffService->getActiveBalance(
                $timeOffRequest->employes,
                $timeOffRequest->leaveType,
                $startDate
            );
        }

        return view('management.time-off-approval.show', compact(
            'timeOffRequest',
            'activeBalance',
            'isOwnerBd',
            'scopeLabel'
        ));
    }

    public function approve(int $id)
    {
        $authUser = Auth::user();
        $allowedBdFlags = $this->allowedBdFlags($authUser);
        $owner = $this->resolveEmploye($authUser);
        $hasCurrentApproverCol = Schema::hasColumn('time_off_requests', 'current_approver_id');

        $alreadyProcessed = false;
        $outOfScope = false;

        DB::transaction(function () use ($id, $owner, $allowedBdFlags, $hasCurrentApproverCol, &$alreadyProcessed, &$outOfScope) {
            $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$this->isRequestInScope($timeOffRequest, $allowedBdFlags)) {
                $outOfScope = true;
                return;
            }

            if ($timeOffRequest->status !== 'pending') {
                $alreadyProcessed = true;
                return;
            }

            $updateData = [
                'owner_status'          => 'approved',
                'owner_approved_by'     => $owner?->id,
                'owner_approved_at'     => now(),
                'owner_rejected_reason' => null,
                'status'                => 'approved',
                'hrd_status'            => 'approved',
            ];

            if ($hasCurrentApproverCol) {
                $updateData['current_approver_id'] = null;
            }

            $timeOffRequest->update($updateData);

            $this->timeOffService->applyApprovedTimeOff($timeOffRequest);
        });

        if ($outOfScope) {
            abort(403, 'Pengajuan Time Off ini berada di luar scope Anda.');
        }

        if ($alreadyProcessed) {
            return redirect()->route('management.time-off-approval.index', ['status' => 'processed'])
                ->with('error', 'Pengajuan Time Off sudah diproses sebelumnya.');
        }

        return redirect()->route('management.time-off-approval.index', ['status' => 'processed'])
            ->with('success', 'Pengajuan Time Off berhasil di-approve.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $authUser = Auth::user();
        $allowedBdFlags = $this->allowedBdFlags($authUser);
        $owner = $this->resolveEmploye($authUser);
        $hasCurrentApproverCol = Schema::hasColumn('time_off_requests', 'current_approver_id');

        $alreadyProcessed = false;
        $outOfScope = false;

        DB::transaction(function () use ($request, $id, $owner, $allowedBdFlags, $hasCurrentApproverCol, &$alreadyProcessed, &$outOfScope) {
            $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$this->isRequestInScope($timeOffRequest, $allowedBdFlags)) {
                $outOfScope = true;
                return;
            }

            if ($timeOffRequest->status !== 'pending') {
                $alreadyProcessed = true;
                return;
            }

            $rejectData = [
                'owner_status'          => 'rejected',
                'owner_approved_by'     => $owner?->id,
                'owner_approved_at'     => now(),
                'owner_rejected_reason' => $request->input('reason'),
                'status'                => 'rejected',
                'hrd_status'            => 'rejected',
            ];

            if ($hasCurrentApproverCol) {
                $rejectData['current_approver_id'] = null;
            }

            $timeOffRequest->update($rejectData);

            $this->timeOffService->restoreBalanceForCancelledOrRejectedRequest($timeOffRequest);
        });

        if ($outOfScope) {
            abort(403, 'Pengajuan Time Off ini berada di luar scope Anda.');
        }

        if ($alreadyProcessed) {
            return back()->with('error', 'Pengajuan sudah diproses sebelumnya.');
        }

        return redirect()->route('management.time-off-approval.index', ['status' => 'processed'])
            ->with('success', 'Pengajuan Time Off telah ditolak.');
    }

    public function reset(int $id)
    {
        $authUser = Auth::user();
        $allowedBdFlags = $this->allowedBdFlags($authUser);
        $hasCurrentApproverCol = Schema::hasColumn('time_off_requests', 'current_approver_id');

        $outOfScope = false;

        DB::transaction(function () use ($id, $allowedBdFlags, $hasCurrentApproverCol, &$outOfScope) {
            $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$this->isRequestInScope($timeOffRequest, $allowedBdFlags)) {
                $outOfScope = true;
                return;
            }

            if ($timeOffRequest->status === 'approved') {
                $this->timeOffService->restoreBalanceForCancelledOrRejectedRequest($timeOffRequest);
            }

            $initialRoute = $timeOffRequest->employes
                ? $this->routingService->resolveInitialApprover($timeOffRequest->employes, 'time_off')
                : null;

            $resetData = [
                'status'                  => 'pending',
                'owner_status'            => 'pending',
                'owner_approved_by'       => null,
                'owner_approved_at'       => null,
                'owner_rejected_reason'   => null,
                'hrd_status'              => 'pending',
                'manager_status'          => 'pending',
                'manager_approved_by'     => null,
                'manager_approved_at'     => null,
                'manager_rejected_reason' => null,
            ];

            if ($hasCurrentApproverCol) {
                $resetData['current_approver_id'] = $initialRoute['approver_employe_id'] ?? null;
            }

            if (Schema::hasColumn('time_off_requests', 'owner_scope') && $initialRoute) {
                $resetData['owner_scope'] = $initialRoute['owner_scope'] ?? null;
            }

            $timeOffRequest->update($resetData);
        });

        if ($outOfScope) {
            abort(403, 'Pengajuan Time Off ini berada di luar scope Anda.');
        }

        return redirect()->route('management.time-off-approval.show', $id)
            ->with('success', 'Status pengajuan berhasil di-reset kembali ke Pending.');
    }

    /**
     * @return int[]
     */
    protected function allowedBdFlags($user): array
    {
        if (!$user) {
            return [0];
        }

        $rawPerms = $user->permissions ?? [];
        if (is_string($rawPerms)) {
            $rawPerms = json_decode($rawPerms, true) ?? [];
        }
        $rawPerms = is_array($rawPerms) ? $rawPerms : [];

        $roleFlag = strtolower((string) ($user->owner_type ?? $user->scope ?? ''));
        $employe = $this->resolveEmploye($user);
        $divIsBd = (bool) ($employe?->division?->is_bd ?? false);

        if (array_key_exists('scope_non_bd', $rawPerms) || array_key_exists('scope_bd', $rawPerms)) {
            $hasNonBd = !empty($rawPerms['scope_non_bd']);
            $hasBd = !empty($rawPerms['scope_bd']);
        } elseif ($roleFlag === 'all') {
            $hasNonBd = true;
            $hasBd = true;
        } elseif ($roleFlag === 'bd' || str_contains($roleFlag, 'bd') || $divIsBd) {
            $hasNonBd = false;
            $hasBd = true;
        } else {
            $hasNonBd = true;
            $hasBd = false;
        }

        $flags = [];
        if ($hasNonBd) {
            $flags[] = 0;
        }
        if ($hasBd) {
            $flags[] = 1;
        }

        return empty($flags) ? [0] : $flags;
    }

    protected function isOwnerBd(array $allowedBdFlags): bool
    {
        return in_array(1, $allowedBdFlags, true) && !in_array(0, $allowedBdFlags, true);
    }

    protected function resolveScopeLabel(array $allowedBdFlags): string
    {
        if (in_array(1, $allowedBdFlags, true) && !in_array(0, $allowedBdFlags, true)) {
            return 'Owner BD';
        }
        return 'Owner';
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int[] $allowedBdFlags
     */
    protected function applyScopeFilter($query, array $allowedBdFlags): void
    {
        $hasDivIsBd = Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd');
        $hasPositionCol = Schema::hasTable('employes') && Schema::hasColumn('employes', 'position');
        $hasReqOwnerScope = Schema::hasTable('time_off_requests') && Schema::hasColumn('time_off_requests', 'owner_scope');
        $hasRoutesTable = Schema::hasTable('approval_routes');

        $query->where(function ($outer) use ($hasDivIsBd, $hasPositionCol, $hasReqOwnerScope, $hasRoutesTable, $allowedBdFlags) {
            if (in_array(1, $allowedBdFlags, true)) {
                $outer->orWhere(function ($bdBranch) use ($hasDivIsBd, $hasReqOwnerScope, $hasRoutesTable) {
                    $bdBranch->where(function ($cond) use ($hasDivIsBd, $hasReqOwnerScope, $hasRoutesTable) {
                        if ($hasReqOwnerScope) {
                            $cond->orWhere('owner_scope', 'bd');
                        }

                        if ($hasDivIsBd) {
                            $cond->orWhereHas('employes.division', function ($dq) {
                                $dq->where('is_bd', 1);
                            });
                        }

                        if ($hasRoutesTable) {
                            $this->applyBdCustomRouteWhere($cond, true);
                        }
                    });
                });
            }

            if (in_array(0, $allowedBdFlags, true)) {
                $outer->orWhere(function ($nonBdBranch) use ($hasDivIsBd, $hasPositionCol, $hasReqOwnerScope, $hasRoutesTable) {
                    if ($hasReqOwnerScope) {
                        $nonBdBranch->where(function ($q) {
                            $q->whereNull('owner_scope')->orWhere('owner_scope', '!=', 'bd');
                        });
                    }

                    if ($hasDivIsBd) {
                        $nonBdBranch->whereHas('employes.division', function ($dq) {
                            $dq->where(function ($subDiv) {
                                $subDiv->where('is_bd', 0)->orWhereNull('is_bd');
                            });
                        });
                    }

                    if ($hasRoutesTable) {
                        $this->applyBdCustomRouteWhere($nonBdBranch, false);
                    }

                    $nonBdBranch->where(function ($eligibleForOwner) use ($hasPositionCol, $hasReqOwnerScope) {
                        if ($hasReqOwnerScope) {
                            $eligibleForOwner->orWhere('owner_scope', 'utama')
                                ->orWhere('owner_scope', 'management');
                        }

                        $eligibleForOwner->orWhereHas('employes', function ($eq) use ($hasPositionCol) {
                            $eq->where(function ($mgrClause) use ($hasPositionCol) {
                                if ($hasPositionCol) {
                                    $mgrClause->where(function ($pQuery) {
                                        foreach ($this->managerKeywords as $idx => $kw) {
                                            if ($idx === 0) {
                                                $pQuery->where('position', 'LIKE', "%{$kw}%");
                                            } else {
                                                $pQuery->orWhere('position', 'LIKE', "%{$kw}%");
                                            }
                                        }
                                    });
                                }

                                $mgrClause->orWhereHas('user.role', function ($rq) {
                                    $rq->where(function ($rQuery) {
                                        foreach ($this->managerKeywords as $idx => $kw) {
                                            if ($idx === 0) {
                                                $rQuery->where('name', 'LIKE', "%{$kw}%");
                                            } else {
                                                $rQuery->orWhere('name', 'LIKE', "%{$kw}%");
                                            }
                                        }
                                    });
                                });
                            });
                        });
                    });
                });
            }
        });
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder $query
     */
    protected function applyBdCustomRouteWhere($query, bool $mustMatchBdRoute): void
    {
        $hasTargetType = Schema::hasColumn('approval_routes', 'target_type');
        $hasOwnerScope = Schema::hasColumn('approval_routes', 'owner_scope');
        $hasRequestType = Schema::hasColumn('approval_routes', 'request_type');
        $hasIsActive = Schema::hasColumn('approval_routes', 'is_active');
        $hasEmployeCol = Schema::hasColumn('approval_routes', 'employe_id');
        $hasTargetUserCol = Schema::hasColumn('approval_routes', 'target_user_id');
        $hasDivCol = Schema::hasColumn('approval_routes', 'division_id');

        if (!$hasTargetType && !$hasOwnerScope) {
            return;
        }

        $method = $mustMatchBdRoute ? 'orWhereHas' : 'whereDoesntHave';

        $query->{$method}('employes', function ($eq) use (
            $hasTargetType,
            $hasOwnerScope,
            $hasRequestType,
            $hasIsActive,
            $hasEmployeCol,
            $hasTargetUserCol,
            $hasDivCol
        ) {
            $eq->where(function ($rq) use (
                $hasTargetType,
                $hasOwnerScope,
                $hasRequestType,
                $hasIsActive,
                $hasEmployeCol,
                $hasTargetUserCol,
                $hasDivCol
            ) {
                $applyBdConditions = function ($sub) use ($hasTargetType, $hasOwnerScope, $hasRequestType, $hasIsActive) {
                    if ($hasIsActive) {
                        $sub->where('is_active', 1);
                    }
                    if ($hasRequestType) {
                        $sub->whereIn('request_type', ['time_off', 'all']);
                    }
                    $sub->where(function ($t) use ($hasTargetType, $hasOwnerScope) {
                        if ($hasTargetType) {
                            $t->where('target_type', 'owner_bd');
                        }
                        if ($hasOwnerScope) {
                            $m = $hasTargetType ? 'orWhere' : 'where';
                            $t->{$m}('owner_scope', 'bd');
                        }
                    });
                };

                $empIdCol = $hasEmployeCol ? 'employe_id' : ($hasTargetUserCol ? 'target_user_id' : null);

                if ($empIdCol) {
                    $rq->whereIn('id', function ($sub) use ($empIdCol, $applyBdConditions) {
                        $sub->select($empIdCol)
                            ->from('approval_routes')
                            ->whereNotNull($empIdCol);
                        $applyBdConditions($sub);
                    });
                }

                if ($hasDivCol) {
                    $divMethod = $empIdCol ? 'orWhereIn' : 'whereIn';
                    $rq->{$divMethod}('division_id', function ($sub) use ($empIdCol, $applyBdConditions) {
                        $sub->select('division_id')
                            ->from('approval_routes')
                            ->whereNotNull('division_id');
                        if ($empIdCol) {
                            $sub->whereNull($empIdCol);
                        }
                        $applyBdConditions($sub);
                    });
                }
            });
        });
    }

    /**
     * @param int[] $allowedBdFlags
     */
    protected function isRequestInScope(TimeOffRequest $request, array $allowedBdFlags): bool
    {
        $employe = $request->employes;
        if (!$employe) {
            return false;
        }

        $hasDivIsBd = Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd');
        $hasReqOwnerScope = Schema::hasTable('time_off_requests') && Schema::hasColumn('time_off_requests', 'owner_scope');
        $divFlag = $hasDivIsBd ? (int) ($employe->division?->is_bd ?? 0) : 0;

        $routedToBd = ($hasReqOwnerScope && ($request->owner_scope ?? null) === 'bd') || $divFlag === 1;
        $hasExplicitNonBdOwnerRoute = false;

        if (Schema::hasTable('approval_routes')) {
            $customRoute = $this->routingService->findActiveCustomRoute($employe, 'time_off');
            if ($customRoute) {
                $targetType = (string) ($customRoute->target_type ?? '');
                $routeScope = Schema::hasColumn('approval_routes', 'owner_scope') ? (string) ($customRoute->owner_scope ?? '') : '';

                if ($targetType === 'owner_bd' || $routeScope === 'bd') {
                    $routedToBd = true;
                } elseif (in_array($targetType, ['owner_utama', 'management'], true) || in_array($routeScope, ['utama', 'management'], true)) {
                    $hasExplicitNonBdOwnerRoute = true;
                }
            }
        }

        if ($routedToBd) {
            return in_array(1, $allowedBdFlags, true);
        }

        if (!in_array(0, $allowedBdFlags, true)) {
            return false;
        }

        if ($hasExplicitNonBdOwnerRoute) {
            return true;
        }

        if ($hasReqOwnerScope && in_array((string) ($request->owner_scope ?? ''), ['utama', 'management'], true)) {
            return true;
        }

        return $this->isManagerEmploye($employe);
    }

    protected function isManagerEmploye(Employe $employe): bool
    {
        $position = strtolower(trim((string) ($employe->position ?? '')));
        foreach ($this->managerKeywords as $kw) {
            if ($position !== '' && str_contains($position, $kw)) {
                return true;
            }
        }

        $roleName = strtolower(trim((string) ($employe->user?->role?->name ?? '')));
        foreach ($this->managerKeywords as $kw) {
            if ($roleName !== '' && str_contains($roleName, $kw)) {
                return true;
            }
        }

        return false;
    }

    protected function resolveEmploye($user): ?Employe
    {
        if (!$user) {
            return null;
        }
        $employeId = $user->id_employes ?? $user->employe_id ?? null;
        return $user->employe ?? ($employeId ? Employe::with('division')->find($employeId) : null);
    }
}

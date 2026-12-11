<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\OvertimeRequest;
use App\Services\ApprovalRoutingService;
use App\Services\OvertimeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OvertimeApprovalController extends Controller
{
    public function __construct(
        protected OvertimeService $overtimeService,
        protected ApprovalRoutingService $routingService
    ) {}

    public function index(Request $request)
    {
        $atasan = $this->resolveEmploye(Auth::user());
        $subordinateIds = $this->resolveSubordinateIds($atasan);
        $hasCurrentApproverCol = Schema::hasColumn('overtime_requests', 'current_approver_id');

        $basePendingQuery = OvertimeRequest::with(['employes.division', 'employes.user', 'shift'])
            ->where('manager_status', 'pending')
            ->where('status', 'pending');

        $this->applyAtasanPendingScope($basePendingQuery, $atasan, $subordinateIds, $hasCurrentApproverCol);

        $baseApprovedQuery = OvertimeRequest::with(['employes.division', 'employes.user', 'shift'])
            ->where('status', 'approved')
            ->where(function ($q) use ($atasan, $subordinateIds) {
                $q->where('manager_approved_by', $atasan?->id ?? 0)
                    ->orWhere(function ($sub) use ($atasan, $subordinateIds) {
                        $sub->whereIn('employes_id', $subordinateIds->isEmpty() ? [0] : $subordinateIds);
                        $this->applyNonOverriddenCustomRouteWhere($sub, $atasan, 'overtime');
                    });
            });

        if ($search = trim((string) $request->input('search'))) {
            $applySearch = function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reason', 'LIKE', "%{$search}%")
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
                    $query->whereBetween('overtime_date', [$startOfMonth, $endOfMonth]);
                };

                $applyMonth($basePendingQuery);
                $applyMonth($baseApprovedQuery);
            } catch (\Throwable $e) {
                // Abaikan jika format bulan tidak valid
            }
        }

        $requests = (clone $basePendingQuery)
            ->latest('overtime_date')
            ->latest()
            ->paginate(15);

        $approvedRequests = (clone $baseApprovedQuery)
            ->latest('manager_approved_at')
            ->latest('overtime_date')
            ->paginate(10, ['*'], 'approved_page');

        return view('atasan.overtime-approval.index', compact('requests', 'approvedRequests'));
    }

    public function show(int $id)
    {
        $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user', 'shift'])->findOrFail($id);

        return view('atasan.overtime-approval.show', compact('overtimeRequest'));
    }

    public function approve(int $id)
    {
        $atasan = $this->resolveEmploye(Auth::user());
        $alreadyProcessed = false;
        $routedToOwner = false;
        $unauthorized = false;
        $successMessage = 'Pengajuan lembur berhasil disetujui (Final).';
        $hasCurrentApproverCol = Schema::hasColumn('overtime_requests', 'current_approver_id');

        DB::transaction(function () use ($id, $atasan, &$alreadyProcessed, &$routedToOwner, &$unauthorized, &$successMessage, $hasCurrentApproverCol) {
            $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($this->isRoutedToOwnerOrManagement($overtimeRequest, 'overtime')) {
                $routedToOwner = true;
                return;
            }

            $assignedApproverId = $hasCurrentApproverCol && $overtimeRequest->current_approver_id
                ? (int) $overtimeRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $overtimeRequest->employes, $assignedApproverId)) {
                $unauthorized = true;
                return;
            }

            if ($overtimeRequest->status !== 'pending') {
                $alreadyProcessed = true;
                return;
            }

            $next = $overtimeRequest->employes
                ? $this->routingService->resolveNextApprover($overtimeRequest->employes, $atasan, 'overtime')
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
                $overtimeRequest->update($updateData);
                $successMessage = 'Pengajuan lembur disetujui dan diteruskan ke atasan berikutnya.';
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
                $overtimeRequest->update($updateData);
                $successMessage = 'Pengajuan lembur disetujui dan diteruskan ke Owner (Management).';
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
            $overtimeRequest->update($updateData);

            $this->overtimeService->applyApprovedOvertime($overtimeRequest);
        });

        if ($unauthorized) {
            return back()->with('error', 'Anda tidak memiliki hak atau bukan approver aktif untuk pengajuan lembur ini.');
        }

        if ($routedToOwner) {
            return back()->with('error', 'Pengajuan lembur ini diarahkan langsung ke Owner / Management sesuai rute.');
        }

        if ($alreadyProcessed) {
            return back()->with('error', 'Pengajuan lembur sudah diproses sebelumnya.');
        }

        return redirect()->route('atasan.overtime-approval.index')
            ->with('success', $successMessage);
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $atasan = $this->resolveEmploye(Auth::user());
        $alreadyProcessed = false;
        $unauthorized = false;
        $hasCurrentApproverCol = Schema::hasColumn('overtime_requests', 'current_approver_id');

        DB::transaction(function () use ($request, $id, $atasan, &$alreadyProcessed, &$unauthorized, $hasCurrentApproverCol) {
            $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user'])
                ->lockForUpdate()
                ->findOrFail($id);

            $assignedApproverId = $hasCurrentApproverCol && $overtimeRequest->current_approver_id
                ? (int) $overtimeRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $overtimeRequest->employes, $assignedApproverId)) {
                $unauthorized = true;
                return;
            }

            if ($overtimeRequest->status !== 'pending') {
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
            $overtimeRequest->update($rejectData);

            $this->overtimeService->restoreOvertime($overtimeRequest);
        });

        if ($unauthorized) {
            return back()->with('error', 'Anda tidak memiliki hak untuk menolak pengajuan lembur ini.');
        }

        if ($alreadyProcessed) {
            return back()->with('error', 'Pengajuan lembur sudah diproses sebelumnya.');
        }

        return redirect()->route('atasan.overtime-approval.index')
            ->with('success', 'Pengajuan lembur ditolak.');
    }

    public function reset(int $id)
    {
        $overtimeRequest = OvertimeRequest::with('employes')->findOrFail($id);

        DB::transaction(function () use ($overtimeRequest) {
            if ($overtimeRequest->status === 'approved') {
                $this->overtimeService->restoreOvertime($overtimeRequest);
            }

            $initialRoute = $overtimeRequest->employes
                ? $this->routingService->resolveInitialApprover($overtimeRequest->employes, 'overtime')
                : null;

            $resetData = [
                'status' => 'pending',
                'manager_status' => 'pending',
                'manager_approved_by' => null,
                'manager_approved_at' => null,
                'manager_rejected_reason' => null,
                'owner_status' => 'pending',
                'hrd_status' => 'pending',
            ];

            if (Schema::hasColumn('overtime_requests', 'current_approver_id')) {
                $resetData['current_approver_id'] = $initialRoute['approver_employe_id'] ?? null;
            }

            if (Schema::hasColumn('overtime_requests', 'owner_scope') && $initialRoute) {
                $resetData['owner_scope'] = $initialRoute['owner_scope'] ?? null;
            }

            $overtimeRequest->update($resetData);
        });

        return redirect()->route('atasan.overtime-approval.show', $overtimeRequest->id)
            ->with('success', 'Status pengajuan lembur berhasil di-reset ke Pending.');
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
                        $this->applyNonOverriddenCustomRouteWhere($teamBranch, $atasan, 'overtime');
                    });
            } else {
                $outer->whereIn('employes_id', $ids);
                $this->applyNonOverriddenCustomRouteWhere($outer, $atasan, 'overtime');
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

        $query->whereHas('employes', function ($eq) use ($atasanId, $requestType) {
            $eq->whereNotIn('id', function ($sub) use ($atasanId, $requestType) {
                $sub->select('employe_id')
                    ->from('approval_routes')
                    ->where('is_active', 1)
                    ->whereNotNull('employe_id')
                    ->whereIn('request_type', [$requestType, 'all'])
                    ->where(function ($rule) use ($atasanId) {
                        $rule->whereIn('target_type', ['owner_bd', 'owner_utama', 'management'])
                            ->orWhere(function ($empTarget) use ($atasanId) {
                                $empTarget->where('target_type', 'employe')
                                    ->where('approver_employe_id', '!=', $atasanId);
                            });
                    });
            });
        });
    }

    protected function isRoutedToOwnerOrManagement(OvertimeRequest $request, string $requestType): bool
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

        if ($this->routingService->canApproveFor($atasan, $requester, 'overtime', $assignedApproverId)) {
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

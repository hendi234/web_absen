<?php

namespace App\Http\Controllers\Management;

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
        $owner = $this->resolveEmploye(Auth::user());
        $ownerScope = $this->resolveOwnerScope($owner);
        $hasCurrentApproverCol = Schema::hasColumn('overtime_requests', 'current_approver_id');

        $basePendingQuery = OvertimeRequest::with(['employes.division', 'employes.user', 'shift'])
            ->where('status', 'pending');

        $this->applyManagementScope($basePendingQuery, $owner, $ownerScope, $hasCurrentApproverCol);

        $baseApprovedQuery = OvertimeRequest::with(['employes.division', 'employes.user', 'shift'])
            ->where('status', 'approved')
            ->where(function ($q) use ($owner, $ownerScope, $hasCurrentApproverCol) {
                $q->where('owner_status', 'approved')
                    ->orWhere(function ($sub) use ($owner, $ownerScope, $hasCurrentApproverCol) {
                        $this->applyManagementScope($sub, $owner, $ownerScope, $hasCurrentApproverCol);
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
            ->latest('owner_approved_at')
            ->latest('overtime_date')
            ->paginate(10, ['*'], 'approved_page');

        return view('management.overtime-approval.index', compact('requests', 'approvedRequests', 'ownerScope'));
    }

    public function show(int $id)
    {
        $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user', 'shift'])->findOrFail($id);

        return view('management.overtime-approval.show', compact('overtimeRequest'));
    }

    public function approve(int $id)
    {
        $owner = $this->resolveEmploye(Auth::user());
        $ownerScope = $this->resolveOwnerScope($owner);
        $alreadyProcessed = false;
        $outOfScope = false;
        $hasCurrentApproverCol = Schema::hasColumn('overtime_requests', 'current_approver_id');

        DB::transaction(function () use ($id, $owner, $ownerScope, &$alreadyProcessed, &$outOfScope, $hasCurrentApproverCol) {
            $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user'])
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$this->isRequestInScope($overtimeRequest, $owner, $ownerScope)) {
                $outOfScope = true;
                return;
            }

            if ($overtimeRequest->status !== 'pending') {
                $alreadyProcessed = true;
                return;
            }

            $updateData = [
                'manager_status' => 'approved',
                'owner_status' => 'approved',
                'owner_approved_by' => $owner?->id,
                'owner_approved_at' => now(),
                'owner_rejected_reason' => null,
                'status' => 'approved',
                'hrd_status' => 'approved',
            ];

            if ($hasCurrentApproverCol) {
                $updateData['current_approver_id'] = null;
            }

            $overtimeRequest->update($updateData);

            $this->overtimeService->applyApprovedOvertime($overtimeRequest);
        });

        if ($outOfScope) {
            return back()->with('error', 'Pengajuan lembur ini berada di luar cakupan persetujuan Owner Anda.');
        }

        if ($alreadyProcessed) {
            return back()->with('error', 'Pengajuan lembur sudah diproses sebelumnya.');
        }

        return redirect()->route('management.overtime-approval.index')
            ->with('success', 'Pengajuan lembur berhasil disetujui oleh Owner / Management.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $owner = $this->resolveEmploye(Auth::user());
        $ownerScope = $this->resolveOwnerScope($owner);
        $alreadyProcessed = false;
        $outOfScope = false;
        $hasCurrentApproverCol = Schema::hasColumn('overtime_requests', 'current_approver_id');

        DB::transaction(function () use ($request, $id, $owner, $ownerScope, &$alreadyProcessed, &$outOfScope, $hasCurrentApproverCol) {
            $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user'])
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$this->isRequestInScope($overtimeRequest, $owner, $ownerScope)) {
                $outOfScope = true;
                return;
            }

            if ($overtimeRequest->status !== 'pending') {
                $alreadyProcessed = true;
                return;
            }

            $rejectData = [
                'owner_status' => 'rejected',
                'owner_approved_by' => $owner?->id,
                'owner_approved_at' => now(),
                'owner_rejected_reason' => $request->input('reason'),
                'status' => 'rejected',
                'hrd_status' => 'rejected',
            ];

            if ($hasCurrentApproverCol) {
                $rejectData['current_approver_id'] = null;
            }

            $overtimeRequest->update($rejectData);

            $this->overtimeService->restoreOvertime($overtimeRequest);
        });

        if ($outOfScope) {
            return back()->with('error', 'Pengajuan lembur ini berada di luar cakupan persetujuan Owner Anda.');
        }

        if ($alreadyProcessed) {
            return back()->with('error', 'Pengajuan lembur sudah diproses sebelumnya.');
        }

        return redirect()->route('management.overtime-approval.index')
            ->with('success', 'Pengajuan lembur ditolak oleh Owner / Management.');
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
                'owner_status' => 'pending',
                'owner_approved_by' => null,
                'owner_approved_at' => null,
                'owner_rejected_reason' => null,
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

        return redirect()->route('management.overtime-approval.show', $overtimeRequest->id)
            ->with('success', 'Status pengajuan lembur berhasil di-reset ke Pending.');
    }

    protected function resolveOwnerScope(?Employe $owner): string
    {
        if ($owner && method_exists($this->routingService, 'resolveOwnerScope')) {
            return $this->routingService->resolveOwnerScope($owner);
        }

        $name = strtolower(trim((string) ($owner?->name ?? $owner?->user?->name ?? '')));
        if (str_contains($name, 'bd') || str_contains($name, 'business development')) {
            return 'bd';
        }

        return 'utama';
    }

    protected function applyManagementScope($query, ?Employe $owner, string $ownerScope, bool $hasCurrentApproverCol): void
    {
        $ownerId = (int) ($owner?->id ?? 0);
        $hasOwnerScopeCol = Schema::hasColumn('overtime_requests', 'owner_scope');
        $hasRoutesTable = Schema::hasTable('approval_routes');

        $query->where(function ($outer) use ($owner, $ownerId, $ownerScope, $hasCurrentApproverCol, $hasOwnerScopeCol, $hasRoutesTable) {
            if ($hasCurrentApproverCol && $ownerId > 0) {
                $outer->orWhere('current_approver_id', $ownerId);
            }

            if ($hasOwnerScopeCol) {
                $outer->orWhere('owner_scope', $ownerScope)
                    ->orWhere('owner_scope', 'management');
            }

            $outer->orWhereHas('employes', function ($eq) use ($owner, $ownerScope, $hasRoutesTable) {
                $eq->where(function ($empMatch) use ($owner, $ownerScope, $hasRoutesTable) {
                    if ($ownerScope === 'bd') {
                        $empMatch->whereHas('division', function ($dq) {
                            $dq->where('is_bd', true);
                        });
                    } else {
                        $empMatch->where(function ($levelOrDiv) use ($owner) {
                            $levelOrDiv->where('position', 'LIKE', '%manager%')
                                ->orWhere('position', 'LIKE', '%head%');

                            if ($owner && $owner->division_id && !($owner->division?->is_bd ?? false)) {
                                $levelOrDiv->orWhere('division_id', $owner->division_id);
                            }
                        });
                    }

                    if ($hasRoutesTable) {
                        $targetTypes = $ownerScope === 'bd'
                            ? ['owner_bd', 'management']
                            : ['owner_utama', 'management'];

                        $empMatch->orWhereIn('id', function ($sub) use ($targetTypes) {
                            $sub->select('employe_id')
                                ->from('approval_routes')
                                ->where('is_active', 1)
                                ->whereNotNull('employe_id')
                                ->whereIn('request_type', ['overtime', 'all'])
                                ->whereIn('target_type', $targetTypes);
                        });
                    }
                });
            });
        });
    }

    protected function isRequestInScope(OvertimeRequest $request, ?Employe $owner, string $ownerScope): bool
    {
        $ownerId = (int) ($owner?->id ?? 0);

        if (Schema::hasColumn('overtime_requests', 'current_approver_id') && (int) ($request->current_approver_id ?? 0) === $ownerId && $ownerId > 0) {
            return true;
        }

        if (Schema::hasColumn('overtime_requests', 'owner_scope') && !empty($request->owner_scope)) {
            if (in_array($request->owner_scope, [$ownerScope, 'management'], true)) {
                return true;
            }
            if ($request->owner_scope !== $ownerScope) {
                return false;
            }
        }

        $employe = $request->employes;
        if (!$employe) {
            return false;
        }

        if (Schema::hasTable('approval_routes') && method_exists($this->routingService, 'findActiveCustomRoute')) {
            $route = $this->routingService->findActiveCustomRoute($employe, 'overtime');
            if ($route && in_array($route->target_type ?? '', ['owner_bd', 'owner_utama', 'management'], true)) {
                if ($ownerScope === 'bd') {
                    return in_array($route->target_type, ['owner_bd', 'management'], true);
                }
                return in_array($route->target_type, ['owner_utama', 'management'], true);
            }
        }

        $isBd = (bool) ($employe->division?->is_bd ?? false);
        if ($ownerScope === 'bd') {
            return $isBd;
        }

        $position = strtolower(trim((string) ($employe->position ?? '')));
        if (str_contains($position, 'manager') || str_contains($position, 'head')) {
            return true;
        }

        return $owner && $owner->division_id && !$isBd && (int) $employe->division_id === (int) $owner->division_id;
    }

    protected function resolveEmploye($user): ?Employe
    {
        if (!$user) {
            return null;
        }

        $employeId = $user->id_employes ?? $user->employe_id ?? null;

        return $user->employe ?? ($employeId ? Employe::with(['division', 'user'])->find($employeId) : null);
    }
}

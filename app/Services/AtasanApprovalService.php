<?php

namespace App\Services;

use App\Models\Employe;
use App\Models\OvertimeRequest;
use App\Models\TimeOffRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AtasanApprovalService
{
    public function __construct(
        protected TimeOffService $timeOffService,
        protected OvertimeService $overtimeService,
        protected ApprovalRoutingService $routingService
    ) {}

    /**
     * @return array{success: bool, message: string, status: int}
     */
    public function approveTimeOff(User $actor, int $id): array
    {
        $atasan = $this->resolveEmploye($actor);
        $result = [
            'success' => true,
            'message' => 'Pengajuan Time Off berhasil disetujui (Final) dan saldo cuti telah diperbarui.',
            'status'  => 200,
        ];

        DB::transaction(function () use ($id, $atasan, &$result) {
            $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($this->isRoutedToOwnerOrManagement($timeOffRequest, 'time_off')) {
                $result = [
                    'success' => false,
                    'message' => 'Pengajuan ini diarahkan langsung ke Owner / Management sesuai rute.',
                    'status'  => 422,
                ];
                return;
            }

            $assignedApproverId = $timeOffRequest->current_approver_id
                ? (int) $timeOffRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $timeOffRequest->employes, 'time_off', $assignedApproverId)) {
                $result = [
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak atau bukan approver aktif untuk pengajuan ini.',
                    'status'  => 403,
                ];
                return;
            }

            if ($timeOffRequest->status !== 'pending') {
                $result = [
                    'success' => false,
                    'message' => 'Pengajuan sudah diproses sebelumnya.',
                    'status'  => 422,
                ];
                return;
            }

            $next = $timeOffRequest->employes
                ? $this->routingService->resolveNextApprover($timeOffRequest->employes, $atasan, 'time_off')
                : ['stage' => 'completed', 'approver_employe_id' => null, 'is_final' => true];

            if ($next['stage'] === 'atasan' && !empty($next['approver_employe_id']) && (int) $next['approver_employe_id'] !== (int) ($atasan?->id ?? 0)) {
                $timeOffRequest->update([
                    'manager_status'          => 'pending',
                    'manager_approved_by'     => $atasan?->id,
                    'manager_approved_at'     => now(),
                    'manager_rejected_reason' => null,
                    'current_approver_id'     => $next['approver_employe_id'],
                ]);
                $result['message'] = 'Pengajuan Time Off disetujui dan diteruskan ke atasan berikutnya.';
                return;
            }

            if ($next['stage'] === 'management') {
                $timeOffRequest->update([
                    'manager_status'          => 'approved',
                    'manager_approved_by'     => $atasan?->id,
                    'manager_approved_at'     => now(),
                    'manager_rejected_reason' => null,
                    'current_approver_id'     => $next['approver_employe_id'],
                ]);
                $result['message'] = 'Pengajuan Time Off disetujui dan diteruskan ke Owner (Management).';
                return;
            }

            $timeOffRequest->update([
                'manager_status'          => 'approved',
                'manager_approved_by'     => $atasan?->id,
                'manager_approved_at'     => now(),
                'manager_rejected_reason' => null,
                'status'                  => 'approved',
                'hrd_status'              => 'approved',
                'current_approver_id'     => null,
            ]);

            $this->timeOffService->applyApprovedTimeOff($timeOffRequest);
        });

        return $result;
    }

    /**
     * @return array{success: bool, message: string, status: int}
     */
    public function rejectTimeOff(User $actor, int $id, ?string $reason): array
    {
        $atasan = $this->resolveEmploye($actor);
        $result = [
            'success' => true,
            'message' => 'Pengajuan Time Off ditolak.',
            'status'  => 200,
        ];

        DB::transaction(function () use ($id, $atasan, $reason, &$result) {
            $timeOffRequest = TimeOffRequest::with(['employes.division', 'employes.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($id);

            $assignedApproverId = $timeOffRequest->current_approver_id
                ? (int) $timeOffRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $timeOffRequest->employes, 'time_off', $assignedApproverId)) {
                $result = [
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak untuk menolak pengajuan ini.',
                    'status'  => 403,
                ];
                return;
            }

            if ($timeOffRequest->status !== 'pending') {
                $result = [
                    'success' => false,
                    'message' => 'Pengajuan sudah diproses sebelumnya.',
                    'status'  => 422,
                ];
                return;
            }

            $timeOffRequest->update([
                'manager_status'          => 'rejected',
                'manager_approved_by'     => $atasan?->id,
                'manager_approved_at'     => now(),
                'manager_rejected_reason' => $reason,
                'status'                  => 'rejected',
                'hrd_status'              => 'rejected',
                'current_approver_id'     => null,
            ]);

            $this->timeOffService->restoreBalanceForCancelledOrRejectedRequest($timeOffRequest);
        });

        return $result;
    }

    /**
     * @return array{success: bool, message: string, status: int}
     */
    public function approveOvertime(User $actor, int $id): array
    {
        $atasan = $this->resolveEmploye($actor);
        $result = [
            'success' => true,
            'message' => 'Pengajuan lembur berhasil disetujui (Final).',
            'status'  => 200,
        ];

        DB::transaction(function () use ($id, $atasan, &$result) {
            $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($this->isRoutedToOwnerOrManagement($overtimeRequest, 'overtime')) {
                $result = [
                    'success' => false,
                    'message' => 'Pengajuan lembur ini diarahkan langsung ke Owner / Management sesuai rute.',
                    'status'  => 422,
                ];
                return;
            }

            $assignedApproverId = $overtimeRequest->current_approver_id
                ? (int) $overtimeRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $overtimeRequest->employes, 'overtime', $assignedApproverId)) {
                $result = [
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak atau bukan approver aktif untuk pengajuan lembur ini.',
                    'status'  => 403,
                ];
                return;
            }

            if ($overtimeRequest->status !== 'pending') {
                $result = [
                    'success' => false,
                    'message' => 'Pengajuan lembur sudah diproses sebelumnya.',
                    'status'  => 422,
                ];
                return;
            }

            $next = $overtimeRequest->employes
                ? $this->routingService->resolveNextApprover($overtimeRequest->employes, $atasan, 'overtime')
                : ['stage' => 'completed', 'approver_employe_id' => null, 'is_final' => true];

            if ($next['stage'] === 'atasan' && !empty($next['approver_employe_id']) && (int) $next['approver_employe_id'] !== (int) ($atasan?->id ?? 0)) {
                $overtimeRequest->update([
                    'manager_status'          => 'pending',
                    'manager_approved_by'     => $atasan?->id,
                    'manager_approved_at'     => now(),
                    'manager_rejected_reason' => null,
                    'current_approver_id'     => $next['approver_employe_id'],
                ]);
                $result['message'] = 'Pengajuan lembur disetujui dan diteruskan ke atasan berikutnya.';
                return;
            }

            if ($next['stage'] === 'management') {
                $overtimeRequest->update([
                    'manager_status'          => 'approved',
                    'manager_approved_by'     => $atasan?->id,
                    'manager_approved_at'     => now(),
                    'manager_rejected_reason' => null,
                    'current_approver_id'     => $next['approver_employe_id'],
                ]);
                $result['message'] = 'Pengajuan lembur disetujui dan diteruskan ke Owner (Management).';
                return;
            }

            $overtimeRequest->update([
                'manager_status'          => 'approved',
                'manager_approved_by'     => $atasan?->id,
                'manager_approved_at'     => now(),
                'manager_rejected_reason' => null,
                'status'                  => 'approved',
                'hrd_status'              => 'approved',
                'current_approver_id'     => null,
            ]);

            $this->overtimeService->applyApprovedOvertime($overtimeRequest);
        });

        return $result;
    }

    /**
     * @return array{success: bool, message: string, status: int}
     */
    public function rejectOvertime(User $actor, int $id, ?string $reason): array
    {
        $atasan = $this->resolveEmploye($actor);
        $result = [
            'success' => true,
            'message' => 'Pengajuan lembur ditolak.',
            'status'  => 200,
        ];

        DB::transaction(function () use ($id, $atasan, $reason, &$result) {
            $overtimeRequest = OvertimeRequest::with(['employes.division', 'employes.user'])
                ->lockForUpdate()
                ->findOrFail($id);

            $assignedApproverId = $overtimeRequest->current_approver_id
                ? (int) $overtimeRequest->current_approver_id
                : null;

            $isAssignedApprover = $assignedApproverId !== null && (int) ($atasan?->id ?? 0) === $assignedApproverId;
            if (!$isAssignedApprover && !$this->canAtasanApproveRequester($atasan, $overtimeRequest->employes, 'overtime', $assignedApproverId)) {
                $result = [
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak untuk menolak pengajuan lembur ini.',
                    'status'  => 403,
                ];
                return;
            }

            if ($overtimeRequest->status !== 'pending') {
                $result = [
                    'success' => false,
                    'message' => 'Pengajuan lembur sudah diproses sebelumnya.',
                    'status'  => 422,
                ];
                return;
            }

            $overtimeRequest->update([
                'manager_status'          => 'rejected',
                'manager_approved_by'     => $atasan?->id,
                'manager_approved_at'     => now(),
                'manager_rejected_reason' => $reason,
                'status'                  => 'rejected',
                'hrd_status'              => 'rejected',
                'current_approver_id'     => null,
            ]);

            $this->overtimeService->restoreOvertime($overtimeRequest);
        });

        return $result;
    }

    protected function resolveEmploye(User $user): ?Employe
    {
        $employeId = $user->id_employes ?? null;

        return $user->employe ?? ($employeId ? Employe::with(['division', 'user'])->find($employeId) : null);
    }

    protected function isRoutedToOwnerOrManagement(TimeOffRequest|OvertimeRequest $request, string $requestType): bool
    {
        if (($request->owner_scope ?? null) === 'bd') {
            return true;
        }

        $employe = $request->employes;
        if (!$employe) {
            return false;
        }

        $route = $this->routingService->findActiveCustomRoute($employe, $requestType);
        if ($route && in_array($route->target_type ?? '', ['owner_bd', 'owner_utama', 'management'], true)) {
            return true;
        }

        return false;
    }

    protected function canAtasanApproveRequester(?Employe $atasan, ?Employe $requester, string $requestType, ?int $assignedApproverId = null): bool
    {
        if (!$atasan || !$requester || (int) $atasan->id === (int) $requester->id) {
            return false;
        }

        if ($this->routingService->canApproveFor($atasan, $requester, $requestType, $assignedApproverId)) {
            return true;
        }

        if ((int) ($requester->atasan_id ?? 0) === (int) $atasan->id) {
            return true;
        }

        $hasExplicitOtherAtasan = !empty($requester->atasan_id) && (int) $requester->atasan_id !== (int) $atasan->id;
        if ($hasExplicitOtherAtasan && $this->routingService->resolvePositionLevel($atasan) < ApprovalRoutingService::LEVEL_MANAGER) {
            return false;
        }

        if ($atasan->division_id && (int) $atasan->division_id === (int) $requester->division_id) {
            $atasanLevel = $this->routingService->resolvePositionLevel($atasan);
            $requesterLevel = $this->routingService->resolvePositionLevel($requester);

            return $atasanLevel >= $requesterLevel;
        }

        return false;
    }
}

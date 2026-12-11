<?php

namespace App\Services;

use App\Models\ApprovalRoute;
use App\Models\Employe;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ApprovalRoutingService
{
    public const ROLE_ATASAN = 3;
    public const ROLE_KARYAWAN = 4;
    public const ROLE_MANAGEMENT = 5;

    /**
     * Hierarki level jabatan standar di dalam satu divisi.
     * - LEVEL_STAFF (1): Default untuk karyawan kantor, staff, maupun tim lapangan.
     * - LEVEL_SPV (2): Approver lapis 1 di divisi (SPV / Supervisor / Leader / Kepala Gudang).
     * - LEVEL_MANAGER (3): Approver lapis 2 / puncak di divisi (Manager / Head / BM).
     */
    public const LEVEL_STAFF = 1;
    public const LEVEL_SPV = 2;
    public const LEVEL_MANAGER = 3;

    /**
     * Tipe pengajuan yang memerlukan persetujuan final Owner (Management) setelah Atasan.
     */
    protected const ALWAYS_ESCALATE_TO_OWNER = [
        'reimbursement',
        'kasbon',
    ];

    /**
     * Tentukan approver awal saat pengajuan dibuat:
     * 1. Custom rute aktif SuperAdmin (prioritas: per user employe_id, lalu per division_id;
     *    mendukung target owner_bd, owner_utama, management, atau employe atasan tertentu)
     * 2. Jika `atasan_id` diisi -> gunakan rantai `atasan_id` bertingkat (override / pemisah tim khusus)
     * 3. Jika `atasan_id` kosong -> otomatis cari approver di Divisi yang sama berdasarkan Level Jabatan:
     *    - Karyawan / Staff / Lapangan -> semua SPV & Manager/Head di divisi tersebut
     *    - SPV -> Manager/Head di divisi tersebut; jika TIDAK ada Manager/Head di divisi,
     *      tidak otomatis ke Owner -> kembalikan stage `unassigned_manager` agar SuperAdmin
     *      membuatkan Custom Rute Approval (misal ke Owner BD).
     *    - Manager/Head -> lanjut ke Owner (BD / Utama)
     */
    public function resolveInitialApprover(Employe $employe, string $requestType = 'time_off'): array
    {
        $employe->loadMissing(['division', 'user', 'atasan.user']);
        $isBd = (bool) ($employe->division?->is_bd ?? false);
        $defaultOwnerScope = $isBd ? 'bd' : 'utama';

        // 1. Cek custom route aktif dari SuperAdmin (per user -> per divisi)
        $customRoute = $this->findActiveCustomRoute($employe, $requestType);
        if ($customRoute) {
            $source = $customRoute->employe_id ? 'custom_employe' : 'custom_division';

            if (in_array($customRoute->target_type, ['owner_bd', 'owner_utama', 'management'], true)) {
                $ownerScope = match ($customRoute->target_type) {
                    'owner_bd' => 'bd',
                    'owner_utama' => 'utama',
                    default => $defaultOwnerScope,
                };

                $targetApprover = $customRoute->approver_employe_id
                    ? Employe::with('user')->find($customRoute->approver_employe_id)
                    : null;

                return $this->buildResult(
                    stage: 'management',
                    approver: $targetApprover,
                    isBd: $isBd,
                    ownerScope: $ownerScope,
                    routeSource: $source,
                    skipIntermediate: (bool) $customRoute->skip_intermediate,
                    approvalRouteId: $customRoute->id,
                    isFinal: false,
                    eligibleApprovers: $targetApprover ? collect([$targetApprover]) : collect(),
                    needsCustomRoute: false
                );
            }

            if ($customRoute->approver_employe_id && (int) $customRoute->approver_employe_id !== (int) $employe->id) {
                $targetApprover = Employe::with(['user', 'division'])->find($customRoute->approver_employe_id);
                if ($targetApprover) {
                    $isTargetMgmt = $this->isManagementEmploye($targetApprover);
                    $stage = $isTargetMgmt ? 'management' : 'atasan';
                    $ownerScope = $isTargetMgmt
                        ? ((bool) ($targetApprover->division?->is_bd ?? false) ? 'bd' : $defaultOwnerScope)
                        : null;

                    return $this->buildResult(
                        stage: $stage,
                        approver: $targetApprover,
                        isBd: $isBd,
                        ownerScope: $ownerScope,
                        routeSource: $source,
                        skipIntermediate: (bool) $customRoute->skip_intermediate,
                        approvalRouteId: $customRoute->id,
                        isFinal: false,
                        eligibleApprovers: collect([$targetApprover]),
                        needsCustomRoute: false
                    );
                }
            }
        }

        // 2. Override / jalur eksplisit via `atasan_id` jika diisi pada profil karyawan
        if ($employe->atasan_id && (int) $employe->atasan_id !== (int) $employe->id) {
            $atasan = $employe->atasan()->with(['user', 'division'])->first();
            if ($atasan) {
                $isAtasanMgmt = $this->isManagementEmploye($atasan);
                $stage = $isAtasanMgmt ? 'management' : 'atasan';
                $ownerScope = $isAtasanMgmt
                    ? ((bool) ($atasan->division?->is_bd ?? false) ? 'bd' : $defaultOwnerScope)
                    : null;

                return $this->buildResult(
                    stage: $stage,
                    approver: $atasan,
                    isBd: $isBd,
                    ownerScope: $ownerScope,
                    routeSource: 'atasan_chain',
                    skipIntermediate: false,
                    approvalRouteId: null,
                    isFinal: false,
                    eligibleApprovers: collect([$atasan]),
                    needsCustomRoute: false
                );
            }
        }

        // 3. Jalur otomatis per Divisi + Level Jabatan (jika `atasan_id` kosong)
        $requesterLevel = $this->resolvePositionLevel($employe);
        $divisionApprovers = $this->findDivisionApproversFor($employe);

        if ($divisionApprovers->isNotEmpty()) {
            $primaryApprover = $divisionApprovers->first();

            return $this->buildResult(
                stage: 'atasan',
                approver: $primaryApprover,
                isBd: $isBd,
                ownerScope: null,
                routeSource: 'division_level',
                skipIntermediate: false,
                approvalRouteId: null,
                isFinal: false,
                eligibleApprovers: $divisionApprovers,
                needsCustomRoute: false
            );
        }

        // Jika level SPV tetapi tidak ada Manager/Head di divisi yang sama dan atasan_id kosong:
        // jangan otomatis lompat ke Owner; tandai agar SuperAdmin mengatur Custom Rute Approval.
        if ($requesterLevel === self::LEVEL_SPV) {
            return $this->buildResult(
                stage: 'unassigned_manager',
                approver: null,
                isBd: $isBd,
                ownerScope: null,
                routeSource: 'missing_manager_for_spv',
                skipIntermediate: false,
                approvalRouteId: null,
                isFinal: false,
                eligibleApprovers: collect(),
                needsCustomRoute: true
            );
        }

        // 4. Jalur Owner (Manager/Head atau divisi non-SPV tanpa approver atasan): is_bd -> owner_bd, non-BD -> owner_utama
        return $this->buildResult(
            stage: 'management',
            approver: null,
            isBd: $isBd,
            ownerScope: $defaultOwnerScope,
            routeSource: $isBd ? 'bd_owner' : 'owner_fallback',
            skipIntermediate: false,
            approvalRouteId: null,
            isFinal: false,
            eligibleApprovers: collect(),
            needsCustomRoute: false
        );
    }

    /**
     * Tentukan langkah berikutnya setelah $currentApprover melakukan ACC.
     */
    public function resolveNextApprover(Employe $employe, ?Employe $currentApprover, string $requestType = 'time_off'): array
    {
        $employe->loadMissing(['division']);
        $isBd = (bool) ($employe->division?->is_bd ?? false);
        $defaultOwnerScope = $this->resolveOwnerScope($employe, $requestType);
        $mustEscalateToOwner = in_array($requestType, self::ALWAYS_ESCALATE_TO_OWNER, true);

        // Jika current approver sudah Owner (Role 5) atau null -> selesai
        if (!$currentApprover || $this->isManagementEmploye($currentApprover)) {
            return $this->buildResult(
                stage: 'completed',
                approver: null,
                isBd: $isBd,
                ownerScope: null,
                routeSource: 'completed',
                skipIntermediate: false,
                approvalRouteId: null,
                isFinal: true,
                eligibleApprovers: collect(),
                needsCustomRoute: false
            );
        }

        // Cek apakah pengaju punya custom route aktif dengan mode lompat (skip_intermediate)
        $customRoute = $this->findActiveCustomRoute($employe, $requestType);
        if ($customRoute && $customRoute->skip_intermediate) {
            if ($mustEscalateToOwner || $isBd) {
                return $this->buildResult(
                    stage: 'management',
                    approver: null,
                    isBd: $isBd,
                    ownerScope: $defaultOwnerScope,
                    routeSource: $customRoute->employe_id ? 'custom_employe' : 'custom_division',
                    skipIntermediate: true,
                    approvalRouteId: $customRoute->id,
                    isFinal: false,
                    eligibleApprovers: collect(),
                    needsCustomRoute: false
                );
            }

            return $this->buildResult(
                stage: 'completed',
                approver: null,
                isBd: $isBd,
                ownerScope: null,
                routeSource: $customRoute->employe_id ? 'custom_employe' : 'custom_division',
                skipIntermediate: true,
                approvalRouteId: $customRoute->id,
                isFinal: true,
                eligibleApprovers: collect(),
                needsCustomRoute: false
            );
        }

        // Jika pengaju memakai rantai eksplisit `atasan_id`, lanjutkan naik ke atasannya (anti-loop)
        $visitedIds = [(int) $employe->id, (int) $currentApprover->id];
        if ($employe->atasan_id && $currentApprover->atasan_id && !in_array((int) $currentApprover->atasan_id, $visitedIds, true)) {
            $nextApprover = $currentApprover->atasan()->with(['user', 'division'])->first();
            if ($nextApprover) {
                $isNextMgmt = $this->isManagementEmploye($nextApprover);
                $stage = $isNextMgmt ? 'management' : 'atasan';
                $ownerScope = $isNextMgmt
                    ? ((bool) ($nextApprover->division?->is_bd ?? false) ? 'bd' : $defaultOwnerScope)
                    : null;

                return $this->buildResult(
                    stage: $stage,
                    approver: $nextApprover,
                    isBd: $isBd,
                    ownerScope: $ownerScope,
                    routeSource: 'atasan_chain',
                    skipIntermediate: false,
                    approvalRouteId: null,
                    isFinal: false,
                    eligibleApprovers: collect([$nextApprover]),
                    needsCustomRoute: false
                );
            }
        }

        // Ujung tahap atasan tercapai:
        // Rembes/Kasbon (atau divisi BD) wajib lanjut ke Owner (Management);
        // Time Off / Lembur non-BD langsung sah (APPROVED) begitu approver atasan ACC.
        if ($mustEscalateToOwner || $isBd) {
            return $this->buildResult(
                stage: 'management',
                approver: null,
                isBd: $isBd,
                ownerScope: $defaultOwnerScope,
                routeSource: 'owner_escalation',
                skipIntermediate: false,
                approvalRouteId: null,
                isFinal: false,
                eligibleApprovers: collect(),
                needsCustomRoute: false
            );
        }

        return $this->buildResult(
            stage: 'completed',
            approver: null,
            isBd: $isBd,
            ownerScope: null,
            routeSource: 'completed',
            skipIntermediate: false,
            approvalRouteId: null,
            isFinal: true,
            eligibleApprovers: collect(),
            needsCustomRoute: false
        );
    }

    /**
     * Ambil semua approver (Role Atasan) dalam divisi yang sama yang berhak melihat & ACC
     * pengajuan dari $employe secara otomatis berdasarkan Level Jabatan:
     * - Karyawan / Staff / Lapangan -> semua SPV dan Manager/Head di divisi yang sama
     * - SPV -> semua Manager/Head di divisi yang sama
     * - Manager/Head -> kosong (eskalasi ke Owner)
     */
    public function findDivisionApproversFor(Employe $employe): Collection
    {
        if (!$employe->division_id) {
            return collect();
        }

        $requesterLevel = $this->resolvePositionLevel($employe);
        if ($requesterLevel >= self::LEVEL_MANAGER) {
            return collect();
        }

        $candidates = Employe::with(['user', 'division'])
            ->where('division_id', $employe->division_id)
            ->where('id', '!=', $employe->id)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'Aktif');
            })
            ->whereHas('user', function ($q) {
                $q->where(function ($roleQ) {
                    $roleQ->where('id_roles', self::ROLE_ATASAN)
                        ->orWhere('role_id', self::ROLE_ATASAN);
                });
            })
            ->get();

        return $candidates
            ->filter(fn(Employe $candidate) => $this->resolvePositionLevel($candidate) > $requesterLevel)
            ->sortBy([
                fn(Employe $a, Employe $b) => $this->resolvePositionLevel($a) <=> $this->resolvePositionLevel($b),
                fn(Employe $a, Employe $b) => strcmp((string) $a->name, (string) $b->name),
            ])
            ->values();
    }

    /**
     * Cek apakah divisi karyawan memiliki approver level Manager / Head.
     */
    public function hasDivisionManager(Employe $employe): bool
    {
        if (!$employe->division_id) {
            return false;
        }

        return Employe::with('user')
            ->where('division_id', $employe->division_id)
            ->where('id', '!=', $employe->id)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'Aktif');
            })
            ->whereHas('user', function ($q) {
                $q->where(function ($roleQ) {
                    $roleQ->where('id_roles', self::ROLE_ATASAN)
                        ->orWhere('role_id', self::ROLE_ATASAN);
                });
            })
            ->get()
            ->contains(fn(Employe $candidate) => $this->resolvePositionLevel($candidate) >= self::LEVEL_MANAGER);
    }

    /**
     * Cek apakah $approver berhak mengeksekusi ACC atas pengajuan milik $requester.
     */
    public function canApproveFor(Employe $approver, Employe $requester, string $requestType = 'time_off', ?int $assignedApproverId = null): bool
    {
        if ((int) $approver->id === (int) $requester->id) {
            return false;
        }

        if ($this->isManagementEmploye($approver)) {
            return true;
        }

        // 1. Cek custom route aktif jika mengarah ke approver tertentu
        $customRoute = $this->findActiveCustomRoute($requester, $requestType);
        if ($customRoute && $customRoute->approver_employe_id) {
            return (int) $customRoute->approver_employe_id === (int) $approver->id;
        }

        // 2. Jika ada approver eksplisit pada record atau `atasan_id` diisi pada karyawan
        if ($assignedApproverId && (int) $assignedApproverId === (int) $approver->id) {
            return true;
        }

        if ($requester->atasan_id) {
            $chainIds = collect($this->getChainForEmploye($requester))->pluck('id')->map(fn($id) => (int) $id)->all();
            return in_array((int) $approver->id, $chainIds, true);
        }

        // 3. Otomatis berdasarkan Divisi + Level Jabatan
        return $this->findDivisionApproversFor($requester)
            ->contains(fn(Employe $eligible) => (int) $eligible->id === (int) $approver->id);
    }

    /**
     * Ambil daftar ID karyawan bawahan yang menjadi cakupan monitoring & approval seorang Atasan.
     *
     * @return array<int, int>
     */
    public function getSubordinateEmployeIds(Employe $atasan): array
    {
        $ids = collect();

        if (Schema::hasColumn('employes', 'atasan_id')) {
            $directIds = Employe::where('atasan_id', $atasan->id)->pluck('id');
            $ids = $ids->merge($directIds);
        }

        $atasanLevel = $this->resolvePositionLevel($atasan);
        if ($atasan->division_id && $atasanLevel > self::LEVEL_STAFF) {
            $divisionPeers = Employe::with('user')
                ->where('division_id', $atasan->division_id)
                ->where('id', '!=', $atasan->id)
                ->when(Schema::hasColumn('employes', 'atasan_id'), fn($q) => $q->whereNull('atasan_id'))
                ->get()
                ->filter(fn(Employe $emp) => $this->resolvePositionLevel($emp) < $atasanLevel)
                ->pluck('id');

            $ids = $ids->merge($divisionPeers);
        }

        if (Schema::hasTable('approval_routes')) {
            $routes = ApprovalRoute::active()
                ->where('approver_employe_id', $atasan->id)
                ->get();

            foreach ($routes as $route) {
                if ($route->employe_id) {
                    $ids->push((int) $route->employe_id);
                } elseif ($route->division_id) {
                    $divEmpIds = Employe::where('division_id', $route->division_id)
                        ->where('id', '!=', $atasan->id)
                        ->pluck('id');
                    $ids = $ids->merge($divEmpIds);
                }
            }
        }

        return $ids
            ->map(fn($id) => (int) $id)
            ->reject(fn($id) => $id === (int) $atasan->id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Tentukan level jabatan standar:
     * - 3 = Manager / Head
     * - 2 = SPV / Supervisor / Leader / Kepala Gudang
     * - 1 = Default (Karyawan / Staff / Lapangan)
     */
    public function resolvePositionLevel(Employe $employe): int
    {
        $employe->loadMissing('user');

        $explicitLevel = strtolower(trim((string) ($employe->position_level ?? $employe->level_jabatan ?? '')));
        if ($explicitLevel !== '') {
            if (in_array($explicitLevel, ['3', 'manager', 'head', 'manager / head', 'bm'], true)) {
                return self::LEVEL_MANAGER;
            }
            if (in_array($explicitLevel, ['2', 'spv', 'supervisor', 'leader', 'kepala gudang', 'kep. gudang'], true)) {
                return self::LEVEL_SPV;
            }

            return self::LEVEL_STAFF;
        }

        $roleId = (int) ($employe->user?->id_roles ?? $employe->user?->role_id ?? 0);
        if ($roleId === self::ROLE_KARYAWAN) {
            return self::LEVEL_STAFF;
        }

        $position = strtolower(trim((string) ($employe->position ?? '')));
        if ($position !== '') {
            if (preg_match('/\b(head|manager|manajer|bm|branch\s*manager|kepala\s*departemen|gm)\b/i', $position)) {
                return self::LEVEL_MANAGER;
            }
            if (preg_match('/\b(spv|supervisor|leader|lead|kepala\s*gudang|kep\.?\s*gudang|koordinator|coord)\b/i', $position)) {
                return self::LEVEL_SPV;
            }
        }

        return $roleId === self::ROLE_ATASAN ? self::LEVEL_SPV : self::LEVEL_STAFF;
    }

    /**
     * Tentukan apakah jalur Owner untuk karyawan ini masuk antrean Owner BD ('bd') atau Owner Utama ('utama').
     */
    public function resolveOwnerScope(Employe $employe, string $requestType = 'time_off'): string
    {
        $employe->loadMissing(['division']);
        $customRoute = $this->findActiveCustomRoute($employe, $requestType);

        if ($customRoute) {
            if ($customRoute->target_type === 'owner_bd') {
                return 'bd';
            }
            if ($customRoute->target_type === 'owner_utama') {
                return 'utama';
            }
        }

        return (bool) ($employe->division?->is_bd ?? false) ? 'bd' : 'utama';
    }

    /**
     * Cari custom route aktif.
     */
    public function findActiveCustomRoute(Employe $employe, string $requestType = 'all'): ?ApprovalRoute
    {
        if (!Schema::hasTable('approval_routes')) {
            return null;
        }

        $types = $requestType === 'all' ? ['all'] : [$requestType, 'all'];

        $employeRoute = ApprovalRoute::active()
            ->where('employe_id', $employe->id)
            ->whereIn('request_type', $types)
            ->orderByRaw('CASE WHEN request_type = ? THEN 0 ELSE 1 END', [$requestType])
            ->first();

        if ($employeRoute) {
            return $employeRoute;
        }

        if ($employe->division_id) {
            return ApprovalRoute::active()
                ->whereNull('employe_id')
                ->where('division_id', $employe->division_id)
                ->whereIn('request_type', $types)
                ->orderByRaw('CASE WHEN request_type = ? THEN 0 ELSE 1 END', [$requestType])
                ->first();
        }

        return null;
    }

    /**
     * Ambil daftar rantai atasan_id berurutan dari bawahan ke atas (anti-loop).
     *
     * @return array<int, Employe>
     */
    public function getChainForEmploye(Employe $employe, int $maxDepth = 6): array
    {
        $chain = [];
        $visited = [(int) $employe->id];
        $current = $employe;

        for ($i = 0; $i < $maxDepth; $i++) {
            if (!$current->atasan_id || in_array((int) $current->atasan_id, $visited, true)) {
                break;
            }

            $next = Employe::with('user')->find($current->atasan_id);
            if (!$next) {
                break;
            }

            $chain[] = $next;
            $visited[] = (int) $next->id;
            $current = $next;
        }

        return $chain;
    }

    /**
     * Cek apakah menetapkan $candidateAtasanId pada $employe akan membentuk siklus melingkar.
     */
    public function wouldCreateCycle(Employe $employe, ?int $candidateAtasanId): bool
    {
        if (!$candidateAtasanId) {
            return false;
        }

        if ((int) $employe->id === $candidateAtasanId) {
            return true;
        }

        $visited = [(int) $employe->id];
        $cursorId = $candidateAtasanId;

        for ($i = 0; $i < 10 && $cursorId; $i++) {
            if (in_array((int) $cursorId, $visited, true)) {
                return true;
            }

            $visited[] = (int) $cursorId;
            $cursorId = Employe::whereKey($cursorId)->value('atasan_id');
        }

        return false;
    }

    protected function isManagementEmploye(?Employe $employe): bool
    {
        if (!$employe) {
            return false;
        }

        $employe->loadMissing('user');
        $roleId = (int) ($employe->user?->id_roles ?? $employe->user?->role_id ?? 0);

        return $roleId === self::ROLE_MANAGEMENT;
    }

    protected function buildResult(
        string $stage,
        ?Employe $approver,
        bool $isBd,
        ?string $ownerScope,
        string $routeSource,
        bool $skipIntermediate,
        ?int $approvalRouteId,
        bool $isFinal,
        ?Collection $eligibleApprovers = null,
        bool $needsCustomRoute = false
    ): array {
        $eligible = $eligibleApprovers ?? ($approver ? collect([$approver]) : collect());

        return [
            'stage' => $stage,
            'approver_employe_id' => $approver?->id,
            'approver_employe' => $approver,
            'eligible_approver_ids' => $eligible->pluck('id')->map(fn($id) => (int) $id)->values()->all(),
            'eligible_approvers' => $eligible,
            'is_bd' => $isBd,
            'owner_scope' => $ownerScope,
            'route_source' => $routeSource,
            'skip_intermediate' => $skipIntermediate,
            'approval_route_id' => $approvalRouteId,
            'is_final' => $isFinal,
            'needs_custom_route' => $needsCustomRoute,
        ];
    }
}

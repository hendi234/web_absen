<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\TimeOffRequest;
use App\Models\OvertimeRequest;
use App\Models\Employe;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\AbsenMasuk;
use App\Models\AbsenKeluar;
use App\Models\AbsensiHarian;
use App\Models\Pengumuman;
use App\Services\ApprovalRoutingService;
use App\Services\TimeOffService;
use Carbon\Carbon;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(
        protected ?TimeOffService $timeOffService = null,
        protected ?ApprovalRoutingService $routingService = null
    ) {
        $this->timeOffService = $this->timeOffService ?? app(TimeOffService::class);
        $this->routingService = $this->routingService ?? app(ApprovalRoutingService::class);
    }

    private function resolveAtasanEmploye($user): ?Employe
    {
        if (!$user) {
            return null;
        }

        if ($user->relationLoaded('employe') && $user->employe) {
            return $user->employe;
        }

        $employeId = $user->id_employes ?? $user->employe_id ?? null;

        return $user->employe ?? ($employeId ? Employe::with(['division', 'cabang', 'shift', 'user'])->find($employeId) : null);
    }

    private function isOperationalDivision($user)
    {
        $employe = $this->resolveAtasanEmploye($user);
        if (!$employe || !$employe->division) {
            return false;
        }
        return strtoupper($employe->division->name) === 'OPERATIONAL';
    }

    private function getAtasanDivisionId($user)
    {
        $employe = $this->resolveAtasanEmploye($user);
        if (!$employe || !$employe->division) {
            return null;
        }
        return (int) $employe->division->id;
    }

    private function isManagerOrHead(?Employe $atasan): bool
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

    private function getDirectSubordinateIds(?Employe $atasan): array
    {
        if (!$atasan) {
            return [];
        }

        $atasanLevel = $this->routingService->resolvePositionLevel($atasan);
        $isMgrOrHead = $this->isManagerOrHead($atasan);

        $candidates = Employe::with('user')
            ->where('id', '!=', $atasan->id)
            ->get();

        return $candidates->filter(function (Employe $emp) use ($atasan, $atasanLevel, $isMgrOrHead) {
            $hasExplicitDirect = (Schema::hasColumn('employes', 'atasan_id') && (int) ($emp->atasan_id ?? 0) === (int) $atasan->id)
                || (Schema::hasColumn('employes', 'manager_id') && (int) ($emp->manager_id ?? 0) === (int) $atasan->id);

            if ($hasExplicitDirect) {
                return true;
            }

            $hasExplicitOtherAtasan = (Schema::hasColumn('employes', 'atasan_id') && !empty($emp->atasan_id) && (int) $emp->atasan_id !== (int) $atasan->id)
                || (Schema::hasColumn('employes', 'manager_id') && !empty($emp->manager_id) && (int) $emp->manager_id !== (int) $atasan->id);

            if ($hasExplicitOtherAtasan && !$isMgrOrHead) {
                return false;
            }

            if ($atasan->division_id && (int) $emp->division_id === (int) $atasan->division_id) {
                $empLevel = $this->routingService->resolvePositionLevel($emp);
                return $atasanLevel >= $empLevel;
            }

            return false;
        })->pluck('id')->map(fn($id) => (int) $id)->unique()->values()->toArray();
    }

    private function getTeamIds($user, ?int $atasanDivisionId): array
    {
        $atasan = $this->resolveAtasanEmploye($user);
        $atasanEmpId = (int) ($atasan?->id ?? $user->id_employes ?? 0);
        $atasanLevel = $atasan ? $this->routingService->resolvePositionLevel($atasan) : ApprovalRoutingService::LEVEL_STAFF;
        $isMgrOrHead = $this->isManagerOrHead($atasan);

        $directSubordinateIds = $this->getDirectSubordinateIds($atasan);
        $divisionEmployeIds = [];

        if ($atasanDivisionId) {
            $divisionEmployeIds = Employe::with('user')
                ->where('division_id', $atasanDivisionId)
                ->when($atasanEmpId > 0, fn($q) => $q->where('id', '!=', $atasanEmpId))
                ->get()
                ->filter(function (Employe $emp) use ($atasan, $atasanLevel, $isMgrOrHead) {
                    $hasExplicitOtherAtasan = ($atasan && Schema::hasColumn('employes', 'atasan_id') && !empty($emp->atasan_id) && (int) $emp->atasan_id !== (int) $atasan->id)
                        || ($atasan && Schema::hasColumn('employes', 'manager_id') && !empty($emp->manager_id) && (int) $emp->manager_id !== (int) $atasan->id);

                    if ($hasExplicitOtherAtasan && !$isMgrOrHead) {
                        return false;
                    }

                    $empLevel = $this->routingService->resolvePositionLevel($emp);
                    return $atasanLevel >= $empLevel;
                })
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->toArray();
        }

        $employeIds = array_values(array_unique(array_merge($directSubordinateIds, $divisionEmployeIds)));

        $userIds = collect();

        if (!empty($employeIds)) {
            $userIds = $userIds->merge(
                User::where('id', '!=', $user->id)
                    ->whereIn('id_employes', $employeIds)
                    ->pluck('id')
            );

            if (Schema::hasColumn('users', 'employe_id')) {
                $userIds = $userIds->merge(
                    User::where('id', '!=', $user->id)
                        ->whereIn('employe_id', $employeIds)
                        ->pluck('id')
                );
            }
        }

        $finalUserIds = $userIds->unique()->values()->toArray();

        return [
            empty($finalUserIds) ? [0] : $finalUserIds,
            empty($employeIds) ? [0] : $employeIds,
        ];
    }

    private function applyNonOverriddenCustomRouteWhere($query, ?Employe $atasan, string $requestType): void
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

    private function applyPendingApprovalScopeForAtasan($query, string $table, ?Employe $atasan, array $teamEmployeIds, string $requestType): void
    {
        $atasanId = (int) ($atasan?->id ?? 0);
        $hasCurrentApproverCol = Schema::hasColumn($table, 'current_approver_id');
        $ids = empty($teamEmployeIds) ? [0] : $teamEmployeIds;

        $query->where(function ($q) {
            $q->where('manager_status', 'pending')
                ->orWhere(function ($sub) {
                    $sub->whereNull('manager_status')->where('status', 'pending');
                });
        })
            ->whereNotIn('status', ['approved', 'rejected']);

        $query->where(function ($outer) use ($atasan, $atasanId, $ids, $hasCurrentApproverCol, $requestType) {
            if ($hasCurrentApproverCol) {
                $outer->where('current_approver_id', $atasanId)
                    ->orWhere(function ($teamBranch) use ($atasan, $ids, $requestType) {
                        $teamBranch->whereIn('employes_id', $ids)
                            ->where(function ($approverFilter) use ($atasan) {
                                $approverFilter->whereNull('current_approver_id');
                                if ($this->isManagerOrHead($atasan)) {
                                    $approverFilter->orWhereNotNull('current_approver_id');
                                }
                            });
                        $this->applyNonOverriddenCustomRouteWhere($teamBranch, $atasan, $requestType);
                    });
            } else {
                $outer->whereIn('employes_id', $ids);
                $this->applyNonOverriddenCustomRouteWhere($outer, $atasan, $requestType);
            }
        });
    }

    private function applyGenuineAttendanceScope($query, array $employeeUserIds): void
    {
        $table = (new AbsensiHarian())->getTable();
        $validUserIds = array_values(array_filter(array_map('intval', $employeeUserIds), fn($id) => $id > 0));
        $userIdsForQuery = empty($validUserIds) ? [0] : $validUserIds;

        $query->approvedAttendance();

        $query->where(function ($q) use ($userIdsForQuery) {
            $q->whereIn('user_id', $userIdsForQuery)
                ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $userIdsForQuery));
        });

        if (Schema::hasColumn($table, 'status')) {
            $query->where(function ($sq) use ($table) {
                $sq->whereNull('status')
                    ->orWhereNotIn(DB::raw('LOWER(status)'), [
                        'izin',
                        'sakit',
                        'cuti',
                        'alpha',
                        'alpa',
                        'absen',
                        'tidak hadir',
                        'libur',
                        'off',
                    ]);
            });
        }

        $query->where(function ($hq) use ($table) {
            $hq->whereHas('absenMasuk');

            if (Schema::hasColumn($table, 'absen_masuk_id')) {
                $hq->orWhereNotNull('absen_masuk_id');
            }
            if (Schema::hasColumn($table, 'jam_masuk')) {
                $hq->orWhereNotNull('jam_masuk');
            }
            if (Schema::hasColumn($table, 'status')) {
                $hq->orWhereIn(DB::raw('LOWER(status)'), [
                    'hadir',
                    'terlambat',
                    'tepat waktu',
                    'present',
                    'on_time',
                    'late',
                    'selesai',
                    'sedang bekerja',
                ]);
            }
        });
    }

    private function hitungTotalHadirBulanIni($user, int $month, int $year, string $timezone, bool $isLapangan): int
    {
        try {
            $startOfMonth = Carbon::create($year, $month, 1, 0, 0, 0, $timezone)->startOfMonth();
            $endOfMonth = $startOfMonth->copy()->endOfMonth();

            $harianQuery = AbsensiHarian::query();
            $this->applyGenuineAttendanceScope($harianQuery, [(int) $user->id]);

            $harianDates = $harianQuery
                ->whereBetween('tanggal', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->pluck('tanggal')
                ->map(fn($tgl) => Carbon::parse($tgl)->timezone($timezone)->toDateString())
                ->unique();

            if ($harianDates->isNotEmpty()) {
                return $harianDates->count();
            }

            $appTimezone = config('app.timezone') ?: 'UTC';
            $masukDates = AbsenMasuk::where('user_id', $user->id)
                ->whereBetween('time_attendance', [
                    $startOfMonth->copy()->timezone($appTimezone),
                    $endOfMonth->copy()->timezone($appTimezone),
                ])
                ->get()
                ->map(fn($item) => Carbon::parse($item->time_attendance)->timezone($timezone)->toDateString())
                ->unique();

            return $masukDates->count();
        } catch (\Throwable $e) {
            Log::warning('Gagal menghitung total hadir bulan ini (Atasan): ' . $e->getMessage());
            return 0;
        }
    }

    private function hitungSisaCutiAktif(?Employe $employe, Carbon $referenceDate): int|float
    {
        if ($employe) {
            try {
                $ctType = LeaveType::where('code', 'CT')->first();
                if ($ctType && $this->timeOffService) {
                    $activeBalance = $this->timeOffService->getActiveBalance($employe, $ctType, $referenceDate);
                    if ($activeBalance !== null) {
                        $remaining = $activeBalance->remaining_days
                            ?? $activeBalance->remaining_quota
                            ?? $activeBalance->remaining_balance
                            ?? $activeBalance->balance
                            ?? null;
                        if ($remaining !== null) {
                            return max(0, (float) $remaining);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengambil saldo cuti aktif via TimeOffService (Atasan): ' . $e->getMessage());
            }

            if (isset($employe->sisa_cuti) && $employe->sisa_cuti !== null) {
                return max(0, (int) $employe->sisa_cuti);
            }
        }

        return 0;
    }

    private function resolveRowEmployeId($row): int
    {
        $directId = (int) (
            $row->employes_id
            ?? $row->employe_id
            ?? $row->employe?->id
            ?? $row->employes?->id
            ?? $row->user?->id_employes
            ?? $row->user?->employe?->id
            ?? 0
        );

        if ($directId > 0) {
            return $directId;
        }

        $userId = (int) ($row->user_id ?? $row->absenMasuk?->user_id ?? 0);
        if ($userId > 0) {
            $u = User::with('employe')->find($userId);
            return (int) ($u?->employe?->id ?? $u?->id_employes ?? 0);
        }

        return 0;
    }

    private function buildLeaveMeta($leave): array
    {
        $leaveName = (string) ($leave->leaveType?->name ?? ($leave->leave_type ?: 'Cuti / Izin'));
        $leaveCode = strtoupper(trim((string) ($leave->leaveType?->code ?? $leave->leave_type ?? '')));
        $isIzin = str_starts_with(strtolower($leaveName), 'izin') || in_array($leaveCode, ['IDT', 'IPC', 'IZIN'], true);

        return [
            'leave_type_kind' => $isIzin ? 'izin' : 'cuti',
            'leave_full_name' => $leaveName,
            'leave_label' => ($isIzin ? 'Izin' : 'Cuti') . ($leaveCode !== '' ? " ({$leaveCode})" : ''),
        ];
    }

    private function attachApprovedLeaveLabels($rows, array $employeIds, string $timezone, bool $includeMissingLeaveRows = false, ?Carbon $maxDate = null)
    {
        $collection = collect($rows ?? []);
        $validIds = array_values(array_unique(array_filter($employeIds, fn($id) => (int) $id > 0)));

        if (empty($validIds)) {
            return $collection->values();
        }

        try {
            $approvedLeaves = TimeOffRequest::with(['leaveType', 'employes'])
                ->whereIn('employes_id', $validIds)
                ->whereIn('status', ['approved', 'disetujui'])
                ->orderByDesc('start_date')
                ->get()
                ->groupBy('employes_id');
        } catch (\Throwable $e) {
            return $collection->values();
        }

        $existingKeys = [];

        $mapped = $collection->map(function ($row) use ($approvedLeaves, $timezone, &$existingKeys) {
            $rowTanggal = $row->tanggal ?? $row->date ?? $row->created_at ?? null;
            $rowDateStr = $rowTanggal ? Carbon::parse($rowTanggal)->timezone($timezone)->format('Y-m-d') : null;
            $rowEmpId = $this->resolveRowEmployeId($row);

            if ($rowEmpId > 0 && $rowDateStr) {
                $existingKeys[$rowEmpId . '|' . $rowDateStr] = true;
            }

            $row->leave_label = null;
            $row->leave_type_kind = null;
            $row->leave_full_name = null;

            if ($rowDateStr && $rowEmpId > 0 && $approvedLeaves->has($rowEmpId)) {
                $matchedLeave = $approvedLeaves->get($rowEmpId)->first(function ($leave) use ($rowDateStr) {
                    $startStr = Carbon::parse($leave->start_date)->format('Y-m-d');
                    $endStr = Carbon::parse($leave->end_date ?? $leave->start_date)->format('Y-m-d');
                    return $rowDateStr >= $startStr && $rowDateStr <= $endStr;
                });

                if ($matchedLeave) {
                    $meta = $this->buildLeaveMeta($matchedLeave);
                    $row->leave_type_kind = $meta['leave_type_kind'];
                    $row->leave_full_name = $meta['leave_full_name'];
                    $row->leave_label = $meta['leave_label'];
                }
            }

            return $row;
        });

        if ($includeMissingLeaveRows && $approvedLeaves->isNotEmpty()) {
            $limitDateStr = ($maxDate ?? Carbon::today($timezone))->toDateString();
            $employeMap = Employe::whereIn('id', $validIds)->pluck('name', 'id');

            foreach ($approvedLeaves as $empId => $leaves) {
                $empIdInt = (int) $empId;
                $empName = $employeMap->get($empIdInt) ?? ($leaves->first()?->employes?->name ?? 'Karyawan');

                foreach ($leaves as $leave) {
                    if (!$leave->start_date) {
                        continue;
                    }

                    $start = Carbon::parse($leave->start_date)->startOfDay();
                    $end = $leave->end_date ? Carbon::parse($leave->end_date)->startOfDay() : $start->copy();
                    if ($end->lt($start)) {
                        $end = $start->copy();
                    }

                    $meta = $this->buildLeaveMeta($leave);
                    $curr = $start->copy();

                    while ($curr->lte($end)) {
                        $dateStr = $curr->toDateString();
                        if ($dateStr <= $limitDateStr) {
                            $key = $empIdInt . '|' . $dateStr;
                            if (!isset($existingKeys[$key])) {
                                $existingKeys[$key] = true;
                                $mapped->push((object) [
                                    'id' => 'leave-' . $leave->id . '-' . $dateStr,
                                    'employes_id' => $empIdInt,
                                    'tanggal' => $dateStr,
                                    'pegawai_nama' => $empName,
                                    'employe' => (object) ['id' => $empIdInt, 'name' => $empName],
                                    'absenMasuk' => null,
                                    'absenKeluar' => null,
                                    'status' => $meta['leave_label'],
                                    'leave_label' => $meta['leave_label'],
                                    'leave_type_kind' => $meta['leave_type_kind'],
                                    'leave_full_name' => $meta['leave_full_name'],
                                    'is_terlambat' => false,
                                    'menit_terlambat' => 0,
                                    'is_pulang_cepat' => false,
                                    'menit_pulang_cepat' => 0,
                                ]);
                            }
                        }
                        $curr->addDay();
                    }
                }
            }
        }

        return $mapped->sortByDesc(function ($item) use ($timezone) {
            $tgl = $item->tanggal ?? $item->date ?? $item->created_at ?? '1970-01-01';
            $ts = Carbon::parse($tgl)->timezone($timezone)->timestamp;
            $numericId = is_numeric($item->id ?? null) ? (int) $item->id : 0;
            return sprintf('%012d-%010d', max(0, $ts), max(0, $numericId));
        })->values();
    }

    private function getSelfRecentAttendances($user, ?Employe $employe, string $timezone, int $limit = 25)
    {
        $employeId = $employe?->id ?? $user?->id_employes;
        $today = Carbon::today($timezone);

        try {
            $harianModel = new AbsensiHarian();
            $harianTable = $harianModel->getTable();
            $hasMasukRelation = method_exists($harianModel, 'absenMasuk');
            $hasKeluarRelation = method_exists($harianModel, 'absenKeluar');
            $eagerLoads = array_values(array_filter([
                $hasMasukRelation ? 'absenMasuk' : null,
                $hasKeluarRelation ? 'absenKeluar' : null,
            ]));

            $query = AbsensiHarian::query();
            if (!empty($eagerLoads)) {
                $query->with($eagerLoads);
            }

            $query->where(function ($q) use ($user, $employeId, $harianTable, $hasMasukRelation) {
                $added = false;
                if (Schema::hasColumn($harianTable, 'user_id')) {
                    $q->where('user_id', $user->id);
                    $added = true;
                }
                if ($employeId && Schema::hasColumn($harianTable, 'employes_id')) {
                    $q->{$added ? 'orWhere' : 'where'}('employes_id', $employeId);
                    $added = true;
                }
                if ($employeId && Schema::hasColumn($harianTable, 'employe_id')) {
                    $q->{$added ? 'orWhere' : 'where'}('employe_id', $employeId);
                    $added = true;
                }
                if ($hasMasukRelation) {
                    $q->{$added ? 'orWhereHas' : 'whereHas'}('absenMasuk', fn($sub) => $sub->where('user_id', $user->id));
                }
            });

            if (Schema::hasColumn($harianTable, 'tanggal')) {
                $query->orderByDesc('tanggal');
            }
            $rows = $query->orderByDesc('id')->take($limit)->get();

            if ($rows->isNotEmpty()) {
                $selfName = $employe?->name ?? $user?->name ?? 'Saya';
                $mapped = $rows->map(function ($r) use ($selfName, $employeId) {
                    if (empty($r->pegawai_nama)) {
                        $r->pegawai_nama = $selfName;
                    }
                    if (empty($r->employes_id) && $employeId) {
                        $r->employes_id = (int) $employeId;
                    }
                    return $r;
                })->values();

                return $this->attachApprovedLeaveLabels(
                    $mapped,
                    $employeId ? [(int) $employeId] : [],
                    $timezone,
                    true,
                    $today
                );
            }

            $masukList = AbsenMasuk::where('user_id', $user->id)
                ->orderByDesc('time_attendance')
                ->take($limit)
                ->get();

            $keluarList = AbsenKeluar::where('user_id', $user->id)
                ->orderByDesc('time_attendance')
                ->get();

            $selfName = $employe?->name ?? $user?->name ?? 'Saya';

            $mappedFallback = $masukList->map(function ($masuk) use ($keluarList, $timezone, $selfName, $employeId) {
                $masukTime = Carbon::parse($masuk->time_attendance)->timezone($timezone);
                $tglStr = $masukTime->toDateString();

                $keluar = $keluarList->first(function ($k) use ($tglStr, $timezone) {
                    return Carbon::parse($k->time_attendance)->timezone($timezone)->toDateString() === $tglStr;
                });

                return (object) [
                    'id' => $masuk->id,
                    'employes_id' => $employeId ? (int) $employeId : null,
                    'tanggal' => $tglStr,
                    'pegawai_nama' => $selfName,
                    'employe' => (object) ['name' => $selfName],
                    'absenMasuk' => $masuk,
                    'absenKeluar' => $keluar,
                    'is_terlambat' => (bool) ($masuk->is_terlambat ?? false),
                    'menit_terlambat' => (int) ($masuk->menit_terlambat ?? 0),
                    'is_pulang_cepat' => (bool) ($keluar?->is_pulang_cepat ?? false),
                    'menit_pulang_cepat' => (int) ($keluar?->menit_pulang_cepat ?? 0),
                ];
            })->values();

            return $this->attachApprovedLeaveLabels(
                $mappedFallback,
                $employeId ? [(int) $employeId] : [],
                $timezone,
                true,
                $today
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil presensi pribadi (Atasan): ' . $e->getMessage());
            return collect();
        }
    }

    private function getTeamRecentAttendances(array $employeeUserIds, array $employeeEmployeIds, ?int $divisionId, string $timezone, int $limit = 25)
    {
        $validUserIds = array_values(array_filter($employeeUserIds, fn($id) => (int) $id > 0));
        $validEmployeIds = array_values(array_filter($employeeEmployeIds, fn($id) => (int) $id > 0));
        $today = Carbon::today($timezone);

        try {
            $harianModel = new AbsensiHarian();
            $harianTable = $harianModel->getTable();
            $hasEmpRelation = method_exists($harianModel, 'employe');
            $hasEmpsRelation = method_exists($harianModel, 'employes');
            $hasUserRelation = method_exists($harianModel, 'user');
            $hasMasukRelation = method_exists($harianModel, 'absenMasuk');
            $hasKeluarRelation = method_exists($harianModel, 'absenKeluar');

            $eagerLoads = array_values(array_filter([
                $hasEmpRelation ? 'employe' : null,
                $hasEmpsRelation ? 'employes' : null,
                $hasUserRelation ? 'user' : null,
                $hasMasukRelation ? 'absenMasuk' : null,
                $hasKeluarRelation ? 'absenKeluar' : null,
            ]));

            $query = AbsensiHarian::query();
            if (!empty($eagerLoads)) {
                $query->with($eagerLoads);
            }

            $query->where(function ($q) use (
                $harianTable,
                $validUserIds,
                $validEmployeIds,
                $hasEmpRelation,
                $hasEmpsRelation,
                $hasUserRelation,
                $hasMasukRelation
            ) {
                $added = false;

                if (!empty($validUserIds) && Schema::hasColumn($harianTable, 'user_id')) {
                    $q->whereIn('user_id', $validUserIds);
                    $added = true;
                }

                if (!empty($validEmployeIds) && Schema::hasColumn($harianTable, 'employes_id')) {
                    $q->{$added ? 'orWhereIn' : 'whereIn'}('employes_id', $validEmployeIds);
                    $added = true;
                }

                if (!empty($validEmployeIds) && Schema::hasColumn($harianTable, 'employe_id')) {
                    $q->{$added ? 'orWhereIn' : 'whereIn'}('employe_id', $validEmployeIds);
                    $added = true;
                }

                if (!empty($validUserIds) && $hasMasukRelation) {
                    $q->{$added ? 'orWhereHas' : 'whereHas'}('absenMasuk', fn($sub) => $sub->whereIn('user_id', $validUserIds));
                    $added = true;
                }

                if (!empty($validEmployeIds) && $hasEmpRelation) {
                    $q->{$added ? 'orWhereHas' : 'whereHas'}('employe', fn($sub) => $sub->whereIn('id', $validEmployeIds));
                    $added = true;
                }

                if (!empty($validEmployeIds) && $hasEmpsRelation) {
                    $q->{$added ? 'orWhereHas' : 'whereHas'}('employes', fn($sub) => $sub->whereIn('id', $validEmployeIds));
                    $added = true;
                }

                if (!empty($validUserIds) && $hasUserRelation) {
                    $q->{$added ? 'orWhereHas' : 'whereHas'}('user', fn($sub) => $sub->whereIn('id', $validUserIds));
                    $added = true;
                }

                if (!$added) {
                    $q->whereRaw('1 = 0');
                }
            });

            if (Schema::hasColumn($harianTable, 'tanggal')) {
                $query->orderByDesc('tanggal');
            }
            $rows = $query->orderByDesc('id')->take($limit)->get();

            if ($rows->isNotEmpty()) {
                return $this->attachApprovedLeaveLabels($rows, $validEmployeIds, $timezone, true, $today);
            }

            $masukQuery = AbsenMasuk::with(['user.employe']);
            $masukQuery->where(function ($q) use ($validUserIds) {
                if (!empty($validUserIds)) {
                    $q->whereIn('user_id', $validUserIds);
                } else {
                    $q->whereRaw('1 = 0');
                }
            });

            $masukList = $masukQuery->orderByDesc('time_attendance')->take($limit)->get();
            $userIdsFromMasuk = $masukList->pluck('user_id')->filter()->unique()->values()->toArray();
            $keluarList = !empty($userIdsFromMasuk)
                ? AbsenKeluar::whereIn('user_id', $userIdsFromMasuk)->orderByDesc('time_attendance')->get()
                : collect();

            $mappedFallback = $masukList->map(function ($masuk) use ($keluarList, $timezone) {
                $masukTime = Carbon::parse($masuk->time_attendance)->timezone($timezone);
                $tglStr = $masukTime->toDateString();

                $keluar = $keluarList->first(function ($k) use ($masuk, $tglStr, $timezone) {
                    return (int) $k->user_id === (int) $masuk->user_id
                        && Carbon::parse($k->time_attendance)->timezone($timezone)->toDateString() === $tglStr;
                });

                $pegawaiName = $masuk->user?->employe?->name
                    ?? $masuk->user?->name
                    ?? 'Karyawan';
                $empId = $masuk->user?->employe?->id ?? $masuk->user?->id_employes ?? null;

                return (object) [
                    'id' => $masuk->id,
                    'employes_id' => $empId ? (int) $empId : null,
                    'tanggal' => $tglStr,
                    'pegawai_nama' => $pegawaiName,
                    'employe' => (object) ['name' => $pegawaiName],
                    'absenMasuk' => $masuk,
                    'absenKeluar' => $keluar,
                    'is_terlambat' => (bool) ($masuk->is_terlambat ?? false),
                    'menit_terlambat' => (int) ($masuk->menit_terlambat ?? 0),
                    'is_pulang_cepat' => (bool) ($keluar?->is_pulang_cepat ?? false),
                    'menit_pulang_cepat' => (int) ($keluar?->menit_pulang_cepat ?? 0),
                ];
            })->values();

            return $this->attachApprovedLeaveLabels($mappedFallback, $validEmployeIds, $timezone, true, $today);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil presensi terbaru bawahan (Atasan): ' . $e->getMessage());
            return collect();
        }
    }

    private function getPendingTeamApprovals(?Employe $atasan, array $teamEmployeIds, string $searchName = '')
    {
        $validEmpIds = array_values(array_unique(array_filter($teamEmployeIds, fn($id) => (int) $id > 0)));

        $timeOffQuery = TimeOffRequest::with(['employes.division', 'leaveType']);
        $this->applyPendingApprovalScopeForAtasan($timeOffQuery, 'time_off_requests', $atasan, $validEmpIds, 'time_off');

        $overtimeQuery = OvertimeRequest::with(['employes.division']);
        $this->applyPendingApprovalScopeForAtasan($overtimeQuery, 'overtime_requests', $atasan, $validEmpIds, 'overtime');

        if (!empty($searchName)) {
            $timeOffQuery->whereHas('employes', fn($q) => $q->where('name', 'like', '%' . $searchName . '%'));
            $overtimeQuery->whereHas('employes', fn($q) => $q->where('name', 'like', '%' . $searchName . '%'));
        }

        $timeOffItems = $timeOffQuery->orderByDesc('created_at')->get()->map(function ($item) {
            $item->source_type = 'time_off';
            $item->type_label = $item->leaveType->name ?? ($item->leave_type ?: 'Time Off');
            $item->display_date = $item->start_date
                ? Carbon::parse($item->start_date)->format('d M Y')
                : Carbon::parse($item->created_at)->format('d M Y');
            return $item;
        });

        $overtimeItems = $overtimeQuery->orderByDesc('created_at')->get()->map(function ($item) {
            $item->source_type = 'overtime';
            $item->type_label = 'Lembur';
            $item->display_date = $item->overtime_date
                ? Carbon::parse($item->overtime_date)->format('d M Y')
                : Carbon::parse($item->created_at)->format('d M Y');
            return $item;
        });

        return $timeOffItems->concat($overtimeItems)
            ->sortByDesc(fn($item) => $item->created_at?->timestamp ?? 0)
            ->values();
    }

    public function index(HttpRequest $request)
    {
        $authUser = Auth::user();
        $user = User::with(['employe.cabang', 'employe.shift', 'employe.division', 'employe.user'])->find($authUser->id) ?? $authUser;
        $employe = $this->resolveAtasanEmploye($user);
        $employeId = (int) ($employe?->id ?? $user?->id_employes ?? 0);
        $shift = $employe?->shift ?? null;

        $timezone = $employe?->cabang?->timezone ?? config('app.timezone');
        $divName = strtoupper(trim($employe?->division?->name ?? ''));
        $isLapangan = (bool) ($employe?->division?->is_lapangan ?? false) || in_array($divName, ['LAPANGAN', 'FIELD', 'OPERATIONAL'], true);

        $isOperational = true;
        $atasanDivisionId = $this->getAtasanDivisionId($user);

        $nowTz = Carbon::now($timezone);
        $currentMonth = $nowTz->month;
        $currentYear = $nowTz->year;
        $today = Carbon::today($timezone);
        $yesterday = Carbon::yesterday($timezone);
        $monthStart = $nowTz->copy()->startOfMonth()->toDateString();
        $monthEnd = $nowTz->copy()->endOfMonth()->toDateString();

        $filterType = $request->get('filter', 'attendance');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $searchName = $request->get('search_name', '');

        if (!$startDate || !$endDate) {
            $startDate = Carbon::now($timezone)->subDays(6)->format('Y-m-d');
            $endDate = Carbon::now($timezone)->format('Y-m-d');
        }

        // ========== STATUS ABSEN ATASAN ==========
        $hasAbsenMasuk = false;
        $hasAbsenKeluar = false;
        $status = 'belum_absen';
        $statusText = 'Belum Absen Masuk';
        $statusIcon = 'schedule';
        $statusDetail = 'Silakan lakukan absen masuk melalui menu cepat';
        $recentActivities = [];

        $isSedangBekerja = false;
        $lastSessionMasuk = null;
        $lastSessionKeluar = null;
        $absenMasukToday = null;
        $absenKeluarToday = null;

        $hour = (int) Carbon::now($timezone)->format('H');
        if ($hour < 12) {
            $greeting = 'Pagi';
        } elseif ($hour < 18) {
            $greeting = 'Siang';
        } else {
            $greeting = 'Malam';
        }

        $isCrossDayShift = false;
        if ($shift && !empty($shift->jam_masuk) && !empty($shift->jam_pulang)) {
            $isCrossDayShift = Carbon::parse($shift->jam_pulang)->lt(Carbon::parse($shift->jam_masuk));
        }

        if ($shift && !$isCrossDayShift) {
            $absenMasukToday = AbsenMasuk::where('user_id', $user->id)
                ->whereDate('time_attendance', $today->toDateString())
                ->latest('time_attendance')
                ->first();

            $absenKeluarToday = AbsenKeluar::where('user_id', $user->id)
                ->whereDate('time_attendance', $today->toDateString())
                ->latest('time_attendance')
                ->first();

            if ($absenMasukToday && !$absenKeluarToday) {
                $isSedangBekerja = true;
                $hasAbsenMasuk = true;
                $status = 'sedang_bekerja';
                $statusText = 'Sedang Bekerja';
                $statusIcon = 'work';
                $jamMasuk = Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i:s');
                $statusDetail = "Jam masuk: {$jamMasuk}";
            } elseif ($absenMasukToday && $absenKeluarToday) {
                $hasAbsenMasuk = true;
                $hasAbsenKeluar = true;
                $status = 'selesai';
                $statusText = 'Selesai Absen Hari Ini';
                $statusIcon = 'check_circle';
                $jamMasuk = Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i:s');
                $jamKeluar = Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i:s');
                $statusDetail = "Masuk: {$jamMasuk} / Pulang: {$jamKeluar}";
            } else {
                $hasAbsenMasuk = false;
                $hasAbsenKeluar = false;
                $isSedangBekerja = false;
                $status = 'belum_absen';
                $statusText = 'Belum Absen Masuk';
                $statusIcon = 'schedule';
                $statusDetail = 'Silakan lakukan absen masuk hari ini';
            }
        } elseif ($isLapangan || $isCrossDayShift) {
            $lastMasuk = AbsenMasuk::where('user_id', $user->id)->latest('time_attendance')->first();
            $lastKeluar = AbsenKeluar::where('user_id', $user->id)->latest('time_attendance')->first();

            if ($lastMasuk && (!$lastKeluar || Carbon::parse($lastMasuk->time_attendance)->gt(Carbon::parse($lastKeluar->time_attendance)))) {
                $masukDateTz = Carbon::parse($lastMasuk->time_attendance)->timezone($timezone)->startOfDay();
                if ($masukDateTz->equalTo($today) || ($isCrossDayShift && $masukDateTz->equalTo($yesterday))) {
                    $isSedangBekerja = true;
                    $absenMasukToday = $lastMasuk;
                    $absenKeluarToday = null;
                    $hasAbsenMasuk = true;
                    $status = 'sedang_bekerja';
                    $statusText = 'Sedang Bekerja';
                    $statusIcon = 'work';
                    $jamMasuk = Carbon::parse($lastMasuk->time_attendance)->timezone($timezone)->format('H:i:s');
                    $statusDetail = "Jam masuk: {$jamMasuk}";
                }
            } elseif ($lastMasuk && $lastKeluar) {
                $keluarDateTz = Carbon::parse($lastKeluar->time_attendance)->timezone($timezone)->startOfDay();
                if ($keluarDateTz->equalTo($today)) {
                    $lastSessionMasuk = $lastMasuk;
                    $lastSessionKeluar = $lastKeluar;
                    $hasAbsenMasuk = true;
                    $hasAbsenKeluar = true;
                    $status = 'selesai';
                    $statusText = 'Selesai Sesi';
                    $statusIcon = 'check_circle';
                    $jamMasuk = Carbon::parse($lastMasuk->time_attendance)->timezone($timezone)->format('H:i:s');
                    $jamKeluar = Carbon::parse($lastKeluar->time_attendance)->timezone($timezone)->format('H:i:s');
                    $statusDetail = "Sesi terakhir: Masuk {$jamMasuk} / Pulang {$jamKeluar}";
                }
            }
        } else {
            $absenMasukToday = AbsenMasuk::where('user_id', $user->id)->whereDate('time_attendance', $today->toDateString())->first();
            $absenKeluarToday = AbsenKeluar::where('user_id', $user->id)->whereDate('time_attendance', $today->toDateString())->first();
            $isSedangBekerja = ($absenMasukToday && !$absenKeluarToday);

            if ($absenMasukToday) {
                $hasAbsenMasuk = true;
                if ($absenKeluarToday) {
                    $hasAbsenKeluar = true;
                    $status = 'selesai';
                    $statusText = 'Selesai Absen Hari Ini';
                    $statusIcon = 'check_circle';
                    $jamMasuk = Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i:s');
                    $jamKeluar = Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i:s');
                    $statusDetail = "Masuk: {$jamMasuk} / Pulang: {$jamKeluar}";
                } else {
                    $status = 'sedang_bekerja';
                    $statusText = 'Sedang Bekerja';
                    $statusIcon = 'work';
                    $jamMasuk = Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i:s');
                    $statusDetail = "Jam masuk: {$jamMasuk}";
                }
            }
        }

        // ========== AKTIVITAS TERBARU ==========
        try {
            $todayAbsensi = AbsensiHarian::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->where('user_id', $user->id));
            })->with(['absenMasuk', 'absenKeluar'])->whereDate('tanggal', $today->toDateString())->first();

            $yesterdayAbsensi = AbsensiHarian::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->where('user_id', $user->id));
            })->with(['absenMasuk', 'absenKeluar'])->whereDate('tanggal', $yesterday->toDateString())->first();

            if ($todayAbsensi) {
                if ($todayAbsensi->absenMasuk && !$todayAbsensi->absenKeluar) {
                    $recentActivities[] = [
                        'title' => 'Absen Masuk',
                        'date' => 'Hari ini, ' . $today->translatedFormat('d F Y'),
                        'detail' => 'Jam masuk: ' . Carbon::parse($todayAbsensi->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s'),
                        'status' => 'Sedang Bekerja',
                        'color' => 'yellow'
                    ];
                } elseif ($todayAbsensi->absenMasuk && $todayAbsensi->absenKeluar) {
                    $recentActivities[] = [
                        'title' => 'Absen Lengkap',
                        'date' => 'Hari ini, ' . $today->translatedFormat('d F Y'),
                        'detail' => 'Masuk: ' . Carbon::parse($todayAbsensi->absenMasuk->time_attendance)->timezone($timezone)->format('H:i') .
                            ' - Pulang: ' . Carbon::parse($todayAbsensi->absenKeluar->time_attendance)->timezone($timezone)->format('H:i') .
                            ' - Durasi: ' . ($todayAbsensi->work_time ?? '-'),
                        'status' => 'Selesai',
                        'color' => 'green'
                    ];
                }
            } else {
                $recentActivities[] = [
                    'title' => 'Belum Absen',
                    'date' => 'Hari ini, ' . $today->translatedFormat('d F Y'),
                    'detail' => 'Anda belum melakukan absen masuk hari ini',
                    'status' => 'Pending',
                    'color' => 'orange'
                ];
            }

            if ($yesterdayAbsensi && $yesterdayAbsensi->absenMasuk && $yesterdayAbsensi->absenKeluar) {
                $recentActivities[] = [
                    'title' => 'Rekap Kemarin',
                    'date' => 'Kemarin, ' . $yesterday->translatedFormat('d F Y'),
                    'detail' => 'Masuk: ' . Carbon::parse($yesterdayAbsensi->absenMasuk->time_attendance)->timezone($timezone)->format('H:i') .
                        ' - Pulang: ' . Carbon::parse($yesterdayAbsensi->absenKeluar->time_attendance)->timezone($timezone)->format('H:i') .
                        ' - Durasi: ' . ($yesterdayAbsensi->work_time ?? '-'),
                    'status' => 'Selesai',
                    'color' => 'green'
                ];
            }
        } catch (\Exception $e) {
            $recentActivities = [[
                'title' => 'Info Aktivitas',
                'date' => Carbon::now($timezone)->translatedFormat('l, d F Y'),
                'detail' => 'Silakan lakukan absen untuk melihat aktivitas',
                'status' => 'Info',
                'color' => 'blue'
            ]];
        }

        // ========== INISIALISASI VARIABEL BAWAHAN & DIRI SENDIRI ==========
        $pendingApprovals = collect();
        $pendingCount = 0;
        $chartData = ['labels' => [], 'data' => [], 'totals' => []];
        $chartTitle = '';
        $maxValue = 10;
        $employeeNames = [];
        $topIzin = collect();
        $topLembur = collect();
        $historyAbsensi = collect();

        $selfUserIds = [(int) $user->id];
        $selfEmployeIds = $employeId ? [(int) $employeId] : [0];

        $selfChartData = $this->getChartDataByDateRange($selfUserIds, $selfEmployeIds, $filterType, $startDate, $endDate, 'self');
        $selfHistoryAbsensi = $this->getSelfRecentAttendances($user, $employe, $timezone, 25);

        $selfName = $employe?->name ?? $user?->name ?? 'Saya';
        $selfIzinCount = $employeId > 0
            ? TimeOffRequest::where('employes_id', $employeId)
            ->whereIn('status', ['approved', 'disetujui'])
            ->whereBetween('start_date', [$monthStart, $monthEnd])
            ->count()
            : 0;
        $selfTopIzin = $selfIzinCount > 0
            ? collect([(object) ['employes' => (object) ['name' => $selfName], 'total' => $selfIzinCount]])
            : collect();

        $selfLemburCount = $employeId > 0
            ? OvertimeRequest::where('employes_id', $employeId)
            ->whereIn('status', ['approved', 'disetujui'])
            ->whereBetween('overtime_date', [$monthStart, $monthEnd])
            ->count()
            : 0;
        $selfTopLembur = $selfLemburCount > 0
            ? collect([(object) ['employes' => (object) ['name' => $selfName], 'total' => $selfLemburCount]])
            : collect();

        [$employeeUserIds, $employeeEmployeIds] = $this->getTeamIds($user, $atasanDivisionId);
        $directSubordinateIds = $this->getDirectSubordinateIds($employe);
        $approvalTargetIds = array_values(array_unique(array_merge($directSubordinateIds, array_filter($employeeEmployeIds, fn($id) => (int) $id > 0))));

        $allPending = $this->getPendingTeamApprovals($employe, $approvalTargetIds, $searchName);
        $pendingCount = $allPending->count();
        $pendingApprovals = $allPending->take(5);

        if (!empty($employeeEmployeIds) && $employeeEmployeIds !== [0]) {
            $historyAbsensi = $this->getTeamRecentAttendances($employeeUserIds, $employeeEmployeIds, $atasanDivisionId, $timezone, 25);

            $employeeNames = Employe::whereIn('id', $employeeEmployeIds)->pluck('name', 'id')->toArray();

            $chartDataResult = $this->getChartDataByDateRange($employeeUserIds, $employeeEmployeIds, $filterType, $startDate, $endDate, 'team');
            $chartData = $chartDataResult;
            $chartTitle = $filterType == 'izin' ? 'Grafik Izin Tim' : ($filterType == 'lembur' ? 'Grafik Lembur Tim' : 'Grafik Kehadiran Tim');
            $maxValue = !empty($chartData['data']) ? max($chartData['data']) : 10;
            $maxValue = $maxValue > 0 ? $maxValue : 10;

            $topIzin = TimeOffRequest::whereIn('employes_id', $employeeEmployeIds)
                ->whereIn('status', ['approved', 'disetujui'])
                ->where(function ($q) use ($monthStart, $monthEnd) {
                    $q->where(function ($sub) use ($monthStart, $monthEnd) {
                        $sub->whereNotNull('start_date')
                            ->whereBetween('start_date', [$monthStart, $monthEnd]);
                    })->orWhere(function ($sub) use ($monthStart, $monthEnd) {
                        $sub->whereNull('start_date')
                            ->whereBetween('created_at', [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']);
                    });
                })
                ->select('employes_id', DB::raw('COUNT(*) as total'))
                ->groupBy('employes_id')
                ->havingRaw('COUNT(*) > 0')
                ->orderByDesc('total')
                ->with('employes')
                ->take(3)
                ->get();

            $topLembur = OvertimeRequest::whereIn('employes_id', $employeeEmployeIds)
                ->whereIn('status', ['approved', 'disetujui'])
                ->where(function ($q) use ($monthStart, $monthEnd) {
                    $q->where(function ($sub) use ($monthStart, $monthEnd) {
                        $sub->whereNotNull('overtime_date')
                            ->whereBetween('overtime_date', [$monthStart, $monthEnd]);
                    })->orWhere(function ($sub) use ($monthStart, $monthEnd) {
                        $sub->whereNull('overtime_date')
                            ->whereBetween('created_at', [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']);
                    });
                })
                ->select('employes_id', DB::raw('COUNT(*) as total'))
                ->groupBy('employes_id')
                ->havingRaw('COUNT(*) > 0')
                ->orderByDesc('total')
                ->with('employes')
                ->take(3)
                ->get();
        }

        // ==================== STATISTICS PRIBADI ATASAN ====================
        $totalHadirBulanIni = $this->hitungTotalHadirBulanIni($user, $currentMonth, $currentYear, $timezone, $isLapangan);
        $hadirHariIni = $absenMasukToday ? 1 : 0;
        $totalKaryawan = 1;

        $totalIzin = $selfIzinCount;
        $totalIzinPending = $employeId > 0
            ? TimeOffRequest::where('employes_id', $employeId)
            ->where('manager_status', 'pending')
            ->whereBetween('start_date', [$monthStart, $monthEnd])
            ->count()
            : 0;

        $totalLembur = $selfLemburCount;
        $totalLemburPending = $employeId > 0
            ? OvertimeRequest::where('employes_id', $employeId)
            ->where('manager_status', 'pending')
            ->whereBetween('overtime_date', [$monthStart, $monthEnd])
            ->count()
            : 0;

        $sisaCuti = $this->hitungSisaCutiAktif($employe, $nowTz);

        $stats = [
            [
                'icon' => 'event_available',
                'label' => 'Hadir Bulan Ini',
                'value' => $totalHadirBulanIni . ' Hari',
                'bg' => 'bg-emerald-100',
                'text' => 'text-[#0F6A3A]',
                'hover' => 'hover:ring-emerald-300',
                'subtitle' => 'Total kehadiran (' . $nowTz->locale('id')->translatedFormat('F Y') . ')'
            ],
            [
                'icon' => 'assignment_late',
                'label' => 'Izin Bulan Ini',
                'value' => $totalIzin,
                'bg' => 'bg-amber-100',
                'text' => 'text-amber-700',
                'hover' => 'hover:ring-amber-300',
                'subtitle' => $totalIzinPending > 0 ? $totalIzinPending . ' pending' : $nowTz->locale('id')->translatedFormat('F')
            ],
            [
                'icon' => 'timer',
                'label' => 'Lembur Bulan Ini',
                'value' => $totalLembur,
                'bg' => 'bg-teal-100',
                'text' => 'text-teal-700',
                'hover' => 'hover:ring-teal-300',
                'subtitle' => $totalLemburPending > 0 ? $totalLemburPending . ' pending' : $nowTz->locale('id')->translatedFormat('F')
            ],
            [
                'icon' => 'beach_access',
                'label' => 'Sisa Cuti',
                'value' => $sisaCuti,
                'bg' => 'bg-indigo-100',
                'text' => 'text-indigo-700',
                'hover' => 'hover:ring-indigo-300',
                'subtitle' => 'Tahun ' . $currentYear
            ],
        ];

        $menus = [
            ['title' => 'Absensi', 'icon' => 'fingerprint', 'bg' => 'from-[#0F6A3A] to-emerald-600', 'iconColor' => 'text-emerald-700', 'route' => 'atasan.absensi.index', 'description' => 'Absen masuk/Pulang'],
            ['title' => 'Pengajuan', 'icon' => 'assignment_turned_in', 'bg' => 'from-amber-500 to-orange-500', 'iconColor' => 'text-amber-700', 'route' => 'atasan.request.index', 'description' => 'Izin & Lembur'],
            ['title' => 'Riwayat', 'icon' => 'history', 'bg' => 'from-teal-600 to-emerald-500', 'iconColor' => 'text-teal-700', 'route' => 'atasan.absensi.history', 'description' => 'Riwayat Absensi'],
        ];

        if ($isOperational) {
            $menus[] = ['title' => 'Persetujuan', 'icon' => 'approval', 'bg' => 'from-emerald-600 to-teal-500', 'iconColor' => 'text-[#0F6A3A]', 'route' => 'atasan.approval.index', 'description' => 'Setujui Izin/Lembur', 'badge' => $pendingCount];
        }

        $pengumuman = Pengumuman::query()
            ->where('status_aktif', true)
            ->where(function ($query) {
                $query->whereNull('tanggal_publikasi')->orWhere('tanggal_publikasi', '<=', now());
            })
            ->orderByRaw('COALESCE(tanggal_publikasi, created_at) DESC')
            ->take(5)
            ->get();

        return view('atasan.dashboard', compact(
            'greeting',
            'stats',
            'menus',
            'totalHadirBulanIni',
            'hasAbsenMasuk',
            'hasAbsenKeluar',
            'status',
            'statusText',
            'statusIcon',
            'statusDetail',
            'recentActivities',
            'hadirHariIni',
            'totalKaryawan',
            'totalIzin',
            'totalLembur',
            'sisaCuti',
            'pendingApprovals',
            'pendingCount',
            'filterType',
            'chartData',
            'selfChartData',
            'chartTitle',
            'maxValue',
            'startDate',
            'endDate',
            'searchName',
            'employeeNames',
            'isOperational',
            'isLapangan',
            'isSedangBekerja',
            'absenMasukToday',
            'absenKeluarToday',
            'lastSessionMasuk',
            'lastSessionKeluar',
            'pengumuman',
            'topIzin',
            'topLembur',
            'selfTopIzin',
            'selfTopLembur',
            'timezone',
            'shift',
            'historyAbsensi',
            'selfHistoryAbsensi'
        ));
    }

    private function applyApprovedDateFilter($query, string $tableName, string $dateFormatted)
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

    private function getChartDataByDateRange($employeeUserIds, $employeeEmployeIds, $filterType, $startDate, $endDate, string $scope = 'team')
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        if ($start->greaterThan($end)) {
            $temp = $start;
            $start = $end;
            $end = $temp;
        }

        $results = [];
        $totals = [];
        $current = $start->copy();
        $activeTeamCount = count(array_filter($employeeUserIds, fn($id) => (int) $id > 0));

        while ($current->lte($end)) {
            $dateFormatted = $current->toDateString();
            $dayName = $current->locale('id')->isoFormat('dddd');
            $label = $dayName . ', ' . $current->format('j') . ' ' . $current->locale('id')->isoFormat('MMM');

            if ($filterType === 'izin') {
                $query = TimeOffRequest::whereIn('employes_id', $employeeEmployeIds)
                    ->whereIn('status', ['approved', 'disetujui']);
                $value = $this->applyApprovedDateFilter($query, 'time_off_requests', $dateFormatted)->count();
                $total = null;
            } elseif ($filterType === 'lembur') {
                $query = OvertimeRequest::whereIn('employes_id', $employeeEmployeIds)
                    ->whereIn('status', ['approved', 'disetujui']);
                $value = $this->applyApprovedDateFilter($query, 'overtime_requests', $dateFormatted)->count();
                $total = null;
            } else {
                $hadirQuery = AbsensiHarian::whereDate('tanggal', $dateFormatted);
                $this->applyGenuineAttendanceScope($hadirQuery, $employeeUserIds);
                $hadir = $hadirQuery->count();

                $total = $scope === 'self' ? 1 : $activeTeamCount;
                $value = $scope === 'self' ? min(1, (int) $hadir) : (int) $hadir;
            }

            $results[] = ['label' => $label, 'value' => (int) $value, 'sort_date' => $dateFormatted];
            $totals[] = $total;
            $current->addDay();
        }

        usort($results, fn($a, $b) => strcmp($a['sort_date'], $b['sort_date']));

        return [
            'labels' => array_column($results, 'label'),
            'data' => array_column($results, 'value'),
            'totals' => $totals
        ];
    }

    public function getChartData(HttpRequest $request)
    {
        $user = Auth::user();
        $employe = $this->resolveAtasanEmploye($user);
        $employeId = $employe?->id ?? $user->id_employes;
        $scope = $request->get('scope', 'team') === 'self' ? 'self' : 'team';

        if ($scope === 'self') {
            $targetUserIds = [(int) $user->id];
            $targetEmployeIds = $employeId ? [(int) $employeId] : [0];
        } else {
            $atasanDivisionId = $this->getAtasanDivisionId($user);
            [$targetUserIds, $targetEmployeIds] = $this->getTeamIds($user, $atasanDivisionId);
        }

        $filterType = $request->get('filter', 'attendance');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $timezone = $employe?->cabang?->timezone ?? config('app.timezone');
        if (!$startDate || !$endDate) {
            $startDate = Carbon::now($timezone)->subDays(6)->format('Y-m-d');
            $endDate = Carbon::now($timezone)->format('Y-m-d');
        }

        $chartDataResult = $this->getChartDataByDateRange($targetUserIds, $targetEmployeIds, $filterType, $startDate, $endDate, $scope);
        $maxValue = !empty($chartDataResult['data']) ? max($chartDataResult['data']) : 10;
        $maxValue = $maxValue > 0 ? $maxValue : 10;

        return response()->json([
            'success' => true,
            'scope' => $scope,
            'labels' => $chartDataResult['labels'],
            'data' => $chartDataResult['data'],
            'totals' => $chartDataResult['totals'],
            'maxValue' => $maxValue,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'filter' => $filterType
        ]);
    }

    public function approveRequest(HttpRequest $httpRequest, $id)
    {
        $type = $httpRequest->input('type', 'time_off');

        try {
            if ($type === 'overtime') {
                /** @var OvertimeApprovalController $overtimeController */
                $overtimeController = app(OvertimeApprovalController::class);
                $response = $overtimeController->approve((int) $id);
                $message = session('success') ?? session('error') ?? 'Pengajuan lembur diproses.';
                $ok = !session()->has('error');

                if ($httpRequest->expectsJson() || $httpRequest->ajax()) {
                    return response()->json([
                        'success' => $ok,
                        'message' => $message,
                    ], $ok ? 200 : 422);
                }
                return $response;
            }

            /** @var TimeOffApprovalController $timeOffController */
            $timeOffController = app(TimeOffApprovalController::class);
            $response = $timeOffController->approve((int) $id);
            $message = session('success') ?? session('error') ?? 'Pengajuan Time Off diproses.';
            $ok = !session()->has('error');

            if ($httpRequest->expectsJson() || $httpRequest->ajax()) {
                return response()->json([
                    'success' => $ok,
                    'message' => $message,
                ], $ok ? 200 : 422);
            }

            return $response;
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('Gagal approveRequest Atasan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyetujui pengajuan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function rejectRequest(HttpRequest $httpRequest, $id)
    {
        $httpRequest->validate([
            'reason' => ['required', 'string', 'max:500'],
            'type' => ['nullable', 'string', 'in:time_off,overtime'],
        ]);

        $type = $httpRequest->input('type', 'time_off');

        try {
            if ($type === 'overtime') {
                /** @var OvertimeApprovalController $overtimeController */
                $overtimeController = app(OvertimeApprovalController::class);
                $response = $overtimeController->reject($httpRequest, (int) $id);
                $message = session('success') ?? session('error') ?? 'Pengajuan lembur ditolak.';
                $ok = !session()->has('error');

                if ($httpRequest->expectsJson() || $httpRequest->ajax()) {
                    return response()->json([
                        'success' => $ok,
                        'message' => $message,
                    ], $ok ? 200 : 422);
                }
                return $response;
            }

            /** @var TimeOffApprovalController $timeOffController */
            $timeOffController = app(TimeOffApprovalController::class);
            $response = $timeOffController->reject($httpRequest, (int) $id);
            $message = session('success') ?? session('error') ?? 'Pengajuan Time Off ditolak.';
            $ok = !session()->has('error');

            if ($httpRequest->expectsJson() || $httpRequest->ajax()) {
                return response()->json([
                    'success' => $ok,
                    'message' => $message,
                ], $ok ? 200 : 422);
            }

            return $response;
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('Gagal rejectRequest Atasan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menolak pengajuan: ' . $e->getMessage(),
            ], 500);
        }
    }
}

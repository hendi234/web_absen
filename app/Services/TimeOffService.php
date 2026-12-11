<?php

namespace App\Services;

use App\Models\AbsensiHarian;
use App\Models\Employe;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\Request as LegacyRequest;
use App\Models\TimeOffRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TimeOffService
{
    public function getAvailableTypesForUser(?Employe $employe = null): Collection
    {
        return LeaveType::visible()
            ->orderByRaw("FIELD(category, 'with_balance', 'without_balance', 'government_special')")
            ->orderBy('id')
            ->get()
            ->groupBy('category');
    }

    public function getActiveBalances(Employe $employe, LeaveType $leaveType, ?Carbon $referenceDate = null): Collection
    {
        if ($leaveType->category !== 'with_balance') {
            return collect();
        }

        $date = ($referenceDate ?? now())->copy()->startOfDay()->toDateString();

        return LeaveBalance::where('employes_id', $employe->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('remaining_days', '>', 0)
            ->where(function ($query) use ($date) {
                $query->whereDate('expired_date', '>=', $date)
                    ->orWhere(function ($sub) use ($date) {
                        $sub->whereNotNull('extended_expired_date')
                            ->whereDate('extended_expired_date', '>=', $date);
                    });
            })
            ->orderByRaw('COALESCE(extended_expired_date, expired_date) ASC, expired_date ASC')
            ->get();
    }

    public function getActiveBalance(Employe $employe, LeaveType $leaveType, ?Carbon $referenceDate = null): ?LeaveBalance
    {
        return $this->getActiveBalances($employe, $leaveType, $referenceDate)->first();
    }

    public function calculateDays(
        string|Carbon $startDate,
        string|Carbon|null $endDate,
        LeaveType $leaveType,
        string $requestType = 'full_day'
    ): float {
        if ($requestType === 'half_day_before_break' || $requestType === 'half_day_after_break') {
            return 0.5;
        }

        if ($requestType === 'hourly') {
            return 0.0;
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->startOfDay() : $start->copy();

        if ($end->lt($start)) {
            return 0.0;
        }

        return (float) ($start->diffInDays($end) + 1);
    }

    public function validateRequest(
        Employe $employe,
        LeaveType $leaveType,
        string|Carbon $startDate,
        string|Carbon|null $endDate,
        bool $hasAttachment = false,
        string $requestType = 'full_day'
    ): array {
        $errors = [];
        $start = Carbon::parse($startDate)->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->startOfDay() : $start->copy();

        if ($end->lt($start)) {
            $errors['end_date'][] = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
        }

        if (($requestType === 'half_day_before_break' || $requestType === 'half_day_after_break') && !$leaveType->allow_half_day) {
            $errors['request_type'][] = "Jenis {$leaveType->name} tidak mengizinkan pengajuan setengah hari.";
        }

        $totalDays = $this->calculateDays($start, $end, $leaveType, $requestType);

        if ($totalDays <= 0 && $requestType !== 'hourly') {
            $errors['end_date'][] = 'Durasi pengajuan harus lebih dari 0 hari.';
        }

        if ($leaveType->requires_attachment && !$hasAttachment) {
            $errors['photos'][] = "Jenis {$leaveType->name} ({$leaveType->code}) wajib melampirkan file bukti.";
        }

        if (!is_null($leaveType->max_days_per_request) && $totalDays > (float) $leaveType->max_days_per_request) {
            $errors['end_date'][] = "Durasi {$totalDays} hari melebihi batas maksimum per pengajuan untuk {$leaveType->name} ({$leaveType->max_days_per_request} hari).";
        }

        $balances = collect();
        $totalAvailableDays = 0.0;

        if ($leaveType->category === 'with_balance') {
            $balances = $this->getActiveBalances($employe, $leaveType, $start);
            $totalAvailableDays = (float) $balances->sum('remaining_days');

            if ($balances->isEmpty() || $totalAvailableDays <= 0) {
                $errors['leave_type_id'][] = "Saldo aktif {$leaveType->name} tidak ditemukan atau sudah expired.";
            } elseif (!$leaveType->allow_minus && $totalAvailableDays < $totalDays) {
                $errors['end_date'][] = "Sisa saldo {$leaveType->name} ({$totalAvailableDays} hari) tidak mencukupi untuk {$totalDays} hari.";
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'total_days' => $totalDays,
            'balance' => $balances->first(),
            'balances' => $balances,
            'available_days' => $totalAvailableDays,
        ];
    }

    public function applyApprovedTimeOff(TimeOffRequest|LegacyRequest $request): void
    {
        $leaveType = $request->leaveType;

        if (!$leaveType && $request->leave_type) {
            $leaveType = LeaveType::where('code', $request->leave_type)->first();
        }

        if (!$leaveType) {
            return;
        }

        $employe = $request->employes ?? $request->employe ?? Employe::find($request->employes_id ?? $request->employe_id);
        if (!$employe) {
            return;
        }

        $modelClass = $request instanceof TimeOffRequest ? TimeOffRequest::class : LegacyRequest::class;

        DB::transaction(function () use ($request, $leaveType, $employe, $modelClass) {
            /** @var Model|null $freshRequest */
            $freshRequest = $modelClass::lockForUpdate()->find($request->id) ?? $request;
            $requestType = (string) ($freshRequest->request_type ?? 'full_day');

            $daysNeeded = (float) ($freshRequest->total_days ?? 0) > 0
                ? (float) $freshRequest->total_days
                : $this->calculateDays($freshRequest->start_date, $freshRequest->end_date, $leaveType, $requestType);

            if ($leaveType->category === 'with_balance' && $daysNeeded > 0) {
                $date = $freshRequest->start_date
                    ? Carbon::parse($freshRequest->start_date)->startOfDay()->toDateString()
                    : now()->startOfDay()->toDateString();

                $balances = LeaveBalance::where('employes_id', $employe->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('remaining_days', '>', 0)
                    ->where(function ($query) use ($date) {
                        $query->whereDate('expired_date', '>=', $date)
                            ->orWhere(function ($sub) use ($date) {
                                $sub->whereNotNull('extended_expired_date')
                                    ->whereDate('extended_expired_date', '>=', $date);
                            });
                    })
                    ->orderByRaw('COALESCE(extended_expired_date, expired_date) ASC, expired_date ASC')
                    ->lockForUpdate()
                    ->get();

                $remainingToDeduct = $daysNeeded;

                foreach ($balances as $balance) {
                    if ($remainingToDeduct <= 0) {
                        break;
                    }

                    $available = max(0.0, (float) $balance->remaining_days);
                    if ($available <= 0) {
                        continue;
                    }

                    $deduct = min($available, $remainingToDeduct);
                    $balance->used_days = round((float) $balance->used_days + $deduct, 2);
                    $balance->remaining_days = max(0.0, round((float) $balance->initial_quota - (float) $balance->used_days, 2));
                    $balance->save();

                    $remainingToDeduct = round($remainingToDeduct - $deduct, 2);
                }

                $totalRemainingNow = (float) LeaveBalance::where('employes_id', $employe->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('remaining_days', '>', 0)
                    ->where(function ($query) use ($date) {
                        $query->whereDate('expired_date', '>=', $date)
                            ->orWhere(function ($sub) use ($date) {
                                $sub->whereNotNull('extended_expired_date')
                                    ->whereDate('extended_expired_date', '>=', $date);
                            });
                    })
                    ->sum('remaining_days');

                $freshRequest->update([
                    'total_days' => $daysNeeded,
                    'sisa_cuti' => (int) floor($totalRemainingNow),
                ]);

                $request->total_days = $daysNeeded;
                $request->sisa_cuti = $freshRequest->sisa_cuti;
            }

            $user = $employe->user ?? User::where('id_employes', $employe->id)->first();
            if ($user && $freshRequest->start_date) {
                $start = Carbon::parse($freshRequest->start_date)->startOfDay();
                $end = $freshRequest->end_date
                    ? Carbon::parse($freshRequest->end_date)->startOfDay()
                    : $start->copy();

                if ($end->lt($start)) {
                    $end = $start->copy();
                }

                $codeSuffix = $leaveType->code ? " ({$leaveType->code})" : '';
                $reasonPart = !empty($freshRequest->reason) ? ' - ' . trim($freshRequest->reason) : '';
                $descText = "[Time Off: {$leaveType->name}{$codeSuffix}]{$reasonPart}";

                $harianModel = new AbsensiHarian();
                $harianTable = $harianModel->getTable();
                $hasEmployesIdCol = Schema::hasColumn($harianTable, 'employes_id');
                $hasEmployeIdCol = Schema::hasColumn($harianTable, 'employe_id');

                $curr = $start->copy();
                while ($curr->lte($end)) {
                    $dateStr = $curr->toDateString();

                    $existingHarian = AbsensiHarian::where('user_id', $user->id)
                        ->whereDate('tanggal', $dateStr)
                        ->first();

                    if ($existingHarian) {
                        if (!$existingHarian->id_attendance_in) {
                            $updateData = [
                                'branch_id' => $user->cabang_id ?? $employe->cabang_id,
                                'desc'      => $descText,
                                'status'    => true,
                            ];
                            if ($hasEmployesIdCol && empty($existingHarian->employes_id)) {
                                $updateData['employes_id'] = $employe->id;
                            }
                            if ($hasEmployeIdCol && empty($existingHarian->employe_id)) {
                                $updateData['employe_id'] = $employe->id;
                            }
                            $existingHarian->update($updateData);
                        }
                    } else {
                        $createData = [
                            'user_id'           => $user->id,
                            'branch_id'         => $user->cabang_id ?? $employe->cabang_id,
                            'id_attendance_in'  => null,
                            'id_attendance_out' => null,
                            'tanggal'           => $dateStr,
                            'desc'              => $descText,
                            'status'            => true,
                        ];
                        if ($hasEmployesIdCol) {
                            $createData['employes_id'] = $employe->id;
                        }
                        if ($hasEmployeIdCol) {
                            $createData['employe_id'] = $employe->id;
                        }
                        AbsensiHarian::create($createData);
                    }

                    $curr->addDay();
                }
            }
        });
    }

    public function restoreBalanceForCancelledOrRejectedRequest(TimeOffRequest|LegacyRequest $request): void
    {
        $leaveType = $request->leaveType;

        if (!$leaveType && $request->leave_type) {
            $leaveType = LeaveType::where('code', $request->leave_type)->first();
        }

        if (!$leaveType) {
            return;
        }

        $employe = $request->employes ?? $request->employe ?? Employe::find($request->employes_id ?? $request->employe_id);
        if (!$employe) {
            return;
        }

        $modelClass = $request instanceof TimeOffRequest ? TimeOffRequest::class : LegacyRequest::class;

        DB::transaction(function () use ($request, $leaveType, $employe, $modelClass) {
            /** @var Model|null $freshRequest */
            $freshRequest = $modelClass::lockForUpdate()->find($request->id) ?? $request;
            $requestType = (string) ($freshRequest->request_type ?? 'full_day');

            $daysToRestore = (float) ($freshRequest->total_days ?? 0) > 0
                ? (float) $freshRequest->total_days
                : $this->calculateDays($freshRequest->start_date, $freshRequest->end_date, $leaveType, $requestType);

            if ($leaveType->category === 'with_balance' && $daysToRestore > 0) {
                $balances = LeaveBalance::where('employes_id', $employe->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('used_days', '>', 0)
                    ->orderByRaw('COALESCE(extended_expired_date, expired_date) DESC, expired_date DESC')
                    ->lockForUpdate()
                    ->get();

                $remainingToRestore = $daysToRestore;

                foreach ($balances as $balance) {
                    if ($remainingToRestore <= 0) {
                        break;
                    }

                    $used = max(0.0, (float) $balance->used_days);
                    if ($used <= 0) {
                        continue;
                    }

                    $restore = min($used, $remainingToRestore);
                    $balance->used_days = max(0.0, round($used - $restore, 2));
                    $balance->remaining_days = max(0.0, round((float) $balance->initial_quota - (float) $balance->used_days, 2));
                    $balance->save();

                    $remainingToRestore = round($remainingToRestore - $restore, 2);
                }

                $totalRemainingNow = (float) LeaveBalance::where('employes_id', $employe->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('remaining_days', '>', 0)
                    ->sum('remaining_days');

                $freshRequest->update([
                    'sisa_cuti' => (int) floor($totalRemainingNow),
                ]);

                $request->sisa_cuti = $freshRequest->sisa_cuti;
            }

            $user = $employe->user ?? User::where('id_employes', $employe->id)->first();
            if ($user && $freshRequest->start_date) {
                $start = Carbon::parse($freshRequest->start_date)->startOfDay();
                $end = $freshRequest->end_date ? Carbon::parse($freshRequest->end_date)->startOfDay() : $start->copy();

                $prefixWithoutCode = "[Time Off: {$leaveType->name}]%";
                $prefixWithCode = $leaveType->code
                    ? "[Time Off: {$leaveType->name} ({$leaveType->code})]%"
                    : $prefixWithoutCode;

                AbsensiHarian::where('user_id', $user->id)
                    ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                    ->where(function ($q) use ($prefixWithoutCode, $prefixWithCode) {
                        $q->where('desc', 'LIKE', $prefixWithCode)
                            ->orWhere('desc', 'LIKE', $prefixWithoutCode);
                    })
                    ->whereNull('id_attendance_in')
                    ->whereNull('id_attendance_out')
                    ->delete();
            }
        });
    }

    public function calculateProrateQuota(
        int $monthsWorked,
        int $baseQuota = 12,
        bool $isFirstEmerge = true,
        bool $emergedAfterMonth = false
    ): int {
        $monthsWorked = max(0, min(12, $monthsWorked));
        $rawQuota = ($monthsWorked / 12) * $baseQuota;

        if ($emergedAfterMonth) {
            $quota = (int) floor($rawQuota);
        } elseif ($isFirstEmerge) {
            $quota = (int) ceil($rawQuota);
        } else {
            $quota = (int) round($rawQuota);
        }

        return min($baseQuota, max(0, $quota));
    }

    public function createOrUpdateBalance(
        Employe $employe,
        LeaveType $leaveType,
        int $periodYear,
        float $initialQuota,
        string|Carbon $expiredDate,
        string|Carbon|null $emergeDate = null,
        string|Carbon|null $extendedExpiredDate = null,
        bool $isManualFirstYear = false,
        ?string $notes = null
    ): LeaveBalance {
        $existing = LeaveBalance::where('employes_id', $employe->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('period_year', $periodYear)
            ->first();

        $usedDays = $existing ? max(0.0, (float) $existing->used_days) : 0.0;
        $maxCap = (float) ($leaveType->default_quota ?? 12);
        $cappedQuota = min($maxCap, max(0.0, round($initialQuota, 2)));
        $remainingDays = max(0.0, round($cappedQuota - $usedDays, 2));

        return LeaveBalance::updateOrCreate(
            [
                'employes_id' => $employe->id,
                'leave_type_id' => $leaveType->id,
                'period_year' => $periodYear,
            ],
            [
                'emerge_date' => $emergeDate ? Carbon::parse($emergeDate)->toDateString() : null,
                'expired_date' => Carbon::parse($expiredDate)->toDateString(),
                'extended_expired_date' => $extendedExpiredDate ? Carbon::parse($extendedExpiredDate)->toDateString() : null,
                'initial_quota' => $cappedQuota,
                'used_days' => $usedDays,
                'remaining_days' => $remainingDays,
                'is_manual_first_year' => $isManualFirstYear,
                'notes' => $notes,
            ]
        );
    }

    public function getApprovedTimeOffForDate(?Employe $employe, string|Carbon $date, string $timezone = 'Asia/Jakarta'): ?TimeOffRequest
    {
        if (!$employe) {
            return null;
        }

        $targetDate = Carbon::parse($date, $timezone)->toDateString();

        $requests = TimeOffRequest::with('leaveType')
            ->where('employes_id', $employe->id)
            ->whereIn('status', ['approved', 'disetujui'])
            ->whereDate('start_date', '<=', $targetDate)
            ->where(function ($query) use ($targetDate) {
                $query->whereDate('end_date', '>=', $targetDate)
                    ->orWhere(function ($sub) use ($targetDate) {
                        $sub->whereNull('end_date')
                            ->whereDate('start_date', $targetDate);
                    });
            })
            ->orderByDesc('id')
            ->get();

        if ($requests->isEmpty()) {
            return null;
        }

        return $requests->first(fn(TimeOffRequest $req) => $this->isFullDayApprovedTimeOff($req))
            ?? $requests->first();
    }

    public function isFullDayApprovedTimeOff(?TimeOffRequest $request): bool
    {
        if (!$request) {
            return false;
        }

        $requestType = strtolower((string) ($request->request_type ?? 'full_day'));
        if (in_array($requestType, ['hourly', 'half_day_before_break', 'half_day_after_break'], true)) {
            return false;
        }

        $code = strtoupper((string) ($request->leaveType?->code ?? $request->leave_type ?? ''));
        return !in_array($code, ['IDT', 'IPC'], true);
    }
}

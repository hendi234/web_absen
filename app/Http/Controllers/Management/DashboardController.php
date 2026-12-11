<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Cabang;
use App\Models\Division;
use App\Models\Employe;
use App\Models\OvertimeRequest;
use App\Models\TimeOffRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class DashboardController extends Controller
{
    /**
     * Mengembalikan array flag is_bd yang diizinkan untuk akun saat ini:
     * - [0] => hanya Non-BD (Owner)
     * - [1] => hanya BD (Owner BD)
     * - [0, 1] => keduanya aktif
     *
     * @return int[]
     */
    protected function allowedBdFlags(): array
    {
        $user = Auth::user();
        if (!$user) {
            return [0];
        }

        $rawPerms = $user->permissions ?? [];
        if (is_string($rawPerms)) {
            $rawPerms = json_decode($rawPerms, true) ?? [];
        }
        $rawPerms = is_array($rawPerms) ? $rawPerms : [];

        $roleFlag = strtolower((string) ($user->owner_type ?? $user->scope ?? ''));
        $employe = $user->employe ?? $user->employee ?? null;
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

    protected function isBdOwner(): bool
    {
        $flags = $this->allowedBdFlags();
        return in_array(1, $flags, true) && !in_array(0, $flags, true);
    }

    protected function resolveOwnerLabel(array $allowedFlags): string
    {
        $hasNonBd = in_array(0, $allowedFlags, true);
        $hasBd = in_array(1, $allowedFlags, true);

        if ($hasNonBd && $hasBd) {
            return 'Owner (Non-BD & BD)';
        }
        if ($hasBd) {
            return 'Owner BD';
        }
        return 'Owner';
    }

    protected function formatLateDuration(int $totalMinutes): string
    {
        $minutes = max(0, $totalMinutes);
        $hours = intdiv($minutes, 60);
        $remMinutes = $minutes % 60;

        if ($hours > 0 && $remMinutes > 0) {
            return "{$hours} Jam {$remMinutes} Menit";
        }
        if ($hours > 0) {
            return "{$hours} Jam";
        }
        return "{$remMinutes} Menit";
    }

    protected function formatShortDuration(int $totalMinutes): string
    {
        $minutes = max(0, $totalMinutes);
        $hours = intdiv($minutes, 60);
        $remMinutes = $minutes % 60;

        if ($hours > 0 && $remMinutes > 0) {
            return "{$hours}j {$remMinutes}m";
        }
        if ($hours > 0) {
            return "{$hours}j";
        }
        return "{$remMinutes}m";
    }

    protected function getEarlyReturnData($record, $user, $timezone): array
    {
        $hasShift = (bool) $user?->employe?->shift;
        $isLapangan = (bool) ($user?->employe?->division?->is_lapangan ?? false);

        if (
            !$hasShift ||
            $isLapangan ||
            !$record->absenKeluar?->time_attendance ||
            !$record->tanggal
        ) {
            return [
                'is_pulang_cepat' => false,
                'menit_pulang_cepat' => 0,
                'teks' => '',
            ];
        }

        $shift = $user->employe->shift;
        if (empty($shift->jam_pulang) || empty($shift->jam_masuk)) {
            return [
                'is_pulang_cepat' => false,
                'menit_pulang_cepat' => 0,
                'teks' => '',
            ];
        }

        $tanggalStr = $record->tanggal instanceof Carbon
            ? $record->tanggal->format('Y-m-d')
            : Carbon::parse($record->tanggal)->timezone($timezone)->format('Y-m-d');

        $keluar = Carbon::parse($record->absenKeluar->time_attendance)->timezone($timezone);

        $jadwalPulang = Carbon::parse($tanggalStr . ' ' . $shift->jam_pulang, $timezone);
        $shiftStart = Carbon::parse($tanggalStr . ' ' . $shift->jam_masuk, $timezone);

        if ($jadwalPulang->lt($shiftStart)) {
            $jadwalPulang->addDay();
        }

        if ($keluar->greaterThanOrEqualTo($jadwalPulang)) {
            return [
                'is_pulang_cepat' => false,
                'menit_pulang_cepat' => 0,
                'teks' => '',
            ];
        }

        $totalDetik = abs($keluar->diffInSeconds($jadwalPulang));
        $totalMenit = (int) floor($totalDetik / 60);
        if ($totalMenit <= 0 && $totalDetik > 0) {
            $totalMenit = 1;
        }

        $jamJadwal = Carbon::parse($shift->jam_pulang)->format('H:i');
        $durasiSingkat = $this->formatShortDuration($totalMenit);

        return [
            'is_pulang_cepat' => true,
            'menit_pulang_cepat' => $totalMenit,
            'teks' => "PULANG CEPAT (Selisih {$durasiSingkat} dari jadwal jam pulang {$jamJadwal})",
        ];
    }

    /**
     * @param int[] $allowedBdFlags
     */
    protected function resolveScopedUserAndEmployeIds(?string $divisionId = null, array $allowedBdFlags = [0]): array
    {
        $hasDivIsBd = Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd');
        $flags = empty($allowedBdFlags) ? [0] : $allowedBdFlags;

        $userQuery = User::whereIn('id_roles', [3, 4]);

        if (!empty($divisionId)) {
            $userQuery->whereHas('employe', function ($q) use ($divisionId) {
                $q->where('division_id', $divisionId);
            });
        } elseif ($hasDivIsBd) {
            $userQuery->whereHas('employe.division', function ($q) use ($flags) {
                $q->whereIn('is_bd', $flags);
            });
        }

        $userIds = $userQuery->pluck('id')->toArray();

        $employeQuery = Employe::whereIn('id', function ($q) use ($userIds) {
            $q->select('id_employes')->from('users')->whereIn('id', $userIds);
        });

        if (!empty($divisionId)) {
            $employeQuery->where('division_id', $divisionId);
        } elseif ($hasDivIsBd) {
            $employeQuery->whereHas('division', function ($q) use ($flags) {
                $q->whereIn('is_bd', $flags);
            });
        }

        $employeIds = $employeQuery->pluck('id')->toArray();

        return [$userIds, $employeIds];
    }

    protected function getAtasanMapByDivision(): array
    {
        $atasanUsers = User::with('employe')
            ->where('id_roles', 3)
            ->get();

        $map = [];
        foreach ($atasanUsers as $u) {
            $divId = $u->employe?->division_id;
            if ($divId && !isset($map[$divId])) {
                $map[$divId] = $u->name;
            }
        }

        return $map;
    }

    protected function applyApprovedDateFilter($query, string $tableName, string $dateFormatted)
    {
        if (!Schema::hasTable($tableName)) {
            return $query->whereRaw('1 = 0');
        }

        $hasApprovedAt = Schema::hasColumn($tableName, 'approved_at');

        return $query->where('status', 'approved')->where(function ($q) use ($dateFormatted, $hasApprovedAt) {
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

    protected function applyApprovedDateRangeFilter($query, string $tableName, string $startDate, string $endDate)
    {
        if (!Schema::hasTable($tableName)) {
            return $query->whereRaw('1 = 0');
        }

        $hasApprovedAt = Schema::hasColumn($tableName, 'approved_at');

        return $query->where('status', 'approved')->where(function ($q) use ($startDate, $endDate, $hasApprovedAt) {
            if ($hasApprovedAt) {
                $q->where(function ($sub) use ($startDate, $endDate) {
                    $sub->whereNotNull('approved_at')
                        ->whereBetween('approved_at', [
                            Carbon::parse($startDate)->startOfDay(),
                            Carbon::parse($endDate)->endOfDay(),
                        ]);
                })->orWhere(function ($sub) use ($startDate, $endDate) {
                    $sub->whereNull('approved_at')
                        ->whereBetween('updated_at', [
                            Carbon::parse($startDate)->startOfDay(),
                            Carbon::parse($endDate)->endOfDay(),
                        ]);
                });
            } else {
                $q->whereBetween('updated_at', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay(),
                ]);
            }
        });
    }

    protected function getTopApprovedTimeOff(array $employeIds, string $startDate, string $endDate)
    {
        if (empty($employeIds) || !Schema::hasTable('time_off_requests')) {
            return collect();
        }

        $query = TimeOffRequest::whereIn('employes_id', $employeIds)
            ->where('status', 'approved');

        $query = $this->applyApprovedDateRangeFilter(
            $query,
            'time_off_requests',
            $startDate,
            $endDate
        );

        return $query
            ->select('employes_id', DB::raw('count(*) as total'))
            ->groupBy('employes_id')
            ->havingRaw('count(*) > 0')
            ->orderByDesc('total')
            ->with('employes.division')
            ->take(5)
            ->get();
    }

    protected function getTopApprovedOvertime(array $employeIds, string $startDate, string $endDate)
    {
        if (empty($employeIds) || !Schema::hasTable('overtime_requests')) {
            return collect();
        }

        $query = OvertimeRequest::whereIn('employes_id', $employeIds)
            ->where('status', 'approved');

        $query = $this->applyApprovedDateRangeFilter(
            $query,
            'overtime_requests',
            $startDate,
            $endDate
        );

        return $query
            ->select('employes_id', DB::raw('count(*) as total'))
            ->groupBy('employes_id')
            ->havingRaw('count(*) > 0')
            ->orderByDesc('total')
            ->with('employes.division')
            ->take(5)
            ->get();
    }

    /**
     * @param int[] $allowedBdFlags
     */
    protected function countPendingFromTable(string $table, array $allowedBdFlags): int
    {
        if (!Schema::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);

        if (Schema::hasColumn($table, 'status')) {
            $query->whereIn('status', ['pending', 'PENDING', 'waiting_owner', 'menunggu_owner', 'pending_owner']);
        } elseif (Schema::hasColumn($table, 'approval_status')) {
            $query->whereIn('approval_status', ['pending', 'PENDING', 'waiting_owner']);
        }

        if (Schema::hasColumn($table, 'owner_status')) {
            $query->where(function ($sub) {
                $sub->whereIn('owner_status', ['pending', 'PENDING', 'waiting_owner', 'menunggu_owner'])
                    ->orWhereNull('owner_status');
            });
        }

        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        if (!empty($allowedBdFlags) && Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd')) {
            $divIds = DB::table('divisions')->whereIn('is_bd', $allowedBdFlags)->pluck('id');

            if (Schema::hasColumn($table, 'division_id')) {
                $query->whereIn('division_id', $divIds);
            } elseif (Schema::hasColumn($table, 'employes_id') && Schema::hasTable('employes')) {
                $empIds = DB::table('employes')
                    ->when(Schema::hasColumn('employes', 'deleted_at'), fn($sub) => $sub->whereNull('deleted_at'))
                    ->whereIn('division_id', $divIds)
                    ->pluck('id');
                $query->whereIn('employes_id', $empIds);
            } elseif (Schema::hasColumn($table, 'employe_id') && Schema::hasTable('employes')) {
                $empIds = DB::table('employes')
                    ->when(Schema::hasColumn('employes', 'deleted_at'), fn($sub) => $sub->whereNull('deleted_at'))
                    ->whereIn('division_id', $divIds)
                    ->pluck('id');
                $query->whereIn('employe_id', $empIds);
            }
        }

        return (int) $query->count();
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $allowedBdFlags = $this->allowedBdFlags();
        $isBd = $this->isBdOwner();
        $ownerLabel = $this->resolveOwnerLabel($allowedBdFlags);
        $hasDivIsBd = Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd');

        $timezone = $user?->employe?->cabang?->timezone ?? config('app.timezone');
        $nowTz = Carbon::now($timezone);
        $tanggal = $nowTz->translatedFormat('d M Y');
        $jam = $nowTz->translatedFormat('H:i:s');
        $serverTimeIso = $nowTz->toIso8601String();

        $divisionId = (string) $request->get('division_id', '');
        [$allUserIds, $allEmployeIds] = $this->resolveScopedUserAndEmployeIds($divisionId, $allowedBdFlags);

        // ============================================
        // 1. KARTU RINGKASAN UTAMA OWNER
        // ============================================
        $karyawanCount = User::whereIn('id_roles', [3, 4])
            ->when(!empty($divisionId), fn($q) => $q->whereHas('employe', fn($sub) => $sub->where('division_id', $divisionId)))
            ->when(
                empty($divisionId) && $hasDivIsBd,
                fn($q) => $q->whereHas('employe.division', fn($sub) => $sub->whereIn('is_bd', $allowedBdFlags))
            )
            ->count();

        $hadirHariIni = empty($allUserIds) ? 0 : AbsensiHarian::approvedAttendance()->whereDate('tanggal', today($timezone))
            ->where(function ($q) use ($allUserIds) {
                $q->whereIn('user_id', $allUserIds)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $allUserIds));
            })->count();

        $terlambatHariIni = empty($allUserIds) ? 0 : AbsensiHarian::approvedAttendance()->whereDate('tanggal', today($timezone))
            ->where('is_terlambat', true)
            ->where(function ($q) use ($allUserIds) {
                $q->whereIn('user_id', $allUserIds)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $allUserIds));
            })->count();

        $pendingTimeOff = $this->countPendingFromTable('time_off_requests', $allowedBdFlags)
            + $this->countPendingFromTable('time_offs', $allowedBdFlags)
            + $this->countPendingFromTable('leave_requests', $allowedBdFlags);

        $pendingOvertime = $this->countPendingFromTable('overtime_requests', $allowedBdFlags)
            + $this->countPendingFromTable('overtimes', $allowedBdFlags);

        $pendingFinance = $this->countPendingFromTable('reimbursements', $allowedBdFlags)
            + $this->countPendingFromTable('kasbons', $allowedBdFlags);

        $totalPendingApproval = $pendingTimeOff + $pendingOvertime + $pendingFinance;

        $stats = [
            (object) [
                'label' => 'Menunggu ACC Owner',
                'value' => $totalPendingApproval . ' Pengajuan',
                'description' => 'Time Off & Lembur: ' . ($pendingTimeOff + $pendingOvertime) . " · Rembes & Kasbon: {$pendingFinance}",
                'icon' => 'bell-alert',
                'color' => 'warning',
            ],
            (object) [
                'label' => 'Personel Aktif',
                'value' => $karyawanCount . ' Orang',
                'description' => "Karyawan & Atasan · Scope {$ownerLabel}",
                'icon' => 'users',
                'color' => 'success',
            ],
            (object) [
                'label' => 'Hadir Hari Ini',
                'value' => $hadirHariIni . ' Orang',
                'description' => "Dari {$karyawanCount} personel pada {$tanggal}",
                'icon' => 'check-circle',
                'color' => 'primary',
            ],
            (object) [
                'label' => 'Terlambat Hari Ini',
                'value' => $terlambatHariIni . ' Orang',
                'description' => 'Masuk melewati batas jadwal shift',
                'icon' => 'clock',
                'color' => 'danger',
            ],
        ];

        // ============================================
        // 2. TABEL ABSENSI HARIAN (ATASAN / MANAGER)
        // ============================================
        $atasanTableUserIds = User::where('id_roles', 3)
            ->when(!empty($divisionId), fn($q) => $q->whereHas('employe', fn($sub) => $sub->where('division_id', $divisionId)))
            ->when(
                empty($divisionId) && $hasDivIsBd,
                fn($q) => $q->whereHas('employe.division', fn($sub) => $sub->whereIn('is_bd', $allowedBdFlags))
            )
            ->pluck('id')
            ->toArray();

        $query = AbsensiHarian::with([
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'absenKeluar.user.employe.division',
            'absenKeluar.user.employe.cabang',
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
            'updatedBy',
        ])->where(function ($q) {
            $q->whereNotNull('id_attendance_in')
                ->orWhereNotNull('id_attendance_out')
                ->orWhereHas('absenMasuk', fn($sub) => $sub->whereNotNull('time_attendance'))
                ->orWhereHas('absenKeluar', fn($sub) => $sub->whereNotNull('time_attendance'));
        });

        if (!empty($atasanTableUserIds)) {
            $query->where(function ($q) use ($atasanTableUserIds) {
                $q->whereIn('user_id', $atasanTableUserIds)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $atasanTableUserIds))
                    ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $atasanTableUserIds));
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        $from = $request->input('from');
        $to = $request->input('to');

        if ($from && $to) {
            $query->whereBetween('created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ]);
        } elseif ($from) {
            $query->whereDate('created_at', '>=', Carbon::parse($from)->startOfDay());
        } elseif ($to) {
            $query->whereDate('created_at', '<=', Carbon::parse($to)->endOfDay());
        } else {
            if (!$request->filled('search')) {
                $query->whereDate('created_at', today($timezone));
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('absenMasuk.user', function ($q2) use ($search) {
                    $q2->where('nip', 'LIKE', "%{$search}%")
                        ->orWhere('name', 'LIKE', "%{$search}%");
                })->orWhereHas('absenKeluar.user', function ($q2) use ($search) {
                    $q2->where('nip', 'LIKE', "%{$search}%")
                        ->orWhere('name', 'LIKE', "%{$search}%");
                })->orWhereHas('user', function ($q2) use ($search) {
                    $q2->where('nip', 'LIKE', "%{$search}%")
                        ->orWhere('name', 'LIKE', "%{$search}%");
                });
            });
        }

        $absensis = $query->orderBy('created_at', 'desc')
            ->paginate(10)
            ->through(function ($item) {
                $recUser = $item->absenMasuk?->user ?? $item->absenKeluar?->user ?? $item->user;
                $recTz = $recUser?->employe?->cabang?->timezone ?? config('app.timezone');
                $hasShift = (bool) $recUser?->employe?->shift;

                $item->user = $recUser;
                $item->nip = $recUser?->nip ?? '-';
                $item->nama_karyawan = $recUser?->name ?? '-';
                $item->jabatan = $recUser?->employe?->position ?? '-';
                $item->cabang_name = $recUser?->employe?->cabang?->name ?? '-';
                $item->divisi_name = $recUser?->employe?->division?->name ?? '-';
                $item->shift_name = $recUser?->employe?->shift?->nama_shift ?? '-';

                $item->tanggal_absen = Carbon::parse($item->created_at)->translatedFormat('d M Y');

                $item->waktu_masuk = $item->absenMasuk?->time_attendance
                    ? Carbon::parse($item->absenMasuk->time_attendance)->timezone($recTz)->format('H:i:s')
                    : 'Belum absen masuk';
                $item->ket_masuk = $item->absenMasuk?->desc ?? '-';

                $item->waktu_keluar = $item->absenKeluar?->time_attendance
                    ? Carbon::parse($item->absenKeluar->time_attendance)->timezone($recTz)->format('H:i:s')
                    : 'Belum absen keluar';
                $item->ket_keluar = $item->absenKeluar?->desc ?? '-';

                $item->durasi_kerja = $item->absenMasuk
                    ? ($item->absenKeluar?->time_attendance
                        ? $item->work_time
                        : 'Belum selesai')
                    : 'Belum absen masuk';

                $item->is_terlambat = $hasShift ? (bool) $item->is_terlambat : false;
                $item->menit_terlambat = $hasShift ? (int) ($item->menit_terlambat ?? 0) : 0;
                $item->teks_terlambat = $item->is_terlambat
                    ? 'TERLAMBAT (' . $this->formatLateDuration($item->menit_terlambat) . ')'
                    : '';

                $earlyReturnData = $this->getEarlyReturnData($item, $recUser, $recTz);
                $item->is_pulang_cepat = $earlyReturnData['is_pulang_cepat'];
                $item->menit_pulang_cepat = $earlyReturnData['menit_pulang_cepat'];
                $item->teks_pulang_cepat = $earlyReturnData['teks'];

                return $item;
            });

        $absensis->setCollection(
            $absensis->getCollection()->filter(function ($item) {
                $hasUser = !empty($item->user) || ($item->nama_karyawan !== '-' && trim((string) $item->nama_karyawan) !== '');
                $hasAttendanceTime = $item->waktu_masuk !== 'Belum absen masuk' || $item->waktu_keluar !== 'Belum absen keluar';
                return $hasUser && $hasAttendanceTime;
            })->values()
        );

        // ============================================
        // 3. DATA CHART INTERAKTIF & ANALITIK LENGKAP
        // ============================================
        $filterType = (string) $request->get('filter', 'attendance');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        if (!$startDate || !$endDate) {
            $startDate = Carbon::now($timezone)->subDays(6)->format('Y-m-d');
            $endDate = Carbon::now($timezone)->format('Y-m-d');
        }

        $chartDataResult = $this->getComprehensiveAnalytics(
            $allUserIds,
            $allEmployeIds,
            $filterType,
            $startDate,
            $endDate,
            $divisionId,
            $timezone,
            $allowedBdFlags
        );

        $divisions = Division::when(
            empty($divisionId) && $hasDivIsBd,
            fn($q) => $q->whereIn('is_bd', $allowedBdFlags)
        )->orderBy('name')->get(['id', 'name']);

        // ============================================
        // 4. TOP PERFORMERS (DISESUAIKAN RENTANG TANGGAL)
        // ============================================
        $rangeStart = Carbon::parse($startDate)->startOfDay();
        $rangeEnd = Carbon::parse($endDate)->endOfDay();
        if ($rangeStart->greaterThan($rangeEnd)) {
            [$rangeStart, $rangeEnd] = [$rangeEnd, $rangeStart];
        }

        $topIzin = $this->getTopApprovedTimeOff(
            $allEmployeIds,
            $rangeStart->toDateString(),
            $rangeEnd->toDateString()
        );

        $topLembur = $this->getTopApprovedOvertime(
            $allEmployeIds,
            $rangeStart->toDateString(),
            $rangeEnd->toDateString()
        );

        $data = compact(
            'stats',
            'absensis',
            'from',
            'to',
            'tanggal',
            'jam',
            'serverTimeIso',
            'timezone',
            'chartDataResult',
            'filterType',
            'startDate',
            'endDate',
            'divisions',
            'topIzin',
            'topLembur',
            'ownerLabel',
            'isBd',
            'allowedBdFlags',
            'totalPendingApproval',
            'pendingTimeOff',
            'pendingOvertime',
            'pendingFinance'
        );

        if (View::exists('management.dashboard')) {
            return view('management.dashboard', $data);
        }

        return view('placeholder', $data);
    }

    /**
     * @param int[] $allowedBdFlags
     */
    private function getComprehensiveAnalytics(
        array $userIds,
        array $employeIds,
        string $filterType,
        string $startDate,
        string $endDate,
        ?string $divisionId = null,
        ?string $defaultTimezone = null,
        array $allowedBdFlags = [0]
    ): array {
        $tz = $defaultTimezone ?? config('app.timezone');
        $hasDivIsBd = Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd');
        $flags = empty($allowedBdFlags) ? [0] : $allowedBdFlags;

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        $validUserIds = array_values(array_filter($userIds, fn($id) => (int) $id !== 0));
        $totalActiveUsers = count($validUserIds);

        $allAttendanceInRange = empty($validUserIds) ? collect() : AbsensiHarian::approvedAttendance()->with([
            'absenKeluar',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
        ])
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->where(function ($q) use ($validUserIds) {
                $q->whereIn('user_id', $validUserIds)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $validUserIds))
                    ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $validUserIds));
            })
            ->get();

        $hadirByDate = [];
        $lateByDate = [];
        $earlyByDate = [];
        $earlyByUserId = [];
        $earlyByDivisionId = [];
        $earlyByCabangId = [];

        foreach ($allAttendanceInRange as $rec) {
            $u = $rec->absenMasuk?->user ?? $rec->absenKeluar?->user ?? $rec->user;
            $emp = $u?->employe;
            $empTz = $emp?->cabang?->timezone ?? $tz;

            $dateKey = $rec->tanggal instanceof Carbon
                ? $rec->tanggal->format('Y-m-d')
                : Carbon::parse($rec->tanggal)->format('Y-m-d');

            $hadirByDate[$dateKey] = ($hadirByDate[$dateKey] ?? 0) + 1;

            if ((bool) $rec->is_terlambat) {
                $lateByDate[$dateKey] = ($lateByDate[$dateKey] ?? 0) + 1;
            }

            $early = $this->getEarlyReturnData($rec, $u, $empTz);
            if ($early['is_pulang_cepat']) {
                $earlyByDate[$dateKey] = ($earlyByDate[$dateKey] ?? 0) + 1;

                if ($u?->id) {
                    $earlyByUserId[$u->id] = ($earlyByUserId[$u->id] ?? 0) + 1;
                }
                if ($emp?->division_id) {
                    $earlyByDivisionId[$emp->division_id] = ($earlyByDivisionId[$emp->division_id] ?? 0) + 1;
                }
                if ($emp?->cabang_id) {
                    $earlyByCabangId[$emp->cabang_id] = ($earlyByCabangId[$emp->cabang_id] ?? 0) + 1;
                }
            }
        }

        $approvedTimeOffRows = empty($employeIds)
            ? collect()
            : $this->applyApprovedDateRangeFilter(
                TimeOffRequest::whereIn('employes_id', $employeIds),
                'time_off_requests',
                $start->toDateString(),
                $end->toDateString()
            )->get();

        $izinByDate = [];
        foreach ($approvedTimeOffRows as $row) {
            $approvedStamp = $row->approved_at ?? $row->updated_at;
            if ($approvedStamp) {
                $dKey = Carbon::parse($approvedStamp)->timezone($tz)->format('Y-m-d');
                $izinByDate[$dKey] = ($izinByDate[$dKey] ?? 0) + 1;
            }
        }

        $approvedOvertimeRows = empty($employeIds)
            ? collect()
            : $this->applyApprovedDateRangeFilter(
                OvertimeRequest::whereIn('employes_id', $employeIds),
                'overtime_requests',
                $start->toDateString(),
                $end->toDateString()
            )->get();

        $lemburByDate = [];
        foreach ($approvedOvertimeRows as $row) {
            $approvedStamp = $row->approved_at ?? $row->updated_at;
            if ($approvedStamp) {
                $dKey = Carbon::parse($approvedStamp)->timezone($tz)->format('Y-m-d');
                $lemburByDate[$dKey] = ($lemburByDate[$dKey] ?? 0) + 1;
            }
        }

        $results = [];
        $current = $start->copy();

        while ($current->lte($end)) {
            $dateFormatted = $current->format('Y-m-d');
            $dayName = $current->locale('id')->isoFormat('dddd');
            $label = $dayName . ', ' . $current->format('j') . ' ' . $current->locale('id')->isoFormat('MMM');

            $hadir = (int) ($hadirByDate[$dateFormatted] ?? 0);
            $terlambat = (int) ($lateByDate[$dateFormatted] ?? 0);
            $pulangCepat = (int) ($earlyByDate[$dateFormatted] ?? 0);
            $izin = (int) ($izinByDate[$dateFormatted] ?? 0);
            $lembur = (int) ($lemburByDate[$dateFormatted] ?? 0);

            $tepatWaktu = max(0, $hadir - $terlambat);
            $tidakHadir = max(0, $totalActiveUsers - $hadir - $izin);

            $primaryValue = match ($filterType) {
                'terlambat' => $terlambat,
                'pulang_cepat' => $pulangCepat,
                'izin' => $izin,
                'lembur' => $lembur,
                default => $hadir,
            };

            $results[] = [
                'label' => $label,
                'value' => (int) $primaryValue,
                'total' => $totalActiveUsers,
                'hadir' => $hadir,
                'tepat_waktu' => (int) $tepatWaktu,
                'terlambat' => $terlambat,
                'pulang_cepat' => $pulangCepat,
                'izin' => $izin,
                'lembur' => $lembur,
                'tidak_hadir' => (int) $tidakHadir,
                'sort_date' => $dateFormatted,
            ];

            $current->addDay();
        }

        usort($results, fn($a, $b) => strcmp($a['sort_date'], $b['sort_date']));

        $atasanMap = $this->getAtasanMapByDivision();

        $lateRecords = $allAttendanceInRange
            ->filter(fn($rec) => (bool) $rec->is_terlambat)
            ->sortByDesc('tanggal')
            ->values();

        $lateDetails = $lateRecords->map(function ($rec) use ($tz, $atasanMap) {
            $u = $rec->absenMasuk?->user ?? $rec->absenKeluar?->user ?? $rec->user;
            $emp = $u?->employe;
            $empTz = $emp?->cabang?->timezone ?? $tz;
            $divId = $emp?->division_id;
            $atasanName = $divId && isset($atasanMap[$divId]) ? $atasanMap[$divId] : '-';

            $jamMasuk = $rec->absenMasuk?->time_attendance
                ? Carbon::parse($rec->absenMasuk->time_attendance)->timezone($empTz)->format('H:i:s')
                : '-';

            return [
                'user_id' => $u?->id,
                'name' => $u?->name ?? 'Karyawan',
                'nip' => $u?->nip ?? '-',
                'division' => $emp?->division?->name ?? '-',
                'atasan' => $atasanName,
                'branch' => $emp?->cabang?->name ?? '-',
                'date' => Carbon::parse($rec->tanggal)->translatedFormat('d M Y'),
                'time_in' => $jamMasuk,
                'late_minutes' => (int) ($rec->menit_terlambat ?? 0),
            ];
        })->values();

        $topLate = $lateDetails
            ->groupBy(fn($item) => ($item['nip'] ?? '') . '|' . ($item['name'] ?? ''))
            ->map(function ($items) use ($earlyByUserId) {
                $first = $items->first();
                $uid = $first['user_id'] ?? null;
                return [
                    'name' => $first['name'],
                    'nip' => $first['nip'],
                    'division' => $first['division'],
                    'atasan' => $first['atasan'] ?? '-',
                    'branch' => $first['branch'],
                    'total' => $items->count(),
                    'total_minutes' => $items->sum('late_minutes'),
                    'early_count' => $uid ? (int) ($earlyByUserId[$uid] ?? 0) : 0,
                ];
            })
            ->sortByDesc('total')
            ->take(10)
            ->values();

        $topIzinRange = $this->getTopApprovedTimeOff($employeIds, $start->toDateString(), $end->toDateString())
            ->map(fn($row) => [
                'employes_id' => $row->employes_id,
                'name' => $row->employes?->user?->name ?? $row->employes?->name ?? 'Karyawan',
                'division' => $row->employes?->division?->name ?? '-',
                'total' => (int) $row->total,
            ])
            ->values()
            ->toArray();

        $topLemburRange = $this->getTopApprovedOvertime($employeIds, $start->toDateString(), $end->toDateString())
            ->map(fn($row) => [
                'employes_id' => $row->employes_id,
                'name' => $row->employes?->user?->name ?? $row->employes?->name ?? 'Karyawan',
                'division' => $row->employes?->division?->name ?? '-',
                'total' => (int) $row->total,
            ])
            ->values()
            ->toArray();

        $divisionQuery = Division::orderBy('name');
        if (!empty($divisionId)) {
            $divisionQuery->where('id', $divisionId);
        } elseif ($hasDivIsBd) {
            $divisionQuery->whereIn('is_bd', $flags);
        }
        $divisionList = $divisionQuery->get();

        $divisionBreakdown = [];
        foreach ($divisionList as $div) {
            $divUserIds = User::whereIn('id_roles', [3, 4])
                ->whereHas('employe', fn($q) => $q->where('division_id', $div->id))
                ->pluck('id')
                ->toArray();

            $divEmployeIds = Employe::where('division_id', $div->id)
                ->whereIn('id', function ($q) use ($divUserIds) {
                    $q->select('id_employes')->from('users')->whereIn('id', $divUserIds);
                })
                ->pluck('id')
                ->toArray();

            $divHadir = empty($divUserIds) ? 0 : AbsensiHarian::approvedAttendance()->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where(function ($q) use ($divUserIds) {
                    $q->whereIn('user_id', $divUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $divUserIds));
                })
                ->count();

            $divTerlambat = empty($divUserIds) ? 0 : AbsensiHarian::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where('is_terlambat', true)
                ->where(function ($q) use ($divUserIds) {
                    $q->whereIn('user_id', $divUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $divUserIds));
                })
                ->count();

            $divPulangCepat = (int) ($earlyByDivisionId[$div->id] ?? 0);

            $divIzin = empty($divEmployeIds) ? 0 : $this->applyApprovedDateRangeFilter(
                TimeOffRequest::whereIn('employes_id', $divEmployeIds),
                'time_off_requests',
                $start->toDateString(),
                $end->toDateString()
            )->count();

            $divLembur = empty($divEmployeIds) ? 0 : $this->applyApprovedDateRangeFilter(
                OvertimeRequest::whereIn('employes_id', $divEmployeIds),
                'overtime_requests',
                $start->toDateString(),
                $end->toDateString()
            )->count();

            $divisionBreakdown[] = [
                'division_id' => $div->id,
                'name' => $div->name,
                'hadir' => (int) $divHadir,
                'terlambat' => (int) $divTerlambat,
                'pulang_cepat' => $divPulangCepat,
                'izin' => (int) $divIzin,
                'lembur' => (int) $divLembur,
            ];
        }

        usort($divisionBreakdown, function ($a, $b) use ($filterType) {
            $key = match ($filterType) {
                'terlambat' => 'terlambat',
                'pulang_cepat' => 'pulang_cepat',
                'izin' => 'izin',
                'lembur' => 'lembur',
                default => 'hadir',
            };
            return ($b[$key] ?? 0) <=> ($a[$key] ?? 0);
        });

        $cabangs = Cabang::orderBy('name')->get();
        $branchLabels = [];
        $branchAttendance = [];
        $branchLate = [];
        $branchEarly = [];
        $branchTotals = [];

        foreach ($cabangs as $cabang) {
            $branchUserQuery = User::whereIn('id_roles', [3, 4])
                ->where('cabang_id', $cabang->id);

            if (!empty($divisionId)) {
                $branchUserQuery->whereHas('employe', function ($q) use ($divisionId) {
                    $q->where('division_id', $divisionId);
                });
            } elseif ($hasDivIsBd) {
                $branchUserQuery->whereHas('employe.division', function ($q) use ($flags) {
                    $q->whereIn('is_bd', $flags);
                });
            }

            $branchUserIds = $branchUserQuery->pluck('id')->toArray();

            $hadirCabang = empty($branchUserIds) ? 0 : AbsensiHarian::approvedAttendance()->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where(function ($q) use ($branchUserIds) {
                    $q->whereIn('user_id', $branchUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $branchUserIds));
                })
                ->count();

            $terlambatCabang = empty($branchUserIds) ? 0 : AbsensiHarian::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where('is_terlambat', true)
                ->where(function ($q) use ($branchUserIds) {
                    $q->whereIn('user_id', $branchUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $branchUserIds));
                })
                ->count();

            $pulangCepatCabang = (int) ($earlyByCabangId[$cabang->id] ?? 0);

            $branchLabels[] = $cabang->name;
            $branchAttendance[] = (int) $hadirCabang;
            $branchLate[] = (int) $terlambatCabang;
            $branchEarly[] = $pulangCepatCabang;
            $branchTotals[] = count($branchUserIds);
        }

        $sumTepatWaktu = array_sum(array_column($results, 'tepat_waktu'));
        $sumTerlambat = array_sum(array_column($results, 'terlambat'));
        $sumPulangCepat = array_sum(array_column($results, 'pulang_cepat'));
        $sumIzin = array_sum(array_column($results, 'izin'));
        $sumLembur = array_sum(array_column($results, 'lembur'));
        $sumTidakHadir = array_sum(array_column($results, 'tidak_hadir'));
        $sumHadir = array_sum(array_column($results, 'hadir'));

        $dayCount = max(1, count($results));
        $avgHadir = round($sumHadir / $dayCount, 1);
        $attendanceRate = ($totalActiveUsers * $dayCount) > 0
            ? round(($sumHadir / ($totalActiveUsers * $dayCount)) * 100, 1)
            : 0;
        $onTimeRate = $sumHadir > 0
            ? round(($sumTepatWaktu / $sumHadir) * 100, 1)
            : 0;

        $peakDayLabel = '-';
        $peakDayVal = 0;
        foreach ($results as $r) {
            if ($r['value'] >= $peakDayVal) {
                $peakDayVal = $r['value'];
                $peakDayLabel = $r['label'];
            }
        }

        $topBranchLabel = '-';
        $topBranchVal = 0;
        foreach ($branchLabels as $idx => $bName) {
            if (($branchAttendance[$idx] ?? 0) >= $topBranchVal) {
                $topBranchVal = $branchAttendance[$idx] ?? 0;
                $topBranchLabel = $bName;
            }
        }

        $metricKey = match ($filterType) {
            'terlambat' => 'terlambat',
            'pulang_cepat' => 'pulang_cepat',
            'izin' => 'izin',
            'lembur' => 'lembur',
            default => 'hadir',
        };
        $topDivisionLabel = '-';
        $topDivisionVal = 0;
        foreach ($divisionBreakdown as $dRow) {
            $val = (int) ($dRow[$metricKey] ?? 0);
            if ($val > $topDivisionVal) {
                $topDivisionVal = $val;
                $topDivisionLabel = $dRow['name'];
            }
        }

        return [
            'labels' => array_column($results, 'label'),
            'data' => array_column($results, 'value'),
            'totals' => array_column($results, 'total'),
            'hadirs' => array_column($results, 'hadir'),
            'tepat_waktus' => array_column($results, 'tepat_waktu'),
            'terlambats' => array_column($results, 'terlambat'),
            'pulang_cepats' => array_column($results, 'pulang_cepat'),
            'izins' => array_column($results, 'izin'),
            'lemburs' => array_column($results, 'lembur'),
            'tidak_hadirs' => array_column($results, 'tidak_hadir'),
            'top_late' => $topLate->toArray(),
            'top_izin' => $topIzinRange,
            'top_lembur' => $topLemburRange,
            'divisions_breakdown' => $divisionBreakdown,
            'composition' => [
                'tepat_waktu' => $sumTepatWaktu,
                'terlambat' => $sumTerlambat,
                'pulang_cepat' => $sumPulangCepat,
                'izin' => $sumIzin,
                'tidak_hadir' => $sumTidakHadir,
            ],
            'branches' => [
                'labels' => $branchLabels,
                'hadir' => $branchAttendance,
                'terlambat' => $branchLate,
                'pulang_cepat' => $branchEarly,
                'totals' => $branchTotals,
            ],
            'summary' => [
                'total_active_users' => $totalActiveUsers,
                'day_count' => $dayCount,
                'sum_hadir' => $sumHadir,
                'sum_tepat_waktu' => $sumTepatWaktu,
                'sum_terlambat' => $sumTerlambat,
                'sum_pulang_cepat' => $sumPulangCepat,
                'sum_izin' => $sumIzin,
                'sum_lembur' => $sumLembur,
                'avg_hadir' => $avgHadir,
                'attendance_rate' => $attendanceRate,
                'on_time_rate' => $onTimeRate,
                'peak_day_label' => $peakDayLabel,
                'peak_day_value' => $peakDayVal,
                'top_branch_label' => $topBranchLabel,
                'top_branch_value' => $topBranchVal,
                'top_division_label' => $topDivisionLabel,
                'top_division_value' => $topDivisionVal,
            ],
        ];
    }

    public function getChartData(Request $request)
    {
        $user = Auth::user();
        $allowedBdFlags = $this->allowedBdFlags();
        $isBd = $this->isBdOwner();
        $timezone = $user?->employe?->cabang?->timezone ?? config('app.timezone');

        $divisionId = (string) $request->get('division_id', '');
        [$allUserIds, $allEmployeIds] = $this->resolveScopedUserAndEmployeIds($divisionId, $allowedBdFlags);

        $filterType = (string) $request->get('filter', 'attendance');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        if (!$startDate || !$endDate) {
            $startDate = Carbon::now($timezone)->subDays(6)->format('Y-m-d');
            $endDate = Carbon::now($timezone)->format('Y-m-d');
        }

        $chartDataResult = $this->getComprehensiveAnalytics(
            $allUserIds,
            $allEmployeIds,
            $filterType,
            $startDate,
            $endDate,
            $divisionId,
            $timezone,
            $allowedBdFlags
        );

        $maxValue = !empty($chartDataResult['data']) ? max($chartDataResult['data']) : 10;
        $maxValue = $maxValue > 0 ? $maxValue : 10;

        return response()->json(array_merge($chartDataResult, [
            'success' => true,
            'maxValue' => $maxValue,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'division_id' => $divisionId,
            'filter' => $filterType,
            'is_bd' => $isBd,
        ]));
    }

    public function laporanAbsensi(Request $request)
    {
        $allowedBdFlags = $this->allowedBdFlags();
        $hasDivIsBd = Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd');
        [$allUserIds] = $this->resolveScopedUserAndEmployeIds(null, $allowedBdFlags);

        $tanggal = $request->input('tanggal');
        $cabangId = $request->input('cabang_id');

        $query = AbsensiHarian::with(['cabang', 'absenMasuk', 'absenKeluar'])
            ->when(
                $hasDivIsBd,
                fn($q) => $q->where(function ($sub) use ($allUserIds) {
                    if (empty($allUserIds)) {
                        $sub->whereRaw('1 = 0');
                    } else {
                        $sub->whereIn('user_id', $allUserIds)
                            ->orWhereHas('absenMasuk', fn($m) => $m->whereIn('user_id', $allUserIds))
                            ->orWhereHas('absenKeluar', fn($k) => $k->whereIn('user_id', $allUserIds));
                    }
                })
            )
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
        }

        if ($cabangId) {
            $query->where('branch_id', $cabangId);
        }

        $attendances = $query->paginate(20)->withQueryString();
        $cabangs = Cabang::orderBy('name')->get();

        if (View::exists('management.laporan.rekap-absensi')) {
            return view('management.laporan.rekap-absensi', compact('attendances', 'cabangs', 'tanggal', 'cabangId'));
        }

        return view('placeholder', compact('attendances', 'cabangs'));
    }
}

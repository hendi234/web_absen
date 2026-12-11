<?php

namespace App\Http\Controllers\Admin;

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

class DashboardController extends Controller
{
    /**
     * Helper: Konversi string H:i:s menjadi total detik
     */
    protected function timeToSeconds($timeStr)
    {
        if (!$timeStr) {
            return 0;
        }
        if (str_contains($timeStr, ' ')) {
            $timeStr = date('H:i:s', strtotime($timeStr));
        }
        [$h, $m, $s] = explode(':', $timeStr);
        return ((int) $h * 3600) + ((int) $m * 60) + (int) $s;
    }

    /**
     * Helper: Format durasi keterlambatan (menit -> "7 Jam 38 Menit" / "45 Menit")
     */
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

    /**
     * Helper: Format selisih pulang cepat ("7j 23m" / "45m")
     */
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

    /**
     * Helper: Query absensi harian yang benar-benar memiliki absen masuk/keluar
     */
    protected function applyRealAttendanceWhere($query)
    {
        return $query->approvedAttendance()->where(function ($q) {
            $q->whereNotNull('id_attendance_in')
                ->orWhereNotNull('id_attendance_out')
                ->orWhereHas('absenMasuk', fn($sub) => $sub->whereNotNull('time_attendance'))
                ->orWhereHas('absenKeluar', fn($sub) => $sub->whereNotNull('time_attendance'));
        });
    }

    /**
     * Menghitung Pulang Cepat untuk record absensi harian & user tertentu
     */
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
     * Hitung jumlah record pulang cepat untuk daftar user IDs pada rentang tanggal
     */
    protected function countEarlyReturnRecords(array $userIds, string $startDate, string $endDate, string $defaultTimezone): int
    {
        if (empty($userIds)) {
            return 0;
        }

        $records = AbsensiHarian::with([
            'absenKeluar',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
        ])
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereHas('absenKeluar', fn($q) => $q->whereNotNull('time_attendance'))
            ->where(function ($q) use ($userIds) {
                $q->whereIn('user_id', $userIds)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $userIds))
                    ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $userIds));
            })
            ->get();

        $count = 0;
        foreach ($records as $rec) {
            $u = $rec->absenMasuk?->user ?? $rec->absenKeluar?->user ?? $rec->user;
            $empTz = $u?->employe?->cabang?->timezone ?? $defaultTimezone;
            $early = $this->getEarlyReturnData($rec, $u, $empTz);
            if ($early['is_pulang_cepat']) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Helper: Ambil daftar user ID & employe ID (karyawan & atasan, bisa difilter per divisi)
     */
    protected function resolveScopedUserAndEmployeIds(?string $divisionId = null): array
    {
        $userQuery = User::whereIn('id_roles', [3, 4]);

        if (!empty($divisionId)) {
            $userQuery->whereHas('employe', function ($q) use ($divisionId) {
                $q->where('division_id', $divisionId);
            });
        }

        $userIds = $userQuery->pluck('id')->toArray();

        $employeQuery = Employe::whereIn('id', function ($q) use ($userIds) {
            $q->select('id_employes')->from('users')->whereIn('id', $userIds);
        });

        if (!empty($divisionId)) {
            $employeQuery->where('division_id', $divisionId);
        }

        $employeIds = $employeQuery->pluck('id')->toArray();

        return [$userIds, $employeIds];
    }

    /**
     * Helper: Map nama atasan (role 3 / kepala divisi) berdasarkan division_id
     */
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
        if (empty($employeIds)) {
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
        if (empty($employeIds)) {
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

    public function index(Request $request)
    {
        $user = Auth::user();
        $timezone = $user->employe?->cabang?->timezone ?? config('app.timezone');
        $nowTz = Carbon::now($timezone);
        $tanggal = $nowTz->translatedFormat('d M Y');
        $jam = $nowTz->translatedFormat('H:i:s');
        $serverTimeIso = $nowTz->toIso8601String();

        // ============================================
        // 1. STATISTIK OVERVIEW
        // ============================================
        $stats = [];
        if (in_array((int) $user->id_roles, [1, 2], true)) {
            $karyawan = User::where('id_roles', 4)->count();
            $absensiHarian = AbsensiHarian::approvedAttendance()->count();
            $kepalaDivisi = User::where('id_roles', 3)->count();

            $terlambatHariIni = AbsensiHarian::approvedAttendance()
                ->whereDate('tanggal', $nowTz->toDateString())
                ->where('is_terlambat', true)
                ->count();
            $karyawanLapangan = Employe::whereHas('division', function ($q) {
                $q->where('is_lapangan', true);
            })->count();

            $stats[] = (object) [
                'label' => 'Jumlah Karyawan',
                'value' => $karyawan . ' Karyawan',
                'description' => 'Total Data karyawan',
                'icon' => 'users',
                'color' => 'success',
                'chart' => [5, 10, 15, 20, $karyawan, 10, 5],
            ];

            $stats[] = (object) [
                'label' => 'Rekap Absensi Harian',
                'value' => $absensiHarian . ' Data',
                'description' => 'Total rekap absensi harian',
                'icon' => 'calendar-days',
                'color' => 'success',
                'chart' => [3, 4, 6, 5, $absensiHarian, 7, 6],
            ];

            $stats[] = (object) [
                'label' => 'Jumlah Atasan',
                'value' => $kepalaDivisi . ' Orang',
                'description' => 'Total Kepala Divisi / Manager',
                'icon' => 'users-cog',
                'color' => 'primary',
                'chart' => [2, 3, 4, 3, $kepalaDivisi, 4, 3],
            ];

            $stats[] = (object) [
                'label' => 'Terlambat Hari Ini',
                'value' => $terlambatHariIni . ' Karyawan',
                'description' => 'Karyawan yang masuk melewati batas shift',
                'icon' => 'clock',
                'color' => 'danger',
                'chart' => [1, 2, 3, 2, $terlambatHariIni, 4, 2],
            ];

            $stats[] = (object) [
                'label' => 'Karyawan Lapangan',
                'value' => $karyawanLapangan . ' Karyawan',
                'description' => 'Karyawan divisi lapangan (bebas jam)',
                'icon' => 'building-office',
                'color' => 'info',
                'chart' => [5, 5, 6, 6, $karyawanLapangan, 7, 7],
            ];

            $colors = ['primary', 'success', 'danger', 'warning', 'info'];
            $cabangs = Cabang::all()->sortBy(function ($cabang) {
                return $cabang->name === 'Owner' ? 0 : 1;
            });

            foreach ($cabangs as $cabang) {
                $jumlahUserDiCabang = User::where('cabang_id', $cabang->id)->count();
                $icon = $cabang->name === 'Owner' ? 'business_center' : 'building-office';
                $stats[] = (object) [
                    'label' => $cabang->name,
                    'value' => $jumlahUserDiCabang . ' Karyawan',
                    'description' => $cabang->name === 'Owner'
                        ? 'Data pemilik dan manajemen'
                        : "Jumlah karyawan di cabang {$cabang->name}",
                    'icon' => $icon,
                    'color' => $cabang->name === 'Owner' ? 'primary' : $colors[array_rand($colors)],
                    'chart' => [3, 4, 6, 5, $jumlahUserDiCabang, 7, 6],
                ];
            }
        }

        // ============================================
        // 2. RENTANG TANGGAL & DIVISI FILTER
        // ============================================
        $divisionId = (string) $request->get('division_id', '');
        [$allUserIds, $allEmployeIds] = $this->resolveScopedUserAndEmployeIds($divisionId);

        $filterType = $request->get('filter', 'attendance');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        if (!$startDate || !$endDate) {
            $startDate = Carbon::now($timezone)->subDays(6)->format('Y-m-d');
            $endDate = Carbon::now($timezone)->format('Y-m-d');
        }

        $rangeStart = Carbon::parse($startDate)->startOfDay();
        $rangeEnd = Carbon::parse($endDate)->endOfDay();
        if ($rangeStart->greaterThan($rangeEnd)) {
            [$rangeStart, $rangeEnd] = [$rangeEnd, $rangeStart];
        }

        // ============================================
        // 3. LOG REKAP ABSENSI TERKINI (SESUAI FILTER & TERBARU)
        // ============================================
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
            $this->applyRealAttendanceWhere($q);
        })->where(function ($q) {
            $q->whereHas('user', fn($u) => $u->whereIn('id_roles', [3, 4]))
                ->orWhereHas('absenMasuk.user', fn($u) => $u->whereIn('id_roles', [3, 4]))
                ->orWhereHas('absenKeluar.user', fn($u) => $u->whereIn('id_roles', [3, 4]));
        });

        // Filter Divisi bila dipilih
        if (!empty($divisionId)) {
            $query->where(function ($q) use ($divisionId) {
                $q->whereHas('user.employe', fn($sub) => $sub->where('division_id', $divisionId))
                    ->orWhereHas('absenMasuk.user.employe', fn($sub) => $sub->where('division_id', $divisionId))
                    ->orWhereHas('absenKeluar.user.employe', fn($sub) => $sub->where('division_id', $divisionId));
            });
        }

        // Filter Tanggal: utamakan parameter from/to jika dikirim, jika tidak pakai rentang startDate..endDate filter
        $from = $request->input('from');
        $to = $request->input('to');

        $logFrom = $from ? Carbon::parse($from)->toDateString() : $rangeStart->toDateString();
        $logTo = $to ? Carbon::parse($to)->toDateString() : $rangeEnd->toDateString();
        if ($logFrom > $logTo) {
            [$logFrom, $logTo] = [$logTo, $logFrom];
        }

        $query->whereBetween('tanggal', [$logFrom, $logTo]);

        if ($request->filled('search')) {
            $search = trim($request->search);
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

        $absensis = $query->orderByDesc('tanggal')
            ->orderByDesc('id_attendance_in')
            ->orderByDesc('id_attendance_out')
            ->orderByDesc('id')
            ->paginate(10)
            ->through(function ($item) {
                $absenUser = $item->absenMasuk?->user ?? $item->absenKeluar?->user ?? $item->user;
                $empTz = $absenUser?->employe?->cabang?->timezone ?? config('app.timezone');
                $hasShift = (bool) $absenUser?->employe?->shift;

                $item->user = $absenUser;
                $item->nip = $absenUser?->nip ?? '-';
                $item->nama_karyawan = $absenUser?->name ?? '-';
                $item->jabatan = $absenUser?->employe?->position ?? '-';
                $item->cabang_name = $absenUser?->employe?->cabang?->name ?? '-';
                $item->divisi_name = $absenUser?->employe?->division?->name ?? '-';
                $item->shift_name = $absenUser?->employe?->shift?->nama_shift ?? '-';
                $item->role_label = ((int) ($absenUser?->id_roles ?? 0) === 3) ? 'Atasan' : 'Karyawan';

                $tanggalSource = $item->tanggal ?? $item->created_at;
                $item->tanggal_absen = $tanggalSource
                    ? Carbon::parse($tanggalSource)->timezone($empTz)->translatedFormat('d M Y')
                    : '-';

                $item->waktu_masuk = $item->absenMasuk?->time_attendance
                    ? Carbon::parse($item->absenMasuk->time_attendance)->timezone($empTz)->format('H:i:s')
                    : 'Belum absen masuk';
                $item->ket_masuk = $item->absenMasuk?->desc ?? '-';

                $item->waktu_keluar = $item->absenKeluar?->time_attendance
                    ? Carbon::parse($item->absenKeluar->time_attendance)->timezone($empTz)->format('H:i:s')
                    : 'Belum absen keluar';
                $item->ket_keluar = $item->absenKeluar?->desc ?? '-';

                $item->durasi_kerja = $item->absenMasuk?->time_attendance
                    ? ($item->absenKeluar?->time_attendance
                        ? ($item->work_time ?: 'Selesai')
                        : 'Belum selesai')
                    : 'Belum absen masuk';

                $item->lokasi_masuk = $item->absenMasuk && $item->absenMasuk->latitude && $item->absenMasuk->longitude
                    ? "http://maps.google.com/?q={$item->absenMasuk->latitude},{$item->absenMasuk->longitude}"
                    : null;
                $item->lokasi_keluar = $item->absenKeluar && $item->absenKeluar->latitude && $item->absenKeluar->longitude
                    ? "http://maps.google.com/?q={$item->absenKeluar->latitude},{$item->absenKeluar->longitude}"
                    : null;
                $item->foto_masuk = $item->absenMasuk?->foto ? asset('storage/' . $item->absenMasuk->foto) : null;
                $item->foto_keluar = $item->absenKeluar?->foto ? asset('storage/' . $item->absenKeluar->foto) : null;

                $item->is_terlambat = $hasShift ? (bool) $item->is_terlambat : false;
                $item->menit_terlambat = $hasShift ? (int) ($item->menit_terlambat ?? 0) : 0;
                $item->teks_terlambat = $item->is_terlambat
                    ? 'TERLAMBAT (' . $this->formatLateDuration($item->menit_terlambat) . ')'
                    : '';

                $earlyReturnData = $this->getEarlyReturnData($item, $absenUser, $empTz);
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
        // 4. DATA CHART INTERAKTIF & ANALITIK LENGKAP
        // ============================================
        $chartDataResult = $this->getComprehensiveAnalytics(
            $allUserIds,
            $allEmployeIds,
            $filterType,
            $rangeStart->toDateString(),
            $rangeEnd->toDateString(),
            $divisionId,
            $timezone
        );

        $divisions = Division::orderBy('name')->get(['id', 'name']);

        // ============================================
        // 5. TOP PERFORMERS (MENGIKUTI RENTANG TANGGAL FILTER — HANYA YANG SUDAH DI-ACC)
        // ============================================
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

        return view('admin.dashboard.index', compact(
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
            'topLembur'
        ));
    }

    private function getComprehensiveAnalytics(
        array $userIds,
        array $employeIds,
        string $filterType,
        string $startDate,
        string $endDate,
        ?string $divisionId = null,
        ?string $defaultTimezone = null
    ): array {
        $tz = $defaultTimezone ?? config('app.timezone');
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        $validUserIds = array_values(array_filter($userIds, fn($id) => (int) $id !== 0));
        $totalActiveUsers = count($validUserIds);

        $allAttendanceInRange = empty($validUserIds) ? collect() : AbsensiHarian::with([
            'absenKeluar',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.shift',
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
        ])
            ->where(function ($q) {
                $this->applyRealAttendanceWhere($q);
            })
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->where(function ($q) use ($validUserIds) {
                $q->whereIn('user_id', $validUserIds)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $validUserIds))
                    ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $validUserIds));
            })
            ->get();

        $earlyByDate = [];
        $earlyByUserId = [];
        $earlyByDivisionId = [];
        $earlyByCabangId = [];

        foreach ($allAttendanceInRange as $rec) {
            $u = $rec->absenMasuk?->user ?? $rec->absenKeluar?->user ?? $rec->user;
            $emp = $u?->employe;
            $empTz = $emp?->cabang?->timezone ?? $tz;
            $early = $this->getEarlyReturnData($rec, $u, $empTz);

            if ($early['is_pulang_cepat']) {
                $dateKey = $rec->tanggal instanceof Carbon
                    ? $rec->tanggal->format('Y-m-d')
                    : Carbon::parse($rec->tanggal)->format('Y-m-d');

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

        $results = [];
        $current = $start->copy();

        while ($current->lte($end)) {
            $dateFormatted = $current->format('Y-m-d');
            $dayName = $current->locale('id')->isoFormat('dddd');
            $label = $dayName . ', ' . $current->format('j') . ' ' . $current->locale('id')->isoFormat('MMM');

            $hadir = empty($validUserIds) ? 0 : AbsensiHarian::whereDate('tanggal', $dateFormatted)
                ->where(function ($q) {
                    $this->applyRealAttendanceWhere($q);
                })
                ->where(function ($q) use ($validUserIds) {
                    $q->whereIn('user_id', $validUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $validUserIds))
                        ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $validUserIds));
                })
                ->count();

            $terlambat = empty($validUserIds) ? 0 : AbsensiHarian::whereDate('tanggal', $dateFormatted)
                ->where(function ($q) {
                    $this->applyRealAttendanceWhere($q);
                })
                ->where('is_terlambat', true)
                ->where(function ($q) use ($validUserIds) {
                    $q->whereIn('user_id', $validUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $validUserIds))
                        ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $validUserIds));
                })
                ->count();

            $pulangCepat = (int) ($earlyByDate[$dateFormatted] ?? 0);

            $izin = empty($employeIds) ? 0 : $this->applyApprovedDateFilter(
                TimeOffRequest::whereIn('employes_id', $employeIds),
                'time_off_requests',
                $dateFormatted
            )->count();

            $lembur = empty($employeIds) ? 0 : $this->applyApprovedDateFilter(
                OvertimeRequest::whereIn('employes_id', $employeIds),
                'overtime_requests',
                $dateFormatted
            )->count();

            $tepatWaktu = $hadir > 0 ? max(0, $hadir - $terlambat) : 0;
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
                'hadir' => (int) $hadir,
                'tepat_waktu' => (int) $tepatWaktu,
                'terlambat' => (int) $terlambat,
                'pulang_cepat' => (int) $pulangCepat,
                'izin' => (int) $izin,
                'lembur' => (int) $lembur,
                'tidak_hadir' => (int) $tidakHadir,
                'sort_date' => $dateFormatted,
            ];

            $current->addDay();
        }

        usort($results, fn($a, $b) => strcmp($a['sort_date'], $b['sort_date']));

        $atasanMap = $this->getAtasanMapByDivision();

        $lateRecords = empty($validUserIds) ? collect() : AbsensiHarian::with([
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.cabang',
            'user.employe.division',
            'user.employe.cabang',
        ])
            ->where(function ($q) {
                $this->applyRealAttendanceWhere($q);
            })
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->where('is_terlambat', true)
            ->where(function ($q) use ($validUserIds) {
                $q->whereIn('user_id', $validUserIds)
                    ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $validUserIds))
                    ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $validUserIds));
            })
            ->orderByDesc('tanggal')
            ->get();

        $lateDetails = $lateRecords->map(function ($rec) use ($tz, $atasanMap) {
            $u = $rec->absenMasuk?->user ?? $rec->user;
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

            $divHadir = empty($divUserIds) ? 0 : AbsensiHarian::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where(function ($q) {
                    $this->applyRealAttendanceWhere($q);
                })
                ->where(function ($q) use ($divUserIds) {
                    $q->whereIn('user_id', $divUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $divUserIds))
                        ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $divUserIds));
                })
                ->count();

            $divTerlambat = empty($divUserIds) ? 0 : AbsensiHarian::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where(function ($q) {
                    $this->applyRealAttendanceWhere($q);
                })
                ->where('is_terlambat', true)
                ->where(function ($q) use ($divUserIds) {
                    $q->whereIn('user_id', $divUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $divUserIds))
                        ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $divUserIds));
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
            }

            $branchUserIds = $branchUserQuery->pluck('id')->toArray();

            $hadirCabang = empty($branchUserIds) ? 0 : AbsensiHarian::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where(function ($q) {
                    $this->applyRealAttendanceWhere($q);
                })
                ->where(function ($q) use ($branchUserIds) {
                    $q->whereIn('user_id', $branchUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $branchUserIds))
                        ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $branchUserIds));
                })
                ->count();

            $terlambatCabang = empty($branchUserIds) ? 0 : AbsensiHarian::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where(function ($q) {
                    $this->applyRealAttendanceWhere($q);
                })
                ->where('is_terlambat', true)
                ->where(function ($q) use ($branchUserIds) {
                    $q->whereIn('user_id', $branchUserIds)
                        ->orWhereHas('absenMasuk', fn($sub) => $sub->whereIn('user_id', $branchUserIds))
                        ->orWhereHas('absenKeluar', fn($sub) => $sub->whereIn('user_id', $branchUserIds));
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
        $timezone = $user->employe?->cabang?->timezone ?? config('app.timezone');

        $divisionId = $request->get('division_id', '');
        [$allUserIds, $allEmployeIds] = $this->resolveScopedUserAndEmployeIds($divisionId);

        $filterType = $request->get('filter', 'attendance');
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
            $timezone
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
        ]));
    }
}

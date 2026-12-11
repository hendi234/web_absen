<?php

namespace App\Services;

use App\Imports\FingerSpotAttendanceImport;
use App\Models\AbsenKeluar;
use App\Models\AbsenMasuk;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FingerSpotImportService
{
    public const DEBOUNCE_MINUTES = 5;

    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Baca file Excel (.xlsx/.xls/.csv) menggunakan maatwebsite/excel lalu proses ke AttendanceService.
     */
    public function importFile(UploadedFile|string $file): array
    {
        $import = new FingerSpotAttendanceImport();
        Excel::import($import, $file);

        $rows = [];
        foreach ($import->rows as $index => $row) {
            $arr = is_array($row) ? $row : $row->toArray();
            $arr['_row_number'] = $index + 2; // Baris 1 adalah header
            $rows[] = $arr;
        }

        return $this->importRows($rows);
    }

    /**
     * Proses array baris hasil pembacaan Excel (mendukung Format A: Raw Scan Log & Format B: Rekap Harian).
     */
    public function importRows(array $rows): array
    {
        $summary = [
            'total_rows'        => 0,
            'success_in'        => 0,
            'success_out'       => 0,
            'success_total'     => 0,
            'skipped_duplicate' => 0,
            'skipped_debounce'  => 0,
            'skipped_total'     => 0,
            'failed_count'      => 0,
            'failed_rows'       => [],
        ];

        // Preload index karyawan untuk pencocokan cepat (finger_id & nip)
        $employes = Employe::with(['user', 'division', 'shift', 'cabang'])->get();
        $byFingerId = [];
        $byNip = [];
        $byNipTrimZero = [];

        foreach ($employes as $emp) {
            if (!empty($emp->finger_id)) {
                $norm = $this->normalizeIdentifier($emp->finger_id);
                $byFingerId[$norm] = $emp;
                $unpaddedFinger = ltrim($norm, '0');
                if ($unpaddedFinger !== '') {
                    $byFingerId[$unpaddedFinger] = $emp;
                }
            }
            if (!empty($emp->nip)) {
                $normNip = $this->normalizeIdentifier($emp->nip);
                $byNip[$normNip] = $emp;
                $unpadded = ltrim($normNip, '0');
                if ($unpadded !== '') {
                    $byNipTrimZero[$unpadded] = $emp;
                }
            }
        }

        // Kumpulkan event valid per user_id agar bisa diurutkan kronologis (ASC)
        $eventsByUser = [];
        $userMap = [];

        foreach ($rows as $idx => $rawRow) {
            $rowNum = (int) ($rawRow['_row_number'] ?? ($idx + 2));
            $row = $this->normalizeRowKeys($rawRow);

            // Abaikan baris yang seluruh selnya kosong
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $summary['total_rows']++;

            $pinVal = $this->firstFilled($row, ['pin', 'finger_id', 'id_mesin', 'machine_id', 'user_id_mesin']);
            $nipVal = $this->firstFilled($row, ['nip', 'nik', 'id_karyawan', 'employee_id', 'id']);
            $nameVal = (string) ($this->firstFilled($row, ['nama', 'name', 'nama_karyawan']) ?? '-');
            $displayId = (string) ($pinVal ?? $nipVal ?? '-');

            $employe = $this->matchEmploye($pinVal, $nipVal, $byFingerId, $byNip, $byNipTrimZero);
            if (!$employe) {
                $this->pushFailure($summary, $rowNum, $displayId, $nameVal, 'Karyawan tidak ditemukan berdasarkan Finger ID / NIP.');
                continue;
            }

            /** @var User|null $user */
            $user = $employe->user;
            if (!$user) {
                $this->pushFailure($summary, $rowNum, $displayId, $nameVal, 'Karyawan belum memiliki akun User.');
                continue;
            }
            $user->setRelation('employe', $employe);
            $userMap[$user->id] = $user;

            $timezone = $employe->cabang?->timezone ?? config('app.timezone', 'Asia/Jakarta');

            // Deteksi Format B (Rekap Harian: memiliki kolom jam_masuk / jam_pulang) vs Format A (Raw Scan Log)
            $jamMasukRaw = $this->firstFilled($row, ['jam_masuk', 'scan_masuk', 'masuk', 'check_in', 'clock_in', 'in_time']);
            $jamPulangRaw = $this->firstFilled($row, ['jam_pulang', 'scan_pulang', 'pulang', 'keluar', 'check_out', 'clock_out', 'out_time']);
            $tanggalRaw = $this->firstFilled($row, ['tanggal', 'date', 'tgl', 'work_date']);

            if ($jamMasukRaw !== null || $jamPulangRaw !== null) {
                // FORMAT B: Rekap Harian
                $dateStr = $this->parseDateString($tanggalRaw);
                if (!$dateStr) {
                    $this->pushFailure($summary, $rowNum, $displayId, $nameVal, 'Format tanggal tidak valid.');
                    continue;
                }

                $inTime = null;
                if ($jamMasukRaw !== null) {
                    $inTime = $this->combineDateAndTime($dateStr, $jamMasukRaw, $timezone);
                    if (!$inTime) {
                        $this->pushFailure($summary, $rowNum, $displayId, $nameVal, 'Format Jam Masuk tidak valid.');
                        continue;
                    }
                    $eventsByUser[$user->id][] = [
                        'type'       => 'in',
                        'time'       => $inTime,
                        'row'        => $rowNum,
                        'identifier' => $displayId,
                        'name'       => $nameVal,
                    ];
                }

                if ($jamPulangRaw !== null) {
                    $outTime = $this->combineDateAndTime($dateStr, $jamPulangRaw, $timezone);
                    if (!$outTime) {
                        $this->pushFailure($summary, $rowNum, $displayId, $nameVal, 'Format Jam Pulang tidak valid.');
                        continue;
                    }
                    // Shift malam lintas tengah malam: jika jam pulang < jam masuk, maju +1 hari
                    if ($inTime && $outTime->lessThan($inTime)) {
                        $outTime->addDay();
                    }
                    $eventsByUser[$user->id][] = [
                        'type'       => 'out',
                        'time'       => $outTime,
                        'row'        => $rowNum,
                        'identifier' => $displayId,
                        'name'       => $nameVal,
                    ];
                }
            } else {
                // FORMAT A: Raw Scan Log (1 baris = 1 scan)
                $waktuRaw = $this->firstFilled($row, ['waktu_scan', 'waktu', 'scan_time', 'datetime', 'timestamp', 'jam', 'scan', 'time']);
                $statusRaw = $this->firstFilled($row, ['status', 'in_out', 'tipe', 'scan_type', 'state', 'c_in_out']);

                $scanTime = $this->parseRawScanDateTime($tanggalRaw, $waktuRaw, $timezone);
                if (!$scanTime) {
                    $this->pushFailure($summary, $rowNum, $displayId, $nameVal, 'Format Tanggal / Waktu Scan tidak valid.');
                    continue;
                }

                $eventsByUser[$user->id][] = [
                    'type'       => $this->normalizeScanType($statusRaw),
                    'time'       => $scanTime,
                    'row'        => $rowNum,
                    'identifier' => $displayId,
                    'name'       => $nameVal,
                ];
            }
        }

        // Proses kronologis per karyawan
        foreach ($eventsByUser as $userId => $events) {
            /** @var User $user */
            $user = $userMap[$userId];
            $timezone = $user->employe?->cabang?->timezone ?? config('app.timezone', 'Asia/Jakarta');

            usort($events, function (array $a, array $b) {
                $cmp = $a['time']->getTimestamp() <=> $b['time']->getTimestamp();
                if ($cmp !== 0) {
                    return $cmp;
                }
                // Jika detik sama persis, dahulukan 'in' sebelum 'out'
                $order = ['in' => 0, 'auto' => 1, 'out' => 2];
                return ($order[$a['type']] ?? 1) <=> ($order[$b['type']] ?? 1);
            });

            /** @var Carbon|null $lastAcceptedTime */
            $lastAcceptedTime = null;

            foreach ($events as $event) {
                /** @var Carbon $scanTime */
                $scanTime = $event['time'];

                // 1. Debounce 5 menit untuk scan ganda beruntun
                if ($lastAcceptedTime !== null) {
                    $diffSeconds = abs($lastAcceptedTime->diffInSeconds($scanTime, false));
                    if ($diffSeconds < (self::DEBOUNCE_MINUTES * 60)) {
                        $summary['skipped_debounce']++;
                        continue;
                    }
                }

                // 2. Anti-duplikasi saat upload ulang file yang sama (toleransi 60 detik)
                if ($this->isAlreadyRecorded($user->id, $scanTime)) {
                    $summary['skipped_duplicate']++;
                    $lastAcceptedTime = $scanTime;
                    continue;
                }

                // 3. Tentukan Check-In atau Check-Out
                $action = $event['type'];
                if ($action === 'auto') {
                    $session = $this->attendanceService->resolveActiveSession($user, $scanTime, $timezone);
                    $action = $session['active_in'] === null ? 'in' : 'out';
                }

                $payload = [
                    'latitude'         => null,
                    'longitude'        => null,
                    'location_name'    => 'Mesin Finger Spot',
                    'foto'             => null,
                    'desc'             => 'Import Finger Spot',
                    'source'           => AttendanceService::SOURCE_FINGERSPOT,
                    'is_out_of_radius' => false,
                    'approval_status'  => AttendanceService::APPROVAL_APPROVED,
                ];

                try {
                    if ($action === 'in') {
                        $this->attendanceService->recordCheckIn($user, $payload, $scanTime, $timezone);
                        $summary['success_in']++;
                    } else {
                        $this->attendanceService->recordCheckOut($user, $payload, $scanTime, $timezone);
                        $summary['success_out']++;
                    }
                    $lastAcceptedTime = $scanTime;
                } catch (\DomainException $e) {
                    $this->pushFailure($summary, $event['row'], $event['identifier'], $event['name'], $e->getMessage());
                } catch (\Throwable $e) {
                    $this->pushFailure($summary, $event['row'], $event['identifier'], $event['name'], 'Gagal menyimpan: ' . $e->getMessage());
                }
            }
        }

        $summary['success_total'] = $summary['success_in'] + $summary['success_out'];
        $summary['skipped_total'] = $summary['skipped_duplicate'] + $summary['skipped_debounce'];
        $summary['failed_count'] = count($summary['failed_rows']);

        return $summary;
    }

    private function isAlreadyRecorded(int $userId, Carbon $scanTime): bool
    {
        $from = $scanTime->copy()->subSeconds(60);
        $to = $scanTime->copy()->addSeconds(60);

        $existsIn = AbsenMasuk::where('user_id', $userId)
            ->whereBetween('time_attendance', [$from, $to])
            ->exists();

        if ($existsIn) {
            return true;
        }

        return AbsenKeluar::where('user_id', $userId)
            ->whereBetween('time_attendance', [$from, $to])
            ->exists();
    }

    private function matchEmploye(
        mixed $pinVal,
        mixed $nipVal,
        array $byFingerId,
        array $byNip,
        array $byNipTrimZero
    ): ?Employe {
        $candidates = array_filter([
            $pinVal !== null ? $this->normalizeIdentifier($pinVal) : null,
            $nipVal !== null ? $this->normalizeIdentifier($nipVal) : null,
        ], fn($v) => $v !== null && $v !== '');

        foreach ($candidates as $cand) {
            if (isset($byFingerId[$cand])) {
                return $byFingerId[$cand];
            }
            $unpadded = ltrim($cand, '0');
            if ($unpadded !== '' && isset($byFingerId[$unpadded])) {
                return $byFingerId[$unpadded];
            }
        }

        foreach ($candidates as $cand) {
            if (isset($byNip[$cand])) {
                return $byNip[$cand];
            }
            $unpadded = ltrim($cand, '0');
            if ($unpadded !== '' && isset($byNipTrimZero[$unpadded])) {
                return $byNipTrimZero[$unpadded];
            }
        }

        return null;
    }

    private function normalizeIdentifier(mixed $value): string
    {
        $str = trim((string) $value);
        $str = ltrim($str, "'");
        if (preg_match('/^\d+\.0+$/', $str)) {
            $str = preg_replace('/\.0+$/', '', $str);
        }

        return strtoupper(trim((string) $str));
    }

    private function normalizeRowKeys(array $row): array
    {
        $normalized = [];
        foreach ($row as $key => $val) {
            if ($key === '_row_number') {
                continue;
            }
            $cleanKey = strtolower(trim((string) $key));
            $cleanKey = preg_replace('/[^a-z0-9]+/', '_', $cleanKey);
            $cleanKey = trim((string) $cleanKey, '_');
            $normalized[$cleanKey] = is_string($val) ? trim($val) : $val;
        }

        return $normalized;
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $val) {
            if ($val !== null && trim((string) $val) !== '') {
                return false;
            }
        }

        return true;
    }

    private function firstFilled(array $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && trim((string) $row[$key]) !== '') {
                return $row[$key];
            }
        }

        return null;
    }

    private function parseDateString(mixed $raw): ?string
    {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $str = trim((string) $raw);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd.m.Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $str);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseTimeString(mixed $raw): ?string
    {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        if (is_numeric($raw)) {
            $num = (float) $raw;
            if ($num >= 0 && $num < 1) {
                $totalSeconds = (int) round($num * 86400);
                $h = intdiv($totalSeconds, 3600) % 24;
                $m = intdiv($totalSeconds % 3600, 60);
                $s = $totalSeconds % 60;
                return sprintf('%02d:%02d:%02d', $h, $m, $s);
            }
            if ($num > 20000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->format('H:i:s');
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        $str = str_replace('.', ':', trim((string) $raw));
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $str, $m)) {
            return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], (int) ($m[3] ?? 0));
        }

        try {
            return Carbon::parse($str)->format('H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    private function combineDateAndTime(string $dateStr, mixed $timeRaw, string $timezone): ?Carbon
    {
        $timeStr = $this->parseTimeString($timeRaw);
        if (!$timeStr) {
            return null;
        }

        try {
            return Carbon::parse("{$dateStr} {$timeStr}", $timezone);
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseRawScanDateTime(mixed $tanggalRaw, mixed $waktuRaw, string $timezone): ?Carbon
    {
        // Kasus 1: tanggal & jam di kolom terpisah
        if ($tanggalRaw !== null && $waktuRaw !== null) {
            $dateStr = $this->parseDateString($tanggalRaw);
            if ($dateStr) {
                return $this->combineDateAndTime($dateStr, $waktuRaw, $timezone);
            }
        }

        // Kasus 2: datetime digabung di satu kolom (waktu_scan / timestamp)
        $combined = $waktuRaw ?? $tanggalRaw;
        if ($combined === null || trim((string) $combined) === '') {
            return null;
        }

        if (is_numeric($combined) && (float) $combined > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $combined))->timezone($timezone);
            } catch (\Throwable) {
                return null;
            }
        }

        $str = trim((string) $combined);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'd/m/Y H:i:s', 'd/m/Y H:i', 'd-m-Y H:i:s', 'd-m-Y H:i'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $str, $timezone);
                if ($dt !== false) {
                    return $dt;
                }
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($str, $timezone);
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeScanType(mixed $statusRaw): string
    {
        if ($statusRaw === null || trim((string) $statusRaw) === '') {
            return 'auto';
        }

        $s = strtolower(trim((string) $statusRaw));
        if (in_array($s, ['in', 'masuk', 'check in', 'check-in', 'checkin', 'c/in', '0'], true)) {
            return 'in';
        }
        if (in_array($s, ['out', 'pulang', 'keluar', 'check out', 'check-out', 'checkout', 'c/out', '1'], true)) {
            return 'out';
        }

        return 'auto';
    }

    private function pushFailure(array &$summary, int $rowNum, string $identifier, string $name, string $reason): void
    {
        $summary['failed_rows'][] = [
            'row'        => $rowNum,
            'identifier' => $identifier,
            'name'       => $name,
            'reason'     => $reason,
        ];
    }
}

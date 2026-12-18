<?php

namespace App\Services;

use App\Models\AbsensiHarian;
use App\Models\TimeOffRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class AbsensiExportService
{
    protected AbsensiReportService $reportService;
    protected AttendanceService $attendanceService;
    protected LocationService $locationService;

    public function __construct(
        AbsensiReportService $reportService,
        ?AttendanceService $attendanceService = null,
        ?LocationService $locationService = null
    ) {
        $this->reportService = $reportService;
        $this->attendanceService = $attendanceService ?? app(AttendanceService::class);
        $this->locationService = $locationService ?? app(LocationService::class);
    }

    protected function resolveDivisionNamesLabel(array $divisionIds): string
    {
        if (empty($divisionIds)) {
            return 'Semua Divisi';
        }

        $names = DB::table('divisions')
            ->whereIn('id', $divisionIds)
            ->orderBy('name')
            ->pluck('name')
            ->filter()
            ->toArray();

        if (!empty($names)) {
            return implode(', ', $names);
        }

        return 'ID: ' . implode(', ', $divisionIds);
    }

    public function generate(User $authUser, array $requestParams): string
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '600');

        $selectedColumns = $requestParams['columns'] ?? $this->getDefaultColumns();
        if (!is_array($selectedColumns) || empty($selectedColumns)) {
            $selectedColumns = $this->getDefaultColumns();
        }

        // Pastikan kolom 'status' selalu ikut di-export tepat setelah 'durasi'
        if (!in_array('status', $selectedColumns, true)) {
            $durasiPos = array_search('durasi', $selectedColumns, true);
            if ($durasiPos !== false) {
                array_splice($selectedColumns, $durasiPos + 1, 0, ['status']);
            } else {
                $selectedColumns[] = 'status';
            }
        }

        $fromDate         = $requestParams['from_date'] ?? null;
        $toDate           = $requestParams['to_date'] ?? null;
        $jenis            = $requestParams['jenis'] ?? 'all';
        $divisionIds      = array_values(array_filter(
            array_map('intval', (array) ($requestParams['divisions'] ?? [])),
            fn($id) => $id > 0
        ));
        $protectSheet     = $requestParams['protect_sheet'] ?? true;
        $protectStructure = $requestParams['protect_structure'] ?? true;

        $query = AbsensiHarian::with([
            'user.employe.cabang',
            'user.employe.division',
            'user.employe.shift',
            'absenMasuk.user.employe.cabang',
            'absenMasuk.user.employe.division',
            'absenMasuk.user.employe.shift',
            'absenKeluar.user.employe.cabang',
            'absenKeluar.user.employe.division',
            'absenMasuks',
            'absenKeluars',
            'updatedBy'
        ])
            ->where(function ($q) {
                $q->whereHas('user')
                    ->orWhereHas('absenMasuk.user')
                    ->orWhereHas('absenKeluar.user');
            });

        if ($fromDate || $toDate) {
            $fromStart = $fromDate ? Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s') : null;
            $toEnd     = $toDate ? Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s') : null;

            $query->where(function ($dateQuery) use ($fromDate, $toDate, $fromStart, $toEnd) {
                $dateQuery->where(function ($qTanggal) use ($fromDate, $toDate) {
                    if ($fromDate) $qTanggal->whereDate('daily_attendance.tanggal', '>=', $fromDate);
                    if ($toDate)   $qTanggal->whereDate('daily_attendance.tanggal', '<=', $toDate);
                })->orWhereHas('absenKeluars', function ($qOut) use ($fromStart, $toEnd) {
                    $qOut->where('is_auto_closed', false);
                    if ($fromStart) $qOut->where('time_attendance', '>=', $fromStart);
                    if ($toEnd)     $qOut->where('time_attendance', '<=', $toEnd);
                })->orWhereHas('absenKeluar', function ($qOutSingle) use ($fromStart, $toEnd) {
                    $qOutSingle->where('is_auto_closed', false);
                    if ($fromStart) $qOutSingle->where('time_attendance', '>=', $fromStart);
                    if ($toEnd)     $qOutSingle->where('time_attendance', '<=', $toEnd);
                });
            });
        }

        if ($jenis === 'hadir') {
            $query->whereNotNull('daily_attendance.id_attendance_in');
        } elseif ($jenis === 'time_off') {
            $query->whereNull('daily_attendance.id_attendance_in')
                ->where(function ($q) {
                    $q->where('daily_attendance.desc', 'LIKE', '%[Time Off:%')
                        ->orWhereNotNull('daily_attendance.user_id');
                });
        }

        if (!empty($divisionIds)) {
            $query->where(function ($q) use ($divisionIds) {
                $q->whereHas('user.employe', fn($sub) => $sub->whereIn('division_id', $divisionIds))
                    ->orWhereHas('absenMasuk.user.employe', fn($sub) => $sub->whereIn('division_id', $divisionIds))
                    ->orWhereHas('absenKeluar.user.employe', fn($sub) => $sub->whereIn('division_id', $divisionIds));
            });
        }

        if (!($authUser->isSuperAdmin() || $authUser->isAdmin() || $authUser->isManagement())) {
            $query->where(function ($q) use ($authUser) {
                $q->where('daily_attendance.user_id', $authUser->id)
                    ->orWhereHas('absenMasuk', fn($q1) => $q1->where('user_id', $authUser->id))
                    ->orWhereHas('absenKeluar', fn($q2) => $q2->where('user_id', $authUser->id));
            });
        }

        $query->leftJoin('users as u_direct', 'daily_attendance.user_id', '=', 'u_direct.id')
            ->leftJoin('attendance_in as am', 'daily_attendance.id_attendance_in', '=', 'am.id')
            ->leftJoin('users as u1', 'am.user_id', '=', 'u1.id')
            ->leftJoin('attendance_out as ak', 'daily_attendance.id_attendance_out', '=', 'ak.id')
            ->leftJoin('users as u2', 'ak.user_id', '=', 'u2.id')
            ->select('daily_attendance.*')
            ->orderBy(DB::raw('COALESCE(u_direct.name, u1.name, u2.name)'), 'asc')
            ->orderBy('daily_attendance.created_at', 'desc');

        $records = $query->limit(20000)->get();

        if ($records->isEmpty()) {
            throw new \Exception('Tidak ada data untuk diekspor');
        }

        $headers      = [];
        $columnLabels = $this->getAvailableColumns();
        foreach ($selectedColumns as $col) {
            $headers[] = $columnLabels[$col] ?? $col;
        }

        $jenisLabel = match ($jenis) {
            'hadir'    => 'Hadir (Absen)',
            'time_off' => 'Time Off (Cuti/Izin)',
            default    => 'Semua Data',
        };

        $divisiLabel = $this->resolveDivisionNamesLabel($divisionIds);

        $periodeText = 'Periode: '
            . ($fromDate ? Carbon::parse($fromDate)->translatedFormat('d M Y') : 'Semua Data')
            . '  s/d  '
            . ($toDate ? Carbon::parse($toDate)->translatedFormat('d M Y') : 'Semua Data')
            . "     |     Jenis: {$jenisLabel}"
            . "     |     Divisi: {$divisiLabel}"
            . '     |     Dicetak: '
            . Carbon::now(config('app.timezone'))->translatedFormat('d M Y H:i') . ' WIB';

        // Siapkan seluruh record harian & baris sesi sekali saja (hindari query berulang)
        $preparedRecords   = [];
        $sessionExportRows = [];

        foreach ($records as $record) {
            $user               = $record->user ?? $record->absenMasuk?->user ?? $record->absenKeluar?->user;
            $timezone           = $user?->employe?->cabang?->timezone ?? config('app.timezone');
            $hasShift           = $user?->employe?->shift !== null;
            $tanggalStr         = $record->tanggal ? Carbon::parse($record->tanggal)->timezone($timezone)->format('Y-m-d') : null;
            $timeOffMeta        = $this->resolveTimeOffMeta($record, $user, $tanggalStr);
            $isFullDay          = $timeOffMeta['is_full_day_time_off'];
            $isActive           = !$isFullDay && (bool) $record->status;
            $isKeluarAutoClosed = !$isFullDay && !$isActive && (bool) ($record->absenKeluar?->is_auto_closed ?? false);

            $sessions = $isFullDay
                ? []
                : $this->attendanceService->buildSessionsForDaily(
                    $record,
                    $timezone,
                    $user?->employe?->shift,
                    $user?->employe?->cabang,
                    $this->locationService
                );

            $totalDurasiHari = $this->getColumnValue('durasi', $record, $user, $timeOffMeta, '-', $sessions);

            $preparedRecords[] = [
                'record'              => $record,
                'user'                => $user,
                'timezone'            => $timezone,
                'has_shift'           => $hasShift,
                'time_off_meta'       => $timeOffMeta,
                'is_full_day'         => $isFullDay,
                'is_active'           => $isActive,
                'is_keluar_autoclose' => $isKeluarAutoClosed,
                'sessions'            => $sessions,
            ];

            if (!empty($sessions)) {
                foreach ($sessions as $sesi) {
                    $sessionExportRows[] = [
                        'record'            => $record,
                        'user'              => $user,
                        'timezone'          => $timezone,
                        'sesi'              => $sesi,
                        'is_full_day'       => false,
                        'time_off_meta'     => $timeOffMeta,
                        'total_durasi_hari' => $totalDurasiHari,
                    ];
                }
            } else {
                $sessionExportRows[] = [
                    'record'            => $record,
                    'user'              => $user,
                    'timezone'          => $timezone,
                    'sesi'              => null,
                    'is_full_day'       => $isFullDay,
                    'time_off_meta'     => $timeOffMeta,
                    'total_durasi_hari' => $totalDurasiHari,
                ];
            }
        }

        $spreadsheet = new Spreadsheet();

        // SHEET 1: DATA ABSENSI (1 baris per sesi AbsenMasuk–AbsenKeluar)
        $this->buildDataAbsensiSheet(
            $spreadsheet->getActiveSheet(),
            $sessionExportRows,
            $periodeText,
            (bool) $protectSheet
        );

        // SHEET 2: REKAP HARIAN (ringkasan 1 baris per karyawan per tanggal kerja)
        $this->buildRekapHarianSheet(
            $spreadsheet->createSheet(),
            $preparedRecords,
            $selectedColumns,
            $headers,
            $periodeText,
            (bool) $protectSheet
        );

        // SHEET 3: INFO
        $infoSheet = $spreadsheet->createSheet();
        $infoSheet->setTitle('Info');
        $infoSheet->setCellValue('A1', 'LAPORAN DATA ABSENSI PER SESI & REKAP HARIAN');
        $infoSheet->setCellValue('A3', 'Tanggal Export: ' . Carbon::now(config('app.timezone'))->translatedFormat('d M Y H:i:s'));
        $infoSheet->setCellValue('A4', 'Total Baris Sesi (Sheet Data Absensi): ' . count($sessionExportRows) . ' baris');
        $infoSheet->setCellValue('A5', 'Total Data Harian (Sheet Rekap Harian): ' . $records->count() . ' records');
        $infoSheet->setCellValue('A6', 'Diexport oleh: ' . $authUser->name);
        $infoSheet->setCellValue('A7', 'Filter Jenis: ' . $jenisLabel);
        $infoSheet->setCellValue('A8', 'Filter Divisi: ' . $divisiLabel);
        $infoSheet->setCellValue('A9', 'Status: READ-ONLY - Tidak dapat diedit');
        $infoSheet->setCellValue('A11', 'Info: Sheet 1 "Data Absensi" menampilkan 1 baris terpisah untuk setiap sesi masuk–pulang, Auto-Close, Lintas Hari, status Radius/ACC, & link Foto.');
        $infoSheet->setCellValue('A12', 'Info: Sheet 2 "Rekap Harian" berisi ringkasan 1 baris/karyawan/hari + total akumulasi durasi kerja.');
        $infoSheet->setCellValue('A13', 'Info: Kolom "Alamat Masuk", "Alamat Keluar", "Foto Masuk", & "Foto Pulang" bisa DIKLIK langsung.');
        $infoSheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 16]]);
        $infoSheet->getStyle('A11:A13')->applyFromArray(['font' => ['italic' => true, 'size' => 10.5, 'color' => ['rgb' => '666666']]]);
        $infoSheet->getColumnDimension('A')->setAutoSize(true);

        if ($protectSheet) {
            $infoSheet->getProtection()->setSheet(true);
        }

        if ($protectStructure) {
            $spreadsheet->getSecurity()->setLockWindows(true);
            $spreadsheet->getSecurity()->setLockStructure(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $writer   = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'export_') . '.xlsx';
        $writer->save($tempFile);

        return $tempFile;
    }

    protected function buildDataAbsensiSheet(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $detailSheet,
        array $sessionExportRows,
        string $periodeText,
        bool $protectSheet
    ): void {
        $detailSheet->setTitle('Data Absensi');

        $detailHeaders = [
            'No',
            'NIP',
            'Nama Karyawan',
            'Jabatan',
            'Divisi',
            'Cabang',
            'Sesi',
            'Tanggal',
            'Waktu Masuk',
            'Waktu Keluar',
            'Durasi Sesi',
            'Total Durasi Hari',
            'Keterangan Masuk',
            'Keterangan Keluar',
            'Alamat Masuk',
            'Alamat Keluar',
            'Status Radius/ACC',
            'Foto Masuk',
            'Foto Pulang',
        ];
        $detailWidths = [6, 15, 25, 20, 18, 20, 11, 15, 14, 24, 15, 18, 30, 30, 40, 40, 30, 18, 18];
        $lastCol = $this->getColumnLetter(count($detailHeaders));

        $detailSheet->mergeCells("A1:{$lastCol}1");
        $detailSheet->setCellValue('A1', 'PT ARTHUR TEKNIK INDO PRIMA');
        $detailSheet->getStyle('A1')->getFont()->setBold(true)->setSize(17)->getColor()->setRGB('0F6A3A');
        $detailSheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $detailSheet->getRowDimension(1)->setRowHeight(24);

        $detailSheet->mergeCells("A2:{$lastCol}2");
        $detailSheet->setCellValue('A2', 'DATA ABSENSI KARYAWAN (PER SESI)');
        $detailSheet->getStyle('A2')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('000000');
        $detailSheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $detailSheet->getRowDimension(2)->setRowHeight(21);

        $detailSheet->mergeCells("A3:{$lastCol}3");
        $detailSheet->setCellValue('A3', $periodeText);
        $detailSheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10.5)->getColor()->setRGB('666666');
        $detailSheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $detailSheet->getRowDimension(3)->setRowHeight(18);
        $detailSheet->getRowDimension(4)->setRowHeight(8);

        $headerRow = 5;
        $colIdx = 'A';
        foreach ($detailHeaders as $i => $title) {
            $detailSheet->setCellValue($colIdx . $headerRow, $title);
            $detailSheet->getColumnDimension($colIdx)->setWidth($detailWidths[$i] ?? 18);
            $detailSheet->getColumnDimension($colIdx)->setAutoSize(false);
            $colIdx++;
        }

        $detailSheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F6A3A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $detailSheet->getRowDimension($headerRow)->setRowHeight(32);

        $row = $headerRow + 1;

        if (empty($sessionExportRows)) {
            $detailSheet->mergeCells("A{$row}:{$lastCol}{$row}");
            $detailSheet->setCellValue("A{$row}", 'Tidak ada data absensi pada filter ini.');
            $detailSheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        } else {
            $no = 1;
            foreach ($sessionExportRows as $entry) {
                $record          = $entry['record'];
                $user            = $entry['user'];
                $timezone        = $entry['timezone'];
                $sesi            = $entry['sesi'];
                $isFullDay       = (bool) ($entry['is_full_day'] ?? false);
                $timeOffMeta     = $entry['time_off_meta'] ?? [];
                $totalDurasiHari = $entry['total_durasi_hari'] ?? '-';

                $tanggalLabel = $record->tanggal
                    ? Carbon::parse($record->tanggal)->timezone($timezone)->translatedFormat('d M Y')
                    : '-';

                if ($sesi === null) {
                    $sesiLabel      = '-';
                    $waktuMasuk     = $isFullDay ? '-' : 'Belum Absen Masuk';
                    $waktuKeluar    = $isFullDay ? '-' : 'Belum Absen Pulang';
                    $durasiSesi     = '-';
                    $ketMasuk       = $isFullDay ? ($timeOffMeta['reason'] ?? '-') : ($record->desc ?: '-');
                    $ketKeluar      = '-';
                    $alamatMasuk    = '-';
                    $alamatKeluar   = '-';
                    $statusRadiusAcc = $isFullDay
                        ? ('Time Off: ' . ($timeOffMeta['label'] ?? 'Cuti/Izin'))
                        : 'Belum Absen';
                    $fotoMasukText  = '-';
                    $fotoPulangText = '-';
                } else {
                    $sesiLabel  = 'Sesi ' . $sesi['sesi_ke'];
                    $waktuMasuk = $sesi['jam_masuk'] ?? '-';

                    if ($sesi['is_auto_closed']) {
                        $waktuKeluar = 'Auto-Close (Lupa Pulang)';
                    } elseif ($sesi['is_active']) {
                        $waktuKeluar = 'Sedang Bekerja';
                    } else {
                        $waktuKeluar = $sesi['jam_keluar'] ?? '-';
                    }

                    $durasiSesi = $sesi['duration_formatted'] ?? '-';
                    $ketMasuk   = $sesi['in_desc'] ?: '-';
                    $ketKeluar  = $sesi['is_active']
                        ? '-'
                        : ($sesi['out_desc'] ?: ($sesi['is_auto_closed'] ? 'Auto-Close (Lupa Absen Pulang)' : '-'));

                    $alamatMasuk = ($sesi['in_address'] ?? null)
                        ?: ($sesi['in_location_name']
                            ?: (($sesi['in_lat'] && $sesi['in_lng']) ? "Lat: {$sesi['in_lat']}, Long: {$sesi['in_lng']}" : '-'));
                    $alamatKeluar = ($sesi['is_active'] || $sesi['is_auto_closed'])
                        ? '-'
                        : (($sesi['out_address'] ?? null)
                            ?: ($sesi['out_location_name']
                                ?: (($sesi['out_lat'] && $sesi['out_lng']) ? "Lat: {$sesi['out_lat']}, Long: {$sesi['out_lng']}" : '-')));

                    if (!empty($sesi['is_out_of_radius'])) {
                        $accText = match ($sesi['approval_status'] ?? 'pending') {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default    => 'Menunggu ACC',
                        };
                        $statusRadiusAcc = "Luar Radius ({$accText})";
                    } else {
                        $statusRadiusAcc = 'Dalam Radius';
                    }

                    if ($sesi['is_auto_closed']) {
                        $statusRadiusAcc .= ' | Auto-Close (Lupa Pulang)';
                    } elseif ($sesi['is_active']) {
                        $statusRadiusAcc .= ' | Sedang Bekerja';
                    } elseif (!empty($sesi['is_cross_day'])) {
                        $statusRadiusAcc .= ' | Selesai (Lintas Hari)';
                    }

                    $fotoMasukText = !empty($sesi['in_foto'])
                        ? (!empty($sesi['in_foto_exists']) ? 'Lihat Foto Masuk' : 'Foto Diarsipkan')
                        : '-';
                    $fotoPulangText = (!$sesi['is_active'] && !$sesi['is_auto_closed'] && !empty($sesi['out_foto']))
                        ? (!empty($sesi['out_foto_exists']) ? 'Lihat Foto Pulang' : 'Foto Diarsipkan')
                        : '-';
                }

                $values = [
                    $no++,
                    $user?->nip ?? '-',
                    $user?->name ?? '-',
                    $user?->employe?->position ?? '-',
                    $user?->employe?->division?->name ?? '-',
                    $user?->employe?->cabang?->name ?? '-',
                    $sesiLabel,
                    $tanggalLabel,
                    $waktuMasuk,
                    $waktuKeluar,
                    $durasiSesi,
                    $totalDurasiHari,
                    $ketMasuk,
                    $ketKeluar,
                    $alamatMasuk,
                    $alamatKeluar,
                    $statusRadiusAcc,
                    $fotoMasukText,
                    $fotoPulangText,
                ];

                $c = 'A';
                foreach ($values as $v) {
                    $detailSheet->setCellValue($c . $row, $v);
                    $c++;
                }

                $detailSheet->getStyle("A{$row}:{$lastCol}{$row}")->getFont()->setSize(10.5);

                if ($isFullDay) {
                    $detailSheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFBEB']]]);
                } elseif ($sesi && $sesi['is_auto_closed']) {
                    $detailSheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFE4E6']]]);
                    $detailSheet->getStyle("J{$row}")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => '9C0006']]]);
                } elseif ($sesi && $sesi['is_active']) {
                    $detailSheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF3C7']]]);
                    $detailSheet->getStyle("J{$row}")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => '92400E']]]);
                } elseif ($sesi && !empty($sesi['is_cross_day'])) {
                    $detailSheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']]]);
                }

                if ($sesi !== null) {
                    // Hyperlink Google Maps pada kolom O (Alamat Masuk) & P (Alamat Keluar)
                    if (!empty($sesi['in_maps_url']) && $alamatMasuk !== '-') {
                        $detailSheet->getCell("O{$row}")->getHyperlink()->setUrl($sesi['in_maps_url']);
                    }
                    if (!$sesi['is_active'] && !$sesi['is_auto_closed'] && !empty($sesi['out_maps_url']) && $alamatKeluar !== '-') {
                        $detailSheet->getCell("P{$row}")->getHyperlink()->setUrl($sesi['out_maps_url']);
                    }
                    // Hyperlink Foto pada kolom R (Foto Masuk) & S (Foto Pulang)
                    if (!empty($sesi['in_foto_exists']) && !empty($sesi['in_foto'])) {
                        $detailSheet->getCell("R{$row}")->getHyperlink()->setUrl(asset('storage/' . ltrim($sesi['in_foto'], '/')));
                        $detailSheet->getStyle("R{$row}")->getFont()->setBold(true)->setUnderline(Font::UNDERLINE_SINGLE)->getColor()->setRGB('0F6A3A');
                    }
                    if (!$sesi['is_active'] && !$sesi['is_auto_closed'] && !empty($sesi['out_foto_exists']) && !empty($sesi['out_foto'])) {
                        $detailSheet->getCell("S{$row}")->getHyperlink()->setUrl(asset('storage/' . ltrim($sesi['out_foto'], '/')));
                        $detailSheet->getStyle("S{$row}")->getFont()->setBold(true)->setUnderline(Font::UNDERLINE_SINGLE)->getColor()->setRGB('0F6A3A');
                    }
                }

                $maxLines = max(
                    1,
                    (int) ceil(strlen((string) $alamatMasuk) / 36),
                    (int) ceil(strlen((string) $alamatKeluar) / 36),
                    (int) ceil(strlen((string) $ketMasuk) / 28),
                    (int) ceil(strlen((string) $ketKeluar) / 28)
                );
                $detailSheet->getRowDimension($row)->setRowHeight(($maxLines * 18) + 10);
                $row++;
            }
        }

        $lastDataRow = max($headerRow + 1, $row - 1);
        $detailSheet->getStyle("A{$headerRow}:{$lastCol}{$lastDataRow}")->applyFromArray([
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        foreach (['J', 'M', 'N', 'O', 'P', 'Q'] as $wrapCol) {
            $detailSheet->getStyle("{$wrapCol}" . ($headerRow + 1) . ":{$wrapCol}{$lastDataRow}")
                ->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }

        $detailSheet->freezePane('A' . ($headerRow + 1));
        $detailSheet->setAutoFilter("A{$headerRow}:{$lastCol}{$lastDataRow}");

        if ($protectSheet) {
            $detailSheet->getProtection()->setSheet(true);
            $detailSheet->getProtection()->setSelectLockedCells(false)->setSelectUnlockedCells(false)
                ->setFormatCells(true)->setFormatColumns(true)->setFormatRows(true)
                ->setSort(false)->setAutoFilter(false)->setObjects(true);
        }
    }

    protected function buildRekapHarianSheet(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        array $preparedRecords,
        array $selectedColumns,
        array $headers,
        string $periodeText,
        bool $protectSheet
    ): void {
        $sheet->setTitle('Rekap Harian');

        $totalColumns = count($headers);
        $lastColumn   = $this->getColumnLetter($totalColumns);

        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'PT ARTHUR TEKNIK INDO PRIMA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(17)->getColor()->setRGB('1A56DB');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', 'REKAP ABSENSI HARIAN KARYAWAN');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('000000');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(21);

        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->setCellValue('A3', $periodeText);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10.5)->getColor()->setRGB('666666');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(3)->setRowHeight(18);
        $sheet->getRowDimension(4)->setRowHeight(8);

        $headerRow = 5;
        $colIndex  = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($colIndex . $headerRow, $header);
            $colIndex++;
        }

        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11.5, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1A56DB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(32);

        $columnWidths = $this->getColumnWidths();
        $colLetter    = 'A';
        foreach ($selectedColumns as $col) {
            $sheet->getColumnDimension($colLetter)->setWidth($columnWidths[$col] ?? 20);
            $sheet->getColumnDimension($colLetter)->setAutoSize(false);
            $colLetter++;
        }

        $addressColumns = [];
        $photoColumns   = [];
        $wrapColumns    = [];
        $wrapKeys       = $this->getWrapColumns();

        $colLetter = 'A';
        foreach ($selectedColumns as $col) {
            if ($col === 'nama_jalan_masuk')  $addressColumns[$colLetter] = 'masuk';
            if ($col === 'nama_jalan_keluar') $addressColumns[$colLetter] = 'keluar';
            if ($col === 'foto_masuk')        $photoColumns[$colLetter]   = 'masuk';
            if ($col === 'foto_keluar')       $photoColumns[$colLetter]   = 'keluar';
            if (in_array($col, $wrapKeys))    $wrapColumns[$colLetter]    = true;
            $colLetter++;
        }

        $hasPhoto = !empty($photoColumns);
        $rowIndex = $headerRow + 1;

        foreach ($preparedRecords as $item) {
            $record             = $item['record'];
            $user               = $item['user'];
            $timezone           = $item['timezone'];
            $hasShift           = $item['has_shift'];
            $timeOffMeta        = $item['time_off_meta'];
            $isFullDay          = $item['is_full_day'];
            $isActive           = $item['is_active'];
            $isKeluarAutoClosed = $item['is_keluar_autoclose'];
            $sessions           = $item['sessions'];
            $colIndex           = 'A';

            $latenessData       = $this->reportService->getLatenessData($record, $user);
            $isTerlambat        = !$isFullDay && $hasShift && $latenessData['is_terlambat'];
            $earlyReturnData    = $this->reportService->getEarlyReturnData($record, $user, $timezone);
            $isPulangCepatColor = !$isFullDay && !$isActive && !$isKeluarAutoClosed && $hasShift && $earlyReturnData['is_pulang_cepat'];
            $statusSummary      = $this->resolveStatusSummary(
                $record,
                $timeOffMeta,
                $latenessData,
                $earlyReturnData,
                $hasShift,
                $isActive,
                $isKeluarAutoClosed
            );

            $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->getFont()->setSize(11);

            if ($isFullDay) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFBEB']]]);
            } elseif ($isActive) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF3C7']]]);
            } elseif ($isTerlambat && $isPulangCepatColor && $hasShift) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC000']]]);
            } elseif ($isTerlambat) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC7CE']]]);
            } elseif ($isPulangCepatColor && $hasShift) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]]);
            }

            foreach ($selectedColumns as $col) {
                $value = $this->getColumnValue($col, $record, $user, $timeOffMeta, $statusSummary, $sessions);

                if (!isset($photoColumns[$colIndex])) {
                    $sheet->setCellValue($colIndex . $rowIndex, $value);
                }

                if ($col === 'is_terlambat' && $isTerlambat) {
                    $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11, 'color' => ['rgb' => '9C0006'], 'bold' => true]]);
                }
                if ($col === 'is_pulang_cepat' && $isPulangCepatColor && $hasShift) {
                    $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11, 'color' => ['rgb' => '9C6500'], 'bold' => true]]);
                }
                if ($col === 'status') {
                    if ($timeOffMeta['is_time_off'] || $isActive) {
                        $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11.5, 'color' => ['rgb' => '92400E'], 'bold' => true]]);
                    } elseif ($isTerlambat || $isKeluarAutoClosed || ($record->approval_status ?? null) === 'rejected') {
                        $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11.5, 'color' => ['rgb' => '9C0006'], 'bold' => true]]);
                    } elseif ($isPulangCepatColor && $hasShift) {
                        $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11.5, 'color' => ['rgb' => '9C6500'], 'bold' => true]]);
                    } elseif ($record->absenMasuk?->time_attendance) {
                        $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11.5, 'color' => ['rgb' => '166534'], 'bold' => true]]);
                    } else {
                        $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11.5, 'bold' => true]]);
                    }
                }

                if (isset($addressColumns[$colIndex]) && !empty($value)) {
                    $isPlaceholder = in_array($value, ['-', 'Belum Absen Masuk', 'Belum Absen Pulang', 'Belum Absen Keluar']);
                    if (!$isPlaceholder) {
                        $lat = $lng = null;
                        if ($addressColumns[$colIndex] === 'masuk') {
                            $lat = $record->absenMasuk?->latitude;
                            $lng = $record->absenMasuk?->longitude;
                        } elseif (!$isActive && !$isKeluarAutoClosed) {
                            $lat = $record->absenKeluar?->latitude;
                            $lng = $record->absenKeluar?->longitude;
                        }
                        if ($lat && $lng) {
                            $mapsUrl = "https://www.google.com/maps?q={$lat},{$lng}";
                            $sheet->getCell($colIndex . $rowIndex)->getHyperlink()->setUrl($mapsUrl);
                            $sheet->getStyle($colIndex . $rowIndex)->getFont()->setSize(11)->setUnderline(Font::UNDERLINE_NONE)->setBold(false);
                            $sheet->getStyle($colIndex . $rowIndex)->getFont()->getColor()->setRGB('000000');
                        }
                    }
                }

                if (isset($photoColumns[$colIndex])) {
                    $fotoName = $photoColumns[$colIndex] === 'masuk'
                        ? $record->absenMasuk?->foto
                        : ((!$isActive && !$isKeluarAutoClosed) ? $record->absenKeluar?->foto : null);
                    if ($fotoName) {
                        $fotoPath = storage_path('app/public/' . $fotoName);
                        if (file_exists($fotoPath)) {
                            $thumbPath = $this->resizeImage($fotoPath, 80, 70);
                            if ($thumbPath && file_exists($thumbPath)) {
                                $imgSize = getimagesize($thumbPath);
                                $imgW = $imgSize[0];
                                $imgH = $imgSize[1];
                                $colWidthPx = 17 * 7;
                                $rowHeightPx = 66;
                                $offsetX = max(2, intval(($colWidthPx - $imgW) / 2));
                                $offsetY = max(2, intval(($rowHeightPx - $imgH) / 2));

                                $drawing = new Drawing();
                                $drawing->setName('Foto');
                                $drawing->setDescription('Foto');
                                $drawing->setPath($thumbPath);
                                $drawing->setHeight(55);
                                $drawing->setCoordinates($colIndex . $rowIndex);
                                $drawing->setOffsetX($offsetX);
                                $drawing->setOffsetY($offsetY);
                                $drawing->setResizeProportional(true);
                                $drawing->setWorksheet($sheet);
                            }
                        } else {
                            $sheet->setCellValue($colIndex . $rowIndex, '-');
                        }
                    } else {
                        $sheet->setCellValue($colIndex . $rowIndex, '-');
                    }
                }
                $colIndex++;
            }

            $maxLines = 1;
            $alamatMasuk  = $this->getColumnValue('nama_jalan_masuk', $record, $user, $timeOffMeta, $statusSummary, $sessions);
            $alamatKeluar = $this->getColumnValue('nama_jalan_keluar', $record, $user, $timeOffMeta, $statusSummary, $sessions);
            $maxLines = max($maxLines, ceil(strlen($alamatMasuk) / 36), ceil(strlen($alamatKeluar) / 36));
            $ketMasuk  = $this->getColumnValue('keterangan_masuk', $record, $user, $timeOffMeta, $statusSummary, $sessions);
            $ketKeluar = $this->getColumnValue('keterangan_keluar', $record, $user, $timeOffMeta, $statusSummary, $sessions);
            $maxLines = max($maxLines, ceil(strlen($ketMasuk) / 24), ceil(strlen($ketKeluar) / 24));
            if (in_array('rincian_sesi', $selectedColumns, true) && count($sessions) > 1) {
                $maxLines = max($maxLines, count($sessions));
            }
            $pulangCepatTeks = $this->getColumnValue('is_pulang_cepat', $record, $user, $timeOffMeta, $statusSummary, $sessions);
            if ($isPulangCepatColor && $hasShift) {
                $maxLines = max($maxLines, ceil(strlen($pulangCepatTeks) / 32));
            }

            $dynamicHeight = ($maxLines * 20) + 10;
            if ($hasPhoto) $dynamicHeight = max($dynamicHeight, 62);
            if ($isTerlambat || ($isPulangCepatColor && $hasShift)) $dynamicHeight = max($dynamicHeight, 48);

            $sheet->getRowDimension($rowIndex)->setRowHeight($dynamicHeight);
            $rowIndex++;
        }

        $sheet->getStyle("A{$headerRow}:{$lastColumn}" . ($rowIndex - 1))->applyFromArray([
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $colLetter = 'A';
        foreach ($selectedColumns as $col) {
            if (isset($wrapColumns[$colLetter])) {
                $sheet->getStyle($colLetter . ($headerRow + 1) . ':' . $colLetter . ($rowIndex - 1))
                    ->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_LEFT);
            }
            $colLetter++;
        }

        $sheet->freezePane('A' . ($headerRow + 1));
        $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}" . ($rowIndex - 1));

        if ($protectSheet) {
            $sheet->getProtection()->setSheet(true);
            $sheet->getProtection()->setSelectLockedCells(false)->setSelectUnlockedCells(false)
                ->setFormatCells(true)->setFormatColumns(true)->setFormatRows(true)
                ->setSort(false)->setAutoFilter(false)->setObjects(true);
        }
    }

    protected function resolveStatusSummary(
        AbsensiHarian $record,
        array $timeOffMeta,
        array $latenessData,
        array $earlyReturnData,
        bool $hasShift,
        bool $isActive = false,
        bool $isKeluarAutoClosed = false
    ): string {
        if (!empty($timeOffMeta['is_full_day_time_off']) || !empty($timeOffMeta['is_partial_izin'])) {
            return (string) ($timeOffMeta['label'] ?? 'Time Off');
        }

        if ($isActive) {
            $base = 'Sedang Bekerja';
        } elseif ($isKeluarAutoClosed && (empty($record->work_time) || $record->work_time === '00:00:00')) {
            $base = 'Auto-Close (Lupa Pulang)';
        } elseif (!empty($latenessData['is_terlambat']) && $hasShift) {
            $base = (string) ($latenessData['teks'] ?? 'Terlambat');
        } elseif (!empty($earlyReturnData['is_pulang_cepat']) && $hasShift) {
            $base = 'Pulang Cepat';
        } elseif ($record->absenMasuk?->time_attendance) {
            $base = 'Tepat Waktu';
        } else {
            $base = 'Belum Absen';
        }

        if ((bool) ($record->is_out_of_radius ?? false)) {
            $oorSuffix = match ($record->approval_status ?? 'pending') {
                'pending'  => 'Menunggu ACC Luar Radius',
                'rejected' => 'Ditolak Luar Radius',
                'approved' => 'Luar Radius Disetujui',
                default    => null,
            };
            if ($oorSuffix) {
                $base .= ' | ' . $oorSuffix;
            }
        }

        return $base;
    }

    protected function resolveTimeOffMeta(AbsensiHarian $record, ?object $user, ?string $tanggalStr): array
    {
        if (!$user || !$tanggalStr) {
            return [
                'is_time_off'          => false,
                'is_full_day_time_off' => false,
                'is_partial_izin'      => false,
                'label'                => null,
                'reason'               => null,
                'approved_by'          => null,
            ];
        }

        $employeId = $user->employe?->id;

        if (!$employeId) {
            return [
                'is_time_off'          => false,
                'is_full_day_time_off' => false,
                'is_partial_izin'      => false,
                'label'                => null,
                'reason'               => null,
                'approved_by'          => null,
            ];
        }

        $req = TimeOffRequest::with(['leaveType', 'employes', 'managerApprover', 'adminApprover', 'ownerApprover'])
            ->whereDate('start_date', '<=', $tanggalStr)
            ->whereDate('end_date', '>=', $tanggalStr)
            ->whereHas('employes', fn($q) => $q->where('employes.id', $employeId))
            ->where('status', '!=', 'pending')
            ->where('status', '!=', 'rejected')
            ->where(function ($q) {
                $q->where('status', 'approved')
                    ->orWhere('owner_status', 'approved')
                    ->orWhere('manager_status', 'approved');
            })
            ->latest('id')
            ->first();

        if (!$req) {
            return [
                'is_time_off'          => false,
                'is_full_day_time_off' => false,
                'is_partial_izin'      => false,
                'label'                => null,
                'reason'               => null,
                'approved_by'          => null,
            ];
        }

        $label = $req->leaveType?->name ?: 'Time Off';
        $code  = strtolower((string) ($req->leaveType?->code ?? ''));
        $text  = strtolower($code . ' ' . $label);

        $isPartial = str_contains($text, 'terlambat')
            || str_contains($text, 'pulang cepat')
            || str_contains($text, 'idt')
            || str_contains($text, 'ipc');

        $isFullDay = !$isPartial && empty($record->id_attendance_in);

        $approver = $req->ownerApprover?->name
            ?? $req->managerApprover?->name
            ?? $req->adminApprover?->name
            ?? (strtolower((string) $req->owner_status) === 'approved' ? 'Owner'
                : (strtolower((string) $req->manager_status) === 'approved' ? 'Manager' : 'Admin / HRD'));

        return [
            'is_time_off'          => true,
            'is_full_day_time_off' => $isFullDay,
            'is_partial_izin'      => $isPartial,
            'label'                => $label,
            'reason'               => $req->reason ?: '-',
            'approved_by'          => $approver,
        ];
    }

    // --- HELPER FUNCTIONS ---
    protected function getAvailableColumns(): array
    {
        return [
            'nip' => 'NIP',
            'nama' => 'Nama Karyawan',
            'jabatan' => 'Jabatan',
            'divisi' => 'Divisi',
            'cabang' => 'Cabang',
            'shift' => 'Shift',
            'tanggal' => 'Tanggal Absen',
            'jumlah_sesi' => 'Jumlah Sesi',
            'waktu_masuk' => 'Waktu Masuk',
            'is_terlambat' => 'Keterlambatan',
            'waktu_keluar' => 'Waktu Pulang',
            'is_pulang_cepat' => 'Pulang Cepat',
            'foto_masuk' => 'Foto Masuk',
            'foto_keluar' => 'Foto Pulang',
            'durasi' => 'Durasi Kerja',
            'rincian_sesi' => 'Rincian Sesi',
            'status' => 'Status',
            'keterangan_masuk' => 'Keterangan Masuk',
            'keterangan_keluar' => 'Keterangan Pulang',
            'nama_jalan_masuk' => 'Alamat Masuk',
            'nama_jalan_keluar' => 'Alamat Pulang',
            'approve_by' => 'Di Approve Oleh',
        ];
    }

    protected function getColumnWidths(): array
    {
        return [
            'nip' => 15,
            'nama' => 26,
            'jabatan' => 21,
            'divisi' => 19,
            'cabang' => 21,
            'tanggal' => 16,
            'jumlah_sesi' => 13,
            'shift' => 18,
            'waktu_masuk' => 15,
            'is_terlambat' => 24,
            'waktu_keluar' => 22,
            'is_pulang_cepat' => 38,
            'foto_masuk' => 17,
            'foto_keluar' => 17,
            'durasi' => 20,
            'rincian_sesi' => 42,
            'status' => 32,
            'keterangan_masuk' => 32,
            'keterangan_keluar' => 32,
            'nama_jalan_masuk' => 45,
            'nama_jalan_keluar' => 45,
            'approve_by' => 22,
        ];
    }

    protected function getWrapColumns(): array
    {
        return ['waktu_masuk', 'waktu_keluar', 'rincian_sesi', 'keterangan_masuk', 'keterangan_keluar', 'nama_jalan_masuk', 'nama_jalan_keluar', 'is_terlambat', 'is_pulang_cepat', 'status'];
    }

    protected function getDefaultColumns(): array
    {
        return ['nip', 'nama', 'jabatan', 'divisi', 'cabang', 'tanggal', 'jumlah_sesi', 'shift', 'waktu_masuk', 'is_terlambat', 'waktu_keluar', 'is_pulang_cepat', 'durasi', 'rincian_sesi', 'status', 'keterangan_masuk', 'keterangan_keluar', 'nama_jalan_masuk', 'nama_jalan_keluar'];
    }

    protected function getColumnValue(
        string $column,
        object $record,
        ?object $user,
        array $timeOffMeta = [],
        string $statusSummary = '-',
        array $sessions = []
    ): string {
        $timezone  = $user?->employe?->cabang?->timezone ?? config('app.timezone');
        $isFullDay = $timeOffMeta['is_full_day_time_off'] ?? false;
        $isActive  = !$isFullDay && (bool) ($record->status ?? false);
        $isKeluarAutoClosed = !$isFullDay && !$isActive && (bool) ($record->absenKeluar?->is_auto_closed ?? false);
        $hasShift  = $user?->employe?->shift !== null;

        switch ($column) {
            case 'nip':
                return $user?->nip ?? '-';
            case 'nama':
                return $user?->name ?? '-';
            case 'jabatan':
                return $user?->employe?->position ?? '-';
            case 'divisi':
                return $user?->employe?->division?->name ?? '-';
            case 'cabang':
                return $user?->employe?->cabang?->name ?? '-';
            case 'shift':
                return $user?->employe?->shift?->nama_shift ?? '-';
            case 'tanggal':
                return $record->tanggal ? Carbon::parse($record->tanggal)->timezone($timezone)->translatedFormat('d M Y') : '-';
            case 'jumlah_sesi':
                if ($isFullDay) return '-';
                $cnt = count($sessions);
                return (string) ($cnt > 0 ? $cnt : ($record->absenMasuk ? 1 : 0));
            case 'rincian_sesi':
                if ($isFullDay || empty($sessions)) return '-';
                $lines = [];
                foreach ($sessions as $s) {
                    $label = "Sesi {$s['sesi_ke']}: {$s['jam_masuk_short']}–{$s['jam_keluar_short']}";
                    if (!empty($s['is_cross_day'])) {
                        $label .= ' [Lintas Hari]';
                    }
                    if (!empty($s['is_auto_closed'])) {
                        $label .= ' (Auto-Close)';
                    } elseif (!empty($s['is_active'])) {
                        $label .= ' (Sedang Bekerja)';
                    } else {
                        $label .= " ({$s['duration_formatted']})";
                    }
                    $lines[] = $label;
                }
                return implode("\n", $lines);
            case 'waktu_masuk':
                if ($record->absenMasuk?->time_attendance) {
                    return Carbon::parse($record->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s');
                }
                return $isFullDay ? '-' : 'Belum Absen Masuk';
            case 'is_terlambat':
                return ($isFullDay || !$hasShift) ? '-' : $this->reportService->getLatenessData($record, $user)['teks'];
            case 'waktu_keluar':
                if ($isFullDay) return '-';
                if ($isActive) return 'Sedang Bekerja';
                if ($isKeluarAutoClosed) {
                    $hasPriorCompleted = count($sessions) > 1
                        && (!empty($record->work_time) && trim((string) $record->work_time) !== '00:00:00');
                    return $hasPriorCompleted ? 'Auto-Close (Sesi Terakhir)' : 'Auto-Close (Lupa Pulang)';
                }
                if ($record->absenKeluar?->time_attendance) {
                    $outCarbon = Carbon::parse($record->absenKeluar->time_attendance)->timezone($timezone);
                    $shiftDate = $record->tanggal ? Carbon::parse($record->tanggal)->timezone($timezone)->format('Y-m-d') : null;
                    $outStr = $outCarbon->format('H:i:s');
                    if ($shiftDate && $outCarbon->format('Y-m-d') !== $shiftDate) {
                        $outStr .= ' (' . $outCarbon->locale('id')->translatedFormat('d M') . ')';
                    }
                    return $outStr;
                }
                return 'Belum Absen Pulang';
            case 'is_pulang_cepat':
                if ($isFullDay || $isActive || $isKeluarAutoClosed || !$hasShift) return '-';
                return $this->reportService->getEarlyReturnData($record, $user, $timezone)['teks'];
            case 'durasi':
                if ($isFullDay) return '-';
                if ($isActive) {
                    return $record->work_time ? "{$record->work_time} (Sesi aktif)" : 'Sedang Bekerja';
                }
                if ($isKeluarAutoClosed && empty($record->work_time)) {
                    return '00:00:00';
                }
                return $this->reportService->calculateWorkDuration($record, $user, $timezone);
            case 'status':
                return $statusSummary;
            case 'keterangan_masuk':
                if ($record->absenMasuk?->desc) return $record->absenMasuk->desc;
                return $isFullDay ? ($timeOffMeta['reason'] ?? '-') : 'Belum Absen Masuk';
            case 'keterangan_keluar':
                if ($isFullDay || $isActive) return '-';
                if ($isKeluarAutoClosed) return 'Auto-Close (Lupa Absen Pulang)';
                if ($record->absenKeluar?->desc) return $record->absenKeluar->desc;
                return 'Belum Absen Pulang';
            case 'foto_masuk':
                if ($isFullDay) return '-';
                return $record->absenMasuk?->foto ? '' : '-';
            case 'foto_keluar':
                if ($isFullDay || $isActive || $isKeluarAutoClosed) return '-';
                return $record->absenKeluar?->foto ? '' : '-';
            case 'nama_jalan_masuk':
                if ($isFullDay) return '-';
                $cabang = $user?->employe?->cabang;
                $lat = $record->absenMasuk?->latitude;
                $lng = $record->absenMasuk?->longitude;
                if ($lat && $lng && $cabang?->latitude && $cabang?->longitude) {
                    $distance = $this->reportService->calculateDistance((float)$lat, (float)$lng, (float)$cabang->latitude, (float)$cabang->longitude);
                    if ($distance <= ($cabang->radius_meter ?? 100) && !empty($cabang->address)) return $cabang->address;
                }
                if (!empty($record->absenMasuk?->location_name)) return $record->absenMasuk->location_name;
                if ($lat && $lng) return "Lat: {$lat}, Long: {$lng}";
                return 'Belum Absen Masuk';
            case 'nama_jalan_keluar':
                if ($isFullDay || $isActive || $isKeluarAutoClosed) return '-';
                $cabang = $user?->employe?->cabang;
                $lat = $record->absenKeluar?->latitude;
                $lng = $record->absenKeluar?->longitude;
                if ($lat && $lng && $cabang?->latitude && $cabang?->longitude) {
                    $distance = $this->reportService->calculateDistance((float)$lat, (float)$lng, (float)$cabang->latitude, (float)$cabang->longitude);
                    if ($distance <= ($cabang->radius_meter ?? 100) && !empty($cabang->address)) return $cabang->address;
                }
                if (!empty($record->absenKeluar?->location_name)) return $record->absenKeluar->location_name;
                if ($lat && $lng) return "Lat: {$lat}, Long: {$lng}";
                return 'Belum Absen Pulang';
            case 'approve_by':
                if ($timeOffMeta['is_time_off'] ?? false) {
                    return $timeOffMeta['approved_by'] ?? ($record->updatedBy?->name ?? '-');
                }
                return $record->updatedBy?->name ?? '-';
            default:
                return '-';
        }
    }

    protected function resizeImage(string $sourcePath, int $maxSize = 80, int $quality = 65): ?string
    {
        if (!file_exists($sourcePath)) return null;
        if (!function_exists('imagecreatefromjpeg')) return $sourcePath;
        $info = @getimagesize($sourcePath);
        if (!$info) return null;
        $mime = $info['mime'];
        $width = $info[0];
        $height = $info[1];
        $ratio = min($maxSize / $width, $maxSize / $height);
        $newWidth = (int) max(1, $width * $ratio);
        $newHeight = (int) max(1, $height * $ratio);
        switch ($mime) {
            case 'image/jpeg':
                $src = @imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $src = @imagecreatefrompng($sourcePath);
                break;
            case 'image/gif':
                $src = @imagecreatefromgif($sourcePath);
                break;
            case 'image/webp':
                $src = @imagecreatefromwebp($sourcePath);
                break;
            default:
                return $sourcePath;
        }
        if (!$src) return $sourcePath;
        $dst = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        $tempPath = tempnam(sys_get_temp_dir(), 'thumb_');
        imagejpeg($dst, $tempPath, $quality);
        imagedestroy($src);
        imagedestroy($dst);
        return $tempPath;
    }

    protected function getColumnLetter(int $columnNumber): string
    {
        $letter = '';
        while ($columnNumber > 0) {
            $mod = ($columnNumber - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $columnNumber = (int) (($columnNumber - $mod) / 26);
        }
        return $letter;
    }
}

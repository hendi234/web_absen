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

    public function __construct(AbsensiReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    protected function resolveDivisionNamesLabel(array $divisionIds): string
    {
        if (empty($divisionIds)) {
            return 'Semua Divisi';
        }

        foreach (['divisions', 'divisi', 'departments'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'id')) {
                $nameCol = Schema::hasColumn($table, 'name')
                    ? 'name'
                    : (Schema::hasColumn($table, 'nama_divisi')
                        ? 'nama_divisi'
                        : (Schema::hasColumn($table, 'nama') ? 'nama' : null));

                if ($nameCol) {
                    $names = DB::table($table)
                        ->whereIn('id', $divisionIds)
                        ->orderBy($nameCol)
                        ->pluck($nameCol)
                        ->filter()
                        ->toArray();

                    if (!empty($names)) {
                        return implode(', ', $names);
                    }
                }
            }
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
            'updatedBy'
        ])
            ->where(function ($q) {
                $q->whereHas('user')
                    ->orWhereHas('absenMasuk.user')
                    ->orWhereHas('absenKeluar.user');
            });

        if ($fromDate) $query->whereDate('daily_attendance.tanggal', '>=', $fromDate);
        if ($toDate)   $query->whereDate('daily_attendance.tanggal', '<=', $toDate);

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

        if (!in_array((int) $authUser->id_roles, [1, 2])) {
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

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Absensi');

        $totalColumns = count($headers);
        $lastColumn   = $this->getColumnLetter($totalColumns);

        // HEADER & BRANDING
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'PT ARTHUR TEKNIK INDO PRIMA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(17)->getColor()->setRGB('1A56DB');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', 'LAPORAN ABSENSI HARIAN KARYAWAN');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('000000');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(21);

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

        foreach ($records as $record) {
            $user     = $record->user ?? $record->absenMasuk?->user ?? $record->absenKeluar?->user;
            $timezone = $user?->employe?->cabang?->timezone ?? config('app.timezone');
            $hasShift = $user?->employe?->shift ? true : false;
            $colIndex = 'A';

            $tanggalStr  = $record->tanggal ? Carbon::parse($record->tanggal)->timezone($timezone)->format('Y-m-d') : null;
            $timeOffMeta = $this->resolveTimeOffMeta($record, $user, $tanggalStr);
            $isFullDay   = $timeOffMeta['is_full_day_time_off'];

            $latenessData       = $this->reportService->getLatenessData($record, $user);
            $isTerlambat        = !$isFullDay && $latenessData['is_terlambat'];
            $earlyReturnData    = $this->reportService->getEarlyReturnData($record, $user, $timezone);
            $isPulangCepatColor = !$isFullDay && $earlyReturnData['is_pulang_cepat'];
            $statusSummary      = $this->resolveStatusSummary($record, $timeOffMeta, $latenessData, $earlyReturnData, $hasShift);

            // Ukuran font dasar lebih besar dan nyaman dibaca
            $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->getFont()->setSize(11);

            if ($isFullDay) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFBEB']]]);
            } elseif ($isTerlambat && $isPulangCepatColor && $hasShift) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC000']]]);
            } elseif ($isTerlambat) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC7CE']]]);
            } elseif ($isPulangCepatColor && $hasShift) {
                $sheet->getStyle("A{$rowIndex}:{$lastColumn}{$rowIndex}")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]]);
            }

            foreach ($selectedColumns as $col) {
                $value = $this->getColumnValue($col, $record, $user, $timeOffMeta, $statusSummary);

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
                    if ($timeOffMeta['is_time_off']) {
                        $sheet->getStyle($colIndex . $rowIndex)->applyFromArray(['font' => ['size' => 11.5, 'color' => ['rgb' => '92400E'], 'bold' => true]]);
                    } elseif ($isTerlambat) {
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
                        } else {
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
                    $fotoName = $photoColumns[$colIndex] === 'masuk' ? $record->absenMasuk?->foto : $record->absenKeluar?->foto;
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
            $alamatMasuk  = $this->getColumnValue('nama_jalan_masuk', $record, $user, $timeOffMeta, $statusSummary);
            $alamatKeluar = $this->getColumnValue('nama_jalan_keluar', $record, $user, $timeOffMeta, $statusSummary);
            $maxLines = max($maxLines, ceil(strlen($alamatMasuk) / 36), ceil(strlen($alamatKeluar) / 36));
            $ketMasuk  = $this->getColumnValue('keterangan_masuk', $record, $user, $timeOffMeta, $statusSummary);
            $ketKeluar = $this->getColumnValue('keterangan_keluar', $record, $user, $timeOffMeta, $statusSummary);
            $maxLines = max($maxLines, ceil(strlen($ketMasuk) / 24), ceil(strlen($ketKeluar) / 24));
            $pulangCepatTeks = $this->getColumnValue('is_pulang_cepat', $record, $user, $timeOffMeta, $statusSummary);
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

        if ($protectStructure) {
            $spreadsheet->getSecurity()->setLockWindows(true);
            $spreadsheet->getSecurity()->setLockStructure(true);
        }

        $infoSheet = $spreadsheet->createSheet();
        $infoSheet->setTitle('Info');
        $infoSheet->setCellValue('A1', 'LAPORAN ABSENSI HARIAN');
        $infoSheet->setCellValue('A3', 'Tanggal Export: ' . Carbon::now(config('app.timezone'))->translatedFormat('d M Y H:i:s'));
        $infoSheet->setCellValue('A4', 'Total Data: ' . $records->count() . ' records');
        $infoSheet->setCellValue('A5', 'Diexport oleh: ' . $authUser->name);
        $infoSheet->setCellValue('A6', 'Filter Jenis: ' . $jenisLabel);
        $infoSheet->setCellValue('A7', 'Filter Divisi: ' . $divisiLabel);
        $infoSheet->setCellValue('A8', 'Status: READ-ONLY - Tidak dapat diedit');
        $infoSheet->setCellValue('A10', 'Info: Kolom "Alamat Masuk" & "Alamat Pulang" bisa DIKLIK untuk membuka Google Maps.');
        $infoSheet->setCellValue('A11', 'Info: Foto absensi dan data terkunci - tidak dapat dihapus atau diedit.');
        $infoSheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 16]]);
        $infoSheet->getStyle('A10:A11')->applyFromArray(['font' => ['italic' => true, 'size' => 10.5, 'color' => ['rgb' => '666666']]]);
        $infoSheet->getColumnDimension('A')->setAutoSize(true);

        if ($protectSheet) $infoSheet->getProtection()->setSheet(true);

        $spreadsheet->setActiveSheetIndex(0);
        $writer   = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'export_') . '.xlsx';
        $writer->save($tempFile);

        return $tempFile;
    }

    protected function resolveStatusSummary(
        AbsensiHarian $record,
        array $timeOffMeta,
        array $latenessData,
        array $earlyReturnData,
        bool $hasShift
    ): string {
        if (!empty($timeOffMeta['is_full_day_time_off']) || !empty($timeOffMeta['is_partial_izin'])) {
            return (string) ($timeOffMeta['label'] ?? 'Time Off');
        }
        if (!empty($latenessData['is_terlambat'])) {
            return (string) ($latenessData['teks'] ?? 'Terlambat');
        }
        if (!empty($earlyReturnData['is_pulang_cepat']) && $hasShift) {
            return 'Pulang Cepat';
        }
        if ($record->absenMasuk?->time_attendance) {
            return 'Tepat Waktu';
        }
        return 'Belum Absen';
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
        $hasEmployeUserCol = Schema::hasColumn('employes', 'user_id');

        if (!$employeId && !$hasEmployeUserCol) {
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
            ->whereHas('employes', function ($q) use ($employeId, $hasEmployeUserCol, $user) {
                if ($employeId && $hasEmployeUserCol) {
                    $q->where(function ($sub) use ($employeId, $user) {
                        $sub->where('employes.id', $employeId)
                            ->orWhere('employes.user_id', $user->id);
                    });
                } elseif ($employeId) {
                    $q->where('employes.id', $employeId);
                } else {
                    $q->where('employes.user_id', $user->id);
                }
            })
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
            'waktu_masuk' => 'Waktu Masuk',
            'is_terlambat' => 'Keterlambatan',
            'waktu_keluar' => 'Waktu Pulang',
            'is_pulang_cepat' => 'Pulang Cepat',
            'foto_masuk' => 'Foto Masuk',
            'foto_keluar' => 'Foto Pulang',
            'durasi' => 'Durasi Kerja',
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
            'shift' => 18,
            'waktu_masuk' => 15,
            'is_terlambat' => 24,
            'waktu_keluar' => 15,
            'is_pulang_cepat' => 38,
            'foto_masuk' => 17,
            'foto_keluar' => 17,
            'durasi' => 16,
            'status' => 25,
            'keterangan_masuk' => 32,
            'keterangan_keluar' => 32,
            'nama_jalan_masuk' => 45,
            'nama_jalan_keluar' => 45,
            'approve_by' => 22,
        ];
    }

    protected function getWrapColumns(): array
    {
        return ['waktu_masuk', 'waktu_keluar', 'keterangan_masuk', 'keterangan_keluar', 'nama_jalan_masuk', 'nama_jalan_keluar', 'is_terlambat', 'is_pulang_cepat', 'status'];
    }

    protected function getDefaultColumns(): array
    {
        return ['nip', 'nama', 'jabatan', 'divisi', 'cabang', 'tanggal', 'shift', 'waktu_masuk', 'is_terlambat', 'waktu_keluar', 'is_pulang_cepat', 'durasi', 'status', 'keterangan_masuk', 'keterangan_keluar', 'nama_jalan_masuk', 'nama_jalan_keluar'];
    }

    protected function getColumnValue(
        string $column,
        object $record,
        ?object $user,
        array $timeOffMeta = [],
        string $statusSummary = '-'
    ): string {
        $timezone  = $user?->employe?->cabang?->timezone ?? config('app.timezone');
        $isFullDay = $timeOffMeta['is_full_day_time_off'] ?? false;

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
            case 'waktu_masuk':
                if ($record->absenMasuk?->time_attendance) {
                    return Carbon::parse($record->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s');
                }
                return $isFullDay ? '-' : 'Belum Absen Masuk';
            case 'is_terlambat':
                return $isFullDay ? '-' : $this->reportService->getLatenessData($record, $user)['teks'];
            case 'waktu_keluar':
                if ($record->absenKeluar?->time_attendance) {
                    return Carbon::parse($record->absenKeluar->time_attendance)->timezone($timezone)->format('H:i:s');
                }
                return $isFullDay ? '-' : 'Belum Absen Pulang';
            case 'is_pulang_cepat':
                return $isFullDay ? '-' : $this->reportService->getEarlyReturnData($record, $user, $timezone)['teks'];
            case 'durasi':
                return $isFullDay ? '-' : $this->reportService->calculateWorkDuration($record, $user, $timezone);
            case 'status':
                return $statusSummary;
            case 'keterangan_masuk':
                if ($record->absenMasuk?->desc) return $record->absenMasuk->desc;
                return $isFullDay ? ($timeOffMeta['reason'] ?? '-') : 'Belum Absen Masuk';
            case 'keterangan_keluar':
                if ($record->absenKeluar?->desc) return $record->absenKeluar->desc;
                return $isFullDay ? '-' : 'Belum Absen Pulang';
            case 'foto_masuk':
                if ($isFullDay) return '-';
                return $record->absenMasuk?->foto ? '' : '-';
            case 'foto_keluar':
                if ($isFullDay) return '-';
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
                if ($isFullDay) return '-';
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

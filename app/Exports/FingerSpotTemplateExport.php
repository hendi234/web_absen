<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class FingerSpotTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new class implements FromArray, WithTitle, ShouldAutoSize {
                public function title(): string
                {
                    return 'Format Rekap Harian';
                }

                public function array(): array
                {
                    return [
                        ['PIN', 'NIP', 'Nama', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                        ['1001', '20260001', 'Budi Santoso', '2026-12-10', '08:00:00', '17:00:00'],
                        ['1002', '20260002', 'Siti Aminah (Shift Malam)', '2026-12-10', '22:00:00', '06:00:00'],
                    ];
                }
            },
            new class implements FromArray, WithTitle, ShouldAutoSize {
                public function title(): string
                {
                    return 'Format Raw Scan Log';
                }

                public function array(): array
                {
                    return [
                        ['PIN', 'NIP', 'Nama', 'Tanggal', 'Jam', 'Status'],
                        ['1001', '20260001', 'Budi Santoso', '2026-12-10', '08:00:00', 'In'],
                        ['1001', '20260001', 'Budi Santoso', '2026-12-10', '17:02:00', 'Out'],
                        ['1002', '20260002', 'Siti Aminah', '2026-12-10', '22:00:00', ''],
                        ['1002', '20260002', 'Siti Aminah', '2026-12-11', '06:05:00', ''],
                    ];
                }
            },
        ];
    }
}

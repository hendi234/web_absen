<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class StorageManagementService
{
    private const DATE_FOLDER_REGEX = '/^\d{4}-\d{2}-\d{2}$/';
    private const MONTH_REGEX = '/^\d{4}-\d{2}$/';

    public function getDiskSummary(): array
    {
        $path = storage_path();
        $totalBytes = (float) (@disk_total_space($path) ?: 0);
        $freeBytes = (float) (@disk_free_space($path) ?: 0);
        $usedBytes = max(0, $totalBytes - $freeBytes);
        $usedPercent = $totalBytes > 0 ? (int) round(($usedBytes / $totalBytes) * 100) : 0;
        $usedPercent = max(0, min(100, $usedPercent));

        return [
            'total_gb' => round($totalBytes / (1024 ** 3), 2),
            'used_gb' => round($usedBytes / (1024 ** 3), 2),
            'free_gb' => round($freeBytes / (1024 ** 3), 2),
            'used_percent' => $usedPercent,
            'status' => $usedPercent >= 85 ? 'critical' : ($usedPercent >= 70 ? 'warning' : 'healthy'),
        ];
    }

    public function getCategoryBreakdown(): array
    {
        $publicRoot = Storage::disk('public')->path('');

        $attendance = $this->scanAttendanceMonthly($publicRoot . DIRECTORY_SEPARATOR . 'absensi_images');
        $attachments = $this->sumDirectories([
            $publicRoot . DIRECTORY_SEPARATOR . 'requests',
            $publicRoot . DIRECTORY_SEPARATOR . 'overtime',
            $publicRoot . DIRECTORY_SEPARATOR . 'request_photos',
            $publicRoot . DIRECTORY_SEPARATOR . 'request-photos',
        ]);
        $announcements = $this->sumDirectories([
            $publicRoot . DIRECTORY_SEPARATOR . 'pengumuman',
        ]);
        $protected = $this->sumDirectories([
            $publicRoot . DIRECTORY_SEPARATOR . 'karyawan',
            $publicRoot . DIRECTORY_SEPARATOR . 'karyawan_images',
            $publicRoot . DIRECTORY_SEPARATOR . 'faces',
        ]);

        $tempDirs = $this->sumDirectories([
            $publicRoot . DIRECTORY_SEPARATOR . 'filament_exports',
            $publicRoot . DIRECTORY_SEPARATOR . 'livewire-tmp',
            storage_path('app/temp'),
        ]);
        $logFile = storage_path('logs/laravel.log');
        $logBytes = File::exists($logFile) ? (int) File::size($logFile) : 0;

        $tempTotalBytes = $tempDirs['bytes'] + $logBytes;
        $tempTotalFiles = $tempDirs['files'] + ($logBytes > 0 ? 1 : 0);

        return [
            'categories' => [
                [
                    'key' => 'absensi_images',
                    'label' => 'Foto Absensi (Masuk & Keluar)',
                    'paths' => 'storage/app/public/absensi_images/',
                    'files' => $attendance['total_files'],
                    'bytes' => $attendance['total_bytes'],
                    'size_human' => $this->formatBytes($attendance['total_bytes']),
                    'protected' => false,
                ],
                [
                    'key' => 'attachments',
                    'label' => 'Lampiran Cuti, Izin & Lembur',
                    'paths' => 'requests/, overtime/, request_photos/',
                    'files' => $attachments['files'],
                    'bytes' => $attachments['bytes'],
                    'size_human' => $this->formatBytes($attachments['bytes']),
                    'protected' => false,
                ],
                [
                    'key' => 'pengumuman',
                    'label' => 'Media Pengumuman',
                    'paths' => 'storage/app/public/pengumuman/',
                    'files' => $announcements['files'],
                    'bytes' => $announcements['bytes'],
                    'size_human' => $this->formatBytes($announcements['bytes']),
                    'protected' => false,
                ],
                [
                    'key' => 'temp_logs',
                    'label' => 'File Sementara & Log Aplikasi',
                    'paths' => 'filament_exports/, livewire-tmp/, laravel.log',
                    'files' => $tempTotalFiles,
                    'bytes' => $tempTotalBytes,
                    'size_human' => $this->formatBytes($tempTotalBytes),
                    'log_size_human' => $this->formatBytes($logBytes),
                    'protected' => false,
                ],
                [
                    'key' => 'protected',
                    'label' => 'Foto Profil & Data Wajah Karyawan',
                    'paths' => 'karyawan/, karyawan_images/, faces/',
                    'files' => $protected['files'],
                    'bytes' => $protected['bytes'],
                    'size_human' => $this->formatBytes($protected['bytes']),
                    'protected' => true,
                ],
            ],
            'monthly_attendance' => $attendance['months'],
            'available_months' => array_column($attendance['months'], 'month'),
        ];
    }

    public function resolveMonthRange(?string $preset, ?string $fromMonth, ?string $toMonth): array
    {
        if ($preset === '12m') {
            return [
                'from' => '2000-01',
                'to' => Carbon::now()->subMonths(12)->format('Y-m'),
                'label' => 'Lebih lama dari 1 Tahun (s.d. ' . Carbon::now()->subMonths(12)->format('Y-m') . ')',
            ];
        }

        if ($preset === '6m') {
            return [
                'from' => '2000-01',
                'to' => Carbon::now()->subMonths(6)->format('Y-m'),
                'label' => 'Lebih lama dari 6 Bulan (s.d. ' . Carbon::now()->subMonths(6)->format('Y-m') . ')',
            ];
        }

        $from = ($fromMonth && preg_match(self::MONTH_REGEX, $fromMonth)) ? $fromMonth : null;
        $to = ($toMonth && preg_match(self::MONTH_REGEX, $toMonth)) ? $toMonth : null;

        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from,
            'to' => $to,
            'label' => ($from && $to) ? "{$from} s.d. {$to}" : ($from ? "Mulai {$from}" : ($to ? "Sampai {$to}" : 'Belum dipilih')),
        ];
    }

    public function previewAttendanceCleanup(?string $fromMonth, ?string $toMonth): array
    {
        $matchedDirs = $this->findAttendanceDateDirsInRange($fromMonth, $toMonth);
        $totalFiles = 0;
        $totalBytes = 0;

        foreach ($matchedDirs as $dirInfo) {
            $stats = $this->sumDirectory($dirInfo['path']);
            $totalFiles += $stats['files'];
            $totalBytes += $stats['bytes'];
        }

        return [
            'folders_count' => count($matchedDirs),
            'files_count' => $totalFiles,
            'bytes' => $totalBytes,
            'mb' => round($totalBytes / (1024 * 1024), 2),
            'size_human' => $this->formatBytes($totalBytes),
            'folders' => array_column($matchedDirs, 'name'),
        ];
    }

    public function createAttendanceZipArchive(?string $fromMonth, ?string $toMonth): ?string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $matchedDirs = $this->findAttendanceDateDirsInRange($fromMonth, $toMonth);
        if (empty($matchedDirs)) {
            return null;
        }

        $tempDir = storage_path('app/temp');
        if (!File::isDirectory($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $rangeTag = ($fromMonth ?: 'awal') . '_sd_' . ($toMonth ?: 'akhir');
        $zipPath = $tempDir . DIRECTORY_SEPARATOR . 'arsip_absensi_' . $rangeTag . '_' . now()->format('Ymd_His') . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat file arsip ZIP.');
        }

        $addedFiles = 0;
        foreach ($matchedDirs as $dirInfo) {
            foreach (File::allFiles($dirInfo['path']) as $file) {
                $localName = $dirInfo['name'] . '/' . $file->getFilename();
                $zip->addFile($file->getRealPath(), $localName);
                $addedFiles++;
            }
        }

        $zip->close();

        if ($addedFiles === 0) {
            @unlink($zipPath);
            return null;
        }

        return $zipPath;
    }

    public function deleteAttendanceRange(?string $fromMonth, ?string $toMonth): array
    {
        $matchedDirs = $this->findAttendanceDateDirsInRange($fromMonth, $toMonth);
        $foldersDeleted = 0;
        $filesDeleted = 0;
        $bytesFreed = 0;

        foreach ($matchedDirs as $dirInfo) {
            $stats = $this->sumDirectory($dirInfo['path']);
            if (File::deleteDirectory($dirInfo['path'])) {
                $foldersDeleted++;
                $filesDeleted += $stats['files'];
                $bytesFreed += $stats['bytes'];
            }
        }

        return [
            'folders_deleted' => $foldersDeleted,
            'files_deleted' => $filesDeleted,
            'bytes_freed' => $bytesFreed,
            'mb_freed' => round($bytesFreed / (1024 * 1024), 2),
            'size_human' => $this->formatBytes($bytesFreed),
        ];
    }

    public function cleanTempAndLogs(bool $clearLaravelLog = true): array
    {
        $publicRoot = Storage::disk('public')->path('');
        $targets = [
            $publicRoot . DIRECTORY_SEPARATOR . 'filament_exports',
            $publicRoot . DIRECTORY_SEPARATOR . 'livewire-tmp',
            storage_path('app/temp'),
        ];

        $filesDeleted = 0;
        $bytesFreed = 0;

        foreach ($targets as $dir) {
            if (!File::isDirectory($dir)) {
                continue;
            }

            foreach (File::allFiles($dir) as $file) {
                $size = $file->getSize();
                if (@unlink($file->getRealPath())) {
                    $filesDeleted++;
                    $bytesFreed += $size;
                }
            }

            foreach (File::directories($dir) as $subDir) {
                if (count(File::allFiles($subDir)) === 0) {
                    File::deleteDirectory($subDir);
                }
            }
        }

        if ($clearLaravelLog) {
            $logFile = storage_path('logs/laravel.log');
            if (File::exists($logFile)) {
                $logSize = (int) File::size($logFile);
                if ($logSize > 0 && @file_put_contents($logFile, '') !== false) {
                    $filesDeleted++;
                    $bytesFreed += $logSize;
                }
            }
        }

        return [
            'files_deleted' => $filesDeleted,
            'bytes_freed' => $bytesFreed,
            'mb_freed' => round($bytesFreed / (1024 * 1024), 2),
            'size_human' => $this->formatBytes($bytesFreed),
        ];
    }

    public function recordAuditLog(?User $user, string $action, string $description, array $meta = []): void
    {
        try {
            if (!Schema::hasTable('audit_logs')) {
                return;
            }

            $columns = Schema::getColumnListing('audit_logs');
            $candidate = [
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'action' => $action,
                'module' => 'storage_management',
                'description' => $description,
                'details' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'metadata' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $payload = array_intersect_key($candidate, array_flip($columns));
            if (!empty($payload)) {
                DB::table('audit_logs')->insert($payload);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menulis audit_logs storage cleanup: ' . $e->getMessage());
        }
    }

    public function formatBytes(int|float $bytes): string
    {
        if ($bytes >= 1024 ** 3) {
            return round($bytes / (1024 ** 3), 2) . ' GB';
        }
        if ($bytes >= 1024 ** 2) {
            return round($bytes / (1024 ** 2), 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return ((int) $bytes) . ' B';
    }

    private function findAttendanceDateDirsInRange(?string $fromMonth, ?string $toMonth): array
    {
        if (!$fromMonth && !$toMonth) {
            return [];
        }

        $basePath = Storage::disk('public')->path('absensi_images');
        if (!File::isDirectory($basePath)) {
            return [];
        }

        $matched = [];
        foreach (File::directories($basePath) as $dirPath) {
            $folderName = basename($dirPath);
            if (!preg_match(self::DATE_FOLDER_REGEX, $folderName)) {
                continue;
            }

            $ym = substr($folderName, 0, 7);
            if ($fromMonth && $ym < $fromMonth) {
                continue;
            }
            if ($toMonth && $ym > $toMonth) {
                continue;
            }

            $matched[] = [
                'name' => $folderName,
                'month' => $ym,
                'path' => $dirPath,
            ];
        }

        usort($matched, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $matched;
    }

    private function scanAttendanceMonthly(string $basePath): array
    {
        $totalFiles = 0;
        $totalBytes = 0;
        $byMonth = [];

        if (!File::isDirectory($basePath)) {
            return ['total_files' => 0, 'total_bytes' => 0, 'months' => []];
        }

        foreach (File::directories($basePath) as $dirPath) {
            $name = basename($dirPath);
            $stats = $this->sumDirectory($dirPath);
            $totalFiles += $stats['files'];
            $totalBytes += $stats['bytes'];

            if (preg_match(self::DATE_FOLDER_REGEX, $name)) {
                $ym = substr($name, 0, 7);
                if (!isset($byMonth[$ym])) {
                    $byMonth[$ym] = ['month' => $ym, 'folders' => 0, 'files' => 0, 'bytes' => 0];
                }
                $byMonth[$ym]['folders']++;
                $byMonth[$ym]['files'] += $stats['files'];
                $byMonth[$ym]['bytes'] += $stats['bytes'];
            }
        }

        // Hitung juga file langsung di root absensi_images (jika ada)
        foreach (File::files($basePath) as $file) {
            $totalFiles++;
            $totalBytes += $file->getSize();
        }

        krsort($byMonth);
        $months = array_values(array_map(function ($row) {
            $row['size_human'] = $this->formatBytes($row['bytes']);
            return $row;
        }, $byMonth));

        return [
            'total_files' => $totalFiles,
            'total_bytes' => $totalBytes,
            'months' => $months,
        ];
    }

    private function sumDirectories(array $paths): array
    {
        $files = 0;
        $bytes = 0;
        foreach ($paths as $path) {
            $s = $this->sumDirectory($path);
            $files += $s['files'];
            $bytes += $s['bytes'];
        }
        return ['files' => $files, 'bytes' => $bytes];
    }

    private function sumDirectory(string $path): array
    {
        if (!File::isDirectory($path)) {
            return ['files' => 0, 'bytes' => 0];
        }

        $files = 0;
        $bytes = 0;
        foreach (File::allFiles($path) as $file) {
            $files++;
            $bytes += $file->getSize();
        }
        return ['files' => $files, 'bytes' => $bytes];
    }
}

<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StorageManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        protected StorageManagementService $storageService
    ) {}

    public function index(): View
    {
        $disk = $this->storageService->getDiskSummary();
        $breakdown = $this->storageService->getCategoryBreakdown();

        return view('superadmin.backup.index', [
            'disk' => $disk,
            'categories' => $breakdown['categories'],
            'monthlyAttendance' => $breakdown['monthly_attendance'],
            'availableMonths' => $breakdown['available_months'],
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preset' => 'nullable|in:custom,6m,12m',
            'from_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'to_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $range = $this->storageService->resolveMonthRange(
            $validated['preset'] ?? 'custom',
            $validated['from_month'] ?? null,
            $validated['to_month'] ?? null
        );

        $preview = $this->storageService->previewAttendanceCleanup($range['from'], $range['to']);

        return response()->json([
            'success' => true,
            'range' => $range,
            'preview' => $preview,
        ]);
    }

    public function downloadArchive(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'preset' => 'nullable|in:custom,6m,12m',
            'from_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'to_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $range = $this->storageService->resolveMonthRange(
            $validated['preset'] ?? 'custom',
            $validated['from_month'] ?? null,
            $validated['to_month'] ?? null
        );

        @set_time_limit(180);

        try {
            $zipPath = $this->storageService->createAttendanceZipArchive($range['from'], $range['to']);
        } catch (\Throwable $e) {
            return redirect()->route('superadmin.backup.index')->with('error', $e->getMessage());
        }

        if (!$zipPath) {
            return redirect()->route('superadmin.backup.index')->with('warning', 'Tidak ada foto absensi pada rentang bulan yang dipilih untuk diarsipkan.');
        }

        /** @var User|null $user */
        $user = Auth::user();
        $this->storageService->recordAuditLog(
            $user,
            'storage_archive_download',
            "SuperAdmin mengunduh arsip ZIP foto absensi ({$range['label']}).",
            ['range' => $range, 'file' => basename($zipPath)]
        );

        return response()->download($zipPath, basename($zipPath))->deleteFileAfterSend(true);
    }

    public function cleanupAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preset' => 'nullable|in:custom,6m,12m',
            'from_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'to_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'password' => 'required|string',
            'confirm_word' => 'required|string',
        ]);

        /** @var User|null $user */
        $user = Auth::user();
        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return redirect()->route('superadmin.backup.index')
                ->with('error', 'Password SuperAdmin tidak sesuai. Penghapusan dibatalkan.');
        }

        if (strtoupper(trim($validated['confirm_word'])) !== 'HAPUS') {
            return redirect()->route('superadmin.backup.index')
                ->with('error', 'Kata konfirmasi harus diisi tepat "HAPUS". Penghapusan dibatalkan.');
        }

        $range = $this->storageService->resolveMonthRange(
            $validated['preset'] ?? 'custom',
            $validated['from_month'] ?? null,
            $validated['to_month'] ?? null
        );

        if (!$range['from'] && !$range['to']) {
            return redirect()->route('superadmin.backup.index')
                ->with('warning', 'Silakan pilih rentang bulan atau preset umur file terlebih dahulu.');
        }

        $result = $this->storageService->deleteAttendanceRange($range['from'], $range['to']);

        $this->storageService->recordAuditLog(
            $user,
            'storage_cleanup_attendance',
            "Menghapus permanen {$result['files_deleted']} foto absensi ({$result['folders_deleted']} folder tanggal, {$result['size_human']}) untuk rentang {$range['label']}.",
            array_merge(['range' => $range], $result)
        );

        if ($result['files_deleted'] === 0 && $result['folders_deleted'] === 0) {
            return redirect()->route('superadmin.backup.index')
                ->with('warning', "Tidak ada folder foto absensi yang ditemukan untuk rentang {$range['label']}.");
        }

        return redirect()->route('superadmin.backup.index')
            ->with('success', "Berhasil menghapus {$result['files_deleted']} foto absensi ({$result['folders_deleted']} folder tanggal) dan membebaskan ruang {$result['size_human']}.");
    }

    public function cleanupTempLogs(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => 'required|string',
            'confirm_word' => 'required|string',
            'clear_laravel_log' => 'nullable|boolean',
        ]);

        /** @var User|null $user */
        $user = Auth::user();
        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return redirect()->route('superadmin.backup.index')
                ->with('error', 'Password SuperAdmin tidak sesuai. Pembersihan dibatalkan.');
        }

        if (strtoupper(trim($validated['confirm_word'])) !== 'HAPUS') {
            return redirect()->route('superadmin.backup.index')
                ->with('error', 'Kata konfirmasi harus diisi tepat "HAPUS". Pembersihan dibatalkan.');
        }

        $clearLog = $request->boolean('clear_laravel_log', true);
        $result = $this->storageService->cleanTempAndLogs($clearLog);

        $this->storageService->recordAuditLog(
            $user,
            'storage_cleanup_temp_logs',
            "Membersihkan {$result['files_deleted']} file sementara/log ({$result['size_human']}).",
            array_merge(['clear_laravel_log' => $clearLog], $result)
        );

        return redirect()->route('superadmin.backup.index')
            ->with('success', "Berhasil membersihkan {$result['files_deleted']} file sementara/log dan membebaskan ruang {$result['size_human']}.");
    }
}

<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// --- IMPORT CONTROLLER AUTH & UMUM ---
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shared\FaceRegistrationController;

// --- IMPORT CONTROLLER SHARED ---
use App\Http\Controllers\Shared\AbsensiController as SharedAbsensiController;
use App\Http\Controllers\Shared\OutOfRadiusApprovalController;
use App\Http\Controllers\Shared\TimeOffController as SharedTimeOffController;
use App\Http\Controllers\Shared\OvertimeController as SharedOvertimeController;
use App\Http\Controllers\Shared\KalenderController;
use App\Http\Controllers\Shared\PengumumanController as SharedPengumumanController;
use App\Http\Controllers\Shared\ReimbursementController as SharedReimbursementController;
use App\Http\Controllers\Shared\KasbonController as SharedKasbonController;
use App\Http\Controllers\Shared\SlipGajiController;

// --- IMPORT CONTROLLER KARYAWAN ---
use App\Http\Controllers\Karyawan\DashboardController as KaryawanDashboardController;

// --- IMPORT CONTROLLER ATASAN ---
use App\Http\Controllers\Atasan\DashboardController as AtasanDashboardController;
use App\Http\Controllers\Atasan\TimeOffApprovalController as AtasanTimeOffApprovalController;
use App\Http\Controllers\Atasan\OvertimeApprovalController as AtasanOvertimeApprovalController;
use App\Http\Controllers\Atasan\MonitoringController;
use App\Http\Controllers\Atasan\FinanceApprovalController as AtasanFinanceApprovalController;

// --- IMPORT CONTROLLER MANAGEMENT ---
use App\Http\Controllers\Management\DashboardController as ManagementDashboardController;
use App\Http\Controllers\Management\ApprovalController as ManagementApprovalController;
use App\Http\Controllers\Management\TimeOffApprovalController as ManagementTimeOffApprovalController;
use App\Http\Controllers\Management\OvertimeApprovalController as ManagementOvertimeApprovalController;
use App\Http\Controllers\Management\FinanceApprovalController as ManagementFinanceApprovalController;
use App\Http\Controllers\Management\LaporanPayrollController;
use App\Http\Controllers\Management\LaporanKeuanganController as ManagementLaporanKeuanganController;

// --- IMPORT CONTROLLER ADMIN HRD ---
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\CabangController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\PengumumanController;
use App\Http\Controllers\Admin\RekapAbsensiController;
use App\Http\Controllers\Admin\TimeOffMonitoringController;
use App\Http\Controllers\Admin\OvertimeMonitoringController;
use App\Http\Controllers\Admin\KomponenGajiController;
use App\Http\Controllers\Admin\PayrollController;

// --- IMPORT CONTROLLER FINANCE ---
use App\Http\Controllers\Finance\DashboardController as FinanceDashboardController;
use App\Http\Controllers\Finance\PayrollExecutionController;
use App\Http\Controllers\Finance\ReimbursementController as FinanceReimbursementController;
use App\Http\Controllers\Finance\KasbonController as FinanceKasbonController;
use App\Http\Controllers\Finance\LaporanPajakController;
use App\Http\Controllers\Finance\LaporanKeuanganController as FinanceLaporanKeuanganController;

// --- IMPORT CONTROLLER SUPERADMIN ---
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\ApprovalRouteController;
use App\Http\Controllers\SuperAdmin\RecycleBinController;
use App\Http\Controllers\SuperAdmin\RoleController;
use App\Http\Controllers\SuperAdmin\UserController;
use App\Http\Controllers\SuperAdmin\SettingController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\BackupController;


/*
|--------------------------------------------------------------------------
| ROOT & LOGIN SYSTEM
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect('/login');
});
Route::get('/login', function () {
    return view('auth.login');
})->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->get('/dashboard', function () {
    // Satu sumber kebenaran: User::dashboardRouteName() (sama dengan redirect pasca-login)
    $user = Auth::user();
    $dashboardRoute = $user instanceof User ? $user->dashboardRouteName() : null;

    if ($dashboardRoute === null) {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    }

    return redirect()->route($dashboardRoute);
})->name('dashboard');

Route::middleware('auth')->get('/keep-alive', function () {
    return response()->json([
        'ok' => true,
        'csrf_token' => csrf_token(),
    ], 200, [
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
    ]);
})->name('keep-alive');


/*
|--------------------------------------------------------------------------
| GLOBAL PROFILE (SEMUA ROLE 1-6 BISA AKSES)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/change-password', [ProfileController::class, 'changePassword'])->name('profile.change-password');
    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');

    // Khusus Role 3 & 4 (Atasan & Karyawan): Daftar Wajah
    Route::middleware('role:3,4')->group(function () {
        Route::get('/profile/register-face', [FaceRegistrationController::class, 'showRegisterFace'])->name('profile.register-face');
        Route::post('/profile/register-face', [FaceRegistrationController::class, 'storeRegisterFace'])->name('profile.register-face.store');
    });
});


/*
|--------------------------------------------------------------------------
| 1. SHARED / SELF-SERVICE (HANYA ROLE 3 & 4)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:3,4'])->group(function () {
    // Absensi
    Route::prefix('absensi')->name('shared.absensi.')->group(function () {
        Route::get('/', [SharedAbsensiController::class, 'index'])->name('index');
        Route::get('/form-masuk', [SharedAbsensiController::class, 'formAbsenMasuk'])->name('form-masuk');
        Route::post('/absen-masuk', [SharedAbsensiController::class, 'absenMasuk'])->name('absen-masuk');
        Route::get('/form-keluar', [SharedAbsensiController::class, 'formAbsenKeluar'])->name('form-keluar');
        Route::post('/absen-keluar', [SharedAbsensiController::class, 'absenKeluar'])->name('absen-keluar');
        Route::get('/history', [SharedAbsensiController::class, 'history'])->name('history');
        Route::get('/detail/{id}', [SharedAbsensiController::class, 'detail'])->name('detail');
    });

    // Time Off (Cuti / Izin) — Terpisah dari Lembur
    Route::prefix('time-off')->name('shared.time-off.')->controller(SharedTimeOffController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/store', 'store')->name('store.alt');
        Route::get('/{id}', 'show')->name('show');
        Route::get('/{id}/edit', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::delete('/{id}', 'destroy')->name('destroy');
    });

    // Lembur (Overtime) — Terpisah dari Time Off (Hanya Role 3 & 4)
    Route::prefix('overtime')->name('shared.overtime.')->controller(SharedOvertimeController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/store', 'store')->name('store.alt');
        Route::get('/{id}', 'show')->name('show');
        Route::delete('/{id}', 'destroy')->name('destroy');
    });

    // Fallback redirect untuk akses lama /request -> arahkan ke time-off atau overtime
    Route::prefix('request')->name('shared.request.')->group(function () {
        Route::get('/', function () {
            return redirect()->route('shared.time-off.index');
        })->name('index');
        Route::get('/create', function () {
            $type = request('type');
            return $type === 'lembur'
                ? redirect()->route('shared.overtime.create')
                : redirect()->route('shared.time-off.create');
        })->name('create');
    });

    // Rembes & Kasbon
    Route::resource('reimbursement', SharedReimbursementController::class)->names('shared.reimbursement');
    Route::resource('kasbon', SharedKasbonController::class)->names('shared.kasbon');

    // Slip Gaji
    Route::get('/slip-gaji', [SlipGajiController::class, 'index'])->name('shared.slip-gaji.index');
    Route::get('/slip-gaji/{id}', [SlipGajiController::class, 'show'])->name('shared.slip-gaji.show');

    // Kalender & Pengumuman
    Route::get('/kalender', [KalenderController::class, 'index'])->name('shared.kalender.index');
    Route::get('/pengumuman', [SharedPengumumanController::class, 'index'])->name('shared.pengumuman.index');
    Route::get('/pengumuman/{id}', [SharedPengumumanController::class, 'show'])->name('shared.pengumuman.show');
});


/*
|--------------------------------------------------------------------------
| 2. KARYAWAN (ROLE 4)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:4'])->prefix('karyawan')->name('karyawan.')->group(function () {
    Route::get('/dashboard', [KaryawanDashboardController::class, 'index'])->name('dashboard');
});


/*
|--------------------------------------------------------------------------
| 3. ATASAN (ROLE 3)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:3'])->prefix('atasan')->name('atasan.')->group(function () {
    Route::get('/dashboard', [AtasanDashboardController::class, 'index'])->name('dashboard');
    Route::get('/chart-data', [AtasanDashboardController::class, 'getChartData'])->name('chart-data');

    // Quick Approve / Reject dari Dashboard Atasan
    Route::post('/approve/{id}', [AtasanDashboardController::class, 'approveRequest'])->name('approve');
    Route::post('/reject/{id}', [AtasanDashboardController::class, 'rejectRequest'])->name('reject');

    // Persetujuan Level 1 - Time Off
    Route::prefix('time-off-approval')->name('time-off-approval.')->controller(AtasanTimeOffApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/reset', 'reset')->name('reset');
    });

    // Persetujuan Level 1 - Lembur
    Route::prefix('overtime-approval')->name('overtime-approval.')->controller(AtasanOvertimeApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/reset', 'reset')->name('reset');
    });

    // Persetujuan Absen Luar Radius GPS (Tim/Divisi Atasan)
    Route::prefix('out-of-radius-approval')->name('out-of-radius-approval.')->controller(OutOfRadiusApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/sessions/{inId}/approve', 'approveSession')->name('session.approve');
        Route::post('/{id}/sessions/{inId}/reject', 'rejectSession')->name('session.reject');
    });

    // Persetujuan Level 1 (Fallback / Alias)
    Route::prefix('approval')->name('approval.')->group(function () {
        Route::get('/', function () {
            return redirect()->route('atasan.time-off-approval.index');
        })->name('index');
    });

    Route::prefix('finance-approval')->name('finance-approval.')->controller(AtasanFinanceApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
    });

    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/{id}', [MonitoringController::class, 'detail'])->name('monitoring.detail');
});


/*
|--------------------------------------------------------------------------
| 4. MANAGEMENT / OWNER (ROLE 5 & 105)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:5,105,management,owner'])->prefix('management')->name('management.')->group(function () {
    Route::get('/dashboard', [ManagementDashboardController::class, 'index'])->name('dashboard');
    Route::get('/chart-data', [ManagementDashboardController::class, 'getChartData'])->name('chart-data');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');

    // ACC Final Time Off (Owner Utama & Owner BD)
    Route::prefix('time-off-approval')->name('time-off-approval.')->controller(ManagementTimeOffApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/reset', 'reset')->name('reset');
    });

    // ACC Final Lembur (Owner Utama & Owner BD)
    Route::prefix('overtime-approval')->name('overtime-approval.')->controller(ManagementOvertimeApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/reset', 'reset')->name('reset');
    });

    // ACC Final Time Off & Lembur (Approval Legacy / Alias)
    Route::prefix('approval')->name('approval.')->controller(ManagementApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/time-off', 'timeOffIndex')->name('time-off.index');
        Route::get('/overtime', 'overtimeIndex')->name('overtime.index');
        Route::get('/{id}', 'show')->name('show');
        Route::put('/{id}/approve', 'approve')->name('approve');
        Route::put('/{id}/reject', 'reject')->name('reject');
        Route::put('/{id}/reset', 'reset')->name('reset');
        Route::post('/{id}/approve', 'approve')->name('approve.post');
        Route::post('/{id}/reject', 'reject')->name('reject.post');
    });

    // ACC Rembes & Kasbon (Finance Approval)
    Route::prefix('finance-approval')->name('finance-approval.')->controller(ManagementFinanceApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
    });

    // Verifikasi Payroll
    Route::prefix('payroll')->name('payroll.')->controller(LaporanPayrollController::class)->middleware('permission:payroll')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
    });

    Route::get('/laporan/rekap-absensi', [ManagementDashboardController::class, 'laporanAbsensi'])->name('laporan.rekap-absensi');
    Route::get('/laporan/keuangan', [ManagementLaporanKeuanganController::class, 'index'])->name('laporan.keuangan');

    // Route Tambahan Absensi untuk Management
    Route::get('/absensi', [RekapAbsensiController::class, 'index'])->name('absensi.index');
    Route::get('/absensi/{id}', [RekapAbsensiController::class, 'show'])->name('absensi.show');
    Route::delete('/absensi/{id}', [RekapAbsensiController::class, 'destroy'])->name('absensi.destroy');

    // Approval Absen Luar Radius GPS (Management)
    Route::prefix('out-of-radius-approval')->name('out-of-radius-approval.')->controller(OutOfRadiusApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/sessions/{inId}/approve', 'approveSession')->name('session.approve');
        Route::post('/{id}/sessions/{inId}/reject', 'rejectSession')->name('session.reject');
    });
    Route::post('/absensi/export', [RekapAbsensiController::class, 'export'])->name('absensi.export');
});


/*
|--------------------------------------------------------------------------
| 5. ADMIN HRD (ROLE 2 & SUPERADMIN 1,101) - DENGAN PERMISSION PER MODUL
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:2,1,101'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/chart-data', [AdminDashboardController::class, 'getChartData'])->name('chart-data');

    Route::resource('employees', EmployeeController::class)->middleware('permission:employees');
    Route::resource('divisions', DivisionController::class)->middleware('permission:master_data');
    Route::resource('cabang', CabangController::class)->middleware('permission:master_data');
    Route::resource('shift', ShiftController::class)->middleware('permission:master_data');
    Route::resource('holiday', HolidayController::class)->middleware('permission:master_data');
    Route::resource('pengumuman', PengumumanController::class)->middleware('permission:pengumuman');

    // Rekap Absensi (Lengkap dengan show, destroy, export, import Finger Spot)
    Route::middleware('permission:absensi')->group(function () {
        Route::get('/rekap-absensi', [RekapAbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/rekap-absensi/export', [RekapAbsensiController::class, 'export'])->name('absensi.export');
        Route::get('/rekap-absensi/template-fingerspot', [RekapAbsensiController::class, 'downloadFingerSpotTemplate'])->name('absensi.template-fingerspot');
        Route::post('/rekap-absensi/import-fingerspot', [RekapAbsensiController::class, 'importFingerSpot'])->name('absensi.import-fingerspot');
        Route::get('/rekap-absensi/{id}', [RekapAbsensiController::class, 'show'])->name('absensi.show');
        Route::delete('/rekap-absensi/{id}', [RekapAbsensiController::class, 'destroy'])->name('absensi.destroy');

        // Approval Absen Luar Radius GPS (Admin HRD)
        Route::prefix('out-of-radius-approval')->name('out-of-radius-approval.')->controller(OutOfRadiusApprovalController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->name('show');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/reject', 'reject')->name('reject');
            Route::post('/{id}/sessions/{inId}/approve', 'approveSession')->name('session.approve');
            Route::post('/{id}/sessions/{inId}/reject', 'rejectSession')->name('session.reject');
        });
    });

    // Monitoring Time Off & Lembur (Read-Only)
    Route::middleware('permission:requests')->group(function () {
        Route::prefix('time-off-monitoring')->name('time-off-monitoring.')->controller(TimeOffMonitoringController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/balances', 'balances')->name('balances');
            Route::post('/balances/{employeId}', 'updateBalance')->name('update-balance');
            Route::get('/{id}', 'show')->name('show');
            Route::post('/{id}/reset', 'reset')->name('reset');
        });

        Route::prefix('overtime-monitoring')->name('overtime-monitoring.')->controller(OvertimeMonitoringController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->name('show');
            Route::post('/{id}/reset', 'reset')->name('reset');
        });
    });

    Route::resource('komponen-gaji', KomponenGajiController::class)->middleware('permission:payroll');
    Route::prefix('payroll')->name('payroll.')->controller(PayrollController::class)->middleware('permission:payroll')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/create', 'store')->name('store');
        Route::post('/{id}/hitung', 'hitung')->name('hitung');
        Route::post('/{id}/submit', 'submitApproval')->name('submit');
    });
});


/*
|--------------------------------------------------------------------------
| 6. FINANCE (ROLE 6 & 106)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:6,106,finance,keuangan'])->prefix('finance')->name('finance.')->group(function () {
    Route::get('/dashboard', [FinanceDashboardController::class, 'index'])->name('dashboard');

    Route::prefix('payroll')->name('payroll.')->controller(PayrollExecutionController::class)->middleware('permission:payroll')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/transfer', 'executeTransfer')->name('transfer');
    });

    Route::resource('reimbursement', FinanceReimbursementController::class);
    Route::resource('kasbon', FinanceKasbonController::class);

    Route::prefix('pajak')->name('pajak.')->controller(LaporanPajakController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/pph21', 'pph21')->name('pph21');
        Route::get('/bpjs', 'bpjs')->name('bpjs');
    });
    Route::get('/laporan/keuangan', [FinanceLaporanKeuanganController::class, 'index'])->name('laporan.keuangan');
});


/*
|--------------------------------------------------------------------------
| 7. SUPERADMIN (ROLE 1 & 101)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:1,101'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/chart-data', [SuperAdminDashboardController::class, 'chartData'])->name('chart-data');

    Route::resource('roles', RoleController::class);
    Route::resource('users', UserController::class);

    Route::prefix('approval-routes')->name('approval-routes.')->controller(ApprovalRouteController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{approvalRoute}/edit', 'edit')->name('edit');
        Route::put('/{approvalRoute}', 'update')->name('update');
        Route::patch('/{approvalRoute}/toggle', 'toggle')->name('toggle');
        Route::delete('/{approvalRoute}', 'destroy')->name('destroy');
    });
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
    Route::post('/backup/preview', [BackupController::class, 'preview'])->name('backup.preview');
    Route::get('/backup/archive', [BackupController::class, 'downloadArchive'])->name('backup.archive');
    Route::post('/backup/cleanup-attendance', [BackupController::class, 'cleanupAttendance'])->name('backup.cleanup-attendance');
    Route::post('/backup/cleanup-temp', [BackupController::class, 'cleanupTempLogs'])->name('backup.cleanup-temp');

    Route::get('/recycle-bin', [RecycleBinController::class, 'index'])->name('recycle-bin.index');
    Route::put('/recycle-bin/{id}/restore', [RecycleBinController::class, 'restore'])->name('recycle-bin.restore');
    Route::delete('/recycle-bin/{id}', [RecycleBinController::class, 'forceDelete'])->name('recycle-bin.forceDelete');

    Route::resource('employees', EmployeeController::class);
    Route::resource('divisions', DivisionController::class);
    Route::resource('cabang', CabangController::class);
    Route::resource('shift', ShiftController::class);
    Route::resource('holiday', HolidayController::class);
    Route::resource('pengumuman', PengumumanController::class);

    // Rekap Absensi Superadmin
    Route::get('/rekap-absensi', [RekapAbsensiController::class, 'index'])->name('rekap-absensi.index');
    Route::post('/rekap-absensi/export', [RekapAbsensiController::class, 'export'])->name('rekap-absensi.export');
    Route::get('/rekap-absensi/template-fingerspot', [RekapAbsensiController::class, 'downloadFingerSpotTemplate'])->name('rekap-absensi.template-fingerspot');
    Route::post('/rekap-absensi/import-fingerspot', [RekapAbsensiController::class, 'importFingerSpot'])->name('rekap-absensi.import-fingerspot');
    Route::get('/rekap-absensi/{id}', [RekapAbsensiController::class, 'show'])->name('rekap-absensi.show');
    Route::delete('/rekap-absensi/{id}', [RekapAbsensiController::class, 'destroy'])->name('rekap-absensi.destroy');

    // Alias absensi.index
    Route::get('/absensi', [RekapAbsensiController::class, 'index'])->name('absensi.index');
    Route::post('/absensi/export', [RekapAbsensiController::class, 'export'])->name('absensi.export');
    Route::get('/absensi/template-fingerspot', [RekapAbsensiController::class, 'downloadFingerSpotTemplate'])->name('absensi.template-fingerspot');
    Route::post('/absensi/import-fingerspot', [RekapAbsensiController::class, 'importFingerSpot'])->name('absensi.import-fingerspot');
    Route::get('/absensi/{id}', [RekapAbsensiController::class, 'show'])->name('absensi.show');
    Route::delete('/absensi/{id}', [RekapAbsensiController::class, 'destroy'])->name('absensi.destroy');

    // Approval Absen Luar Radius GPS (SuperAdmin)
    Route::prefix('out-of-radius-approval')->name('out-of-radius-approval.')->controller(OutOfRadiusApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
        Route::post('/{id}/sessions/{inId}/approve', 'approveSession')->name('session.approve');
        Route::post('/{id}/sessions/{inId}/reject', 'rejectSession')->name('session.reject');
    });

    // Monitoring Time Off & Lembur Superadmin (Read-Only)
    Route::prefix('time-off-monitoring')->name('time-off-monitoring.')->controller(TimeOffMonitoringController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/balances', 'balances')->name('balances');
        Route::post('/balances/{employeId}', 'updateBalance')->name('update-balance');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/reset', 'reset')->name('reset');
    });

    Route::prefix('overtime-monitoring')->name('overtime-monitoring.')->controller(OvertimeMonitoringController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/reset', 'reset')->name('reset');
    });

    Route::resource('komponen-gaji', KomponenGajiController::class);
    Route::prefix('payroll')->name('payroll.')->controller(PayrollController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/create', 'store')->name('store');
        Route::post('/{id}/hitung', 'hitung')->name('hitung');
        Route::post('/{id}/submit', 'submitApproval')->name('submit');
    });
});

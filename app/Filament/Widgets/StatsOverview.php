<?php

namespace App\Filament\Widgets;

use App\Models\Employe;
use App\Models\User;
use App\Models\AbsensiHarian;
use App\Models\Cabang;
use Illuminate\Support\Carbon;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;
use App\Models\Request;


class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $user = Auth::user();
        $tanggal = Carbon::now()->translatedFormat('d M Y');
        $jam = Carbon::now()->translatedFormat('H:i:s');

        $stats = [];

        // ===============================
        // Semua role
        // ===============================
        $stats[] = Stat::make('Selamat Beraktivitas', $jam)
            ->description($tanggal)
            ->descriptionIcon('heroicon-m-calendar-days', IconPosition::Before)
            ->color('success')
            ->icon('heroicon-s-bell-alert')
            ->chart([7, 2, 10, 3, 15, 4, 17]);

        // ===============================
        // ADMIN (role 1)
        // ===============================
        if ($user->id_roles === 1) {

            $karyawan = User::where('id_roles', 2)->count();
            $absensiHarian = AbsensiHarian::count();
            $sudahAcc = AbsensiHarian::where('status', 1)->count();
            $belumAcc = AbsensiHarian::where('status', 0)->count();
            $kepalaDivisi = User::where('id_roles', 3)->count();

            $stats[] = Stat::make('Jumlah Karyawan', $karyawan . ' Karyawan')
                ->description('Total Data karyawan')
                ->color('success')
                ->icon('heroicon-s-users')
                ->chart([5, 10, 15, 20, $karyawan, 10, 5]);

            $stats[] = Stat::make('Rekap Absensi Harian', $absensiHarian . ' Data')
                ->description('Total rekap absensi harian')
                ->color('success')
                ->icon('heroicon-s-calendar-days')
                ->chart([3, 4, 6, 5, $absensiHarian, 7, 6]);

            // ===============================
            // CABANG
            // ===============================
            $colors = ['primary', 'success', 'danger', 'warning', 'info'];

            foreach (Cabang::all() as $cabang) {

                $jumlahKaryawanCabang = Employe::where('cabang_id', $cabang->id)->count();

                $stats[] = Stat::make($cabang->name, $jumlahKaryawanCabang . ' Karyawan')
                    ->description("Jumlah karyawan di cabang {$cabang->name}")
                    ->icon('heroicon-o-building-office')
                    ->color($colors[array_rand($colors)])
                    ->chart([3, 4, 6, 5, $jumlahKaryawanCabang, 7, 6]);
            }

            $pengajuanPending = Request::where('manager_status', 'pending')
    ->orWhere('hrd_status', 'pending')
    ->count();

$pengajuanApproved = Request::where('manager_status', 'approved')
    ->where('hrd_status', 'approved')
    ->count();

$pengajuanRejected = Request::where(function ($q) {
    $q->where('manager_status', 'rejected')
      ->orWhere('hrd_status', 'rejected');
})->count();

$stats[] = Stat::make('Pengajuan Pending', $pengajuanPending . ' Data')
    ->description('Pengajuan menunggu approval')
    ->icon('heroicon-o-clock')
    ->color('warning')
    ->chart([3, 5, 7, 4, 6, 8, $pengajuanPending]);

$stats[] = Stat::make('Pengajuan Approved', $pengajuanApproved . ' Data')
    ->description('Pengajuan sudah disetujui')
    ->icon('heroicon-o-check-circle')
    ->color('success')
    ->chart([2, 4, 6, 8, 10, 12, $pengajuanApproved]);

$stats[] = Stat::make('Pengajuan Rejected', $pengajuanRejected . ' Data')
    ->description('Pengajuan ditolak')
    ->icon('heroicon-o-x-circle')
    ->color('danger')
    ->chart([8, 6, 4, 5, 3, 2, $pengajuanRejected]);
        }

        // ===============================
        // KARYAWAN (role 2)
        // ===============================
        if (in_array($user->id_roles, [2, 3])) {

            $stats[] = Stat::make('', 'Absen Masuk')
                ->description('Klik Untuk Absen Masuk')
                ->descriptionIcon('heroicon-m-user', IconPosition::Before)
                ->extraAttributes([
                    'class' => 'cursor-pointer text-primary font-bold',
                    'onclick' => "window.location.href='/absenmasuk'",
                    'style' => 'background-color: #22c55e; color: white;'
                ])
                ->color('white')
                ->chart([7, 2, 10, 3, 15, 4, 17]);

            $stats[] = Stat::make('', 'Absensi Keluar')
                ->description('Klik Untuk Absen Keluar')
                ->descriptionIcon('heroicon-m-user', IconPosition::Before)
                ->extraAttributes([
                    'class' => 'cursor-pointer text-primary font-bold',
                    'onclick' => "window.location.href='/absenkeluar'",
                    'style' => 'background-color: #ef4444; color: white;'
                ])
                ->color('white')
                ->chart([7, 2, 10, 3, 15, 4, 17]);
        }

        // ===============================
        // KEPALA DIVISI (role 3) - FIXED
        // ===============================
        if ($user->id_roles === 3) {

            $divisionId = $user->employe->division_id ?? null;
            $divisionName = $user->employe->division->name ?? '-';

            // 🔥 FIX: pakai absenMasuk.user.employe (bukan user.employe)
            $absenHariIni = AbsensiHarian::whereHas('absenMasuk.user.employe', function ($q) use ($divisionId) {
                $q->where('division_id', $divisionId);
            })->count();

            $belumAcc = AbsensiHarian::where('status', 0)
                ->whereHas('absenMasuk.user.employe', function ($q) use ($divisionId) {
                    $q->where('division_id', $divisionId);
                })->count();

            $stats[] = Stat::make('Total Rekap Absensi', $absenHariIni . ' Karyawan')
                ->description("Data Rekap absensi divisi {$divisionName}")
                ->icon('heroicon-s-clipboard-document-check')
                ->color('success')
                ->chart([7, 5, 12, 4, 15, 6, 9]);

            // $stats[] = Stat::make('Data Absen Belum Di-ACC', $belumAcc . ' Data')
            //     ->description("Menunggu persetujuan divisi {$divisionName}")
            //     ->icon('heroicon-s-exclamation-triangle')
            //     ->color('warning')
            //     ->chart([3, 4, 2, 5, 6, 2, 1]);

            // ===============================
            // PENGAJUAN FORM
            // ===============================

            $pengajuanPending = Request::where('manager_status', 'pending')
               ->whereHas('employes', function ($q) use ($divisionId) {
            $q ->where('division_id', $divisionId);
            })
                ->count();

            $pengajuanApproved = Request::where('manager_status', 'approved')
              ->whereHas('employes', function ($q) use ($divisionId) {
            $q->where('division_id', $divisionId);
            })
              ->count();

            $pengajuanRejected = Request::where('manager_status', 'rejected')
              ->whereHas('employes', function ($q) use ($divisionId) {
            $q->where('division_id', $divisionId);
            })
              ->count();

            // Pending
            $stats[] = Stat::make('Pengajuan Menunggu ACC', $pengajuanPending . ' Form')
              ->description("Pengajuan belum disetujui")
              ->icon('heroicon-s-clock')
              ->color('warning')
              ->chart([2, 5, 3, 7, 4, 8, $pengajuanPending])
              ->extraAttributes([
               'class' => 'cursor-pointer',
               'onclick' => "window.location.href='/admin/requests'",
            ]);

            // Approved
            $stats[] = Stat::make('Pengajuan Disetujui', $pengajuanApproved . ' Form')
              ->description("Pengajuan sudah di-ACC")
              ->icon('heroicon-s-check-circle')
              ->color('success')
              ->chart([1, 3, 5, 7, 6, 8, $pengajuanApproved]);

            // Rejected
            $stats[] = Stat::make('Pengajuan Ditolak', $pengajuanRejected . ' Form')
              ->description("Pengajuan ditolak")
              ->icon('heroicon-s-x-circle')
              ->color('danger')
              ->chart([5, 3, 2, 4, 1, 2, $pengajuanRejected]);
        }

        return $stats;
    }
}
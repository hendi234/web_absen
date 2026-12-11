<?php

namespace App\Observers;

use App\Models\AbsenMasuk;
use App\Models\AbsensiHarian;
use Carbon\Carbon;

class AbsenMasukObserver
{
    public function created(AbsenMasuk $absen)
    {
        $tanggal = Carbon::parse($absen->time_attendance)->format('Y-m-d');
        $branchId = $absen->branch_id ?? $absen->user?->employe?->cabang_id;

        AbsensiHarian::updateOrCreate(
            ['user_id' => $absen->user_id, 'tanggal' => $tanggal],
            [
                'id_attendance_in' => $absen->id,
                'branch_id' => $branchId,
                'status' => 1, // Sedang kerja
            ]
        );
    }
}

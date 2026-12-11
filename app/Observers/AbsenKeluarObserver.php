<?php

namespace App\Observers;

use App\Models\AbsenKeluar;
use App\Models\AbsensiHarian;
use Carbon\Carbon;

class AbsenKeluarObserver
{
    public function created(AbsenKeluar $absen)
    {
        $tanggal = Carbon::parse($absen->time_attendance)->format('Y-m-d');

        $harian = AbsensiHarian::where('user_id', $absen->user_id)
            ->where('tanggal', $tanggal)
            ->first();

        if ($harian) {
            $harian->update([
                'id_attendance_out' => $absen->id,
                'status' => 0, // Selesai kerja
            ]);
        }
    }
}

<?php

namespace App\Services;

use Carbon\Carbon;

class AbsensiReportService
{
    /**
     * Hitung jarak antara 2 titik koordinat (Haversine Formula)
     * 🔥 INI METHOD YANG HILANG DAN MENYEBABKAN ERROR
     */
    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo   = deg2rad($lat2);
        $lonTo   = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * $earthRadius;
    }

    public function timeToSeconds(?string $timeStr): int
    {
        if (!$timeStr) return 0;
        if (str_contains($timeStr, ' ')) {
            $timeStr = date('H:i:s', strtotime($timeStr));
        }
        list($h, $m, $s) = explode(':', $timeStr);
        return ((int)$h * 3600) + ((int)$m * 60) + (int)$s;
    }

    public function calculateWorkDuration(object $record, ?object $user, string $timezone): string
    {
        // Prioritaskan nilai akumulasi work_time dari daily_attendance (akurat untuk multi-sesi & auto-close)
        $rawWorkTime = isset($record->work_time) ? trim((string) $record->work_time) : '';
        if ($rawWorkTime !== '' && preg_match('/^\d{1,3}:\d{2}(:\d{2})?$/', $rawWorkTime)) {
            $parts = explode(':', $rawWorkTime);
            return sprintf('%02d:%02d:%02d', (int) ($parts[0] ?? 0), (int) ($parts[1] ?? 0), (int) ($parts[2] ?? 0));
        }

        if ((bool) ($record->status ?? false)) {
            return 'Belum Selesai';
        }

        if ((bool) ($record->absenKeluar?->is_auto_closed ?? false)) {
            return '00:00:00';
        }

        if (!$record->absenMasuk?->time_attendance || !$record->absenKeluar?->time_attendance) {
            return $record->absenMasuk ? 'Belum Selesai' : 'Belum Absen Masuk';
        }

        $masukStr  = Carbon::parse($record->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s');
        $keluarStr = Carbon::parse($record->absenKeluar->time_attendance)->timezone($timezone)->format('H:i:s');

        $detikMasuk  = $this->timeToSeconds($masukStr);
        $detikKeluar = $this->timeToSeconds($keluarStr);

        if ($detikKeluar < $detikMasuk) $detikKeluar += 86400;

        $totalDetik = $detikKeluar - $detikMasuk;

        $shift = $user?->employe?->shift;
        if ($shift && $shift->jam_istirahat_mulai && $shift->jam_istirahat_selesai) {
            $detikIM = $this->timeToSeconds($shift->jam_istirahat_mulai);
            $detikIS = $this->timeToSeconds($shift->jam_istirahat_selesai);
            $detikSM = $this->timeToSeconds($shift->jam_masuk);

            if ($detikIS < $detikIM) $detikIS += 86400;
            if ($detikIM < $detikSM) {
                $detikIM += 86400;
                $detikIS += 86400;
            }

            $mulaiPotong   = max($detikMasuk, $detikIM);
            $selesaiPotong = min($detikKeluar, $detikIS);

            if ($selesaiPotong > $mulaiPotong) $totalDetik -= ($selesaiPotong - $mulaiPotong);
        }

        if ($totalDetik < 0) $totalDetik = 0;

        return sprintf('%02d:%02d:%02d', floor($totalDetik / 3600), floor(($totalDetik % 3600) / 60), $totalDetik % 60);
    }

    public function getLatenessData(object $record, ?object $user): array
    {
        $timezone = $user?->employe?->cabang?->timezone ?? config('app.timezone');

        if (!$user?->employe?->shift || !$record->tanggal || !$record->absenMasuk?->time_attendance) {
            return ['is_terlambat' => false, 'teks' => '-'];
        }

        $shift        = $user->employe->shift;
        $tanggalStr   = $record->tanggal instanceof \Carbon\Carbon ? $record->tanggal->format('Y-m-d') : Carbon::parse($record->tanggal)->format('Y-m-d');
        $jamMasukReal = Carbon::parse($record->absenMasuk->time_attendance)->timezone($timezone);
        $shiftStart   = Carbon::parse($tanggalStr . ' ' . $shift->jam_masuk, $timezone);

        // Data lama shift lintas malam di mana tanggal record tercatat di hari dini hari (jam_masuk_real > 6 jam sebelum shiftStart hari itu)
        if (
            $shift->jam_pulang &&
            Carbon::parse($shift->jam_pulang)->format('H:i:s') < Carbon::parse($shift->jam_masuk)->format('H:i:s') &&
            $jamMasukReal->lt($shiftStart->copy()->subHours(6))
        ) {
            $shiftStart->subDay();
        }

        $toleransi  = $user->employe->shift->toleransi_menit ?? 0;
        $batasMasuk = $shiftStart->copy()->addMinutes($toleransi);

        if ($jamMasukReal->greaterThan($batasMasuk)) {
            $totalDetik = abs($jamMasukReal->diffInSeconds($shiftStart));
            $totalMenit = floor($totalDetik / 60);
            $jam        = floor($totalMenit / 60);
            $sisaMenit  = $totalMenit % 60;
            $sisaDetik  = $totalDetik % 60;

            $teksDurasi = "";
            if ($jam > 0) $teksDurasi .= "{$jam} Jam ";
            if ($sisaMenit > 0) $teksDurasi .= "{$sisaMenit} Menit";
            if ($jam == 0 && $sisaMenit == 0 && $sisaDetik > 0) $teksDurasi = "{$sisaDetik} Detik";

            return ['is_terlambat' => true, 'teks' => "TERLAMBAT (" . trim($teksDurasi) . ")"];
        }

        return ['is_terlambat' => false, 'teks' => "Tepat Waktu"];
    }

    public function getEarlyReturnData(object $record, ?object $user, string $timezone): array
    {
        if (
            (bool) ($record->status ?? false) ||
            !$record->absenKeluar?->time_attendance ||
            (bool) ($record->absenKeluar->is_auto_closed ?? false) ||
            str_contains((string) ($record->absenKeluar->foto ?? ''), 'auto_closed') ||
            str_contains((string) ($record->absenKeluar->desc ?? ''), 'Auto-Close') ||
            !$user?->employe?->shift ||
            !$record->tanggal
        ) {
            return ['is_pulang_cepat' => false, 'teks' => '-'];
        }

        $shift      = $user->employe->shift;
        $tanggalStr = $record->tanggal instanceof \Carbon\Carbon ? $record->tanggal->format('Y-m-d') : Carbon::parse($record->tanggal)->format('Y-m-d');
        $keluar       = Carbon::parse($record->absenKeluar->time_attendance)->timezone($timezone);
        $jadwalPulang = Carbon::parse($tanggalStr . ' ' . $shift->jam_pulang, $timezone);
        $shiftStart   = Carbon::parse($tanggalStr . ' ' . $shift->jam_masuk, $timezone);

        if ($jadwalPulang->lt($shiftStart)) $jadwalPulang->addDay();

        if ($keluar->greaterThanOrEqualTo($jadwalPulang)) return ['is_pulang_cepat' => false, 'teks' => 'Normal'];

        $totalDetik = abs($keluar->diffInSeconds($jadwalPulang));
        $totalMenit = floor($totalDetik / 60);
        $sisaDetik  = $totalDetik % 60;
        $jam        = floor($totalMenit / 60);
        $sisaMenit  = $totalMenit % 60;

        $teksDurasi = "";
        if ($jam > 0) $teksDurasi .= "{$jam}j ";
        if ($sisaMenit > 0) $teksDurasi .= "{$sisaMenit}m ";
        if ($jam == 0 && $sisaMenit == 0 && $sisaDetik > 0) $teksDurasi = "{$sisaDetik}dtk";
        $teksDurasi = trim($teksDurasi) ?: "0dtk";

        $jadwalPulangFormat = Carbon::parse($shift->jam_pulang)->format('H:i');

        return ['is_pulang_cepat' => true, 'teks' => "PULANG CEPAT (Selisih {$teksDurasi} dari jadwal jam pulang {$jadwalPulangFormat})"];
    }
}

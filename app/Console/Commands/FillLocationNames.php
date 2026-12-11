<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\AbsenMasuk;
use App\Models\AbsenKeluar;

class FillLocationNames extends Command
{
    protected $signature = 'absensi:fill-location-names';
    protected $description = 'Isi nama jalan (location_name) untuk data absensi lama yang belum ada';

    public function handle()
    {
        $this->info('🚀 Mulai mengisi nama jalan...');

        // Proses Absen Masuk
        $this->processModel(AbsenMasuk::class, 'Absen Masuk');

        // Proses Absen Keluar
        $this->processModel(AbsenKeluar::class, 'Absen Keluar');

        $this->info('✅ Selesai!');
        return Command::SUCCESS;
    }

    protected function processModel($modelClass, $label)
    {
        $total = $modelClass::whereNull('location_name')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->count();

        if ($total === 0) {
            $this->info("ℹ️  {$label}: Tidak ada data yang perlu diproses.");
            return;
        }

        $this->info("📦 {$label}: {$total} data akan diproses (estimasi ~" . round($total / 60) . " menit)");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $modelClass::whereNull('location_name')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->chunkById(50, function ($records) use (&$bar) {
                foreach ($records as $record) {
                    $cacheKey = "geo_{$record->latitude}_{$record->longitude}";

                    // Cek cache dulu
                    $address = Cache::get($cacheKey);

                    if (!$address) {
                        try {
                            $response = Http::timeout(5)
                                ->withHeaders(['User-Agent' => 'AplikasiAbsensi/1.0 (admin@perusahaan.com)'])
                                ->get("https://nominatim.openstreetmap.org/reverse", [
                                    'format' => 'jsonv2',
                                    'lat' => $record->latitude,
                                    'lon' => $record->longitude,
                                    'zoom' => 18,
                                    'addressdetails' => 1,
                                ]);

                            if ($response->successful()) {
                                $address = $response->json()['display_name'] ?? null;
                                if ($address) {
                                    Cache::put($cacheKey, $address, now()->addYear());
                                }
                            }
                        } catch (\Exception $e) {
                            // Skip jika gagal
                        }

                        // Jeda 1.1 detik agar tidak diblokir Nominatim
                        usleep(1100000);
                    }

                    $record->update(['location_name' => $address ?? "Lat: {$record->latitude}, Long: {$record->longitude}"]);
                    $bar->advance();
                }
            });

        $bar->finish();
        $this->newLine();
    }
}

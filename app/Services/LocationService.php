<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LocationService
{
    public function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371000;

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
                cos($latFrom) * cos($latTo) *
                pow(sin($lonDelta / 2), 2)
        ));

        return $angle * $earthRadius;
    }

    /**
     * Evaluasi posisi GPS terhadap radius cabang.
     * Pengaturan radius GPS murni mengikuti employes.is_office_bound:
     * - is_office_bound = true  (On Lokasi / Kantor): wajib cek jarak ke radius cabang (meskipun Divisi Lapangan / multi-sesi).
     * - is_office_bound = false (Off Lokasi): selalu dianggap dalam radius (langsung approved).
     *
     * @return array{is_out_of_radius: bool, distance_meters: ?float, max_radius: ?float}
     */
    public function evaluateOfficeLocation(
        User $user,
        float|string $latitude,
        float|string $longitude
    ): array {
        $employe = $user->employe;

        if (!$employe || !$employe->is_office_bound) {
            return [
                'is_out_of_radius' => false,
                'distance_meters'  => null,
                'max_radius'       => null,
            ];
        }

        $cabang = $employe->cabang;
        if (!$cabang || $cabang->latitude === null || $cabang->longitude === null) {
            return [
                'is_out_of_radius' => false,
                'distance_meters'  => null,
                'max_radius'       => null,
            ];
        }

        $jarak = $this->calculateDistance(
            (float) $latitude,
            (float) $longitude,
            (float) $cabang->latitude,
            (float) $cabang->longitude
        );
        $radiusMaksimal = (float) ($cabang->radius_meter ?? 100);

        return [
            'is_out_of_radius' => $jarak > $radiusMaksimal,
            'distance_meters'  => round($jarak, 1),
            'max_radius'       => $radiusMaksimal,
        ];
    }

    public function validateOfficeLocation(
        User $user,
        float|string $latitude,
        float|string $longitude
    ): bool|string {
        $eval = $this->evaluateOfficeLocation($user, $latitude, $longitude);

        if ($eval['is_out_of_radius']) {
            return 'Anda berada di luar radius kantor. Jarak Anda: '
                . round((float) $eval['distance_meters'])
                . " meter. (Maksimal: {$eval['max_radius']}m)";
        }

        return true;
    }

    public function getAddressFromCoordinates(
        float|string|null $latitude,
        float|string|null $longitude
    ): ?string {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        $cacheKey = 'geo_addr_' . md5("{$latitude}_{$longitude}");

        $cachedAddress = Cache::get($cacheKey);

        if ($cachedAddress !== null) {
            return $cachedAddress;
        }

        try {
            $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';

            $response = Http::timeout(2)
                ->withHeaders([
                    'User-Agent' => "AplikasiAbsensi/1.0 (admin@{$host})",
                ])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'zoom' => 18,
                    'addressdetails' => 1,
                ]);

            if ($response->successful()) {
                $address = $response->json('display_name');

                if ($address) {
                    Cache::put($cacheKey, $address, now()->addYear());

                    return $address;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Reverse geocoding gagal: ' . $e->getMessage());
        }

        return "Lat: {$latitude}, Long: {$longitude}";
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageService
{
    /** Batas maksimal ukuran foto selfie hasil decode (2 MB) */
    public const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

    /** Batas maksimal lebar/tinggi foto selfie setelah auto-resize (px) */
    public const MAX_DIMENSION = 1024;

    /** Kualitas kompresi JPEG (0-100) */
    public const JPEG_QUALITY = 88;

    /** Hindari kompresi ulang JPEG jika ukuran sudah <= 250 KB dan dimensi <= MAX_DIMENSION */
    public const SKIP_RECOMPRESS_BYTES = 250 * 1024;

    public function processBase64Image(string $base64Image, string $prefix, int $userId, ?string $timezone = null): string
    {
        try {
            $extension = null;
            $payload = trim($base64Image);

            if (preg_match('/^data:image\/([a-zA-Z0-9+.-]+);base64,(.*)$/s', $payload, $matches)) {
                $mimeSubtype = strtolower($matches[1]);
                $payload = $matches[2];
                $extension = match ($mimeSubtype) {
                    'jpeg', 'jpg' => 'jpg',
                    'png'         => 'png',
                    'webp'        => 'webp',
                    default       => null,
                };
            } elseif (str_contains($payload, ';base64,')) {
                $imageParts = explode(';base64,', $payload, 2);
                $payload = $imageParts[1];
            }

            $imageData = base64_decode(preg_replace('/\s+/', '', $payload), true);
            if ($imageData === false || $imageData === '') {
                throw new \InvalidArgumentException('Data foto base64 tidak valid.');
            }

            if (strlen($imageData) > self::MAX_IMAGE_BYTES) {
                throw new \InvalidArgumentException('Ukuran foto melebihi batas maksimal 2 MB.');
            }

            if ($extension === null) {
                $extension = $this->detectExtensionFromBytes($imageData);
            }

            // Kompresi & auto-resize ringan dengan GD agar storage hemat & cepat dimuat
            [$optimizedData, $finalExt] = $this->optimizeImageBytes($imageData, $extension);

            $timezone = $timezone ?? config('app.timezone');
            $now = Carbon::now($timezone);
            $date = $now->format('Y-m-d');
            $time = $now->format('His');
            $imageName = "absensi_{$userId}_{$prefix}_{$date}_{$time}.{$finalExt}";

            $path = "absensi_images/{$date}/{$imageName}";
            Storage::disk('public')->put($path, $optimizedData);

            return $path;
        } catch (\Exception $e) {
            Log::error('Error processing image: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Resize otomatis jika dimensi > MAX_DIMENSION dan kompres ulang ke JPEG untuk menghemat storage.
     * Jika ekstensi GD tidak tersedia atau byte bukan gambar raster yang didukung, kembalikan byte asli.
     *
     * @return array{0: string, 1: string}
     */
    private function optimizeImageBytes(string $bytes, string $fallbackExt): array
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return [$bytes, $fallbackExt];
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return [$bytes, $fallbackExt];
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($src);
            return [$bytes, $fallbackExt];
        }

        // Jika sudah JPEG, dimensi sudah <= MAX_DIMENSION, dan ukuran <= 250 KB, jangan kompresi ulang agar tetap tajam
        if ($fallbackExt === 'jpg'
            && $origW <= self::MAX_DIMENSION
            && $origH <= self::MAX_DIMENSION
            && strlen($bytes) <= self::SKIP_RECOMPRESS_BYTES
        ) {
            imagedestroy($src);
            return [$bytes, 'jpg'];
        }

        $targetW = $origW;
        $targetH = $origH;
        if ($origW > self::MAX_DIMENSION || $origH > self::MAX_DIMENSION) {
            if ($origW >= $origH) {
                $targetW = self::MAX_DIMENSION;
                $targetH = max(1, (int) round(($origH / $origW) * self::MAX_DIMENSION));
            } else {
                $targetH = self::MAX_DIMENSION;
                $targetW = max(1, (int) round(($origW / $origH) * self::MAX_DIMENSION));
            }
        }

        $dst = imagecreatetruecolor($targetW, $targetH);
        // Isi latar putih jika sumber transparan (PNG/WebP)
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        ob_start();
        imagejpeg($dst, null, self::JPEG_QUALITY);
        $compressed = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        if (is_string($compressed) && $compressed !== '') {
            return [$compressed, 'jpg'];
        }

        return [$bytes, $fallbackExt];
    }

    private function detectExtensionFromBytes(string $bytes): string
    {
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'jpg';
        }
        if (str_starts_with($bytes, "\x89PNG\r\n\x1A\n")) {
            return 'png';
        }
        if (strlen($bytes) >= 12 && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP') {
            return 'webp';
        }

        return 'jpg';
    }
}

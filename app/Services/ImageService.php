<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

class ImageService
{
    public function processBase64Image(string $base64Image, string $prefix, int $userId, string $timezone = null)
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
                throw new \Exception('Invalid base64 data');
            }

            if ($extension === null) {
                $extension = $this->detectExtensionFromBytes($imageData);
            }

            $timezone = $timezone ?? config('app.timezone');
            $now = Carbon::now($timezone);
            $date = $now->format('Y-m-d');
            $time = $now->format('His');
            $imageName = "absensi_{$userId}_{$prefix}_{$date}_{$time}.{$extension}";

            $path = "absensi_images/{$date}/{$imageName}";
            Storage::disk('public')->put($path, $imageData);

            return $path;
        } catch (\Exception $e) {
            Log::error('Error processing image: ' . $e->getMessage());
            throw $e;
        }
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

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CloseCliServerConnection
{
    /**
     * Saat berjalan di PHP built-in server (`php artisan serve`), kirim header
     * `Connection: close` agar browser tidak menahan socket Keep-Alive pada
     * worker tunggal PHP yang menyebabkan navigasi klik pertama mengantre.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (PHP_SAPI === 'cli-server') {
            $response->headers->set('Connection', 'close');
        }

        return $response;
    }
}

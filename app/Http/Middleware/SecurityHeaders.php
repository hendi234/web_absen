<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $csp = implode('; ', [
            "default-src 'self'",

            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173",

            "script-src-attr 'unsafe-inline'",

            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173",

            "img-src 'self' data: blob: https:",

            "font-src 'self' data: https://fonts.gstatic.com",

            "connect-src 'self' http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173 ws://localhost:5173 ws://127.0.0.1:5173 ws://[::1]:5173 https://nominatim.openstreetmap.org https:",

            "media-src 'self' blob:",

            "worker-src 'self' blob:",

            "frame-src 'self' https:",

            "object-src 'none'",

            "base-uri 'self'",

            "form-action 'self'",

            "frame-ancestors 'self'",
        ]);

        $response->headers->remove('Content-Security-Policy');

        $response->headers->set(
            'Content-Security-Policy',
            $csp
        );

        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->headers->set(
            'X-Frame-Options',
            'SAMEORIGIN'
        );

        $response->headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        return $response;
    }
}

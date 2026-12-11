<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request based on allowed roles (ID or Name).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  mixed  ...$roles
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Ambil ID Role user saat ini (mendukung id_roles maupun role_id)
        $userRoleId = $user->roleId();

        // Ambil Nama Role user dari relasi (jika ada) dan ubah ke huruf kecil
        $userRoleName = strtolower(trim($user->role?->name ?? ''));

        // Normalisasi argumen roles (menangani string berpemisah koma seperti "5,105" atau "6,106")
        $allowedRoles = [];
        foreach ($roles as $role) {
            if (is_string($role) && str_contains($role, ',')) {
                foreach (explode(',', $role) as $r) {
                    $allowedRoles[] = trim(strtolower($r));
                }
            } else {
                $allowedRoles[] = trim(strtolower((string) $role));
            }
        }

        // Cek kecocokan (bisa berdasarkan ID angka atau Nama string role)
        $isAuthorized = false;
        foreach ($allowedRoles as $allowed) {
            // Jika argumen berupa angka, bandingkan dengan ID Role user
            if (is_numeric($allowed) && $userRoleId === (int) $allowed) {
                $isAuthorized = true;
                break;
            }
            // Jika argumen berupa teks/nama role, cocokkan secara EKSAK (bukan substring)
            if (!is_numeric($allowed) && $userRoleName !== '' && $userRoleName === $allowed) {
                $isAuthorized = true;
                break;
            }
        }

        if (!$isAuthorized) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.'], 403);
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}

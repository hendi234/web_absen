<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckOwnerRole
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Cek apakah user adalah Super Admin (termasuk ID legacy)
        if (Auth::user()->isSuperAdmin()) {
            return $next($request);
        }

        abort(403, 'Akses hanya untuk Super Admin.');
    }
}

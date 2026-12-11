<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    protected function logSuccessfulLogin(User $user, Request $request): void
    {
        if (!Schema::hasTable('audit_logs')) {
            return;
        }

        try {
            $now = now();
            $roleName = $user->role?->name ?? ('Role #' . ($user->id_roles ?? '-'));
            $ip = $request->ip();

            $candidateRow = [
                'user_id'     => $user->id,
                'actor_id'    => $user->id,
                'module'      => 'auth',
                'action'      => 'LOGIN',
                'description' => "Login berhasil: {$user->name} ({$roleName})" . ($ip ? " [{$ip}]" : ''),
                'message'     => "Login berhasil: {$user->name} ({$roleName})",
                'ip_address'  => $ip,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];

            $columns = Schema::getColumnListing('audit_logs');
            $rowToInsert = array_intersect_key($candidateRow, array_flip($columns));

            if (!empty($rowToInsert)) {
                DB::table('audit_logs')->insert($rowToInsert);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim($request->login);

        $loginType = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'name';

        $user = User::with('role')->where($loginType, $login)->first();

        if (!$user) {
            $fieldName = $loginType === 'email'
                ? 'Email'
                : 'Username';

            return back()
                ->withErrors([
                    'login' => "{$fieldName} '{$login}' tidak terdaftar dalam sistem.",
                ])
                ->onlyInput('login');
        }

        if (!Auth::attempt([
            $loginType => $login,
            'password' => $request->password
        ])) {

            return back()
                ->withErrors([
                    'password' => 'Password yang Anda masukkan salah.',
                ])
                ->onlyInput('login');
        }

        $request->session()->regenerate();

        // Ambil instance Eloquent User beserta relasi rolenya lalu catat aktivitas login semua role
        $authenticatedUser = User::with('role')->find(Auth::id());
        if ($authenticatedUser instanceof User) {
            $user = $authenticatedUser;
            $this->logSuccessfulLogin($user, $request);
        }

        // Redirect berbasis ID role (satu sumber kebenaran dengan route /dashboard & middleware)
        $dashboardRoute = $user->dashboardRouteName();

        if ($dashboardRoute === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'login' => 'Role pengguna tidak valid atau belum diatur (Role Anda: ' . ($user->role?->name ?? 'Tidak ada') . ').'
                ]);
        }

        $greeting = match (true) {
            $user->isSuperAdmin() => 'Selamat datang, Super Admin ' . $user->name . '!',
            $user->isAdmin()      => 'Selamat datang, Admin ' . $user->name . '!',
            $user->isFinance()    => 'Selamat datang, Finance ' . $user->name . '!',
            default               => 'Selamat datang, ' . $user->name . '!',
        };

        return redirect()->route($dashboardRoute)->with('success', $greeting);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda berhasil logout.');
    }
}

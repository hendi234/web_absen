<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\CloseCliServerConnection::class,
        ]);

        // Daftarkan semua alias middleware di sini
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'role.check' => RoleMiddleware::class,
            'role.superadmin' => \App\Http\Middleware\CheckOwnerRole::class,
            'role.owner' => \App\Http\Middleware\CheckOwnerRole::class,
            'permission' => \App\Http\Middleware\CheckModulePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response $response, \Throwable $e, Request $request) {
            if ($response->getStatusCode() === 419) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sesi halaman telah berakhir. Silakan muat ulang halaman.',
                    ], 419);
                }

                if ($request->is('logout')) {
                    return redirect()
                        ->route('login')
                        ->with('status', 'Sesi Anda telah berakhir. Silakan login kembali.');
                }

                if ($request->is('login')) {
                    return redirect()
                        ->route('login')
                        ->withInput($request->only('login'))
                        ->withErrors([
                            'login' => 'Halaman login telah kedaluwarsa, silakan coba login kembali.',
                        ]);
                }

                return redirect()
                    ->back()
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->with('error', 'Halaman telah kedaluwarsa, silakan coba lagi.')
                    ->withErrors([
                        'session' => 'Sesi halaman telah kedaluwarsa, silakan coba lagi.',
                    ]);
            }

            return $response;
        });
    })
    ->create();

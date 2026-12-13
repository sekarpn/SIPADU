<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__ . '/../routes/web.php', commands: __DIR__ . '/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel berada di belakang proxy HTTPS; tanpa ini Laravel mengira request http://
        $middleware->trustProxies(at: '*');
        $middleware->alias(['role' => App\Http\Middleware\RoleMiddleware::class]);
        // Akun yang dinonaktifkan admin langsung dikeluarkan
        $middleware->appendToGroup('web', App\Http\Middleware\EnsureAccountActive::class);
        // Gabungkan file yang diunggah bertahap sebelum divalidasi
        $middleware->appendToGroup('web', App\Http\Middleware\AssembleChunkedUploads::class);
        // Logout otomatis mahasiswa & pegawai yang tidak aktif (lupa logout)
        $middleware->appendToGroup('web', App\Http\Middleware\SessionIdleTimeout::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $sessionMessage = 'Sesi Anda telah berakhir. Silakan login kembali.';

        // 419 "Page Expired" (token CSRF tidak cocok karena sesi habis) -> kembali ke login dengan notifikasi
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) use ($sessionMessage) {
            $isTokenMismatch = $e->getStatusCode() === 419
                || $e->getPrevious() instanceof \Illuminate\Session\TokenMismatchException;

            if (!$isTokenMismatch) {
                return null;
            }

            $isLogout = $request->routeIs('logout');
            $stillLoggedIn = \Illuminate\Support\Facades\Auth::check();

            if ($request->expectsJson()) {
                return response()->json(['message' => $sessionMessage, 'redirect' => route('login')], 401);
            }

            if ($isLogout) {
                if ($stillLoggedIn) {
                    \Illuminate\Support\Facades\Auth::logout();
                }
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('warning', $sessionMessage);
            }

            if (!$stillLoggedIn) {
                // Form login/daftar yang kedaluwarsa cukup dimuat ulang; selain itu sesi memang sudah habis.
                $message = $request->routeIs('login.post', 'register.post')
                    ? 'Halaman telah kedaluwarsa. Silakan coba lagi.'
                    : $sessionMessage;

                return redirect()->route('login')->with('warning', $message);
            }

            return redirect()->back(fallback: route('login'))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('warning', 'Halaman telah kedaluwarsa. Silakan coba kirim ulang.');
        });

        // Akses halaman terproteksi setelah sesi hilang -> login dengan notifikasi sesi berakhir
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) use ($sessionMessage) {
            if ($request->expectsJson()) {
                return null;
            }

            $hadSession = $request->hasCookie(config('session.cookie'));

            return redirect()->guest(route('login'))
                ->with($hadSession ? ['warning' => $sessionMessage] : []);
        });
    })
    ->create();

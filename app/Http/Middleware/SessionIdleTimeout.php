<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logout otomatis untuk mahasiswa & pegawai yang tidak aktif (lupa logout).
 *
 * Setiap request menyimpan waktu aktivitas terakhir di session. Jika jeda sejak
 * aktivitas terakhir melebihi config('session.idle_timeout') menit, pengguna
 * di-logout dan diarahkan ke halaman login.
 */
class SessionIdleTimeout
{
    public const SESSION_KEY = 'sipadu_last_activity_at';
    public const ROLES = ['mahasiswa', 'pegawai'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !in_array(strtolower((string) $user->role), self::ROLES, true)) {
            return $next($request);
        }

        $timeoutSeconds = max(1, (int) config('session.idle_timeout', 30)) * 60;
        $lastActivity = (int) $request->session()->get(self::SESSION_KEY, 0);

        // Login ulang otomatis lewat cookie "Ingat saya" setelah session lama habis
        // juga dianggap sesi berakhir, supaya akun yang lupa logout tetap terkunci.
        $restoredByRememberCookie = $lastActivity === 0 && Auth::viaRemember();
        $idleTooLong = $lastActivity > 0 && (time() - $lastActivity) > $timeoutSeconds;

        if ($restoredByRememberCookie || $idleTooLong) {
            return self::expire($request);
        }

        $request->session()->put(self::SESSION_KEY, time());

        $response = $next($request);

        // Cegah halaman ter-cache sehingga tombol "Back" setelah logout tidak menampilkan data.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }

    public static function expire(Request $request): Response
    {
        $message = 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('login'),
            ], 401);
        }

        return redirect()->route('login')->with('warning', $message);
    }
}

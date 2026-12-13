<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logout otomatis untuk semua pengguna (mahasiswa, pegawai, dan admin) yang tidak aktif (lupa logout).
 *
 * Setiap request menyimpan waktu aktivitas terakhir di session. Jika jeda sejak
 * aktivitas terakhir melebihi config('session.idle_timeout') menit, pengguna
 * di-logout dan diarahkan ke halaman login.
 */
class SessionIdleTimeout
{
    public const SESSION_KEY = 'sipadu_last_activity_at';
    public const REMEMBER_KEY = 'sipadu_remembered';
    public const ROLES = ['mahasiswa', 'pegawai', 'admin'];

    /** Role yang TIDAK boleh dikecualikan dari logout otomatis walau mencentang "Ingat saya". */
    public const ALWAYS_EXPIRE_ROLES = ['admin'];

    public static function isExemptedByRemember(Request $request, $user): bool
    {
        if (!$user || in_array(strtolower((string) $user->role), self::ALWAYS_EXPIRE_ROLES, true)) {
            return false;
        }

        return (bool) $request->session()->get(self::REMEMBER_KEY);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !in_array(strtolower((string) $user->role), self::ROLES, true)) {
            return $next($request);
        }

        // Pengguna yang mencentang "Ingat saya" (atau masuk lewat cookie "Ingat saya") tetap login
        // dan tidak terkena logout otomatis karena tidak aktif.
        if (Auth::viaRemember() && !in_array(strtolower((string) $user->role), self::ALWAYS_EXPIRE_ROLES, true)) {
            $request->session()->put(self::REMEMBER_KEY, true);
        }

        if (self::isExemptedByRemember($request, $user)) {
            return $this->withNoStoreHeaders($next($request));
        }

        $timeoutSeconds = max(1, (int) config('session.idle_timeout', 30)) * 60;
        $lastActivity = (int) $request->session()->get(self::SESSION_KEY, 0);

        if ($lastActivity > 0 && (time() - $lastActivity) > $timeoutSeconds) {
            return self::expire($request);
        }

        $request->session()->put(self::SESSION_KEY, time());

        return $this->withNoStoreHeaders($next($request));
    }

    private function withNoStoreHeaders(Response $response): Response
    {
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

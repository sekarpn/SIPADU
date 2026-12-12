<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Mengeluarkan pengguna yang akunnya dinonaktifkan admin (termasuk sesi "Ingat saya"). */
class EnsureAccountActive
{
    public const MESSAGE = 'Akun Anda sedang nonaktif. Silakan hubungi admin untuk mengaktifkannya kembali.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->isActive()) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MESSAGE, 'redirect' => route('login')], 401);
        }

        return redirect()->route('login')->with('inactive', self::MESSAGE);
    }
}

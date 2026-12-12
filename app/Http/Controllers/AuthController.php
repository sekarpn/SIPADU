<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\UpnvjEmail;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
                new UpnvjEmail(),
            ],
            'password' => 'required|string|min:8|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email institusi wajib diisi.',
            'email.unique' => 'Email institusi sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $role = UpnvjEmail::roleFromEmail($email);

        User::create([
            'name' => trim($validated['name']),
            'email' => $email,
            'password' => Hash::make($validated['password']),
            'role' => $role,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Akun berhasil dibuat. Silakan login menggunakan email dan password Anda.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        // Cookie "Ingat saya" berlaku 30 hari (bukan bawaan Laravel yang sangat lama).
        // Auth::guard() bertipe kontrak Guard, sedangkan setRememberDuration() hanya ada di
        // SessionGuard. Pengecekan instanceof membuat editor paham tipenya dan tetap aman saat runtime.
        $guard = Auth::guard();

        if ($remember && $guard instanceof SessionGuard) {
            $guard->setRememberDuration(60 * 24 * 30);
        }

        if (!Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ])
                ->onlyInput('email');
        }

        // Dicek setelah password benar, agar status akun tidak terbaca oleh orang lain.
        $user = Auth::user();

        if ($user instanceof User && !$user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('inactive', \App\Http\Middleware\EnsureAccountActive::MESSAGE)
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        if ($remember) {
            $request->session()->put(\App\Http\Middleware\SessionIdleTimeout::REMEMBER_KEY, true);
        } else {
            $request->session()->forget(\App\Http\Middleware\SessionIdleTimeout::REMEMBER_KEY);
        }

        $user = Auth::user();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'mahasiswa') {
            return redirect()->route('borrower.dashboard');
        }

        if ($user->role === 'pegawai') {
            return redirect()->route('pegawai.dashboard');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors([
                'email' => 'Role akun tidak dikenali. Silakan hubungi administrator.',
            ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('landing')
            ->with('success', 'Anda berhasil logout.');
    }
}

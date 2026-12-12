@extends('layouts.app')

@section('content')

@include('auth._styles')

<div class="auth-page">
    <main class="auth-shell">
        <section class="auth-art" aria-label="Informasi SIPADU">
            <div class="auth-slideshow" aria-hidden="true">
                <img src="{{ asset('images/slideshow/upnvjnew.jpg') }}" alt="">
                <img src="{{ asset('images/slideshow/auditbti.jpg') }}" alt="">
                <img src="{{ asset('images/slideshow/fk.jpg') }}" alt="">
                <img src="{{ asset('images/slideshow/auditft.jpg') }}" alt="">
            </div>

            <div class="auth-art-copy">
                <p class="eyebrow">UPN "VETERAN" JAKARTA</p>
                <h1>Layanan peminjaman auditorium dalam satu portal.</h1>
                <p>
                    Kelola pengajuan dan informasi jadwal auditorium dengan lebih mudah melalui SIPADU.
                </p>
            </div>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form">
                <a href="{{ route('landing') }}" class="back">
                    <i data-lucide="arrow-left"></i>
                    <span>Kembali ke landing page</span>
                </a>

                <h2>Login</h2>

                <p class="auth-intro">
                    Masuk menggunakan email dan password akun Anda.
                </p>

                @if (session('success'))
                <div class="auth-alert-success" role="alert">
                    {{ session('success') }}
                </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}">
                    @csrf

                    <div class="auth-field">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            inputmode="email"
                            autocapitalize="none"
                            spellcheck="false"
                            value="{{ old('email') }}"
                            placeholder="Masukkan email"
                            autocomplete="username"
                            required
                            autofocus>
                        @error('email')
                        <p class="auth-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required>
                            <button
                                class="password-toggle"
                                type="button"
                                data-toggle-password="password"
                                aria-label="Tampilkan password"
                                aria-pressed="false">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                        @error('password')
                        <p class="auth-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="remember-row">
                        <label class="remember-label">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}>
                            <span>Ingat saya (30 hari)</span>
                        </label>
                    </div>

                    <button type="submit" class="btn wide">Masuk</button>
                </form>

                <p class="auth-switch">
                    Belum punya akun?
                    <a href="{{ route('register') }}">Daftar</a>
                </p>
            </div>
        </section>
    </main>
</div>

<script src="https://unpkg.com/lucide@latest"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) {
            window.lucide.createIcons();
        }

        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                if (!input) return;

                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';

                button.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
                button.setAttribute('aria-pressed', String(isHidden));
                button.innerHTML = `<i data-lucide="${isHidden ? 'eye-off' : 'eye'}"></i>`;

                if (window.lucide) {
                    window.lucide.createIcons();
                }
            });
        });
    });
</script>

@endsection
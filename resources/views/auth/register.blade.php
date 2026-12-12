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

                <h1>Mulai ajukan peminjaman auditorium.</h1>

                <p>
                    Buat akun SIPADU untuk mengakses layanan peminjaman auditorium dengan lebih mudah.
                </p>
            </div>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form is-register">
                <a href="{{ route('landing') }}" class="back">
                    <i data-lucide="arrow-left"></i>
                    <span>Kembali ke landing page</span>
                </a>

                <h2>Daftar Akun</h2>

                <p class="auth-intro">
                    Isi data dasar menggunakan email UPNVJ yang sesuai dengan status Anda.
                </p>

                <form method="POST" action="{{ route('register.post') }}">
                    @csrf

                    <div class="auth-field">
                        <label for="name">Nama Lengkap</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            placeholder="Masukkan nama lengkap"
                            autocomplete="name"
                            required>
                        @error('name')
                        <p class="auth-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="email">Email UPNVJ</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            inputmode="email"
                            autocapitalize="none"
                            spellcheck="false"
                            value="{{ old('email') }}"
                            placeholder="Masukkan email UPNVJ"
                            autocomplete="email"
                            aria-describedby="emailHint"
                            required>
                        <p class="auth-error" id="emailClientError" hidden></p>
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
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password"
                                minlength="8"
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

                    <div class="auth-field">
                        <label for="password_confirmation">Ulangi Password</label>
                        <div class="password-field">
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                placeholder="Ulangi password"
                                autocomplete="new-password"
                                minlength="8"
                                required>

                            <button
                                class="password-toggle"
                                type="button"
                                data-toggle-password="password_confirmation"
                                aria-label="Tampilkan password"
                                aria-pressed="false">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn wide">Daftar</button>
                </form>

                <p class="auth-switch">
                    Sudah punya akun?
                    <a href="{{ route('login') }}">Login</a>
                </p>
            </div>
        </section>
    </main>
</div>

<script src="https://unpkg.com/lucide@latest"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (window.lucide) {
            window.lucide.createIcons();
        }

        document.querySelectorAll('[data-toggle-password]').forEach(function(button) {
            button.addEventListener('click', function() {
                const input = document.getElementById(button.dataset.togglePassword);
                const showing = input.type === 'password';

                input.type = showing ? 'text' : 'password';

                button.setAttribute(
                    'aria-label',
                    showing ? 'Sembunyikan password' : 'Tampilkan password'
                );

                button.setAttribute(
                    'aria-pressed',
                    showing ? 'true' : 'false'
                );

                button.innerHTML = showing ?
                    '<i data-lucide="eye-off"></i>' :
                    '<i data-lucide="eye"></i>';

                if (window.lucide) {
                    window.lucide.createIcons();
                }
            });
        });

        // Validasi format email UPNVJ (sama dengan aturan di server)
        const emailInput = document.getElementById('email');
        const emailError = document.getElementById('emailClientError');

        function checkUpnvjEmail(raw) {
            const email = raw.trim().toLowerCase();
            if (!email) return '';

            const studentDomain = '@mahasiswa.upnvj.ac.id';
            const employeeDomain = '@upnvj.ac.id';

            if (email.endsWith(studentDomain)) {
                const local = email.slice(0, -studentDomain.length);
                return /^[0-9]{1,10}$/.test(local) ?
                    '' :
                    'Email mahasiswa tidak valid.';
            }

            if (email.endsWith(employeeDomain)) {
                const local = email.slice(0, -employeeDomain.length);
                return /^(?=.*[a-z])[a-z0-9]+(\.[a-z0-9]+)*$/.test(local) ?
                    '' :
                    'Email pegawai tidak valid.';
            }

            return email.includes('@') ?
                'Gunakan email UPNVJ yang valid!' :
                '';
        }

        if (emailInput && emailError) {
            const updateEmailState = function() {
                const message = checkUpnvjEmail(emailInput.value);
                emailInput.setCustomValidity(message);
                emailError.textContent = message;
                emailError.hidden = message === '';
            };

            emailInput.addEventListener('input', updateEmailState);
            emailInput.addEventListener('blur', updateEmailState);
        }
    });
</script>

@endsection
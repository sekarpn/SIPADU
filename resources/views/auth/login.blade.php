@extends('layouts.app')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    html,
    body {
        width: 100%;
        height: 100%;
        margin: 0;
        overflow: hidden !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
        font-family: "Plus Jakarta Sans", sans-serif;
    }

    /* Sembunyikan scrollbar seluruh halaman */
    * {
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    *::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    body {
        min-height: 100vh;
    }

    .auth-page,
    .auth-page * {
        font-family: "Plus Jakarta Sans", sans-serif;
    }

    .auth-page {
        position: fixed;
        inset: 0;
        z-index: 20;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100vh;
        height: 100dvh;
        padding: clamp(12px, 2.2vw, 30px);
        overflow: hidden !important;
        background: #e9efec;
    }

    .auth-shell {
        width: min(1320px, 100%);
        height: 100%;
        max-height: 900px;
        min-height: 0;
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        overflow: hidden;
        background: #fff;
        border: 1px solid #dce5e0;
        border-radius: 18px;
        box-shadow: 0 18px 55px rgba(24, 55, 37, .09);
    }

    .auth-art {
        position: relative;
        isolation: isolate;
        min-width: 0;
        min-height: 0;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: clamp(28px, 4.5vw, 68px);
        color: #fff;
        background: #24563d;
    }

    .auth-slideshow {
        position: absolute;
        inset: 0;
        z-index: -2;
        background: #24563d;
    }

    .auth-slideshow img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0;
        animation: authSlide 20s infinite;
    }

    .auth-slideshow img:nth-child(1) {
        animation-delay: 0s;
    }

    .auth-slideshow img:nth-child(2) {
        animation-delay: 5s;
    }

    .auth-slideshow img:nth-child(3) {
        animation-delay: 10s;
    }

    .auth-slideshow img:nth-child(4) {
        animation-delay: 15s;
    }

    .auth-art::after {
        content: "";
        position: absolute;
        inset: 0;
        z-index: -1;
        background: linear-gradient(180deg,
                rgba(12, 48, 29, .20) 0%,
                rgba(12, 48, 29, .35) 40%,
                rgba(12, 48, 29, .88) 100%);
    }

    .auth-art-copy {
        max-width: 520px;
    }

    .auth-art .eyebrow {
        margin: 0 0 14px;
        color: rgba(255, 255, 255, .82);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.8px;
    }

    .auth-art h1 {
        max-width: 520px;
        margin: 0 0 16px;
        color: #fff;
        font-size: clamp(27px, 3.1vw, 43px);
        font-weight: 800;
        line-height: 1.14;
        letter-spacing: -1.2px;
    }

    .auth-art-copy>p:last-child {
        max-width: 430px;
        margin: 0;
        color: rgba(255, 255, 255, .9);
        font-size: 14px;
        line-height: 1.75;
    }

    @keyframes authSlide {

        0%,
        5% {
            opacity: 0;
        }

        10%,
        27% {
            opacity: 1;
        }

        32%,
        100% {
            opacity: 0;
        }
    }

    /* FORM PANEL */
    .auth-form-panel {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 0;
        min-height: 0;
        overflow: hidden !important;
        padding: clamp(24px, 4vw, 62px);
        box-sizing: border-box;
        background: #fff;
    }

    .auth-form {
        width: min(440px, 100%);
        margin: auto;
        color: #172b20;
    }

    /* TAUTAN KEMBALI + UKURAN PANAH PROPORSIONAL */
    .auth-form .back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin: 0 0 24px;
        color: #2f7d58;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.2;
        text-decoration: none;
        transition: color .18s ease;
    }

    .auth-form .back svg {
        width: 15px;
        height: 15px;
        stroke-width: 2.2;
        flex-shrink: 0;
        transition: transform .18s ease;
    }

    .auth-form .back:hover {
        color: #225e41;
    }

    .auth-form .back:hover svg {
        transform: translateX(-2px);
    }

    .auth-form h2 {
        margin: 0 0 8px;
        color: #172b20;
        font-size: clamp(25px, 2.4vw, 31px);
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -0.025em;
    }

    .auth-intro {
        margin: 0 0 20px;
        color: #68736c;
        font-size: 13px;
        line-height: 1.6;
    }

    /* NOTIFIKASI SUKSES SETELAH REGISTRASI */
    .auth-alert-success {
        margin: 0 0 18px;
        padding: 11px 14px;
        border: 1px solid #b7dec9;
        border-radius: 8px;
        background: #eaf6ef;
        color: #1c5439;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
    }

    .auth-form form {
        display: flex;
        flex-direction: column;
    }

    .auth-form form>label {
        margin: 0 0 8px;
        color: #20372a;
        font-size: 12px;
        font-weight: 700;
    }

    .auth-form input:not([type=checkbox]) {
        box-sizing: border-box;
        width: 100%;
        height: 44px;
        margin: 0 0 18px;
        padding: 0 13px;
        border: 1px solid #dce5e0;
        border-radius: 8px;
        outline: none;
        background: #fff;
        color: #172b20;
        font-size: 13px;
        font-weight: 400;
    }

    /* Sembunyikan ikon password bawaan browser */
    .auth-form input[type="password"]::-ms-reveal,
    .auth-form input[type="password"]::-ms-clear,
    .auth-form input[type="password"]::-webkit-password-reveal-button,
    .auth-form input[type="password"]::-webkit-credentials-auto-fill-button {
        display: none !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    .auth-form input[type="password"] {
        -webkit-appearance: none;
        appearance: none;
    }

    .auth-form input:focus {
        border-color: #2f7d58;
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .14);
    }

    .password-field {
        position: relative;
        margin: 0 0 18px;
    }

    .auth-form .password-field input {
        margin: 0;
        padding-right: 48px;
    }

    .password-toggle {
        position: absolute;
        top: 5px;
        right: 5px;
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #68736c;
        cursor: pointer;
    }

    .password-toggle:hover {
        background: #eaf4ef;
        color: #2f7d58;
    }

    .password-toggle svg {
        width: 17px;
        height: 17px;
    }

    .remember-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 0 22px;
        color: #35443a;
        font-size: 12px;
    }

    .remember-row label {
        display: flex !important;
        align-items: center;
        gap: 8px;
        margin: 0 !important;
        font-weight: 500 !important;
        cursor: pointer;
    }

    .remember-row input {
        width: 14px;
        height: 14px;
        margin: 0;
        accent-color: #2f7d58;
    }

    .btn.wide {
        width: 100%;
        min-height: 44px;
        border: 1px solid #276b4c;
        border-radius: 8px;
        background: #2f7d58 !important;
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: background-color .18s ease;
    }

    .btn.wide:hover {
        background: #276b4c !important;
    }

    .auth-switch {
        margin: 24px 0 0;
        color: #68736c;
        font-size: 12px;
        text-align: center;
    }

    .auth-switch a {
        color: #2f7d58 !important;
        font-weight: 700;
        text-decoration: none;
    }

    .auth-error {
        margin: -10px 0 12px;
        color: #b32e2e;
        font-size: 11px;
    }

    .auth-page~.flash,
    body>.flash {
        position: fixed;
        z-index: 50;
        top: 12px;
        left: 50%;
        transform: translateX(-50%);
        max-width: min(520px, 90vw);
    }

    /* LAPTOP LAYAR PENDEK */
    @media (max-height: 650px) and (min-width: 761px) {
        .auth-page {
            align-items: flex-start;
            overflow-y: auto;
        }

        .auth-shell {
            height: auto;
            min-height: calc(100dvh - 2 * clamp(12px, 2.2vw, 30px));
            max-height: none;
        }

        .auth-form-panel {
            padding: 20px 32px;
        }

        .auth-form .back {
            margin-bottom: 14px;
        }

        .auth-intro {
            margin-bottom: 14px;
        }

        .auth-alert-success {
            margin-bottom: 12px;
            padding: 9px 12px;
        }

        .auth-form input:not([type=checkbox]) {
            height: 40px;
            margin-bottom: 12px;
        }

        .password-field {
            margin-bottom: 12px;
        }

        .password-toggle {
            top: 3px;
        }

        .remember-row {
            margin-bottom: 14px;
        }

        .auth-switch {
            margin-top: 14px;
        }
    }

    /* TABLET & MOBILE */
    @media (max-width: 760px) {

        html,
        body {
            height: auto;
            min-height: 100%;
            overflow-x: hidden !important;
            overflow-y: auto !important;
        }

        .auth-page {
            position: relative;
            inset: auto;
            align-items: flex-start;
            justify-content: center;
            width: 100%;
            height: auto;
            min-height: 100dvh;
            padding: 10px;
            overflow: visible !important;
        }

        .auth-shell {
            width: 100%;
            height: auto;
            min-height: calc(100dvh - 20px);
            max-height: none;
            grid-template-columns: minmax(0, .82fr) minmax(0, 1.18fr);
            border-radius: 12px;
        }

        .auth-art {
            padding: 22px;
        }

        .auth-art h1 {
            font-size: clamp(21px, 4vw, 30px);
        }

        .auth-art-copy>p:last-child {
            font-size: 12px;
        }

        .auth-form-panel {
            padding: 24px 20px;
            overflow: visible !important;
        }
    }

    /* MOBILE */
    @media (max-width: 560px) {
        .auth-page {
            padding: 10px 10px 28px;
        }

        .auth-shell {
            grid-template-columns: 1fr;
            grid-template-rows: auto auto;
            min-height: 0;
            height: auto;
            border-radius: 14px;
        }

        .auth-art {
            min-height: 145px;
            padding: 16px 20px;
        }

        .auth-art h1 {
            max-width: 440px;
            margin-bottom: 6px;
            font-size: 21px;
            line-height: 1.2;
        }

        .auth-art .eyebrow {
            margin-bottom: 6px;
        }

        .auth-art-copy>p:last-child {
            font-size: 11px;
            line-height: 1.45;
        }

        .auth-form-panel {
            padding: 26px 20px 44px;
        }

        .auth-form .back {
            margin-bottom: 12px;
        }

        .auth-intro {
            margin-bottom: 18px;
        }

        .auth-form input:not([type=checkbox]) {
            height: 42px;
            margin-bottom: 14px;
        }

        .password-field {
            margin-bottom: 14px;
        }

        .password-toggle {
            top: 4px;
        }

        .remember-row {
            margin-bottom: 16px;
        }

        .auth-switch {
            margin-top: 18px;
        }
    }
</style>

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

                    <label for="email">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        placeholder="Masukkan email"
                        autocomplete="username"
                        required
                        autofocus>

                    @error('email')
                    <p class="auth-error">{{ $message }}</p>
                    @enderror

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

                    <div class="remember-row">
                        <label>
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}>
                            Ingat saya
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
    document.addEventListener('DOMContentLoaded', function() {
        if (window.lucide) window.lucide.createIcons();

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

                if (window.lucide) window.lucide.createIcons();
            });
        });
    });
</script>

@endsection
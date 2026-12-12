@extends('layouts.app')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    html,
    body {
        width: 100%;
        height: 100%;
        height: 100dvh;
        max-height: 100dvh;
        margin: 0;
        padding: 0;
        overflow: hidden !important;
        overscroll-behavior: none !important;
        touch-action: manipulation;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
        font-family: "Plus Jakarta Sans", sans-serif;
    }

    html::-webkit-scrollbar,
    body::-webkit-scrollbar,
    .auth-page::-webkit-scrollbar,
    .auth-shell::-webkit-scrollbar,
    .auth-form-panel::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    .auth-page,
    .auth-page * {
        box-sizing: border-box;
        font-family: "Plus Jakarta Sans", sans-serif;
    }

    .auth-page {
        position: fixed;
        inset: 0;
        z-index: 20;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100vh;
        height: 100dvh;
        max-height: 100dvh;
        padding: clamp(24px, 4.2dvh, 52px) clamp(24px, 4.5vw, 68px);
        overflow: hidden !important;
        overscroll-behavior: none !important;
        background: #e9efec;
    }

    .auth-shell {
        width: min(1260px, 100%);
        height: min(800px, 100%);
        min-width: 0;
        min-height: 0;
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        overflow: hidden !important;
        background: #fff;
        border: 1px solid #dce5e0;
        border-radius: clamp(14px, 1.5vw, 20px);
        box-shadow: 0 18px 55px rgba(24, 55, 37, .09);
    }

    /* PANEL KIRI (VISUAL & COPY) */
    .auth-art {
        position: relative;
        isolation: isolate;
        min-width: 0;
        min-height: 0;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: clamp(20px, 3.8vw, 60px);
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
                rgba(12, 48, 29, .22) 0%,
                rgba(12, 48, 29, .42) 45%,
                rgba(12, 48, 29, .90) 100%);
    }

    .auth-art-copy {
        display: flex;
        flex-direction: column;
        max-width: 520px;
    }

    .auth-art .eyebrow {
        margin: 0 0 clamp(6px, 1.1dvh, 14px);
        color: rgba(255, 255, 255, .85);
        font-size: clamp(9.5px, 0.85vw, 11.5px);
        font-weight: 800;
        letter-spacing: 1.8px;
    }

    .auth-art h1 {
        max-width: 520px;
        margin: 0 0 clamp(8px, 1.4dvh, 16px);
        color: #fff;
        font-size: clamp(20px, min(2.6vw, 4.2dvh), 38px);
        font-weight: 800;
        line-height: 1.16;
        letter-spacing: -0.03em;
    }

    .auth-art-copy>p:last-child {
        max-width: 430px;
        margin: 0;
        color: rgba(255, 255, 255, .9);
        font-size: clamp(12px, min(1.02vw, 1.75dvh), 14px);
        line-height: 1.6;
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

    /* PANEL KANAN (FORM - TERKUNCI TANPA SCROLL) */
    .auth-form-panel {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 0;
        min-height: 0;
        height: 100%;
        padding: clamp(20px, 3.4dvh, 46px) clamp(22px, 3.8vw, 58px);
        background: #fff;
        overflow: hidden !important;
        overscroll-behavior: none !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    .auth-form {
        --gap-section: clamp(10px, 1.7dvh, 18px);
        --gap-field: clamp(8px, 1.35dvh, 14px);
        --gap-label: clamp(4px, 0.6dvh, 6px);
        --input-h: clamp(36px, 5dvh, 44px);

        width: min(468px, 100%);
        max-height: 100%;
        padding: clamp(10px, 1.8dvh, 22px) clamp(14px, 2.2vw, 28px);
        display: flex;
        flex-direction: column;
        justify-content: center;
        color: #172b20;
    }

    .auth-form .back {
        display: inline-flex;
        align-items: center;
        align-self: flex-start;
        gap: 6px;
        margin: 0 0 var(--gap-section);
        color: #2f7d58;
        font-size: clamp(11.5px, 0.95vw, 13px);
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
        margin: 0 0 clamp(4px, 0.8dvh, 8px);
        color: #172b20;
        font-size: clamp(20px, min(2.1vw, 3.4dvh), 28px);
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -0.025em;
    }

    .auth-intro {
        margin: 0 0 var(--gap-section);
        color: #68736c;
        font-size: clamp(12px, 0.95vw, 13.5px);
        line-height: 1.44;
    }

    /* SUSUNAN FIELD */
    .auth-form form {
        display: flex;
        flex-direction: column;
        gap: var(--gap-field);
        margin: 0;
    }

    .auth-field {
        display: flex;
        flex-direction: column;
        gap: var(--gap-label);
    }

    .auth-field label {
        margin: 0;
        color: #20372a;
        font-size: clamp(10.5px, min(0.82vw, 1.45dvh), 11.5px);
        font-weight: 700;
        line-height: 1.25;
    }

    .auth-form input:not([type="checkbox"]) {
        width: 100%;
        height: var(--input-h);
        margin: 0;
        padding: 0 13px;
        border: 1px solid #dce5e0;
        border-radius: 8px;
        outline: none;
        background: #fff;
        color: #172b20;
        font-size: clamp(13px, 0.95vw, 14px);
        font-weight: 400;
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .auth-form input:not([type="checkbox"])::placeholder {
        font-size: clamp(12px, 0.92vw, 13px);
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
        margin: 0;
    }

    .auth-form .password-field input {
        margin: 0;
        padding-right: 42px;
    }

    .password-toggle {
        position: absolute;
        top: 50%;
        right: 4px;
        transform: translateY(-50%);
        display: grid;
        place-items: center;
        width: 30px;
        height: 30px;
        padding: 0;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #68736c;
        cursor: pointer;
        transition: background-color .18s ease, color .18s ease;
    }

    .password-toggle:hover {
        background: #eaf4ef;
        color: #2f7d58;
    }

    .password-toggle svg {
        width: 15px;
        height: 15px;
    }

    .btn.wide {
        width: 100%;
        height: var(--input-h);
        margin-top: clamp(2px, 0.6dvh, 6px);
        border: 1px solid #276b4c;
        border-radius: 8px;
        background: #2f7d58 !important;
        color: #fff;
        font-size: clamp(13.5px, 1vw, 14.5px);
        font-weight: 700;
        cursor: pointer;
        transition: background-color .18s ease;
    }

    .btn.wide:hover {
        background: #276b4c !important;
    }

    .auth-switch {
        margin: var(--gap-section) 0 0;
        color: #68736c;
        font-size: clamp(12px, 0.92vw, 13px);
        line-height: 1.4;
        text-align: center;
    }

    .auth-switch a {
        margin-left: 3px;
        color: #2f7d58 !important;
        font-weight: 700;
        text-decoration: none;
    }

    .auth-switch a:hover {
        text-decoration: underline;
    }

    .auth-hint {
        margin: 0;
        color: #6b7280;
        font-size: clamp(11px, 0.82vw, 12px);
        line-height: 1.3;
    }

    .auth-error {
        margin: 0;
        color: #b32e2e;
        font-size: clamp(11px, 0.82vw, 12px);
        line-height: 1.25;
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

    /* TABLET LANDSCAPE & MEDIUM SCREEN (<= 960px) */
    @media (max-width: 960px) {
        .auth-page {
            padding: clamp(22px, 3.6dvh, 36px) clamp(22px, 4vw, 42px);
        }

        .auth-shell {
            grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr);
            border-radius: 16px;
        }

        .auth-art {
            padding: 24px;
        }

        .auth-art .eyebrow {
            font-size: clamp(9.5px, 1.15vw, 11px);
        }

        .auth-art h1 {
            font-size: clamp(19px, 2.7vw, 28px);
        }

        .auth-art-copy>p:last-child {
            font-size: clamp(11.5px, 1.35vw, 13px);
        }

        .auth-form-panel {
            padding: clamp(18px, 2.8dvh, 30px) clamp(18px, 3vw, 32px);
        }

        .auth-form {
            padding: clamp(10px, 1.8dvh, 20px) clamp(12px, 2.2vw, 24px);
        }

        .auth-form .back {
            font-size: clamp(11.5px, 1.35vw, 12.5px);
        }

        .auth-form h2 {
            font-size: clamp(20px, 2.6vw, 26px);
        }

        .auth-intro {
            font-size: clamp(11.5px, 1.35vw, 13px);
        }

        .auth-field label {
            font-size: clamp(10px, 1.15vw, 11px);
        }

        .auth-form input:not([type="checkbox"]) {
            font-size: clamp(13px, 1.5vw, 14px);
        }

        .auth-form input:not([type="checkbox"])::placeholder {
            font-size: clamp(11.5px, 1.35vw, 12.5px);
        }

        .btn.wide {
            font-size: clamp(13.5px, 1.55vw, 14.5px);
        }

        .auth-switch {
            font-size: clamp(11.5px, 1.35vw, 12.5px);
        }

        .auth-hint,
        .auth-error {
            font-size: clamp(10.5px, 1.2vw, 11.5px);
        }
    }

    /* TABLET PORTRAIT & HANDPHONE (<= 768px portrait atau <= 640px) */
    @media (max-width: 768px) and (orientation: portrait),
    (max-width: 640px) {
        .auth-page {
            padding: clamp(16px, 3dvh, 28px) clamp(16px, 4.5vw, 26px);
        }

        .auth-shell {
            display: flex;
            flex-direction: column;
            width: 100%;
            height: 100%;
            max-height: none;
            border-radius: 14px;
        }

        .auth-art {
            flex: 0 0 clamp(68px, 12.5dvh, 145px);
            padding: clamp(10px, 1.8dvh, 20px) clamp(16px, 4vw, 24px);
            justify-content: flex-end;
        }

        .auth-art .eyebrow {
            margin: 0 0 2px;
            font-size: clamp(9px, 2.3vw, 10.5px);
            letter-spacing: 1.4px;
        }

        .auth-art h1 {
            margin: 0;
            font-size: clamp(15px, 4vw, 21px);
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .auth-art-copy>p:last-child {
            display: none;
        }

        .auth-form-panel {
            flex: 1 1 auto;
            min-height: 0;
            padding: clamp(12px, 2dvh, 22px) clamp(16px, 4vw, 28px);
        }

        .auth-form {
            --gap-section: clamp(8px, 1.5dvh, 16px);
            --gap-field: clamp(7px, 1.3dvh, 13px);
            --gap-label: clamp(3px, 0.5dvh, 5px);
            --input-h: clamp(35px, 5.1dvh, 43px);
            width: min(460px, 100%);
            padding: clamp(8px, 1.5dvh, 18px) clamp(12px, 3.2vw, 22px);
        }

        .auth-form .back {
            font-size: clamp(11.5px, 3.1vw, 13px);
        }

        .auth-form h2 {
            font-size: clamp(19px, 4.9vw, 25px);
        }

        .auth-intro {
            font-size: clamp(11.5px, 3.1vw, 13px);
        }

        .auth-field label {
            font-size: clamp(9.5px, min(2.5vw, 1.35dvh), 11px);
        }

        /* Font 16px mencegah iOS Safari auto-zoom saat input difokuskan */
        .auth-form input:not([type="checkbox"]) {
            font-size: 16px;
            padding: 0 11px;
        }

        .auth-form input:not([type="checkbox"])::placeholder {
            font-size: clamp(11.5px, 3.1vw, 13px);
        }

        .btn.wide {
            font-size: clamp(14px, 3.7vw, 15px);
        }

        .auth-switch {
            font-size: clamp(11.5px, 3.1vw, 13px);
        }

        .auth-hint,
        .auth-error {
            font-size: clamp(10.5px, 2.8vw, 11.5px);
        }
    }

    /* HANDPHONE LAYAR PENDEK / VIRTUAL KEYBOARD AKTIF (tinggi <= 560px) */
    @media (max-width: 640px) and (max-height: 560px) {
        .auth-page {
            padding: 12px 14px;
        }

        .auth-art {
            flex: 0 0 52px;
            padding: 8px 14px;
        }

        .auth-art .eyebrow {
            display: none;
        }

        .auth-art h1 {
            font-size: 13.5px;
        }

        .auth-form-panel {
            padding: 8px 14px;
        }

        .auth-form {
            --gap-section: 5px;
            --gap-field: 5px;
            --gap-label: 2px;
            --input-h: 31px;
            padding: 6px 8px;
        }

        .auth-form .back,
        .auth-intro {
            display: none;
        }

        .auth-form h2 {
            font-size: 17px;
            margin-bottom: 5px;
        }

        .auth-field label {
            font-size: 9px;
        }

        .auth-form input:not([type="checkbox"]) {
            font-size: 14.5px;
        }

        .auth-form input:not([type="checkbox"])::placeholder {
            font-size: 11px;
        }

        .btn.wide {
            font-size: 13px;
        }

        .auth-switch {
            font-size: 11px;
        }
    }

    /* HANDPHONE LANDSCAPE (lebar > tinggi & tinggi <= 520px) */
    @media (min-width: 480px) and (max-height: 520px) {
        .auth-page {
            padding: 12px 16px;
        }

        .auth-shell {
            display: grid;
            grid-template-columns: minmax(0, 0.78fr) minmax(0, 1.22fr);
            border-radius: 12px;
        }

        .auth-art {
            flex: initial;
            height: 100%;
            padding: 16px;
        }

        .auth-art h1 {
            font-size: 17px;
            margin-bottom: 0;
        }

        .auth-art-copy>p:last-child {
            display: none;
        }

        .auth-form-panel {
            padding: 8px 16px;
        }

        .auth-form {
            --gap-section: 5px;
            --gap-field: 4px;
            --gap-label: 2px;
            --input-h: 30px;
            padding: 6px 10px;
        }

        .auth-form .back,
        .auth-intro {
            display: none;
        }

        .auth-form h2 {
            font-size: 17px;
            margin-bottom: 4px;
        }

        .auth-field label {
            font-size: 9px;
        }

        .auth-form input:not([type="checkbox"]) {
            font-size: 14px;
        }

        .auth-form input:not([type="checkbox"])::placeholder {
            font-size: 11px;
        }

        .btn.wide {
            font-size: 13px;
        }

        .auth-switch {
            font-size: 11px;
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

                <h1>Mulai ajukan peminjaman auditorium.</h1>

                <p>
                    Buat akun SIPADU untuk mengakses layanan peminjaman auditorium dengan lebih mudah.
                </p>
            </div>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form">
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

        window.addEventListener('scroll', function() {
            if (window.scrollX !== 0 || window.scrollY !== 0) {
                window.scrollTo(0, 0);
            }
        }, {
            passive: true
        });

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
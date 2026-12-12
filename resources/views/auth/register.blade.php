@extends('layouts.app')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    html,
    body {
        width: 100%;
        height: 100%;
        height: 100dvh;
        margin: 0;
        padding: 0;
        overflow: hidden !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
        font-family: "Plus Jakarta Sans", sans-serif;
    }

    html::-webkit-scrollbar,
    body::-webkit-scrollbar {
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
        padding: clamp(10px, 2vw, 28px);
        overflow: hidden;
        background: #e9efec;
    }

    .auth-shell {
        width: min(1320px, 100%);
        height: 100%;
        max-height: 880px;
        min-height: 0;
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        overflow: hidden;
        background: #fff;
        border: 1px solid #dce5e0;
        border-radius: 18px;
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
        padding: clamp(24px, 4vw, 64px);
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
        margin: 0 0 clamp(6px, 1.2vh, 14px);
        color: rgba(255, 255, 255, .85);
        font-size: clamp(10px, 1vw, 11px);
        font-weight: 800;
        letter-spacing: 1.8px;
    }

    .auth-art h1 {
        max-width: 520px;
        margin: 0 0 clamp(8px, 1.5vh, 16px);
        color: #fff;
        font-size: clamp(24px, 3vw, 42px);
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.03em;
    }

    .auth-art-copy>p:last-child {
        max-width: 430px;
        margin: 0;
        color: rgba(255, 255, 255, .9);
        font-size: clamp(12.5px, 1.1vw, 14px);
        line-height: 1.65;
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

    /* PANEL KANAN (FORM) */
    .auth-form-panel {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 0;
        min-height: 0;
        height: 100%;
        padding: clamp(16px, 3vh, 40px) clamp(20px, 3.8vw, 60px);
        background: #fff;
        /* Tetap bisa digulir lewat sentuhan/wheel jika error validasi muncul, tanpa scrollbar */
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    .auth-form-panel::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    .auth-form {
        width: min(440px, 100%);
        margin: auto;
        color: #172b20;
    }

    .auth-form .back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin: 0 0 clamp(10px, 2vh, 20px);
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
        margin: 0 0 clamp(4px, 0.8vh, 8px);
        color: #172b20;
        font-size: clamp(22px, 2.3vw, 30px);
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -0.025em;
    }

    .auth-intro {
        margin: 0 0 clamp(12px, 2vh, 20px);
        color: #68736c;
        font-size: clamp(12px, 1vw, 13px);
        line-height: 1.5;
    }

    /* SUSUNAN FIELD */
    .auth-form form {
        display: flex;
        flex-direction: column;
        gap: clamp(9px, 1.4vh, 14px);
    }

    .auth-field {
        display: flex;
        flex-direction: column;
        gap: clamp(4px, 0.6vh, 6px);
    }

    .auth-field label {
        margin: 0;
        color: #20372a;
        font-size: 12px;
        font-weight: 700;
    }

    .auth-form input:not([type=checkbox]) {
        width: 100%;
        height: clamp(38px, 5vh, 44px);
        margin: 0;
        padding: 0 13px;
        border: 1px solid #dce5e0;
        border-radius: 8px;
        outline: none;
        background: #fff;
        color: #172b20;
        font-size: 13px;
        font-weight: 400;
        transition: border-color .18s ease, box-shadow .18s ease;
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
        padding-right: 44px;
    }

    .password-toggle {
        position: absolute;
        top: 50%;
        right: 4px;
        transform: translateY(-50%);
        display: grid;
        place-items: center;
        width: 32px;
        height: 32px;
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
        width: 16px;
        height: 16px;
    }

    .btn.wide {
        width: 100%;
        height: clamp(40px, 5.2vh, 44px);
        margin-top: clamp(2px, 0.6vh, 6px);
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
        margin: clamp(12px, 2vh, 20px) 0 0;
        color: #68736c;
        font-size: 12px;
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
        font-size: 11px;
        line-height: 1.35;
    }

    .auth-error {
        margin: 0;
        color: #b32e2e;
        font-size: 11px;
        line-height: 1.35;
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

    /* TABLET (<= 820px) */
    @media (max-width: 820px) {
        .auth-page {
            padding: 12px;
        }

        .auth-shell {
            grid-template-columns: minmax(0, .82fr) minmax(0, 1.18fr);
            border-radius: 14px;
        }

        .auth-art {
            padding: 22px;
        }

        .auth-art h1 {
            font-size: clamp(20px, 3.2vw, 28px);
        }

        .auth-art-copy>p:last-child {
            font-size: 12px;
            line-height: 1.55;
        }

        .auth-form-panel {
            padding: 18px 20px;
        }
    }

    /* HANDPHONE / MOBILE PORTRAIT (<= 600px) */
    @media (max-width: 600px) {
        .auth-page {
            padding: 8px;
        }

        .auth-shell {
            display: flex;
            flex-direction: column;
            width: 100%;
            height: 100%;
            max-height: 100%;
            border-radius: 14px;
        }

        /* Header visual ringkas agar sisa layar cukup untuk seluruh form tanpa scroll */
        .auth-art {
            flex: 0 0 auto;
            min-height: 92px;
            max-height: 115px;
            padding: 14px 18px;
            justify-content: flex-end;
        }

        .auth-art .eyebrow {
            margin: 0 0 3px;
            font-size: 9.5px;
            letter-spacing: 1.4px;
        }

        .auth-art h1 {
            margin: 0;
            font-size: 17px;
            line-height: 1.22;
            letter-spacing: -0.02em;
        }

        /* Sembunyikan paragraf panjang di layar HP agar hemat ruang vertikal */
        .auth-art-copy>p:last-child {
            display: none;
        }

        .auth-form-panel {
            flex: 1 1 auto;
            min-height: 0;
            padding: 14px 18px;
            align-items: center;
        }

        .auth-form .back {
            margin-bottom: 8px;
            font-size: 12px;
        }

        .auth-form h2 {
            font-size: 20px;
            margin-bottom: 3px;
        }

        .auth-intro {
            font-size: 11.5px;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .auth-form form {
            gap: 8px;
        }

        .auth-field {
            gap: 3px;
        }

        .auth-field label {
            font-size: 11.5px;
        }

        .auth-form input:not([type=checkbox]) {
            height: 36px;
            font-size: 12.5px;
            padding: 0 11px;
        }

        .password-toggle {
            width: 30px;
            height: 30px;
        }

        .btn.wide {
            height: 38px;
            margin-top: 2px;
            font-size: 12.5px;
        }

        .auth-switch {
            margin-top: 10px;
            font-size: 11.5px;
        }
    }

    /* HANDPHONE LAYAR SANGAT PENDEK (misal iPhone SE / tinggi <= 670px) */
    @media (max-width: 600px) and (max-height: 670px) {
        .auth-page {
            padding: 6px;
        }

        .auth-art {
            min-height: 74px;
            max-height: 82px;
            padding: 10px 16px;
        }

        .auth-art h1 {
            font-size: 15.5px;
        }

        .auth-form-panel {
            padding: 10px 16px;
        }

        .auth-form .back {
            margin-bottom: 6px;
            font-size: 11.5px;
        }

        .auth-form h2 {
            font-size: 18px;
        }

        .auth-intro {
            display: none;
        }

        .auth-form form {
            gap: 6px;
            margin-top: 8px;
        }

        .auth-form input:not([type=checkbox]) {
            height: 34px;
            font-size: 12px;
        }

        .btn.wide {
            height: 36px;
        }

        .auth-switch {
            margin-top: 8px;
        }
    }

    /* =========================================================
       RITME JARAK ISI FORM
       Hanya mengatur isi konten (judul, teks, label, field, tombol).
       Kontainer (halaman, kartu, panel foto, panel form) TIDAK diubah.
       Jarak dihitung dari tinggi layar: lega di layar tinggi,
       rapat di layar pendek, dan dibatasi agar tidak terlalu jauh.
       ========================================================= */
    .auth-form {
        --gap-section: clamp(10px, 2vh, 20px);
        /* antar blok: tautan kembali, judul, intro, form, tautan bawah */
        --gap-field: clamp(8px, 1.7vh, 16px);
        /* antar field */
        --gap-label: clamp(4px, .7vh, 7px);
        /* label ke kolom isian */
        --input-h: clamp(38px, 5.4vh, 46px);
    }

    .auth-form .back {
        margin: 0 0 var(--gap-section);
    }

    .auth-form h2 {
        margin: 0 0 clamp(4px, .9vh, 8px);
    }

    .auth-intro {
        margin: 0 0 var(--gap-section);
        line-height: 1.5;
    }

    .auth-alert-success {
        margin: 0 0 var(--gap-section);
    }

    .auth-form form {
        gap: var(--gap-field);
        margin-top: 0;
    }

    .auth-field {
        gap: var(--gap-label);
    }

    .auth-field label {
        font-size: 12.5px;
        line-height: 1.2;
    }

    .auth-form input:not([type="checkbox"]) {
        height: var(--input-h);
    }

    .btn.wide {
        height: var(--input-h);
        margin-top: clamp(0px, .5vh, 4px);
    }

    .auth-switch {
        margin: var(--gap-section) 0 0;
        line-height: 1.4;
    }

    .auth-error,
    .auth-hint {
        line-height: 1.35;
    }

    /* HP: font 16px mencegah iOS Safari zoom otomatis saat field difokuskan */
    @media (max-width: 600px) {
        .auth-form {
            --input-h: clamp(40px, 5.8vh, 46px);
        }

        .auth-form input:not([type="checkbox"]) {
            font-size: 16px;
        }

        .btn.wide {
            font-size: 15px;
        }

        .password-toggle {
            width: 34px;
            height: 34px;
        }
    }

    /* HP pendek: kalimat intro disembunyikan oleh kontainer, jadi judul diberi jarak ke field pertama */
    @media (max-width: 600px) and (max-height: 670px) {
        .auth-form h2 {
            margin-bottom: 10px;
        }
    }

    /* LAYAR PENDEK (tinggi <= 520px, mis. HP landscape): isi dipadatkan agar tetap muat */
    @media (max-height: 520px) {
        .auth-form {
            --gap-section: 8px;
            --gap-field: 5px;
            --gap-label: 3px;
            --input-h: 32px;
        }

        .auth-form .back,
        .auth-intro {
            display: none;
        }

        .auth-form h2 {
            margin-bottom: 8px;
            font-size: 19px;
        }

        .auth-field label {
            font-size: 12px;
        }

        .btn.wide {
            margin-top: 0;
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
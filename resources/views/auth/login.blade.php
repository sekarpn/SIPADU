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
    body::-webkit-scrollbar,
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
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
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
        margin: 0 0 clamp(12px, 2.2vh, 22px);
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
        margin: 0 0 clamp(14px, 2.2vh, 22px);
        color: #68736c;
        font-size: clamp(12px, 1vw, 13px);
        line-height: 1.5;
    }

    /* NOTIFIKASI SUKSES SETELAH REGISTRASI */
    .auth-alert-success {
        margin: 0 0 clamp(12px, 2vh, 18px);
        padding: 10px 13px;
        border: 1px solid #b7dec9;
        border-radius: 8px;
        background: #eaf6ef;
        color: #1c5439;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.45;
    }

    /* SUSUNAN FIELD */
    .auth-form form {
        display: flex;
        flex-direction: column;
        gap: clamp(11px, 1.8vh, 16px);
    }

    .auth-field {
        display: flex;
        flex-direction: column;
        gap: clamp(4px, 0.7vh, 7px);
    }

    .auth-field label {
        margin: 0;
        color: #20372a;
        font-size: 12px;
        font-weight: 700;
    }

    .auth-form input:not([type="checkbox"]) {
        width: 100%;
        height: clamp(38px, 5.2vh, 44px);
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

    .auth-form .remember-row {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between;
        gap: 10px;
        margin: 0;
        color: #35443a;
        font-size: 12px;
    }

    .auth-form .remember-label {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 8px;
        margin: 0 !important;
        font-weight: 500;
        line-height: 1.2;
        white-space: nowrap;
        cursor: pointer;
        user-select: none;
    }

    .auth-form .remember-label input[type="checkbox"] {
        display: inline-block !important;
        flex-shrink: 0;
        width: 15px !important;
        height: 15px !important;
        margin: 0 !important;
        padding: 0 !important;
        accent-color: #2f7d58;
        cursor: pointer;
    }

    .auth-form .remember-label span {
        display: inline-block;
        line-height: 1.2;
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
        margin: clamp(14px, 2.2vh, 22px) 0 0;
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
            padding: 20px;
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

        .auth-art {
            flex: 0 0 auto;
            min-height: 110px;
            max-height: 135px;
            padding: 16px 18px;
            justify-content: flex-end;
        }

        .auth-art .eyebrow {
            margin: 0 0 4px;
            font-size: 9.5px;
            letter-spacing: 1.4px;
        }

        .auth-art h1 {
            margin: 0;
            font-size: 18px;
            line-height: 1.22;
            letter-spacing: -0.02em;
        }

        .auth-art-copy>p:last-child {
            display: none;
        }

        .auth-form-panel {
            flex: 1 1 auto;
            min-height: 0;
            padding: 18px;
            align-items: center;
        }

        .auth-form .back {
            margin-bottom: 12px;
            font-size: 12px;
        }

        .auth-form h2 {
            font-size: 22px;
            margin-bottom: 4px;
        }

        .auth-intro {
            font-size: 12px;
            margin-bottom: 14px;
        }

        .auth-form form {
            gap: 11px;
        }

        .auth-field {
            gap: 4px;
        }

        .auth-form input:not([type="checkbox"]) {
            height: 40px;
            font-size: 13px;
            padding: 0 12px;
        }

        .btn.wide {
            height: 41px;
            font-size: 13px;
        }

        .auth-switch {
            margin-top: 14px;
        }
    }

    /* HANDPHONE LAYAR SANGAT PENDEK (tinggi <= 670px) */
    @media (max-width: 600px) and (max-height: 670px) {
        .auth-page {
            padding: 6px;
        }

        .auth-art {
            min-height: 82px;
            max-height: 92px;
            padding: 12px 16px;
        }

        .auth-art h1 {
            font-size: 16px;
        }

        .auth-form-panel {
            padding: 12px 16px;
        }

        .auth-form .back {
            margin-bottom: 8px;
            font-size: 11.5px;
        }

        .auth-form h2 {
            font-size: 19px;
        }

        .auth-intro {
            margin-bottom: 10px;
            font-size: 11.5px;
        }

        .auth-form form {
            gap: 8px;
        }

        .auth-form input:not([type="checkbox"]) {
            height: 36px;
            font-size: 12.5px;
        }

        .btn.wide {
            height: 38px;
        }

        .auth-switch {
            margin-top: 10px;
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
                            <span>Ingat saya</span>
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
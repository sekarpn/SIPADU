{{-- Gaya bersama halaman Login & Register SIPADU.
     Halaman dikunci pas satu layar (tanpa scroll). Semua jarak memakai clamp() berbasis tinggi layar,
     sehingga rapat di layar pendek dan lega di layar tinggi. --}}
<style>
    html,
    body {
        width: 100%;
        height: 100%;
        margin: 0;
        padding: 0;
        overflow: hidden;
        background: #e9efec;
    }

    .auth-page,
    .auth-page *,
    .auth-page *::before,
    .auth-page *::after {
        box-sizing: border-box;
    }

    /* =========================================================
       HALAMAN (DIKUNCI SATU LAYAR)
       ========================================================= */
    .auth-page {
        --auth-pad: clamp(8px, 2.2vw, 28px);
        --auth-green: #2f7d58;
        --auth-green-dark: #276b4c;
        --auth-ink: #172b20;
        --auth-muted: #68736c;
        --auth-line: #dce5e0;

        position: fixed;
        inset: 0;
        z-index: 20;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100vh;
        height: 100dvh;
        overflow: hidden;
        padding:
            max(var(--auth-pad), env(safe-area-inset-top)) max(var(--auth-pad), env(safe-area-inset-right)) max(var(--auth-pad), env(safe-area-inset-bottom)) max(var(--auth-pad), env(safe-area-inset-left));
        background: #e9efec;
    }

    .auth-shell {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        width: min(1120px, 100%);
        height: min(780px, calc(100vh - 2 * var(--auth-pad)));
        height: min(780px, calc(100dvh - 2 * var(--auth-pad)));
        max-height: 100%;
        overflow: hidden;
        background: #fff;
        border: 1px solid var(--auth-line);
        border-radius: 18px;
        box-shadow: 0 18px 55px rgba(24, 55, 37, .09);
    }

    /* =========================================================
       PANEL KIRI (FOTO & KALIMAT PEMBUKA)
       ========================================================= */
    .auth-art {
        position: relative;
        isolation: isolate;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        min-width: 0;
        min-height: 0;
        padding: clamp(22px, 4vw, 56px);
        overflow: hidden;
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
                rgba(12, 48, 29, .45) 45%,
                rgba(12, 48, 29, .90) 100%);
    }

    .auth-art-copy {
        display: flex;
        flex-direction: column;
        max-width: 500px;
    }

    .auth-art .eyebrow {
        margin: 0 0 clamp(6px, 1.3vh, 12px);
        color: rgba(255, 255, 255, .85);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.8px;
    }

    .auth-art h1 {
        max-width: 500px;
        margin: 0 0 clamp(8px, 1.6vh, 14px);
        color: #fff;
        font-size: clamp(24px, 2.8vw, 38px);
        font-weight: 800;
        line-height: 1.18;
        letter-spacing: -0.03em;
    }

    .auth-art-copy>p:last-child {
        max-width: 420px;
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

    @media (prefers-reduced-motion: reduce) {
        .auth-slideshow img {
            animation: none;
        }

        .auth-slideshow img:first-child {
            opacity: 1;
        }
    }

    /* =========================================================
       PANEL KANAN (FORM)
       Halaman tidak digulir. Panel ini hanya punya "jaring
       pengaman" scroll tersembunyi untuk kasus darurat (mis.
       keyboard HP menutupi layar atau banyak pesan error),
       supaya field tidak pernah terpotong tanpa bisa dijangkau.
       ========================================================= */
    .auth-form-panel {
        display: flex;
        min-width: 0;
        min-height: 0;
        padding: clamp(16px, 3.4vh, 44px) clamp(20px, 4vw, 56px);
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        scrollbar-width: none;
        -ms-overflow-style: none;
        background: #fff;
    }

    .auth-form-panel::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }

    .auth-form {
        /* Ritme jarak: dihitung dari tinggi layar */
        --gap-section: clamp(10px, 2vh, 20px);
        /* antar blok (judul, intro, form, tautan) */
        --gap-field: clamp(8px, 1.7vh, 16px);
        /* antar field */
        --gap-label: clamp(4px, .7vh, 7px);
        /* label ke input */
        --input-h: clamp(38px, 5.4vh, 46px);

        width: min(420px, 100%);
        margin: auto;
        color: var(--auth-ink);
    }

    .auth-form .back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin: 0 0 var(--gap-section);
        color: var(--auth-green);
        font-size: 13px;
        font-weight: 600;
        line-height: 1.2;
        text-decoration: none;
        transition: color .18s ease;
    }

    .auth-form .back svg {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
        stroke-width: 2.2;
        transition: transform .18s ease;
    }

    .auth-form .back:hover {
        color: #225e41;
    }

    .auth-form .back:hover svg {
        transform: translateX(-2px);
    }

    .auth-form h2 {
        margin: 0 0 clamp(4px, .9vh, 8px);
        color: var(--auth-ink);
        font-size: clamp(22px, 2.4vw, 30px);
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -0.025em;
    }

    .auth-intro {
        margin: 0 0 var(--gap-section);
        color: var(--auth-muted);
        font-size: 13px;
        line-height: 1.5;
    }

    .auth-alert-success {
        margin: 0 0 var(--gap-section);
        padding: 10px 13px;
        border: 1px solid #b7dec9;
        border-radius: 8px;
        background: #eaf6ef;
        color: #1c5439;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.45;
    }

    /* ---------- Susunan field ---------- */
    .auth-form form {
        display: flex;
        flex-direction: column;
        gap: var(--gap-field);
    }

    .auth-field {
        display: flex;
        flex-direction: column;
        gap: var(--gap-label);
        min-width: 0;
    }

    .auth-field label {
        margin: 0;
        color: #20372a;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.2;
    }

    .auth-form input:not([type="checkbox"]) {
        width: 100%;
        height: var(--input-h);
        margin: 0;
        padding: 0 13px;
        border: 1px solid var(--auth-line);
        border-radius: 8px;
        outline: none;
        background: #fff;
        color: var(--auth-ink);
        font-size: 14px;
        font-weight: 400;
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .auth-form input::placeholder {
        color: #98a39c;
    }

    .auth-form input:focus {
        border-color: var(--auth-green);
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .14);
    }

    /* Sembunyikan ikon password bawaan browser (diganti tombol mata sendiri) */
    .auth-form input[type="password"] {
        -webkit-appearance: none;
        appearance: none;
    }

    .auth-form input[type="password"]::-ms-reveal,
    .auth-form input[type="password"]::-ms-clear,
    .auth-form input[type="password"]::-webkit-password-reveal-button,
    .auth-form input[type="password"]::-webkit-credentials-auto-fill-button {
        display: none !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    .password-field {
        position: relative;
        margin: 0;
    }

    .auth-form .password-field input {
        padding-right: 44px;
    }

    .password-toggle {
        position: absolute;
        top: 50%;
        right: 4px;
        transform: translateY(-50%);
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: var(--auth-muted);
        cursor: pointer;
        transition: background-color .18s ease, color .18s ease;
    }

    .password-toggle:hover {
        background: #eaf4ef;
        color: var(--auth-green);
    }

    .password-toggle svg {
        width: 16px;
        height: 16px;
    }

    .auth-form .remember-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0;
        color: #35443a;
        font-size: 13px;
    }

    .auth-form .remember-label {
        display: inline-flex;
        flex-direction: row;
        align-items: center;
        gap: 8px;
        margin: 0;
        font-weight: 500;
        line-height: 1.2;
        cursor: pointer;
        user-select: none;
    }

    .auth-form .remember-label input[type="checkbox"] {
        display: inline-block;
        flex-shrink: 0;
        width: 16px;
        height: 16px;
        margin: 0;
        padding: 0;
        accent-color: var(--auth-green);
        cursor: pointer;
    }

    .btn.wide {
        width: 100%;
        height: var(--input-h);
        margin-top: clamp(0px, .5vh, 4px);
        border: 1px solid var(--auth-green-dark);
        border-radius: 8px;
        background: var(--auth-green) !important;
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: background-color .18s ease;
    }

    .btn.wide:hover {
        background: var(--auth-green-dark) !important;
    }

    .auth-switch {
        margin: var(--gap-section) 0 0;
        color: var(--auth-muted);
        font-size: 13px;
        line-height: 1.4;
        text-align: center;
    }

    .auth-switch a {
        margin-left: 3px;
        color: var(--auth-green) !important;
        font-weight: 700;
        text-decoration: none;
    }

    .auth-switch a:hover {
        text-decoration: underline;
    }

    .auth-error {
        margin: 0;
        color: #b32e2e;
        font-size: 12px;
        line-height: 1.35;
    }

    .auth-hint {
        margin: 0;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.35;
    }

    .auth-form a:focus-visible,
    .auth-form button:focus-visible,
    .auth-form .remember-label input:focus-visible {
        outline: 2px solid var(--auth-green);
        outline-offset: 2px;
    }

    /* =========================================================
       LAYAR PENDEK (semua lebar): rapatkan agar tetap muat
       tanpa scroll. Tinggi <= 640px: sembunyikan kalimat intro.
       ========================================================= */
    @media (max-height: 640px) {
        .auth-intro {
            display: none;
        }

        .auth-form h2 {
            margin-bottom: clamp(8px, 1.6vh, 12px);
        }
    }

    /* =========================================================
       TABLET (<= 900px): foto di atas, form di bawah
       ========================================================= */
    @media (max-width: 900px) {
        .auth-shell {
            display: flex;
            flex-direction: column;
            width: min(680px, 100%);
            height: min(900px, calc(100vh - 2 * var(--auth-pad)));
            height: min(900px, calc(100dvh - 2 * var(--auth-pad)));
            border-radius: 16px;
        }

        .auth-art {
            flex: 0 0 clamp(110px, 22dvh, 230px);
            padding: clamp(16px, 3vh, 28px) 28px;
        }

        .auth-art h1 {
            font-size: clamp(20px, 3.6vw, 28px);
        }

        .auth-form-panel {
            flex: 1 1 auto;
            padding: clamp(14px, 3vh, 36px) 28px;
        }

        .auth-form {
            width: min(460px, 100%);
        }
    }

    /* =========================================================
       HANDPHONE PORTRAIT (<= 600px)
       Font input 16px agar iOS Safari tidak zoom otomatis.
       ========================================================= */
    @media (max-width: 600px) {
        .auth-page {
            --auth-pad: 8px;
        }

        .auth-shell {
            width: 100%;
            border-radius: 14px;
        }

        .auth-art {
            flex: 0 0 auto;
            min-height: clamp(70px, 14dvh, 120px);
            padding: 14px 18px;
        }

        .auth-art .eyebrow {
            margin-bottom: 3px;
            font-size: 9.5px;
            letter-spacing: 1.4px;
        }

        .auth-art h1 {
            margin: 0;
            font-size: 18px;
            line-height: 1.22;
        }

        .auth-art-copy>p:last-child {
            display: none;
        }

        .auth-form-panel {
            padding: clamp(12px, 2.4vh, 22px) 18px;
        }

        .auth-form {
            --input-h: clamp(40px, 5.8vh, 46px);
        }

        .auth-form input:not([type="checkbox"]) {
            font-size: 16px;
        }

        .btn.wide {
            font-size: 15px;
        }
    }

    /* HP portrait pendek (tinggi <= 700px): banner dipadatkan */
    @media (max-width: 600px) and (max-height: 700px) {
        .auth-art {
            min-height: 58px;
            padding: 10px 16px;
        }

        .auth-art .eyebrow {
            display: none;
        }

        .auth-art h1 {
            font-size: 15.5px;
        }

        .auth-form .back {
            margin-bottom: 8px;
        }
    }

    /* HP portrait sangat pendek (tinggi <= 520px): foto disembunyikan */
    @media (max-width: 600px) and (max-height: 520px) {
        .auth-art {
            display: none;
        }
    }

    @media (max-width: 360px) {
        .auth-form-panel {
            padding-left: 14px;
            padding-right: 14px;
        }

        .auth-form h2 {
            font-size: 21px;
        }
    }

    /* =========================================================
       HP LANDSCAPE / LAYAR PENDEK (tinggi <= 520px, landscape)
       Foto disembunyikan. Form Register dibuat 2 kolom supaya
       4 field tetap muat tanpa scroll.
       ========================================================= */
    @media (max-height: 520px) and (orientation: landscape) {
        .auth-page {
            --auth-pad: 6px;
        }

        .auth-shell {
            width: min(720px, 100%);
            height: 100%;
        }

        .auth-art,
        .auth-form .back,
        .auth-intro {
            display: none;
        }

        .auth-form-panel {
            padding: 10px 20px;
        }

        .auth-form {
            --gap-section: 8px;
            --gap-field: 8px;
            --gap-label: 3px;
            --input-h: 36px;

            width: min(640px, 100%);
        }

        .auth-form h2 {
            margin-bottom: 8px;
            font-size: 20px;
        }

        .auth-form input:not([type="checkbox"]) {
            font-size: 14px;
        }

        .auth-form.is-register form {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: var(--gap-field) 12px;
        }

        .auth-form.is-register form .btn.wide {
            grid-column: 1 / -1;
        }
    }
</style>
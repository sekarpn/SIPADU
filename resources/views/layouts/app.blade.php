<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title ?? 'SIPADU' }}</title>

    {{-- FAVICON SIPADU: sumber utama public/images/logo/LogoFavicon_sipadu.png, ukuran lain dibuat dari logo yang sama --}}
    <link rel="icon" type="image/png" href="{{ asset('images/logo/LogoFavicon_sipadu.png') }}?v=4">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/icons/favicon-16.png') }}?v=4">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=4">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/icons/favicon-48.png') }}?v=4">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/favicon-192.png') }}?v=4">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=4">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}?v=4">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}?v=4">
    <meta name="theme-color" content="#46715d">
    <meta name="application-name" content="SIPADU">
    <meta name="apple-mobile-web-app-title" content="SIPADU">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/sipadu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sipadu-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sipadu-select.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/sipadu-responsive.css') }}?v=1">

    <style>
        /* Satu keluarga font untuk seluruh SIPADU: landing, auth, sidebar, topbar, dan konten */
        html,
        body,
        body *,
        body *::before,
        body *::after {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
        }

        /* Ikon berbasis SVG tetap dirender sebagai ikon, bukan glyph font */
        svg,
        svg * {
            font-family: inherit !important;
        }

        /* Cegah horizontal overflow di seluruh viewport termasuk saat animasi toast */
        html,
        body {
            max-width: 100%;
            overflow-x: clip;
        }

        /* Samakan jarak kanan dan kiri seluruh kontainer glass & white di pengaturan dengan kontainer sebelah kiri */
        :is([data-settings-page],
            [class*="settings-page"],
            [id*="settingsPage"],
            [class*="profile-page"],
            [class*="password-page"],
            [class*="notification-page"]) {
            width: 100% !important;
            max-width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            box-sizing: border-box !important;
        }

        :is([data-settings-page],
            [class*="settings-page"],
            [id*="settingsPage"],
            [class*="profile-page"],
            [class*="password-page"],
            [class*="notification-page"]) :is(.glass-card, .card-glass, [class*="glass"], .white-card, .card-white, [class*="white"], .card, .panel-card, .box) {
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            box-sizing: border-box !important;
        }

        /* Samakan posisi panah dropdown dengan posisi ikon lihat password (jarak kanan 16px) */
        body select:not([multiple]) {
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            appearance: none !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%234c6456' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 16px center !important;
            background-size: 16px 16px !important;
            padding-right: 44px !important;
        }

        body select:not([multiple]):disabled {
            cursor: not-allowed;
        }

        /* ==========================================================================
           HILANGKAN SELURUH BANNER ALERT YANG STAY DI LAYAR (SEMUA HALAMAN)
           ========================================================================== */
        :is(div.flash,
            div.alert,
            section.alert,
            aside.alert,
            div[class$="-alert"],
            section[class$="-alert"],
            aside[class$="-alert"],
            div[class*="-alert "],
            div[role="alert"]):not(.sipadu-toast) {
            display: none !important;
        }

        /* ==========================================================================
           SISTEM NOTIFIKASI TOAST SIPADU (DESKTOP KANAN ATAS, MOBILE LEBAR PENUH DI ATAS)
           ========================================================================== */
        .sipadu-toast-container {
            position: fixed !important;
            top: calc(22px + env(safe-area-inset-top, 0px)) !important;
            right: 22px !important;
            left: auto !important;
            bottom: auto !important;
            z-index: 2147483647 !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-end !important;
            width: min(360px, calc(100vw - 32px)) !important;
            max-width: 100% !important;
            pointer-events: none !important;
            box-sizing: border-box !important;
        }

        .sipadu-toast {
            position: relative !important;
            width: 100% !important;
            display: flex !important;
            align-items: flex-start !important;
            gap: 10px !important;
            padding: 11px 38px 13px 12px !important;
            border-radius: 14px !important;
            max-height: min(120px, 24vh) !important;
            backdrop-filter: blur(18px) saturate(150%) !important;
            -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
            box-shadow: 0 14px 34px rgba(22, 54, 38, 0.14), 0 4px 12px rgba(22, 54, 38, 0.06) !important;
            overflow: hidden !important;
            pointer-events: auto !important;
            box-sizing: border-box !important;
            opacity: 0;
            transform: translate3d(28px, -8px, 0) scale(0.98);
            transition: transform 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.28s ease !important;
        }

        .sipadu-toast.is-visible {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        .sipadu-toast.is-hiding {
            opacity: 0;
            transform: translate3d(32px, 0, 0) scale(0.97);
            transition: transform 0.28s ease, opacity 0.24s ease !important;
        }

        .sipadu-toast-icon {
            width: 30px !important;
            height: 30px !important;
            border-radius: 9px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0 !important;
            margin-top: 1px !important;
        }

        .sipadu-toast-icon svg {
            width: 16px !important;
            height: 16px !important;
            display: block !important;
        }

        .sipadu-toast-body {
            flex: 1 1 auto !important;
            min-width: 0 !important;
        }

        .sipadu-toast-title {
            display: block !important;
            font-size: 12.5px !important;
            font-weight: 800 !important;
            letter-spacing: -0.01em !important;
            line-height: 1.3 !important;
            margin: 0 0 1px !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            white-space: nowrap !important;
        }

        .sipadu-toast-message {
            margin: 0 !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            line-height: 1.4 !important;
            overflow-wrap: anywhere !important;
            display: -webkit-box !important;
            -webkit-box-orient: vertical !important;
            -webkit-line-clamp: 2 !important;
            line-clamp: 2 !important;
            overflow: hidden !important;
        }

        .sipadu-toast-close {
            position: absolute !important;
            top: 8px !important;
            right: 8px !important;
            width: 24px !important;
            height: 24px !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 8px !important;
            background: rgba(22, 54, 38, 0.06) !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            line-height: 0 !important;
            transition: background 0.18s ease, transform 0.15s ease !important;
        }

        .sipadu-toast-close:hover {
            background: rgba(22, 54, 38, 0.13) !important;
            transform: scale(1.05);
        }

        .sipadu-toast-close svg {
            width: 14px !important;
            height: 14px !important;
            display: block !important;
        }

        .sipadu-toast-progress {
            position: absolute !important;
            left: 0 !important;
            bottom: 0 !important;
            height: 3px !important;
            width: 100% !important;
            transform-origin: left center !important;
        }

        /* 1. HIJAU — SUKSES / DISETUJUI (PALET SIPADU) */
        .sipadu-toast--success {
            background: linear-gradient(145deg, rgba(242, 249, 245, 0.96) 0%, rgba(220, 252, 231, 0.94) 100%) !important;
            border: 1px solid rgba(31, 122, 73, 0.28) !important;
        }

        .sipadu-toast--success .sipadu-toast-icon {
            background: rgba(31, 122, 73, 0.15) !important;
            color: #1f7a49 !important;
        }

        .sipadu-toast--success .sipadu-toast-title {
            color: #163626 !important;
        }

        .sipadu-toast--success .sipadu-toast-message {
            color: #294735 !important;
        }

        .sipadu-toast--success .sipadu-toast-close {
            color: #1f7a49 !important;
        }

        .sipadu-toast--success .sipadu-toast-progress {
            background: #1f7a49 !important;
        }

        /* 2. MERAH — ERROR / DITOLAK / GAGAL (PALET SIPADU) */
        .sipadu-toast--error {
            background: linear-gradient(145deg, rgba(254, 242, 242, 0.96) 0%, rgba(254, 226, 226, 0.94) 100%) !important;
            border: 1px solid rgba(220, 38, 38, 0.28) !important;
        }

        .sipadu-toast--error .sipadu-toast-icon {
            background: rgba(220, 38, 38, 0.14) !important;
            color: #b91c1c !important;
        }

        .sipadu-toast--error .sipadu-toast-title {
            color: #7f1d1d !important;
        }

        .sipadu-toast--error .sipadu-toast-message {
            color: #991b1b !important;
        }

        .sipadu-toast--error .sipadu-toast-close {
            color: #b91c1c !important;
        }

        .sipadu-toast--error .sipadu-toast-progress {
            background: #dc2626 !important;
        }

        /* 3. KUNING — PERINGATAN / PERLU REVISI / BENTROK (PALET SIPADU) */
        .sipadu-toast--warning {
            background: linear-gradient(145deg, rgba(255, 251, 235, 0.96) 0%, rgba(254, 243, 199, 0.94) 100%) !important;
            border: 1px solid rgba(217, 119, 6, 0.30) !important;
        }

        .sipadu-toast--warning .sipadu-toast-icon {
            background: rgba(217, 119, 6, 0.15) !important;
            color: #b45309 !important;
        }

        .sipadu-toast--warning .sipadu-toast-title {
            color: #78350f !important;
        }

        .sipadu-toast--warning .sipadu-toast-message {
            color: #92400e !important;
        }

        .sipadu-toast--warning .sipadu-toast-close {
            color: #b45309 !important;
        }

        .sipadu-toast--warning .sipadu-toast-progress {
            background: #d97706 !important;
        }

        /* 4. BIRU — INFORMASI / MENUNGGU VERIFIKASI (PALET SIPADU) */
        .sipadu-toast--info {
            background: linear-gradient(145deg, rgba(240, 249, 255, 0.96) 0%, rgba(224, 242, 254, 0.94) 100%) !important;
            border: 1px solid rgba(2, 132, 199, 0.28) !important;
        }

        .sipadu-toast--info .sipadu-toast-icon {
            background: rgba(2, 132, 199, 0.14) !important;
            color: #0369a1 !important;
        }

        .sipadu-toast--info .sipadu-toast-title {
            color: #0c4a6e !important;
        }

        .sipadu-toast--info .sipadu-toast-message {
            color: #075985 !important;
        }

        .sipadu-toast--info .sipadu-toast-close {
            color: #0369a1 !important;
        }

        .sipadu-toast--info .sipadu-toast-progress {
            background: #0284c9 !important;
        }

        /* TAMPILAN MOBILE & LAYAR KECIL: RINGKAS, DI ATAS, TIDAK MENUTUPI LAYAR */
        @media (max-width: 640px) {
            .sipadu-toast-container {
                top: calc(8px + env(safe-area-inset-top, 0px)) !important;
                right: 10px !important;
                left: 10px !important;
                width: auto !important;
                max-width: none !important;
                align-items: stretch !important;
            }

            .sipadu-toast {
                padding: 8px 34px 10px 9px !important;
                border-radius: 12px !important;
                gap: 8px !important;
                max-height: min(84px, 16vh) !important;
                transform: translate3d(0, -18px, 0) scale(0.98);
            }

            .sipadu-toast.is-visible {
                transform: translate3d(0, 0, 0) scale(1);
            }

            .sipadu-toast.is-hiding {
                transform: translate3d(0, -20px, 0) scale(0.97);
            }

            .sipadu-toast-icon {
                width: 26px !important;
                height: 26px !important;
                border-radius: 8px !important;
                margin-top: 0 !important;
            }

            .sipadu-toast-icon svg {
                width: 14px !important;
                height: 14px !important;
            }

            .sipadu-toast-title {
                font-size: 12px !important;
            }

            .sipadu-toast-message {
                font-size: 11.5px !important;
                line-height: 1.35 !important;
                -webkit-line-clamp: 2 !important;
                line-clamp: 2 !important;
            }

            .sipadu-toast-close {
                width: 24px !important;
                height: 24px !important;
                top: 6px !important;
                right: 6px !important;
            }
        }

        @media (max-width: 380px) {
            .sipadu-toast-container {
                right: 8px !important;
                left: 8px !important;
            }

            .sipadu-toast {
                padding: 7px 32px 9px 8px !important;
                gap: 7px !important;
            }

            .sipadu-toast-icon {
                width: 24px !important;
                height: 24px !important;
            }

            .sipadu-toast-message {
                font-size: 11px !important;
            }
        }

        /* Layar pendek (landscape HP): satu baris pesan agar tidak menutupi konten */
        @media (max-height: 480px) {
            .sipadu-toast-container {
                width: min(340px, calc(100vw - 20px)) !important;
            }

            .sipadu-toast {
                max-height: 64px !important;
            }

            .sipadu-toast-message {
                -webkit-line-clamp: 1 !important;
                line-clamp: 1 !important;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .sipadu-toast,
            .sipadu-toast-close,
            .sipadu-toast-progress {
                transition: none !important;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

    @php
    $sipaduToasts = [];

    if ($errors->any()) {
    $firstError = $errors->first();
    $extraErrorCount = $errors->count() - 1;
    $sipaduToasts[] = [
    'type' => 'error',
    'title' => 'Periksa Kembali Data',
    'message' => $extraErrorCount > 0
    ? $firstError . ' (+' . $extraErrorCount . ' kesalahan lainnya)'
    : $firstError,
    ];
    } else {
    foreach (['error' => 'error', 'warning' => 'warning', 'success' => 'success', 'info' => 'info', 'status' => 'info'] as $sessionKey => $toastType) {
    if (session($sessionKey)) {
    $sipaduToasts[] = [
    'type' => $toastType,
    'message' => session($sessionKey),
    ];
    break;
    }
    }
    }
    @endphp

    {{-- CONTAINER NOTIFIKASI (DESKTOP KANAN BAWAH, MOBILE ATAS) --}}
    <div
        class="sipadu-toast-container"
        id="sipaduToastContainer"
        data-toasts="{{ json_encode($sipaduToasts) }}"
        aria-live="polite"
        aria-atomic="true"></div>

    {{ $slot ?? '' }}

    @yield('content')

    <script>
        (function() {
            const TOAST_META = {
                success: {
                    title: 'Berhasil',
                    priority: 2,
                    duration: 6500,
                    icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'
                },
                error: {
                    title: 'Terjadi Kesalahan',
                    priority: 4,
                    duration: 8000,
                    icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
                },
                warning: {
                    title: 'Perhatian',
                    priority: 3,
                    duration: 8000,
                    icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
                },
                info: {
                    title: 'Informasi',
                    priority: 1,
                    duration: 6500,
                    icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
                }
            };

            const INLINE_ALERT_SELECTOR = [
                'div.flash',
                'div.alert',
                'section.alert',
                'aside.alert',
                'div[class$="-alert"]',
                'section[class$="-alert"]',
                'aside[class$="-alert"]',
                'div[class*="-alert "]',
                'div[role="alert"]'
            ].join(', ');

            const CLASS_TYPE_MAP = [{
                    classes: ['error', 'is-error', 'danger', 'alert-danger'],
                    type: 'error'
                },
                {
                    classes: ['warning', 'is-warning', 'alert-warning'],
                    type: 'warning'
                },
                {
                    classes: ['info', 'is-info', 'alert-info'],
                    type: 'info'
                },
                {
                    classes: ['success', 'is-success', 'alert-success'],
                    type: 'success'
                }
            ];

            let activeToast = null;

            function ensureContainer() {
                let container = document.getElementById('sipaduToastContainer');
                if (!container) {
                    container = document.createElement('div');
                    container.id = 'sipaduToastContainer';
                    container.className = 'sipadu-toast-container';
                    container.setAttribute('aria-live', 'polite');
                    container.setAttribute('aria-atomic', 'true');
                }
                if (container.parentElement !== document.body) {
                    document.body.appendChild(container);
                }
                return container;
            }

            const TYPE_PATTERNS = {
                error: /(gagal|ditolak|kesalahan|tidak dapat|tidak bisa|tidak valid|tidak cocok|tidak ditemukan|tidak diizinkan|tidak memiliki akses|kedaluwarsa|melebihi|terlalu besar|sudah terdaftar|sudah digunakan|wajib diisi|wajib diunggah|\berror\b)/,
                warning: /(revisi|bentrok|peringatan|perhatian|batas|terkunci|belum lengkap|dibatalkan|dinonaktifkan|nonaktif|segera berakhir)/,
                success: /(berhasil|disetujui|disimpan|tersimpan|dikirim|terkirim|diajukan|diperbarui|ditambahkan|dihapus|diaktifkan|dibuat|sukses)/,
                info: /(informasi|menunggu|pending|jadwal|catatan|pembaruan)/
            };

            // Menentukan jenis notifikasi dari isi pesan, lalu menyelaraskannya dengan jenis dari server
            function inferTypeFromText(text) {
                if (TYPE_PATTERNS.error.test(text)) return 'error';
                if (/berhasil|sukses/.test(text)) return 'success';
                if (TYPE_PATTERNS.warning.test(text)) return 'warning';
                if (TYPE_PATTERNS.success.test(text)) return 'success';
                if (TYPE_PATTERNS.info.test(text)) return 'info';
                return null;
            }

            function classifyTypeByContent(message, givenType) {
                const text = String(message || '').toLowerCase();
                const inferred = inferTypeFromText(text);
                const given = givenType && TOAST_META[givenType] ? givenType : null;

                if (!given) return inferred || 'success';
                if (given === 'success' && (inferred === 'error' || inferred === 'warning')) return inferred;
                if (given === 'error' && inferred === 'success') return 'success';
                if (given === 'info' && inferred === 'error') return 'error';
                if (given === 'info' && inferred === 'success') return 'success';
                return given;
            }

            // Judul yang sesuai konteks pesan (urutan penting: aturan paling spesifik lebih dulu)
            const TITLE_RULES = [
                [/(pengajuan|peminjaman|booking).*(disetujui)|disetujui/, 'success', 'Pengajuan Disetujui'],
                [/(pengajuan|peminjaman|booking).*(ditolak)/, 'error', 'Pengajuan Ditolak'],
                [/revisi/, 'warning', 'Permintaan Revisi'],
                [/bentrok/, 'warning', 'Jadwal Bentrok'],
                [/dibatalkan/, null, 'Pengajuan Dibatalkan'],
                [/(kata sandi|password)/, 'success', 'Kata Sandi Diperbarui'],
                [/(draf|draft)/, 'success', 'Draf Tersimpan'],
                [/dinonaktifkan/, null, 'Akun Dinonaktifkan'],
                [/diaktifkan/, 'success', 'Akun Diaktifkan'],
                [/dihapus/, 'success', 'Data Dihapus'],
                [/(ditambahkan|dibuat)/, 'success', 'Data Ditambahkan'],
                [/(dikirim|terkirim|diajukan)/, 'success', 'Pengajuan Terkirim'],
                [/(disimpan|tersimpan|diperbarui)/, 'success', 'Perubahan Disimpan'],
                [/(melebihi|terlalu besar)/, 'error', 'Ukuran Berkas Terlalu Besar'],
                [/(tidak valid|wajib diisi|wajib diunggah|tidak cocok)/, 'error', 'Periksa Kembali Data']
            ];

            function resolveTitle(type, message, customTitle) {
                if (customTitle) return customTitle;
                const text = String(message || '').toLowerCase();
                for (const rule of TITLE_RULES) {
                    if ((rule[1] === null || rule[1] === type) && rule[0].test(text)) return rule[2];
                }
                return TOAST_META[type].title;
            }

            // Pesan panjang diringkas agar notifikasi tetap pendek (teks lengkap tersedia lewat tooltip)
            function shortenMessage(text, max) {
                if (text.length <= max) return text;
                let cut = text.slice(0, max);
                const sentenceEnd = Math.max(cut.lastIndexOf('. '), cut.lastIndexOf('! '), cut.lastIndexOf('? '));
                if (sentenceEnd >= Math.floor(max * 0.5)) return cut.slice(0, sentenceEnd + 1);
                const lastSpace = cut.lastIndexOf(' ');
                if (lastSpace > 0) cut = cut.slice(0, lastSpace);
                return cut.replace(/[\s,;:.\-–]+$/, '') + '…';
            }

            // Seragamkan teks: spasi rapi, awal kalimat kapital, diakhiri tanda baca
            function normalizeMessage(message) {
                let text = String(message || '').replace(/\s+/g, ' ').trim();
                if (!text) return '';
                text = text.charAt(0).toUpperCase() + text.slice(1);
                if (!/[.!?…)"”]$/.test(text)) text += '.';
                return text;
            }

            function dismissToast(toast, immediate) {
                if (!toast) return;
                if (toast._timerId) {
                    clearTimeout(toast._timerId);
                    toast._timerId = null;
                }
                if (activeToast === toast) {
                    activeToast = null;
                }
                if (immediate) {
                    toast.remove();
                    return;
                }
                if (toast.dataset.closing === '1') return;
                toast.dataset.closing = '1';
                toast.classList.remove('is-visible');
                toast.classList.add('is-hiding');
                setTimeout(function() {
                    toast.remove();
                }, 300);
            }

            window.sipaduNotify = function(message, type, customTitle, customDuration) {
                const cleanMessage = normalizeMessage(message);
                if (!cleanMessage) return;

                const resolvedType = classifyTypeByContent(cleanMessage, type);
                const container = ensureContainer();

                if (activeToast) {
                    dismissToast(activeToast, true);
                }
                container.innerHTML = '';

                const meta = TOAST_META[resolvedType];
                const duration = Number(customDuration) > 0 ? Number(customDuration) : meta.duration;
                const title = resolveTitle(resolvedType, cleanMessage, customTitle);

                const toast = document.createElement('div');
                toast.className = 'sipadu-toast sipadu-toast--' + resolvedType;
                toast.setAttribute('role', resolvedType === 'error' || resolvedType === 'warning' ? 'alert' : 'status');

                const iconWrap = document.createElement('span');
                iconWrap.className = 'sipadu-toast-icon';
                iconWrap.innerHTML = meta.icon;

                const body = document.createElement('div');
                body.className = 'sipadu-toast-body';

                const titleEl = document.createElement('strong');
                titleEl.className = 'sipadu-toast-title';
                titleEl.textContent = title;

                const msgEl = document.createElement('p');
                msgEl.className = 'sipadu-toast-message';
                msgEl.textContent = shortenMessage(cleanMessage, window.innerWidth <= 640 ? 90 : 120);
                if (msgEl.textContent !== cleanMessage) toast.title = cleanMessage;

                body.appendChild(titleEl);
                body.appendChild(msgEl);

                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.className = 'sipadu-toast-close';
                closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
                closeBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

                const progress = document.createElement('span');
                progress.className = 'sipadu-toast-progress';

                toast.appendChild(iconWrap);
                toast.appendChild(body);
                toast.appendChild(closeBtn);
                toast.appendChild(progress);
                container.appendChild(toast);
                activeToast = toast;

                requestAnimationFrame(function() {
                    toast.classList.add('is-visible');
                });

                let remaining = duration;
                let startTime = Date.now();

                function startTimer() {
                    startTime = Date.now();
                    progress.style.transition = 'transform ' + remaining + 'ms linear';
                    requestAnimationFrame(function() {
                        progress.style.transform = 'scaleX(0)';
                    });
                    toast._timerId = setTimeout(function() {
                        dismissToast(toast, false);
                    }, remaining);
                }

                function pauseTimer() {
                    if (!toast._timerId) return;
                    clearTimeout(toast._timerId);
                    toast._timerId = null;
                    const elapsed = Date.now() - startTime;
                    remaining = Math.max(800, remaining - elapsed);
                    const ratio = Math.max(0, Math.min(1, remaining / duration));
                    progress.style.transition = 'none';
                    progress.style.transform = 'scaleX(' + ratio + ')';
                }

                closeBtn.addEventListener('click', function() {
                    dismissToast(toast, false);
                });

                toast.addEventListener('mouseenter', pauseTimer);
                toast.addEventListener('mouseleave', function() {
                    if (toast.dataset.closing !== '1') {
                        startTimer();
                    }
                });

                startTimer();
            };

            function detectElementToastType(el) {
                for (const entry of CLASS_TYPE_MAP) {
                    if (entry.classes.some(function(cls) {
                            return el.classList.contains(cls);
                        })) {
                        return entry.type;
                    }
                }
                return null;
            }

            function extractInlineAlerts(root) {
                const scope = root || document;
                const extracted = [];

                scope.querySelectorAll(INLINE_ALERT_SELECTOR).forEach(function(el) {
                    if (el.classList.contains('sipadu-toast') || el.closest('#sipaduToastContainer')) {
                        return;
                    }
                    if (el.dataset.toastAbsorbed === '1') return;
                    el.dataset.toastAbsorbed = '1';

                    const type = detectElementToastType(el);
                    const listItems = Array.from(el.querySelectorAll('li'))
                        .map(function(li) {
                            return li.textContent.trim();
                        })
                        .filter(Boolean);

                    const rawText = listItems.length > 0 ?
                        (listItems.length > 1 ? listItems[0] + ' (+' + (listItems.length - 1) + ' lainnya)' : listItems[0]) :
                        el.textContent.replace(/\s+/g, ' ').trim();

                    el.style.setProperty('display', 'none', 'important');
                    el.remove();

                    if (rawText) {
                        extracted.push({
                            type: classifyTypeByContent(rawText, type),
                            title: listItems.length > 0 ? 'Periksa Kembali Data' : null,
                            message: rawText
                        });
                    }
                });

                return extracted;
            }

            function pickHighestPriority(items) {
                if (!items || items.length === 0) return null;
                return items.slice().sort(function(a, b) {
                    return (TOAST_META[b.type]?.priority || 0) - (TOAST_META[a.type]?.priority || 0);
                })[0];
            }

            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('[data-confirm]').forEach(function(el) {
                    el.addEventListener('click', function(e) {
                        if (!confirm(el.dataset.confirm)) {
                            e.preventDefault();
                        }
                    });
                });

                const container = ensureContainer();
                const candidates = [];

                try {
                    const initialToasts = JSON.parse(container.dataset.toasts || '[]');
                    if (Array.isArray(initialToasts)) {
                        initialToasts.forEach(function(item) {
                            if (item && item.message) {
                                candidates.push({
                                    type: classifyTypeByContent(item.message, item.type || null),
                                    title: item.title || null,
                                    message: item.message
                                });
                            }
                        });
                    }
                } catch (e) {}

                extractInlineAlerts(document).forEach(function(item) {
                    candidates.push(item);
                });

                const chosenInitial = pickHighestPriority(candidates);
                if (chosenInitial) {
                    window.sipaduNotify(chosenInitial.message, chosenInitial.type, chosenInitial.title);
                }

                if (window.MutationObserver && document.body) {
                    const observer = new MutationObserver(function(mutations) {
                        mutations.forEach(function(mutation) {
                            mutation.addedNodes.forEach(function(node) {
                                if (node.nodeType !== 1) return;
                                if (node.id === 'sipaduToastContainer' || node.classList.contains('sipadu-toast')) return;
                                const chosenDynamic = pickHighestPriority(extractInlineAlerts(node.parentElement || document));
                                if (chosenDynamic) {
                                    window.sipaduNotify(chosenDynamic.message, chosenDynamic.type, chosenDynamic.title);
                                }
                            });
                        });
                    });
                    observer.observe(document.body, {
                        childList: true,
                        subtree: true
                    });
                }
            });
        })();
    </script>

    {{-- AUTO LOGOUT SEMUA ROLE (MAHASISWA, PEGAWAI, ADMIN) SAAT TIDAK AKTIF --}}
    @auth
    @if (in_array(strtolower((string) auth()->user()->role), \App\Http\Middleware\SessionIdleTimeout::ROLES, true) && !\App\Http\Middleware\SessionIdleTimeout::isExemptedByRemember(request(), auth()->user()))
    <style>
        .sipadu-idle-banner {
            position: fixed;
            left: 50%;
            bottom: 24px;
            transform: translateX(-50%);
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 14px;
            max-width: calc(100% - 32px);
            padding: 12px 16px;
            border-radius: 12px;
            background: #1f2937;
            color: #fff;
            font-size: 13px;
            line-height: 1.4;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .25);
        }

        .sipadu-idle-banner[hidden] {
            display: none;
        }

        .sipadu-idle-banner button {
            flex-shrink: 0;
            border: 0;
            border-radius: 8px;
            padding: 8px 12px;
            background: #3f7a5c;
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }
    </style>

    <div
        class="sipadu-idle-banner"
        id="sipaduIdleBanner"
        role="alertdialog"
        aria-live="assertive"
        data-timeout-minutes="{{ max(1, (int) config('session.idle_timeout', 30)) }}"
        data-expired-url="{{ route('session.expired') }}"
        data-ping-url="{{ route('session.ping') }}"
        data-csrf-token="{{ csrf_token() }}"
        hidden>
        <span>Sesi Anda akan berakhir dalam <strong id="sipaduIdleCountdown">60</strong> detik karena tidak ada aktivitas.</span>
        <button type="button" id="sipaduIdleStay">Tetap login</button>
    </div>

    <script>
        (function() {
            const banner = document.getElementById('sipaduIdleBanner');
            const countdown = document.getElementById('sipaduIdleCountdown');
            const stayButton = document.getElementById('sipaduIdleStay');

            const TIMEOUT_MS = Math.max(
                1,
                Number(banner.dataset.timeoutMinutes) || 30
            ) * 60 * 1000;

            const WARNING_MS = Math.min(60 * 1000, TIMEOUT_MS / 2);
            const PING_EVERY_MS = Math.min(5 * 60 * 1000, TIMEOUT_MS / 2);

            const EXPIRED_URL = banner.dataset.expiredUrl;
            const PING_URL = banner.dataset.pingUrl;
            const CSRF_TOKEN = banner.dataset.csrfToken;
            const STORAGE_KEY = 'sipadu:lastActivity';

            let memoryLastActivity = Date.now();
            let lastPingAt = Date.now();
            let lastWriteAt = 0;
            let expired = false;

            function readLastActivity() {
                try {
                    const stored = parseInt(localStorage.getItem(STORAGE_KEY) || '0', 10);
                    return Math.max(stored || 0, memoryLastActivity);
                } catch (e) {
                    return memoryLastActivity;
                }
            }

            function writeLastActivity(time) {
                memoryLastActivity = time;
                try {
                    localStorage.setItem(STORAGE_KEY, String(time));
                } catch (e) {}
            }

            function ping() {
                lastPingAt = Date.now();

                fetch(PING_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }).then(function(response) {
                    if (response.status === 401 || response.status === 419) {
                        expire();
                    }
                }).catch(function() {});
            }

            function markActivity() {
                if (expired) return;

                const now = Date.now();

                // Aktivitas baru tidak dapat menghidupkan sesi yang sudah melewati batas.
                if (now - readLastActivity() >= TIMEOUT_MS) {
                    expire();
                    return;
                }

                if (now - lastWriteAt > 1000) {
                    lastWriteAt = now;
                    writeLastActivity(now);
                }

                if (now - lastPingAt >= PING_EVERY_MS) {
                    ping();
                }

                banner.hidden = true;
            }

            function expire() {
                if (expired) return;

                expired = true;
                window.location.href = EXPIRED_URL;
            }

            function check() {
                if (expired) return;

                const idle = Date.now() - readLastActivity();

                if (idle >= TIMEOUT_MS) {
                    expire();
                    return;
                }

                if (idle >= TIMEOUT_MS - WARNING_MS) {
                    countdown.textContent = String(
                        Math.ceil((TIMEOUT_MS - idle) / 1000)
                    );
                    banner.hidden = false;
                } else {
                    banner.hidden = true;
                }
            }

            ['mousedown', 'keydown', 'scroll', 'touchstart', 'pointermove'].forEach(function(eventName) {
                window.addEventListener(eventName, markActivity, {
                    passive: true,
                    capture: true
                });
            });

            stayButton.addEventListener('click', function() {
                writeLastActivity(Date.now());
                ping();
                banner.hidden = true;
            });

            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) check();
            });

            // AJAX yang ditolak karena sesi habis langsung diarahkan ke halaman sesi berakhir.
            const originalFetch = window.fetch.bind(window);

            window.fetch = function() {
                return originalFetch.apply(null, arguments).then(function(response) {
                    if (
                        (response.status === 401 || response.status === 419) &&
                        response.url.indexOf(location.origin) === 0
                    ) {
                        expire();
                    }

                    return response;
                });
            };

            writeLastActivity(Date.now());
            setInterval(check, 1000);
        })();
    </script>
    @endif
    @endauth

    <script src="{{ asset('js/sipadu-select.js') }}?v=1"></script>
    <script src="{{ asset('js/sipadu-upload.js') }}?v=1" data-chunk-url="{{ route('uploads.chunk', [], false) }}" data-navigate-once></script>
    @stack('scripts')

</body>

</html>
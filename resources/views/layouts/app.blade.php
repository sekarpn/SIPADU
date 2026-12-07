<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title ?? 'SIPADU' }}</title>

    {{-- FAVICON SIPADU --}}
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo/LogoFavicon_sipadu.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/sipadu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sipadu-theme.css') }}">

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

        /* Samakan jarak kanan dan kiri seluruh kontainer glass & white di pengaturan dengan kontainer sebelah kiri */
        [data-settings-page],
        [class*="settings-page"],
        [id*="settingsPage"],
        [class*="profile-page"],
        [class*="password-page"],
        [class*="notification-page"] {
            width: 100% !important;
            max-width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            box-sizing: border-box !important;
        }

        [data-settings-page] .glass-card,
        [data-settings-page] .card-glass,
        [data-settings-page] [class*="glass"],
        [data-settings-page] .white-card,
        [data-settings-page] .card-white,
        [data-settings-page] [class*="white"],
        [data-settings-page] .card,
        [data-settings-page] .panel-card,
        [data-settings-page] .box,
        [class*="settings-page"] .glass-card,
        [class*="settings-page"] .card-glass,
        [class*="settings-page"] [class*="glass"],
        [class*="settings-page"] .white-card,
        [class*="settings-page"] .card-white,
        [class*="settings-page"] [class*="white"],
        [class*="settings-page"] .card,
        [class*="settings-page"] .panel-card,
        [class*="settings-page"] .box,
        [id*="settingsPage"] .glass-card,
        [id*="settingsPage"] .card-glass,
        [id*="settingsPage"] [class*="glass"],
        [id*="settingsPage"] .white-card,
        [id*="settingsPage"] .card-white,
        [id*="settingsPage"] [class*="white"],
        [id*="settingsPage"] .card,
        [id*="settingsPage"] .panel-card,
        [id*="settingsPage"] .box,
        [class*="profile-page"] [class*="glass"],
        [class*="profile-page"] [class*="white"],
        [class*="profile-page"] .card,
        [class*="profile-page"] .box,
        [class*="password-page"] [class*="glass"],
        [class*="password-page"] [class*="white"],
        [class*="password-page"] .card,
        [class*="password-page"] .box,
        [class*="notification-page"] [class*="glass"],
        [class*="notification-page"] [class*="white"],
        [class*="notification-page"] .card,
        [class*="notification-page"] .box {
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
        div.flash,
        div.alert,
        section.alert,
        aside.alert,
        div[class$="-alert"]:not(.sipadu-toast),
        section[class$="-alert"]:not(.sipadu-toast),
        aside[class$="-alert"]:not(.sipadu-toast),
        div[class*="-alert "]:not(.sipadu-toast),
        div[role="alert"]:not(.sipadu-toast) {
            display: none !important;
        }

        /* ==========================================================================
           SISTEM NOTIFIKASI TOAST SIPADU (DESKTOP KANAN BAWAH, MOBILE DI ATAS)
           ========================================================================== */
        .sipadu-toast-container {
            position: fixed !important;
            right: 22px !important;
            bottom: calc(22px + env(safe-area-inset-bottom, 0px)) !important;
            left: auto !important;
            top: auto !important;
            z-index: 2147483647 !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-end !important;
            width: min(400px, calc(100vw - 44px)) !important;
            max-width: 100% !important;
            pointer-events: none !important;
            box-sizing: border-box !important;
        }

        .sipadu-toast {
            position: relative !important;
            width: 100% !important;
            display: flex !important;
            align-items: flex-start !important;
            gap: 12px !important;
            padding: 14px 40px 16px 15px !important;
            border-radius: 16px !important;
            backdrop-filter: blur(18px) saturate(150%) !important;
            -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
            box-shadow: 0 14px 34px rgba(22, 54, 38, 0.14), 0 4px 12px rgba(22, 54, 38, 0.06) !important;
            overflow: hidden !important;
            pointer-events: auto !important;
            box-sizing: border-box !important;
            opacity: 0;
            transform: translate3d(28px, 8px, 0) scale(0.98);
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
            width: 34px !important;
            height: 34px !important;
            border-radius: 10px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0 !important;
            margin-top: 1px !important;
        }

        .sipadu-toast-icon svg {
            width: 18px !important;
            height: 18px !important;
            display: block !important;
        }

        .sipadu-toast-body {
            flex: 1 1 auto !important;
            min-width: 0 !important;
        }

        .sipadu-toast-title {
            display: block !important;
            font-size: 13px !important;
            font-weight: 800 !important;
            letter-spacing: -0.01em !important;
            line-height: 1.35 !important;
            margin: 0 0 2px !important;
        }

        .sipadu-toast-message {
            margin: 0 !important;
            font-size: 12.5px !important;
            font-weight: 500 !important;
            line-height: 1.5 !important;
            word-break: break-word !important;
        }

        .sipadu-toast-close {
            position: absolute !important;
            top: 10px !important;
            right: 10px !important;
            width: 26px !important;
            height: 26px !important;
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

        /* TAMPILAN MOBILE: POSISI NOTIFIKASI DI ATAS */
        @media (max-width: 640px) {
            .sipadu-toast-container {
                top: calc(14px + env(safe-area-inset-top, 0px)) !important;
                bottom: auto !important;
                right: 14px !important;
                left: 14px !important;
                width: auto !important;
                align-items: stretch !important;
            }

            .sipadu-toast {
                padding: 13px 38px 15px 13px !important;
                border-radius: 14px !important;
                gap: 10px !important;
                transform: translate3d(0, -18px, 0) scale(0.98);
            }

            .sipadu-toast.is-visible {
                transform: translate3d(0, 0, 0) scale(1);
            }

            .sipadu-toast.is-hiding {
                transform: translate3d(0, -20px, 0) scale(0.97);
            }

            .sipadu-toast-icon {
                width: 30px !important;
                height: 30px !important;
                border-radius: 9px !important;
            }

            .sipadu-toast-icon svg {
                width: 16px !important;
                height: 16px !important;
            }

            .sipadu-toast-title {
                font-size: 12.5px !important;
            }

            .sipadu-toast-message {
                font-size: 12px !important;
            }

            .sipadu-toast-close {
                width: 28px !important;
                height: 28px !important;
                top: 9px !important;
                right: 9px !important;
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
    } elseif (session('error')) {
    $sipaduToasts[] = [
    'type' => 'error',
    'message' => session('error'),
    ];
    } elseif (session('warning')) {
    $sipaduToasts[] = [
    'type' => 'warning',
    'message' => session('warning'),
    ];
    } elseif (session('success')) {
    $sipaduToasts[] = [
    'type' => 'success',
    'message' => session('success'),
    ];
    } elseif (session('info')) {
    $sipaduToasts[] = [
    'type' => 'info',
    'message' => session('info'),
    ];
    } elseif (session('status')) {
    $sipaduToasts[] = [
    'type' => 'info',
    'message' => session('status'),
    ];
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
        document.querySelectorAll('[data-confirm]').forEach(function(el) {
            el.addEventListener('click', function(e) {
                if (!confirm(el.dataset.confirm)) {
                    e.preventDefault();
                }
            });
        });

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
                    title: 'Peringatan',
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

            function classifyTypeByContent(message, fallbackType) {
                const text = String(message || '').toLowerCase();
                if (fallbackType && TOAST_META[fallbackType]) {
                    return fallbackType;
                }
                if (/(gagal|ditolak|kesalahan|tidak dapat|tidak valid|tidak cocok|error|wajib diisi)/.test(text)) {
                    return 'error';
                }
                if (/(revisi|bentrok|peringatan|perhatian|batas|terkunci|belum lengkap)/.test(text)) {
                    return 'warning';
                }
                if (/(informasi|info|menunggu verifikasi|pending|jadwal|catatan|pembaruan)/.test(text)) {
                    return 'info';
                }
                return 'success';
            }

            function resolveTitle(type, message, customTitle) {
                if (customTitle) return customTitle;
                const text = String(message || '').toLowerCase();
                if (type === 'error' && /ditolak/.test(text)) return 'Pengajuan Ditolak';
                if (type === 'warning' && /revisi/.test(text)) return 'Permintaan Revisi';
                if (type === 'warning' && /bentrok/.test(text)) return 'Jadwal Bentrok';
                if (type === 'success' && /disetujui/.test(text)) return 'Pengajuan Disetujui';
                return TOAST_META[type].title;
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
                const cleanMessage = String(message || '').trim();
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
                msgEl.textContent = cleanMessage;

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

            function extractInlineAlerts(root) {
                const scope = root || document;
                const extracted = [];

                scope.querySelectorAll(INLINE_ALERT_SELECTOR).forEach(function(el) {
                    if (el.classList.contains('sipadu-toast') || el.closest('#sipaduToastContainer')) {
                        return;
                    }
                    if (el.dataset.toastAbsorbed === '1') return;
                    el.dataset.toastAbsorbed = '1';

                    let type = null;
                    if (el.classList.contains('error') || el.classList.contains('is-error') || el.classList.contains('danger') || el.classList.contains('alert-danger')) {
                        type = 'error';
                    } else if (el.classList.contains('warning') || el.classList.contains('is-warning') || el.classList.contains('alert-warning')) {
                        type = 'warning';
                    } else if (el.classList.contains('info') || el.classList.contains('is-info') || el.classList.contains('alert-info')) {
                        type = 'info';
                    } else if (el.classList.contains('success') || el.classList.contains('is-success') || el.classList.contains('alert-success')) {
                        type = 'success';
                    }

                    const listItems = Array.from(el.querySelectorAll('li')).map(function(li) {
                        return li.textContent.trim();
                    }).filter(Boolean);

                    const rawText = listItems.length > 0 ?
                        (listItems.length > 1 ? listItems[0] + ' (+' + (listItems.length - 1) + ' lainnya)' : listItems[0]) :
                        el.textContent.replace(/\s+/g, ' ').trim();

                    el.style.setProperty('display', 'none', 'important');
                    el.remove();

                    if (rawText) {
                        const resolvedType = classifyTypeByContent(rawText, type);
                        extracted.push({
                            type: resolvedType,
                            title: listItems.length > 0 ? 'Periksa Kembali Data' : null,
                            message: rawText
                        });
                    }
                });

                return extracted;
            }

            document.addEventListener('DOMContentLoaded', function() {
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

                if (candidates.length > 0) {
                    candidates.sort(function(a, b) {
                        return (TOAST_META[b.type]?.priority || 0) - (TOAST_META[a.type]?.priority || 0);
                    });
                    const chosen = candidates[0];
                    window.sipaduNotify(chosen.message, chosen.type, chosen.title);
                }

                if (window.MutationObserver && document.body) {
                    const observer = new MutationObserver(function(mutations) {
                        mutations.forEach(function(mutation) {
                            mutation.addedNodes.forEach(function(node) {
                                if (node.nodeType !== 1) return;
                                if (node.id === 'sipaduToastContainer' || node.classList.contains('sipadu-toast')) return;
                                const dynamicAlerts = extractInlineAlerts(node.parentElement || document);
                                if (dynamicAlerts.length > 0) {
                                    const chosen = dynamicAlerts[0];
                                    window.sipaduNotify(chosen.message, chosen.type, chosen.title);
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

    @stack('scripts')

</body>

</html>
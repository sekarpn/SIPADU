@extends('layouts.app')

@section('content')
<script>
    /* Terapkan status awal sebelum paint agar tidak terjadi flash pada sidebar. */
    (function() {
        try {
            var root = document.documentElement;

            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }

            if ('onpagereveal' in window || (window.CSS && CSS.supports && CSS.supports('view-transition-name', 'none'))) {
                root.classList.add('sipadu-vt-supported');
            }

            window.addEventListener('pageshow', function() {
                window.scrollTo(0, 0);
            });
            window.scrollTo(0, 0);

            if (window.matchMedia('(max-width: 768px)').matches) {
                root.classList.add('sipadu-mobile');
            } else if (localStorage.getItem('sipadu-sidebar-state') === 'closed' || window.innerWidth <= 1024) {
                root.classList.add('sipadu-sidebar-closed');
            }
        } catch (e) {}
    })();
</script>

<style>
    /* LATAR BELAKANG & TIPOGRAFI UTAMA */
    html,
    body,
    .app-layout {
        background-color: #e8f1eb !important;
        background-image: linear-gradient(135deg,
                #f1f6f2 0%,
                #e8f1eb 52%,
                #dcebe1 100%) !important;
        background-attachment: fixed !important;
        color: #163626;
        font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
        font-size: 13px;
    }

    html,
    body {
        overflow-x: clip !important;
        scrollbar-gutter: auto !important;
    }

    body {
        overflow-y: visible !important;
    }

    .app-layout,
    .app-layout *,
    .app-layout *::before,
    .app-layout *::after {
        font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif !important;
    }

    .app-layout svg,
    .app-layout svg * {
        font-family: inherit !important;
    }

    /* STRUKTUR LAYOUT UTAMA */
    .app-layout {
        display: flex;
        width: 100%;
        min-height: 100vh;
        overflow: visible !important;
    }

    /* FLOATING GLASS SIDEBAR */
    .app-layout>.sidebar {
        position: fixed !important;
        top: 14px !important;
        bottom: 14px !important;
        left: 14px !important;
        width: 248px !important;
        min-width: 248px !important;
        height: auto !important;
        max-height: calc(100vh - 28px) !important;
        border-radius: 16px !important;
        z-index: 50;
        background: linear-gradient(145deg,
                rgba(255, 255, 255, .54) 0%,
                rgba(255, 255, 255, .30) 100%) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        border: 1px solid rgba(255, 255, 255, .38) !important;
        box-shadow: 0 8px 28px rgba(22, 54, 38, .06) !important;
        overflow-x: hidden;
        overflow-y: auto;
        transform: translateZ(0);
        backface-visibility: hidden;
        view-transition-name: sipadu-sidebar;
        transition: width .24s ease, min-width .24s ease !important;
    }

    .app-layout>.sidebar a,
    .app-layout>.sidebar .nav-link,
    .app-layout>.sidebar .nav-item,
    .app-layout>.sidebar .side-link {
        transition: background .2s ease, color .2s ease, border-color .2s ease, transform .18s ease !important;
    }

    .app-layout>.sidebar a:not(.active):not(.is-active):not([aria-current="page"]):not(.sidebar-brand):not(.brand):not(.logo):hover,
    .app-layout>.sidebar .nav-link:not(.active):not(.is-active):not([aria-current="page"]):hover,
    .app-layout>.sidebar .nav-item:not(.active):not(.is-active):not([aria-current="page"]):hover,
    .app-layout>.sidebar .side-link:not(.active):not(.is-active):not([aria-current="page"]):hover {
        background: rgba(33, 128, 77, .14) !important;
        color: #163626 !important;
        border-color: rgba(33, 128, 77, .22) !important;
    }

    .app-layout>.sidebar a:not(.active):not(.is-active):not([aria-current="page"]):not(.sidebar-brand):not(.brand):not(.logo):hover svg,
    .app-layout>.sidebar .nav-link:not(.active):not(.is-active):not([aria-current="page"]):hover svg,
    .app-layout>.sidebar .nav-item:not(.active):not(.is-active):not([aria-current="page"]):hover svg,
    .app-layout>.sidebar .side-link:not(.active):not(.is-active):not([aria-current="page"]):hover svg {
        color: #1f7a49 !important;
        stroke: #1f7a49 !important;
    }

    /* MAIN CONTENT AREA */
    .app-layout>main {
        margin-left: 262px !important;
        padding-top: 78px !important;
        flex: 1;
        min-width: 0;
        min-height: 100vh;
        background: transparent !important;
        overflow: visible !important;
        width: auto !important;
        transition: margin-left .24s ease !important;
    }

    /* SIDEBAR KECIL / COLLAPSED */
    .app-layout.sidebar-closed>.sidebar,
    html.sipadu-sidebar-closed .app-layout>.sidebar {
        transform: none !important;
        width: 78px !important;
        min-width: 78px !important;
    }

    .app-layout.sidebar-closed>main,
    html.sipadu-sidebar-closed .app-layout>main {
        margin-left: 92px !important;
    }

    html:not(.sidebar-ready) .app-layout>.sidebar,
    html:not(.sidebar-ready) .app-layout>main,
    html:not(.sidebar-ready) .app-layout>main>.topbar {
        transition: none !important;
    }

    /* FLOATING GLASS TOPBAR */
    .app-layout>main>.topbar {
        position: fixed !important;
        top: 14px !important;
        left: 276px !important;
        right: 14px !important;
        z-index: 40 !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: auto !important;
        min-height: 64px;
        height: 64px;
        margin: 0 !important;
        padding: 10px 22px;
        border-radius: 16px !important;
        background: linear-gradient(145deg,
                rgba(255, 255, 255, .54) 0%,
                rgba(255, 255, 255, .30) 100%) !important;
        border: 1px solid rgba(255, 255, 255, .38) !important;
        box-shadow: 0 8px 28px rgba(22, 54, 38, .06) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        transform: translateZ(0);
        backface-visibility: hidden;
        view-transition-name: sipadu-topbar;
        transition: left .24s ease !important;
    }

    .app-layout.sidebar-closed>main>.topbar,
    html.sipadu-sidebar-closed .app-layout>main>.topbar {
        left: 106px !important;
    }

    /* CHATBOT TETAP DIAM SAAT REFRESH & NAVIGASI */
    .app-layout~div:not(.sipadu-profile-modal-host),
    .app-layout~section,
    .app-layout~aside {
        view-transition-name: sipadu-chatbot;
        backface-visibility: hidden;
    }

    .app-layout~div:not(.sipadu-profile-modal-host)~div:not(.sipadu-profile-modal-host) {
        view-transition-name: sipadu-chatbot-2;
    }

    /* TOMBOL TOGGLE SIDEBAR */
    #sidebarToggle {
        display: flex !important;
        width: 38px;
        height: 38px;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, .38) !important;
        border-radius: 11px;
        background: linear-gradient(145deg,
                rgba(255, 255, 255, .54) 0%,
                rgba(255, 255, 255, .30) 100%) !important;
        backdrop-filter: blur(14px) !important;
        -webkit-backdrop-filter: blur(14px) !important;
        color: #163626 !important;
        cursor: pointer;
        flex: none;
        box-shadow: 0 4px 14px rgba(22, 54, 38, .05) !important;
        transition: background .2s ease, color .2s ease;
    }

    #sidebarToggle:hover {
        background: rgba(255, 255, 255, .72) !important;
        color: #1f7a49 !important;
    }

    #sidebarToggle svg {
        width: 18px;
        height: 18px;
    }

    /* TOPBAR RIGHT, NOTIFIKASI & PROFIL */
    .topbar-right {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        flex-shrink: 0;
    }

    .sipadu-notif-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
    }

    .sipadu-notif-trigger {
        position: relative;
        width: 38px;
        height: 38px;
        border-radius: 11px;
        border: 1px solid rgba(255, 255, 255, .45) !important;
        background: linear-gradient(145deg,
                rgba(255, 255, 255, .62) 0%,
                rgba(255, 255, 255, .36) 100%) !important;
        color: #163626 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(22, 54, 38, .05) !important;
        transition: background .18s ease, border-color .18s ease, color .18s ease;
    }

    .sipadu-notif-trigger:hover,
    .sipadu-notif-trigger[aria-expanded="true"] {
        background: #ffffff !important;
        border-color: rgba(31, 122, 73, .34) !important;
        color: #1f7a49 !important;
    }

    .sipadu-notif-trigger svg {
        width: 18px;
        height: 18px;
    }

    .sipadu-notif-trigger.is-notification-disabled,
    .sipadu-notif-trigger.is-notification-disabled:hover {
        color: #8a9690 !important;
        background: rgba(226, 232, 228, .58) !important;
        border-color: rgba(148, 163, 152, .35) !important;
        cursor: not-allowed;
        opacity: .82;
    }

    .sipadu-notif-bell-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        background: #dc2626;
        color: #ffffff;
        font-size: 10px;
        font-weight: 800;
        line-height: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
        box-sizing: border-box;
    }

    .sipadu-notif-dropdown {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: min(415px, calc(100vw - 24px));
        max-width: calc(100vw - 20px);
        background: #ffffff !important;
        border: 1px solid #e2ece6;
        border-radius: 16px;
        box-shadow: 0 16px 42px rgba(22, 54, 38, .15);
        z-index: 110;
        overflow: hidden;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-6px) scale(.98);
        transform-origin: top right;
        pointer-events: none;
        transition: opacity .18s ease, transform .18s ease, visibility .18s ease;
        box-sizing: border-box;
    }

    .sipadu-notif-dropdown.is-open {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }

    .sipadu-notif-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px 10px;
        flex-wrap: wrap;
        padding: 12px 14px;
        border-bottom: 1px solid #edf2ef;
        background: #f8fbf9;
    }

    .sipadu-notif-header>div:first-child {
        min-width: 0;
        flex: 1 1 130px;
    }

    .sipadu-notif-header strong {
        display: block;
        font-size: 13px;
        font-weight: 800;
        color: #163626;
        line-height: 1.3;
    }

    .sipadu-notif-header span {
        display: block;
        margin-top: 2px;
        font-size: 11px;
        font-weight: 500;
        color: #64786c;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .sipadu-notif-header-actions {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        flex-shrink: 0;
    }

    .sipadu-notif-mark-all,
    .sipadu-notif-clear-all {
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        font-size: 11px;
        font-weight: 700;
        padding: 5px 7px;
        border-radius: 8px;
        cursor: pointer;
        transition: background .16s ease, color .16s ease;
        white-space: nowrap;
    }

    .sipadu-notif-mark-all {
        color: #1f7a49 !important;
    }

    .sipadu-notif-mark-all:hover {
        background: rgba(31, 122, 73, .10) !important;
    }

    .sipadu-notif-clear-all {
        color: #b91c1c !important;
    }

    .sipadu-notif-clear-all:hover {
        background: #fef2f2 !important;
    }

    .sipadu-notif-list {
        max-height: min(390px, 65dvh);
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }

    .sipadu-notif-item {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 11px 10px 11px 13px;
        border-bottom: 1px solid rgba(22, 54, 38, .06);
        background: #ffffff;
        transition: background .16s ease, opacity .18s ease, transform .18s ease;
        box-sizing: border-box;
    }

    .sipadu-notif-item:last-child {
        border-bottom: 0;
    }

    .sipadu-notif-item.is-unread {
        background: #f3faf6;
    }

    .sipadu-notif-item:hover {
        background: #eef7f2;
    }

    .sipadu-notif-item.is-removing {
        opacity: 0;
        transform: translateX(14px);
    }

    .sipadu-notif-item-link {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        flex: 1;
        min-width: 0;
        text-decoration: none !important;
        color: inherit;
    }

    .sipadu-notif-item-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: rgba(31, 122, 73, .12);
        color: #1f7a49;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .sipadu-notif-item-icon svg {
        width: 16px;
        height: 16px;
    }

    .sipadu-notif-item-icon.is-pengajuan,
    .sipadu-notif-item-icon.is-booking-baru,
    .sipadu-notif-item-icon.is-pending,
    .sipadu-notif-item-icon.is-menunggu,
    .sipadu-notif-item-icon.is-perlu-revisi,
    .sipadu-notif-item-icon.is-revisi {
        background: #fef3c7;
        color: #b45309;
    }

    .sipadu-notif-item-icon.is-disetujui,
    .sipadu-notif-item-icon.is-approved {
        background: rgba(31, 122, 73, .14);
        color: #1f7a49;
    }

    .sipadu-notif-item-icon.is-ditolak,
    .sipadu-notif-item-icon.is-rejected {
        background: #fee2e2;
        color: #b91c1c;
    }

    .sipadu-notif-item-icon.is-dibatalkan,
    .sipadu-notif-item-icon.is-cancelled {
        background: #f1f5f9;
        color: #475569;
    }

    .sipadu-notif-item-icon.is-konten,
    .sipadu-notif-item-icon.is-sop,
    .sipadu-notif-item-icon.is-alur,
    .sipadu-notif-item-icon.is-panduan {
        background: #e0e7ff;
        color: #4338ca;
    }

    .sipadu-notif-item-icon.is-faq,
    .sipadu-notif-item-icon.is-kontak,
    .sipadu-notif-item-icon.is-bantuan {
        background: #e0f2fe;
        color: #0369a1;
    }

    .sipadu-notif-item-icon.is-auditorium,
    .sipadu-notif-item-icon.is-ruangan,
    .sipadu-notif-item-icon.is-fasilitas {
        background: #ccfbf1;
        color: #0f766e;
    }

    .sipadu-notif-item-icon.is-pengguna,
    .sipadu-notif-item-icon.is-akun,
    .sipadu-notif-item-icon.is-profil {
        background: #f3e8ff;
        color: #7e22ce;
    }

    .sipadu-notif-item-icon.is-jadwal,
    .sipadu-notif-item-icon.is-sesi,
    .sipadu-notif-item-icon.is-reminder {
        background: #ffedd5;
        color: #c2410c;
    }

    .sipadu-notif-item-icon.is-info,
    .sipadu-notif-item-icon.is-pengumuman,
    .sipadu-notif-item-icon.is-sistem {
        background: rgba(31, 122, 73, .12);
        color: #1f7a49;
    }

    .sipadu-notif-item-body {
        flex: 1;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    /* Baris 1: Badge label keterangan pengajuan / notifikasi lainnya */
    .sipadu-notif-item-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 4px;
    }

    .sipadu-notif-heading-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        min-width: 0;
        flex: 1;
    }

    .sipadu-notif-status-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 700;
        line-height: 1.3;
        letter-spacing: .01em;
        background: rgba(31, 122, 73, .12);
        color: #1f7a49;
        flex-shrink: 0;
    }

    .sipadu-notif-status-badge.is-approved {
        background: rgba(31, 122, 73, .15);
        color: #1f7a49;
    }

    .sipadu-notif-status-badge.is-pending,
    .sipadu-notif-status-badge.is-new {
        background: #fef3c7;
        color: #92400e;
    }

    .sipadu-notif-status-badge.is-revision {
        background: #dbeafe;
        color: #1e40af;
    }

    .sipadu-notif-status-badge.is-rejected,
    .sipadu-notif-status-badge.is-cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    .sipadu-notif-status-badge.is-auditorium {
        background: #ccfbf1;
        color: #0f766e;
    }

    .sipadu-notif-status-badge.is-account {
        background: #f3e8ff;
        color: #7e22ce;
    }

    .sipadu-notif-status-badge.is-info {
        background: rgba(31, 122, 73, .11);
        color: #1f7a49;
    }

    .sipadu-notif-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #1f7a49;
        flex-shrink: 0;
        margin-left: auto;
    }

    /* Baris 2: Kode SPD-XXXX polos (tanpa badge) + judul/kegiatan */
    .sipadu-notif-summary-line {
        margin: 2px 0 3px;
        font-size: 12.5px;
        font-weight: 700;
        color: #163626;
        line-height: 1.38;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .sipadu-notif-code-plain {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        font-size: 11.5px;
        font-weight: 800;
        color: #1f7a49;
        background: none !important;
        border: none !important;
        border-radius: 0 !important;
        padding: 0 !important;
        margin-right: 4px;
    }

    .sipadu-notif-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px 10px;
        margin: 2px 0 4px;
        font-size: 11px;
        font-weight: 600;
        color: #3f5a4b;
    }

    .sipadu-notif-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        min-width: 0;
        max-width: 100%;
    }

    .sipadu-notif-meta-chip span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .sipadu-notif-meta-chip svg {
        width: 12px;
        height: 12px;
        color: #1f7a49;
        flex-shrink: 0;
    }

    .sipadu-notif-item-body p {
        margin: 3px 0 4px;
        font-size: 11.5px;
        color: #4c6456;
        line-height: 1.45;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .sipadu-notif-item-body small {
        display: block;
        font-size: 10.5px;
        color: #718578;
        line-height: 1.35;
    }

    .sipadu-notif-delete-btn {
        width: 26px;
        height: 26px;
        border: 0 !important;
        border-radius: 7px !important;
        background: transparent !important;
        box-shadow: none !important;
        color: #8a9b91 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
        margin-top: 1px;
        transition: background .16s ease, color .16s ease;
    }

    .sipadu-notif-delete-btn:hover {
        background: #fee2e2 !important;
        color: #dc2626 !important;
    }

    .sipadu-notif-delete-btn svg {
        width: 14px;
        height: 14px;
    }

    .sipadu-notif-empty {
        padding: 32px 18px;
        text-align: center;
    }

    .sipadu-notif-empty-icon {
        width: 42px;
        height: 42px;
        margin: 0 auto 10px;
        border-radius: 12px;
        background: rgba(31, 122, 73, .10);
        color: #1f7a49;
        display: grid;
        place-items: center;
    }

    .sipadu-notif-empty-icon svg {
        width: 18px;
        height: 18px;
    }

    .sipadu-notif-empty strong {
        display: block;
        font-size: 13px;
        color: #163626;
    }

    .sipadu-notif-empty span {
        display: block;
        margin-top: 4px;
        font-size: 11.5px;
        color: #64786c;
        line-height: 1.45;
    }

    /* PROFIL DROPDOWN */
    .topbar-profile-dropdown {
        position: relative;
        display: inline-flex;
        align-items: center;
        min-width: 0;
        flex-shrink: 0;
    }

    .topbar-user {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: transparent !important;
        box-shadow: none !important;
        border: none;
        cursor: pointer;
        text-decoration: none !important;
        color: #163626 !important;
        padding: 4px 8px 4px 6px;
        border-radius: 999px;
        min-width: 0;
        transition: background .2s ease;
    }

    .topbar-user:hover,
    .topbar-profile-dropdown.open .topbar-user {
        background: rgba(255, 255, 255, .52) !important;
    }

    .topbar-user-info {
        text-align: right;
        min-width: 0;
    }

    .topbar-user-info strong {
        display: block;
        font-size: 12px;
        max-width: 180px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .topbar-user-info small {
        display: block;
        font-size: 10px;
        color: #64786c;
    }

    .topbar-user-info small.topbar-role {
        font-weight: 700;
    }

    .topbar-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #237c4d;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        font-weight: 800;
        overflow: hidden;
        flex-shrink: 0;
        box-shadow: 0 3px 10px rgba(35, 124, 77, .25);
        border: 1px solid rgba(255, 255, 255, .45) !important;
    }

    .topbar-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .topbar-chevron {
        width: 14px;
        height: 14px;
        color: #324a3c;
        flex-shrink: 0;
        transition: transform .2s ease;
    }

    .topbar-profile-dropdown.open .topbar-chevron {
        transform: rotate(180deg);
    }

    .topbar-dropdown-menu {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: min(225px, calc(100vw - 24px));
        padding: 8px;
        border-radius: 15px;
        background: #ffffff !important;
        border: 1px solid #e2ece6;
        box-shadow: 0 12px 32px rgba(22, 54, 38, .14);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-6px) scale(.98);
        transform-origin: top right;
        transition: opacity .18s ease, transform .18s ease, visibility .18s ease;
        z-index: 100;
        box-sizing: border-box;
    }

    .topbar-profile-dropdown.open .topbar-dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
    }

    .dropdown-user-header {
        padding: 8px 10px 10px;
        border-bottom: 1px solid #edf2ef;
        margin-bottom: 6px;
    }

    .dropdown-user-header strong {
        display: block;
        font-size: 12.5px;
        font-weight: 750;
        color: #163626;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dropdown-user-header small {
        display: block;
        font-size: 11px;
        color: #64786c;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 1px;
    }

    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 9px 10px;
        border: none !important;
        border-radius: 10px !important;
        background: #ffffff !important;
        box-shadow: none !important;
        color: #163626 !important;
        font-size: 12.5px;
        font-weight: 650;
        text-decoration: none !important;
        cursor: pointer;
        text-align: left;
        transition: background .18s ease, color .18s ease;
        box-sizing: border-box;
    }

    .dropdown-item svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        color: #237c4d;
        transition: color .18s ease;
    }

    .dropdown-item:hover {
        background: #f2f7f4 !important;
        color: #1f7a49 !important;
    }

    .dropdown-divider {
        height: 1px;
        background: #edf2ef;
        margin: 6px 0;
    }

    .topbar-dropdown-menu a.dropdown-item.logout-item {
        background: #ffffff !important;
        color: #163626 !important;
    }

    .topbar-dropdown-menu a.dropdown-item.logout-item svg {
        color: #dc2626 !important;
        stroke: #dc2626 !important;
    }

    .topbar-dropdown-menu a.dropdown-item.logout-item:hover {
        background: #fef2f2 !important;
        color: #dc2626 !important;
    }

    .topbar-dropdown-menu a.dropdown-item.logout-item:hover svg {
        color: #b91c1c !important;
        stroke: #b91c1c !important;
    }

    /* KONTEN HALAMAN */
    .app-layout>main>.main-content {
        padding: 0 28px 28px;
        max-width: 1600px;
        margin: 16px auto 0;
        zoom: .97;
        opacity: 1;
        overflow: visible !important;
        view-transition-name: sipadu-main-content;
    }

    .app-layout>main>.main-content>div:first-of-type:not([class*="card"]):not([class*="panel"]),
    .app-layout>main>.main-content>section:first-of-type {
        margin-top: 0 !important;
        padding-top: 10px !important;
    }

    .app-layout>main>.main-content>div:first-of-type>[class*="head"]:first-of-type,
    .app-layout>main>.main-content>div:first-of-type>[class*="topbar"]:first-of-type,
    .app-layout>main>.main-content>div:first-of-type>header:first-of-type,
    .app-layout>main>.main-content>div:first-of-type>div:first-of-type:has(> h1, > div > h1) {
        margin-top: 0 !important;
    }

    .app-layout>main>.main-content h1 {
        margin-top: 0 !important;
        padding-top: 0 !important;
    }

    .app-layout>main>.main-content>h1:first-child {
        margin-top: 10px !important;
    }

    /* POP-UP LENGKAPI DATA PROFIL */
    .sipadu-profile-modal-host {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100dvh !important;
        z-index: 9998 !important;
        zoom: 1 !important;
        background: rgba(12, 28, 19, .36) !important;
        backdrop-filter: blur(2px) !important;
        -webkit-backdrop-filter: blur(2px) !important;
        transform: translateZ(0) !important;
        backface-visibility: hidden !important;
        will-change: opacity !important;
        font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif !important;
    }

    .sipadu-profile-modal-host>div,
    .sipadu-profile-modal-host>form,
    .sipadu-profile-modal-host [class*="modal-box"],
    .sipadu-profile-modal-host [class*="modal-card"],
    .sipadu-profile-modal-host [class*="modal-content"],
    .sipadu-profile-modal-host [class*="dialog"] {
        max-width: min(92vw, 680px);
        max-height: calc(100dvh - 32px);
        overflow-y: auto;
        transform: translateZ(0);
        backface-visibility: hidden;
    }

    /* UNDERLINE TABS SERAGAM */
    .app-layout>main>.main-content .sipadu-underline-tabs,
    .app-layout>main>.main-content .up-tabs,
    .app-layout>main>.main-content .bp-tabs,
    .app-layout>main>.main-content .ap-tabs,
    .app-layout>main>.main-content .cp-tabs,
    .app-layout>main>.main-content .hp-tabs,
    .app-layout>main>.main-content .mp-tabs,
    .app-layout>main>.main-content .rp-tabs {
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        -webkit-overflow-scrolling: touch;
        padding: 0 18px !important;
        border: 0 !important;
        border-bottom: 1px solid rgba(22, 54, 38, .12) !important;
        border-radius: 0 !important;
        background: rgba(255, 255, 255, .18) !important;
        box-shadow: none !important;
    }

    .app-layout>main>.main-content .sipadu-underline-tab,
    .app-layout>main>.main-content .up-tab,
    .app-layout>main>.main-content .bp-tab,
    .app-layout>main>.main-content .ap-tab,
    .app-layout>main>.main-content .cp-tab,
    .app-layout>main>.main-content .hp-tab,
    .app-layout>main>.main-content .mp-tab,
    .app-layout>main>.main-content .rp-tab {
        position: relative !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        padding: 14px 18px !important;
        margin: 0 !important;
        border: 0 !important;
        border-bottom: 2.5px solid transparent !important;
        border-radius: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        font-size: 13px !important;
        font-weight: 500 !important;
        color: #4c6456 !important;
        white-space: nowrap !important;
        text-decoration: none !important;
        cursor: pointer !important;
        transform: none !important;
        transition: color .2s ease, border-color .2s ease !important;
    }

    .app-layout>main>.main-content .sipadu-underline-tab:hover:not(.active):not(.is-active):not([aria-selected="true"]):not([aria-current="page"]),
    .app-layout>main>.main-content .up-tab:hover:not(.active),
    .app-layout>main>.main-content .bp-tab:hover:not(.active),
    .app-layout>main>.main-content .ap-tab:hover:not(.active),
    .app-layout>main>.main-content .cp-tab:hover:not(.active),
    .app-layout>main>.main-content .hp-tab:hover:not(.active),
    .app-layout>main>.main-content .mp-tab:hover:not(.active),
    .app-layout>main>.main-content .rp-tab:hover:not(.active) {
        background: transparent !important;
        color: #163626 !important;
        transform: none !important;
    }

    .app-layout>main>.main-content .sipadu-underline-tab.active,
    .app-layout>main>.main-content .sipadu-underline-tab.is-active,
    .app-layout>main>.main-content .sipadu-underline-tab[aria-selected="true"],
    .app-layout>main>.main-content .sipadu-underline-tab[aria-current="page"],
    .app-layout>main>.main-content .up-tab.active,
    .app-layout>main>.main-content .bp-tab.active,
    .app-layout>main>.main-content .ap-tab.active,
    .app-layout>main>.main-content .cp-tab.active,
    .app-layout>main>.main-content .hp-tab.active,
    .app-layout>main>.main-content .mp-tab.active,
    .app-layout>main>.main-content .rp-tab.active {
        background: transparent !important;
        color: #163626 !important;
        font-weight: 700 !important;
        border-bottom: 2.5px solid #237c4d !important;
    }

    .app-layout>main>.main-content .sipadu-underline-tab span,
    .app-layout>main>.main-content .up-tab span,
    .app-layout>main>.main-content .bp-tab span,
    .app-layout>main>.main-content .ap-tab span,
    .app-layout>main>.main-content .cp-tab span,
    .app-layout>main>.main-content .hp-tab span,
    .app-layout>main>.main-content .mp-tab span,
    .app-layout>main>.main-content .rp-tab span {
        padding: 0 !important;
        border-radius: 0 !important;
        background: transparent !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        color: #64786c !important;
    }

    .app-layout>main>.main-content .sipadu-underline-tab span::before,
    .app-layout>main>.main-content .up-tab span::before,
    .app-layout>main>.main-content .bp-tab span::before,
    .app-layout>main>.main-content .ap-tab span::before,
    .app-layout>main>.main-content .cp-tab span::before,
    .app-layout>main>.main-content .hp-tab span::before,
    .app-layout>main>.main-content .mp-tab span::before,
    .app-layout>main>.main-content .rp-tab span::before {
        content: "(";
    }

    .app-layout>main>.main-content .sipadu-underline-tab span::after,
    .app-layout>main>.main-content .up-tab span::after,
    .app-layout>main>.main-content .bp-tab span::after,
    .app-layout>main>.main-content .ap-tab span::after,
    .app-layout>main>.main-content .cp-tab span::after,
    .app-layout>main>.main-content .hp-tab span::after,
    .app-layout>main>.main-content .mp-tab span::after,
    .app-layout>main>.main-content .rp-tab span::after {
        content: ")";
    }

    .app-layout>main>.main-content .sipadu-underline-tab.active span,
    .app-layout>main>.main-content .sipadu-underline-tab.is-active span,
    .app-layout>main>.main-content .sipadu-underline-tab[aria-selected="true"] span,
    .app-layout>main>.main-content .sipadu-underline-tab[aria-current="page"] span,
    .app-layout>main>.main-content .up-tab.active span,
    .app-layout>main>.main-content .bp-tab.active span,
    .app-layout>main>.main-content .ap-tab.active span,
    .app-layout>main>.main-content .cp-tab.active span,
    .app-layout>main>.main-content .hp-tab.active span,
    .app-layout>main>.main-content .mp-tab.active span,
    .app-layout>main>.main-content .rp-tab.active span {
        color: #237c4d !important;
        font-weight: 700 !important;
    }

    /* KARTU & TABEL GLASSMORPHISM */
    .app-layout>main>.main-content .sipadu-glass-card {
        background: linear-gradient(145deg,
                rgba(255, 255, 255, .68) 0%,
                rgba(255, 255, 255, .42) 100%) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        border: 1px solid rgba(255, 255, 255, .55) !important;
        box-shadow: 0 8px 28px rgba(22, 54, 38, .06) !important;
        border-radius: 16px !important;
        overflow: hidden !important;
    }

    .app-layout>main>.main-content .sipadu-glass-card,
    .app-layout>main>.main-content [class*="-card"],
    .app-layout>main>.main-content [class*="-panel"],
    .app-layout>main>.main-content .table-wrap,
    .app-layout>main>.main-content .dashboard-table-wrap {
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
    }

    .sipadu-table-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 12px 18px;
        border-bottom: 1px solid rgba(22, 54, 38, .09);
        background: rgba(255, 255, 255, .25);
        font-size: 12.5px;
        color: #4c6456;
        box-sizing: border-box;
    }

    .sipadu-pager-size {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-weight: 500;
        color: #294735;
    }

    .sipadu-pager-select {
        appearance: auto;
        height: 34px;
        padding: 0 10px;
        border: 1px solid rgba(22, 54, 38, .15);
        border-radius: 9px;
        background: rgba(255, 255, 255, .86);
        color: #163626;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        outline: none;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .sipadu-pager-select:focus {
        border-color: #237c4d;
        box-shadow: 0 0 0 3px rgba(35, 124, 77, .14);
    }

    .sipadu-table-scroll,
    .app-layout>main>.main-content .table-wrap,
    .app-layout>main>.main-content .dashboard-table-wrap {
        width: 100%;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        overscroll-behavior-x: contain;
        -webkit-overflow-scrolling: touch;
    }

    @media (min-width: 769px) {

        .sipadu-table-scroll.is-empty,
        .app-layout>main>.main-content .table-wrap.is-empty,
        .app-layout>main>.main-content .dashboard-table-wrap.is-empty,
        .sipadu-table-scroll:has(table.sipadu-table-empty),
        .sipadu-table-scroll:has(table:not([class*="fc-"]) tbody:empty),
        .sipadu-table-scroll:has(table:not([class*="fc-"]) tbody > tr:only-child > td[colspan]),
        .app-layout>main>.main-content .table-wrap:has(table.sipadu-table-empty),
        .app-layout>main>.main-content .table-wrap:has(table:not([class*="fc-"]) tbody:empty),
        .app-layout>main>.main-content .table-wrap:has(table:not([class*="fc-"]) tbody > tr:only-child > td[colspan]),
        .app-layout>main>.main-content .dashboard-table-wrap:has(table.sipadu-table-empty),
        .app-layout>main>.main-content .dashboard-table-wrap:has(table:not([class*="fc-"]) tbody:empty),
        .app-layout>main>.main-content .dashboard-table-wrap:has(table:not([class*="fc-"]) tbody > tr:only-child > td[colspan]) {
            overflow: hidden !important;
            overflow-x: hidden !important;
            overflow-y: hidden !important;
            max-height: none !important;
        }
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) {
        width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
        min-width: 780px;
        font-size: 13px !important;
        background: transparent !important;
        overflow: visible !important;
    }

    .app-layout>main>.main-content .dash-tables-grid table:not([class*="fc-"]) {
        min-width: 560px;
    }

    @media (min-width: 769px) {

        .app-layout>main>.main-content table:not([class*="fc-"]).sipadu-table-empty,
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody:empty),
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody > tr:only-child > td[colspan]),
        .app-layout>main>.main-content .dash-tables-grid table:not([class*="fc-"]).sipadu-table-empty,
        .app-layout>main>.main-content .dash-tables-grid table:not([class*="fc-"]):has(tbody:empty),
        .app-layout>main>.main-content .dash-tables-grid table:not([class*="fc-"]):has(tbody > tr:only-child > td[colspan]) {
            min-width: 0 !important;
            width: 100% !important;
            overflow: visible !important;
        }
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) thead,
    .app-layout>main>.main-content table:not([class*="fc-"]) thead tr,
    .app-layout>main>.main-content table:not([class*="fc-"]) tbody,
    .app-layout>main>.main-content table:not([class*="fc-"]) tbody tr {
        background: transparent !important;
        overflow: visible !important;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) th {
        padding: 13px 18px !important;
        text-align: left !important;
        background: rgba(255, 255, 255, .36) !important;
        border: 0 !important;
        border-bottom: 1px solid rgba(22, 54, 38, .09) !important;
        font-size: 10.5px !important;
        font-weight: 800 !important;
        letter-spacing: .07em !important;
        text-transform: uppercase !important;
        color: #4c6456 !important;
        white-space: nowrap !important;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) td {
        padding: 15px 18px !important;
        border: 0 !important;
        border-bottom: 1px solid rgba(22, 54, 38, .06) !important;
        vertical-align: middle !important;
        font-size: 12.5px !important;
        line-height: 1.5 !important;
        color: #163626 !important;
        white-space: normal !important;
        word-break: break-word !important;
        background: transparent !important;
        transition: background .18s ease !important;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) td>* {
        max-width: 100%;
        white-space: normal !important;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) th:first-child,
    .app-layout>main>.main-content table:not([class*="fc-"]) td:first-child:not([colspan]) {
        width: 240px !important;
        max-width: 240px !important;
    }

    @media (min-width: 769px) {

        .app-layout>main>.main-content table:not([class*="fc-"]).sipadu-table-empty th:first-child,
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody:empty) th:first-child,
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody > tr:only-child > td[colspan]) th:first-child,
        .app-layout>main>.main-content table:not([class*="fc-"]) td[colspan] {
            width: auto !important;
            max-width: none !important;
        }
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) tbody tr:hover td {
        background: rgba(255, 255, 255, .42) !important;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) tbody tr:last-child td {
        border-bottom: 0 !important;
    }

    .sipadu-pager-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        padding: 13px 18px;
        border-top: 1px solid rgba(22, 54, 38, .09);
        background: rgba(255, 255, 255, .25);
        font-size: 12.5px;
        color: #4c6456;
        box-sizing: border-box;
    }

    .sipadu-pager-info {
        font-weight: 400 !important;
        font-size: 12.5px;
        color: #4c6456;
    }

    .sipadu-pager-nav {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        min-width: 150px;
        flex: 0 0 auto;
    }

    .sipadu-page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        border: 1px solid #d8e4dc;
        border-radius: 8px;
        background: #ffffff;
        color: #237c4d;
        cursor: pointer;
        transition: background .18s ease, border-color .18s ease, color .18s ease, transform .18s ease;
    }

    .sipadu-page-btn:hover:not(:disabled) {
        background: #edf5ef;
        border-color: #237c4d;
        transform: translateY(-1px);
    }

    .sipadu-page-btn:disabled {
        color: #aab8af;
        background: #f5f7f5;
        border-color: #e7ece8;
        cursor: not-allowed;
        opacity: .7;
    }

    .sipadu-page-btn i,
    .sipadu-page-btn svg {
        width: 16px;
        height: 16px;
    }

    .sipadu-page-indicator {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 32px;
        width: 32px;
        height: 32px;
        padding: 0;
        border: 1px solid #d8e4dc;
        border-radius: 8px;
        background: #ffffff;
        color: #237c4d;
        font-size: 12px;
        font-weight: 500;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
        box-sizing: border-box;
    }

    /* IKON & SORTABLE TABLE HEADER */
    .main-content svg.lucide,
    .app-layout svg.lucide,
    .topbar svg.lucide,
    .sidebar svg.lucide,
    button svg.lucide,
    a svg.lucide,
    [data-lucide] svg {
        stroke-width: 1.65 !important;
        stroke-linecap: round !important;
        stroke-linejoin: round !important;
        opacity: .88;
    }

    button:hover svg.lucide,
    a:hover svg.lucide {
        opacity: 1;
    }

    .main-content table thead th.sipadu-sortable {
        cursor: pointer;
        user-select: none;
    }

    .main-content table thead th .sipadu-sort-indicator {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-left: 6px;
        width: 14px;
        height: 14px;
        vertical-align: middle;
        color: #91a098;
        opacity: .72;
        transition: color .18s ease, opacity .18s ease;
    }

    .main-content table thead th .sipadu-sort-indicator svg {
        width: 13px;
        height: 13px;
        stroke-width: 1.55;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .main-content table thead th.sipadu-sortable:hover .sipadu-sort-indicator,
    .main-content table thead th.sipadu-sortable[aria-sort="ascending"] .sipadu-sort-indicator,
    .main-content table thead th.sipadu-sortable[aria-sort="descending"] .sipadu-sort-indicator {
        color: #1f7a49;
        opacity: 1;
    }

    /* RESPONSIVE TABLET & LAYAR MENENGAH */
    @media (max-width: 1024px) {
        .app-layout>main>.main-content {
            padding: 0 18px 24px !important;
        }

        .app-layout>main>.topbar {
            left: 274px !important;
            right: 12px !important;
            width: auto !important;
            padding: 10px 16px !important;
        }

        .app-layout.sidebar-closed>main>.topbar,
        html.sipadu-sidebar-closed .app-layout>main>.topbar {
            left: 104px !important;
        }

        .app-layout>main>.main-content table:not([class*="fc-"]) {
            min-width: 680px;
        }

        @media (min-width: 769px) {

            .app-layout>main>.main-content table:not([class*="fc-"]).sipadu-table-empty,
            .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody:empty),
            .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody > tr:only-child > td[colspan]),
            .app-layout>main>.main-content .dash-tables-grid table:not([class*="fc-"]).sipadu-table-empty,
            .app-layout>main>.main-content .dash-tables-grid table:not([class*="fc-"]):has(tbody:empty),
            .app-layout>main>.main-content .dash-tables-grid table:not([class*="fc-"]):has(tbody > tr:only-child > td[colspan]) {
                min-width: 0 !important;
            }
        }

        .app-layout>main>.main-content table:not([class*="fc-"]) th,
        .app-layout>main>.main-content table:not([class*="fc-"]) td {
            padding: 12px 14px !important;
        }

        .app-layout>main>.main-content table:not([class*="fc-"]) th:first-child,
        .app-layout>main>.main-content table:not([class*="fc-"]) td:first-child:not([colspan]) {
            width: 190px !important;
            max-width: 190px !important;
        }
    }

    /* RESPONSIVE HP & TABLET KECIL (<= 768px) */
    @media (max-width: 768px) {

        html,
        body {
            overflow-x: clip !important;
            width: 100% !important;
        }

        .app-layout {
            display: block !important;
            position: relative;
            overflow-x: clip !important;
        }

        .app-layout>main {
            margin-left: 0 !important;
            padding-top: 70px !important;
            width: 100% !important;
            min-width: 0 !important;
        }

        .app-layout>.sidebar {
            top: 0 !important;
            bottom: 0 !important;
            left: 0 !important;
            height: 100dvh !important;
            max-height: 100dvh !important;
            width: clamp(232px, 78vw, 272px) !important;
            min-width: clamp(232px, 78vw, 272px) !important;
            border-radius: 0 16px 16px 0 !important;
            transform: translateX(-110%) !important;
            z-index: 1000 !important;
            background: rgba(255, 255, 255, .94) !important;
            box-shadow: 18px 0 40px rgba(15, 35, 28, .12);
            transition: transform .24s ease !important;
        }

        html.sipadu-mobile .app-layout.mobile-sidebar-open>.sidebar {
            transform: translateX(0) !important;
        }

        .sidebar-backdrop {
            position: fixed !important;
            inset: 0 !important;
            z-index: 990 !important;
            display: block !important;
            background: rgba(13, 31, 23, .30) !important;
            opacity: 0 !important;
            pointer-events: none !important;
            transition: opacity .2s ease !important;
        }

        html.sipadu-mobile .app-layout.mobile-sidebar-open .sidebar-backdrop {
            opacity: 1 !important;
            pointer-events: auto !important;
        }

        .app-layout>main>.topbar,
        .app-layout.sidebar-closed>main>.topbar,
        html.sipadu-sidebar-closed .app-layout>main>.topbar {
            top: 10px !important;
            left: 14px !important;
            right: 14px !important;
            width: auto !important;
            min-height: 60px !important;
            height: 60px !important;
            margin: 0 !important;
            padding: 10px 14px !important;
            border-radius: 16px !important;
        }

        .app-layout>main>.main-content {
            margin-top: 14px !important;
            padding: 0 16px 24px !important;
            width: 100% !important;
            max-width: 100% !important;
            zoom: 1 !important;
        }

        .topbar-right {
            gap: 8px !important;
        }

        .sipadu-notif-wrap {
            position: static !important;
        }

        .sipadu-notif-dropdown {
            top: calc(100% + 8px) !important;
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            transform-origin: top center;
        }

        .sipadu-notif-item {
            padding: 10px 8px 10px 11px;
            gap: 6px;
        }

        .sipadu-notif-item-link {
            gap: 8px;
        }

        .sipadu-notif-item-icon {
            width: 30px;
            height: 30px;
            border-radius: 9px;
        }

        .sipadu-notif-delete-btn {
            width: 24px;
            height: 24px;
        }

        .app-layout>main>.main-content .sipadu-underline-tabs,
        .app-layout>main>.main-content .up-tabs,
        .app-layout>main>.main-content .bp-tabs,
        .app-layout>main>.main-content .ap-tabs,
        .app-layout>main>.main-content .cp-tabs,
        .app-layout>main>.main-content .hp-tabs,
        .app-layout>main>.main-content .mp-tabs,
        .app-layout>main>.main-content .rp-tabs {
            padding: 0 12px !important;
        }

        .app-layout>main>.main-content .sipadu-underline-tab,
        .app-layout>main>.main-content .up-tab,
        .app-layout>main>.main-content .bp-tab,
        .app-layout>main>.main-content .ap-tab,
        .app-layout>main>.main-content .cp-tab,
        .app-layout>main>.main-content .hp-tab,
        .app-layout>main>.main-content .mp-tab,
        .app-layout>main>.main-content .rp-tab {
            padding: 12px 14px !important;
            font-size: 12.5px !important;
        }

        .sipadu-table-scroll.is-empty,
        .app-layout>main>.main-content .table-wrap.is-empty,
        .app-layout>main>.main-content .dashboard-table-wrap.is-empty {
            overflow-x: auto !important;
            overflow-y: hidden !important;
            -webkit-overflow-scrolling: touch;
        }

        .app-layout>main>.main-content table:not([class*="fc-"]),
        .app-layout>main>.main-content table:not([class*="fc-"]).sipadu-table-empty,
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody:empty),
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody > tr:only-child > td[colspan]) {
            min-width: 580px !important;
        }

        .app-layout>main>.main-content table:not([class*="fc-"]) th,
        .app-layout>main>.main-content table:not([class*="fc-"]) td {
            padding: 11px 12px !important;
            font-size: 12px !important;
        }

        .app-layout>main>.main-content table:not([class*="fc-"]) th:first-child,
        .app-layout>main>.main-content table:not([class*="fc-"]) td:first-child:not([colspan]),
        .app-layout>main>.main-content table:not([class*="fc-"]).sipadu-table-empty th:first-child,
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody:empty) th:first-child,
        .app-layout>main>.main-content table:not([class*="fc-"]):has(tbody > tr:only-child > td[colspan]) th:first-child {
            width: 155px !important;
            max-width: 155px !important;
        }

        .sipadu-table-top {
            padding: 11px 14px;
        }

        .sipadu-pager-bar {
            padding: 12px 14px;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }

        .sipadu-pager-nav {
            order: 3;
            width: 100%;
            justify-content: flex-end;
        }
    }

    /* RESPONSIVE HP KECIL (<= 520px) */
    @media (max-width: 520px) {
        .app-layout>main {
            padding-top: 68px !important;
        }

        .app-layout>main>.main-content {
            padding: 0 12px 20px !important;
            margin-top: 12px !important;
        }

        .app-layout>main>.topbar,
        .app-layout.sidebar-closed>main>.topbar,
        html.sipadu-sidebar-closed .app-layout>main>.topbar {
            top: 10px !important;
            left: 10px !important;
            right: 10px !important;
            width: auto !important;
            padding: 8px 12px !important;
            margin: 0 !important;
            min-height: 58px !important;
            height: 58px !important;
            border-radius: 15px !important;
        }

        .topbar-user-info {
            display: none !important;
        }

        .topbar-right {
            gap: 6px !important;
        }

        .sipadu-notif-header {
            padding: 10px 12px;
        }

        .sipadu-notif-list {
            max-height: min(340px, 60dvh);
        }

        #sidebarToggle,
        .sipadu-notif-trigger {
            width: 36px !important;
            height: 36px !important;
        }
    }

    /* GLOBAL SCROLLBAR STANDARD */
    html,
    body,
    body *,
    .app-layout,
    .app-layout *,
    .modal,
    .modal *,
    [class*="modal"],
    [class*="modal"] *,
    [class*="drawer"],
    [class*="drawer"] *,
    [class*="panel"],
    [class*="panel"] *,
    [class*="sheet"],
    [class*="sheet"] *,
    [class*="dialog"],
    [class*="dialog"] *,
    [role="dialog"],
    [role="dialog"] * {
        scrollbar-width: thin !important;
        scrollbar-color: rgba(110, 118, 114, 0.52) rgba(148, 163, 155, 0.14) !important;
    }

    ::-webkit-scrollbar,
    *::-webkit-scrollbar,
    *::-webkit-scrollbar:vertical,
    *::-webkit-scrollbar:horizontal {
        width: 6px !important;
        height: 6px !important;
    }

    ::-webkit-scrollbar-track,
    *::-webkit-scrollbar-track {
        background: rgba(148, 163, 155, 0.14) !important;
    }

    ::-webkit-scrollbar-thumb,
    *::-webkit-scrollbar-thumb {
        background: rgba(110, 118, 114, 0.52) !important;
        border: 2px solid transparent !important;
        border-radius: 999px !important;
        background-clip: content-box !important;
    }

    ::-webkit-scrollbar-thumb:hover,
    ::-webkit-scrollbar-thumb:active,
    *::-webkit-scrollbar-thumb:hover,
    *::-webkit-scrollbar-thumb:active {
        background: rgba(31, 122, 73, 0.55) !important;
        border: 2px solid transparent !important;
        background-clip: content-box !important;
    }

    ::-webkit-scrollbar-corner,
    *::-webkit-scrollbar-corner {
        background: transparent !important;
    }

    /* TRANSISI PERPINDAHAN FITUR SIDEBAR */
    @view-transition {
        navigation: auto;
    }

    ::view-transition-old(root),
    ::view-transition-old(sipadu-sidebar),
    ::view-transition-old(sipadu-topbar),
    ::view-transition-old(sipadu-chatbot),
    ::view-transition-old(sipadu-chatbot-2),
    ::view-transition-old(sipadu-chatbot-3) {
        display: none !important;
    }

    ::view-transition-group(root),
    ::view-transition-new(root),
    ::view-transition-group(sipadu-sidebar),
    ::view-transition-new(sipadu-sidebar),
    ::view-transition-group(sipadu-topbar),
    ::view-transition-new(sipadu-topbar),
    ::view-transition-group(sipadu-chatbot),
    ::view-transition-new(sipadu-chatbot),
    ::view-transition-group(sipadu-chatbot-2),
    ::view-transition-new(sipadu-chatbot-2),
    ::view-transition-group(sipadu-chatbot-3),
    ::view-transition-new(sipadu-chatbot-3) {
        animation: none !important;
        transition: none !important;
        mix-blend-mode: normal !important;
        opacity: 1 !important;
    }

    ::view-transition-group(sipadu-main-content) {
        overflow: clip !important;
        animation-duration: .42s;
        animation-timing-function: cubic-bezier(.16, 1, .3, 1);
    }

    ::view-transition-old(sipadu-main-content),
    ::view-transition-new(sipadu-main-content) {
        mix-blend-mode: normal !important;
        animation-fill-mode: both;
    }

    ::view-transition-old(sipadu-main-content) {
        animation: sipaduContentExit .24s cubic-bezier(.22, 1, .36, 1) both;
    }

    ::view-transition-new(sipadu-main-content) {
        animation: sipaduContentEnter .42s cubic-bezier(.16, 1, .3, 1) both;
    }

    @keyframes sipaduContentExit {
        from {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }

        to {
            opacity: 0;
            transform: translate3d(0, -6px, 0);
        }
    }

    @keyframes sipaduContentEnter {
        from {
            opacity: 0;
            transform: translate3d(0, 10px, 0);
        }

        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes sipaduMainSmoothReveal {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    html:not(.sipadu-vt-active) .app-layout>main>.main-content {
        animation: sipaduMainSmoothReveal .40s cubic-bezier(.16, 1, .3, 1) both;
    }

    html:not(.sipadu-vt-supported).sipadu-nav-leaving .app-layout>main>.main-content {
        opacity: .45;
        transition: opacity .18s ease;
    }

    html.sipadu-nav-loading::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 2.5px;
        z-index: 10000;
        pointer-events: none;
        transform-origin: left center;
        background: linear-gradient(90deg, #237c4d, #75b98e);
        animation: sipaduNavigationProgress 1.1s cubic-bezier(.1, .7, .2, 1) both;
    }

    @keyframes sipaduNavigationProgress {
        0% {
            transform: scaleX(0);
            opacity: 1;
        }

        75% {
            transform: scaleX(.88);
            opacity: 1;
        }

        100% {
            transform: scaleX(.96);
            opacity: .85;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .app-layout>main>.main-content,
        ::view-transition-group(sipadu-main-content),
        ::view-transition-old(sipadu-main-content),
        ::view-transition-new(sipadu-main-content) {
            animation: none !important;
            transition: none !important;
        }

        html.sipadu-nav-loading::before {
            animation-duration: .01ms !important;
        }
    }

    /* ============================================================
       TABEL RESPONSIF (SEMUA UKURAN LAYAR, TERMASUK HP)
       Prinsip: tidak ada teks yang turun ke baris berikutnya ("ketekuk").
       Saat layar mengecil, tabel tetap utuh & sejajar dan area tabel di-scroll
       ke samping. Teks yang sangat panjang dipotong dengan "..." (isi lengkap
       ada di tombol Detail). Menimpa aturan lebar tetap & wrap di atas.
       ============================================================ */
    .app-layout>main>.main-content .sipadu-table-scroll,
    .app-layout>main>.main-content .table-wrap,
    .app-layout>main>.main-content .dashboard-table-wrap,
    .app-layout>main>.main-content .bp-table-wrap,
    .app-layout>main>.main-content .up-table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
        scrollbar-width: thin;
        scrollbar-color: rgba(35, 124, 77, .38) transparent;
    }

    .app-layout>main>.main-content .bp-table-wrap::-webkit-scrollbar,
    .app-layout>main>.main-content .up-table-wrap::-webkit-scrollbar,
    .app-layout>main>.main-content .sipadu-table-scroll::-webkit-scrollbar {
        height: 6px;
    }

    .app-layout>main>.main-content .bp-table-wrap::-webkit-scrollbar-thumb,
    .app-layout>main>.main-content .up-table-wrap::-webkit-scrollbar-thumb,
    .app-layout>main>.main-content .sipadu-table-scroll::-webkit-scrollbar-thumb {
        background: rgba(35, 124, 77, .38);
        border-radius: 999px;
    }

    /* Tabel selebar isinya (minimal selebar wadah), bukan dipaksa sempit / lebar tetap. */
    .app-layout>main>.main-content table:not([class*="fc-"]) {
        width: 100% !important;
        min-width: 0 !important;
        table-layout: auto !important;
    }

    /* Semua data satu baris: tidak ada pembungkusan teks di sel mana pun. */
    .app-layout>main>.main-content table:not([class*="fc-"]) th,
    .app-layout>main>.main-content table:not([class*="fc-"]) td,
    .app-layout>main>.main-content table:not([class*="fc-"]) td * {
        white-space: nowrap !important;
        word-break: normal !important;
        overflow-wrap: normal !important;
    }

    /* Kolom mengikuti isi (sebelumnya dikunci 240px / 155px sehingga teks terpaksa turun). */
    .app-layout>main>.main-content table:not([class*="fc-"]) th:first-child,
    .app-layout>main>.main-content table:not([class*="fc-"]) td:first-child:not([colspan]) {
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) td>* {
        max-width: none;
    }

    /* Teks judul/subjudul sangat panjang dipotong "..." agar tinggi baris tetap seragam. */
    .app-layout>main>.main-content table:not([class*="fc-"]) .bp-primary,
    .app-layout>main>.main-content table:not([class*="fc-"]) .bp-sub,
    .app-layout>main>.main-content table:not([class*="fc-"]) .up-primary,
    .app-layout>main>.main-content table:not([class*="fc-"]) .up-sub {
        display: block;
        max-width: 340px !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    /* Catatan admin: ringkas satu baris per bagian (judul & isi). */
    .app-layout>main>.main-content table:not([class*="fc-"]) .bp-note-stack {
        min-width: 0 !important;
        max-width: 280px;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) .bp-note-box strong,
    .app-layout>main>.main-content table:not([class*="fc-"]) .bp-note-box p {
        display: block;
        max-width: 100%;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }

    /* Tombol aksi sebaris, tidak boleh turun. */
    .app-layout>main>.main-content table:not([class*="fc-"]) .bp-action-row,
    .app-layout>main>.main-content table:not([class*="fc-"]) .user-actions {
        display: inline-flex !important;
        flex-wrap: nowrap !important;
        width: max-content;
    }

    /* Pengecualian: pesan "data kosong" boleh membungkus & rata tengah agar muat di layar HP. */
    .app-layout>main>.main-content table:not([class*="fc-"]) td[colspan],
    .app-layout>main>.main-content table:not([class*="fc-"]) td[colspan] * {
        white-space: normal !important;
        overflow-wrap: break-word !important;
        max-width: none !important;
        text-overflow: clip !important;
    }

    .app-layout>main>.main-content table:not([class*="fc-"]) td[colspan] {
        text-align: center !important;
    }

    @media (max-width: 768px) {

        /* HP: sel lebih rapat supaya lebih banyak kolom terlihat sebelum perlu digeser. */
        .app-layout>main>.main-content table:not([class*="fc-"]) th,
        .app-layout>main>.main-content table:not([class*="fc-"]) td {
            padding: 10px 12px !important;
        }

        .app-layout>main>.main-content table:not([class*="fc-"]) .bp-primary,
        .app-layout>main>.main-content table:not([class*="fc-"]) .bp-sub,
        .app-layout>main>.main-content table:not([class*="fc-"]) .up-primary,
        .app-layout>main>.main-content table:not([class*="fc-"]) .up-sub {
            max-width: 240px !important;
        }

        .app-layout>main>.main-content table:not([class*="fc-"]) .bp-note-stack {
            max-width: 210px;
        }
    }
</style>

<div class="app-layout">
    @include('partials.nav')

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <main>
        <div class="topbar">
            <button
                type="button"
                id="sidebarToggle"
                aria-label="Buka atau tutup sidebar">
                <i data-lucide="panel-left-open"></i>
            </button>

            <div class="topbar-right">
                @auth
                @php
                $topbarUser = auth()->user();
                $topbarRole = strtolower((string) data_get($topbarUser, 'role', 'mahasiswa'));
                $profileRoute = $topbarRole === 'admin'
                ? route('admin.profile')
                : ($topbarRole === 'pegawai' ? route('pegawai.profile') : route('borrower.profile'));

                $topbarName = (string) data_get($topbarUser, 'name', 'Pengguna');
                $topbarInitials = mb_strtoupper(mb_substr(trim($topbarName) !== '' ? trim($topbarName) : 'U', 0, 2));

                $rawPhotoPath = trim((string) data_get($topbarUser, 'profile_photo_path', ''));
                $cleanPhotoPath = ltrim(preg_replace('#^(public/|storage/)#', '', str_replace('\\', '/', $rawPhotoPath)), '/');

                $topbarPhotoUrl = null;
                if ($cleanPhotoPath !== '') {
                if (\Illuminate\Support\Str::startsWith($rawPhotoPath, ['http://', 'https://', 'data:'])) {
                $topbarPhotoUrl = $rawPhotoPath;
                } else {
                $publicStorageFile = public_path('storage/' . $cleanPhotoPath);
                $appStorageFile = storage_path('app/public/' . $cleanPhotoPath);

                if (is_file($publicStorageFile)) {
                $topbarPhotoUrl = asset('storage/' . $cleanPhotoPath) . '?v=' . filemtime($publicStorageFile);
                } elseif (is_file($appStorageFile)) {
                $mime = @mime_content_type($appStorageFile) ?: 'image/jpeg';
                $topbarPhotoUrl = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($appStorageFile));
                }
                }
                if ($cleanPhotoPath !== '' && \App\Support\Media::disk() !== 'public') {
                $topbarPhotoUrl = \App\Support\Media::url($rawPhotoPath);
                }
                }

                $deletedNotifIds = session('sipadu_deleted_notifications_' . auth()->id(), []);
                $notifItems = collect($topbarNotifications ?? [])
                ->reject(fn ($item) => in_array((string) ($item['id'] ?? ''), $deletedNotifIds, true))
                ->values();
                $systemNotificationsEnabled = (bool) (auth()->user()->system_notifications ?? true);
                if (!$systemNotificationsEnabled) {
                $notifItems = collect();
                }
                $unreadNotifCount = $systemNotificationsEnabled ? $notifItems->where('is_read', false)->count() : 0;

                $resolveNotifVisual = function (array $notif) {
                $slug = \Illuminate\Support\Str::slug($notif['type'] ?? 'info');
                $haystack = strtolower(($notif['type'] ?? '') . ' ' . ($notif['title'] ?? '') . ' ' . ($notif['badge_label'] ?? ''));

                if (str_contains($haystack, 'disetujui') || str_contains($haystack, 'approved')) {
                return ['icon' => 'check-circle-2', 'tone' => 'is-disetujui', 'badge_variant' => 'is-approved'];
                }
                if (str_contains($haystack, 'ditolak') || str_contains($haystack, 'rejected')) {
                return ['icon' => 'x-circle', 'tone' => 'is-ditolak', 'badge_variant' => 'is-rejected'];
                }
                if (str_contains($haystack, 'revisi') || str_contains($haystack, 'revision')) {
                return ['icon' => 'file-edit', 'tone' => 'is-perlu-revisi', 'badge_variant' => 'is-revision'];
                }
                if (str_contains($haystack, 'batal') || str_contains($haystack, 'cancel')) {
                return ['icon' => 'ban', 'tone' => 'is-dibatalkan', 'badge_variant' => 'is-cancelled'];
                }
                if (str_contains($haystack, 'pending') || str_contains($haystack, 'menunggu')) {
                return ['icon' => 'clock-3', 'tone' => 'is-pending', 'badge_variant' => 'is-pending'];
                }
                if (str_contains($haystack, 'pengajuan') || str_contains($haystack, 'booking') || str_contains($haystack, 'peminjaman')) {
                return ['icon' => 'calendar-plus', 'tone' => 'is-pengajuan', 'badge_variant' => 'is-new'];
                }
                if (str_contains($haystack, 'faq') || str_contains($haystack, 'kontak') || str_contains($haystack, 'bantuan') || str_contains($haystack, 'tanya')) {
                return ['icon' => 'help-circle', 'tone' => 'is-faq', 'badge_variant' => 'is-info'];
                }
                if (str_contains($haystack, 'konten') || str_contains($haystack, 'sop') || str_contains($haystack, 'alur') || str_contains($haystack, 'panduan') || str_contains($haystack, 'syarat')) {
                return ['icon' => 'book-open', 'tone' => 'is-konten', 'badge_variant' => 'is-info'];
                }
                if (str_contains($haystack, 'auditorium') || str_contains($haystack, 'ruang') || str_contains($haystack, 'fasilitas') || str_contains($haystack, 'kapasitas')) {
                return ['icon' => 'building-2', 'tone' => 'is-auditorium', 'badge_variant' => 'is-auditorium'];
                }
                if (str_contains($haystack, 'pengguna') || str_contains($haystack, 'akun') || str_contains($haystack, 'user') || str_contains($haystack, 'profil') || str_contains($haystack, 'role')) {
                return ['icon' => 'user-cog', 'tone' => 'is-pengguna', 'badge_variant' => 'is-account'];
                }
                if (str_contains($haystack, 'jadwal') || str_contains($haystack, 'sesi') || str_contains($haystack, 'operasional') || str_contains($haystack, 'reminder') || str_contains($haystack, 'pengingat')) {
                return ['icon' => 'calendar-clock', 'tone' => 'is-jadwal', 'badge_variant' => 'is-info'];
                }

                return [
                'icon' => $notif['icon'] ?? 'megaphone',
                'tone' => 'is-' . ($slug ?: 'info'),
                'badge_variant' => 'is-info',
                ];
                };
                @endphp

                {{-- LONCENG NOTIFIKASI --}}
                <div class="sipadu-notif-wrap" id="sipaduNotifWrap">
                    <button
                        type="button"
                        class="sipadu-notif-trigger {{ !$systemNotificationsEnabled ? 'is-notification-disabled' : '' }}"
                        id="sipaduNotifBtn"
                        aria-label="{{ $systemNotificationsEnabled ? 'Notifikasi' : 'Notifikasi sistem nonaktif' }}"
                        aria-expanded="false"
                        aria-controls="sipaduNotifDropdown"
                        title="{{ $systemNotificationsEnabled ? 'Notifikasi' : 'Notifikasi sistem nonaktif' }}"
                        {{ !$systemNotificationsEnabled ? 'disabled' : '' }}>
                        <i data-lucide="{{ $systemNotificationsEnabled ? 'bell' : 'bell-off' }}"></i>
                        @if($unreadNotifCount > 0)
                        <span class="sipadu-notif-bell-badge" id="sipaduNotifBadge">
                            {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                        </span>
                        @endif
                    </button>

                    <div class="sipadu-notif-dropdown" id="sipaduNotifDropdown" role="region" aria-label="Daftar Notifikasi">
                        <div class="sipadu-notif-header">
                            <div>
                                <strong>Notifikasi</strong>
                                <span id="sipaduNotifSubtitle">
                                    {{ !$systemNotificationsEnabled ? 'Notifikasi sistem sedang nonaktif' : ($unreadNotifCount > 0 ? $unreadNotifCount . ' belum dibaca' : 'Semua sudah dibaca') }}
                                </span>
                            </div>

                            @if($notifItems->isNotEmpty())
                            <div class="sipadu-notif-header-actions" id="sipaduNotifHeaderActions">
                                <button type="button" class="sipadu-notif-mark-all" id="sipaduMarkAllReadBtn">
                                    Tandai dibaca
                                </button>
                                <button type="button" class="sipadu-notif-clear-all" id="sipaduDeleteAllNotifBtn">
                                    Hapus semua
                                </button>
                            </div>
                            @endif
                        </div>

                        <div class="sipadu-notif-list" id="sipaduNotifList">
                            @forelse($notifItems as $notif)
                            @php
                            $visual = $resolveNotifVisual((array) $notif);
                            $notifId = (string) ($notif['id'] ?? '');
                            $notifCode = trim((string) ($notif['code'] ?? $notif['submission_code'] ?? ''));
                            $notifEventName = trim((string) ($notif['event_name'] ?? ''));
                            $notifAuditorium = trim((string) ($notif['auditorium_name'] ?? ''));
                            $notifBookingDate = trim((string) ($notif['booking_date'] ?? ''));
                            $notifBookingId = $notif['booking_id'] ?? null;

                            $notifTargetUrl = (string) ($notif['url'] ?? '#');
                            if (!empty($notifBookingId) && $notifCode !== '' && $notifTargetUrl !== '#') {
                            $separator = str_contains($notifTargetUrl, '?') ? '&' : '?';
                            if (!str_contains($notifTargetUrl, 'booking_id=')) {
                            $notifTargetUrl .= $separator . 'booking_id=' . urlencode((string) $notifBookingId) . '&q=' . urlencode($notifCode);
                            }
                            }

                            $rawTitle = trim((string) ($notif['title'] ?? ''));
                            $badgeLabel = trim((string) ($notif['badge_label'] ?? $notif['status_label'] ?? ''));

                            if ($badgeLabel === '') {
                            $haystackTitle = strtolower($rawTitle . ' ' . ($notif['type'] ?? ''));
                            if (str_contains($haystackTitle, 'disetujui') || str_contains($haystackTitle, 'approved')) {
                            $badgeLabel = 'Disetujui';
                            } elseif (str_contains($haystackTitle, 'ditolak') || str_contains($haystackTitle, 'rejected')) {
                            $badgeLabel = 'Ditolak';
                            } elseif (str_contains($haystackTitle, 'revisi') || str_contains($haystackTitle, 'revision')) {
                            $badgeLabel = 'Perlu Revisi';
                            } elseif (str_contains($haystackTitle, 'batal') || str_contains($haystackTitle, 'cancel')) {
                            $badgeLabel = 'Dibatalkan';
                            } elseif (str_contains($haystackTitle, 'pending') || str_contains($haystackTitle, 'menunggu')) {
                            $badgeLabel = 'Pending';
                            } elseif (str_contains($haystackTitle, 'pengajuan baru')) {
                            $badgeLabel = 'Pengajuan Baru';
                            } elseif ($rawTitle !== '') {
                            $cleanedTitle = $notifCode !== ''
                            ? trim((string) preg_replace('/^' . preg_quote($notifCode, '/') . '\s*[·\-:]\s*|\s*[·\-:]\s*' . preg_quote($notifCode, '/') . '$|\(\s*' . preg_quote($notifCode, '/') . '\s*\)/iu', '', $rawTitle))
                            : $rawTitle;
                            $badgeLabel = $cleanedTitle !== '' ? $cleanedTitle : 'Notifikasi';
                            } else {
                            $badgeLabel = 'Notifikasi';
                            }
                            }

                            $hasStructuredBooking = $notifCode !== '' && $notifEventName !== '';
                            $plainSummaryText = $rawTitle;
                            if ($notifCode !== '') {
                            $plainSummaryText = trim((string) preg_replace('/^' . preg_quote($notifCode, '/') . '\s*[·\-:]\s*|\s*[·\-:]\s*' . preg_quote($notifCode, '/') . '$|\(\s*' . preg_quote($notifCode, '/') . '\s*\)/iu', '', $plainSummaryText));
                            if ($plainSummaryText === '' || strtolower($plainSummaryText) === strtolower($badgeLabel)) {
                            $plainSummaryText = (string) ($notif['message'] ?? 'Pembaruan Pengajuan');
                            }
                            }
                            @endphp

                            <div
                                class="sipadu-notif-item {{ !empty($notif['is_read']) ? 'is-read' : 'is-unread' }}"
                                data-notif-id="{{ $notifId }}">
                                <a href="{{ $notifTargetUrl }}" class="sipadu-notif-item-link">
                                    <span class="sipadu-notif-item-icon {{ $visual['tone'] }}">
                                        <i data-lucide="{{ $visual['icon'] }}"></i>
                                    </span>

                                    <div class="sipadu-notif-item-body">
                                        {{-- Baris 1: Badge label keterangan status / notifikasi lainnya --}}
                                        <div class="sipadu-notif-item-top">
                                            <div class="sipadu-notif-heading-group">
                                                <span class="sipadu-notif-status-badge {{ $visual['badge_variant'] }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                            </div>

                                            @if(empty($notif['is_read']))
                                            <span class="sipadu-notif-dot" aria-label="Belum dibaca"></span>
                                            @endif
                                        </div>

                                        {{-- Baris 2: Kode SPD-XXXX polos (tanpa badge) + ringkasan kegiatan / judul --}}
                                        @if($hasStructuredBooking)
                                        <div class="sipadu-notif-summary-line">
                                            <span class="sipadu-notif-code-plain">{{ $notifCode }}</span>
                                            <span>/ {{ $notifEventName }}</span>
                                        </div>
                                        <div class="sipadu-notif-meta-row">
                                            @if($notifAuditorium !== '')
                                            <span class="sipadu-notif-meta-chip">
                                                <i data-lucide="building-2"></i>
                                                <span>{{ $notifAuditorium }}</span>
                                            </span>
                                            @endif
                                            @if($notifBookingDate !== '')
                                            <span class="sipadu-notif-meta-chip">
                                                <i data-lucide="calendar"></i>
                                                <span>{{ $notifBookingDate }}</span>
                                            </span>
                                            @endif
                                        </div>
                                        @else
                                        <div class="sipadu-notif-summary-line">
                                            @if($notifCode !== '')
                                            <span class="sipadu-notif-code-plain">{{ $notifCode }}</span>
                                            <span>/ {{ $plainSummaryText }}</span>
                                            @else
                                            <span>{{ $plainSummaryText }}</span>
                                            @endif
                                        </div>
                                        @if(!empty($notif['message']))
                                        <p>{{ $notif['message'] }}</p>
                                        @endif
                                        @endif

                                        <small>{{ optional($notif['time'])->diffForHumans() ?? 'Baru saja' }}</small>
                                    </div>
                                </a>

                                <button
                                    type="button"
                                    class="sipadu-notif-delete-btn js-delete-notif"
                                    data-notif-id="{{ $notifId }}"
                                    title="Hapus notifikasi"
                                    aria-label="Hapus notifikasi">
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </div>
                            @empty
                            <div class="sipadu-notif-empty">
                                <div class="sipadu-notif-empty-icon">
                                    <i data-lucide="bell-off"></i>
                                </div>
                                <strong>Belum ada notifikasi</strong>
                                <span>Pembaruan pengajuan dan informasi sistem akan muncul di sini.</span>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="topbar-profile-dropdown" id="topbarProfileDropdown">
                    <button
                        type="button"
                        class="topbar-user"
                        id="topbarProfileBtn"
                        aria-expanded="false"
                        aria-haspopup="true"
                        title="Menu Akun ({{ $topbarName }})">
                        <span class="topbar-user-info">
                            <strong>{{ $topbarName }}</strong>
                            <small class="topbar-role is-{{ $topbarRole === 'admin' ? 'admin' : ($topbarRole === 'pegawai' ? 'pegawai' : 'mahasiswa') }}">
                                {{ $topbarRole === 'admin' ? 'Administrator' : ($topbarRole === 'pegawai' ? 'Dosen & Tendik' : 'Mahasiswa') }}
                            </small>
                        </span>

                        <span class="topbar-avatar">
                            @if(!empty($topbarPhotoUrl))
                            <img
                                src="{{ $topbarPhotoUrl }}"
                                alt="{{ $topbarName }}">
                            @else
                            {{ $topbarInitials }}
                            @endif
                        </span>

                        <i data-lucide="chevron-down" class="topbar-chevron"></i>
                    </button>

                    <div class="topbar-dropdown-menu" role="menu">
                        <div class="dropdown-user-header">
                            <strong>{{ $topbarName }}</strong>
                            <small>{{ $topbarUser->email }}</small>
                        </div>

                        <a href="{{ $profileRoute }}" class="dropdown-item" role="menuitem">
                            <i data-lucide="user-round"></i>
                            <span>Profil Akun</span>
                        </a>

                        <div class="dropdown-divider"></div>

                        <a
                            href="{{ route('logout') }}"
                            class="dropdown-item logout-item"
                            role="menuitem"
                            onclick="event.preventDefault(); document.getElementById('topbar-logout-form').submit();">
                            <i data-lucide="log-out"></i>
                            <span>Logout</span>
                        </a>

                        <form id="topbar-logout-form" method="POST" action="{{ route('logout') }}" style="display: none;">
                            @csrf
                        </form>
                    </div>
                </div>
                @endauth
            </div>
        </div>

        <div class="main-content">
            @yield('panel')
        </div>
    </main>
</div>

<script>
    (function() {
        const root = document.documentElement;

        function isReloadNavigation(event) {
            if (event && event.activation && event.activation.navigationType === 'reload') {
                return true;
            }
            try {
                const entries = performance.getEntriesByType && performance.getEntriesByType('navigation');
                if (entries && entries.length && entries[0].type === 'reload') {
                    return true;
                }
            } catch (e) {}
            return false;
        }

        if (!window.__sipaduTransitionListeners) {
            window.__sipaduTransitionListeners = true;

            window.addEventListener('pageswap', function(event) {
                if (event.viewTransition && isReloadNavigation(event)) {
                    event.viewTransition.skipTransition();
                }
            });

            window.addEventListener('pagereveal', function(event) {
                root.classList.remove('sipadu-nav-loading', 'sipadu-nav-leaving');

                if (!event.viewTransition) {
                    root.classList.remove('sipadu-vt-supported', 'sipadu-vt-active');
                    return;
                }

                if (isReloadNavigation(event)) {
                    event.viewTransition.skipTransition();
                    root.classList.remove('sipadu-vt-active');
                    return;
                }

                root.classList.add('sipadu-vt-active');
                event.viewTransition.finished.finally(function() {
                    root.classList.remove('sipadu-vt-active');
                });
            });

            window.addEventListener('pageshow', function() {
                root.classList.remove('sipadu-nav-loading', 'sipadu-nav-leaving');
                window.scrollTo(0, 0);
            });
        }
    })();

    function sipaduInitPanelShell() {
        const layout = document.querySelector('.app-layout');
        const toggle = document.getElementById('sidebarToggle');
        const backdrop = document.getElementById('sidebarBackdrop');
        const storageKey = 'sipadu-sidebar-state';

        if (!layout || !toggle) return;

        const sidebar = layout.querySelector('.sidebar');
        if (sidebar) {
            (function ensureSingleActiveSidebarItem() {
                const activeMains = Array.from(sidebar.querySelectorAll('.nav-link:not(.nav-dropdown-toggle).active, .nav-link:not(.nav-dropdown-toggle).is-active'));
                if (activeMains.length > 1) {
                    const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
                    let chosen = null;
                    let bestLen = -1;

                    activeMains.forEach(function(anchor) {
                        let p = '/';
                        try {
                            p = new URL(anchor.href, window.location.href).pathname.replace(/\/+$/, '') || '/';
                        } catch (e) {}
                        if ((currentPath === p || (p !== '/' && currentPath.startsWith(p + '/'))) && p.length > bestLen) {
                            bestLen = p.length;
                            chosen = anchor;
                        }
                    });

                    const keeper = chosen || activeMains[activeMains.length - 1];
                    activeMains.forEach(function(anchor) {
                        if (anchor !== keeper) {
                            anchor.classList.remove('active', 'is-active');
                            anchor.removeAttribute('aria-current');
                        }
                    });
                }
            })();
        }

        if (layout.dataset.sipaduPanelInit === '1') {
            if (window.lucide) window.lucide.createIcons();
            return;
        }
        layout.dataset.sipaduPanelInit = '1';

        const isMobile = () => window.matchMedia('(max-width: 768px)').matches;
        const isCompactViewport = () => window.innerWidth <= 1024;
        let previousWidth = window.innerWidth;
        let userManualOverride = false;

        const prefetchedSidebarUrls = new Set();

        function prepareSidebarPage(anchor) {
            if (!anchor || anchor.dataset.sipaduPrefetch === 'off') return;
            if (anchor.target && anchor.target !== '_self') return;
            if (anchor.hasAttribute('download')) return;

            let targetUrl;
            try {
                targetUrl = new URL(anchor.href, window.location.href);
            } catch (e) {
                return;
            }

            if (targetUrl.origin !== window.location.origin ||
                (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) ||
                /\/(logout|login)(\/|$)/i.test(targetUrl.pathname) ||
                prefetchedSidebarUrls.has(targetUrl.href)) return;

            prefetchedSidebarUrls.add(targetUrl.href);
            const prefetchLink = document.createElement('link');
            prefetchLink.rel = 'prefetch';
            prefetchLink.href = targetUrl.href;
            prefetchLink.as = 'document';
            document.head.appendChild(prefetchLink);
        }

        if (sidebar) {
            sidebar.querySelectorAll('a[href]').forEach(function(anchor) {
                anchor.addEventListener('pointerenter', function() {
                    prepareSidebarPage(anchor);
                }, {
                    once: true,
                    passive: true
                });
                anchor.addEventListener('focus', function() {
                    prepareSidebarPage(anchor);
                }, {
                    once: true,
                    passive: true
                });
            });

            sidebar.addEventListener('click', function(event) {
                const anchor = event.target.closest('a[href]');
                if (!anchor || event.defaultPrevented || event.button !== 0 ||
                    event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
                    (anchor.target && anchor.target !== '_self') || anchor.hasAttribute('download')) return;

                let targetUrl;
                try {
                    targetUrl = new URL(anchor.href, window.location.href);
                } catch (e) {
                    return;
                }

                if (targetUrl.origin !== window.location.origin ||
                    (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) ||
                    /\/(logout|login)(\/|$)/i.test(targetUrl.pathname)) return;

                if (isMobile()) {
                    layout.classList.remove('mobile-sidebar-open');
                }

                document.documentElement.classList.add('sipadu-nav-loading', 'sipadu-nav-leaving');
            });
        }

        function getSavedState() {
            try {
                return localStorage.getItem(storageKey) || 'open';
            } catch (e) {
                return 'open';
            }
        }

        function saveState(open) {
            try {
                localStorage.setItem(storageKey, open ? 'open' : 'closed');
            } catch (e) {}
        }

        function renderSidebarToggleIcon(isOpen) {
            const iconName = isOpen ? 'panel-left-close' : 'panel-left-open';
            toggle.innerHTML = '<i data-lucide="' + iconName + '"></i>';
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

            if (window.lucide) {
                window.lucide.createIcons();
            }
        }

        function setDesktopSidebarOpen(open, persist = true) {
            layout.classList.toggle('sidebar-closed', !open);
            document.documentElement.classList.toggle('sipadu-sidebar-closed', !open);

            if (persist) {
                saveState(open);
            }

            renderSidebarToggleIcon(open);
        }

        function setMobileSidebarOpen(open) {
            layout.classList.toggle('mobile-sidebar-open', open);
            renderSidebarToggleIcon(open);
        }

        function syncSidebarResponsive(fromResize = false) {
            const currentWidth = window.innerWidth;
            const widthShrank = fromResize && currentWidth < previousWidth;

            if (isMobile()) {
                document.documentElement.classList.add('sipadu-mobile');
                layout.classList.remove('sidebar-closed');
                document.documentElement.classList.remove('sipadu-sidebar-closed');
                const openMobile = layout.classList.contains('mobile-sidebar-open');
                renderSidebarToggleIcon(openMobile);
            } else {
                document.documentElement.classList.remove('sipadu-mobile');
                layout.classList.remove('mobile-sidebar-open');

                if (fromResize && widthShrank && isCompactViewport()) {
                    userManualOverride = false;
                    setDesktopSidebarOpen(false, false);
                } else if (!fromResize) {
                    const saved = getSavedState();
                    const shouldBeOpen = saved === 'closed' ? false : !isCompactViewport();
                    setDesktopSidebarOpen(shouldBeOpen, false);
                } else if (!userManualOverride) {
                    const saved = getSavedState();
                    const shouldBeOpen = saved === 'closed' ? false : !isCompactViewport();
                    setDesktopSidebarOpen(shouldBeOpen, false);
                } else {
                    const currentOpen = !layout.classList.contains('sidebar-closed') && !document.documentElement.classList.contains('sipadu-sidebar-closed');
                    renderSidebarToggleIcon(currentOpen);
                }
            }

            previousWidth = currentWidth;
        }

        syncSidebarResponsive(false);

        requestAnimationFrame(function() {
            document.documentElement.classList.add('sidebar-ready');
        });

        toggle.addEventListener('click', function() {
            if (isMobile()) {
                setMobileSidebarOpen(!layout.classList.contains('mobile-sidebar-open'));
            } else {
                userManualOverride = true;
                const currentlyClosed = layout.classList.contains('sidebar-closed') || document.documentElement.classList.contains('sipadu-sidebar-closed');
                setDesktopSidebarOpen(currentlyClosed, true);
            }
        });

        if (backdrop) {
            backdrop.addEventListener('click', function() {
                setMobileSidebarOpen(false);
            });
        }

        window.addEventListener('resize', function() {
            syncSidebarResponsive(true);
        });

        const notifWrap = document.getElementById('sipaduNotifWrap');
        const notifBtn = document.getElementById('sipaduNotifBtn');
        const notifDropdown = document.getElementById('sipaduNotifDropdown');
        const notifList = document.getElementById('sipaduNotifList');
        const markAllReadBtn = document.getElementById('sipaduMarkAllReadBtn');
        const deleteAllNotifBtn = document.getElementById('sipaduDeleteAllNotifBtn');
        const notifHeaderActions = document.getElementById('sipaduNotifHeaderActions');
        const notifSubtitle = document.getElementById('sipaduNotifSubtitle');
        const profileDropdown = document.getElementById('topbarProfileDropdown');
        const profileBtn = document.getElementById('topbarProfileBtn');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        function closeNotifDropdown() {
            if (!notifDropdown || !notifBtn) return;
            notifDropdown.classList.remove('is-open');
            notifBtn.setAttribute('aria-expanded', 'false');
        }

        function closeProfileDropdown() {
            if (!profileDropdown || !profileBtn) return;
            profileDropdown.classList.remove('open');
            profileBtn.setAttribute('aria-expanded', 'false');
        }

        function sendMarkRead(ids) {
            if (!ids || !ids.length) return;
            fetch("{{ route('notifications.mark-read') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    ids: ids
                })
            }).catch(function() {});
        }

        function sendDeleteNotifications(ids, clearAll = false) {
            fetch("{{ route('notifications.delete') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    ids: ids,
                    all: clearAll
                })
            }).catch(function() {});
        }

        function refreshNotifState() {
            if (!notifList) return;
            const items = Array.from(notifList.querySelectorAll('.sipadu-notif-item'));
            const unreadCount = items.filter(function(el) {
                return el.classList.contains('is-unread');
            }).length;

            let badgeEl = document.getElementById('sipaduNotifBadge');
            if (unreadCount > 0) {
                if (!badgeEl && notifBtn) {
                    badgeEl = document.createElement('span');
                    badgeEl.id = 'sipaduNotifBadge';
                    badgeEl.className = 'sipadu-notif-bell-badge';
                    notifBtn.appendChild(badgeEl);
                }
                if (badgeEl) {
                    badgeEl.textContent = unreadCount > 9 ? '9+' : String(unreadCount);
                }
                if (notifSubtitle) {
                    notifSubtitle.textContent = unreadCount + ' belum dibaca';
                }
            } else {
                badgeEl?.remove();
                if (notifSubtitle) {
                    notifSubtitle.textContent = items.length > 0 ? 'Semua sudah dibaca' : 'Tidak ada notifikasi';
                }
            }

            if (items.length === 0) {
                notifHeaderActions?.remove();
                if (!notifList.querySelector('.sipadu-notif-empty')) {
                    notifList.innerHTML =
                        '<div class="sipadu-notif-empty">' +
                        '<div class="sipadu-notif-empty-icon"><i data-lucide="bell-off"></i></div>' +
                        '<strong>Belum ada notifikasi</strong>' +
                        '<span>Pembaruan pengajuan dan informasi sistem akan muncul di sini.</span>' +
                        '</div>';
                    if (window.lucide) window.lucide.createIcons();
                }
            }
        }

        if (notifWrap && notifBtn && notifDropdown) {
            notifBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                closeProfileDropdown();
                const willOpen = !notifDropdown.classList.contains('is-open');
                notifDropdown.classList.toggle('is-open', willOpen);
                notifBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });

            document.addEventListener('click', function(e) {
                if (!notifWrap.contains(e.target) && !notifDropdown.contains(e.target)) {
                    closeNotifDropdown();
                }
            });

            notifList?.addEventListener('click', function(e) {
                const deleteBtn = e.target.closest('.js-delete-notif');
                if (deleteBtn) {
                    e.preventDefault();
                    e.stopPropagation();

                    const item = deleteBtn.closest('.sipadu-notif-item');
                    const id = deleteBtn.dataset.notifId || item?.dataset.notifId;
                    if (!item || !id) return;

                    item.classList.add('is-removing');
                    setTimeout(function() {
                        item.remove();
                        refreshNotifState();
                    }, 170);

                    sendDeleteNotifications([id], false);
                    return;
                }

                const linkEl = e.target.closest('.sipadu-notif-item-link');
                if (linkEl) {
                    const item = linkEl.closest('.sipadu-notif-item');
                    const id = item?.dataset.notifId;
                    if (id && item.classList.contains('is-unread')) {
                        item.classList.remove('is-unread');
                        item.classList.add('is-read');
                        item.querySelector('.sipadu-notif-dot')?.remove();
                        refreshNotifState();
                        sendMarkRead([id]);
                    }
                }
            });

            if (markAllReadBtn) {
                markAllReadBtn.addEventListener('click', function() {
                    const unreadItems = Array.from(document.querySelectorAll('.sipadu-notif-item.is-unread'));
                    const ids = unreadItems.map(function(el) {
                        return el.dataset.notifId;
                    }).filter(Boolean);

                    unreadItems.forEach(function(el) {
                        el.classList.remove('is-unread');
                        el.classList.add('is-read');
                        el.querySelector('.sipadu-notif-dot')?.remove();
                    });

                    refreshNotifState();
                    sendMarkRead(ids);
                });
            }

            if (deleteAllNotifBtn) {
                deleteAllNotifBtn.addEventListener('click', function() {
                    const allItems = Array.from(document.querySelectorAll('.sipadu-notif-item'));
                    const ids = allItems.map(function(el) {
                        return el.dataset.notifId;
                    }).filter(Boolean);

                    if (notifList) notifList.innerHTML = '';
                    refreshNotifState();
                    sendDeleteNotifications(ids, true);
                });
            }
        }

        if (profileDropdown && profileBtn) {
            profileBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                closeNotifDropdown();
                const isOpen = profileDropdown.classList.toggle('open');
                profileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.addEventListener('click', function(e) {
                if (!profileDropdown.contains(e.target)) {
                    closeProfileDropdown();
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (isMobile()) setMobileSidebarOpen(false);
                closeNotifDropdown();
                closeProfileDropdown();
            }
        });

        document.querySelectorAll('.main-content [class*="-tabs"], .main-content .tabs, .main-content [role="tablist"]').forEach(function(tabBar) {
            if (tabBar.closest('table') || tabBar.closest('.bp-drawer') || tabBar.closest('form')) return;
            const items = Array.from(tabBar.children).filter(function(el) {
                return el.matches('a, button, [role="tab"]');
            });
            if (items.length < 2) return;

            tabBar.classList.add('sipadu-underline-tabs');
            items.forEach(function(item) {
                item.classList.add('sipadu-underline-tab');
            });
        });

        function syncTableEmptyState(table) {
            if (!table || table.closest('[class*="fc-"]')) return;
            const tbody = table.querySelector('tbody');
            const rows = tbody ? Array.from(tbody.querySelectorAll('tr')) : [];
            const hasVisibleData = rows.some(function(tr) {
                const isPlaceholder =
                    tr.classList.contains('sipadu-dynamic-empty') ||
                    (tr.children.length === 1 && tr.children[0].hasAttribute('colspan'));
                return !isPlaceholder && tr.style.display !== 'none';
            });

            table.classList.toggle('sipadu-table-empty', !hasVisibleData);

            const scrollWrap = table.closest('.sipadu-table-scroll, .table-wrap, .dashboard-table-wrap');
            if (scrollWrap) {
                scrollWrap.classList.toggle('is-empty', !hasVisibleData);
            }
        }

        function initTablePagination(table) {
            if (!table || table.dataset.sipaduPaginated === '1' || table.dataset.noPagination === '1' || table.closest('[class*="fc-"]')) return;
            const tbody = table.querySelector('tbody');
            if (!tbody) return;

            let card = table.closest('.sipadu-glass-card, [class*="-card"], .table-wrap, .dashboard-table-wrap, .panel');
            const hasNativePagination = Boolean(
                (card && card.querySelector('.bp-pagination, .up-pagination, #bookingPagination, [class*="-pagination"], nav[aria-label*="Navigasi"]')) ||
                table.closest('.booking-page')
            );

            const allRows = Array.from(tbody.querySelectorAll('tr'));
            const dataRows = allRows.filter(function(tr) {
                return !(tr.children.length === 1 && tr.children[0].hasAttribute('colspan'));
            });

            table.dataset.sipaduPaginated = '1';

            let scrollWrap = table.parentElement;

            if (!scrollWrap || (!scrollWrap.classList.contains('sipadu-table-scroll') && !scrollWrap.classList.contains('table-wrap') && !scrollWrap.classList.contains('dashboard-table-wrap'))) {
                const wrapper = document.createElement('div');
                wrapper.className = 'sipadu-table-scroll';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
                scrollWrap = wrapper;
            } else {
                scrollWrap.classList.add('sipadu-table-scroll');
            }

            if (!card) {
                card = document.createElement('div');
                card.className = 'sipadu-glass-card';
                scrollWrap.parentNode.insertBefore(card, scrollWrap);
                card.appendChild(scrollWrap);
            } else {
                card.classList.add('sipadu-glass-card');
            }

            syncTableEmptyState(table);

            if (dataRows.length === 0 || hasNativePagination) return;

            let pageSize = 10;
            let currentPage = 1;

            const topBar = document.createElement('div');
            topBar.className = 'sipadu-table-top';
            topBar.innerHTML =
                '<label class="sipadu-pager-size">Tampilkan ' +
                '<select class="sipadu-pager-select" aria-label="Jumlah data per halaman">' +
                '<option value="5">5</option>' +
                '<option value="10" selected>10</option>' +
                '<option value="25">25</option>' +
                '<option value="50">50</option>' +
                '</select> data</label>';

            const bottomBar = document.createElement('div');
            bottomBar.className = 'sipadu-pager-bar';
            bottomBar.innerHTML =
                '<span class="sipadu-pager-info"></span>' +
                '<div class="sipadu-pager-nav">' +
                '<button type="button" class="sipadu-page-btn" data-dir="prev" aria-label="Halaman sebelumnya"><i data-lucide="chevron-left"></i></button>' +
                '<span class="sipadu-page-indicator">1</span>' +
                '<button type="button" class="sipadu-page-btn" data-dir="next" aria-label="Halaman berikutnya"><i data-lucide="chevron-right"></i></button>' +
                '</div>';

            scrollWrap.parentNode.insertBefore(topBar, scrollWrap);
            scrollWrap.parentNode.insertBefore(bottomBar, scrollWrap.nextSibling);

            const select = topBar.querySelector('.sipadu-pager-select');
            const info = bottomBar.querySelector('.sipadu-pager-info');
            const indicator = bottomBar.querySelector('.sipadu-page-indicator');
            const prevBtn = bottomBar.querySelector('[data-dir="prev"]');
            const nextBtn = bottomBar.querySelector('[data-dir="next"]');

            function renderPage() {
                const total = dataRows.length;
                const totalPages = Math.max(1, Math.ceil(total / pageSize));
                if (currentPage > totalPages) currentPage = totalPages;

                const startIdx = (currentPage - 1) * pageSize;
                const endIdx = Math.min(startIdx + pageSize, total);

                dataRows.forEach(function(row, idx) {
                    row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
                });

                info.textContent = 'Menampilkan ' + (startIdx + 1) + ' - ' + endIdx + ' dari ' + total + ' data';
                indicator.textContent = currentPage;
                prevBtn.disabled = currentPage <= 1;
                nextBtn.disabled = currentPage >= totalPages;
                syncTableEmptyState(table);
            }

            select.addEventListener('change', function() {
                pageSize = parseInt(this.value, 10) || 10;
                currentPage = 1;
                renderPage();
            });

            prevBtn.addEventListener('click', function() {
                if (currentPage > 1) {
                    currentPage--;
                    renderPage();
                }
            });

            nextBtn.addEventListener('click', function() {
                const totalPages = Math.max(1, Math.ceil(dataRows.length / pageSize));
                if (currentPage < totalPages) {
                    currentPage++;
                    renderPage();
                }
            });

            renderPage();
        }

        document.querySelectorAll('.main-content table').forEach(initTablePagination);

        (function() {
            const main = document.querySelector('.main-content');
            if (!main) return;

            const searchInput = main.querySelector('input[name="q"], input[type="search"], input[placeholder*="Cari" i]');
            const table = main.querySelector('table:not([class*="fc-"])');
            if (!searchInput || !table || !table.tBodies.length) return;

            const normalizeText = function(str) {
                return (str || '')
                    .toLowerCase()
                    .replace(/#?spd[-\s]*0*(\d+)/g, 'spd-$1')
                    .replace(/\s+/g, ' ')
                    .trim();
            };

            const tbody = table.tBodies[0];

            function filterTableRows() {
                const rawVal = searchInput.value || '';
                const keyword = normalizeText(rawVal);
                const rows = Array.from(tbody.rows).filter(function(r) {
                    return !r.querySelector('td[colspan]') && !r.classList.contains('sipadu-dynamic-empty');
                });

                if (!rows.length) {
                    syncTableEmptyState(table);
                    return;
                }

                let visibleCount = 0;
                rows.forEach(function(row) {
                    const combinedText = normalizeText(
                        row.innerText + ' ' + (row.dataset.search || '') + ' ' + (row.dataset.code || '')
                    );
                    const matched = keyword === '' || combinedText.includes(keyword);
                    row.style.display = matched ? '' : 'none';
                    if (matched) visibleCount++;
                });

                let emptyRow = tbody.querySelector('.sipadu-dynamic-empty');
                if (visibleCount === 0 && keyword !== '') {
                    if (!emptyRow) {
                        emptyRow = document.createElement('tr');
                        emptyRow.className = 'sipadu-dynamic-empty';
                        const colSpan = table.tHead?.rows[0]?.cells.length || 5;
                        emptyRow.innerHTML =
                            '<td colspan="' + colSpan + '" style="text-align:center;padding:34px 16px;color:#5c7265;">' +
                            'Tidak ada data yang cocok dengan pencarian <strong style="color:#163626;"></strong>.' +
                            '</td>';
                        tbody.appendChild(emptyRow);
                    }
                    const strongEl = emptyRow.querySelector('strong');
                    if (strongEl) strongEl.textContent = '"' + rawVal.trim() + '"';
                } else if (emptyRow) {
                    emptyRow.remove();
                }

                syncTableEmptyState(table);
            }

            searchInput.addEventListener('input', filterTableRows);
            if (searchInput.value.trim() !== '') {
                filterTableRows();
            }
        })();

        function stabilizeProfileModals() {
            const candidates = document.querySelectorAll(
                '.main-content [id*="profil" i], .main-content [id*="profile" i], .main-content [class*="profil" i], .main-content [class*="profile" i], .main-content [role="dialog"]'
            );

            candidates.forEach(function(el) {
                if (
                    el.dataset.sipaduProfileHoisted === '1' ||
                    el.classList.contains('auditorium-modal') ||
                    el.classList.contains('topbar-profile-dropdown')
                ) {
                    return;
                }

                const style = window.getComputedStyle(el);
                const text = (el.textContent || '').toLowerCase();
                const isFixedOverlay = style.position === 'fixed' && (
                    text.includes('lengkapi data profil') ||
                    text.includes('lengkapi profil') ||
                    /modal|overlay|backdrop|popup/.test((el.id + ' ' + el.className).toLowerCase())
                );

                if (isFixedOverlay) {
                    el.dataset.sipaduProfileHoisted = '1';
                    el.classList.add('sipadu-profile-modal-host');
                    document.body.appendChild(el);
                }
            });
        }

        stabilizeProfileModals();

        const mainContent = document.querySelector('.main-content');
        if (mainContent && window.MutationObserver) {
            const profileModalObserver = new MutationObserver(function() {
                stabilizeProfileModals();
                mainContent.querySelectorAll('table').forEach(function(tbl) {
                    initTablePagination(tbl);
                    syncTableEmptyState(tbl);
                });
            });
            profileModalObserver.observe(mainContent, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'class']
            });
        }

        function cleanText(text) {
            return (text || '').replace(/\s+/g, ' ').trim();
        }

        function sortValue(text) {
            const v = cleanText(text);
            let m = v.match(/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})/);
            if (m) return Date.UTC(+m[3], +m[2] - 1, +m[1]);
            m = v.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
            if (m) return Date.UTC(+m[1], +m[2] - 1, +m[3]);
            const numeric = v.replace(/[Rp.\s]/g, '').replace(/,/g, '.');
            if (numeric && /^-?\d+(\.\d+)?$/.test(numeric)) return Number(numeric);
            return v.toLocaleLowerCase();
        }

        document.querySelectorAll('.main-content table').forEach(function(table) {
            const headRow = table.querySelector('thead tr');
            const tbody = table.querySelector('tbody');
            if (!headRow || !tbody || table.dataset.sipaduSortable === '1') return;
            table.dataset.sipaduSortable = '1';

            Array.from(headRow.children).forEach(function(th, index) {
                if (th.tagName !== 'TH' || /^(aksi|action)$/i.test(cleanText(th.textContent)) || th.querySelector('input[type="checkbox"]')) return;
                th.classList.add('sipadu-sortable');
                th.setAttribute('aria-sort', 'none');

                const indicator = document.createElement('span');
                indicator.className = 'sipadu-sort-indicator';
                indicator.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m8 7 4-4 4 4M12 3v8M16 17l-4 4-4-4M12 21v-8"/></svg>';
                th.appendChild(indicator);

                th.addEventListener('click', function() {
                    const ascending = th.getAttribute('aria-sort') !== 'ascending';
                    Array.from(headRow.children).forEach(function(other) {
                        if (other !== th && other.classList.contains('sipadu-sortable')) {
                            other.setAttribute('aria-sort', 'none');
                            const icon = other.querySelector('.sipadu-sort-indicator');
                            if (icon) icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m8 7 4-4 4 4M12 3v8M16 17l-4 4-4-4M12 21v-8"/></svg>';
                        }
                    });

                    th.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
                    indicator.innerHTML = ascending ?
                        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 19V5m-6 6 6-6 6 6"/></svg>' :
                        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 5v14m-6-6 6 6 6-6"/></svg>';

                    const rows = Array.from(tbody.rows).filter(function(row) {
                        return !row.querySelector('td[colspan]') && row.cells.length > index;
                    });
                    const placeholders = Array.from(tbody.rows).filter(function(row) {
                        return row.querySelector('td[colspan]');
                    });

                    rows.sort(function(a, b) {
                        const av = sortValue(a.cells[index].innerText);
                        const bv = sortValue(b.cells[index].innerText);
                        if (av < bv) return ascending ? -1 : 1;
                        if (av > bv) return ascending ? 1 : -1;
                        return 0;
                    });

                    rows.forEach(function(row) {
                        tbody.appendChild(row);
                    });
                    placeholders.forEach(function(row) {
                        tbody.appendChild(row);
                    });
                });
            });
        });

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', sipaduInitPanelShell, {
            once: true
        });
    } else {
        sipaduInitPanelShell();
    }

    if (!window.__sipaduPanelLivewireBound) {
        window.__sipaduPanelLivewireBound = true;
        document.addEventListener('livewire:navigated', sipaduInitPanelShell);
    }
</script>

@include('components.sipadu-chatbot')

<script>
    /* Pastikan setiap elemen chatbot memiliki view-transition-name unik agar tetap diam saat navigasi & refresh. */
    (function() {
        var idx = 0;
        document.querySelectorAll('.app-layout ~ *').forEach(function(el) {
            if (el.tagName === 'SCRIPT' || el.tagName === 'STYLE' || el.classList.contains('sipadu-profile-modal-host')) {
                return;
            }
            idx++;
            el.style.viewTransitionName = idx === 1 ? 'sipadu-chatbot' : 'sipadu-chatbot-' + idx;
            el.style.transform = el.style.transform || 'translateZ(0)';
            el.style.backfaceVisibility = 'hidden';
        });
    })();
</script>
@endsection
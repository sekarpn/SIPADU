@extends('layouts.panel')

@section('panel')

<style>
    .content-page {
        --cp-ink: #163626;
        --cp-muted: #4c6456;
        --cp-subtle: #64786c;
        --cp-green: #237c4d;
        --cp-green-dark: #1f7a49;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        box-sizing: border-box !important;
        padding: 0 0 35px !important;
        color: var(--cp-ink);
        isolation: isolate;
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif !important;
    }

    .content-page,
    .content-page *,
    .content-page *::before,
    .content-page *::after,
    .sipadu-content-panel,
    .sipadu-content-panel *,
    .sipadu-content-panel *::before,
    .sipadu-content-panel *::after,
    .sipadu-delete-modal,
    .sipadu-delete-modal *,
    .sipadu-delete-modal *::before,
    .sipadu-delete-modal *::after {
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif !important;
        box-sizing: border-box;
    }

    /* ==========================================================================
       HEADER HALAMAN
       ========================================================================== */
    .content-heading {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        min-width: 0;
    }

    .content-heading>div {
        min-width: 0;
        flex: 1 1 260px;
    }

    .content-heading h1 {
        font-size: clamp(21px, 2.4vw, 26px);
        font-weight: 800;
        letter-spacing: -0.03em;
        color: #163626;
        margin: 0 0 5px;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }

    .content-heading p {
        font-size: 13px;
        color: #4c6456;
        margin: 0;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    /* TOMBOL (TANPA BAYANGAN) */
    .content-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 7px 14px;
        border: 1px solid transparent;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        box-shadow: none !important;
        transition: background .18s ease, transform .18s ease, border-color .18s ease, color .18s ease;
    }

    .content-btn:hover,
    .content-btn:focus,
    .content-btn:active {
        box-shadow: none !important;
    }

    .content-btn:hover {
        transform: translateY(-1px);
    }

    .content-btn-primary {
        background: #237c4d !important;
        color: #ffffff !important;
        border-color: #237c4d !important;
        padding: 11px 18px;
        font-size: 12.5px;
        border-radius: 11px;
    }

    .content-btn-primary:hover {
        background: #1a633c !important;
        border-color: #1a633c !important;
        transform: translateY(-2px);
    }

    .content-btn-primary svg {
        width: 16px;
        height: 16px;
    }

    .content-btn-secondary {
        background: #f4f7f5 !important;
        color: #163626 !important;
        border-color: #d6e2db !important;
        padding: 10px 16px;
        font-size: 12.5px;
        border-radius: 11px;
    }

    .content-btn-secondary:hover {
        background: #e8efe9 !important;
        border-color: #c5d6cc !important;
        color: #163626 !important;
    }

    .content-btn-edit {
        background: #fef3c7 !important;
        color: #854d0e !important;
        border-color: rgba(217, 119, 6, 0.24) !important;
    }

    .content-btn-edit:hover {
        background: #fde68a !important;
    }

    .content-btn-delete {
        background: #fee2e2 !important;
        color: #b91c1c !important;
        border-color: rgba(220, 38, 38, 0.22) !important;
    }

    .content-btn-delete:hover {
        background: #fecaca !important;
    }

    .content-btn-danger-solid {
        background: #dc2626 !important;
        color: #ffffff !important;
        border-color: #dc2626 !important;
        padding: 10px 18px;
        font-size: 12.5px;
        border-radius: 11px;
    }

    .content-btn-danger-solid:hover {
        background: #b91c1c !important;
        border-color: #b91c1c !important;
    }

    /* ==========================================================================
       GRID & KARTU KONTEN DALAM (SOLID SURFACE ANTI BLEED-THROUGH)
       ========================================================================== */
    .content-cards {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 14px !important;
        align-items: stretch !important;
        width: 100% !important;
        min-width: 0 !important;
        margin: 10px 0 20px;
    }

    .proto-card {
        position: relative;
        isolation: isolate;
        transform: translateZ(0);
        -webkit-backface-visibility: hidden;
        backface-visibility: hidden;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        min-width: 0 !important;
        width: 100% !important;
        padding: 20px 22px;
        border-radius: 14px;
        background: #ffffff !important;
        border: 1px solid #d8e5dc;
        box-shadow: 0 3px 12px rgba(22, 54, 38, 0.055), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        color: #163626;
        transition: background .18s ease, border-color .22s ease, transform .18s ease, box-shadow .22s ease;
    }

    .proto-card:hover {
        background: #ffffff !important;
        border-color: rgba(35, 124, 77, 0.34);
        transform: translate3d(0, -2px, 0);
        box-shadow: 0 8px 20px rgba(22, 54, 38, 0.07);
    }

    .proto-card.is-active {
        background: #ffffff !important;
        border-color: #237c4d !important;
        box-shadow: inset 0 0 0 1px #237c4d, 0 0 0 3px rgba(35, 124, 77, .14) !important;
    }

    .proto-card-main {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-width: 0;
        background: #ffffff;
    }

    .proto-card-top {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 12px;
        background: #ffffff;
        min-width: 0;
        transition: margin-bottom .28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .proto-card-heading {
        min-width: 0;
        flex: 1;
        background: #ffffff;
    }

    .proto-card-title {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        color: #163626;
        line-height: 1.35;
        letter-spacing: -0.015em;
        overflow-wrap: anywhere;
        transition: color .15s ease;
    }

    .proto-card:hover .proto-card-title {
        color: #1f7a49;
    }

    .proto-card-sub {
        margin: 4px 0 0;
        font-size: 12px;
        color: #5c7265;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        min-width: 0;
    }

    .proto-sub-item {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        min-width: 0;
        max-width: 100%;
    }

    .proto-sub-item svg {
        width: 13px;
        height: 13px;
        color: #237c4d;
        flex-shrink: 0;
    }

    .proto-card-sub .count-highlight {
        font-weight: 600;
        color: #1f7a49;
    }

    .proto-card-top-right {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    /* TOMBOL DROPDOWN KONTEN (HANYA TAMPIL DI HP) */
    .mobile-card-toggle {
        display: none;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 9px;
        border: 1px solid #d6e2db;
        background: #f4f8f5;
        color: #163626;
        cursor: pointer;
        flex-shrink: 0;
        box-shadow: none !important;
        transition: background .2s ease, border-color .2s ease, color .2s ease;
    }

    .mobile-card-toggle:hover {
        background: #e6f2ea;
        border-color: #b7cfc0;
        color: #1f7a49;
    }

    .mobile-card-toggle svg {
        width: 16px;
        height: 16px;
        transition: transform .32s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .proto-card.is-mobile-open .mobile-card-toggle {
        background: #e6f2ea;
        border-color: #9ec2ab;
        color: #1f7a49;
    }

    .proto-card.is-mobile-open .mobile-card-toggle svg {
        transform: rotate(180deg);
    }

    .proto-card-collapsible {
        min-width: 0;
    }

    .proto-card-collapsible-inner {
        min-width: 0;
    }

    /* PILL BADGE KANAN ATAS */
    .proto-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        max-width: 100%;
        line-height: 1.25;
        letter-spacing: 0.02em;
    }

    .proto-badge.badge-alur {
        background: #dcfce7;
        color: #166534;
        border: 1px solid rgba(22, 163, 74, 0.22);
    }

    .proto-badge.badge-sop {
        background: #e0f2fe;
        color: #075985;
        border: 1px solid rgba(2, 132, 199, 0.22);
    }

    .proto-badge.badge-faq {
        background: #fef3c7;
        color: #854d0e;
        border: 1px solid rgba(217, 119, 6, 0.22);
    }

    .proto-badge.badge-contact {
        background: #ede9fe;
        color: #5b21b6;
        border: 1px solid rgba(124, 58, 237, 0.22);
    }

    .proto-badge.badge-default {
        background: #dcfce7;
        color: #166534;
        border: 1px solid rgba(22, 163, 74, 0.22);
    }

    /* ==========================================================================
       ISI UTAMA KONTEN DI DALAM KARTU PUTIH
       ========================================================================== */
    .content-plain-text {
        margin: 0 0 14px;
        padding: 11px 13px;
        border-radius: 11px;
        background: #f7fbf8;
        border: 1px solid rgba(22, 54, 38, 0.07);
        font-size: 12.8px;
        line-height: 1.6;
        color: #3d5446;
        overflow-wrap: anywhere;
    }

    .content-view-steps {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 0 0 14px;
        max-height: 245px;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        background: #ffffff;
        padding: 0 4px 0 0;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    .content-view-steps::-webkit-scrollbar,
    .content-view-faq-list::-webkit-scrollbar,
    .content-view-contact-grid::-webkit-scrollbar {
        width: 5px;
    }

    .content-view-steps::-webkit-scrollbar-thumb,
    .content-view-faq-list::-webkit-scrollbar-thumb,
    .content-view-contact-grid::-webkit-scrollbar-thumb {
        background: rgba(22, 54, 38, 0.18);
        border-radius: 999px;
    }

    .content-view-step-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 11px;
        background: #f7fbf8;
        border: 1px solid rgba(22, 54, 38, 0.07);
        min-width: 0;
    }

    .content-view-step-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #237c4d;
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .content-view-step-content {
        min-width: 0;
        flex: 1;
    }

    .content-view-step-title {
        display: block;
        font-size: 12.6px;
        font-weight: 700;
        color: #163626;
        line-height: 1.35;
        margin-bottom: 2px;
        overflow-wrap: anywhere;
    }

    .content-view-step-desc {
        display: block;
        font-size: 12px;
        line-height: 1.5;
        color: #4c6456;
        overflow-wrap: anywhere;
    }

    /* FAQ MODE VIEW */
    .content-view-faq-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 0 0 14px;
        max-height: 245px;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        background: #ffffff;
        padding-right: 4px;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    .content-view-faq-item {
        padding: 10px 12px;
        border-radius: 11px;
        background: #f7fbf8;
        border: 1px solid rgba(22, 54, 38, 0.07);
        min-width: 0;
    }

    .content-view-faq-q {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 12.6px;
        font-weight: 700;
        color: #163626;
        line-height: 1.4;
        margin-bottom: 5px;
        overflow-wrap: anywhere;
    }

    .content-view-faq-q-tag {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1px 7px;
        border-radius: 6px;
        background: #dcfce7;
        color: #166534;
        font-size: 10.5px;
        font-weight: 800;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .content-view-faq-a {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 12px;
        line-height: 1.5;
        color: #4c6456;
        overflow-wrap: anywhere;
    }

    .content-view-faq-a-tag {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1px 7px;
        border-radius: 6px;
        background: #e0f2fe;
        color: #075985;
        font-size: 10.5px;
        font-weight: 800;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .content-view-faq-a-text {
        min-width: 0;
        flex: 1;
    }

    /* INFORMASI KONTAK DAN LAYANAN MODE VIEW */
    .content-view-contact-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin: 0 0 14px;
        max-height: 245px;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        background: #ffffff;
        padding-right: 4px;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    .content-view-contact-item {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
        padding: 8px 10px;
        border-radius: 10px;
        background: #f7fbf8;
        border: 1px solid rgba(22, 54, 38, 0.07);
    }

    .content-view-contact-icon {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #dcfce7;
        color: #166534;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .content-view-contact-icon svg {
        width: 14px;
        height: 14px;
    }

    .content-view-contact-meta {
        min-width: 0;
        flex: 1;
    }

    .content-view-contact-meta small {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        color: #64786c;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }

    .content-view-contact-meta span {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #163626;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        margin-top: 2px;
    }

    /* ==========================================================================
       BAR BAWAH KARTU
       ========================================================================== */
    .proto-schedule-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-top: 10px;
        border-top: 1px solid rgba(22, 54, 38, 0.06);
        background: #ffffff;
        min-width: 0;
    }

    .proto-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        font-weight: 500;
        color: #3d5446;
        min-width: 0;
        flex: 1 1 auto;
    }

    .proto-meta-item svg {
        width: 14px;
        height: 14px;
        color: #6b8274;
        flex-shrink: 0;
    }

    .proto-meta-item span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .content-actions {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 7px;
        flex-shrink: 0;
    }

    /* EMPTY STATE */
    .dash-empty-state {
        text-align: center;
        color: #5e7366;
        padding: 36px 16px;
        font-size: 12.5px;
        background: #ffffff;
        border: 1px dashed #cbd8cf;
        border-radius: 13px;
        grid-column: 1 / -1;
    }

    .dash-empty-state h3 {
        margin: 0 0 5px;
        font-size: 15px;
        font-weight: 800;
        color: #163626;
    }

    .dash-empty-state p {
        margin: 0;
        font-size: 12.5px;
        color: #5e7366;
    }

    /* ==========================================================================
       POPUP / DRAWER SAMPING KONTEN INFORMASI (TANPA GESER LAYOUT)
       ========================================================================== */
    .sipadu-content-overlay {
        position: fixed;
        inset: 0;
        z-index: 9990;
        background: rgba(12, 28, 19, 0.36);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        touch-action: none;
        overscroll-behavior: none;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.32s ease, visibility 0.32s ease;
    }

    .sipadu-content-overlay.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .sipadu-content-panel {
        position: fixed;
        top: 18px;
        right: 18px;
        bottom: 18px;
        z-index: 9995;
        width: min(520px, calc(100vw - 36px));
        max-height: calc(100dvh - 36px);
        background: #ffffff;
        border: 1px solid #e2ebe5;
        border-radius: 18px;
        box-shadow: -12px 10px 42px rgba(22, 54, 38, .12);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        overscroll-behavior: contain;
        outline: none;
        color: #163626;
        transform: translate3d(calc(100% + 28px), 0, 0);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition:
            transform 0.38s cubic-bezier(0.22, 1, 0.36, 1),
            opacity 0.28s ease,
            visibility 0s linear 0.38s;
    }

    .sipadu-content-panel.is-open {
        transform: translate3d(0, 0, 0);
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transition:
            transform 0.38s cubic-bezier(0.22, 1, 0.36, 1),
            opacity 0.28s ease,
            visibility 0s linear 0s;
    }

    .sipadu-content-panel-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 20px 22px 14px;
        background: #ffffff;
        border-bottom: 1px solid #ebf0ed;
        flex-shrink: 0;
        touch-action: none;
    }

    .sipadu-content-panel-header>div {
        min-width: 0;
        flex: 1;
    }

    .sipadu-content-panel-header h2 {
        margin: 0;
        color: #163626;
        font-size: 16.5px;
        font-weight: 800;
        letter-spacing: -.02em;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .sipadu-content-panel-header p {
        margin: 3px 0 0;
        color: #718078;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .sipadu-content-panel-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        flex-shrink: 0;
        border: 1px solid #dce5df;
        border-radius: 10px;
        background: #f6f9f7;
        color: #163626;
        line-height: 0;
        cursor: pointer;
        box-shadow: none !important;
        transition: background .18s ease, color .18s ease;
    }

    .sipadu-content-panel-close svg {
        width: 15px;
        height: 15px;
        display: block;
    }

    .sipadu-content-panel-close:hover {
        background: #e9f0ec;
        color: #163626;
        box-shadow: none !important;
    }

    .sipadu-content-panel-body {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 16px 22px 20px;
        background: #ffffff;
    }

    /* KARTU FORM DI DALAM POPUP */
    .content-drawer-card {
        padding: 18px;
        border: 1.5px solid #237c4d;
        border-radius: 16px;
        background: #ffffff;
        min-width: 0;
    }

    .content-drawer-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 12px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(22, 54, 38, .08);
    }

    .content-drawer-code {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #1f7a49;
    }

    .content-drawer-card label {
        display: block;
        margin: 13px 0 6px;
        font-size: 12.8px;
        font-weight: 700;
        color: #294735;
    }

    .content-drawer-card label .req {
        color: #dc2626;
        margin-left: 2px;
    }

    .content-drawer-card select,
    .content-drawer-card input,
    .content-drawer-card textarea {
        width: 100% !important;
        max-width: 100% !important;
        padding: 10px 13px;
        border: 1px solid #d5e1da;
        border-radius: 12px;
        background: #ffffff;
        font-size: 13px;
        line-height: 1.55;
        color: #163626;
        outline: none;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .content-drawer-card select {
        appearance: none !important;
        -webkit-appearance: none !important;
        padding-right: 40px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23163626' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 14px center !important;
        background-size: 15px 15px !important;
        cursor: pointer;
    }

    .content-drawer-card select:focus,
    .content-drawer-card input:focus,
    .content-drawer-card textarea:focus {
        border-color: #237c4d;
        box-shadow: 0 0 0 3px rgba(35, 124, 77, .12);
    }

    .content-drawer-card textarea {
        min-height: 76px !important;
        resize: vertical;
        line-height: 1.55;
    }

    /* FIELD DINAMIS & DRAG-AND-DROP REORDER DI MODE CRUD */
    .dynamic-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin: 16px 0 6px;
    }

    .dynamic-section-header label {
        margin: 0 !important;
    }

    .drag-hint-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10.5px;
        font-weight: 700;
        color: #1f7a49;
        background: #eef8f2;
        padding: 3px 9px;
        border-radius: 999px;
    }

    .dynamic-section-sub {
        font-size: 11px;
        color: #64786c;
        margin: 0 0 10px;
        line-height: 1.45;
    }

    .repeater-list {
        display: flex;
        flex-direction: column;
        gap: 11px;
        min-width: 0;
    }

    .repeater-item,
    .contact-field-box,
    .contact-other-row {
        transition: border-color .2s ease, background .2s ease, opacity .18s ease, transform .18s ease;
        min-width: 0;
    }

    .repeater-item {
        padding: 13px;
        border-radius: 13px;
        background: #f7fbf8;
        border: 1px solid #dbe7df;
    }

    .repeater-item:focus-within {
        border-color: #237c4d;
        background: #ffffff;
    }

    .repeater-item.is-dragging,
    .contact-field-box.is-dragging,
    .contact-other-row.is-dragging {
        opacity: .52;
        border: 1.5px dashed #237c4d !important;
        background: #eaf6ef !important;
    }

    .repeater-item-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 9px;
    }

    .repeater-head-left {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
    }

    .drag-handle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 7px;
        color: #64786c;
        background: rgba(22, 54, 38, .06);
        cursor: grab;
        flex-shrink: 0;
        user-select: none;
        -webkit-user-select: none;
        touch-action: none;
        transition: background .15s ease, color .15s ease;
    }

    .drag-handle:hover {
        background: #dcfce7;
        color: #166534;
    }

    .drag-handle:active {
        cursor: grabbing;
    }

    .drag-handle svg {
        width: 14px;
        height: 14px;
        pointer-events: none;
    }

    .repeater-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 8px;
        background: #dcfce7;
        color: #166534;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .02em;
    }

    .repeater-remove-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 4px 9px;
        border-radius: 8px;
        border: 1px solid rgba(220, 38, 38, .22);
        background: #fee2e2;
        color: #b91c1c;
        font-size: 11px;
        font-weight: 700;
        flex-shrink: 0;
        cursor: pointer;
        box-shadow: none !important;
        transition: background .15s ease;
    }

    .repeater-remove-btn:hover {
        background: #fecaca;
        box-shadow: none !important;
    }

    .repeater-field-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .repeater-mini-label {
        display: block;
        margin: 0 0 4px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        color: #4c6456 !important;
    }

    .btn-add-field {
        width: 100%;
        margin-top: 10px;
        padding: 10px 14px;
        border-radius: 11px;
        border: 1.5px dashed #237c4d;
        background: #f2f9f5;
        color: #1f7a49;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        box-shadow: none !important;
        transition: background .18s ease, border-color .18s ease;
    }

    .btn-add-field:hover {
        background: #e4f4eb;
        border-color: #1a633c;
        box-shadow: none !important;
    }

    /* FIELD INFORMASI KONTAK DAN LAYANAN DENGAN IKON & DRAG HANDLE */
    .contact-fields-stack {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
    }

    .contact-field-box {
        padding: 11px 12px;
        border-radius: 12px;
        background: #f7fbf8;
        border: 1px solid #dbe7df;
    }

    .contact-field-box:focus-within {
        border-color: #237c4d;
        background: #ffffff;
    }

    .contact-field-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 6px;
    }

    .contact-field-label {
        display: flex !important;
        align-items: center;
        gap: 7px;
        margin: 0 !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        color: #163626 !important;
        min-width: 0;
    }

    .contact-icon-wrap {
        width: 24px;
        height: 24px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #dcfce7;
        color: #166534;
        flex-shrink: 0;
    }

    .contact-icon-wrap svg {
        width: 14px;
        height: 14px;
    }

    .contact-other-row {
        display: grid;
        grid-template-columns: auto 1fr 1.25fr auto;
        gap: 7px;
        align-items: center;
        padding: 10px;
        border-radius: 11px;
        background: #f7fbf8;
        border: 1px solid #dbe7df;
    }

    /* NOTES INFORMASI PUBLIKASI (KUNING PALET SIPADU) */
    .content-drawer-hint {
        margin-top: 14px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #fef3c7;
        border: 1px solid rgba(217, 119, 6, 0.24);
        font-size: 11.5px;
        line-height: 1.55;
        color: #854d0e;
        overflow-wrap: anywhere;
    }

    .content-drawer-hint strong {
        color: #713f12;
        font-weight: 800;
    }

    /* FOOTER POPUP */
    .sipadu-content-panel-footer {
        padding: 14px 22px 18px;
        border-top: 1px solid #ebf0ed;
        background: #ffffff;
        flex-shrink: 0;
        touch-action: none;
    }

    .content-footer-stack {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    .content-footer-stack .content-btn {
        width: 100%;
        min-height: 40px;
        border-radius: 11px;
        font-size: 12.5px;
        box-shadow: none !important;
    }

    /* ==========================================================================
       POPUP KONFIRMASI HAPUS DI TENGAH LAYAR
       ========================================================================== */
    .sipadu-delete-modal {
        position: fixed;
        inset: 0;
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(12, 28, 19, 0.36);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        touch-action: none;
        overscroll-behavior: none;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.28s ease, visibility 0.28s ease;
    }

    .sipadu-delete-modal.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .sipadu-delete-dialog {
        width: min(410px, 100%);
        max-height: calc(100dvh - 32px);
        overflow-y: auto;
        background: #ffffff;
        border-radius: 18px;
        padding: 24px 24px 20px;
        border: 1px solid #e2ebe5;
        box-shadow: 0 20px 54px rgba(22, 54, 38, .18);
        text-align: center;
        transform: translateY(8px) scale(0.97);
        opacity: 0;
        transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease;
    }

    .sipadu-delete-modal.is-open .sipadu-delete-dialog {
        transform: translateY(0) scale(1);
        opacity: 1;
    }

    .sipadu-delete-icon {
        width: 52px;
        height: 52px;
        margin: 0 auto 14px;
        border-radius: 16px;
        background: #fee2e2;
        color: #dc2626;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sipadu-delete-icon svg {
        width: 24px;
        height: 24px;
    }

    .sipadu-delete-dialog h3 {
        margin: 0 0 8px;
        font-size: 17px;
        font-weight: 800;
        color: #163626;
        letter-spacing: -.02em;
    }

    .sipadu-delete-dialog p {
        margin: 0 0 20px;
        font-size: 13px;
        line-height: 1.55;
        color: #4c6456;
        overflow-wrap: anywhere;
    }

    .sipadu-delete-dialog p strong {
        color: #163626;
    }

    .sipadu-delete-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .sipadu-delete-actions .content-btn {
        width: 100%;
        min-height: 40px;
        box-shadow: none !important;
    }

    /* ==========================================================================
       RESPONSIVE
       ========================================================================== */
    @media (max-width: 1120px) {
        .content-cards {
            grid-template-columns: 1fr !important;
        }
    }

    @media (max-width: 900px) {
        .sipadu-content-panel {
            top: 12px;
            right: 12px;
            bottom: 12px;
            width: min(460px, calc(100vw - 24px));
            max-height: calc(100dvh - 24px);
            border-radius: 18px;
        }
    }

    @media (max-width: 640px) {
        .content-heading {
            align-items: stretch !important;
            gap: 12px;
            margin-bottom: 16px;
        }

        .content-heading .content-btn-primary {
            width: 100%;
        }

        .content-page {
            padding: 0 0 28px !important;
        }

        .content-cards {
            gap: 10px !important;
            margin: 8px 0 18px;
        }

        .proto-card {
            padding: 15px 15px;
            border-radius: 13px;
        }

        .proto-card-top {
            align-items: center;
            gap: 10px;
            margin-bottom: 0;
        }

        .proto-card.is-mobile-open .proto-card-top {
            margin-bottom: 12px;
        }

        .proto-card-top-right {
            gap: 6px;
        }

        .mobile-card-toggle {
            display: inline-flex;
        }

        /* Animasi dropdown mulus tanpa lompat tinggi */
        .proto-card-collapsible {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            visibility: hidden;
            transition:
                grid-template-rows 0.34s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.24s ease,
                visibility 0s linear 0.34s;
        }

        .proto-card-collapsible-inner {
            overflow: hidden;
            min-height: 0;
        }

        .proto-card.is-mobile-open .proto-card-collapsible {
            grid-template-rows: 1fr;
            opacity: 1;
            visibility: visible;
            transition:
                grid-template-rows 0.34s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.26s ease 0.05s,
                visibility 0s linear 0s;
        }

        .proto-badge {
            padding: 4px 9px;
            font-size: 10px;
        }

        .proto-schedule-bar {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }

        .proto-meta-item span {
            white-space: normal;
            overflow: visible;
            text-overflow: clip;
        }

        .content-actions {
            width: 100%;
            justify-content: flex-end !important;
        }

        .content-actions .content-btn {
            flex: 1 1 0;
        }

        .content-view-contact-grid {
            grid-template-columns: 1fr;
        }

        .sipadu-content-panel {
            top: 10px;
            right: 10px;
            left: 10px;
            bottom: 10px;
            width: auto;
            max-width: calc(100vw - 20px);
            max-height: calc(100dvh - 20px);
            border-radius: 16px;
        }

        .sipadu-content-panel-header {
            padding: 16px 16px 12px;
        }

        .sipadu-content-panel-body {
            padding: 12px 16px 16px;
        }

        .content-drawer-card {
            padding: 14px;
            border-radius: 14px;
        }

        .sipadu-content-panel-footer {
            padding: 12px 16px 14px;
        }

        .contact-other-row {
            grid-template-columns: auto 1fr;
        }

        .contact-other-row .js-other-value {
            grid-column: 1 / -1;
        }

        .contact-other-row .repeater-remove-btn {
            grid-column: 1 / -1;
            width: 100%;
        }

        .sipadu-delete-actions {
            grid-template-columns: 1fr;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .proto-card,
        .proto-card-top,
        .proto-card-collapsible,
        .content-btn,
        .mobile-card-toggle,
        .mobile-card-toggle svg,
        .sipadu-content-overlay,
        .sipadu-content-panel,
        .sipadu-delete-modal,
        .sipadu-delete-dialog {
            transition: none !important;
            animation: none !important;
        }
    }
</style>

<div class="content-page">
    {{-- HEADER UTAMA HALAMAN --}}
    <div class="content-heading">
        <div>
            <h1>Konten Informasi</h1>
            <p>Kelola alur pengajuan, SOP, FAQ, dan Informasi Kontak dan Layanan pada landing page dan area peminjam.</p>
        </div>

        <button type="button" class="content-btn content-btn-primary" onclick="openAddContentForm(this)">
            <i data-lucide="plus"></i>
            Tambah Konten
        </button>
    </div>

    {{-- DAFTAR KARTU KONTEN --}}
    <div class="content-cards">
        @if($contents->count() > 0)
        @foreach($contents as $c)
        @php
        $keyLower = strtolower((string) $c->key);
        $keyLabel = match($keyLower) {
        'alur' => 'ALUR PENGAJUAN',
        'sop' => 'SOP',
        'faq' => 'FAQ',
        'contact' => 'INFORMASI KONTAK DAN LAYANAN',
        default => strtoupper($keyLower),
        };
        $badgeClass = match($keyLower) {
        'alur' => 'badge-alur',
        'sop' => 'badge-sop',
        'faq' => 'badge-faq',
        'contact' => 'badge-contact',
        default => 'badge-default',
        };

        $parsedBody = json_decode((string) $c->body, true);
        $isStructured = is_array($parsedBody) && isset($parsedBody['type']);
        $items = $isStructured && isset($parsedBody['items']) && is_array($parsedBody['items'])
        ? $parsedBody['items']
        : [];

        $contactCount = 0;
        if ($isStructured && $parsedBody['type'] === 'contact') {
        $defaultOrder = ['whatsapp', 'email', 'website', 'phone', 'instagram', 'address', 'hours'];
        foreach ($defaultOrder as $ck) {
        if (!empty($parsedBody[$ck])) {
        $contactCount++;
        }
        }
        if (!empty($parsedBody['others']) && is_array($parsedBody['others'])) {
        foreach ($parsedBody['others'] as $oc) {
        if (!empty($oc['value'])) {
        $contactCount++;
        }
        }
        }
        }

        $itemCountSummary = match(true) {
        $isStructured && $parsedBody['type'] === 'alur' => count($items) . ' Langkah',
        $isStructured && $parsedBody['type'] === 'sop' => count($items) . ' Ketentuan',
        $isStructured && $parsedBody['type'] === 'faq' => count($items) . ' Pertanyaan',
        $isStructured && $parsedBody['type'] === 'contact' => $contactCount . ' Kontak Aktif',
        default => 'Informasi Kontak',
        };

        $updatedText = !empty($c->updated_at)
        ? 'Terakhir Diperbarui ' . \Carbon\Carbon::parse($c->updated_at, 'Asia/Jakarta')->locale('id')->translatedFormat('d F Y')
        : 'Tampil di Landing & Peminjam';
        @endphp

        <article class="proto-card" id="contentCard-{{ $c->id }}">
            <div class="proto-card-main">
                {{-- BAGIAN ATAS KARTU: JUDUL, SUB-INFO BERIKON, PILL BADGE & DROPDOWN HP --}}
                <div class="proto-card-top">
                    <div class="proto-card-heading">
                        <h3 class="proto-card-title">{{ $c->title }}</h3>
                        <p class="proto-card-sub">
                            <span class="proto-sub-item">
                                <i data-lucide="layers"></i>
                                <span class="count-highlight">{{ $itemCountSummary }}</span>
                            </span>
                        </p>
                    </div>

                    <div class="proto-card-top-right">
                        <span class="proto-badge {{ $badgeClass }}">{{ $keyLabel }}</span>
                        <button
                            type="button"
                            class="mobile-card-toggle"
                            aria-expanded="false"
                            aria-label="Buka atau tutup detail {{ $c->title }}"
                            onclick="toggleMobileContentCard(this)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- ISI UTAMA KONTEN (BENTUK TETAP SAMA SAAT DIBUKA) --}}
                <div class="proto-card-collapsible">
                    <div class="proto-card-collapsible-inner">
                        @if($isStructured && $parsedBody['type'] === 'alur' && count($items) > 0)
                        <div class="content-view-steps">
                            @foreach($items as $idx => $step)
                            <div class="content-view-step-item">
                                <span class="content-view-step-num">{{ $idx + 1 }}</span>
                                <div class="content-view-step-content">
                                    @if(!empty($step['title']))
                                    <span class="content-view-step-title">{{ $step['title'] }}</span>
                                    @endif
                                    <span class="content-view-step-desc">{{ $step['description'] ?? '' }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        @elseif($isStructured && $parsedBody['type'] === 'sop' && count($items) > 0)
                        <div class="content-view-steps">
                            @foreach($items as $idx => $rule)
                            <div class="content-view-step-item">
                                <span class="content-view-step-num">{{ $idx + 1 }}</span>
                                <div class="content-view-step-content">
                                    @if(!empty($rule['title']))
                                    <span class="content-view-step-title">{{ $rule['title'] }}</span>
                                    @endif
                                    <span class="content-view-step-desc">{{ $rule['description'] ?? '' }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        @elseif($isStructured && $parsedBody['type'] === 'faq' && count($items) > 0)
                        <div class="content-view-faq-list">
                            @foreach($items as $idx => $faq)
                            <div class="content-view-faq-item">
                                <div class="content-view-faq-q">
                                    <span class="content-view-faq-q-tag">Q{{ $idx + 1 }}</span>
                                    <span>{{ $faq['question'] ?? '' }}</span>
                                </div>
                                @if(!empty($faq['answer']))
                                <div class="content-view-faq-a">
                                    <span class="content-view-faq-a-tag">A{{ $idx + 1 }}</span>
                                    <span class="content-view-faq-a-text">{{ $faq['answer'] }}</span>
                                </div>
                                @endif
                            </div>
                            @endforeach
                        </div>

                        @elseif($isStructured && $parsedBody['type'] === 'contact')
                        @php
                        $defaultOrder = ['whatsapp', 'email', 'website', 'phone', 'instagram', 'address', 'hours'];
                        $savedOrder = isset($parsedBody['order']) && is_array($parsedBody['order']) ? $parsedBody['order'] : [];
                        $orderedKeys = array_values(array_unique(array_merge($savedOrder, $defaultOrder)));
                        @endphp
                        <div class="content-view-contact-grid">
                            @foreach($orderedKeys as $cKey)
                            @if(!empty($parsedBody[$cKey]))
                            <div class="content-view-contact-item">
                                <span class="content-view-contact-icon">
                                    @if($cKey === 'whatsapp')
                                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.82 14.01c-.24.68-1.41 1.3-1.95 1.38-.5.07-1.14.1-1.84-.12-.43-.14-.98-.32-1.68-.62-2.96-1.28-4.89-4.26-5.04-4.46-.15-.2-1.2-1.6-1.2-3.05 0-1.45.76-2.16 1.03-2.46.27-.3.59-.37.79-.37.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.59.83 2.03.9 2.18.07.15.12.32.02.52-.1.2-.15.32-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.76 1.25 1.63 2.03 1.12 1 2.06 1.31 2.36 1.46.3.15.47.12.64-.07.17-.2.74-.86.94-1.16.2-.3.39-.25.66-.15.27.1 1.72.81 2.02.96.3.15.49.22.56.34.07.12.07.71-.17 1.39z" />
                                    </svg>
                                    @elseif($cKey === 'email')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="20" height="16" x="2" y="4" rx="2" />
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                    </svg>
                                    @elseif($cKey === 'website')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10" />
                                        <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                                        <path d="M2 12h20" />
                                    </svg>
                                    @elseif($cKey === 'phone')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                    </svg>
                                    @elseif($cKey === 'instagram')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                        <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
                                    </svg>
                                    @elseif($cKey === 'address')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                        <circle cx="12" cy="10" r="3" />
                                    </svg>
                                    @else
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10" />
                                        <polyline points="12 6 12 12 16 14" />
                                    </svg>
                                    @endif
                                </span>
                                <div class="content-view-contact-meta">
                                    <small>{{ match($cKey) { 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'website' => 'Website', 'phone' => 'Telepon', 'instagram' => 'Instagram', 'address' => 'Lokasi', 'hours' => 'Jam Layanan', default => ucfirst($cKey) } }}</small>
                                    <span>{{ $parsedBody[$cKey] }}</span>
                                </div>
                            </div>
                            @endif
                            @endforeach

                            @if(!empty($parsedBody['others']) && is_array($parsedBody['others']))
                            @foreach($parsedBody['others'] as $otherContact)
                            @if(!empty($otherContact['value']))
                            <div class="content-view-contact-item">
                                <span class="content-view-contact-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
                                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
                                    </svg>
                                </span>
                                <div class="content-view-contact-meta">
                                    <small>{{ !empty($otherContact['label']) ? $otherContact['label'] : 'Kontak Lainnya' }}</small>
                                    <span>{{ $otherContact['value'] }}</span>
                                </div>
                            </div>
                            @endif
                            @endforeach
                            @endif
                        </div>
                        @else
                        <p class="content-plain-text">{{ \Illuminate\Support\Str::limit($c->body, 220) }}</p>
                        @endif

                        {{-- BAR BAWAH KARTU --}}
                        <div class="proto-schedule-bar">
                            <div class="proto-meta-item">
                                <i data-lucide="calendar"></i>
                                <span>{{ $updatedText }}</span>
                            </div>

                            <div class="content-actions">
                                <button
                                    type="button"
                                    class="content-btn content-btn-edit"
                                    data-card-id="contentCard-{{ $c->id }}"
                                    data-key="{{ $c->key }}"
                                    data-title="{{ $c->title }}"
                                    data-body-encoded="{{ base64_encode((string) $c->body) }}"
                                    onclick="fillContentForm(this)">
                                    Edit
                                </button>

                                <form method="POST" action="{{ route('admin.contents.delete', $c) }}" id="deleteContentForm-{{ $c->id }}" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        class="content-btn content-btn-delete"
                                        data-form-id="deleteContentForm-{{ $c->id }}"
                                        data-title="{{ $c->title }}"
                                        data-key-label="{{ $keyLabel }}"
                                        onclick="openDeleteContentModal(this)">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </article>
        @endforeach
        @else
        <div class="dash-empty-state">
            <h3>Belum Ada Konten Informasi</h3>
            <p>Silakan klik tombol Tambah Konten untuk menambahkan data.</p>
        </div>
        @endif
    </div>
</div>

{{-- OVERLAY BLUR & POPUP DRAWER SAMPING KANAN --}}
<div class="sipadu-content-overlay {{ $errors->any() ? 'is-open' : '' }}" id="contentOverlay" onclick="closeContentForm()"></div>

<aside
    class="sipadu-content-panel {{ $errors->any() ? 'is-open' : '' }}"
    id="contentFormPanel"
    tabindex="-1"
    data-has-errors="{{ $errors->any() ? '1' : '0' }}"
    data-old-body="{{ base64_encode((string) old('body', '')) }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="contentFormHeading">
    <header class="sipadu-content-panel-header">
        <div>
            <h2 id="contentFormHeading">Tambah Konten Baru</h2>
            <p id="contentFormSubtitle">Atur informasi yang ditampilkan pada halaman utama dan peminjam.</p>
        </div>
        <button type="button" class="sipadu-content-panel-close" onclick="closeContentForm()" aria-label="Tutup">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6 6 18" />
                <path d="m6 6 12 12" />
            </svg>
        </button>
    </header>

    <form id="contentForm" method="POST" action="{{ route('admin.contents.save') }}" style="display:flex; flex-direction:column; flex:1; min-height:0;">
        @csrf
        <input type="hidden" id="contentBody" name="body" value="{{ old('body') }}">

        <div class="sipadu-content-panel-body">
            <div class="content-drawer-card">
                <div class="content-drawer-card-top">
                    <span class="content-drawer-code" id="contentDrawerModeLabel">FORMULIR KONTEN - BARU</span>
                    <span class="proto-badge badge-alur" id="contentDrawerKeyBadge">ALUR</span>
                </div>

                <label for="contentKey">Jenis Konten <span class="req">*</span></label>
                <select id="contentKey" name="key" required onchange="handleContentTypeChange()">
                    <option value="alur" @selected(old('key', 'alur' )==='alur' )>Alur Pengajuan</option>
                    <option value="sop" @selected(old('key', 'alur' )==='sop' )>SOP</option>
                    <option value="faq" @selected(old('key', 'alur' )==='faq' )>FAQ</option>
                    <option value="contact" @selected(old('key', 'alur' )==='contact' )>Informasi Kontak dan Layanan</option>
                </select>

                <label for="contentTitle">Judul <span class="req">*</span></label>
                <input id="contentTitle" name="title" value="{{ old('title') }}" required placeholder="Masukkan judul konten informasi">

                {{-- 1. FIELD DINAMIS ALUR PENGAJUAN --}}
                <div id="builder-alur" class="content-type-builder">
                    <div class="dynamic-section-header">
                        <label>Tahapan Alur Pengajuan <span class="req">*</span></label>
                        <span class="drag-hint-pill">Tarik untuk ubah urutan</span>
                    </div>
                    <p class="dynamic-section-sub">Setiap kotak mewakili 1 tahap (Step 1, Step 2, dst.). Tarik ikon pegangan di kiri atas kotak untuk menukar urutan.</p>
                    <div id="alurItemsContainer" class="repeater-list js-sortable-list" data-sort-type="alur"></div>
                    <button type="button" class="btn-add-field" onclick="addAlurField()">
                        + Tambah Langkah Alur
                    </button>
                </div>

                {{-- 2. FIELD DINAMIS SOP --}}
                <div id="builder-sop" class="content-type-builder" style="display:none;">
                    <div class="dynamic-section-header">
                        <label>Poin Ketentuan SOP <span class="req">*</span></label>
                        <span class="drag-hint-pill">Tarik untuk ubah urutan</span>
                    </div>
                    <p class="dynamic-section-sub">Pisahkan setiap peraturan SOP ke dalam poin terpisah. Tarik kotak untuk menukar urutan ketentuan.</p>
                    <div id="sopItemsContainer" class="repeater-list js-sortable-list" data-sort-type="sop"></div>
                    <button type="button" class="btn-add-field" onclick="addSopField()">
                        + Tambah Poin SOP
                    </button>
                </div>

                {{-- 3. FIELD DINAMIS FAQ --}}
                <div id="builder-faq" class="content-type-builder" style="display:none;">
                    <div class="dynamic-section-header">
                        <label>Daftar Pertanyaan & Jawaban (FAQ) <span class="req">*</span></label>
                        <span class="drag-hint-pill">Tarik untuk ubah urutan</span>
                    </div>
                    <p class="dynamic-section-sub">Isi kolom pertanyaan dan jawaban untuk setiap FAQ. Tarik kotak untuk menukar urutan pertanyaan.</p>
                    <div id="faqItemsContainer" class="repeater-list js-sortable-list" data-sort-type="faq"></div>
                    <button type="button" class="btn-add-field" onclick="addFaqField()">
                        + Tambah FAQ
                    </button>
                </div>

                {{-- 4. FIELD INFORMASI KONTAK DAN LAYANAN --}}
                <div id="builder-contact" class="content-type-builder" style="display:none;">
                    <div class="dynamic-section-header">
                        <label>Saluran Kontak & Informasi Layanan <span class="req">*</span></label>
                        <span class="drag-hint-pill">Tarik untuk ubah urutan</span>
                    </div>
                    <p class="dynamic-section-sub">Isi saluran kontak yang tersedia (minimal satu kolom terisi). Anda juga dapat menarik kotak kontak untuk mengubah urutan tampilannya.</p>

                    <div id="contactChannelsContainer" class="contact-fields-stack js-sortable-list" data-sort-type="contact">
                        <div class="contact-field-box js-sortable-item" data-contact-key="whatsapp">
                            <div class="contact-field-top">
                                <label class="contact-field-label" for="contactWhatsapp">
                                    <span class="contact-icon-wrap">
                                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.82 14.01c-.24.68-1.41 1.3-1.95 1.38-.5.07-1.14.1-1.84-.12-.43-.14-.98-.32-1.68-.62-2.96-1.28-4.89-4.26-5.04-4.46-.15-.2-1.2-1.6-1.2-3.05 0-1.45.76-2.16 1.03-2.46.27-.3.59-.37.79-.37.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.59.83 2.03.9 2.18.07.15.12.32.02.52-.1.2-.15.32-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.76 1.25 1.63 2.03 1.12 1 2.06 1.31 2.36 1.46.3.15.47.12.64-.07.17-.2.74-.86.94-1.16.2-.3.39-.25.66-.15.27.1 1.72.81 2.02.96.3.15.49.22.56.34.07.12.07.71-.17 1.39z" />
                                        </svg>
                                    </span>
                                    WhatsApp
                                </label>
                                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="5" r="1" />
                                        <circle cx="9" cy="12" r="1" />
                                        <circle cx="9" cy="19" r="1" />
                                        <circle cx="15" cy="5" r="1" />
                                        <circle cx="15" cy="12" r="1" />
                                        <circle cx="15" cy="19" r="1" />
                                    </svg>
                                </span>
                            </div>
                            <input type="text" id="contactWhatsapp" placeholder="Contoh: 081234567890">
                        </div>

                        <div class="contact-field-box js-sortable-item" data-contact-key="email">
                            <div class="contact-field-top">
                                <label class="contact-field-label" for="contactEmail">
                                    <span class="contact-icon-wrap">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="20" height="16" x="2" y="4" rx="2" />
                                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                        </svg>
                                    </span>
                                    Email
                                </label>
                                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="5" r="1" />
                                        <circle cx="9" cy="12" r="1" />
                                        <circle cx="9" cy="19" r="1" />
                                        <circle cx="15" cy="5" r="1" />
                                        <circle cx="15" cy="12" r="1" />
                                        <circle cx="15" cy="19" r="1" />
                                    </svg>
                                </span>
                            </div>
                            <input type="email" id="contactEmail" placeholder="Contoh: auditorium@upnvj.ac.id">
                        </div>

                        <div class="contact-field-box js-sortable-item" data-contact-key="website">
                            <div class="contact-field-top">
                                <label class="contact-field-label" for="contactWebsite">
                                    <span class="contact-icon-wrap">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10" />
                                            <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                                            <path d="M2 12h20" />
                                        </svg>
                                    </span>
                                    Website
                                </label>
                                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="5" r="1" />
                                        <circle cx="9" cy="12" r="1" />
                                        <circle cx="9" cy="19" r="1" />
                                        <circle cx="15" cy="5" r="1" />
                                        <circle cx="15" cy="12" r="1" />
                                        <circle cx="15" cy="19" r="1" />
                                    </svg>
                                </span>
                            </div>
                            <input type="text" id="contactWebsite" placeholder="Contoh: https://upnvj.ac.id">
                        </div>

                        <div class="contact-field-box js-sortable-item" data-contact-key="phone">
                            <div class="contact-field-top">
                                <label class="contact-field-label" for="contactPhone">
                                    <span class="contact-icon-wrap">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                        </svg>
                                    </span>
                                    Telepon Kantor
                                </label>
                                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="5" r="1" />
                                        <circle cx="9" cy="12" r="1" />
                                        <circle cx="9" cy="19" r="1" />
                                        <circle cx="15" cy="5" r="1" />
                                        <circle cx="15" cy="12" r="1" />
                                        <circle cx="15" cy="19" r="1" />
                                    </svg>
                                </span>
                            </div>
                            <input type="text" id="contactPhone" placeholder="Contoh: (021) 7656971">
                        </div>

                        <div class="contact-field-box js-sortable-item" data-contact-key="instagram">
                            <div class="contact-field-top">
                                <label class="contact-field-label" for="contactInstagram">
                                    <span class="contact-icon-wrap">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                            <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
                                        </svg>
                                    </span>
                                    Instagram
                                </label>
                                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="5" r="1" />
                                        <circle cx="9" cy="12" r="1" />
                                        <circle cx="9" cy="19" r="1" />
                                        <circle cx="15" cy="5" r="1" />
                                        <circle cx="15" cy="12" r="1" />
                                        <circle cx="15" cy="19" r="1" />
                                    </svg>
                                </span>
                            </div>
                            <input type="text" id="contactInstagram" placeholder="Contoh: @upnvj_official">
                        </div>

                        <div class="contact-field-box js-sortable-item" data-contact-key="address">
                            <div class="contact-field-top">
                                <label class="contact-field-label" for="contactAddress">
                                    <span class="contact-icon-wrap">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                            <circle cx="12" cy="10" r="3" />
                                        </svg>
                                    </span>
                                    Lokasi Ruang / Gedung
                                </label>
                                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="5" r="1" />
                                        <circle cx="9" cy="12" r="1" />
                                        <circle cx="9" cy="19" r="1" />
                                        <circle cx="15" cy="5" r="1" />
                                        <circle cx="15" cy="12" r="1" />
                                        <circle cx="15" cy="19" r="1" />
                                    </svg>
                                </span>
                            </div>
                            <input type="text" id="contactAddress" placeholder="Contoh: Gedung Rektorat Lt. 1, UPN Veteran Jakarta">
                        </div>

                        <div class="contact-field-box js-sortable-item" data-contact-key="hours">
                            <div class="contact-field-top">
                                <label class="contact-field-label" for="contactHours">
                                    <span class="contact-icon-wrap">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10" />
                                            <polyline points="12 6 12 12 16 14" />
                                        </svg>
                                    </span>
                                    Jam Layanan
                                </label>
                                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="5" r="1" />
                                        <circle cx="9" cy="12" r="1" />
                                        <circle cx="9" cy="19" r="1" />
                                        <circle cx="15" cy="5" r="1" />
                                        <circle cx="15" cy="12" r="1" />
                                        <circle cx="15" cy="19" r="1" />
                                    </svg>
                                </span>
                            </div>
                            <input type="text" id="contactHours" placeholder="Contoh: Senin - Jumat, 08.00 - 16.00 WIB">
                        </div>
                    </div>

                    <div class="dynamic-section-header" style="margin-top:16px;">
                        <label>Kontak / Tautan Tambahan (Opsional)</label>
                    </div>
                    <div id="contactOthersContainer" class="repeater-list js-sortable-list" data-sort-type="contact-others"></div>
                    <button type="button" class="btn-add-field" onclick="addOtherContactField()">
                        + Tambah Kontak Lainnya
                    </button>
                </div>

                <div class="content-drawer-hint">
                    <strong>Informasi Publikasi:</strong> Perubahan konten akan langsung diperbarui dan tampil pada landing page serta portal peminjam SIPADU.
                </div>
            </div>
        </div>

        <div class="sipadu-content-panel-footer">
            <div class="content-footer-stack">
                <button class="content-btn content-btn-primary" type="submit" id="contentSubmitBtn">
                    Simpan Konten
                </button>
                <button class="content-btn content-btn-secondary" type="button" onclick="closeContentForm()">
                    Batal
                </button>
            </div>
        </div>
    </form>
</aside>

{{-- POPUP KONFIRMASI HAPUS KONTEN DI TENGAH LAYAR --}}
<div id="deleteContentModal" class="sipadu-delete-modal" role="dialog" aria-modal="true" aria-labelledby="deleteContentModalTitle" aria-hidden="true">
    <div class="sipadu-delete-dialog">
        <div class="sipadu-delete-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 6h18" />
                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                <line x1="10" x2="10" y1="11" y2="17" />
                <line x1="14" x2="14" y1="11" y2="17" />
            </svg>
        </div>
        <h3 id="deleteContentModalTitle">Hapus Konten Informasi?</h3>
        <p id="deleteContentModalText">Apakah Anda yakin ingin menghapus konten ini? Tindakan ini tidak dapat dibatalkan.</p>
        <div class="sipadu-delete-actions">
            <button type="button" class="content-btn content-btn-secondary" onclick="closeDeleteContentModal()">
                Batal
            </button>
            <button type="button" class="content-btn content-btn-danger-solid" id="confirmDeleteContentBtn">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

<script>
    const TITLE_PLACEHOLDERS = {
        alur: 'Contoh: Alur Peminjaman Auditorium UPNVJ',
        sop: 'Contoh: Standar Operasional Prosedur (SOP) Peminjaman',
        faq: 'Contoh: Pertanyaan yang Sering Diajukan (FAQ)',
        contact: 'Contoh: Hubungi Admin Layanan Auditorium'
    };

    const DRAG_HANDLE_SVG = `
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/>
        <circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/>
    </svg>
`;

    const DEFAULT_CONTACT_KEYS = ['whatsapp', 'email', 'website', 'phone', 'instagram', 'address', 'hours'];
    let pendingDeleteFormId = null;

    function toggleMobileContentCard(btn) {
        const card = btn ? btn.closest('.proto-card') : null;
        if (!card) return;
        const isOpen = card.classList.toggle('is-mobile-open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function clearSelectedContentCards() {
        document.querySelectorAll('.proto-card').forEach(card => {
            card.classList.remove('is-active');
        });
    }

    function syncContentKeyBadge() {
        const keySelect = document.getElementById('contentKey');
        const badge = document.getElementById('contentDrawerKeyBadge');
        const val = (keySelect?.value || 'alur').toLowerCase();
        const labelMap = {
            alur: 'ALUR',
            sop: 'SOP',
            faq: 'FAQ',
            contact: 'CONTACT'
        };
        const classMap = {
            alur: 'badge-alur',
            sop: 'badge-sop',
            faq: 'badge-faq',
            contact: 'badge-contact'
        };
        if (badge) {
            badge.textContent = labelMap[val] || val.toUpperCase();
            badge.className = 'proto-badge ' + (classMap[val] || 'badge-default');
        }
    }

    function handleContentTypeChange() {
        const keyVal = (document.getElementById('contentKey')?.value || 'alur').toLowerCase();
        syncContentKeyBadge();

        document.querySelectorAll('.content-type-builder').forEach(section => {
            section.style.display = 'none';
        });

        const activeBuilder = document.getElementById('builder-' + keyVal);
        if (activeBuilder) {
            activeBuilder.style.display = 'block';
        }

        const titleInput = document.getElementById('contentTitle');
        if (titleInput) {
            titleInput.placeholder = TITLE_PLACEHOLDERS[keyVal] || 'Masukkan judul konten informasi';
        }

        if (keyVal === 'alur' && document.querySelectorAll('#alurItemsContainer .repeater-item').length === 0) {
            addAlurField();
        } else if (keyVal === 'sop' && document.querySelectorAll('#sopItemsContainer .repeater-item').length === 0) {
            addSopField();
        } else if (keyVal === 'faq' && document.querySelectorAll('#faqItemsContainer .repeater-item').length === 0) {
            addFaqField();
        }
    }

    function renumberRepeater(containerId, labelPrefix) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const items = container.querySelectorAll('.repeater-item');
        items.forEach((item, index) => {
            const badge = item.querySelector('.repeater-badge');
            if (badge) {
                badge.textContent = labelPrefix + ' ' + (index + 1);
            }
            const removeBtn = item.querySelector('.repeater-remove-btn');
            if (removeBtn) {
                removeBtn.style.display = items.length > 1 ? 'inline-flex' : 'none';
            }
        });
    }

    function createRepeaterItem({
        badgeLabel,
        removeHandler,
        titleLabel,
        titleClass,
        titlePlaceholder,
        descLabel,
        descClass,
        descPlaceholder,
        descRows,
        data = {}
    }) {
        const item = document.createElement('div');
        item.className = 'repeater-item js-sortable-item';
        item.innerHTML = `
        <div class="repeater-item-head">
            <div class="repeater-head-left">
                <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">${DRAG_HANDLE_SVG}</span>
                <span class="repeater-badge">${badgeLabel}</span>
            </div>
            <button type="button" class="repeater-remove-btn" onclick="${removeHandler}">Hapus</button>
        </div>
        <div class="repeater-field-group">
            <div>
                <label class="repeater-mini-label">${titleLabel}</label>
                <input type="text" class="${titleClass}" placeholder="${titlePlaceholder}">
            </div>
            <div>
                <label class="repeater-mini-label">${descLabel} <span class="req">*</span></label>
                <textarea class="${descClass}" rows="${descRows}" placeholder="${descPlaceholder}"></textarea>
            </div>
        </div>
    `;
        const titleEl = item.querySelector('.' + titleClass);
        const descEl = item.querySelector('.' + descClass);
        if (titleEl) titleEl.value = data.title || data.question || '';
        if (descEl) descEl.value = data.description || data.answer || '';
        return item;
    }

    function addAlurField(data = {}) {
        const container = document.getElementById('alurItemsContainer');
        if (!container) return;

        const item = createRepeaterItem({
            badgeLabel: 'Alur 1',
            removeHandler: "removeRepeaterItem(this, 'alurItemsContainer', 'Alur')",
            titleLabel: 'Judul Langkah (Opsional)',
            titleClass: 'js-alur-title',
            titlePlaceholder: 'Contoh: Login & Pilih Jadwal Auditorium',
            descLabel: 'Keterangan Langkah',
            descClass: 'js-alur-desc',
            descPlaceholder: 'Tuliskan penjelasan langkah pengajuan...',
            descRows: 2,
            data
        });
        container.appendChild(item);
        renumberRepeater('alurItemsContainer', 'Alur');
    }

    function addSopField(data = {}) {
        const container = document.getElementById('sopItemsContainer');
        if (!container) return;

        const item = createRepeaterItem({
            badgeLabel: 'Poin SOP 1',
            removeHandler: "removeRepeaterItem(this, 'sopItemsContainer', 'Poin SOP')",
            titleLabel: 'Judul Ketentuan (Opsional)',
            titleClass: 'js-sop-title',
            titlePlaceholder: 'Contoh: Ketentuan Waktu & Perizinan',
            descLabel: 'Isi Ketentuan SOP',
            descClass: 'js-sop-desc',
            descPlaceholder: 'Tuliskan isi peraturan atau standar operasional...',
            descRows: 2,
            data
        });
        container.appendChild(item);
        renumberRepeater('sopItemsContainer', 'Poin SOP');
    }

    function addFaqField(data = {}) {
        const container = document.getElementById('faqItemsContainer');
        if (!container) return;

        const item = createRepeaterItem({
            badgeLabel: 'FAQ 1',
            removeHandler: "removeRepeaterItem(this, 'faqItemsContainer', 'FAQ')",
            titleLabel: 'Pertanyaan',
            titleClass: 'js-faq-question',
            titlePlaceholder: 'Contoh: Kapan maksimal pengajuan peminjaman auditorium?',
            descLabel: 'Jawaban',
            descClass: 'js-faq-answer',
            descPlaceholder: 'Tuliskan jawaban dari pertanyaan di atas...',
            descRows: 3,
            data
        });
        container.appendChild(item);
        renumberRepeater('faqItemsContainer', 'FAQ');
    }

    function addOtherContactField(data = {}) {
        const container = document.getElementById('contactOthersContainer');
        if (!container) return;

        const row = document.createElement('div');
        row.className = 'contact-other-row js-sortable-item';
        row.innerHTML = `
        <span class="drag-handle js-drag-handle" title="Tarik untuk mengubah urutan">${DRAG_HANDLE_SVG}</span>
        <input type="text" class="js-other-label" placeholder="Label (mis: Telegram)">
        <input type="text" class="js-other-value" placeholder="Nomor / Username / Link">
        <button type="button" class="repeater-remove-btn" onclick="this.parentElement.remove()">Hapus</button>
    `;
        row.querySelector('.js-other-label').value = data.label || '';
        row.querySelector('.js-other-value').value = data.value || '';
        container.appendChild(row);
    }

    function removeRepeaterItem(btn, containerId, labelPrefix) {
        const item = btn.closest('.repeater-item');
        if (item) {
            item.remove();
            renumberRepeater(containerId, labelPrefix);
        }
    }

    function reorderContactChannelBoxes(orderKeys) {
        const container = document.getElementById('contactChannelsContainer');
        if (!container) return;
        const keys = Array.isArray(orderKeys) && orderKeys.length > 0 ? orderKeys : DEFAULT_CONTACT_KEYS;
        const fullOrder = [...new Set([...keys, ...DEFAULT_CONTACT_KEYS])];

        fullOrder.forEach(key => {
            const box = container.querySelector(`[data-contact-key="${key}"]`);
            if (box) {
                container.appendChild(box);
            }
        });
    }

    function resetAllBuilders() {
        document.getElementById('alurItemsContainer').innerHTML = '';
        document.getElementById('sopItemsContainer').innerHTML = '';
        document.getElementById('faqItemsContainer').innerHTML = '';
        document.getElementById('contactOthersContainer').innerHTML = '';

        reorderContactChannelBoxes(DEFAULT_CONTACT_KEYS);
        document.getElementById('contactWhatsapp').value = '';
        document.getElementById('contactEmail').value = '';
        document.getElementById('contactWebsite').value = '';
        document.getElementById('contactPhone').value = '';
        document.getElementById('contactInstagram').value = '';
        document.getElementById('contactAddress').value = '';
        document.getElementById('contactHours').value = '';
    }

    function populateBuildersFromBody(keyVal, rawBody) {
        resetAllBuilders();
        let parsed = null;
        if (rawBody && rawBody.trim().startsWith('{')) {
            try {
                parsed = JSON.parse(rawBody);
            } catch (e) {
                parsed = null;
            }
        }

        if (keyVal === 'alur') {
            if (parsed && Array.isArray(parsed.items) && parsed.items.length > 0) {
                parsed.items.forEach(item => addAlurField(item));
            } else if (rawBody && rawBody.trim() !== '') {
                const lines = rawBody.split(/\r?\n/).map(l => l.replace(/^\d+[\.\)]\s*/, '').trim()).filter(Boolean);
                (lines.length ? lines : [rawBody.trim()]).forEach(line => addAlurField({
                    description: line
                }));
            } else {
                addAlurField();
            }
        } else if (keyVal === 'sop') {
            if (parsed && Array.isArray(parsed.items) && parsed.items.length > 0) {
                parsed.items.forEach(item => addSopField(item));
            } else if (rawBody && rawBody.trim() !== '') {
                const lines = rawBody.split(/\r?\n/).map(l => l.replace(/^(\d+[\.\)]|-)\s*/, '').trim()).filter(Boolean);
                (lines.length ? lines : [rawBody.trim()]).forEach(line => addSopField({
                    description: line
                }));
            } else {
                addSopField();
            }
        } else if (keyVal === 'faq') {
            if (parsed && Array.isArray(parsed.items) && parsed.items.length > 0) {
                parsed.items.forEach(item => addFaqField(item));
            } else if (rawBody && rawBody.trim() !== '') {
                addFaqField({
                    question: '',
                    answer: rawBody.trim()
                });
            } else {
                addFaqField();
            }
        } else if (keyVal === 'contact') {
            if (parsed && parsed.type === 'contact') {
                if (Array.isArray(parsed.order)) {
                    reorderContactChannelBoxes(parsed.order);
                }
                document.getElementById('contactWhatsapp').value = parsed.whatsapp || '';
                document.getElementById('contactEmail').value = parsed.email || '';
                document.getElementById('contactWebsite').value = parsed.website || '';
                document.getElementById('contactPhone').value = parsed.phone || '';
                document.getElementById('contactInstagram').value = parsed.instagram || '';
                document.getElementById('contactAddress').value = parsed.address || '';
                document.getElementById('contactHours').value = parsed.hours || '';
                if (Array.isArray(parsed.others)) {
                    parsed.others.forEach(o => addOtherContactField(o));
                }
            } else if (rawBody && rawBody.trim() !== '') {
                addOtherContactField({
                    label: 'Info Kontak',
                    value: rawBody.trim()
                });
            }
        }
    }

    function serializeActiveBuilder() {
        const keyVal = (document.getElementById('contentKey')?.value || 'alur').toLowerCase();
        const hiddenBody = document.getElementById('contentBody');

        if (keyVal === 'alur' || keyVal === 'sop') {
            const isAlur = keyVal === 'alur';
            const containerSelector = isAlur ? '#alurItemsContainer .repeater-item' : '#sopItemsContainer .repeater-item';
            const titleSelector = isAlur ? '.js-alur-title' : '.js-sop-title';
            const descSelector = isAlur ? '.js-alur-desc' : '.js-sop-desc';
            const emptyAlert = isAlur ?
                'Mohon isi keterangan pada setiap langkah alur pengajuan.' :
                'Mohon isi ketentuan pada setiap poin SOP.';
            const minAlert = isAlur ?
                'Minimal harus ada 1 langkah alur pengajuan.' :
                'Minimal harus ada 1 poin ketentuan SOP.';

            const items = [];
            const rows = document.querySelectorAll(containerSelector);
            for (const row of rows) {
                const title = row.querySelector(titleSelector)?.value.trim() || '';
                const description = row.querySelector(descSelector)?.value.trim() || '';
                if (!description) {
                    alert(emptyAlert);
                    row.querySelector(descSelector)?.focus();
                    return false;
                }
                items.push({
                    title,
                    description
                });
            }
            if (items.length === 0) {
                alert(minAlert);
                return false;
            }
            hiddenBody.value = JSON.stringify({
                type: keyVal,
                items
            });
            return true;
        }

        if (keyVal === 'faq') {
            const items = [];
            const rows = document.querySelectorAll('#faqItemsContainer .repeater-item');
            for (const row of rows) {
                const question = row.querySelector('.js-faq-question')?.value.trim() || '';
                const answer = row.querySelector('.js-faq-answer')?.value.trim() || '';
                if (!question || !answer) {
                    alert('Mohon lengkapi kolom pertanyaan dan jawaban pada setiap item FAQ.');
                    (!question ? row.querySelector('.js-faq-question') : row.querySelector('.js-faq-answer'))?.focus();
                    return false;
                }
                items.push({
                    question,
                    answer
                });
            }
            if (items.length === 0) {
                alert('Minimal harus ada 1 pertanyaan dan jawaban FAQ.');
                return false;
            }
            hiddenBody.value = JSON.stringify({
                type: 'faq',
                items
            });
            return true;
        }

        if (keyVal === 'contact') {
            const whatsapp = document.getElementById('contactWhatsapp')?.value.trim() || '';
            const email = document.getElementById('contactEmail')?.value.trim() || '';
            const website = document.getElementById('contactWebsite')?.value.trim() || '';
            const phone = document.getElementById('contactPhone')?.value.trim() || '';
            const instagram = document.getElementById('contactInstagram')?.value.trim() || '';
            const address = document.getElementById('contactAddress')?.value.trim() || '';
            const hours = document.getElementById('contactHours')?.value.trim() || '';

            const order = Array.from(document.querySelectorAll('#contactChannelsContainer [data-contact-key]'))
                .map(el => el.dataset.contactKey)
                .filter(Boolean);

            const others = [];
            document.querySelectorAll('#contactOthersContainer .contact-other-row').forEach(row => {
                const label = row.querySelector('.js-other-label')?.value.trim() || '';
                const value = row.querySelector('.js-other-value')?.value.trim() || '';
                if (label || value) {
                    others.push({
                        label,
                        value
                    });
                }
            });

            const hasAnyContact = Boolean(whatsapp || email || website || phone || instagram || address || hours || others.length > 0);
            if (!hasAnyContact) {
                alert('Mohon isi minimal satu informasi kontak (WhatsApp, Email, Website, dll).');
                document.getElementById('contactWhatsapp')?.focus();
                return false;
            }

            hiddenBody.value = JSON.stringify({
                type: 'contact',
                order,
                whatsapp,
                email,
                website,
                phone,
                instagram,
                address,
                hours,
                others
            });
            return true;
        }

        return true;
    }

    /* ==========================================================================
       DRAG & DROP REORDERING UNTUK SEMUA ITEM DI DALAM MODE CRUD
       ========================================================================== */
    function initSortableContainers() {
        let activeDragItem = null;
        let activeContainer = null;

        document.addEventListener('pointerdown', function(e) {
            const handle = e.target.closest('.js-drag-handle');
            if (!handle) return;

            const item = handle.closest('.js-sortable-item');
            const container = item ? item.closest('.js-sortable-list') : null;
            if (!item || !container) return;

            e.preventDefault();
            activeDragItem = item;
            activeContainer = container;
            activeDragItem.classList.add('is-dragging');
            document.body.style.cursor = 'grabbing';
        });

        document.addEventListener('pointermove', function(e) {
            if (!activeDragItem || !activeContainer) return;

            const siblings = Array.from(activeContainer.querySelectorAll(':scope > .js-sortable-item'))
                .filter(el => el !== activeDragItem);

            let inserted = false;
            for (const sibling of siblings) {
                const rect = sibling.getBoundingClientRect();
                const midpoint = rect.top + rect.height / 2;
                if (e.clientY < midpoint) {
                    activeContainer.insertBefore(activeDragItem, sibling);
                    inserted = true;
                    break;
                }
            }

            if (!inserted && siblings.length > 0) {
                activeContainer.appendChild(activeDragItem);
            }
        });

        function finishDrag() {
            if (!activeDragItem || !activeContainer) return;

            activeDragItem.classList.remove('is-dragging');
            document.body.style.cursor = '';

            const sortType = activeContainer.dataset.sortType;
            if (sortType === 'alur') {
                renumberRepeater('alurItemsContainer', 'Alur');
            } else if (sortType === 'sop') {
                renumberRepeater('sopItemsContainer', 'Poin SOP');
            } else if (sortType === 'faq') {
                renumberRepeater('faqItemsContainer', 'FAQ');
            }

            activeDragItem = null;
            activeContainer = null;
        }

        document.addEventListener('pointerup', finishDrag);
        document.addEventListener('pointercancel', finishDrag);
    }

    /* ==========================================================================
       SEMBUNYIKAN SCROLLBAR UTAMA & KUNCI BACKGROUND/TOPBAR TANPA BERGESER
       ========================================================================== */
    let isBackgroundScrollLocked = false;
    let lockedWindowX = 0;
    let lockedWindowY = 0;
    let prevHtmlOverflow = '';
    let prevBodyOverflow = '';
    let prevBodyPaddingRight = '';
    let compensatedFixedBars = [];
    let lockedScrollParents = [];

    function getScrollableAncestors(el) {
        const parents = [];
        let current = el ? el.parentElement : null;
        while (current && current !== document.body && current !== document.documentElement) {
            const style = window.getComputedStyle(current);
            if (/(auto|scroll)/.test(style.overflowY)) {
                const sbWidth = Math.max(0, current.offsetWidth - current.clientWidth);
                parents.push({
                    el: current,
                    top: current.scrollTop,
                    left: current.scrollLeft,
                    prevOverflowY: current.style.overflowY,
                    prevPaddingRight: current.style.paddingRight,
                    sbWidth: sbWidth
                });
            }
            current = current.parentElement;
        }
        return parents;
    }

    function getContentFixedOrStickyBars() {
        const bars = [];
        document.querySelectorAll('header, nav, .topbar, .navbar, .panel-topbar, .app-topbar, [data-topbar]').forEach(function(el) {
            if (el.closest('#contentFormPanel, #contentOverlay, #deleteContentModal')) return;
            const style = window.getComputedStyle(el);
            if (style.position === 'fixed' || style.position === 'sticky') {
                bars.push({
                    el: el,
                    prevPaddingRight: el.style.paddingRight,
                    computedPaddingRight: parseFloat(style.paddingRight) || 0
                });
            }
        });
        return bars;
    }

    function getAllowedContentScrollContainer(target) {
        if (!(target instanceof Element)) return null;
        return target.closest('.sipadu-content-panel-body');
    }

    function handleLockedContentWheel(e) {
        if (!isBackgroundScrollLocked) return;
        const allowed = getAllowedContentScrollContainer(e.target);
        if (!allowed) {
            e.preventDefault();
            return;
        }
        const atTop = allowed.scrollTop <= 0 && e.deltaY < 0;
        const atBottom = Math.ceil(allowed.scrollTop + allowed.clientHeight) >= allowed.scrollHeight && e.deltaY > 0;
        if (atTop || atBottom) {
            e.preventDefault();
        }
    }

    function handleLockedContentTouchMove(e) {
        if (!isBackgroundScrollLocked) return;
        if (!getAllowedContentScrollContainer(e.target)) {
            e.preventDefault();
        }
    }

    function handleLockedWindowScroll() {
        if (!isBackgroundScrollLocked) return;
        if (window.scrollX !== lockedWindowX || window.scrollY !== lockedWindowY) {
            window.scrollTo({
                left: lockedWindowX,
                top: lockedWindowY,
                behavior: 'instant'
            });
        }
        lockedScrollParents.forEach(item => {
            if (item.el.scrollTop !== item.top) item.el.scrollTop = item.top;
            if (item.el.scrollLeft !== item.left) item.el.scrollLeft = item.left;
        });
    }

    function handleLockedKeydown(e) {
        if (!isBackgroundScrollLocked) return;
        const scrollKeys = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
        if (!scrollKeys.includes(e.key)) return;
        if (getAllowedContentScrollContainer(e.target)) return;
        e.preventDefault();
    }

    function lockContentPageScroll() {
        if (isBackgroundScrollLocked) return;
        isBackgroundScrollLocked = true;
        lockedWindowX = window.scrollX;
        lockedWindowY = window.scrollY;

        const winScrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
        const bodyComputedPR = parseFloat(window.getComputedStyle(document.body).paddingRight) || 0;

        prevHtmlOverflow = document.documentElement.style.overflow;
        prevBodyOverflow = document.body.style.overflow;
        prevBodyPaddingRight = document.body.style.paddingRight;

        lockedScrollParents = getScrollableAncestors(document.querySelector('.content-page'));
        compensatedFixedBars = getContentFixedOrStickyBars();

        if (winScrollbarWidth > 0) {
            document.body.style.paddingRight = (bodyComputedPR + winScrollbarWidth) + 'px';
            compensatedFixedBars.forEach(bar => {
                bar.el.style.paddingRight = (bar.computedPaddingRight + winScrollbarWidth) + 'px';
            });
        }

        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';

        lockedScrollParents.forEach(item => {
            const computedPR = parseFloat(window.getComputedStyle(item.el).paddingRight) || 0;
            if (item.sbWidth > 0) {
                item.el.style.paddingRight = (computedPR + item.sbWidth) + 'px';
            }
            item.el.style.overflowY = 'hidden';
            item.el.scrollTop = item.top;
            item.el.addEventListener('scroll', handleLockedWindowScroll, {
                passive: true
            });
        });

        document.addEventListener('wheel', handleLockedContentWheel, {
            passive: false,
            capture: true
        });
        document.addEventListener('touchmove', handleLockedContentTouchMove, {
            passive: false,
            capture: true
        });
        window.addEventListener('scroll', handleLockedWindowScroll, {
            passive: true
        });
        document.addEventListener('keydown', handleLockedKeydown, {
            passive: false
        });
    }

    function unlockContentPageScroll() {
        const isDrawerOpen = document.getElementById('contentFormPanel')?.classList.contains('is-open');
        const isDeleteOpen = document.getElementById('deleteContentModal')?.classList.contains('is-open');
        if (isDrawerOpen || isDeleteOpen) return;

        if (!isBackgroundScrollLocked) return;
        isBackgroundScrollLocked = false;

        document.documentElement.style.overflow = prevHtmlOverflow;
        document.body.style.overflow = prevBodyOverflow;
        document.body.style.paddingRight = prevBodyPaddingRight;

        compensatedFixedBars.forEach(bar => {
            bar.el.style.paddingRight = bar.prevPaddingRight;
        });
        compensatedFixedBars = [];

        document.removeEventListener('wheel', handleLockedContentWheel, {
            capture: true
        });
        document.removeEventListener('touchmove', handleLockedContentTouchMove, {
            capture: true
        });
        window.removeEventListener('scroll', handleLockedWindowScroll);
        lockedScrollParents.forEach(item => {
            item.el.removeEventListener('scroll', handleLockedWindowScroll);
            item.el.style.overflowY = item.prevOverflowY;
            item.el.style.paddingRight = item.prevPaddingRight;
            item.el.scrollTop = item.top;
        });
        lockedScrollParents = [];
        document.removeEventListener('keydown', handleLockedKeydown);
    }

    function showContentPanel() {
        lockContentPageScroll();
        const drawer = document.getElementById('contentFormPanel');
        document.getElementById('contentOverlay')?.classList.add('is-open');
        drawer?.classList.add('is-open');
        const body = drawer?.querySelector('.sipadu-content-panel-body');
        if (body) body.scrollTop = 0;
        drawer?.focus({
            preventScroll: true
        });
    }

    function closeContentForm() {
        document.getElementById('contentOverlay')?.classList.remove('is-open');
        document.getElementById('contentFormPanel')?.classList.remove('is-open');
        clearSelectedContentCards();
        unlockContentPageScroll();
    }

    function openDeleteContentModal(btn) {
        if (btn && typeof btn.blur === 'function') {
            btn.blur();
        }
        const modal = document.getElementById('deleteContentModal');
        const textEl = document.getElementById('deleteContentModalText');
        if (!modal) return;

        pendingDeleteFormId = btn.dataset.formId || null;
        const title = btn.dataset.title || 'konten ini';
        const keyLabel = btn.dataset.keyLabel || '';

        if (textEl) {
            textEl.innerHTML = `Apakah Anda yakin ingin menghapus konten <strong>${escapeHtml(title)}</strong>${keyLabel ? ` (${escapeHtml(keyLabel)})` : ''}? Tindakan ini tidak dapat dibatalkan.`;
        }

        lockContentPageScroll();
        modal.setAttribute('aria-hidden', 'false');
        modal.classList.add('is-open');
    }

    function closeDeleteContentModal() {
        const modal = document.getElementById('deleteContentModal');
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        pendingDeleteFormId = null;
        unlockContentPageScroll();
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function openAddContentForm(triggerBtn) {
        if (triggerBtn && typeof triggerBtn.blur === 'function') {
            triggerBtn.blur();
        }
        clearSelectedContentCards();
        document.getElementById('contentFormHeading').textContent = 'Tambah Konten Baru';
        document.getElementById('contentFormSubtitle').textContent = 'Tambahkan panduan alur, SOP, FAQ, atau kontak baru.';
        document.getElementById('contentDrawerModeLabel').textContent = 'FORMULIR KONTEN - BARU';

        const submitBtn = document.getElementById('contentSubmitBtn');
        submitBtn.textContent = 'Simpan Konten';
        submitBtn.className = 'content-btn content-btn-primary';

        document.getElementById('contentKey').value = 'alur';
        document.getElementById('contentTitle').value = '';
        document.getElementById('contentBody').value = '';

        populateBuildersFromBody('alur', '');
        handleContentTypeChange();

        showContentPanel();
        if (window.innerWidth > 900) {
            setTimeout(() => document.getElementById('contentTitle')?.focus({
                preventScroll: true
            }), 400);
        }
    }

    function decodeBase64Utf8(encoded) {
        if (!encoded) return '';
        try {
            const binary = atob(encoded);
            const bytes = Uint8Array.from(binary, char => char.charCodeAt(0));
            return new TextDecoder('utf-8').decode(bytes);
        } catch (error) {
            console.error('Konten gagal dibaca:', error);
            return '';
        }
    }

    function fillContentForm(btn) {
        if (btn && typeof btn.blur === 'function') {
            btn.blur();
        }
        clearSelectedContentCards();
        const card = document.getElementById(btn.dataset.cardId);
        if (card) card.classList.add('is-active');

        const keyVal = (btn.dataset.key || 'alur').toLowerCase();
        document.getElementById('contentFormHeading').textContent = 'Edit Konten Informasi';
        document.getElementById('contentFormSubtitle').textContent = keyVal.toUpperCase() + ' - ' + (btn.dataset.title || 'Konten');
        document.getElementById('contentDrawerModeLabel').textContent = 'TINJAU & EDIT - ' + keyVal.toUpperCase();

        const submitBtn = document.getElementById('contentSubmitBtn');
        submitBtn.textContent = 'Simpan Perubahan';
        submitBtn.className = 'content-btn content-btn-primary';

        document.getElementById('contentKey').value = keyVal;
        document.getElementById('contentTitle').value = btn.dataset.title || '';

        const decodedBody = decodeBase64Utf8(btn.dataset.bodyEncoded || '');
        document.getElementById('contentBody').value = decodedBody;

        populateBuildersFromBody(keyVal, decodedBody);
        handleContentTypeChange();

        showContentPanel();
        if (window.innerWidth > 900) {
            setTimeout(() => document.getElementById('contentTitle')?.focus({
                preventScroll: true
            }), 400);
        }
    }

    document.getElementById('contentForm')?.addEventListener('submit', function(event) {
        if (!serializeActiveBuilder()) {
            event.preventDefault();
        }
    });

    document.getElementById('confirmDeleteContentBtn')?.addEventListener('click', function() {
        if (pendingDeleteFormId) {
            const targetForm = document.getElementById(pendingDeleteFormId);
            if (targetForm) {
                targetForm.submit();
            }
        }
    });

    document.getElementById('deleteContentModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeleteContentModal();
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            if (document.getElementById('deleteContentModal')?.classList.contains('is-open')) {
                closeDeleteContentModal();
                return;
            }
            if (document.getElementById('contentFormPanel')?.classList.contains('is-open')) {
                closeContentForm();
            }
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        if (window.lucide) {
            lucide.createIcons();
        }

        const overlay = document.getElementById('contentOverlay');
        const drawer = document.getElementById('contentFormPanel');
        const deleteModal = document.getElementById('deleteContentModal');

        [overlay, drawer, deleteModal].forEach(function(el) {
            if (el && el.parentElement !== document.body) {
                document.body.appendChild(el);
            }
        });

        initSortableContainers();

        const initialKey = (document.getElementById('contentKey')?.value || 'alur').toLowerCase();
        const oldBodyDecoded = decodeBase64Utf8(drawer?.dataset.oldBody || '');

        populateBuildersFromBody(initialKey, oldBodyDecoded);
        handleContentTypeChange();

        if (drawer?.dataset.hasErrors === '1') {
            showContentPanel();
        }
    });
</script>

@endsection
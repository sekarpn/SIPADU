@extends('layouts.panel')

@section('panel')

<style>
    .booking-page-wrapper {
        --bp-ink: #163626;
        --bp-muted: #4c6456;
        --bp-subtle: #64786c;
        --bp-green: #237c4d;
        --bp-green-dark: #19613b;
        --bp-line: rgba(22, 54, 38, 0.10);
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        color: var(--bp-ink);
        overflow-x: clip;
    }

    /* HEADER */
    .bp-page-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin: 0 0 20px;
    }

    .bp-page-head h1 {
        margin: 0;
        font-size: clamp(20px, 2.2vw, 25px);
        font-weight: 800;
        letter-spacing: -0.03em;
        color: var(--bp-ink);
        line-height: 1.2;
    }

    .bp-page-head p {
        margin: 5px 0 0;
        font-size: clamp(12px, 1.1vw, 13px);
        color: var(--bp-muted);
        line-height: 1.45;
    }

    /* LAYOUT 2 KOLOM */
    .booking-layout {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: flex-start;
        gap: 0px;
        width: 100%;
        box-sizing: border-box;
        transition: gap 0.4s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .booking-layout.has-sidebar {
        gap: clamp(16px, 1.8vw, 22px);
    }

    /* KOLOM KIRI: FORMULIR GLASS */
    .booking-form-col {
        flex: 1 1 auto;
        min-width: 0;
        width: 100%;
        margin: 0;
        padding: clamp(18px, 2.2vw, 28px);
        border-radius: 18px;
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.56) 100%);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        border: 1px solid rgba(255, 255, 255, 0.65);
        box-shadow: 0 10px 30px rgba(22, 54, 38, 0.06);
        box-sizing: border-box;
        transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
    }

    /* MULTI-STEP WIZARD STEPPER (HORIZONTAL DASHED) */
    .wizard-stepper {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0;
        padding: 4px 6px 22px;
        margin-bottom: 22px;
        border-bottom: 1px solid var(--bp-line);
        overflow-x: auto;
        scrollbar-width: none;
    }

    .wizard-stepper::-webkit-scrollbar {
        display: none;
    }

    .wizard-step-item {
        position: relative;
        flex: 1 1 0;
        min-width: 92px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        background: none;
        border: none;
        padding: 0 6px;
        cursor: pointer;
        font-family: inherit;
        appearance: none;
        -webkit-appearance: none;
    }

    .wizard-step-item:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 17px;
        left: calc(50% + 22px);
        width: calc(100% - 44px);
        border-top: 2px dashed rgba(22, 54, 38, 0.18);
        pointer-events: none;
        transition: border-color 0.25s ease;
    }

    .wizard-step-item.is-completed:not(:last-child)::after {
        border-top: 2px dashed var(--bp-green);
    }

    .wizard-step-circle {
        position: relative;
        z-index: 1;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: rgba(22, 54, 38, 0.08);
        color: var(--bp-subtle);
        border: 1.5px solid transparent;
        transition: all 0.25s ease;
        flex-shrink: 0;
    }

    .wizard-step-circle svg {
        width: 15px;
        height: 15px;
        stroke-width: 2.6;
    }

    .wizard-step-label {
        margin-top: 9px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.35;
        color: var(--bp-subtle);
        transition: color 0.25s ease;
    }

    .wizard-step-item.is-active .wizard-step-circle {
        background: var(--bp-green);
        color: #ffffff;
        box-shadow: 0 0 0 4px rgba(35, 124, 77, 0.16);
    }

    .wizard-step-item.is-active .wizard-step-label {
        color: var(--bp-ink);
        font-weight: 800;
    }

    .wizard-step-item.is-completed .wizard-step-circle {
        background: #dcfce7;
        color: var(--bp-green);
        border-color: rgba(35, 124, 77, 0.45);
    }

    .wizard-step-item.is-completed .wizard-step-label {
        color: var(--bp-ink);
        font-weight: 700;
    }

    .wizard-step-item:hover:not(.is-active) .wizard-step-circle {
        border-color: rgba(35, 124, 77, 0.4);
    }

    /* STEP PANEL */
    .form-step-panel {
        display: none;
        animation: stepPanelFadeIn 0.24s ease;
    }

    .form-step-panel.is-active {
        display: block;
    }

    @keyframes stepPanelFadeIn {
        from {
            opacity: 0;
            transform: translateY(5px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .step-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

    .step-panel-header h3 {
        margin: 0;
        font-size: clamp(15px, 1.5vw, 16.5px);
        font-weight: 800;
        color: var(--bp-ink);
        letter-spacing: -0.015em;
    }

    .step-counter-pill {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--bp-green);
        background: rgba(35, 124, 77, 0.11);
        padding: 4px 11px;
        border-radius: 999px;
        white-space: nowrap;
    }

    /* GRID INPUT 2 KOLOM */
    .form-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 16px;
    }

    .form-group {
        margin-bottom: 14px;
        min-width: 0;
    }

    .form-group:last-child {
        margin-bottom: 0;
    }

    .booking-form label {
        display: block;
        margin: 0 0 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--bp-ink);
    }

    .booking-form input[type="text"],
    .booking-form input[type="date"],
    .booking-form input:not([type]),
    .booking-form select,
    .booking-form textarea {
        width: 100%;
        min-width: 0;
        padding: 10px 14px;
        border: 1px solid rgba(22, 54, 38, 0.15);
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.92);
        color: var(--bp-ink);
        font-size: 13px;
        font-weight: 500;
        box-sizing: border-box;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .booking-form input:focus,
    .booking-form select:focus,
    .booking-form textarea:focus {
        outline: none;
        background: #ffffff;
        border-color: var(--bp-green);
        box-shadow: 0 0 0 3px rgba(35, 124, 77, 0.14);
    }

    .booking-form select#auditoriumSelect {
        appearance: none;
        -webkit-appearance: none;
        padding-right: 42px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23163626' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 15px center;
        background-size: 16px 16px;
        cursor: pointer;
    }

    /* KARTU DATA PEMINJAM (COMPACT GRID) */
    .applicant-card {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 18px;
        padding: 18px 20px;
        background: rgba(242, 249, 245, 0.85);
        border: 1px solid rgba(35, 124, 77, 0.16);
        border-radius: 13px;
    }

    .applicant-item {
        min-width: 0;
    }

    .applicant-item small {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: var(--bp-subtle);
        margin-bottom: 3px;
    }

    .applicant-item strong {
        display: block;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--bp-ink);
        word-break: break-word;
    }

    /* PILIHAN SESI */
    .session-help {
        color: var(--bp-subtle);
        font-size: 12px;
        margin: -2px 0 10px;
    }

    .session-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .session-card {
        position: relative;
        min-width: 0;
        border: 1px solid transparent;
        border-radius: 12px;
        background: transparent;
        padding: 15px 10px;
        cursor: pointer;
        text-align: center;
        transition: all 0.2s ease;
        color: var(--bp-ink);
        appearance: none;
        -webkit-appearance: none;
    }

    .session-card:hover {
        border-color: transparent;
        background: transparent;
        transform: none;
    }

    .session-card.active,
    .session-card.active:hover {
        border-color: transparent;
        background: transparent;
        color: var(--bp-ink);
        box-shadow: none;
    }

    .session-card strong {
        display: block;
        font-size: 13.5px;
        font-weight: 800;
        margin-bottom: 4px;
    }

    .session-card span {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--bp-muted);
    }

    .session-card.active strong,
    .session-card.active span {
        color: #14532d;
    }

    .session-card .session-check {
        display: none;
        position: absolute;
        top: 9px;
        right: 10px;
        width: 9px;
        height: 9px;
        border: 1.5px solid rgba(35, 124, 77, 0.45);
        border-radius: 50%;
        background: #ffffff;
    }

    .session-card.active .session-check {
        display: block;
        border-color: #237c4d;
        background: #237c4d;
        box-shadow: none;
    }

    /* UPLOAD SURAT, PROPOSAL & TEMPLATE */
    .letter-upload {
        padding: clamp(14px, 1.8vw, 18px);
        background: rgba(255, 255, 255, 0.72);
        border: 1px solid rgba(22, 54, 38, 0.12);
        border-radius: 13px;
    }

    .template-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 12px 14px;
        margin-bottom: 16px;
        background: #eef9f2;
        border: 1px solid #bfe7ce;
        border-radius: 10px;
        flex-wrap: wrap;
    }

    .template-box-text {
        flex: 1 1 220px;
        min-width: 0;
    }

    .template-box-text strong {
        display: block;
        font-size: 13px;
        font-weight: 750;
        color: #14532d;
        margin-bottom: 2px;
    }

    .template-box-text span {
        display: block;
        font-size: 12px;
        color: #1f6b43;
        line-height: 1.45;
    }

    .btn-template {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        background: var(--bp-green);
        color: #ffffff !important;
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 700;
        border-radius: 9px;
        white-space: nowrap;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .btn-template:hover {
        background: var(--bp-green-dark);
        transform: none;
    }

    .upload-field-block + .upload-field-block {
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px dashed rgba(22, 54, 38, 0.14);
    }

    .letter-upload input[type="file"] {
        display: none;
    }

    .letter-upload small {
        display: block;
        color: var(--bp-subtle);
        font-size: 11.5px;
        margin-top: 6px;
    }

    .required-star {
        color: #dc2626 !important;
        font-weight: 800;
    }

    .document-upload-zone {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 8px;
        padding: 20px 16px;
        border: 1.5px dashed #3e9b6b;
        border-radius: 16px;
        background: #f2f8f4;
        color: #163626;
        cursor: pointer;
        box-sizing: border-box;
        transition: background .2s, border-color .2s;
    }

    .document-upload-zone:hover {
        background: #e7f3ec;
        border-color: #237c4d;
    }

    .document-upload-zone .upload-symbol {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: #dcefe4;
        color: #237c4d;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .document-upload-zone strong {
        font-size: 13px;
        line-height: 1.4;
    }

    .document-upload-zone em {
        color: #237c4d;
        font-style: normal;
        text-decoration: underline;
    }

    .document-upload-zone small {
        margin: 0;
    }

    .document-upload-zone .selected-file {
        font-size: 12px;
        color: #237c4d;
        font-weight: 700;
        word-break: break-word;
    }

    .btn-template,
    .btn-wizard-prev,
    .btn-wizard-next,
    .btn-submit-booking,
    button {
        box-shadow: none !important;
    }

    /* FOOTER NAVIGASI STEP & SUBMIT */
    .submit-note-banner {
        margin: 18px 0 0;
        padding: 12px 14px;
        border-radius: 11px;
        background: rgba(242, 249, 245, 0.9);
        border: 1px solid rgba(35, 124, 77, 0.16);
        font-size: 12px;
        color: var(--bp-muted);
        line-height: 1.5;
    }

    .wizard-nav-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid var(--bp-line);
        flex-wrap: wrap;
    }

    .wizard-nav-footer.is-first-step {
        justify-content: flex-end;
    }

    .btn-wizard-prev {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 10px 18px;
        border-radius: 11px;
        border: 1px solid rgba(22, 54, 38, 0.16);
        background: rgba(255, 255, 255, 0.9);
        color: var(--bp-ink);
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
    }

    .btn-wizard-prev:hover {
        background: #ffffff;
        border-color: var(--bp-green);
        color: var(--bp-green);
        transform: none;
    }

    .btn-wizard-next,
    .btn-submit-booking {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 22px;
        border-radius: 11px;
        border: none;
        background: var(--bp-green);
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: none !important;
        transition: background 0.2s ease;
    }

    .btn-wizard-next:hover,
    .btn-submit-booking:hover {
        background: var(--bp-green-dark);
        transform: none;
    }

    /* KOLOM KANAN: PREVIEW FOTO AUDITORIUM & RINGKASAN LIVE */
    .booking-summary-col {
        flex: 0 0 0px;
        width: 0px;
        max-width: 0px;
        opacity: 0;
        overflow: hidden;
        pointer-events: none;
        transform: translateX(16px);
        position: sticky;
        top: 90px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        box-sizing: border-box;
        transition:
            flex-basis 0.4s cubic-bezier(0.22, 1, 0.36, 1),
            width 0.4s cubic-bezier(0.22, 1, 0.36, 1),
            max-width 0.4s cubic-bezier(0.22, 1, 0.36, 1),
            opacity 0.3s ease 0.08s,
            transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .booking-summary-col.is-visible {
        flex: 0 0 min(365px, 36vw);
        width: min(365px, 36vw);
        max-width: 38%;
        opacity: 1;
        overflow: visible;
        pointer-events: auto;
        transform: translateX(0);
    }

    .summary-sidebar-inner {
        width: 100%;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    /* KARTU FOTO & DETAIL AUDITORIUM */
    .auditorium-preview {
        width: 100%;
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid rgba(255, 255, 255, 0.7);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 26px rgba(22, 54, 38, 0.08);
        box-sizing: border-box;
        display: none;
    }

    .preview-media {
        position: relative;
        width: 100%;
        height: 195px;
        background: linear-gradient(135deg, #d8ede1 0%, #b7dec8 100%);
        overflow: hidden;
    }

    .preview-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.35s ease;
    }

    .auditorium-preview:hover .preview-media img {
        transform: scale(1.03);
    }

    .preview-media-fallback {
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: #1f6b43;
        font-size: 12px;
        font-weight: 700;
    }

    /* Bayangan gelap gradasi pada foto auditorium sama seperti overlay slideshow login */
    .preview-media-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 18px 16px 14px;
        background: linear-gradient(
            180deg,
            rgba(12, 48, 29, 0.20) 0%,
            rgba(12, 48, 29, 0.35) 40%,
            rgba(12, 48, 29, 0.88) 100%
        );
        color: #ffffff;
        pointer-events: none;
    }

    .preview-media-overlay h4 {
        margin: 0;
        font-size: 15.5px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.3;
    }

    .preview-media-overlay span {
        display: block;
        margin-top: 3px;
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.9);
        line-height: 1.4;
    }

    .preview-info {
        padding: 14px 16px 16px;
    }

    .preview-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px dashed rgba(22, 54, 38, 0.12);
        font-size: 12.5px;
    }

    .preview-meta-row span {
        color: var(--bp-subtle);
        font-weight: 600;
    }

    .preview-meta-row strong {
        color: var(--bp-green);
        font-weight: 800;
        background: #eaf7ef;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        white-space: nowrap;
    }

    .preview-facilities-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--bp-subtle);
        margin-bottom: 7px;
    }

    .preview-facility-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .preview-facility-tag {
        padding: 4px 9px;
        border-radius: 7px;
        background: #f1f6f3;
        color: #294735;
        font-size: 11.5px;
        font-weight: 600;
    }

    /* KARTU RINGKASAN PEMINJAMAN LIVE */
    .summary-card {
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid rgba(35, 124, 77, 0.22);
        border-radius: 16px;
        padding: 18px;
        box-shadow: 0 8px 24px rgba(22, 54, 38, 0.06);
        display: none;
    }

    .summary-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 11px;
        margin-bottom: 12px;
        border-bottom: 1px solid rgba(22, 54, 38, 0.09);
    }

    .summary-card-header h3 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        color: var(--bp-ink);
    }

    .summary-badge {
        background: #dcfce7;
        color: #15803d;
        font-size: 10.5px;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 999px;
    }

    .summary-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        font-size: 13px;
    }

    .summary-item {
        display: none;
        flex-direction: column;
        gap: 2px;
        padding-bottom: 8px;
        border-bottom: 1px dashed rgba(22, 54, 38, 0.12);
    }

    .summary-label {
        font-size: 10.5px;
        font-weight: 700;
        color: var(--bp-subtle);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .summary-value {
        font-weight: 700;
        color: var(--bp-ink);
        word-break: break-word;
    }

    /* RESPONSIVE UNTUK SEMUA UKURAN LAYAR */
    @media (max-width: 1180px) {
        .booking-summary-col.is-visible {
            flex: 0 0 320px;
            width: 320px;
            max-width: 36%;
        }
    }

    @media (max-width: 980px) {
        .booking-layout,
        .booking-layout.has-sidebar {
            flex-direction: column;
            flex-wrap: wrap;
            gap: 18px;
        }

        .booking-summary-col {
            display: none;
        }

        .booking-summary-col.is-visible {
            display: flex;
            flex: 1 1 100%;
            width: 100%;
            max-width: 100%;
            position: static;
            transform: none;
        }

        .summary-sidebar-inner {
            min-width: 0;
            width: 100%;
        }
    }

    @media (max-width: 640px) {
        .booking-form-col {
            padding: 16px 14px;
            border-radius: 14px;
        }

        .wizard-stepper {
            padding: 2px 2px 16px;
            margin-bottom: 18px;
        }

        .wizard-step-item {
            min-width: 72px;
            padding: 0 3px;
        }

        .wizard-step-circle {
            width: 30px;
            height: 30px;
        }

        .wizard-step-item:not(:last-child)::after {
            top: 15px;
            left: calc(50% + 18px);
            width: calc(100% - 36px);
        }

        .wizard-step-label {
            font-size: 10.5px;
            margin-top: 7px;
        }

        .form-grid-2,
        .applicant-card {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .applicant-card {
            padding: 14px;
        }

        .session-grid {
            grid-template-columns: 1fr;
            gap: 8px;
        }

        .session-card {
            padding: 12px 12px;
            text-align: left;
        }

        .template-box {
            flex-direction: column;
            align-items: stretch;
        }

        .btn-template {
            width: 100%;
        }

        .wizard-nav-footer {
            flex-direction: column-reverse;
            align-items: stretch;
            gap: 10px;
        }

        .btn-wizard-prev,
        .btn-wizard-next,
        .btn-submit-booking {
            width: 100%;
        }

        .preview-media {
            height: 170px;
        }
    }

    @media (max-width: 380px) {
        .wizard-step-item {
            min-width: 64px;
        }

        .wizard-step-label {
            font-size: 10px;
        }

        .document-upload-zone {
            padding: 16px 12px;
        }
    }
</style>

<div class="booking-page-wrapper">
    <div class="bp-page-head">
        <div>
            <h1>Ajukan Peminjaman</h1>
            <p>Isi informasi kegiatan dan jadwal auditorium yang dibutuhkan.</p>
        </div>
    </div>

    <div class="booking-layout" id="bookingLayout">

        {{-- KOLOM KIRI: FORM PENGAJUAN PEGAWAI MULTI-STEP --}}
        <form class="booking-form booking-form-col"
              id="multiStepBookingForm"
              data-initial-wizard-step="{{ $errors->hasAny(['auditorium_id', 'booking_date', 'start_time', 'end_time']) ? 1 : ($errors->hasAny(['event_name', 'organization', 'event_description']) ? 3 : ($errors->hasAny(['surat_number', 'surat_date', 'surat', 'proposal']) ? 4 : 1)) }}"
              method="POST"
              action="{{ route('pegawai.booking.store') }}"
              enctype="multipart/form-data">
            @csrf

            {{-- STEPPER INDICATOR HORIZONTAL --}}
            <div class="wizard-stepper" id="wizardStepper" role="tablist" aria-label="Tahapan pengajuan peminjaman">
                <button type="button" class="wizard-step-item is-active" data-step-target="1" aria-current="step">
                    <span class="wizard-step-circle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h2M14 13h2M8 16.5h2"/></svg>
                    </span>
                    <span class="wizard-step-label">Informasi Peminjaman</span>
                </button>

                <button type="button" class="wizard-step-item" data-step-target="2">
                    <span class="wizard-step-circle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20c.6-3.2 2.8-5 6.5-5s5.9 1.8 6.5 5"/></svg>
                    </span>
                    <span class="wizard-step-label">Data Peminjam</span>
                </button>

                <button type="button" class="wizard-step-item" data-step-target="3">
                    <span class="wizard-step-circle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4.5" width="14" height="16" rx="2"/><path d="M9 4.5V3h6v1.5M8.5 10h7M8.5 13.5h7M8.5 17h4"/></svg>
                    </span>
                    <span class="wizard-step-label">Informasi Kegiatan</span>
                </button>

                <button type="button" class="wizard-step-item" data-step-target="4">
                    <span class="wizard-step-circle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V4.5M8 8.5l4-4 4 4"/><path d="M4.5 14.5v4a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-4"/></svg>
                    </span>
                    <span class="wizard-step-label">PJ &amp; Dokumen</span>
                </button>
            </div>

            {{-- STEP 1: INFORMASI PEMINJAMAN --}}
            <div class="form-step-panel is-active" data-step-panel="1">
                <div class="step-panel-header">
                    <h3>Informasi Peminjaman</h3>
                    <span class="step-counter-pill">Langkah 1 dari 4</span>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="auditoriumSelect">Pilih Auditorium <span class="required-star">*</span></label>
                        <select name="auditorium_id" id="auditoriumSelect" required>
                            <option value="">-- Pilih auditorium --</option>
                            @foreach($auditoriums as $a)
                                @php
                                    $rawImg = trim((string) ($a->image_path ?? ''));
                                    $cleanImg = ltrim(preg_replace('#^(public/|storage/)#', '', str_replace('\\', '/', $rawImg)), '/');
                                    $imgUrl = $cleanImg !== ''
                                        ? (\Illuminate\Support\Str::startsWith($rawImg, ['http://', 'https://', 'data:']) ? $rawImg : asset('storage/' . $cleanImg))
                                        : '';
                                @endphp
                                <option
                                    value="{{ $a->id }}"
                                    data-name="{{ $a->name }}"
                                    data-image="{{ $imgUrl }}"
                                    data-location="{{ $a->location ?: 'Lokasi belum ditentukan' }}"
                                    data-capacity="{{ $a->capacity ?: 'Belum ditentukan' }}"
                                    data-facilities="{{ implode('|', $a->facilities ?? []) }}"
                                    @selected((string) old('auditorium_id', $selected) === (string) $a->id)
                                >
                                    {{ $a->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('auditorium_id')
                            <p class="notice">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="bookingDateInput">Tanggal Peminjaman <span class="required-star">*</span></label>
                        <input
                            type="date"
                            name="booking_date"
                            id="bookingDateInput"
                            min="{{ \Carbon\Carbon::now('Asia/Jakarta')->addDays(7)->toDateString() }}"
                            value="{{ old('booking_date') }}"
                            required
                        >
                        @error('booking_date')
                            <p class="notice">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <p id="bookingDateWarning" class="notice" style="display:none;margin-top:8px;" role="alert">
                    Tanggal acara harus minimal 7 hari dari tanggal pengajuan. Silakan pilih tanggal yang memenuhi batas H-7.
                </p>

                <div class="form-group" style="margin-top:14px;">
                    <label>Pilih Sesi Peminjaman <span class="required-star">*</span></label>
                    <p class="session-help">Pilih salah satu sesi waktu yang tersedia (maksimal H-7 sebelum acara).</p>

                    <div class="session-grid">
                        @foreach (config('booking_sessions.sessions') as $session)
                            <button type="button" class="session-card" data-label="{{ $session['label'] }}" data-start="{{ $session['start'] }}" data-end="{{ $session['end'] }}">
                                <span class="session-check" aria-hidden="true"></span>
                                <strong>{{ $session['label'] }}</strong>
                                <span>{{ $session['start'] }} - {{ $session['end'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <input type="hidden" name="start_time" id="start_time" value="{{ old('start_time') }}">
                    <input type="hidden" name="end_time" id="end_time" value="{{ old('end_time') }}">

                    <p id="sessionError" class="notice" style="display:none;margin-top:8px;">
                        Silakan pilih salah satu sesi peminjaman.
                    </p>

                    @error('start_time') <p class="notice">{{ $message }}</p> @enderror
                    @error('end_time') <p class="notice">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- STEP 2: DATA PEMINJAM (DOSEN & TENDIK) --}}
            <div class="form-step-panel" data-step-panel="2">
                <div class="step-panel-header">
                    <h3>Data Peminjam</h3>
                    <span class="step-counter-pill">Langkah 2 dari 4</span>
                </div>

                <div class="applicant-card">
                    <div class="applicant-item">
                        <small>Nama Lengkap</small>
                        <strong>{{ auth()->user()->name }}</strong>
                    </div>
                    <div class="applicant-item">
                        <small>Jenis Akun &amp; NIP</small>
                        <strong>Dosen &amp; Tendik · {{ auth()->user()->nim_nip }}</strong>
                    </div>
                    <div class="applicant-item">
                        <small>Unit / Biro / Fakultas</small>
                        <strong>{{ auth()->user()->employee_unit ?: 'Belum diisi pada profil' }}</strong>
                    </div>
                    <div class="applicant-item">
                        <small>Jabatan</small>
                        <strong>{{ auth()->user()->position ?: 'Belum diisi pada profil' }}</strong>
                    </div>
                </div>
            </div>

            {{-- STEP 3: INFORMASI KEGIATAN --}}
            <div class="form-step-panel" data-step-panel="3">
                <div class="step-panel-header">
                    <h3>Informasi Kegiatan</h3>
                    <span class="step-counter-pill">Langkah 3 dari 4</span>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="eventNameInput">Nama Kegiatan <span class="required-star">*</span></label>
                        <input name="event_name" id="eventNameInput" value="{{ old('event_name') }}" placeholder="Contoh: Rapat Kerja Fakultas / Seminar Akademik" required>
                        @error('event_name')
                            <p class="notice">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="organizationInput">Unit Kerja / Fakultas <span class="required-star">*</span></label>
                        <input name="organization" id="organizationInput" value="{{ old('organization') }}" placeholder="Contoh: Fakultas Ilmu Komputer, Biro Umum, LPPM, dll." required>
                        @error('organization')
                            <p class="notice">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="eventDescriptionInput">Deskripsi Kegiatan</label>
                    <textarea name="event_description" id="eventDescriptionInput" rows="4" placeholder="Jelaskan secara singkat tujuan dan rangkaian kegiatan...">{{ old('event_description') }}</textarea>
                    @error('event_description')
                        <p class="notice">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- STEP 4: PENANGGUNG JAWAB & DOKUMEN --}}
            <div class="form-step-panel" data-step-panel="4">
                <div class="step-panel-header">
                    <h3>Upload Dokumen Surat &amp; Proposal</h3>
                    <span class="step-counter-pill">Langkah 4 dari 4</span>
                </div>
                <div class="letter-upload">
                    <div class="template-box">
                        <div class="template-box-text">
                            <strong>Belum punya format Surat Peminjaman?</strong>
                            <span>Unduh template resmi UPNVJ, isi detail acara, dan mintakan tanda tangan pimpinan unit sebelum diunggah.</span>
                        </div>
                        <a href="{{ route('pegawai.booking.template') }}" class="btn-template">
                            ↓ Download Template Surat
                        </a>
                    </div>

                    <div class="upload-field-block">
                        <div class="form-grid-2" style="margin-bottom:14px;">
                            <div class="form-group">
                                <label for="surat_number">Nomor Surat <span class="required-star">*</span></label>
                                <input type="text" name="surat_number" id="surat_number" value="{{ old('surat_number') }}" placeholder="Nomor surat resmi" required>
                                @error('surat_number') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                            <div class="form-group">
                                <label for="surat_date">Tanggal Surat <span class="required-star">*</span></label>
                                <input type="date" name="surat_date" id="surat_date" value="{{ old('surat_date') }}" required>
                                @error('surat_date') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <label for="surat">Upload Surat Peminjaman (PDF) <span class="required-star">*</span></label>
                        <label class="document-upload-zone" for="surat">
                            <span class="upload-symbol" aria-hidden="true"><i class="bi bi-cloud-arrow-up"></i></span>
                            <strong>Unggah file di sini, atau <em>pilih file</em></strong>
                            <small>PDF, maksimal 5 MB</small>
                            <span class="selected-file" id="suratFileName">Belum ada file dipilih</span>
                        </label>
                        <input type="file" name="surat" id="surat" accept=".pdf,application/pdf" required>
                        @error('surat') <p class="notice">{{ $message }}</p> @enderror
                    </div>

                    <div class="upload-field-block">
                        <label for="proposal">Upload Proposal Kegiatan (PDF) <span class="required-star">*</span></label>
                        <label class="document-upload-zone" for="proposal">
                            <span class="upload-symbol" aria-hidden="true"><i class="bi bi-cloud-arrow-up"></i></span>
                            <strong>Unggah file di sini, atau <em>pilih file</em></strong>
                            <small>PDF, maksimal 5 MB</small>
                            <span class="selected-file" id="proposalFileName">Belum ada file dipilih</span>
                        </label>
                        <input type="file" name="proposal" id="proposal" accept=".pdf,application/pdf" required>
                        @error('proposal') <p class="notice">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="submit-note-banner">
                    Pengajuan akan diperiksa Admin terlebih dahulu. Jadwal dianggap bentrok hanya jika sudah ada peminjaman lain yang <strong>Disetujui</strong> pada waktu yang sama.
                </div>
            </div>

            {{-- FOOTER TOMBOL NAVIGASI STEP --}}
            <div class="wizard-nav-footer is-first-step" id="wizardNavFooter">
                <button type="button" class="btn-wizard-prev" id="btnPrevStep" style="display:none;">
                    Sebelumnya
                </button>

                <button type="button" class="btn-wizard-next" id="btnNextStep">
                    Selanjutnya
                </button>

                <button type="submit" class="btn-submit-booking" id="btnSubmitBooking" style="display:none;">
                    Kirim Pengajuan
                </button>
            </div>
        </form>

        {{-- KOLOM KANAN: PREVIEW FOTO AUDITORIUM & RINGKASAN LIVE --}}
        <aside class="booking-summary-col" id="summarySidebar">
            <div class="summary-sidebar-inner">

                {{-- KARTU 1: FOTO & DETAIL AUDITORIUM DIPILIH --}}
                <div class="auditorium-preview" id="auditoriumPreviewCard">
                    <div class="preview-media">
                        <img id="previewImage" src="" alt="Foto auditorium" style="display:none;">
                        <div class="preview-media-fallback" id="previewFallback" style="display:none;">
                            <i data-lucide="building-2" style="width:28px;height:28px;"></i>
                            <span>Foto auditorium belum tersedia</span>
                        </div>
                        <div class="preview-media-overlay">
                            <h4 id="previewName"></h4>
                            <span id="previewLocation"></span>
                        </div>
                    </div>

                    <div class="preview-info">
                        <div class="preview-meta-row">
                            <span>Kapasitas Ruangan</span>
                            <strong id="previewCapacity"></strong>
                        </div>
                        <span class="preview-facilities-label">Fasilitas Tersedia</span>
                        <div class="preview-facility-tags" id="previewFacilities"></div>
                    </div>
                </div>

                {{-- KARTU 2: RINGKASAN PEMINJAMAN (LIVE) --}}
                <div class="summary-card" id="summaryCard">
                    <div class="summary-card-header">
                        <h3>Ringkasan Peminjaman</h3>
                        <span class="summary-badge">Draft</span>
                    </div>

                    <div class="summary-list">
                        <div class="summary-item" id="rowAuditorium">
                            <span class="summary-label">Auditorium</span>
                            <span class="summary-value" id="sumAuditorium"></span>
                        </div>
                        <div class="summary-item" id="rowDateTime">
                            <span class="summary-label">Tanggal &amp; Sesi</span>
                            <span class="summary-value" id="sumDateTime"></span>
                        </div>
                        <div class="summary-item" id="rowEventName">
                            <span class="summary-label">Nama Kegiatan</span>
                            <span class="summary-value" id="sumEventName"></span>
                        </div>
                        <div class="summary-item" id="rowOrganization">
                            <span class="summary-label">Unit Kerja / Fakultas</span>
                            <span class="summary-value" id="sumOrganization"></span>
                        </div>
                        <div class="summary-item" id="rowPic">
                            <span class="summary-label">Penanggung Jawab</span>
                            <span class="summary-value" id="sumPic"></span>
                        </div>
                        <div class="summary-item" id="rowFile">
                            <span class="summary-label">Surat Peminjaman (PDF)</span>
                            <span class="summary-value" id="sumFile"></span>
                        </div>
                        <div class="summary-item" id="rowProposal">
                            <span class="summary-label">Proposal Kegiatan (PDF)</span>
                            <span class="summary-value" id="sumProposal"></span>
                        </div>
                    </div>
                </div>

            </div>
        </aside>

    </div>

    @if(!$profileComplete)
        <div class="profile-required-overlay" role="dialog" aria-modal="true" aria-labelledby="profileRequiredTitle">
            <div class="profile-required-modal">
                <div class="profile-required-icon">
                    <i data-lucide="user-round-check"></i>
                </div>
                <h2 id="profileRequiredTitle">Lengkapi Profil Terlebih Dahulu</h2>
                <p>
                    Sebelum mengajukan peminjaman auditorium, lengkapi data identitas kepegawaian pada profil akun Anda terlebih dahulu.
                </p>
                <a href="{{ route('pegawai.profile') }}" class="profile-required-button">
                    Lengkapi Profil
                </a>
            </div>
        </div>

        <style>
            html.profile-modal-open,
            body.profile-modal-open {
                overflow: hidden !important;
                overscroll-behavior: none !important;
            }

            .profile-required-overlay {
                position: fixed;
                inset: 0;
                z-index: 99999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
                box-sizing: border-box;
                background: rgba(15, 23, 42, .58);
                -webkit-backdrop-filter: blur(3px);
                backdrop-filter: blur(3px);
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity .28s ease, visibility .28s ease;
            }

            .profile-required-overlay.is-visible {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            .profile-required-modal {
                width: min(100%, 430px);
                padding: clamp(22px, 4vw, 32px) clamp(18px, 3.5vw, 30px);
                box-sizing: border-box;
                border: 1px solid #e2e8f0;
                border-radius: 18px;
                background: #fff;
                box-shadow: 0 24px 70px rgba(15, 23, 42, .20);
                text-align: center;
                opacity: 0;
                transform: translate3d(0, 12px, 0) scale(.985);
                transition: opacity .28s ease, transform .36s cubic-bezier(.2, .75, .25, 1);
            }

            .profile-required-overlay.is-visible .profile-required-modal {
                opacity: 1;
                transform: translate3d(0, 0, 0) scale(1);
            }

            .profile-required-icon {
                display: grid;
                place-items: center;
                width: 58px;
                height: 58px;
                margin: 0 auto 17px;
                border-radius: 50%;
                background: #eaf5ee;
                color: #16834a;
            }

            .profile-required-icon svg {
                width: 27px;
                height: 27px;
            }

            .profile-required-modal h2 {
                margin: 0 0 10px;
                color: #172b20;
                font-size: clamp(18px, 2vw, 21px);
                font-weight: 750;
                line-height: 1.35;
            }

            .profile-required-modal p {
                margin: 0 0 23px;
                color: #64736a;
                font-size: 13px;
                line-height: 1.7;
            }

            .profile-required-button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 100%;
                min-height: 44px;
                padding: 10px 18px;
                box-sizing: border-box;
                border: 1px solid #11643a;
                border-radius: 9px;
                background: #16834a;
                color: #fff !important;
                font-size: 13px;
                font-weight: 700;
                text-decoration: none !important;
                transition: background .2s ease, transform .2s ease;
            }

            .profile-required-button:hover {
                background: #11643a;
                transform: none;
            }
        </style>

        <script>
            (function () {
                document.documentElement.classList.add('profile-modal-open');
                document.body.classList.add('profile-modal-open');
                const overlay = document.querySelector('.profile-required-overlay');
                if (overlay) {
                    requestAnimationFrame(() => requestAnimationFrame(() => overlay.classList.add('is-visible')));
                }
            })();
        </script>
    @endif
</div>

<script>
    const bookingLayout = document.getElementById('bookingLayout');
    const auditoriumSelect = document.getElementById('auditoriumSelect');
    const bookingDateInput = document.getElementById('bookingDateInput');
    const eventNameInput = document.getElementById('eventNameInput');
    const organizationInput = document.getElementById('organizationInput');
    const suratInput = document.getElementById('surat');
    const proposalInput = document.getElementById('proposal');
    const suratFileName = document.getElementById('suratFileName');
    const proposalFileName = document.getElementById('proposalFileName');

    const summarySidebar = document.getElementById('summarySidebar');
    const summaryCard = document.getElementById('summaryCard');
    const auditoriumPreviewCard = document.getElementById('auditoriumPreviewCard');

    const sumAuditorium = document.getElementById('sumAuditorium');
    const sumDateTime = document.getElementById('sumDateTime');
    const sumEventName = document.getElementById('sumEventName');
    const sumOrganization = document.getElementById('sumOrganization');
    const sumPic = document.getElementById('sumPic');
    const sumFile = document.getElementById('sumFile');
    const sumProposal = document.getElementById('sumProposal');

    const previewImage = document.getElementById('previewImage');
    const previewFallback = document.getElementById('previewFallback');
    const previewName = document.getElementById('previewName');
    const previewLocation = document.getElementById('previewLocation');
    const previewCapacity = document.getElementById('previewCapacity');
    const previewFacilities = document.getElementById('previewFacilities');

    let selectedSessionLabel = '';

    function toggleSummaryItem(rowId, valueEl, text) {
        const row = document.getElementById(rowId);
        if (text && text.trim() !== '') {
            valueEl.textContent = text;
            row.style.display = 'flex';
            row.classList.add('visible');
        } else {
            valueEl.textContent = '';
            row.style.display = 'none';
            row.classList.remove('visible');
        }
        refreshSidebarVisibility();
    }

    function refreshSidebarVisibility() {
        const visibleItems = document.querySelectorAll('#summaryCard .summary-item.visible');
        const hasSummaryItems = visibleItems.length > 0;
        const hasAuditoriumPreview = auditoriumPreviewCard.style.display === 'block';
        const shouldShow = hasSummaryItems || hasAuditoriumPreview;

        summaryCard.style.display = hasSummaryItems ? 'block' : 'none';

        if (shouldShow) {
            bookingLayout.classList.add('has-sidebar');
            summarySidebar.classList.add('is-visible');
        } else {
            bookingLayout.classList.remove('has-sidebar');
            summarySidebar.classList.remove('is-visible');
        }

        visibleItems.forEach((item, index) => {
            item.style.borderBottom = (index === visibleItems.length - 1) ? 'none' : '1px dashed rgba(22, 54, 38, 0.12)';
            item.style.paddingBottom = (index === visibleItems.length - 1) ? '0' : '8px';
        });
    }

    function updateSummarySchedule() {
        const rawDate = bookingDateInput.value;
        let formattedDate = '';
        if (rawDate) {
            const parts = rawDate.split('-');
            formattedDate = `${parts[2]}/${parts[1]}/${parts[0]}`;
        }

        const start = startTimeInput.value;
        const end = endTimeInput.value;
        const sessionText = (start && end) ? `${selectedSessionLabel} (${start} - ${end})` : '';

        const combined = [formattedDate, sessionText].filter(Boolean).join(' • ');
        toggleSummaryItem('rowDateTime', sumDateTime, combined);
    }

    function updateSummaryInputs(includePic = true) {
        toggleSummaryItem('rowEventName', sumEventName, eventNameInput.value);
        toggleSummaryItem('rowOrganization', sumOrganization, organizationInput.value);

        toggleSummaryItem('rowPic', sumPic, '');
    }

    function updateAuditoriumPreview() {
        const selectedOption = auditoriumSelect.options[auditoriumSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
            auditoriumPreviewCard.style.display = 'none';
            previewImage.style.display = 'none';
            previewFallback.style.display = 'none';
            toggleSummaryItem('rowAuditorium', sumAuditorium, '');
            return;
        }

        const image = selectedOption.dataset.image;
        if (image) {
            previewImage.src = image;
            previewImage.style.display = 'block';
            previewFallback.style.display = 'none';
            previewImage.onerror = function () {
                previewImage.style.display = 'none';
                previewFallback.style.display = 'flex';
            };
        } else {
            previewImage.style.display = 'none';
            previewFallback.style.display = 'flex';
        }

        previewName.textContent = selectedOption.dataset.name;
        previewLocation.textContent = selectedOption.dataset.location;
        previewCapacity.textContent = selectedOption.dataset.capacity + ' Orang';

        const facilitiesRaw = (selectedOption.dataset.facilities || '').split('|').filter(Boolean);
        previewFacilities.innerHTML = '';
        if (facilitiesRaw.length > 0) {
            facilitiesRaw.forEach(item => {
                const chip = document.createElement('span');
                chip.className = 'preview-facility-tag';
                chip.textContent = item;
                previewFacilities.appendChild(chip);
            });
        } else {
            const emptyChip = document.createElement('span');
            emptyChip.className = 'preview-facility-tag';
            emptyChip.textContent = 'Fasilitas standar';
            previewFacilities.appendChild(emptyChip);
        }

        auditoriumPreviewCard.style.display = 'block';
        toggleSummaryItem('rowAuditorium', sumAuditorium, selectedOption.dataset.name);
    }

    auditoriumSelect.addEventListener('change', updateAuditoriumPreview);

    const bookingDateWarning = document.getElementById('bookingDateWarning');
    function validateBookingDateSelection() {
        const selectedDate = bookingDateInput.value;
        const minimumDate = bookingDateInput.min;
        if (selectedDate && minimumDate && selectedDate < minimumDate) {
            bookingDateInput.value = '';
            bookingDateWarning.style.display = 'block';
            bookingDateWarning.textContent = 'Tanggal acara terlalu dekat. Pengajuan wajib dilakukan minimal H-7 dari tanggal acara. Pilih tanggal ' + minimumDate + ' atau setelahnya.';
            updateSummarySchedule();
            return false;
        }
        bookingDateWarning.style.display = 'none';
        updateSummarySchedule();
        return true;
    }

    bookingDateInput.addEventListener('change', validateBookingDateSelection);
    bookingDateInput.addEventListener('input', validateBookingDateSelection);
    eventNameInput.addEventListener('input', () => updateSummaryInputs(true));
    organizationInput.addEventListener('input', () => updateSummaryInputs(true));

    suratInput.addEventListener('change', function () {
        if (suratFileName) suratFileName.textContent = this.files?.[0]?.name || 'Belum ada file dipilih';

        const fileName = this.files && this.files[0] ? this.files[0].name : '';
        toggleSummaryItem('rowFile', sumFile, fileName);
    });

    proposalInput.addEventListener('change', function () {
        if (proposalFileName) proposalFileName.textContent = this.files?.[0]?.name || 'Belum ada file dipilih';

        const fileName = this.files && this.files[0] ? this.files[0].name : '';
        toggleSummaryItem('rowProposal', sumProposal, fileName);
    });

    const sessionCards = document.querySelectorAll('.session-card');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const sessionError = document.getElementById('sessionError');
    const bookingForm = document.getElementById('multiStepBookingForm');

    function selectSession(card) {
        sessionCards.forEach(item => item.classList.remove('active'));
        card.classList.add('active');

        startTimeInput.value = card.dataset.start;
        endTimeInput.value = card.dataset.end;
        selectedSessionLabel = card.dataset.label;

        sessionError.style.display = 'none';
        updateSummarySchedule();
    }

    sessionCards.forEach(card => {
        card.addEventListener('click', function () {
            selectSession(this);
        });
    });

    const oldStart = startTimeInput.value;
    const oldEnd = endTimeInput.value;
    if (oldStart && oldEnd) {
        const oldCard = Array.from(sessionCards).find(card =>
            card.dataset.start === oldStart && card.dataset.end === oldEnd
        );
        if (oldCard) selectSession(oldCard);
    }

    /* MULTI-STEP WIZARD LOGIC */
    let currentStep = 1;
    const totalSteps = 4;
    const stepItems = document.querySelectorAll('.wizard-step-item');
    const stepPanels = document.querySelectorAll('.form-step-panel');
    const wizardNavFooter = document.getElementById('wizardNavFooter');
    const btnPrevStep = document.getElementById('btnPrevStep');
    const btnNextStep = document.getElementById('btnNextStep');
    const btnSubmitBooking = document.getElementById('btnSubmitBooking');

    function validateStep(step) {
        if (step === 1) {
            if (!auditoriumSelect.value) {
                auditoriumSelect.reportValidity();
                return false;
            }
            if (!validateBookingDateSelection() || !bookingDateInput.value) {
                bookingDateInput.reportValidity();
                return false;
            }
            if (!startTimeInput.value || !endTimeInput.value) {
                sessionError.style.display = 'block';
                sessionError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            return true;
        }

        if (step === 2) {
            return true;
        }

        if (step === 3) {
            if (!eventNameInput.value.trim()) {
                eventNameInput.reportValidity();
                return false;
            }
            if (!organizationInput.value.trim()) {
                organizationInput.reportValidity();
                return false;
            }
            return true;
        }

        return true;
    }

    function goToStep(targetStep) {
        if (targetStep < 1 || targetStep > totalSteps) return;

        currentStep = targetStep;

        stepPanels.forEach(panel => {
            const panelStep = parseInt(panel.dataset.stepPanel, 10);
            panel.classList.toggle('is-active', panelStep === currentStep);
        });

        stepItems.forEach(item => {
            const itemStep = parseInt(item.dataset.stepTarget, 10);
            item.classList.toggle('is-active', itemStep === currentStep);
            item.classList.toggle('is-completed', itemStep < currentStep);
            if (itemStep === currentStep) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });

        wizardNavFooter.classList.toggle('is-first-step', currentStep === 1);
        btnPrevStep.style.display = currentStep > 1 ? 'inline-flex' : 'none';
        btnNextStep.style.display = currentStep < totalSteps ? 'inline-flex' : 'none';
        btnSubmitBooking.style.display = currentStep === totalSteps ? 'inline-flex' : 'none';

        if (currentStep === 4) {
            updateSummaryInputs(true);
        }
    }

    btnNextStep.addEventListener('click', function () {
        if (validateStep(currentStep)) {
            goToStep(currentStep + 1);
            bookingForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    btnPrevStep.addEventListener('click', function () {
        goToStep(currentStep - 1);
        bookingForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    stepItems.forEach(item => {
        item.addEventListener('click', function () {
            const targetStep = parseInt(this.dataset.stepTarget, 10);
            if (targetStep < currentStep) {
                goToStep(targetStep);
                return;
            }
            for (let s = currentStep; s < targetStep; s++) {
                if (!validateStep(s)) return;
            }
            goToStep(targetStep);
        });
    });

    updateAuditoriumPreview();
    updateSummarySchedule();
    if (eventNameInput.value.trim() !== '' || organizationInput.value.trim() !== '') {
        updateSummaryInputs(false);
    }

    const initialWizardStep = Number(bookingForm.dataset.initialWizardStep || 1);
    goToStep(initialWizardStep);

    bookingForm.addEventListener('submit', function (event) {
        if (!validateBookingDateSelection() || !bookingDateInput.value) {
            event.preventDefault();
            goToStep(1);
            bookingDateWarning.style.display = 'block';
            bookingDateWarning.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (!startTimeInput.value || !endTimeInput.value) {
            event.preventDefault();
            goToStep(1);
            sessionError.style.display = 'block';
            sessionError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
</script>

@endsection
@extends('layouts.panel')

@section('panel')
@php
    $isReport = true;
    $statusOptions = [
        'Disetujui' => 'Disetujui',
        'Ditolak' => 'Ditolak',
        'Perlu Revisi' => 'Perlu Revisi',
        'Dibatalkan' => 'Dibatalkan',
    ];

    $statusClasses = [
        'Disetujui' => 'st-approved',
        'Ditolak' => 'st-rejected',
        'Perlu Revisi' => 'st-revision',
        'Dibatalkan' => 'st-cancelled',
    ];

    $formatBookingCode = function ($booking) {
        return 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
    };

    $formatSessionRange = function ($booking) {
        return $booking->session_display;
    };

    $drawerItems = $bookings->getCollection()
        ->concat($extraDrawerBookings ?? collect())
        ->where('status', '!=', 'Pending')
        ->unique('id');
@endphp

<style>
.booking-page {
    --bp-ink: #163626;
    --bp-muted: #4c6456;
    --bp-subtle: #64786c;
    --bp-line: rgba(22, 54, 38, .09);
    --bp-green: #1f7a49;
    --bp-green-mid: #237c4d;
    --bp-glass-bg: linear-gradient(
        145deg,
        rgba(255, 255, 255, .68) 0%,
        rgba(255, 255, 255, .42) 100%
    );
    --bp-glass-border: 1px solid rgba(255, 255, 255, .55);
    --bp-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
    color: var(--bp-ink);
    width: 100%;
    box-sizing: border-box;
}

.booking-page,
.booking-page button,
.booking-page input,
.booking-page select,
.booking-page textarea,
.sipadu-booking-panel,
.sipadu-booking-panel button,
.sipadu-booking-modal,
.sipadu-booking-modal button,
.sipadu-booking-modal textarea {
    font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

/* Cegah ikon SVG pagination / lucide membengkak di dalam area halaman */
.booking-page svg {
    max-width: 100%;
    max-height: 100%;
}

/* PAGE HEADER */
.booking-page .bp-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 18px;
    margin: 0 0 22px;
}

.booking-page .bp-heading h1 {
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.03em;
    margin: 0;
    color: var(--bp-ink);
}

.booking-page .bp-heading p {
    margin: 6px 0 0;
    color: var(--bp-muted);
    font-size: 13px;
    line-height: 1.55;
}

/* KONTAINER RENTANG TANGGAL, RESET & UNDUH FILE */
.booking-page .reports-top-bar {
    background: var(--bp-glass-bg);
    backdrop-filter: blur(18px) saturate(150%);
    -webkit-backdrop-filter: blur(18px) saturate(150%);
    border: var(--bp-glass-border);
    box-shadow: var(--bp-glass-shadow);
    border-radius: 16px;
    padding: 16px 18px;
    margin-bottom: 18px;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
}

.booking-page .reports-date-controls {
    display: flex;
    align-items: flex-end;
    gap: 12px;
    flex-wrap: wrap;
    flex: 1 1 auto;
    min-width: 0;
}

.booking-page .reports-date-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    flex: 0 0 176px;
}

.booking-page .reports-date-field label {
    font-size: 10.5px;
    font-weight: 700;
    color: var(--bp-muted);
    padding-left: 2px;
}

.booking-page .bp-filter {
    height: 40px;
    padding: 0 12px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 12px;
    background: rgba(255, 255, 255, .82);
    color: var(--bp-ink);
    font-size: 12.5px;
    font-weight: 600;
    width: 100%;
    box-sizing: border-box;
    transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
}

.booking-page .bp-filter:focus,
.booking-page .reports-search-field input:focus {
    background: #fff;
    border-color: var(--bp-green);
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
    outline: none;
}

.booking-page .bp-reset-btn {
    height: 40px;
    padding: 0 14px;
    border-radius: 12px;
    border: 1px solid rgba(22, 54, 38, .14);
    background: rgba(255, 255, 255, .82);
    color: var(--bp-muted);
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    white-space: nowrap;
    flex-shrink: 0;
    box-sizing: border-box;
    transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
}

.booking-page .bp-reset-btn svg {
    width: 14px;
    height: 14px;
}

.booking-page .bp-reset-btn:hover {
    background: #ffffff;
    border-color: rgba(31, 122, 73, .32);
    color: var(--bp-green);
    transform: translateY(-1px);
}

.booking-page .reports-download-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

/* TOMBOL DOWNLOAD DATA */
.booking-page .bp-download-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 40px;
    padding: 0 15px;
    border-radius: 12px;
    background: #1f7a49;
    color: #ffffff !important;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none !important;
    border: 1px solid rgba(255, 255, 255, .28);
    box-shadow: none;
    box-sizing: border-box;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background .18s ease, transform .18s ease;
}

.booking-page .bp-download-btn:hover {
    background: #176139;
    transform: translateY(-1px);
    box-shadow: none;
}

.booking-page .bp-download-btn svg {
    width: 15px;
    height: 15px;
}

.booking-page .reports-download-actions .reports-pdf-btn {
    background: #b83232;
    box-shadow: none;
}

.booking-page .reports-download-actions .reports-pdf-btn:hover {
    background: #992727;
    box-shadow: none;
}

/* ALERT BANNERS */
.booking-page .bp-alert {
    border-radius: 14px;
    padding: 13px 16px;
    margin-bottom: 16px;
    font-size: 12.5px;
}

.booking-page .bp-alert.is-error {
    background: rgba(254, 226, 226, .88);
    color: #991b1b;
    border: 1px solid rgba(248, 113, 113, .35);
}

.booking-page .bp-alert.is-success {
    background: rgba(220, 252, 231, .88);
    color: #166534;
    border: 1px solid rgba(74, 222, 128, .35);
    font-weight: 600;
}

/* MAIN TABLE CARD */
.booking-page .bp-card {
    background: var(--bp-glass-bg);
    backdrop-filter: blur(18px) saturate(150%);
    -webkit-backdrop-filter: blur(18px) saturate(150%);
    border: var(--bp-glass-border);
    box-shadow: var(--bp-glass-shadow);
    border-radius: 16px;
    overflow: hidden;
}


.booking-page #resetBookingFilter, .booking-page .reports-inline-reset { border: 1px solid rgba(31, 122, 73, .24); background: rgba(255, 255, 255, .88); color: #1f7a49; }
.booking-page #resetBookingFilter svg, .booking-page #resetBookingFilter span, .booking-page .reports-inline-reset svg, .booking-page .reports-inline-reset span { color: #1f7a49; }
.booking-page #resetBookingFilter:hover, .booking-page .reports-inline-reset:hover { background: #fff; border-color: rgba(31, 122, 73, .32); color: #1f7a49; transform: translateY(-1px); }

/* TOOLBAR SEARCHBAR & TANGGAL DI DALAM CARD */
.booking-page .reports-filter-toolbar {
    padding: 16px 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    border-bottom: 1px solid var(--bp-line);
    background: rgba(255, 255, 255, .25);
}

.booking-page .reports-search-field {
    position: relative;
    flex: 1 1 280px;
    min-width: 0;
}

.booking-page .reports-inline-date-field {
    flex: 0 0 185px;
    min-width: 0;
}

.booking-page .reports-inline-date-field .bp-filter {
    cursor: pointer;
}

.booking-page .reports-search-input-wrap {
    position: relative;
}

.booking-page .reports-search-field input {
    width: 100%;
    height: 40px;
    padding: 0 34px 0 38px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 12px;
    background: rgba(255, 255, 255, .82);
    color: var(--bp-ink);
    font-size: 12.5px;
    font-weight: 500;
    outline: none;
    box-sizing: border-box;
    transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
}

.booking-page .bp-search-clear {
    position: absolute;
    right: 9px;
    top: 50%;
    transform: translateY(-50%);
    width: 22px;
    height: 22px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: rgba(22, 54, 38, .08);
    color: var(--bp-muted);
    line-height: 0;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background .18s ease, color .18s ease;
}

.booking-page .bp-search-clear.show {
    display: inline-flex;
}

.booking-page .bp-search-clear svg {
    width: 13px;
    height: 13px;
    display: block;
}

.booking-page .bp-search-clear:hover {
    background: rgba(31, 122, 73, .16);
    color: var(--bp-green);
}

.booking-page .bp-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--bp-subtle);
    display: inline-flex;
    pointer-events: none;
}

.booking-page .bp-search-icon svg {
    width: 16px;
    height: 16px;
}

/* STATUS FILTER TABS */
.booking-page .bp-tabs {
    display: flex;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
    padding: 0 18px;
    border-bottom: 1px solid rgba(22, 54, 38, .12);
    background: rgba(255, 255, 255, .18);
}

.booking-page .bp-tab {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 14px 16px;
    margin: 0;
    border: 0;
    border-bottom: 2.5px solid transparent;
    font-size: 13px;
    font-weight: 500;
    color: var(--bp-muted);
    white-space: nowrap;
    text-decoration: none;
    transition: color .2s ease, border-color .2s ease;
}

.booking-page .bp-tab:hover:not(.active) {
    color: var(--bp-ink);
}

.booking-page .bp-tab.active {
    color: var(--bp-ink);
    font-weight: 700;
    border-bottom-color: #237c4d;
}

.booking-page .bp-tab span {
    font-size: 12px;
    font-weight: 600;
    color: var(--bp-subtle);
}

.booking-page .bp-tab span::before {
    content: "(";
}

.booking-page .bp-tab span::after {
    content: ")";
}

.booking-page .bp-tab.active span {
    color: #237c4d;
    font-weight: 700;
}

.booking-page .bp-table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    transition: opacity .15s ease;
}

.booking-page .bp-table-wrap.is-loading {
    opacity: .55;
}

/* DROPDOWN TAMPILKAN DATA DI ATAS HEADER TABEL */
.booking-page .bp-table-top-controls {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    padding: 12px 18px;
    background: rgba(255, 255, 255, .25);
    border-bottom: 1px solid var(--bp-line);
}

.booking-page .bp-table-top-controls .bp-per-page {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--bp-muted);
}

.booking-page table {
    width: 100%;
    border-collapse: collapse;
    min-width: 820px;
    font-size: 13px;
}

.booking-page th {
    padding: 13px 20px;
    text-align: left;
    background: rgba(255, 255, 255, .44);
    border-bottom: 1px solid var(--bp-line);
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: .07em;
    text-transform: uppercase;
    color: var(--bp-muted);
    white-space: nowrap;
}

.booking-page td {
    padding: 16px 20px;
    border-bottom: 1px solid rgba(22, 54, 38, .06);
    vertical-align: middle;
    font-size: 12.5px;
    line-height: 1.5;
    color: var(--bp-ink);
    transition: background .18s ease;
}

/* PROPORSI LEBAR SETIAP KOLOM */
.booking-page th:nth-child(1),
.booking-page td:nth-child(1) {
    width: 24%;
}

.booking-page th:nth-child(2),
.booking-page td:nth-child(2) {
    width: 24%;
}

.booking-page th:nth-child(3),
.booking-page td:nth-child(3) {
    width: 30%;
}

/* KOLOM STATUS RATA KIRI SEJAJAR DENGAN HEADER */
.booking-page th:nth-child(4),
.booking-page td:nth-child(4) {
    width: 12%;
    text-align: left;
    white-space: nowrap;
}

/* KOLOM AKSI RATA KANAN & SEJAJAR DENGAN HEADER */
.booking-page th:last-child,
.booking-page td:last-child {
    width: 10%;
    text-align: right;
    white-space: nowrap;
    padding-right: 20px;
}

.booking-page tbody tr:hover td {
    background: rgba(255, 255, 255, .52);
}

.booking-page tbody tr:last-child td {
    border-bottom: 0;
}

.booking-page .bp-primary {
    font-weight: 700;
    color: var(--bp-ink);
    display: block;
    max-width: 280px;
    white-space: normal;
    line-height: 1.45;
    margin-top: 2px;
}

/* KOLOM AKSI MERAPAT KE KANAN TANPA SISA SPACE KOSONG */
.booking-page th:last-child,
.booking-page td:last-child {
    width: 1%;
    white-space: nowrap;
    text-align: right;
    padding-right: 18px;
}

.booking-page tbody tr:hover td {
    background: rgba(255, 255, 255, .52);
}

.booking-page tbody tr:last-child td {
    border-bottom: 0;
}

.booking-page .bp-code,
.sipadu-booking-panel .bp-code {
    font-size: 11px;
    font-weight: 800;
    color: #1f7a49;
    letter-spacing: .02em;
}

.booking-page .bp-primary {
    font-weight: 700;
    color: var(--bp-ink);
    display: block;
    max-width: 240px;
    white-space: normal;
    line-height: 1.45;
    margin-top: 2px;
}

.booking-page .bp-sub {
    display: block;
    color: var(--bp-subtle);
    font-size: 11px;
    font-weight: 500;
    margin-top: 2px;
    line-height: 1.4;
}

/* PASTEL STATUS PILLS */
.bp-status {
    display: inline-flex;
    align-items: center;
    flex-wrap: nowrap;
    flex-shrink: 0;
    width: max-content;
    white-space: nowrap;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
}

.bp-status > span:not(.bp-status-dot) {
    white-space: nowrap;
    flex-shrink: 0;
}

.bp-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
    flex-shrink: 0;
}

.st-approved {
    background: #dcfce7;
    color: #166534;
    border: 1px solid rgba(22, 163, 74, .2);
}

.st-rejected {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid rgba(220, 38, 38, .2);
}

.st-revision {
    background: #ffedd5;
    color: #9a3412;
    border: 1px solid rgba(234, 88, 12, .2);
}

.st-cancelled {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid rgba(71, 85, 105, .18);
}

/* BUTTONS */
.bp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    border: 1px solid transparent;
    border-radius: 11px;
    padding: 9px 14px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
    cursor: pointer;
    text-decoration: none;
    transition: transform .18s ease, background .18s ease, box-shadow .18s ease;
}

.bp-btn svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
}

.bp-btn:hover {
    transform: translateY(-1px);
}

.bp-btn:disabled {
    cursor: not-allowed;
    transform: none;
    opacity: .55;
}

.bp-view {
    background: #e3f5ea;
    border-color: rgba(31, 122, 73, .22);
    color: #1f7a49;
}

.bp-view:hover {
    background: #d1eedc;
    border-color: rgba(31, 122, 73, .34);
    color: #155934;
}

.bp-approve {
    background: #1f7a49;
    color: #fff;
    box-shadow: none;
}

.bp-approve:hover {
    background: #176139;
    box-shadow: none;
}

.bp-reject {
    background: #fee2e2;
    border-color: rgba(220, 38, 38, .22);
    color: #b91c1c;
}

.bp-reject:hover {
    background: #fecaca;
}

.bp-revision {
    background: #fef3c7;
    border-color: rgba(217, 119, 6, .24);
    color: #92400e;
}

.bp-revision:hover {
    background: #fde68a;
}

.booking-page .bp-empty {
    padding: 46px 20px;
    text-align: center;
    color: var(--bp-muted);
    font-size: 13px;
}

.booking-page .bp-empty-icon {
    width: 46px;
    height: 46px;
    margin: 0 auto 10px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    background: rgba(33, 128, 77, .12);
    color: var(--bp-green);
}

/* PAGINATION & DROPDOWN TAMPILKAN X DATA */
.booking-page .bp-pagination {
    padding: 14px 18px;
    border-top: 1px solid var(--bp-line);
    background: rgba(255, 255, 255, .25);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.booking-page .bp-per-page {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--bp-muted);
}

.booking-page .bp-per-page select {
    height: 32px;
    padding: 0 28px 0 10px;
    border-radius: 9px;
    border: 1px solid rgba(22, 54, 38, .14);
    background-color: #ffffff;
    color: var(--bp-ink);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    outline: none;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%234c6456' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 8px center;
    background-size: 13px 13px;
    transition: border-color .18s ease, box-shadow .18s ease;
}

.booking-page .bp-per-page select:hover,
.booking-page .bp-per-page select:focus {
    border-color: var(--bp-green);
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
}

.booking-page .bp-pagination-info {
    font-size: 12.5px;
    font-weight: 500;
    color: var(--bp-muted);
}

.booking-page .bp-pagination-nav {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
}

.booking-page .bp-page-btn {
    min-width: 32px;
    height: 32px;
    padding: 0 9px;
    border-radius: 9px;
    border: 1px solid rgba(22, 54, 38, .10);
    background: #ffffff;
    color: var(--bp-ink);
    font-size: 12px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    box-shadow: none;
    transition: background .18s ease, color .18s ease, border-color .18s ease;
    box-sizing: border-box;
    user-select: none;
}

.booking-page .bp-page-btn svg {
    width: 14px;
    height: 14px;
}

.booking-page a.bp-page-btn:hover {
    background: #f2f8f4;
    border-color: rgba(31, 122, 73, .32);
    color: var(--bp-green);
}

.booking-page .bp-page-btn.is-active {
    background: #1f7a49;
    border-color: #1f7a49;
    color: #ffffff;
    font-weight: 700;
    box-shadow: none;
    cursor: default;
}

.booking-page .bp-page-btn.is-disabled {
    opacity: .42;
    cursor: not-allowed;
    background: rgba(255, 255, 255, .65);
    box-shadow: none;
}

.booking-page .bp-page-btn.is-dots {
    cursor: default;
    color: var(--bp-muted);
}

.booking-page .bp-detail-open {
    width: max-content;
    min-width: max-content;
    min-height: 36px;
    padding: 8px 15px;
    border-radius: 11px;
    font-size: 12px;
    white-space: nowrap;
}

.booking-page .bp-conflict-chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-left: 6px;
    padding: 2px 8px;
    border-radius: 999px;
    background: #fef3c7;
    color: #92400e;
    font-size: 10px;
    font-weight: 800;
}

.booking-page .bp-conflict-chip svg {
    width: 11px;
    height: 11px;
}

/* ==========================================================================
   DRAWER TINJAU PENGAJUAN & PRIORITAS + BACKDROP BLUR
   ========================================================================== */
.sipadu-booking-overlay {
    position: fixed;
    inset: 0;
    z-index: 99990;
    background: rgba(12, 28, 19, .36);
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
    display: none;
    overscroll-behavior: contain;
    touch-action: none;
}

.sipadu-booking-overlay.is-open {
    display: block;
}

.sipadu-booking-panel {
    position: fixed;
    top: 12px;
    right: -620px;
    bottom: 12px;
    z-index: 99995;
    width: min(560px, calc(100vw - 24px));
    background: #ffffff;
    border-radius: 20px;
    box-shadow: -14px 0 44px rgba(12, 32, 21, .2);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    visibility: hidden;
    opacity: 0;
    pointer-events: none;
    transition: right .26s cubic-bezier(.22, .61, .36, 1), opacity .2s ease, visibility .2s ease;
    color: #163626;
}

.sipadu-booking-panel.is-open {
    right: 12px;
    visibility: visible;
    opacity: 1;
    pointer-events: auto;
}

.sipadu-booking-panel-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    padding: 20px 22px 15px;
    background: #ffffff;
    border-bottom: 1px solid rgba(22, 54, 38, .08);
    flex-shrink: 0;
}

.sipadu-booking-panel-header h2 {
    margin: 0;
    color: #163626;
    font-size: 17px;
    font-weight: 800;
    letter-spacing: -.02em;
    line-height: 1.25;
}

.sipadu-booking-panel-header p {
    margin: 4px 0 0;
    color: #6b7f73;
    font-size: 11.5px;
    font-weight: 500;
}

.sipadu-booking-panel-close,
.sipadu-pdf-header button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    padding: 0;
    flex-shrink: 0;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 999px;
    background: #ffffff;
    color: #52665a;
    line-height: 0;
    cursor: pointer;
    transition: background .2s ease, color .2s ease;
}

.sipadu-booking-panel-close svg,
.sipadu-pdf-header button svg {
    width: 15px;
    height: 15px;
    display: block;
}

.sipadu-booking-panel-close:hover,
.sipadu-pdf-header button:hover {
    background: #f1f6f2;
    color: #163626;
}

.sipadu-booking-panel-body {
    flex: 1;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 18px 22px 0;
    display: flex;
    flex-direction: column;
    background: #ffffff;
}

.bp-drawer-content {
    flex: 1;
    padding-bottom: 20px;
}

/* KARTU UTAMA PENGAJUAN */
.bp-drawer-summary {
    padding: 18px 18px 16px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 16px;
    background: #ffffff;
    box-shadow: 0 4px 16px rgba(31, 122, 73, .05);
}

.bp-drawer-summary.is-pending {
    border: 1.5px solid #2b8a57;
    box-shadow: 0 6px 20px rgba(31, 122, 73, .08);
}

.bp-drawer-summary-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.bp-drawer-summary h3 {
    margin: 11px 0 4px;
    color: #163626;
    font-size: 17px;
    line-height: 1.35;
    font-weight: 800;
    letter-spacing: -.015em;
}

.bp-drawer-date {
    margin: 0;
    color: #52665a;
    font-size: 12px;
    font-weight: 500;
}

.bp-drawer-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin-top: 12px;
    padding-bottom: 14px;
    border-bottom: 1px solid rgba(22, 54, 38, .08);
}

.bp-drawer-tags span {
    padding: 4px 10px;
    border-radius: 8px;
    background: #f1f6f3;
    color: #2c5e43;
    font-size: 11px;
    font-weight: 700;
}

.bp-drawer-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px 18px;
    padding: 14px 0 16px;
}

.bp-drawer-info-grid small,
.bp-drawer-description small {
    display: block;
    margin-bottom: 2px;
    color: #6b7f73;
    font-size: 11px;
    font-weight: 500;
}

.bp-drawer-info-grid strong {
    display: block;
    color: #163626;
    font-size: 12.5px;
    font-weight: 700;
    line-height: 1.4;
}

.bp-drawer-info-grid span {
    display: block;
    color: #52665a;
    font-size: 11.5px;
    font-weight: 500;
    margin-top: 1px;
}

/* KELENGKAPAN PERIZINAN */
.bp-drawer-check {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 13px 14px;
    border: 1px solid rgba(31, 122, 73, .14);
    border-radius: 12px;
    background: #f2f9f5;
}

.bp-check-icon {
    display: grid;
    place-items: center;
    width: 20px;
    height: 20px;
    margin-top: 1px;
    flex-shrink: 0;
    border-radius: 6px;
    background: #1f7a49;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 800;
}

.bp-check-icon.is-missing {
    background: #d97706;
}

.bp-drawer-check p {
    margin: 0;
    color: #294735;
    font-size: 11.5px;
    line-height: 1.5;
}

.bp-drawer-check p strong {
    color: #163626;
    font-weight: 700;
}

.bp-inline-pdf-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 9px;
    padding: 6px 11px;
    border: 1px solid rgba(31, 122, 73, .28);
    border-radius: 8px;
    background: #ffffff;
    color: #1f7a49;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s ease;
}

.bp-inline-pdf-link:hover {
    background: #e6f4ec;
}

.bp-drawer-description {
    margin-top: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #f6faf7;
    border: 1px solid rgba(22, 54, 38, .08);
}

.bp-drawer-description p {
    margin: 3px 0 0;
    color: #3c5446;
    font-size: 12px;
    line-height: 1.55;
}

/* PENGAJUAN BENTROK */
.bp-conflict-section {
    margin-top: 20px;
}

.bp-conflict-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
}

.bp-conflict-title {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #9a5818;
    font-size: 12.5px;
    font-weight: 800;
}

.bp-conflict-hint {
    color: #64786c;
    font-size: 11px;
    font-weight: 600;
}

.bp-conflict-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.bp-conflict-card {
    padding: 15px 16px;
    border: 1px solid rgba(22, 54, 38, .10);
    border-radius: 14px;
    background: #ffffff;
    transition: border-color .2s ease, box-shadow .2s ease;
}

.bp-conflict-card:hover {
    border-color: rgba(31, 122, 73, .38);
    box-shadow: 0 4px 14px rgba(22, 54, 38, .06);
}

.bp-conflict-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.bp-conflict-code {
    color: #4c6456;
    font-size: 11.5px;
    font-weight: 800;
}

.bp-prioritize-btn {
    border: 0;
    border-radius: 9px;
    background: #1f7a49;
    color: #fff;
    padding: 6px 12px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s ease;
}

.bp-prioritize-btn:hover {
    background: #176139;
}

.bp-conflict-card h4 {
    margin: 10px 0 4px;
    color: #163626;
    font-size: 14px;
    font-weight: 800;
    line-height: 1.4;
}

.bp-conflict-meta {
    margin: 0;
    color: #64786c;
    font-size: 12px;
}

.bp-conflict-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 10px;
}

.bp-conflict-tags span {
    padding: 4px 9px;
    border: 1px solid rgba(22, 54, 38, .10);
    border-radius: 7px;
    background: #f8fbf9;
    color: #4c6456;
    font-size: 10.5px;
    font-weight: 700;
}

/* RIWAYAT KEPUTUSAN - HORIZONTAL STEPPER */
.bp-drawer-history {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid rgba(22, 54, 38, .08);
}
.bp-drawer-history > strong {
    display: block;
    margin-bottom: 16px;
    color: #163626;
    font-size: 12.5px;
}
.bp-history-steps {
    display: flex;
    align-items: flex-start;
    gap: 0;
    overflow-x: auto;
    padding: 2px 2px 8px;
}
.bp-history-step {
    position: relative;
    flex: 1 0 116px;
    min-width: 116px;
    text-align: center;
    padding: 0 7px;
}
.bp-history-step:not(:last-child)::after {
    content: "";
    position: absolute;
    height: 2px;
    border-top: 2px dotted rgba(35, 124, 77, .45);
    top: 12px;
    left: calc(50% + 15px);
    right: calc(-50% + 15px);
}
.bp-history-step-circle {
    position: relative;
    z-index: 1;
    margin: 0 auto 8px;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #dcfce7;
    border: 1px solid rgba(35, 124, 77, .35);
    color: #237c4d;
    font-size: 10px;
    font-weight: 800;
}
.bp-history-step.is-final .bp-history-step-circle {
    background: #237c4d;
    border-color: #237c4d;
    color: #fff;
}
.bp-history-step.is-rejected .bp-history-step-circle {
    background: #fee2e2;
    border-color: #fecaca;
    color: #b91c1c;
}
.bp-history-step-content { min-width: 0; }
.bp-history-step-content span {
    display: block;
    color: #163626;
    font-size: 11px;
    font-weight: 800;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.bp-history-step-content small {
    display: block;
    margin-top: 4px;
    color: #64786c;
    font-size: 10px;
    line-height: 1.35;
}
.bp-history-step-content p {
    margin: 6px 0 0;
    color: #4c6456;
    font-size: 10.5px;
    line-height: 1.45;
    text-align: left;
}
@media (max-width: 640px) {
    .bp-history-step { flex-basis: 108px; min-width: 108px; }
}


/* FOOTER TOMBOL KEPUTUSAN DRAWER */
.bp-drawer-actions {
    position: sticky;
    bottom: 0;
    margin: 0 -22px;
    padding: 14px 22px 18px;
    border-top: 1px solid rgba(22, 54, 38, .08);
    background: #ffffff;
    flex-shrink: 0;
}

.bp-drawer-actions > .bp-btn {
    width: 100%;
    min-height: 42px;
    border-radius: 12px;
    font-size: 12.5px;
    font-weight: 700;
}

.bp-drawer-actions-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 9px;
    margin-top: 9px;
}

.bp-drawer-actions-row .bp-btn {
    min-height: 40px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
}

/* PENAMPIL PDF + BLUR */
.sipadu-pdf-backdrop {
    position: fixed;
    inset: 0;
    z-index: 99997;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: rgba(10, 25, 16, .52);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
}

.sipadu-pdf-backdrop.is-open {
    display: flex;
}

.sipadu-pdf-window {
    display: flex;
    flex-direction: column;
    width: min(1000px, 100%);
    height: min(92vh, 900px);
    overflow: hidden;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 25px 70px rgba(0, 0, 0, .28);
}

.sipadu-pdf-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 13px 18px;
    border-bottom: 1px solid rgba(22, 54, 38, .09);
    color: #163626;
    font-size: 13.5px;
}

.sipadu-pdf-window iframe {
    flex: 1;
    width: 100%;
    min-height: 0;
    border: 0;
    background: #eef1ef;
}

/* MODAL KEPUTUSAN + BLUR */
.sipadu-decision-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(16, 34, 25, .48);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 18px;
}

.sipadu-decision-backdrop.is-open {
    display: flex;
}

.sipadu-booking-modal {
    width: min(520px, 100%);
    max-height: 90vh;
    overflow-y: auto;
    background: #fff;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 25px 70px rgba(7, 27, 16, .25);
    color: #163626;
}

.sipadu-booking-modal h3 {
    font-size: 17px;
    font-weight: 800;
    margin: 0 0 8px;
    color: #163626;
}

.sipadu-booking-modal p {
    font-size: 12.5px;
    color: #4c6456;
    line-height: 1.6;
}

.sipadu-booking-modal label {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    margin: 14px 0 6px;
    color: #163626;
}

.sipadu-booking-modal textarea {
    width: 100%;
    border: 1px solid rgba(22, 54, 38, .15);
    border-radius: 12px;
    padding: 11px 12px;
    font-size: 12.5px;
    min-height: 86px;
    resize: vertical;
    outline: none;
    box-sizing: border-box;
}

.sipadu-booking-modal textarea:focus {
    border-color: #1f7a49;
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
}

.bp-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 18px;
}

.sipadu-booking-modal .bp-confirm {
    background: #1f7a49;
    color: #fff;
}

.sipadu-booking-modal .bp-confirm:hover {
    background: #176139;
}

.sipadu-booking-modal .bp-cancel {
    background: #eef2ef;
    color: #3c5446;
}

/* KUNCI SCROLL & SEMBUNYIKAN SCROLLBAR SAAT DRAWER TERBUKA */
html.bp-drawer-open,
body.bp-drawer-open {
    overflow: hidden !important;
    height: 100% !important;
    overscroll-behavior: none !important;
    scrollbar-width: none !important;
}

html.bp-drawer-open::-webkit-scrollbar,
body.bp-drawer-open::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}

.bp-scroll-locked {
    overflow: hidden !important;
    overscroll-behavior: none !important;
    scrollbar-width: none !important;
}

.bp-scroll-locked::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}

/* RESPONSIVE */
@media (max-width: 960px) {
    .booking-page .reports-top-bar {
        align-items: stretch;
    }

    .booking-page .reports-date-controls {
        flex: 1 1 100%;
    }

    .booking-page .reports-date-field {
        flex: 1 1 160px;
    }

    .booking-page .reports-download-actions {
        width: 100%;
        justify-content: flex-end;
    }
}

@media (max-width: 768px) {
    .booking-page .bp-heading {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 650px) {
    .booking-page .reports-date-field {
        flex: 1 1 calc(50% - 6px);
    }

    .booking-page .bp-reset-btn {
        flex: 1 1 100%;
    }

    .booking-page .reports-download-actions {
        width: 100%;
    }

    .booking-page .reports-download-actions .bp-download-btn {
        flex: 1;
        justify-content: center;
    }

    .booking-page .reports-search-field,
    .booking-page .reports-inline-date-field {
        flex: 1 1 100%;
    }
}

@media (max-width: 600px) {
    .sipadu-booking-panel {
        top: 0;
        bottom: 0;
        width: 100vw;
        border-radius: 0;
    }

    .sipadu-booking-panel.is-open {
        right: 0;
    }

    .sipadu-booking-panel-header {
        padding: 15px 17px;
    }

    .sipadu-booking-panel-body {
        padding: 16px 16px 0;
    }

    .bp-drawer-actions {
        margin: 0 -16px;
        padding: 13px 16px 18px;
    }

    .sipadu-pdf-backdrop {
        padding: 8px;
    }

    .sipadu-pdf-window {
        height: 96vh;
        border-radius: 12px;
    }
}

@media (max-width: 520px) {
    .booking-page .bp-heading h1 {
        font-size: 21px;
    }
}

/* Softer and roomier detail panel */
.sipadu-booking-panel { width: min(560px, calc(100vw - 24px)); border-radius: 20px; }
.bp-drawer-summary { padding: 20px; border-radius: 18px; box-shadow: 0 3px 14px rgba(31,122,73,.035); }
.bp-drawer-info-grid { gap: 18px 22px; }
.bp-drawer-info-grid > div { min-width: 0; padding: 2px 0; }
.bp-drawer-tags span { border-radius: 9px; padding: 6px 11px; font-weight: 600; }
.bp-check-icon { border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; }
.bp-soft-arrow { width: 14px; height: 14px; vertical-align: -2px; opacity: .72; stroke-width: 1.6; }
.bp-soft-status-icon { width: 15px; height: 15px; stroke-width: 1.7; }
.bp-inline-pdf-link { display: inline-flex; align-items: center; gap: 5px; }
.bp-drawer-description, .bp-drawer-check, .bp-history-item { border-radius: 14px; }
@media (max-width: 560px) { .sipadu-booking-panel-header { padding: 17px 18px 14px; } .sipadu-booking-panel-body { padding: 16px 16px 10px; } .bp-drawer-info-grid { grid-template-columns: 1fr; gap: 13px; } }
/* Detail button mengikuti gaya soft-green Data Pengguna */
.booking-page .bp-detail-open {
    display: inline-flex; align-items: center; justify-content: center; gap: 7px;
    min-height: 34px; padding: 8px 13px; border: 1px solid rgba(22,163,74,.24);
    border-radius: 9px; background: #dcfce7; color: #166534; font-size: 12px;
    font-weight: 700; cursor: pointer; box-shadow: none !important; transition: background .18s ease, color .18s ease;
}
.booking-page .bp-detail-open:hover { background: #bbf7d0; color: #14532d; transform: none; box-shadow: none !important; }
.booking-page .bp-detail-open svg { width: 15px; height: 15px; }
.bp-request-detail-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 12px; margin-top: 14px; }
.bp-request-detail-row { min-width: 0; padding: 12px 14px; border: 1px solid rgba(22,54,38,.08); border-radius: 12px; background: rgba(255,255,255,.78); }
.bp-request-detail-row:nth-child(7) { grid-column: 1 / -1; min-height: 0; height: auto; }
.bp-request-detail-row small { display:block; margin-bottom:4px; color:#64786c; font-size:11px; font-weight:700; }
.bp-request-detail-row strong, .bp-request-detail-row p { display:block; margin:0; color:#163626; font-size:13px; font-weight:700; line-height:1.55; overflow-wrap:anywhere; white-space:pre-wrap; }
.bp-request-detail-row .bp-detail-secondary { margin-top:4px; color:#5c7265; font-size:12px; font-weight:500; }
.bp-request-documents { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:12px; }
.bp-request-document { display:flex; flex-direction:column; gap:6px; padding:12px 14px; border:1px solid rgba(22,54,38,.08); border-radius:12px; background:rgba(255,255,255,.78); }
.bp-request-document small { color:#64786c; font-size:11px; font-weight:700; }
.bp-request-document strong { color:#163626; font-size:13px; overflow-wrap:anywhere; }
.bp-request-document button { display:inline-flex; align-items:center; gap:6px; width:max-content; border:0; background:transparent; color:#237c4d; padding:0; font-size:12px; font-weight:700; cursor:pointer; box-shadow:none !important; }
.bp-request-document button svg { width:14px; height:14px; }
.bp-history-item span { display:block; }
.bp-history-item .bp-soft-arrow { display:none !important; }
@media (max-width:600px) { .bp-request-documents, .bp-request-detail-list { grid-template-columns:1fr; } .bp-request-detail-row:nth-child(7) { grid-column:auto; min-height:0; height:auto; } }

</style>

<div class="booking-page">

    {{-- HEADER --}}
    <div class="bp-heading">
        <div>
            <h1>Laporan Riwayat Peminjaman</h1>
            <p>Riwayat peminjaman auditorium yang telah diproses (Disetujui, Ditolak, Perlu Revisi, dan Dibatalkan).</p>
        </div>
    </div>

    {{-- KONTAINER RENTANG TANGGAL, RESET, UNDUH CSV & UNDUH PDF --}}
    <form method="GET" action="{{ route('admin.reports') }}" class="reports-top-bar" id="bookingFilterForm">
        @if(request('status') && request('status') !== 'Pending')
            <input type="hidden" name="status" id="reportStatusInput" value="{{ request('status') }}">
        @endif

        <div class="reports-date-controls">
            <div class="reports-date-field">
                <label for="reportStartDate">Tanggal Awal</label>
                <input class="bp-filter" type="date" name="start_date" id="reportStartDate" value="{{ request('start_date') }}" aria-label="Tanggal awal peminjaman">
            </div>

            <div class="reports-date-field">
                <label for="reportEndDate">Tanggal Akhir</label>
                <input class="bp-filter" type="date" name="end_date" id="reportEndDate" value="{{ request('end_date') }}" aria-label="Tanggal akhir peminjaman">
            </div>

            <a class="bp-reset-btn" href="{{ route('admin.reports') }}" id="resetBookingFilter" title="Reset filter tanggal dan pencarian">
                <i data-lucide="rotate-ccw"></i>
                <span>Reset</span>
            </a>
        </div>

        <div class="reports-download-actions" id="reportsExportBar">
            <a href="{{ route('admin.reports.export', request()->query()) }}" class="bp-download-btn" id="exportBookingBtn" title="Unduh file CSV sesuai filter">
                <i data-lucide="file-spreadsheet"></i>
                <span>Unduh CSV</span>
            </a>
            <a href="{{ route('admin.reports.pdf', request()->query()) }}" class="bp-download-btn reports-pdf-btn" id="exportBookingPdfBtn" title="Unduh file PDF sesuai filter">
                <i data-lucide="file-text"></i>
                <span>Unduh PDF</span>
            </a>
        </div>
    </form>

    {{-- PESAN VALIDASI --}}
    @if($errors->any())
        <div class="bp-alert is-error">
            <strong>Pengajuan belum dapat diproses.</strong>
            <ul style="margin:6px 0 0 18px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('success'))
        <div class="bp-alert is-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- KARTU LAPORAN --}}
    <div class="bp-card">

        {{-- FILTER PENCARIAN & TANGGAL --}}
        <div class="reports-filter-toolbar">
            <div class="reports-search-field">
                <div class="reports-search-input-wrap">
                    <span class="bp-search-icon"><i data-lucide="search"></i></span>
                    <input type="text" name="q" form="bookingFilterForm" id="bookingSearchInput" value="{{ request('q') }}"
                        placeholder="Cari kegiatan, peminjam, atau organisasi..." autocomplete="off">
                    <button type="button" class="bp-search-clear {{ request('q') ? 'show' : '' }}"
                        id="clearBookingSearch" aria-label="Hapus pencarian">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="reports-inline-date-field">
                <input
                    class="bp-filter"
                    type="date"
                    name="date"
                    form="bookingFilterForm"
                    id="bookingDateInput"
                    value="{{ request('date', (request('start_date') && request('start_date') === request('end_date')) ? request('start_date') : '') }}"
                    aria-label="Filter tanggal peminjaman"
                    title="Pilih tanggal untuk langsung menampilkan data"
                >
            </div>
            <a class="bp-reset-btn reports-inline-reset" href="{{ route('admin.reports', request()->except('q', 'date', 'page')) }}" id="resetReportSearchDate" title="Reset pencarian dan tanggal">
                <i data-lucide="rotate-ccw"></i>
                <span>Reset</span>
            </a>
        </div>

        {{-- TAB STATUS (TANPA PENDING) --}}
        @php
            $historyTotal = ($stats['approved'] ?? 0)
                + ($stats['rejected'] ?? 0)
                + ($stats['revision'] ?? 0)
                + ($stats['cancelled'] ?? 0);
        @endphp
        <div class="bp-tabs" id="bookingStatusTabs">
            <a
                class="bp-tab {{ !request('status') || request('status') === 'Pending' ? 'active' : '' }}"
                href="{{ route('admin.reports', request()->except('status', 'page')) }}"
            >
                Semua <span>{{ $historyTotal }}</span>
            </a>

            <a
                class="bp-tab {{ request('status') === 'Disetujui' ? 'active' : '' }}"
                href="{{ route('admin.reports', array_merge(request()->except('page'), ['status' => 'Disetujui'])) }}"
            >
                Disetujui <span>{{ $stats['approved'] ?? 0 }}</span>
            </a>

            <a
                class="bp-tab {{ request('status') === 'Ditolak' ? 'active' : '' }}"
                href="{{ route('admin.reports', array_merge(request()->except('page'), ['status' => 'Ditolak'])) }}"
            >
                Ditolak <span>{{ $stats['rejected'] ?? 0 }}</span>
            </a>

            <a
                class="bp-tab {{ request('status') === 'Perlu Revisi' ? 'active' : '' }}"
                href="{{ route('admin.reports', array_merge(request()->except('page'), ['status' => 'Perlu Revisi'])) }}"
            >
                Perlu Revisi <span>{{ $stats['revision'] ?? 0 }}</span>
            </a>

            <a
                class="bp-tab {{ request('status') === 'Dibatalkan' ? 'active' : '' }}"
                href="{{ route('admin.reports', array_merge(request()->except('page'), ['status' => 'Dibatalkan'])) }}"
            >
                Dibatalkan <span>{{ $stats['cancelled'] ?? 0 }}</span>
            </a>
        </div>

        {{-- DROPDOWN TAMPILKAN X DATA DI ATAS HEADER TABEL --}}
        <div class="bp-table-top-controls" id="bookingTableTopControls">
            @if($bookings->total() > 0)
                <div class="bp-per-page">
                    <label for="bookingPerPageSelect">Tampilkan</label>
                    <select id="bookingPerPageSelect" name="per_page" aria-label="Jumlah data per halaman">
                        @foreach([5, 10, 15, 25, 50, 100] as $opt)
                            <option value="{{ $opt }}" {{ (int) request('per_page', $bookings->perPage()) === $opt ? 'selected' : '' }}>
                                {{ $opt }}
                            </option>
                        @endforeach
                    </select>
                    <span>data</span>
                </div>
            @endif
        </div>

        {{-- DAFTAR PENGAJUAN --}}
        <div class="bp-table-wrap" id="bookingTableWrap">
            <table>
                <thead>
                    <tr>
                        <th>Pengajuan</th>
                        <th>Peminjam</th>
                        <th>Auditorium & Jadwal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                @forelse($bookings as $b)
                    @php
                        $statusClass = $statusClasses[$b->status] ?? 'st-cancelled';
                        $bookingCode = $formatBookingCode($b);
                        $conflicts = $b->relationLoaded('conflicts') ? $b->conflicts : collect();
                        $conflictCount = $conflicts->count();
                    @endphp

                    <tr>
                        <td>
                            <span class="bp-code">{{ $bookingCode }}</span>
                            @if($conflictCount > 0)
                                <span class="bp-conflict-chip">
                                    <i data-lucide="alert-triangle"></i>
                                    {{ $conflictCount + 1 }} Bentrok
                                </span>
                            @endif
                            <span class="bp-sub">
                                {{ $b->created_at->format('d M Y, H:i') }}
                            </span>
                            <span class="bp-primary">{{ $b->event_name }}</span>
                        </td>

                        <td>
                            <span class="bp-primary">{{ $b->user->name }}</span>
                            <span class="bp-sub">{{ $b->organization }}</span>
                        </td>

                        <td>
                            <span class="bp-primary">{{ $b->auditorium->name }}</span>
                            <span class="bp-sub">
                                {{ $b->booking_date->translatedFormat('d M Y') }},
                                {{ $formatSessionRange($b) }}
                            </span>
                        </td>

                        <td>
                            <span class="bp-status {{ $statusClass }}">
                                <span class="bp-status-dot"></span>
                                {{ $b->status }}
                            </span>
                        </td>

                        <td>
                            <button
                                type="button"
                                class="up-btn detail bp-detail-open"
                                data-open-drawer="{{ $b->id }}"
                                data-booking-subtitle="{{ $bookingCode }}"
                            >
                                <i data-lucide="eye"></i>
                                Detail
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; width: auto; white-space: normal;">
                            <div class="bp-empty">
                                <div class="bp-empty-icon">
                                    <i data-lucide="inbox"></i>
                                </div>
                                <strong>Tidak ada pengajuan ditemukan</strong>
                                <div style="margin-top:5px">
                                    Coba ubah kata kunci atau rentang tanggal pencarian.
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION & DROPDOWN TAMPILKAN X DATA --}}
        @php
            $paginator = $bookings->withQueryString();
            $currentPage = $paginator->currentPage();
            $lastPage = $paginator->lastPage();
            $currentPerPage = (int) request('per_page', $paginator->perPage() ?: 10);
            $perPageOptions = [5, 10, 15, 25, 50, 100];
            $pageItems = [];

            if ($lastPage <= 5) {
                $pageItems = range(1, max(1, $lastPage));
            } else {
                $pageItems[] = 1;
                if ($currentPage > 3) {
                    $pageItems[] = '...';
                }

                $startPage = $currentPage <= 3 ? 2 : max(2, $currentPage - 1);
                $endPage = $currentPage <= 3 ? 3 : min($lastPage - 1, $currentPage + 1);

                for ($p = $startPage; $p <= $endPage; $p++) {
                    $pageItems[] = $p;
                }

                if ($currentPage < $lastPage - 2) {
                    $pageItems[] = '...';
                }
                $pageItems[] = $lastPage;
            }
        @endphp

        <div class="bp-pagination" id="bookingPagination">
            @if($paginator->total() > 0)
                <div class="bp-pagination-info">
                    Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
                </div>

                <nav class="bp-pagination-nav" aria-label="Navigasi Halaman">
                    @if($paginator->onFirstPage())
                        <span class="bp-page-btn is-disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                        </span>
                    @else
                        <a class="bp-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                        </a>
                    @endif

                    @foreach($pageItems as $itemPage)
                        @if($itemPage === '...')
                            <span class="bp-page-btn is-dots">...</span>
                        @elseif($itemPage === $currentPage)
                            <span class="bp-page-btn is-active" aria-current="page">{{ $itemPage }}</span>
                        @else
                            <a class="bp-page-btn" href="{{ $paginator->url($itemPage) }}">{{ $itemPage }}</a>
                        @endif
                    @endforeach

                    @if($paginator->hasMorePages())
                        <a class="bp-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </a>
                    @else
                        <span class="bp-page-btn is-disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </span>
                    @endif
                </nav>
            @endif
        </div>
    </div>

    {{-- TEMPLATE PANEL TINJAUAN & PRIORITAS --}}
    <div id="bpDrawerTemplates">
        @foreach($drawerItems as $item)
            @php
                $itemStatusClass = $statusClasses[$item->status] ?? 'st-cancelled';
                $itemCode = $formatBookingCode($item);
                $itemSession = $formatSessionRange($item);
                $itemConflicts = $item->relationLoaded('conflicts') ? $item->conflicts : collect();
                $totalConflicts = $itemConflicts->count();
            @endphp

            <template id="booking-drawer-{{ $item->id }}">
                <div class="bp-drawer-content">
                    {{-- KARTU UTAMA PENGAJUAN --}}
                    <div class="bp-drawer-summary {{ $item->status === 'Pending' ? 'is-pending' : '' }}">
                        <div class="bp-drawer-summary-top">
                            <span class="bp-code">
                                {{ $itemCode }}
                            </span>
                            <span class="bp-status {{ $itemStatusClass }}">
                                <span class="bp-status-dot"></span>
                                {{ $item->status === 'Pending' ? 'Pending' : $item->status }}
                            </span>
                        </div>

                        <h3>{{ $item->event_name }}</h3>
                        <p class="bp-drawer-date">
                            {{ $item->booking_date->translatedFormat('d M Y') }} / {{ $itemSession }}
                        </p>


                        <div class="bp-request-detail-list">
                            <div class="bp-request-detail-row"><small>Nama Peminjam</small><strong>{{ $item->user->name ?? '—' }}</strong><span class="bp-detail-secondary">{{ $item->user->email ?? '—' }}</span></div>
                            <div class="bp-request-detail-row"><small>Nomor Telepon</small><strong>{{ $item->user->phone ?? '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Organisasi / Instansi</small><strong>{{ $item->organization ?: '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Auditorium</small><strong>{{ $item->auditorium->name ?? '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Nama Kegiatan</small><strong>{{ $item->event_name ?: '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Tanggal Peminjaman</small><strong>{{ $item->booking_date ? $item->booking_date->translatedFormat('d F Y') : '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Deskripsi Kegiatan</small><p>{{ $item->event_description ?: 'Tidak ada deskripsi kegiatan.' }}</p></div>
                            <div class="bp-request-detail-row"><small>Sesi Peminjaman</small><strong>{{ $itemSession }}</strong></div>
                            <div class="bp-request-detail-row"><small>Nomor Surat</small><strong>{{ $item->surat_number ?: '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Tanggal Pengajuan</small><strong>{{ $item->created_at ? $item->created_at->translatedFormat('d F Y, H:i') : '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Tanggal Surat</small><strong>{{ $item->surat_date ? \Carbon\Carbon::parse($item->surat_date)->translatedFormat('d F Y') : '—' }}</strong></div>
                        </div>

                        <div class="bp-request-documents">
                            <div class="bp-request-document">
                                <small>Surat Permohonan</small>
                                @if($item->surat_path)
                                    <button type="button" data-preview-pdf="{{ route('admin.booking.letter', $item) }}"><i data-lucide="file-text"></i> Pratinjau surat</button>
                                @else
                                    <span class="bp-document-empty">Belum dilampirkan</span>
                                @endif
                            </div>
                            <div class="bp-request-document">
                                <small>Proposal Kegiatan</small>
                                @if($item->proposal_path)
                                    <button type="button" data-preview-pdf="{{ route('admin.booking.proposal', $item) }}"><i data-lucide="file-text"></i> Pratinjau proposal</button>
                                @else
                                    <span class="bp-document-empty">Belum dilampirkan</span>
                                @endif
                            </div>
                        </div>

                        @if($item->admin_note)
                            <div class="bp-request-detail-row" style="margin-top:12px;">
                                <small>Catatan Admin</small>
                                <p>{{ $item->admin_note }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- DAFTAR PENGAJUAN BENTROK PADA SLOT INI --}}
                    @if($totalConflicts > 0)
                        <div class="bp-conflict-section">
                            <div class="bp-conflict-header">
                                <span class="bp-conflict-title">
                                     <i data-lucide="alert-triangle"></i> Total Pengajuan Bentrok di Slot Ini ({{ $totalConflicts + 1 }})
                                </span>
                                <span class="bp-conflict-hint">Pilih yang diprioritaskan</span>
                            </div>

                            <div class="bp-conflict-list">
                                @foreach($itemConflicts as $conflict)
                                    @php
                                        $conflictCode = $formatBookingCode($conflict);
                                        $conflictSession = $formatSessionRange($conflict);
                                    @endphp
                                    <div class="bp-conflict-card">
                                        <div class="bp-conflict-card-top">
                                            <span class="bp-conflict-code">{{ $conflictCode }}</span>

                                            @if($conflict->status === 'Disetujui')
                                                <span class="bp-status st-approved">
                                                    <span class="bp-status-dot"></span>
                                                    Sudah Disetujui
                                                </span>
                                            @endif
                                        </div>

                                        <h4>{{ $conflict->event_name }}</h4>
                                        <p class="bp-conflict-meta">
                                            {{ $conflict->organization }} • {{ $conflictSession }}
                                        </p>

                                        <div class="bp-conflict-tags">
                                            <span>{{ $conflict->organization }}</span>
                                            <span>{{ $conflict->auditorium->name }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- RIWAYAT KEPUTUSAN - STEPS HORIZONTAL --}}
                    @if($item->histories->isNotEmpty())
                        <div class="bp-drawer-history">
                            <strong>Riwayat Keputusan</strong>
                            @php
                                $orderedHistories = $item->histories->sortBy('created_at')->values();
                                $lastHistory = $orderedHistories->last();
                                $finalStatus = strtolower($lastHistory->to_status ?? '');
                            @endphp
                            <div class="bp-history-steps">
                                <div class="bp-history-step">
                                    <div class="bp-history-step-circle">1</div>
                                    <div class="bp-history-step-content">
                                        <span>Pending</span>
                                        <small>{{ $item->created_at ? $item->created_at->format('d/m/Y') . ' · ' . $item->created_at->format('H:i') : '—' }}</small>
                                    </div>
                                </div>
                                @foreach($orderedHistories as $history)
                                    @php
                                        $stepStatus = strtolower($history->to_status ?? '');
                                        $stepClass = in_array($stepStatus, ['ditolak', 'rejected']) ? 'is-rejected' : (in_array($stepStatus, ['disetujui', 'approved', 'dibatalkan', 'cancelled', 'canceled']) ? 'is-final' : '');
                                    @endphp
                                    <div class="bp-history-step {{ $stepClass }}">
                                        <div class="bp-history-step-circle">{{ $loop->iteration + 1 }}</div>
                                        <div class="bp-history-step-content">
                                            <span>{{ $history->to_status }}</span>
                                            <small>{{ $history->created_at->format('d/m/Y') }} · {{ $history->created_at->format('H:i') }}</small>
                                            @if($history->note)
                                                <p>{{ $history->note }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </template>
        @endforeach
    </div>
</div>

{{-- PANEL DETAIL DARI SISI KANAN --}}
<div class="sipadu-booking-overlay" id="bookingOverlay"></div>
<aside class="sipadu-booking-panel" id="bookingPanel" role="dialog" aria-modal="true" aria-labelledby="bookingDrawerTitle">
    <header class="sipadu-booking-panel-header">
        <div>
            <h2 id="bookingDrawerTitle">Tinjau Pengajuan & Prioritas</h2>
            <p id="bookingDrawerSubtitle">Periksa detail pengajuan sebelum mengambil keputusan.</p>
        </div>
        <button type="button" class="sipadu-booking-panel-close" id="closeBookingDrawer" aria-label="Tutup">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
            </svg>
        </button>
    </header>
    <div class="sipadu-booking-panel-body" id="bookingDrawerBody"></div>
</aside>

{{-- PENAMPIL PDF --}}
<div class="sipadu-pdf-backdrop" id="pdfPreviewModal">
    <div class="sipadu-pdf-window" role="dialog" aria-modal="true">
        <header class="sipadu-pdf-header">
            <strong>Pratinjau Surat Permohonan</strong>
            <button type="button" id="closePdfPreview" aria-label="Tutup">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                </svg>
            </button>
        </header>
        <iframe id="pdfPreviewFrame" title="Pratinjau dokumen PDF"></iframe>
    </div>
</div>

{{-- MODAL KEPUTUSAN --}}
<div class="sipadu-decision-backdrop" id="decisionModal" role="dialog" aria-modal="true" aria-labelledby="decisionTitle">
    <div class="sipadu-booking-modal">
        <h3 id="decisionTitle">Konfirmasi Keputusan</h3>

        <p id="decisionDescription">
            Pastikan data pengajuan telah diperiksa sebelum keputusan disimpan.
        </p>

        <form
            method="POST"
            id="decisionForm"
            data-action-base="{{ url('/admin/pengajuan') }}"
        >
            @csrf
            @method('PATCH')

            <input type="hidden" name="status" id="decisionStatus">

            <div id="normalNote">
                <label for="adminNote">Catatan Admin (opsional)</label>
                <textarea
                    name="admin_note"
                    id="adminNote"
                    placeholder="Tambahkan catatan untuk peminjam..."
                ></textarea>
            </div>

            <div id="conflictReason" style="display:none">
                <label for="conflictNote">
                    Alasan penolakan otomatis pengajuan yang bentrok (wajib)
                </label>

                <textarea
                    name="conflict_rejection_reason"
                    id="conflictNote"
                    placeholder="Jelaskan alasan prioritas atau keputusan BUK..."
                ></textarea>

                <p style="margin-top:6px">
                    Pengajuan lain yang menggunakan auditorium dan waktu yang beririsan
                    akan ditolak otomatis setelah pengajuan ini disetujui.
                    Pastikan pertimbangan prioritas sudah dilakukan.
                </p>
            </div>

            <div class="bp-modal-actions">
                <button
                    type="button"
                    class="bp-btn bp-cancel"
                    onclick="closeDecisionModal()"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="bp-btn bp-confirm"
                    id="decisionSubmit"
                >
                    Simpan Keputusan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function hideDuplicateTopPagination() {
        document.querySelectorAll('div, nav, section, footer').forEach(function (el) {
            if (el.id === 'bookingPagination' || el.closest('#bookingPagination')) return;
            if (el.classList.contains('booking-page') || el.classList.contains('bp-card')) return;
            const text = (el.textContent || '').trim();
            if (/^Menampilkan\s+\d+\s*-\s*\d+\s+dari\s+\d+\s+data/i.test(text) && el.querySelectorAll('a, button, span').length <= 8) {
                el.style.display = 'none';
            }
        });
    }

    function lockPageScroll() {
        const html = document.documentElement;
        const body = document.body;

        html.classList.add('bp-drawer-open');
        body.classList.add('bp-drawer-open');

        const pageEl = document.querySelector('.booking-page');
        let parent = pageEl ? pageEl.parentElement : null;
        while (parent && parent !== body && parent !== html) {
            const style = window.getComputedStyle(parent);
            if (/(auto|scroll)/.test(style.overflowY)) {
                parent.classList.add('bp-scroll-locked');
            }
            parent = parent.parentElement;
        }
    }

    function unlockPageScroll() {
        const html = document.documentElement;
        const body = document.body;

        html.classList.remove('bp-drawer-open');
        body.classList.remove('bp-drawer-open');

        document.querySelectorAll('.bp-scroll-locked').forEach(function (el) {
            el.classList.remove('bp-scroll-locked');
        });
    }

    function openBookingDrawer(id, button) {
        const template = document.getElementById('booking-drawer-' + id);
        const overlay = document.getElementById('bookingOverlay');
        const panel = document.getElementById('bookingPanel');
        const body = document.getElementById('bookingDrawerBody');
        const subtitle = document.getElementById('bookingDrawerSubtitle');

        if (!template || !overlay || !panel || !body) return;

        body.innerHTML = template.innerHTML;
        body.scrollTop = 0;
        subtitle.textContent = (button && button.dataset.bookingSubtitle)
            ? button.dataset.bookingSubtitle
            : 'Periksa detail pengajuan sebelum mengambil keputusan.';

        if (window.lucide) {
            window.lucide.createIcons();
        }

        overlay.classList.add('is-open');
        panel.classList.add('is-open');
        lockPageScroll();
    }

    function closeBookingDrawer() {
        const overlay = document.getElementById('bookingOverlay');
        const panel = document.getElementById('bookingPanel');

        overlay?.classList.remove('is-open');
        panel?.classList.remove('is-open');
        unlockPageScroll();
    }

    function openPdfPreview(url) {
        const modal = document.getElementById('pdfPreviewModal');
        const frame = document.getElementById('pdfPreviewFrame');

        frame.src = url;
        modal.classList.add('is-open');
    }

    function closePdfPreview() {
        const modal = document.getElementById('pdfPreviewModal');
        const frame = document.getElementById('pdfPreviewFrame');

        modal.classList.remove('is-open');
        frame.src = 'about:blank';
    }

    function openDecisionModal(id, status, approvedConflicts, pendingConflicts) {
        const modal = document.getElementById('decisionModal');
        const form = document.getElementById('decisionForm');

        const isApprove = status === 'Disetujui';
        const isRevision = status === 'Perlu Revisi';
        const slotLocked = approvedConflicts > 0;

        form.action = form.dataset.actionBase + '/' + id + '/keputusan';

        document.getElementById('decisionStatus').value = status;

        document.getElementById('decisionTitle').textContent = isApprove
            ? (pendingConflicts > 0 ? 'Setujui & Tolak Otomatis (' + pendingConflicts + ' Pengajuan Lain)' : 'Setujui Pengajuan')
            : (isRevision ? 'Minta Revisi Pengajuan' : 'Tolak Pengajuan');

        document.getElementById('decisionDescription').textContent = isRevision
            ? 'Pengajuan akan dikembalikan kepada peminjam untuk diperbaiki. Tuliskan bagian yang perlu direvisi pada catatan admin.'
            : (!isApprove
                ? 'Pengajuan akan ditetapkan sebagai Ditolak. Tambahkan catatan agar peminjam memahami keputusan BUK.'
                : (
                slotLocked
                    ? 'Pengajuan tidak dapat disetujui karena terdapat peminjaman yang sudah disetujui pada waktu yang beririsan.'
                    : (
                        pendingConflicts > 0
                            ? 'Ada ' + pendingConflicts + ' pengajuan lain yang jadwalnya beririsan. Jika dilanjutkan, pengajuan lain tersebut akan ditolak otomatis.'
                            : 'Pengajuan akan ditetapkan sebagai Disetujui dan jadwal auditorium dikunci.'
                    )
            ));

        const conflictReason = document.getElementById('conflictReason');
        const conflictNote = document.getElementById('conflictNote');
        const decisionSubmit = document.getElementById('decisionSubmit');

        document.getElementById('normalNote').style.display = 'block';
        document.getElementById('adminNote').required = isRevision;

        conflictReason.style.display =
            isApprove && pendingConflicts > 0 && !slotLocked
                ? 'block'
                : 'none';

        conflictNote.required =
            isApprove && pendingConflicts > 0 && !slotLocked;

        decisionSubmit.disabled = slotLocked;
        decisionSubmit.style.opacity = slotLocked ? '.45' : '1';

        decisionSubmit.textContent = slotLocked
            ? 'Jadwal Sudah Terkunci'
            : (isRevision ? 'Kirim Permintaan Revisi' : 'Simpan Keputusan');

        document.getElementById('adminNote').value = '';
        conflictNote.value = '';

        modal.classList.add('is-open');
    }

    function closeDecisionModal() {
        document.getElementById('decisionModal').classList.remove('is-open');
    }

    /* LIVE SEARCH, TANGGAL, PER PAGE & RESET TANPA RELOAD HALAMAN */
    (function () {
        const form = document.getElementById('bookingFilterForm');
        const searchInput = document.getElementById('bookingSearchInput');
        const clearBtn = document.getElementById('clearBookingSearch');
        const inlineDateInput = document.getElementById('bookingDateInput');
        const startDateInput = document.getElementById('reportStartDate');
        const endDateInput = document.getElementById('reportEndDate');
        const resetBtn = document.getElementById('resetBookingFilter');
        const tableWrap = document.getElementById('bookingTableWrap');
        const tabsWrap = document.getElementById('bookingStatusTabs');
        const exportBar = document.getElementById('reportsExportBar');
        const paginationWrap = document.getElementById('bookingPagination');
        const templatesWrap = document.getElementById('bpDrawerTemplates');
        const exportBtn = document.getElementById('exportBookingBtn');

        if (!form || !searchInput || !tableWrap) return;

        let debounceTimer = null;
        let activeController = null;

        function toggleClearButton() {
            if (!clearBtn) return;
            clearBtn.classList.toggle('show', searchInput.value.trim().length > 0);
        }

        function buildFilterUrl(ignoreStatus = false) {
            const url = new URL(form.action, window.location.origin);
            const searchValue = searchInput.value.trim();
            const inlineDateValue = inlineDateInput ? inlineDateInput.value : '';
            const startDateValue = inlineDateValue || (startDateInput ? startDateInput.value : '');
            const endDateValue = inlineDateValue || (endDateInput ? endDateInput.value : '');
            const statusInput = document.getElementById('reportStatusInput');
            const statusValue = !ignoreStatus && statusInput && statusInput.value !== 'Pending'
                ? statusInput.value
                : '';
            const perPageSelect = document.getElementById('bookingPerPageSelect');
            const perPageValue = perPageSelect ? perPageSelect.value : '';

            if (searchValue) url.searchParams.set('q', searchValue);
            if (inlineDateValue) url.searchParams.set('date', inlineDateValue);
            if (startDateValue) url.searchParams.set('start_date', startDateValue);
            if (endDateValue) url.searchParams.set('end_date', endDateValue);
            if (statusValue) url.searchParams.set('status', statusValue);
            if (perPageValue) url.searchParams.set('per_page', perPageValue);

            return url.toString();
        }

        async function fetchFilteredBookings(targetUrl) {
            if (activeController) {
                activeController.abort();
            }

            activeController = new AbortController();
            tableWrap.classList.add('is-loading');

            try {
                const response = await fetch(targetUrl, {
                    signal: activeController.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    }
                });

                if (!response.ok) return;

                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');

                const nextTable = doc.getElementById('bookingTableWrap');
                const nextTabs = doc.getElementById('bookingStatusTabs');
                const nextExportBar = doc.getElementById('reportsExportBar');
                const nextPagination = doc.getElementById('bookingPagination');
                const nextTemplates = doc.getElementById('bpDrawerTemplates');

                if (nextTable) tableWrap.innerHTML = nextTable.innerHTML;
                if (nextTabs && tabsWrap) tabsWrap.innerHTML = nextTabs.innerHTML;
                if (nextExportBar && exportBar) exportBar.innerHTML = nextExportBar.innerHTML;
                if (nextPagination && paginationWrap) paginationWrap.innerHTML = nextPagination.innerHTML;
                if (nextTemplates && templatesWrap) templatesWrap.innerHTML = nextTemplates.innerHTML;

                hideDuplicateTopPagination();

                window.history.replaceState({}, '', targetUrl);

                const parsedUrl = new URL(targetUrl, window.location.origin);
                const latestExportBtn = document.getElementById('exportBookingBtn') || exportBtn;
                const latestPdfBtn = document.getElementById('exportBookingPdfBtn');
                if (latestExportBtn) latestExportBtn.href = "{{ route('admin.reports.export') }}" + parsedUrl.search;
                if (latestPdfBtn) latestPdfBtn.href = "{{ route('admin.reports.pdf') }}" + parsedUrl.search;

                if (window.lucide) {
                    window.lucide.createIcons();
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    window.location.href = targetUrl;
                }
            } finally {
                tableWrap.classList.remove('is-loading');
            }
        }

        document.addEventListener('change', function (event) {
            if (event.target && event.target.id === 'bookingPerPageSelect') {
                clearTimeout(debounceTimer);
                fetchFilteredBookings(buildFilterUrl());
            }
        });

        searchInput.addEventListener('input', function () {
            toggleClearButton();
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                fetchFilteredBookings(buildFilterUrl());
            }, 250);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                toggleClearButton();
                searchInput.focus();
                fetchFilteredBookings(buildFilterUrl());
            });
        }

        if (inlineDateInput) {
            inlineDateInput.addEventListener('click', function () {
                if (typeof this.showPicker === 'function') {
                    try {
                        this.showPicker();
                    } catch (e) {}
                }
            });

            inlineDateInput.addEventListener('change', function () {
                clearTimeout(debounceTimer);
                if (startDateInput) startDateInput.value = this.value;
                if (endDateInput) endDateInput.value = this.value;
                fetchFilteredBookings(buildFilterUrl());
            });
        }

        if (startDateInput) {
            startDateInput.addEventListener('change', function () {
                clearTimeout(debounceTimer);
                if (inlineDateInput) {
                    inlineDateInput.value = (this.value && endDateInput && this.value === endDateInput.value)
                        ? this.value
                        : '';
                }
                fetchFilteredBookings(buildFilterUrl());
            });
        }

        if (endDateInput) {
            endDateInput.addEventListener('change', function () {
                clearTimeout(debounceTimer);
                if (inlineDateInput) {
                    inlineDateInput.value = (this.value && startDateInput && this.value === startDateInput.value)
                        ? this.value
                        : '';
                }
                fetchFilteredBookings(buildFilterUrl());
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function (event) {
                event.preventDefault();
                clearTimeout(debounceTimer);
                if (inlineDateInput) inlineDateInput.value = '';
                if (startDateInput) startDateInput.value = '';
                if (endDateInput) endDateInput.value = '';
                searchInput.value = '';
                toggleClearButton();
                const statusInput = document.getElementById('reportStatusInput');
                if (statusInput) statusInput.remove();
                fetchFilteredBookings(buildFilterUrl(true));
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            clearTimeout(debounceTimer);
            fetchFilteredBookings(buildFilterUrl());
        });

        toggleClearButton();
    })();

    document.addEventListener('wheel', function (event) {
        const panel = document.getElementById('bookingPanel');
        if (!panel || !panel.classList.contains('is-open')) return;
        if (!event.target.closest('.sipadu-booking-panel-body')) {
            event.preventDefault();
        }
    }, { passive: false });

    document.addEventListener('touchmove', function (event) {
        const panel = document.getElementById('bookingPanel');
        if (!panel || !panel.classList.contains('is-open')) return;
        if (!event.target.closest('.sipadu-booking-panel-body')) {
            event.preventDefault();
        }
    }, { passive: false });

    document.addEventListener('click', function(event) {
        const detailButton = event.target.closest('[data-open-drawer]');
        if (detailButton) {
            openBookingDrawer(detailButton.dataset.openDrawer, detailButton);
            return;
        }

        const pdfButton = event.target.closest('[data-preview-pdf]');
        if (pdfButton) {
            openPdfPreview(pdfButton.dataset.previewPdf);
            return;
        }

        if (event.target.closest('#closeBookingDrawer')) {
            closeBookingDrawer();
            return;
        }

        if (event.target.closest('#closePdfPreview')) {
            closePdfPreview();
            return;
        }

        const decisionButton = event.target.closest('[data-decision-id]');
        if (decisionButton && !decisionButton.disabled) {
            openDecisionModal(
                Number(decisionButton.dataset.decisionId),
                decisionButton.dataset.decisionStatus,
                Number(decisionButton.dataset.approvedConflicts || 0),
                Number(decisionButton.dataset.pendingConflicts || 0)
            );
            return;
        }

        if (event.target.id === 'bookingOverlay') {
            closeBookingDrawer();
        }

        if (event.target.id === 'pdfPreviewModal') {
            closePdfPreview();
        }

        if (event.target.id === 'decisionModal') {
            closeDecisionModal();
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeDecisionModal();
            closePdfPreview();
            closeBookingDrawer();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        hideDuplicateTopPagination();
        if (window.lucide) {
            window.lucide.createIcons();
        }
    });
</script>
@endsection
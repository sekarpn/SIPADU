@extends('layouts.panel')

@section('panel')
@php
    $statusOptions = [
        'Pending' => 'Pending',
        'Disetujui' => 'Disetujui',
        'Ditolak' => 'Ditolak',
        'Perlu Revisi' => 'Perlu Revisi',
        'Dibatalkan' => 'Dibatalkan',
    ];

    $statusClasses = [
        'Pending' => 'st-pending',
        'Disetujui' => 'st-approved',
        'Ditolak' => 'st-rejected',
        'Perlu Revisi' => 'st-revision',
        'Dibatalkan' => 'st-cancelled',
    ];

    $formatBookingCode = function ($booking) {
        $datePart = ($booking->booking_date ?? $booking->created_at)->format('Ymd');
        return 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
    };

    $formatSessionRange = function ($booking) {
        $startRaw = substr($booking->start_time, 0, 5);
        $endRaw = substr($booking->end_time, 0, 5);
        $startDot = str_replace(':', '.', $startRaw);
        $endDot = str_replace(':', '.', $endRaw);

        $sessions = config('booking_sessions.sessions');
        $sessionLabel = 'Sesi Acara';
        foreach ($sessions as $session) {
            if ($startRaw === $session['start'] && $endRaw === $session['end']) {
                $sessionLabel = $session['label'];
                break;
            }
        }

        return "{$sessionLabel} ({$startDot}–{$endDot})";
    };

    $drawerItems = $bookings->getCollection()
        ->concat($extraDrawerBookings ?? collect())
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

/* SCORECARDS */
.booking-page .bp-stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}

.booking-page .bp-stat {
    background: var(--bp-glass-bg);
    backdrop-filter: blur(18px) saturate(150%);
    -webkit-backdrop-filter: blur(18px) saturate(150%);
    border: var(--bp-glass-border);
    box-shadow: var(--bp-glass-shadow);
    border-radius: 16px;
    padding: 18px;
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    transition: transform .2s ease, box-shadow .2s ease;
}

.booking-page .bp-stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(22, 54, 38, .09);
}

.booking-page .bp-stat-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: rgba(31, 122, 73, .14);
    color: var(--bp-green);
    border: 1px solid rgba(255, 255, 255, .45);
    flex-shrink: 0;
}

.booking-page .bp-stat-icon svg {
    width: 19px;
    height: 19px;
}

.booking-page .bp-stat-icon.is-warning {
    background: rgba(217, 119, 6, .13);
    color: #b45309;
}

.booking-page .bp-stat-icon.is-danger {
    background: rgba(220, 38, 38, .12);
    color: #b91c1c;
}

.booking-page .bp-stat small {
    display: block;
    color: var(--bp-muted);
    font-size: 11px;
    font-weight: 700;
}

.booking-page .bp-stat strong {
    display: block;
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.03em;
    color: var(--bp-ink);
    line-height: 1.2;
    margin-top: 3px;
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

.booking-page .bp-toolbar {
    padding: 0;
    margin-left: auto;
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: nowrap;
    min-width: 0;
}

.booking-page .bp-search {
    position: relative;
    flex: 0 1 280px;
    width: 280px;
    min-width: 200px;
}

.booking-page .bp-search input {
    width: 100%;
    height: 40px;
    padding: 0 34px 0 38px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 12px;
    background: rgba(255, 255, 255, .78);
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

.booking-page .bp-filter {
    height: 40px;
    padding: 0 12px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 12px;
    background: rgba(255, 255, 255, .78);
    color: var(--bp-ink);
    font-size: 12.5px;
    font-weight: 600;
    width: 160px;
    min-width: 160px;
    flex: 0 0 160px;
    cursor: pointer;
    transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
}

.booking-page .bp-filter:focus,
.booking-page .bp-search input:focus {
    background: #fff;
    border-color: var(--bp-green);
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
    outline: none;
}

.booking-page .bp-reset-btn {
    height: 40px;
    padding: 0 14px;
    border-radius: 12px;
    border: 1px solid rgba(31, 122, 73, .24);
    background: rgba(255, 255, 255, .88);
    color: #1f7a49;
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

.booking-page .bp-reset-btn svg,
.booking-page .bp-reset-btn span {
    color: #1f7a49;
}

.booking-page .bp-reset-btn svg {
    width: 14px;
    height: 14px;
    stroke: currentColor;
}

.booking-page .bp-reset-btn:hover {
    background: #f2f9f5;
    border-color: rgba(31, 122, 73, .38);
    color: #155934;
    transform: translateY(-1px);
}

.booking-page .bp-reset-btn:hover svg,
.booking-page .bp-reset-btn:hover span {
    color: #155934;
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

/* TABLE STYLING (PROPORSI KOLOM RAPI & SEIMBANG) */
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
    justify-content: space-between;
    gap: 16px;
    padding: 12px 18px;
    background: rgba(255, 255, 255, .25);
    border-bottom: 1px solid var(--bp-line);
}

.booking-page .bp-table-top-controls .bp-per-page {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 13px;
    font-weight: 600;
    color: var(--bp-muted);
    white-space: nowrap;
}

.booking-page .bp-table-top-controls .bp-per-page label,
.booking-page .bp-table-top-controls .bp-per-page span {
    display: inline-block;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: var(--bp-muted);
    line-height: 1.4;
}

.booking-page .bp-table-top-controls .bp-per-page select {
    display: inline-block !important;
    width: auto !important;
    min-width: 74px !important;
    height: 36px !important;
    min-height: 36px !important;
    padding: 0 32px 0 13px !important;
    margin: 0 !important;
    border-radius: 10px !important;
    border: 1px solid rgba(22, 54, 38, .15) !important;
    background-color: #ffffff !important;
    color: var(--bp-ink) !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    line-height: 34px !important;
    flex-shrink: 0 !important;
    box-sizing: border-box !important;
    cursor: pointer !important;
    outline: none !important;
    appearance: none !important;
    -webkit-appearance: none !important;
    -moz-appearance: none !important;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%234c6456' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") !important;
    background-repeat: no-repeat !important;
    background-position: right 10px center !important;
    background-size: 14px 14px !important;
    transition: border-color .18s ease, box-shadow .18s ease;
}

.booking-page .bp-table-top-controls .bp-per-page select:hover,
.booking-page .bp-table-top-controls .bp-per-page select:focus {
    border-color: var(--bp-green) !important;
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14) !important;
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

.st-pending {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid rgba(217, 119, 6, .2);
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

/* PAGINATION */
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
   DRAWER TINJAU PENGAJUAN & PRIORITAS + BACKDROP BLUR (SELARAS DATA AUDITORIUM)
   ========================================================================== */
.sipadu-booking-overlay {
    position: fixed !important;
    inset: 0 !important;
    top: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    left: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    z-index: 2147483600 !important;
    background: rgba(12, 28, 19, 0.36) !important;
    backdrop-filter: blur(2px) !important;
    -webkit-backdrop-filter: blur(2px) !important;
    display: none;
}

.sipadu-booking-overlay.is-open {
    display: block !important;
}

.sipadu-booking-panel {
    position: fixed !important;
    top: 12px !important;
    right: -620px;
    bottom: 12px !important;
    z-index: 2147483610 !important;
    width: min(560px, calc(100vw - 24px));
    background: #ffffff !important;
    border-radius: 20px;
    box-shadow: -14px 0 44px rgba(12, 32, 21, .24);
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
    right: 12px !important;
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
    position: relative;
    z-index: 25;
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
    padding: 18px 22px 0;
    display: flex;
    flex-direction: column;
    background: #ffffff;
    position: relative;
}

.bp-drawer-content {
    flex: 1 0 auto;
    padding-bottom: 24px;
    position: relative;
    z-index: 1;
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

.bp-conflict-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 14px;
    margin-top: 12px;
}
.bp-conflict-info span {
    display: flex;
    align-items: flex-start;
    gap: 7px;
    min-width: 0;
    color: #52675a;
    font-size: 11px;
    line-height: 1.45;
}
.bp-conflict-info i, .bp-conflict-info svg {
    width: 14px;
    height: 14px;
    flex: 0 0 14px;
    color: #718578;
    margin-top: 1px;
}
.bp-document-empty {
    color: #839187;
    font-size: 11px;
}
@media (max-width: 560px) {
    .bp-conflict-info { grid-template-columns: 1fr; }
}

/* RIWAYAT KEPUTUSAN - HORIZONTAL STEPPER */
.bp-drawer-history {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid rgba(22, 54, 38, .08);
    position: relative;
    z-index: 1;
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
.bp-history-step.is-waiting .bp-history-step-circle {
    background: #fef3c7;
    border-color: rgba(217, 119, 6, .35);
    color: #92400e;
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
    z-index: 25;
    margin: 0 -22px;
    padding: 14px 22px 18px;
    border-top: 1px solid rgba(22, 54, 38, .08);
    background: #ffffff !important;
    box-shadow: 0 -6px 18px rgba(22, 54, 38, .04);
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

/* PENAMPIL PDF + BLUR (SELARAS DATA AUDITORIUM) */
.sipadu-pdf-backdrop {
    position: fixed !important;
    inset: 0 !important;
    z-index: 2147483620 !important;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: rgba(12, 28, 19, 0.36) !important;
    backdrop-filter: blur(2px) !important;
    -webkit-backdrop-filter: blur(2px) !important;
}

.sipadu-pdf-backdrop.is-open {
    display: flex !important;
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

/* MODAL KEPUTUSAN + BLUR (SELARAS DATA AUDITORIUM) */
.sipadu-decision-backdrop {
    position: fixed !important;
    inset: 0 !important;
    background: rgba(12, 28, 19, 0.36) !important;
    backdrop-filter: blur(2px) !important;
    -webkit-backdrop-filter: blur(2px) !important;
    z-index: 2147483630 !important;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 18px;
}

.sipadu-decision-backdrop.is-open {
    display: flex !important;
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

body.bp-drawer-open {
    overflow: hidden;
}

/* RESPONSIVE */
@media (max-width: 1120px) {
    .booking-page .bp-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {
    .booking-page .bp-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .booking-page .bp-heading {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 600px) {
    .sipadu-booking-panel {
        top: 0 !important;
        bottom: 0 !important;
        width: 100vw;
        border-radius: 0;
    }

    .sipadu-booking-panel.is-open {
        right: 0 !important;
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
    .booking-page .bp-stats {
        gap: 10px;
    }

    .booking-page .bp-stat {
        padding: 14px;
    }

    .booking-page .bp-stat strong {
        font-size: 21px;
    }

    .booking-page .bp-stat-icon {
        width: 36px;
        height: 36px;
    }

    .booking-page .bp-heading h1 {
        font-size: 21px;
    }

    .booking-page .bp-table-top-controls {
        align-items: stretch;
        flex-direction: column;
        gap: 12px;
        padding: 12px;
    }

    .booking-page .bp-toolbar {
        width: 100%;
        margin-left: 0;
        flex-wrap: wrap;
    }

    .booking-page .bp-search {
        flex: 1 1 100%;
        width: 100%;
        min-width: 0;
    }

    .booking-page .bp-filter {
        flex: 1 1 auto;
        width: auto;
        min-width: 0;
    }

    .booking-page .bp-reset-btn {
        flex: 0 0 auto;
    }
}

/* SCORECARDS: ukuran & tampilan disamakan persis dengan Dashboard Admin */
.booking-page .bp-stats-scorecard {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin: 0 0 20px;
}
.booking-page .bp-stats-scorecard .bp-stat {
    display: block;
    min-height: unset;
    padding: 17px 18px;
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.68) 0%, rgba(255, 255, 255, 0.42) 100%) !important;
    backdrop-filter: blur(18px) saturate(150%) !important;
    -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
    border: 1px solid rgba(255, 255, 255, 0.55) !important;
    border-radius: 16px;
    box-shadow: 0 8px 28px rgba(22, 54, 38, 0.06) !important;
    box-sizing: border-box;
    transform: none;
}
.booking-page .bp-stats-scorecard .bp-stat:hover {
    transform: none;
    box-shadow: 0 8px 28px rgba(22, 54, 38, 0.06) !important;
}
.booking-page .bp-stats-scorecard .bp-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
}
.booking-page .bp-stats-scorecard .bp-stat-top small {
    color: #324a3c;
    font-size: 12.5px;
    font-weight: 600;
}
.booking-page .bp-stats-scorecard .bp-stat-icon {
    position: static;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 0;
    border-radius: 9px;
    box-shadow: none;
    background: rgba(33, 128, 77, 0.16);
    color: #1f7a49;
}
.booking-page .bp-stats-scorecard .bp-stat-icon svg {
    width: 16px;
    height: 16px;
}
.booking-page .bp-stats-scorecard .bp-stat-icon.is-warning {
    background: rgba(217, 119, 6, 0.16);
    color: #d97706;
}
.booking-page .bp-stats-scorecard .bp-stat-icon.is-green {
    background: rgba(22, 128, 74, 0.18);
    color: #16804a;
}
.booking-page .bp-stats-scorecard .bp-stat strong {
    display: block;
    font-size: 26px;
    font-weight: 800;
    color: #163626;
    line-height: 1.2;
    margin-top: 0;
    letter-spacing: normal;
}
.booking-page .bp-stats-scorecard .bp-stat p {
    display: block;
    margin: 6px 0 0;
    color: #4c6456;
    font-size: 11px;
}
.booking-page .bp-toolbar .bp-btn { box-shadow: none !important; filter: none !important; }
.booking-page .bp-table-heading { display:flex; align-items:center; justify-content:flex-start; gap:10px; padding:16px 18px 8px; }
.booking-page .bp-table-heading h2 { margin:0; font-size:15px; font-weight:800; color:var(--bp-ink); }
.booking-page .bp-table-heading .bp-status { margin:0; }
@media (max-width: 900px) {
    .booking-page .bp-stats-scorecard { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
    .booking-page .bp-table-heading { flex-wrap:wrap; }
}
@media (max-width: 480px) {
    .booking-page .bp-stats-scorecard { gap: 10px; }
    .booking-page .bp-stats-scorecard .bp-stat { padding: 13px; }
    .booking-page .bp-stats-scorecard .bp-stat strong { font-size: 22px; }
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
.bp-drawer-description, .bp-drawer-check { border-radius: 14px; }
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
@media (max-width:600px) { .bp-request-documents, .bp-request-detail-list { grid-template-columns:1fr; } .bp-request-detail-row:nth-child(7) { grid-column:auto; min-height:0; height:auto; } }
</style>

<div class="booking-page">

    {{-- HEADER --}}
    <div class="bp-heading">
        <div>
            <h1>Kelola Peminjaman Auditorium</h1>
            <p>Kelola pengajuan peminjaman, periksa jadwal, dan tentukan keputusan untuk setiap permohonan.</p>
        </div>
    </div>

    {{-- SCORECARD --}}
    @php
        $scorecardTotal = $stats['total'] ?? ($bookings->total() ?? 0);
        $scorecardPending = $stats['pending'] ?? 0;
        $scorecardToday = $stats['today'] ?? 0;
    @endphp
    <section class="bp-scorecard" aria-label="Ringkasan pengajuan">
        <div class="bp-stats bp-stats-scorecard">
            <article class="bp-stat">
                <div class="bp-stat-top">
                    <small>Total Pengajuan</small>
                    <span class="bp-stat-icon"><i data-lucide="clipboard-list"></i></span>
                </div>
                <strong>{{ $scorecardTotal }}</strong>
                <p>Seluruh pengajuan masuk</p>
            </article>
            <article class="bp-stat">
                <div class="bp-stat-top">
                    <small>Pending</small>
                    <span class="bp-stat-icon is-warning"><i data-lucide="clock"></i></span>
                </div>
                <strong>{{ $scorecardPending }}</strong>
                <p>Menunggu verifikasi Admin</p>
            </article>
            <article class="bp-stat">
                <div class="bp-stat-top">
                    <small>Pengajuan Hari Ini</small>
                    <span class="bp-stat-icon is-green"><i data-lucide="calendar-days"></i></span>
                </div>
                <strong>{{ $scorecardToday }}</strong>
                <p>Pengajuan masuk hari ini</p>
            </article>
        </div>
    </section>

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

    {{-- TABEL PENGELOLAAN --}}
    <div class="bp-card">
        {{-- FILTER, PENCARIAN, DAN JUMLAH DATA --}}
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

            <form method="GET" action="{{ route('admin.bookings') }}" class="bp-toolbar" id="bookingFilterForm">
                <div class="bp-search">
                    <span class="bp-search-icon">
                        <i data-lucide="search"></i>
                    </span>
                    <input
                        type="text"
                        name="q"
                        id="bookingSearchInput"
                        value="{{ request('q') }}"
                        placeholder="Cari..."
                        autocomplete="off"
                    >
                    <button
                        type="button"
                        class="bp-search-clear {{ request('q') ? 'show' : '' }}"
                        id="clearBookingSearch"
                        aria-label="Hapus pencarian"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>

                <input type="hidden" name="status" value="Pending">

                <input
                    class="bp-filter"
                    type="date"
                    name="date"
                    id="bookingDateInput"
                    value="{{ request('date') }}"
                    aria-label="Filter tanggal"
                    title="Pilih tanggal untuk langsung menampilkan data"
                >

                <a class="bp-reset-btn" href="{{ route('admin.bookings') }}" id="resetBookingFilter" title="Reset filter tanggal dan pencarian">
                    <i data-lucide="rotate-ccw"></i>
                    <span>Reset</span>
                </a>
            </form>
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
                                {{ $b->status === 'Pending' ? 'Pending' : $b->status }}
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
                        <td colspan="5" style="text-align: center; width: auto; white: normal;">
                            <div class="bp-empty">
                                <div class="bp-empty-icon">
                                    <i data-lucide="inbox"></i>
                                </div>
                                <strong>Tidak ada pengajuan ditemukan</strong>
                                <div style="margin-top:5px">
                                    Coba ubah kata kunci atau filter pencarian.
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @php
            $paginator = $bookings->withQueryString();
            $currentPage = $paginator->currentPage();
            $lastPage = $paginator->lastPage();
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
                $approvedConflicts = $itemConflicts->where('status', 'Disetujui')->count();
                $pendingConflicts = $itemConflicts->where('status', 'Pending')->count();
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
                            <div class="bp-request-detail-row"><small>Organisasi</small><strong>{{ $item->organization ?: '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Auditorium</small><strong>{{ $item->auditorium->name ?? '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Nama Kegiatan</small><strong>{{ $item->event_name ?: '—' }}</strong></div>
                            <div class="bp-request-detail-row"><small>Tanggal Kegiatan</small><strong>{{ $item->booking_date ? $item->booking_date->translatedFormat('d F Y') : '—' }}</strong></div>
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
                                     <i data-lucide="alert-triangle"></i> Total Pengajuan Bentrok di Slot Ini ({{ $totalConflicts }})
                                </span>
                                <span class="bp-conflict-hint">Pilih yang diprioritaskan</span>
                            </div>

                            <div class="bp-conflict-list">
                                @foreach($itemConflicts as $conflict)
                                    @php
                                        $conflictCode = $formatBookingCode($conflict);
                                        $conflictSession = $formatSessionRange($conflict);
                                        $conflictDate = $conflict->booking_date ? $conflict->booking_date->translatedFormat('d F Y') : '—';
                                    @endphp
                                    <div class="bp-conflict-card">
                                        <div class="bp-conflict-card-top">
                                            <span class="bp-conflict-code">{{ $conflictCode }}</span>

                                            @if($conflict->status === 'Disetujui')
                                                <span class="bp-status st-approved">
                                                    <span class="bp-status-dot"></span>
                                                    Sudah Disetujui
                                                </span>
                                            @else
                                                <button
                                                    type="button"
                                                    class="bp-prioritize-btn"
                                                    data-open-drawer="{{ $conflict->id }}"
                                                    data-booking-subtitle="{{ $conflictCode }}"
                                                >
                                                    Prioritaskan Ini
                                                </button>
                                            @endif
                                        </div>

                                        <h4>{{ $conflict->event_name }}</h4>
                                        <p class="bp-conflict-meta">
                                            {{ $conflict->organization }} / {{ $conflictSession }}
                                        </p>

                                        <div class="bp-conflict-info">
                                            <span><i data-lucide="calendar-days"></i>{{ $conflictDate }}</span>
                                            <span><i data-lucide="clock-3"></i>{{ $conflictSession }}</span>
                                            <span><i data-lucide="building-2"></i>{{ $conflict->auditorium->name ?? '—' }}</span>
                                            <span><i data-lucide="users"></i>{{ $conflict->organization ?: '—' }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- RIWAYAT KEPUTUSAN - STEPS HORIZONTAL --}}
                    @if($item->histories->isNotEmpty() || $item->status === 'Pending')
                        <div class="bp-drawer-history">
                            <strong>Riwayat Keputusan</strong>
                            @php
                                $orderedHistories = $item->histories->sortBy('created_at')->values();
                                $firstHistory = $orderedHistories->first();
                                $initialPendingHistory = ($firstHistory && in_array(strtolower(trim((string) $firstHistory->to_status)), ['pending', 'menunggu']))
                                    ? $firstHistory
                                    : null;
                                $pendingTimestamp = $initialPendingHistory?->created_at ?? $item->created_at;
                                $subsequentHistories = $initialPendingHistory
                                    ? $orderedHistories->slice(1)->values()
                                    : $orderedHistories;
                                $isStillPending = $subsequentHistories->isEmpty()
                                    && in_array(strtolower(trim((string) $item->status)), ['pending', 'menunggu']);
                            @endphp
                            <div class="bp-history-steps">
                                <div class="bp-history-step">
                                    <div class="bp-history-step-circle">1</div>
                                    <div class="bp-history-step-content">
                                        <span>Pending</span>
                                        <small>{{ $pendingTimestamp ? $pendingTimestamp->format('d/m/Y') . ' · ' . $pendingTimestamp->format('H:i') : '—' }}</small>
                                    </div>
                                </div>

                                <div class="bp-history-step {{ $isStillPending ? 'is-waiting' : '' }}">
                                    <div class="bp-history-step-circle">2</div>
                                    <div class="bp-history-step-content">
                                        <span>Menunggu verifikasi</span>
                                        <small>{{ $pendingTimestamp ? $pendingTimestamp->format('d/m/Y') . ' · ' . $pendingTimestamp->format('H:i') : '—' }}</small>
                                    </div>
                                </div>

                                @foreach($subsequentHistories as $history)
                                    @php
                                        $stepStatus = strtolower(trim((string) ($history->to_status ?? '')));
                                        $stepClass = in_array($stepStatus, ['ditolak', 'rejected'])
                                            ? 'is-rejected'
                                            : (in_array($stepStatus, ['disetujui', 'approved', 'dibatalkan', 'cancelled', 'canceled']) ? 'is-final' : '');
                                        $cleanNote = trim((string) ($history->note ?? ''));
                                        $isDefaultSubmittedNote = strcasecmp($cleanNote, 'Pengajuan peminjaman dikirim oleh pemohon dan menunggu verifikasi admin') === 0;
                                    @endphp
                                    <div class="bp-history-step {{ $stepClass }}">
                                        <div class="bp-history-step-circle">{{ $loop->iteration + 2 }}</div>
                                        <div class="bp-history-step-content">
                                            <span>{{ $history->to_status }}</span>
                                            <small>{{ $history->created_at->format('d/m/Y') }} · {{ $history->created_at->format('H:i') }}</small>
                                            @if($cleanNote !== '' && !$isDefaultSubmittedNote)
                                                <p>{{ $cleanNote }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- TOMBOL KEPUTUSAN BAWAH --}}
                @if($item->status === 'Pending')
                    <div class="bp-drawer-actions">
                        <button
                            type="button"
                            class="bp-btn bp-approve"
                            data-decision-id="{{ $item->id }}"
                            data-decision-status="Disetujui"
                            data-approved-conflicts="{{ $approvedConflicts }}"
                            data-pending-conflicts="{{ $pendingConflicts }}"
                            @disabled($approvedConflicts > 0)
                        >
                            @if($approvedConflicts > 0)
                                Jadwal Sudah Terkunci ({{ $approvedConflicts }} Disetujui)
                            @elseif($pendingConflicts > 0)
                                Setujui & Tolak Otomatis ({{ $pendingConflicts }} Pengajuan Lain)
                            @else
                                Setujui Pengajuan
                            @endif
                        </button>

                        <div class="bp-drawer-actions-row">
                            <button
                                type="button"
                                class="bp-btn bp-revision"
                                data-decision-id="{{ $item->id }}"
                                data-decision-status="Perlu Revisi"
                                data-approved-conflicts="0"
                                data-pending-conflicts="0"
                            >
                                Minta Revisi
                            </button>
                            <button
                                type="button"
                                class="bp-btn bp-reject"
                                data-decision-id="{{ $item->id }}"
                                data-decision-status="Ditolak"
                                data-approved-conflicts="0"
                                data-pending-conflicts="0"
                            >
                                Tolak Pengajuan
                            </button>
                        </div>
                    </div>
                @endif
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
            <strong>Pratinjau Dokumen</strong>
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
                <label for="adminNote" id="adminNoteLabel">Catatan Admin (opsional)</label>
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
    function hoistFloatingLayers() {
        ['bookingOverlay', 'bookingPanel', 'pdfPreviewModal', 'decisionModal'].forEach(function (id) {
            const matches = document.querySelectorAll('#' + id);
            if (!matches.length) return;
            const activeEl = matches[matches.length - 1];
            matches.forEach(function (el) {
                if (el !== activeEl) {
                    el.remove();
                }
            });
            if (activeEl.parentElement !== document.body) {
                document.body.appendChild(activeEl);
            }
        });
    }

    hoistFloatingLayers();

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

    function openBookingDrawer(id, button) {
        hoistFloatingLayers();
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

        const pageBody = document.body;
        if (!pageBody.classList.contains('bp-drawer-open')) {
            pageBody.dataset.bpOriginalPaddingRight = pageBody.style.paddingRight;
            const scrollbarWidth = Math.max(
                0,
                window.innerWidth - document.documentElement.clientWidth
            );
            const currentPaddingRight = parseFloat(
                window.getComputedStyle(pageBody).paddingRight
            ) || 0;

            pageBody.style.paddingRight =
                (currentPaddingRight + scrollbarWidth) + 'px';
            pageBody.classList.add('bp-drawer-open');
        }
    }

    function closeBookingDrawer() {
        const overlay = document.getElementById('bookingOverlay');
        const panel = document.getElementById('bookingPanel');
        const pageBody = document.body;

        overlay?.classList.remove('is-open');
        panel?.classList.remove('is-open');

        if (pageBody.classList.contains('bp-drawer-open')) {
            pageBody.classList.remove('bp-drawer-open');
            pageBody.style.paddingRight =
                pageBody.dataset.bpOriginalPaddingRight || '';
            delete pageBody.dataset.bpOriginalPaddingRight;
        }
    }

    function openPdfPreview(url) {
        hoistFloatingLayers();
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
        hoistFloatingLayers();
        const modal = document.getElementById('decisionModal');
        const form = document.getElementById('decisionForm');

        const isApprove = status === 'Disetujui';
        const isRevision = status === 'Perlu Revisi';
        const isReject = status === 'Ditolak';
        const requiresNote = isRevision || isReject;
        const slotLocked = approvedConflicts > 0;

        form.action = form.dataset.actionBase + '/' + id + '/keputusan';

        document.getElementById('decisionStatus').value = status;

        document.getElementById('decisionTitle').textContent = isApprove
            ? (pendingConflicts > 0 ? 'Setujui & Tolak Otomatis (' + pendingConflicts + ' Pengajuan Lain)' : 'Setujui Pengajuan')
            : (isRevision ? 'Minta Revisi Pengajuan' : 'Tolak Pengajuan');

        document.getElementById('decisionDescription').textContent = isRevision
            ? 'Pengajuan akan dikembalikan kepada peminjam untuk diperbaiki. Tuliskan bagian yang perlu direvisi pada catatan admin.'
            : (isReject
                ? 'Pengajuan akan ditetapkan sebagai Ditolak. Tuliskan alasan penolakan pada catatan admin agar peminjam memahami keputusan BUK.'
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
        const adminNoteLabel = document.getElementById('adminNoteLabel');
        const adminNote = document.getElementById('adminNote');

        document.getElementById('normalNote').style.display = 'block';
        adminNote.required = requiresNote;
        adminNote.setCustomValidity('');
        if (adminNoteLabel) {
            adminNoteLabel.textContent = requiresNote
                ? 'Catatan Admin (wajib)'
                : 'Catatan Admin (opsional)';
        }
        adminNote.placeholder = isRevision
            ? 'Jelaskan bagian pengajuan atau dokumen yang perlu direvisi...'
            : (isReject
                ? 'Jelaskan alasan penolakan pengajuan...'
                : 'Tambahkan catatan untuk peminjam...');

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

        adminNote.value = '';
        conflictNote.value = '';

        modal.classList.add('is-open');
    }

    function closeDecisionModal() {
        document.getElementById('decisionModal').classList.remove('is-open');
    }

    /* LIVE SEARCH, TANGGAL & RESET TANPA RELOAD HALAMAN */
    (function () {
        const topControlsWrap = document.getElementById('bookingTableTopControls');
        const tableWrap = document.getElementById('bookingTableWrap');
        const paginationWrap = document.getElementById('bookingPagination');
        const templatesWrap = document.getElementById('bpDrawerTemplates');
        const exportBtn = document.getElementById('exportBookingBtn');

        if (!topControlsWrap || !tableWrap) return;

        let debounceTimer = null;
        let activeController = null;

        function getSearchInput() {
            return document.getElementById('bookingSearchInput');
        }

        function getDateInput() {
            return document.getElementById('bookingDateInput');
        }

        function getFilterForm() {
            return document.getElementById('bookingFilterForm');
        }

        function toggleClearButton() {
            const searchInput = getSearchInput();
            const clearBtn = document.getElementById('clearBookingSearch');
            if (!clearBtn || !searchInput) return;
            clearBtn.classList.toggle('show', searchInput.value.trim().length > 0);
        }

        function buildFilterUrl() {
            const form = getFilterForm();
            const searchInput = getSearchInput();
            const dateInput = getDateInput();
            const baseAction = form ? form.action : window.location.pathname;
            const url = new URL(baseAction, window.location.origin);
            const searchValue = searchInput ? searchInput.value.trim() : '';
            const auditoriumValue = (form && form.elements.auditorium) ? form.elements.auditorium.value : '';
            const dateValue = dateInput ? dateInput.value : '';
            const statusValue = 'Pending';
            const perPageSelect = document.getElementById('bookingPerPageSelect');
            const perPageValue = perPageSelect ? perPageSelect.value : '';

            if (searchValue) url.searchParams.set('q', searchValue);
            if (auditoriumValue) url.searchParams.set('auditorium', auditoriumValue);
            if (dateValue) url.searchParams.set('date', dateValue);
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

                const nextTopControls = doc.getElementById('bookingTableTopControls');
                const nextTable = doc.getElementById('bookingTableWrap');
                const nextPagination = doc.getElementById('bookingPagination');
                const nextTemplates = doc.getElementById('bpDrawerTemplates');

                if (nextTopControls && topControlsWrap) topControlsWrap.innerHTML = nextTopControls.innerHTML;
                if (nextTable) tableWrap.innerHTML = nextTable.innerHTML;
                if (nextPagination && paginationWrap) paginationWrap.innerHTML = nextPagination.innerHTML;
                if (nextTemplates && templatesWrap) templatesWrap.innerHTML = nextTemplates.innerHTML;

                toggleClearButton();
                hideDuplicateTopPagination();

                window.history.replaceState({}, '', targetUrl);

                if (exportBtn) {
                    const parsedUrl = new URL(targetUrl, window.location.origin);
                    exportBtn.href = "{{ route('admin.bookings.export') }}" + parsedUrl.search;
                }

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

        document.addEventListener('input', function (event) {
            if (event.target && event.target.id === 'bookingSearchInput') {
                toggleClearButton();
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    fetchFilteredBookings(buildFilterUrl());
                }, 250);
            }
        });

        document.addEventListener('click', function (event) {
            const clearBtn = event.target.closest('#clearBookingSearch');
            if (clearBtn) {
                event.preventDefault();
                const searchInput = getSearchInput();
                clearTimeout(debounceTimer);
                if (searchInput) {
                    searchInput.value = '';
                    toggleClearButton();
                    searchInput.focus();
                }
                fetchFilteredBookings(buildFilterUrl());
                return;
            }

            const dateInput = event.target.closest('#bookingDateInput');
            if (dateInput && typeof dateInput.showPicker === 'function') {
                try {
                    dateInput.showPicker();
                } catch (e) {}
                return;
            }

            const resetBtn = event.target.closest('#resetBookingFilter');
            if (resetBtn) {
                event.preventDefault();
                const searchInput = getSearchInput();
                const dateInputEl = getDateInput();
                clearTimeout(debounceTimer);
                if (dateInputEl) dateInputEl.value = '';
                if (searchInput) searchInput.value = '';
                toggleClearButton();
                fetchFilteredBookings(buildFilterUrl());
            }
        });

        document.addEventListener('change', function (event) {
            if (!event.target) return;
            if (event.target.id === 'bookingPerPageSelect' || event.target.id === 'bookingDateInput') {
                clearTimeout(debounceTimer);
                fetchFilteredBookings(buildFilterUrl());
            }
        });

        document.addEventListener('submit', function (event) {
            if (event.target && event.target.id === 'bookingFilterForm') {
                event.preventDefault();
                clearTimeout(debounceTimer);
                fetchFilteredBookings(buildFilterUrl());
            }
        });

        toggleClearButton();
    })();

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

    document.getElementById('adminNote')?.addEventListener('input', function () {
        this.setCustomValidity('');
    });

    document.getElementById('decisionForm')?.addEventListener('submit', function (event) {
        const status = document.getElementById('decisionStatus')?.value;
        const adminNote = document.getElementById('adminNote');
        if ((status === 'Perlu Revisi' || status === 'Ditolak') && adminNote && !adminNote.value.trim()) {
            event.preventDefault();
            adminNote.value = '';
            adminNote.setCustomValidity(
                status === 'Perlu Revisi'
                    ? 'Catatan admin wajib diisi saat meminta revisi.'
                    : 'Catatan admin wajib diisi saat menolak pengajuan.'
            );
            adminNote.reportValidity();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        hoistFloatingLayers();
        hideDuplicateTopPagination();
        if (window.lucide) {
            window.lucide.createIcons();
        }
    });
</script>
@endsection
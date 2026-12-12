@extends('layouts.panel')

@section('panel')

@php
$user = auth()->user();
$role = strtolower((string) data_get($user, 'role', 'mahasiswa'));
$isEmployee = $role === 'pegawai';
$routePrefix = $isEmployee ? 'pegawai' : 'borrower';

$rawName = trim((string) data_get($user, 'name', ''));
$rawNimNip = trim((string) data_get($user, 'nim_nip', ''));
$rawEmail = trim((string) data_get($user, 'email', ''));
$rawPhone = trim((string) (
data_get($user, 'phone')
?: data_get($user, 'phone_number')
?: data_get($user, 'no_telepon')
?: data_get($user, 'no_hp', '')
));
$rawAffiliation = trim((string) ($isEmployee ? data_get($user, 'employee_unit', '') : data_get($user, 'faculty', '')));
$rawRoleDetail = trim((string) ($isEmployee ? data_get($user, 'position', '') : data_get($user, 'study_program', '')));

$missingProfileFields = [];
if ($rawName === '') $missingProfileFields[] = 'Nama Lengkap';
if ($rawNimNip === '') $missingProfileFields[] = $isEmployee ? 'NIP' : 'NIM';
if ($rawEmail === '') $missingProfileFields[] = 'Email';
if ($rawPhone === '') $missingProfileFields[] = 'Nomor Telepon';
if ($rawAffiliation === '') $missingProfileFields[] = $isEmployee ? 'Unit / Biro' : 'Fakultas';
if ($rawRoleDetail === '') $missingProfileFields[] = $isEmployee ? 'Jabatan' : 'Program Studi';

$isProfileComplete = count($missingProfileFields) === 0;
$profileEditUrl = route($routePrefix . '.profile');
$bookingCreateBaseUrl = route($routePrefix . '.booking.create');
$bookingsIndexBaseUrl = route($routePrefix . '.bookings');
$draftSyncUrl = \Illuminate\Support\Facades\Route::has($routePrefix . '.booking.draft')
? route($routePrefix . '.booking.draft')
: '';

$hasActiveAuditorium = $auditoriums->contains(fn ($item) => (bool) ($item->is_active ?? true));
$chartLabelsSafe = $bulanLabels ?? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$defaultYearSafe = (int) ($defaultChartYear ?? now('Asia/Jakarta')->year);
$availableYearsSafe = !empty($availableYears) ? array_values($availableYears) : [$defaultYearSafe];
$chartByYearSafe = !empty($chartByYear)
? $chartByYear
: [
(string) $defaultYearSafe => [
'approved' => $chartData ?? array_fill(0, 12, 0),
'rejected' => array_fill(0, 12, 0),
],
];

$nowJakarta = \Carbon\Carbon::now('Asia/Jakarta');
$todayStartJakarta = $nowJakarta->copy()->startOfDay();

$upcomingList = ($upcomingBookings ?? collect())
->filter(function ($item) use ($nowJakarta, $todayStartJakarta) {
$status = strtolower(trim((string) ($item->status ?? 'disetujui')));
if (!in_array($status, ['disetujui', 'approved', ''], true)) {
return false;
}

$tgl = $item->display_date
? \Carbon\Carbon::parse($item->display_date, 'Asia/Jakarta')
: (!empty($item->booking_date) ? \Carbon\Carbon::parse($item->booking_date, 'Asia/Jakarta') : null);

if (!$tgl || $tgl->copy()->startOfDay()->lt($todayStartJakarta)) {
return false;
}

$endRaw = !empty($item->end_time)
? trim((string) $item->end_time)
: (!empty($item->display_end_time) ? str_replace('.', ':', trim((string) $item->display_end_time)) . ':00' : '23:59:59');

return \Carbon\Carbon::parse($tgl->toDateString() . ' ' . $endRaw, 'Asia/Jakarta')->gt($nowJakarta);
})
->values();
@endphp

<style>
    body,
    .main-wrapper,
    .content-wrapper,
    main {
        background-color: #b5d6c5 !important;
        background-image: linear-gradient(135deg, #cfe6da 0%, #b5d6c5 52%, #a2c9b4 100%) !important;
        background-attachment: fixed !important;
        min-height: 100vh;
    }

    html,
    body {
        max-width: 100%;
        overflow-x: clip !important;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    html::-webkit-scrollbar,
    body::-webkit-scrollbar {
        width: 5px;
        height: 5px;
    }

    html::-webkit-scrollbar-track,
    body::-webkit-scrollbar-track {
        background: transparent;
    }

    html::-webkit-scrollbar-thumb,
    body::-webkit-scrollbar-thumb {
        background: rgba(22, 54, 38, 0.18);
        border-radius: 999px;
    }

    .app-layout,
    .app-layout>main,
    .app-layout>main>.main-content,
    .dashboard-page,
    .dashboard-page * {
        box-sizing: border-box;
    }

    .app-layout,
    .app-layout>main,
    .app-layout>main>.main-content,
    .dashboard-page {
        min-width: 0;
        max-width: 100%;
    }

    /* ============================================================
       LAYOUT UTAMA & SPACING KONTAINER ATAS - BAWAH RESPONSIF
       ============================================================ */
    .dashboard-page {
        --dash-pad-top: clamp(2px, 0.9vw, 12px);
        --dash-pad-bottom: clamp(16px, 2.2vw, 30px);
        --dash-gap: clamp(10px, 1.3vw, 18px);
        --panel-pad-y: clamp(11px, 1.3vw, 18px);
        --panel-pad-x: clamp(12px, 1.4vw, 18px);
        width: 100%;
        padding: var(--dash-pad-top) 0 var(--dash-pad-bottom);
        margin-inline: 0;
        overflow-x: clip;
    }

    .dashboard-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px 12px;
        margin-bottom: var(--dash-gap);
        flex-wrap: wrap;
    }

    .dashboard-welcome {
        flex: 1 1 260px;
        min-width: 0;
        margin: 0;
    }

    .dashboard-welcome h1 {
        font-size: clamp(19px, 2.2vw, 26px);
        font-weight: 800;
        color: #163626;
        margin: 0 0 2px;
        letter-spacing: -0.03em;
        line-height: 1.24;
        overflow-wrap: anywhere;
    }

    .dashboard-welcome h1.is-typing::after {
        content: '';
        display: inline-block;
        width: 2.5px;
        height: 0.92em;
        margin-left: 4px;
        vertical-align: -2px;
        background-color: #237c4d;
        border-radius: 2px;
        animation: sipaduCaretBlink 0.75s step-end infinite;
    }

    @keyframes sipaduCaretBlink {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0;
        }
    }

    .dashboard-welcome p {
        font-size: clamp(12.5px, 1.15vw, 13.5px);
        color: #324a3c;
        margin: 0;
        line-height: 1.38;
    }

    .dashboard-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 40px;
        padding: 9px 16px;
        margin: 0;
        border-radius: 11px;
        background: #237c4d;
        color: #ffffff;
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 700;
        border: 1px solid #237c4d;
        box-shadow: 0 4px 14px rgba(35, 124, 77, 0.25);
        transition: background .2s ease, transform .2s ease;
        white-space: nowrap;
        cursor: pointer;
        font-family: inherit;
        flex-shrink: 0;
    }

    .dashboard-action:hover {
        background: #1a633c;
        color: #ffffff;
        transform: translateY(-2px);
    }

    .dashboard-action.is-disabled {
        background: #d8e2dc;
        border-color: #c3d1c9;
        color: #6b7f73;
        box-shadow: none;
        cursor: not-allowed;
        pointer-events: none;
    }

    .dashboard-action svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    /* ============================================================
       STAT CARDS (4 KOLOM - FONT SELARAS DASHBOARD ADMIN)
       ============================================================ */
    .stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: var(--dash-gap);
        margin-bottom: var(--dash-gap);
    }

    .stat-card {
        min-width: 0;
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.64) 0%, rgba(255, 255, 255, 0.36) 100%) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        border: 1px solid rgba(255, 255, 255, 0.5) !important;
        border-radius: 16px;
        padding: var(--panel-pad-y) var(--panel-pad-x);
        box-shadow: 0 8px 24px rgba(22, 54, 38, 0.05) !important;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
        min-width: 0;
    }

    .stat-top small {
        color: #324a3c;
        font-size: 12.5px;
        font-weight: 600;
        min-width: 0;
    }

    .stat-icon {
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        flex-shrink: 0;
    }

    .stat-icon svg {
        width: 15px;
        height: 15px;
    }

    .stat-icon.blue {
        background: rgba(33, 128, 77, 0.16);
        color: #1f7a49;
    }

    .stat-icon.amber {
        background: rgba(217, 119, 6, 0.16);
        color: #d97706;
    }

    .stat-icon.green {
        background: rgba(22, 128, 74, 0.18);
        color: #16804a;
    }

    .stat-icon.red {
        background: rgba(220, 69, 69, 0.16);
        color: #dc4545;
    }

    .stat-card strong {
        display: block;
        font-size: 26px;
        font-weight: 800;
        color: #163626;
        line-height: 1.2;
    }

    .stat-card p {
        margin: 6px 0 0;
        color: #4c6456;
        font-size: 11px;
    }

    /* ============================================================
       PANEL & GRID SECTIONS
       ============================================================ */
    .dashboard-analytics-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: var(--dash-gap);
        margin-bottom: var(--dash-gap);
        align-items: stretch;
    }

    .dashboard-middle {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(280px, 1fr);
        gap: var(--dash-gap);
        margin-bottom: var(--dash-gap);
        align-items: stretch;
    }

    .dashboard-panel {
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.66) 0%, rgba(255, 255, 255, 0.38) 100%) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        border: 1px solid rgba(255, 255, 255, 0.52) !important;
        border-radius: 16px;
        padding: var(--panel-pad-y) var(--panel-pad-x) !important;
        min-width: 0;
        box-shadow: 0 8px 24px rgba(22, 54, 38, 0.05) !important;
        display: flex;
        flex-direction: column;
    }

    .section-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 6px 10px;
        margin: 0 0 clamp(8px, 1vw, 12px);
        padding: 0;
        flex-wrap: wrap;
    }

    .section-head>div:first-child {
        min-width: 0;
        flex: 1 1 auto;
    }

    .section-head-title {
        display: flex;
        align-items: baseline;
        gap: 6px;
        margin: 0 0 2px;
        flex-wrap: wrap;
    }

    .section-head h2 {
        font-size: clamp(14.5px, 1.4vw, 15.5px);
        font-weight: 800;
        color: #163626;
        margin: 0;
        line-height: 1.25;
        letter-spacing: -0.02em;
    }

    .section-head>div:first-child>h2 {
        margin-bottom: 2px;
    }

    .section-head-count {
        font-size: 12px;
        font-weight: 700;
        color: #64786c;
    }

    .section-head p {
        font-size: 11.5px;
        color: #4c6456;
        margin: 0;
        line-height: 1.35;
    }

    .section-head a {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: #1f7a49;
        text-decoration: none;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        padding-top: 1px;
    }

    .section-head a svg {
        width: 14px;
        height: 14px;
    }

    .section-head a:hover {
        color: #145332;
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    /* ============================================================
       CHART CONTROLS & CANVAS
       ============================================================ */
    .chart-year-nav {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 2px;
        padding: 2px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.92);
        border: 1px solid rgba(35, 124, 77, 0.25);
        box-shadow: 0 2px 6px rgba(22, 54, 38, 0.04);
        flex-shrink: 0;
    }

    .chart-year-btn {
        width: 24px;
        height: 24px;
        border: none;
        border-radius: 50%;
        background: transparent;
        color: #1f7a49;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }

    .chart-year-btn:hover:not(:disabled) {
        background: #e5f3e9;
        color: #163626;
    }

    .chart-year-btn:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }

    .chart-year-btn svg {
        width: 14px;
        height: 14px;
    }

    .chart-year-dropdown {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .chart-year-trigger {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        color: #163626;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 800;
        padding: 3px 8px;
        margin: 0;
        border-radius: 999px;
        cursor: pointer;
        font-variant-numeric: tabular-nums;
    }

    .chart-year-trigger:hover,
    .chart-year-dropdown.is-open .chart-year-trigger {
        background: rgba(35, 124, 77, 0.1) !important;
    }

    .chart-year-trigger svg {
        width: 13px;
        height: 13px;
        color: #1f7a49;
        transition: transform .2s ease;
    }

    .chart-year-dropdown.is-open .chart-year-trigger svg {
        transform: rotate(180deg);
    }

    .chart-year-menu {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        min-width: 88px;
        padding: 4px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid rgba(35, 124, 77, 0.22);
        box-shadow: 0 10px 24px rgba(22, 54, 38, 0.14);
        z-index: 40;
        display: none;
        flex-direction: column;
        gap: 2px;
    }

    .chart-year-dropdown.is-open .chart-year-menu {
        display: flex;
    }

    .chart-year-option {
        width: 100%;
        border: none;
        background: transparent;
        color: #163626;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 10px;
        border-radius: 8px;
        text-align: center;
        cursor: pointer;
        font-variant-numeric: tabular-nums;
    }

    .chart-year-option:hover {
        background: #eaf5ed;
        color: #1f7a49;
    }

    .chart-year-option.is-active {
        background: #237c4d;
        color: #ffffff;
    }

    .chart-canvas-wrap {
        position: relative;
        width: 100%;
        min-width: 0;
        height: clamp(205px, 24vw, 250px);
        margin-top: 0;
        padding: clamp(9px, 1.1vw, 12px) clamp(10px, 1.3vw, 14px) clamp(8px, 1vw, 10px);
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(22, 54, 38, 0.08);
        display: flex;
        flex-direction: column;
    }

    .chart-toolbar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px 8px;
        margin-bottom: 4px;
        min-height: 22px;
        flex-wrap: wrap;
    }

    .chart-legend-inline {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 11px;
        font-weight: 600;
        color: #4c6456;
    }

    .chart-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .chart-legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 3px;
        display: inline-block;
    }

    .chart-legend-dot.is-approved {
        background: #237c4d;
    }

    .chart-legend-dot.is-rejected {
        background: #dc4545;
    }

    .chart-click-detail {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 8px;
        border-radius: 999px;
        background: #eaf5ed;
        border: 1px solid rgba(35, 124, 77, 0.28);
        font-size: 11px;
        font-weight: 700;
        color: #163626;
        max-width: 100%;
        flex-wrap: wrap;
    }

    .chart-click-detail.is-hidden {
        display: none;
    }

    .chart-click-detail .detail-approved {
        color: #1b653c;
    }

    .chart-click-detail .detail-rejected {
        color: #b91c1c;
    }

    .chart-click-clear {
        border: none;
        background: transparent;
        color: #5c7265;
        font-size: 13px;
        cursor: pointer;
        padding: 0 2px;
    }

    .chart-canvas-inner {
        position: relative;
        flex: 1;
        min-height: 0;
        min-width: 0;
        width: 100%;
    }

    .chart-canvas-inner canvas {
        cursor: pointer;
        max-width: 100% !important;
    }

    /* ============================================================
       FEED LISTS (PEMINJAMAN MENDATANG & PENGAJUAN TERBARU)
       ============================================================ */
    .upcoming-feed-list,
    .borrower-feed-list {
        display: flex;
        flex-direction: column;
        gap: clamp(8px, 1vw, 10px);
        overflow-y: auto;
        padding: 1px 2px 2px 1px;
        margin-top: 0;
        flex: 1;
        min-width: 0;
        overscroll-behavior: contain;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    .upcoming-feed-list {
        max-height: 250px;
    }

    .borrower-feed-list {
        max-height: 300px;
    }

    .upcoming-feed-list::-webkit-scrollbar,
    .borrower-feed-list::-webkit-scrollbar {
        width: 5px;
    }

    .upcoming-feed-list::-webkit-scrollbar-thumb,
    .borrower-feed-list::-webkit-scrollbar-thumb {
        background: rgba(22, 54, 38, 0.18);
        border-radius: 999px;
    }

    /* KARTU PEMINJAMAN MENDATANG */
    .upcoming-card {
        display: flex;
        align-items: stretch;
        gap: clamp(9px, 1.2vw, 12px);
        padding: clamp(10px, 1.2vw, 13px) clamp(11px, 1.4vw, 14px);
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(22, 54, 38, 0.09);
        box-shadow: 0 2px 8px rgba(22, 54, 38, 0.03);
        transition: background .18s ease, border-color .18s ease, transform .18s ease, box-shadow .18s ease;
        min-width: 0;
    }

    .upcoming-card:hover {
        background: #ffffff;
        border-color: rgba(35, 124, 77, 0.34);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(22, 54, 38, 0.07);
    }

    .upcoming-date-box {
        flex-shrink: 0;
        width: 54px;
        min-height: 58px;
        border-radius: 11px;
        background: linear-gradient(145deg, #eaf5ed 0%, #dff0e5 100%);
        border: 1px solid rgba(35, 124, 77, 0.22);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 5px 4px;
    }

    .upcoming-date-day {
        font-size: 18px;
        font-weight: 800;
        line-height: 1.05;
        color: #163626;
        font-variant-numeric: tabular-nums;
    }

    .upcoming-date-month {
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 0.04em;
        color: #1f7a49;
        margin-top: 2px;
        text-transform: uppercase;
    }

    .upcoming-body {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .upcoming-card-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 6px 8px;
        margin-bottom: 6px;
    }

    .upcoming-heading {
        min-width: 0;
        flex: 1 1 auto;
    }

    .upcoming-title {
        margin: 0;
        font-size: 14px;
        font-weight: 800;
        color: #163626;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        transition: color .15s ease;
    }

    .upcoming-card:hover .upcoming-title {
        color: #1f7a49;
    }

    .upcoming-sub {
        margin: 2px 0 0;
        font-size: 11.5px;
        color: #5c7265;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px 6px;
        min-width: 0;
    }

    .upcoming-sub-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        min-width: 0;
        max-width: 100%;
    }

    .upcoming-sub-item svg {
        width: 12.5px;
        height: 12.5px;
        color: #237c4d;
        flex-shrink: 0;
    }

    .upcoming-sub .event-name {
        font-weight: 600;
        color: #465d50;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .upcoming-sub .sub-dot {
        color: #9cb0a4;
        flex-shrink: 0;
    }

    .upcoming-sub .org-name {
        font-weight: 600;
        color: #1f7a49;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .upcoming-status-pill {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .upcoming-status-pill.is-ongoing {
        background: #dff3e6;
        color: #1b653c;
        border: 1px solid rgba(35, 124, 77, 0.24);
    }

    .upcoming-status-pill.is-ongoing::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #237c4d;
    }

    .upcoming-status-pill.is-upcoming {
        background: #fef3c7;
        color: #854d0e;
        border: 1px solid rgba(217, 119, 6, 0.22);
    }

    .upcoming-schedule-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 5px 10px;
        padding-top: 6px;
        border-top: 1px solid rgba(22, 54, 38, 0.06);
        flex-wrap: wrap;
    }

    .upcoming-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        font-weight: 500;
        color: #3d5446;
        min-width: 0;
    }

    .upcoming-meta-item svg {
        width: 13px;
        height: 13px;
        color: #6b8274;
        flex-shrink: 0;
    }

    .upcoming-meta-item span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    /* KARTU PENGAJUAN TERBARU (SELARAS ADMIN) */
    .proto-card {
        display: block;
        padding: clamp(11px, 1.3vw, 13px) clamp(12px, 1.4vw, 15px);
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(22, 54, 38, 0.09);
        box-shadow: 0 2px 8px rgba(22, 54, 38, 0.03);
        text-decoration: none;
        color: #163626;
        transition: background .18s ease, border-color .18s ease, transform .18s ease, box-shadow .18s ease;
        min-width: 0;
    }

    .proto-card:hover {
        background: #ffffff;
        border-color: rgba(35, 124, 77, 0.34);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(22, 54, 38, 0.07);
    }

    .proto-card-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 6px 10px;
        margin-bottom: 7px;
    }

    .proto-card-heading {
        min-width: 0;
        flex: 1 1 auto;
    }

    .proto-card-title {
        margin: 0;
        font-size: 14.5px;
        font-weight: 800;
        color: #163626;
        line-height: 1.3;
        letter-spacing: -0.015em;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        transition: color .15s ease;
    }

    .proto-card:hover .proto-card-title {
        color: #1f7a49;
    }

    .proto-card-sub {
        margin: 3px 0 0;
        font-size: 12px;
        color: #5c7265;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px 7px;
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

    .proto-card-sub .event-name {
        font-weight: 600;
        color: #465d50;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .proto-card-sub .sub-dot {
        color: #9cb0a4;
        flex-shrink: 0;
    }

    .proto-card-sub .org-name {
        font-weight: 600;
        color: #1f7a49;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .proto-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        line-height: 1.2;
    }

    .proto-badge.pending,
    .proto-badge.revisi {
        background: #fef3c7;
        color: #854d0e;
        border: 1px solid rgba(217, 119, 6, 0.22);
    }

    .proto-badge.disetujui,
    .proto-badge.approved {
        background: #dff3e6;
        color: #1b653c;
        border: 1px solid rgba(35, 124, 77, 0.24);
    }

    .proto-badge.ditolak,
    .proto-badge.rejected {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid rgba(220, 69, 69, 0.22);
    }

    .proto-badge.dibatalkan,
    .proto-badge.cancelled {
        background: #e2e8f0;
        color: #475569;
        border: 1px solid rgba(71, 85, 105, 0.2);
    }

    .proto-schedule-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 5px 10px;
        padding-top: 7px;
        border-top: 1px solid rgba(22, 54, 38, 0.06);
        flex-wrap: wrap;
    }

    .proto-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        color: #3d5446;
        min-width: 0;
    }

    .proto-meta-item svg {
        width: 13.5px;
        height: 13.5px;
        color: #6b8274;
        flex-shrink: 0;
    }

    .proto-meta-item span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .dash-empty-state {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #5e7366;
        padding: clamp(16px, 2.2vw, 26px) 14px;
        font-size: 12.5px;
        background: rgba(255, 255, 255, 0.55);
        border: 1px dashed rgba(22, 54, 38, 0.16);
        border-radius: 13px;
        margin: 0;
    }

    /* ============================================================
       INFORMASI SIPADU
       ============================================================ */
    .guide-list {
        display: flex;
        flex-direction: column;
        gap: clamp(8px, 1vw, 10px);
        margin-top: 0;
        flex: 1;
        min-width: 0;
    }

    .guide-item {
        display: flex;
        align-items: center;
        gap: clamp(9px, 1.1vw, 12px);
        flex: 1;
        min-width: 0;
        background: rgba(255, 255, 255, 0.62) !important;
        border: 1px solid rgba(255, 255, 255, 0.55) !important;
        border-radius: 13px;
        padding: clamp(10px, 1.2vw, 12px) clamp(11px, 1.3vw, 14px);
        transition: background .18s ease;
    }

    .guide-item:hover {
        background: rgba(255, 255, 255, 0.85) !important;
    }

    .guide-icon {
        width: 32px;
        height: 32px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: rgba(33, 128, 77, 0.16);
        color: #1f7a49;
    }

    .guide-icon svg {
        width: 15px;
        height: 15px;
    }

    .guide-item>div:last-child {
        min-width: 0;
    }

    .guide-item strong {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #163626;
        margin-bottom: 2px;
    }

    .guide-item p {
        font-size: 11px;
        color: #4c6456;
        line-height: 1.38;
        margin: 0;
    }

    /* ============================================================
       AUDITORIUM CAROUSEL
       ============================================================ */
    .auditorium-carousel-wrap {
        position: relative;
        min-width: 0;
        width: 100%;
    }

    .auditorium-carousel-controls {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }

    .auditorium-arrow {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(35, 124, 77, .22);
        border-radius: 50%;
        background: rgba(255, 255, 255, .82);
        color: #237c4d;
        cursor: pointer;
        transition: background .18s ease;
    }

    .auditorium-arrow:hover {
        background: #e5f3e9;
    }

    .auditorium-arrow svg {
        width: 16px;
        height: 16px;
    }

    .auditorium-cards {
        display: flex;
        gap: clamp(10px, 1.4vw, 16px);
        overflow-x: auto;
        scroll-behavior: smooth;
        scroll-snap-type: x mandatory;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
        padding: 1px 0 4px;
    }

    .auditorium-cards::-webkit-scrollbar {
        height: 5px;
    }

    .auditorium-cards::-webkit-scrollbar-thumb {
        background: rgba(22, 54, 38, 0.18);
        border-radius: 999px;
    }

    .auditorium-cards>.auditorium-card {
        flex: 0 0 calc((100% - 32px) / 3);
        scroll-snap-align: start;
    }

    .auditorium-card {
        background: rgba(255, 255, 255, 0.85) !important;
        border: 1px solid rgba(255, 255, 255, 0.65) !important;
        border-radius: 14px !important;
        overflow: hidden !important;
        min-width: 0;
        box-shadow: 0 4px 16px rgba(22, 54, 38, 0.05) !important;
        display: flex;
        flex-direction: column;
        cursor: pointer;
        padding: 0 !important;
        transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
    }

    .auditorium-card:hover {
        transform: translateY(-3px);
        background: rgba(255, 255, 255, 0.96) !important;
    }

    .auditorium-card.is-inactive-card {
        background: rgba(255, 255, 255, 0.72) !important;
        border-color: rgba(252, 165, 165, 0.65) !important;
    }

    .auditorium-image-wrap,
    .aud-slider {
        width: 100%;
        height: clamp(148px, 18vw, 175px);
        overflow: hidden;
        position: relative;
        background: #eaf4ee;
    }

    .aud-slider.is-modal-slider {
        height: 240px;
    }

    .aud-slider-track {
        display: flex;
        width: 100%;
        height: 100%;
        transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .aud-slide {
        flex: 0 0 100%;
        width: 100%;
        height: 100%;
    }

    .aud-slide img,
    .auditorium-card img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        display: block !important;
    }

    .aud-slider-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 3;
        width: 28px;
        height: 28px;
        border: none;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.9);
        color: #163626;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .aud-slider-btn.prev {
        left: 10px;
    }

    .aud-slider-btn.next {
        right: 10px;
    }

    .aud-slider-count {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 3;
        padding: 3px 9px;
        border-radius: 999px;
        background: rgba(15, 32, 23, 0.62);
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 700;
    }

    .aud-slider.is-modal-slider .aud-slider-count {
        right: auto;
        left: 14px;
        top: 14px;
    }

    .aud-slider-dots {
        position: absolute;
        bottom: 9px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 3;
        display: flex;
        gap: 5px;
        padding: 4px 8px;
        border-radius: 999px;
        background: rgba(15, 32, 23, 0.38);
    }

    .aud-slider-dot {
        width: 6px;
        height: 6px;
        padding: 0;
        border: none;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.52);
        cursor: pointer;
    }

    .aud-slider-dot.is-active {
        width: 14px;
        border-radius: 999px;
        background: #ffffff;
    }

    .auditorium-no-image {
        width: 100%;
        height: clamp(148px, 18vw, 175px);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background: linear-gradient(135deg, #dff0e5, #eef7f1);
        color: #237c4d;
        font-size: 12px;
        font-weight: 700;
    }

    .auditorium-no-image svg {
        width: 28px;
        height: 28px;
    }

    .auditorium-card-content {
        padding: clamp(11px, 1.4vw, 15px) clamp(12px, 1.5vw, 16px) clamp(12px, 1.5vw, 16px);
        display: flex;
        flex-direction: column;
        flex: 1;
        min-width: 0;
    }

    .auditorium-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 5px;
    }

    .auditorium-card-content h3 {
        margin: 0;
        color: #163626;
        font-size: 15px;
        font-weight: 800;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .aud-status-pill {
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .aud-status-pill.is-active {
        color: #065f46;
        background: #bbf7d0;
        border: 1px solid #34d399;
    }

    .aud-status-pill.is-inactive {
        color: #991b1b;
        background: #fee2e2;
        border: 1px solid #fca5a5;
    }

    .auditorium-description {
        color: #4c6456;
        font-size: 11.5px;
        line-height: 1.45;
        margin: 0 0 8px;
        display: -webkit-box;
        line-clamp: 2;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .auditorium-meta {
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin-bottom: 10px;
    }

    .auditorium-meta span {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        font-size: 11px;
        color: #3c5446;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .auditorium-meta svg {
        width: 14px;
        height: 14px;
        color: #237c4d;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .aud-inactive-alert {
        margin-bottom: 10px;
        padding: 8px 10px;
        border-radius: 9px;
        background: rgba(254, 242, 242, 0.96);
        border: 1px solid #fca5a5;
        color: #991b1b;
        font-size: 11px;
        line-height: 1.45;
    }

    .aud-inactive-alert strong {
        display: block;
        color: #7f1d1d;
        margin-bottom: 2px;
    }

    .auditorium-actions {
        margin-top: auto;
    }

    .auditorium-actions a,
    .auditorium-actions button.btn-booking,
    .auditorium-actions .btn-booking-disabled {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none;
        padding: 9px 12px;
        border-radius: 9px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .auditorium-actions a svg,
    .auditorium-actions button.btn-booking svg,
    .auditorium-actions .btn-booking-disabled svg {
        width: 15px;
        height: 15px;
    }

    .btn-booking {
        color: #ffffff;
        background: #237c4d;
        border: 1px solid #237c4d;
    }

    .btn-booking:hover {
        background: #1a633c;
        color: #ffffff;
    }

    .btn-booking-disabled {
        color: #991b1b;
        background: rgba(254, 226, 226, 0.9);
        border: 1px solid #fca5a5;
        cursor: not-allowed;
    }

    .empty-auditorium {
        background: rgba(255, 255, 255, 0.42);
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 12px;
        padding: clamp(16px, 2vw, 22px) 14px;
        text-align: center;
        color: #4c6456;
        font-size: 13px;
        width: 100%;
    }

    /* ============================================================
       DRAWER DETAIL AUDITORIUM
       ============================================================ */
    .auditorium-modal {
        position: fixed;
        inset: 0;
        z-index: 99990;
        display: flex;
        align-items: stretch;
        justify-content: flex-end;
        padding: clamp(8px, 1.5vw, 12px);
        background: rgba(12, 28, 19, 0.36);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.32s ease, visibility 0.32s ease;
    }

    .auditorium-modal.show {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .auditorium-modal-box {
        position: relative;
        width: min(490px, calc(100vw - 24px));
        height: 100%;
        max-height: calc(100dvh - 24px);
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #e2ebe5;
        border-radius: 20px;
        box-shadow: -14px 0 44px rgba(12, 32, 21, 0.2);
        transform: translate3d(calc(100% + 28px), 0, 0);
        transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .auditorium-modal.show .auditorium-modal-box {
        transform: translate3d(0, 0, 0);
    }

    .modal-close {
        position: sticky;
        float: right;
        top: 12px;
        right: 12px;
        margin-right: 12px;
        margin-bottom: -40px;
        z-index: 4;
        width: 34px;
        height: 34px;
        border: 1px solid #dce5df;
        border-radius: 10px;
        background: rgba(255, 255, 255, .95);
        color: #163626;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .modal-close svg {
        width: 17px;
        height: 17px;
    }

    .modal-no-image {
        width: 100%;
        min-height: 185px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: linear-gradient(135deg, #eaf5ed, #f4f8f5);
        color: #237c4d;
        font-size: 12px;
        font-weight: 700;
    }

    .modal-no-image svg {
        width: 44px;
        height: 44px;
    }

    .modal-content {
        padding: clamp(16px, 2vw, 22px) clamp(16px, 2.2vw, 24px) clamp(18px, 2.2vw, 24px);
    }

    .modal-title-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
    }

    .modal-content h2 {
        color: #163626;
        font-size: 20px;
        font-weight: 800;
        margin: 0;
    }

    .modal-description {
        font-size: 13px;
        color: #4c6456;
        line-height: 1.65;
        margin-bottom: 14px;
        white-space: pre-line;
    }

    .modal-deactivation-box {
        margin-bottom: 14px;
        padding: 10px 12px;
        border-radius: 12px;
        background: #fef2f2;
        border: 1px solid #fca5a5;
        color: #991b1b;
        font-size: 12.5px;
    }

    .modal-info-title {
        color: #163626;
        font-size: 13px;
        font-weight: 800;
        margin: 14px 0 8px;
    }

    .modal-info-list {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    .modal-info-item {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        font-size: 12.5px;
        color: #4c6456;
        line-height: 1.55;
    }

    .modal-info-item strong {
        color: #163626;
    }

    .modal-info-item svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        color: #237c4d;
        margin-top: 2px;
    }

    .modal-facilities {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .facility-tag {
        padding: 6px 10px;
        border-radius: 8px;
        background: #eaf5ed;
        color: #237c4d;
        font-size: 11.5px;
        font-weight: 600;
    }

    .modal-actions {
        margin-top: 18px;
        padding-top: 14px;
        border-top: 1px solid #ebf0ed;
        display: flex;
        justify-content: flex-end;
    }

    .modal-actions a,
    .modal-actions button.modal-btn-booking,
    .modal-actions .modal-btn-disabled {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border-radius: 10px;
        padding: 10px 16px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .modal-actions a,
    .modal-actions button.modal-btn-booking {
        background: #237c4d;
        color: #ffffff;
        border: 1px solid #237c4d;
    }

    .modal-actions .modal-btn-disabled {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
        cursor: not-allowed;
    }

    /* ============================================================
       MODAL PROFIL BELUM LENGKAP (SELARAS AJUKAN PEMINJAMAN + TOMBOL TUTUP)
       ============================================================ */
    .profile-guard-backdrop {
        position: fixed;
        inset: 0;
        z-index: 99996;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 14px;
        background-color: rgba(12, 28, 19, 0.36);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        overscroll-behavior: contain;
        transition: opacity .26s ease, visibility .26s ease;
    }

    .profile-guard-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .profile-guard-modal {
        width: min(460px, 100%);
        max-height: calc(100dvh - 28px);
        overflow-y: auto;
        overscroll-behavior: contain;
        background-color: #ffffff;
        border: 1px solid #e2ebe5;
        border-radius: 20px;
        padding: clamp(18px, 2.5vw, 24px);
        box-shadow: 0 20px 48px rgba(12, 32, 21, 0.22);
        transform: translateY(10px) scale(0.98);
        transition: transform .26s cubic-bezier(.22, 1, .36, 1);
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    }

    .profile-guard-backdrop.is-open .profile-guard-modal {
        transform: translateY(0) scale(1);
    }

    .profile-guard-head {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 10px;
        margin-bottom: 10px;
    }

    .profile-guard-icon-wrap {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background-color: #fef3c7;
        border: 1px solid rgba(217, 119, 6, .28);
        color: #b45309;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .profile-guard-title {
        margin: 0;
        font-size: 17px;
        font-weight: 800;
        line-height: 1.3;
        color: #163626;
    }

    .profile-guard-desc {
        margin: 0 0 12px;
        font-size: 13px;
        line-height: 1.5;
        color: #4c6456;
    }

    .profile-guard-list-box {
        padding: 10px 12px;
        border-radius: 12px;
        background-color: #fef9ec;
        border: 1px solid rgba(217, 119, 6, .26);
        margin-bottom: 16px;
    }

    .profile-guard-list-title {
        display: block;
        font-size: 11.5px;
        font-weight: 800;
        color: #92400e;
        margin-bottom: 6px;
    }

    .profile-guard-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .profile-guard-chip {
        padding: 4px 10px;
        border-radius: 999px;
        background-color: #ffffff;
        border: 1px solid rgba(217, 119, 6, .35);
        color: #92400e;
        font-size: 11.5px;
        font-weight: 700;
    }

    .profile-guard-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
    }

    .profile-guard-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        padding: 0 15px;
        border-radius: 10px;
        border: 1px solid rgba(22, 54, 38, .18);
        background-color: #ffffff;
        color: #163626;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: background-color .18s ease, border-color .18s ease;
    }

    .profile-guard-btn-secondary:hover {
        background-color: #f3f7f4;
        border-color: rgba(22, 54, 38, .3);
    }

    .profile-guard-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 38px;
        padding: 0 16px;
        border-radius: 10px;
        border: 1px solid #176139;
        background-color: #1f7a49;
        color: #ffffff !important;
        text-decoration: none !important;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
    }

    .profile-guard-btn-primary:hover {
        background-color: #176139;
    }

    /* ============================================================
       RESPONSIVE BREAKPOINTS (DESKTOP, TABLET, & HP)
       ============================================================ */
    @media (max-width: 1199px) {
        .auditorium-cards>.auditorium-card {
            flex-basis: calc((100% - 14px) / 2);
        }
    }

    @media (max-width: 991px) {
        .dashboard-topbar {
            flex-direction: column;
            align-items: flex-start;
            justify-content: flex-start;
            gap: 8px;
            margin-bottom: 12px;
        }

        .dashboard-welcome {
            flex: 0 0 auto;
            width: 100%;
        }

        .dashboard-analytics-row,
        .dashboard-middle {
            grid-template-columns: minmax(0, 1fr);
        }

        .stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .upcoming-feed-list,
        .borrower-feed-list {
            max-height: 290px;
        }
    }

    @media (max-width: 768px) {
        .dashboard-page {
            --dash-gap: 11px;
            --panel-pad-y: 12px;
            --panel-pad-x: 13px;
        }

        .dashboard-topbar {
            gap: 8px;
            margin-bottom: 11px;
        }

        .dashboard-topbar .dashboard-action {
            min-height: 38px;
            padding: 8px 15px;
        }

        .auditorium-cards>.auditorium-card {
            flex-basis: 86%;
        }

        .modal-actions a,
        .modal-actions button.modal-btn-booking,
        .modal-actions .modal-btn-disabled {
            width: 100%;
        }
    }

    @media (max-width: 600px) {
        .dashboard-page {
            --dash-pad-top: 0px;
            --dash-pad-bottom: 16px;
            --dash-gap: 10px;
            --panel-pad-y: 11px;
            --panel-pad-x: 12px;
        }

        .dashboard-topbar {
            flex-direction: column;
            align-items: stretch;
            justify-content: flex-start;
            gap: 7px;
            margin-bottom: 10px;
        }

        .dashboard-welcome {
            flex: 0 0 auto;
            width: 100%;
        }

        .dashboard-welcome h1 {
            margin: 0 0 2px;
            line-height: 1.22;
        }

        .dashboard-welcome p {
            margin: 0;
            line-height: 1.35;
        }

        .dashboard-topbar .dashboard-action {
            width: 100%;
            min-height: 38px;
            padding: 8px 14px;
            margin-top: 0;
        }

        .stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 10px;
        }

        .stat-card {
            padding: 10px 11px;
            border-radius: 13px;
        }

        .stat-top {
            gap: 6px;
            margin-bottom: 4px;
        }

        .stat-icon {
            width: 26px;
            height: 26px;
            border-radius: 8px;
        }

        .stat-icon svg {
            width: 14px;
            height: 14px;
        }

        .stat-card p {
            margin-top: 2px;
        }

        .dashboard-panel {
            border-radius: 14px;
        }

        .section-head {
            align-items: flex-start;
            flex-wrap: nowrap;
            gap: 8px;
            margin-bottom: 8px;
        }

        .section-head>div:first-child {
            flex: 1 1 auto;
            min-width: 0;
        }

        .section-head-title {
            gap: 5px;
            margin-bottom: 2px;
        }

        .section-head p {
            line-height: 1.32;
        }

        .section-head a {
            font-size: 11.5px;
            gap: 3px;
            padding-top: 2px;
        }

        .section-head a svg {
            width: 13px;
            height: 13px;
        }

        .chart-year-nav {
            padding: 2px;
            gap: 1px;
        }

        .chart-year-btn {
            width: 22px;
            height: 22px;
        }

        .chart-year-trigger {
            padding: 2px 6px;
            gap: 3px;
        }

        .chart-canvas-wrap {
            height: 195px;
            padding: 8px 8px 6px;
            border-radius: 12px;
        }

        .chart-toolbar-row {
            gap: 4px 8px;
            margin-bottom: 4px;
            min-height: 20px;
        }

        .upcoming-feed-list,
        .borrower-feed-list {
            max-height: 260px;
            gap: 8px;
        }

        .upcoming-card {
            padding: 9px 10px;
            gap: 9px;
            border-radius: 12px;
        }

        .upcoming-date-box {
            width: 46px;
            min-height: 50px;
            border-radius: 10px;
            padding: 4px 3px;
        }

        .upcoming-date-day {
            font-size: 15px;
        }

        .upcoming-card-top,
        .proto-card-top {
            flex-wrap: nowrap;
            align-items: flex-start;
            gap: 6px;
            margin-bottom: 5px;
        }

        .proto-card {
            padding: 10px 11px;
            border-radius: 12px;
        }

        .upcoming-schedule-bar,
        .proto-schedule-bar {
            flex-direction: row;
            align-items: center;
            justify-content: flex-start;
            flex-wrap: wrap;
            gap: 3px 10px;
            padding-top: 5px;
        }

        .dash-empty-state {
            padding: 16px 12px;
            border-radius: 11px;
        }

        .guide-list {
            gap: 7px;
        }

        .guide-item {
            padding: 9px 11px;
            gap: 9px;
            border-radius: 11px;
        }

        .guide-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
        }

        .auditorium-arrow {
            width: 28px;
            height: 28px;
        }

        .auditorium-arrow svg {
            width: 15px;
            height: 15px;
        }

        .auditorium-cards {
            gap: 10px;
            padding: 0 0 2px;
        }

        .auditorium-cards>.auditorium-card {
            flex-basis: 86%;
        }

        .auditorium-image-wrap,
        .aud-slider,
        .auditorium-no-image {
            height: 138px;
        }

        .auditorium-card-content {
            padding: 10px 12px 11px;
        }

        .auditorium-card-head {
            gap: 6px;
            margin-bottom: 4px;
        }

        .auditorium-description {
            margin-bottom: 6px;
        }

        .auditorium-meta {
            gap: 3px;
            margin-bottom: 8px;
        }

        .auditorium-actions a,
        .auditorium-actions button.btn-booking,
        .auditorium-actions .btn-booking-disabled {
            padding: 8px 10px;
        }

        .auditorium-modal {
            padding: 8px;
        }

        .auditorium-modal-box {
            width: calc(100vw - 16px);
            max-height: calc(100dvh - 16px);
            border-radius: 16px;
        }

        .aud-slider.is-modal-slider {
            height: 195px !important;
        }

        .profile-guard-actions {
            flex-direction: column-reverse;
            align-items: stretch;
        }

        .profile-guard-btn-secondary,
        .profile-guard-btn-primary {
            width: 100%;
        }
    }

    @media (max-width: 480px) {
        .dashboard-topbar {
            gap: 6px;
            margin-bottom: 9px;
        }

        .dashboard-welcome h1 {
            font-size: 18px;
            margin-bottom: 2px;
        }

        .dashboard-welcome p {
            font-size: 12px;
            line-height: 1.32;
        }

        .dashboard-topbar .dashboard-action {
            min-height: 36px;
            font-size: 12px;
        }

        .stat-card strong {
            font-size: 22px;
        }
    }

    @media (max-width: 330px) {
        .stats {
            grid-template-columns: minmax(0, 1fr);
        }

        .section-head {
            flex-wrap: wrap;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .proto-card,
        .upcoming-card,
        .auditorium-card,
        .dashboard-action,
        .auditorium-modal,
        .auditorium-modal-box {
            transition: none;
        }
    }
</style>

<div class="dashboard-page"
    id="dashboardPageWrapper"
    data-user-id="{{ auth()->id() }}"
    data-profile-complete="{{ $isProfileComplete ? '1' : '0' }}"
    data-profile-url="{{ $profileEditUrl }}"
    data-booking-create-url="{{ $bookingCreateBaseUrl }}"
    data-bookings-index-url="{{ $bookingsIndexBaseUrl }}"
    data-draft-url="{{ $draftSyncUrl }}"
    data-csrf-token="{{ csrf_token() }}"
    data-missing-fields='@json($missingProfileFields)'>

    {{-- HEADER DASHBOARD --}}
    <div class="dashboard-topbar">
        <div class="dashboard-welcome">
            <h1 data-typewriter="Selamat datang, {{ $user->name }}!">Selamat datang, {{ $user->name }}!</h1>
            <p>Temukan auditorium impian Anda untuk pengajuan peminjaman Anda.</p>
        </div>

        @if($hasActiveAuditorium)
        @if($isProfileComplete)
        <a class="dashboard-action"
            href="{{ $bookingCreateBaseUrl }}"
            onclick="handleDashboardBookingStart(event, this.href)">
            <i data-lucide="plus"></i>
            Ajukan Peminjaman
        </a>
        @else
        <button type="button"
            class="dashboard-action"
            data-booking-url="{{ $bookingCreateBaseUrl }}"
            onclick="handleProfileGuardedBooking(event, this.dataset.bookingUrl)">
            <i data-lucide="plus"></i>
            Ajukan Peminjaman
        </button>
        @endif
        @else
        <button type="button" class="dashboard-action is-disabled" disabled aria-disabled="true">
            <i data-lucide="ban"></i>
            Ajukan Peminjaman
        </button>
        @endif
    </div>

    {{-- 4 SCORECARD STATISTIK --}}
    <div class="stats">
        <div class="stat-card">
            <div class="stat-top">
                <small>Total Pengajuan</small>
                <span class="stat-icon blue"><i data-lucide="calendar-days"></i></span>
            </div>
            <strong>{{ $stats['total'] }}</strong>
            <p>Seluruh pengajuan Anda</p>
        </div>
        <div class="stat-card">
            <div class="stat-top">
                <small>Pending</small>
                <span class="stat-icon amber"><i data-lucide="clock"></i></span>
            </div>
            <strong>{{ $stats['pending'] }}</strong>
            <p>Menunggu keputusan Admin</p>
        </div>
        <div class="stat-card">
            <div class="stat-top">
                <small>Disetujui</small>
                <span class="stat-icon green"><i data-lucide="check-circle-2"></i></span>
            </div>
            <strong>{{ $stats['approved'] }}</strong>
            <p>Pengajuan telah disetujui</p>
        </div>
        <div class="stat-card">
            <div class="stat-top">
                <small>Ditolak</small>
                <span class="stat-icon red"><i data-lucide="x-circle"></i></span>
            </div>
            <strong>{{ $stats['rejected'] }}</strong>
            <p>Lihat detail alasan</p>
        </div>
    </div>

    {{-- BARIS ANALITIK & PEMINJAMAN MENDATANG --}}
    <div class="dashboard-analytics-row">
        <div class="dashboard-panel">
            <div class="section-head">
                <div>
                    <div class="section-head-title">
                        <h2>Statistik Peminjaman</h2>
                    </div>
                    <p>Klik atau arahkan kursor pada grafik untuk rincian bulanan</p>
                </div>

                <div class="chart-year-nav" aria-label="Pilih tahun statistik peminjaman">
                    <button type="button" class="chart-year-btn" id="chartPrevYearBtn" aria-label="Tahun sebelumnya">
                        <i data-lucide="chevron-left"></i>
                    </button>
                    <div class="chart-year-dropdown" id="chartYearDropdown">
                        <button type="button" class="chart-year-trigger" id="chartYearTrigger" aria-haspopup="listbox" aria-expanded="false">
                            <span id="chartYearLabel">{{ $defaultYearSafe }}</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div class="chart-year-menu" id="chartYearMenu" role="listbox">
                            @foreach($availableYearsSafe as $yr)
                            <button type="button"
                                class="chart-year-option {{ (int) $yr === $defaultYearSafe ? 'is-active' : '' }}"
                                data-year="{{ $yr }}"
                                role="option"
                                aria-selected="{{ (int) $yr === $defaultYearSafe ? 'true' : 'false' }}">
                                {{ $yr }}
                            </button>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" class="chart-year-btn" id="chartNextYearBtn" aria-label="Tahun berikutnya">
                        <i data-lucide="chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="chart-canvas-wrap">
                <div class="chart-toolbar-row">
                    <div class="chart-legend-inline">
                        <span class="chart-legend-item"><span class="chart-legend-dot is-approved"></span>Disetujui</span>
                        <span class="chart-legend-item"><span class="chart-legend-dot is-rejected"></span>Ditolak</span>
                    </div>
                    <div class="chart-click-detail is-hidden" id="chartClickDetail">
                        <span id="chartDetailMonth">Jan 2026</span>
                        <span>•</span>
                        <span class="detail-approved" id="chartDetailApproved">Disetujui: 0</span>
                        <span>|</span>
                        <span class="detail-rejected" id="chartDetailRejected">Ditolak: 0</span>
                        <button type="button" class="chart-click-clear" id="chartDetailClose" aria-label="Tutup rincian">&times;</button>
                    </div>
                </div>
                <div class="chart-canvas-inner">
                    <canvas id="sipaduBorrowerChart"
                        data-labels='@json($chartLabelsSafe)'
                        data-yearly='@json($chartByYearSafe)'
                        data-years='@json($availableYearsSafe)'
                        data-default-year="{{ $defaultYearSafe }}"></canvas>
                </div>
            </div>
        </div>

        <div class="dashboard-panel" id="borrowerUpcomingPanel">
            <div class="section-head">
                <div>
                    <div class="section-head-title">
                        <h2>Peminjaman Mendatang</h2>
                        <span class="section-head-count" id="borrowerUpcomingCount">({{ $upcomingList->count() }})</span>
                    </div>
                    <p>Jadwal penggunaan auditorium terdekat yang telah disetujui</p>
                </div>
            </div>

            @if($upcomingList->isNotEmpty())
            <div class="upcoming-feed-list" id="borrowerUpcomingList">
                @foreach($upcomingList as $item)
                @php
                $tglObj = ($item->display_date ? \Carbon\Carbon::parse($item->display_date, 'Asia/Jakarta') : \Carbon\Carbon::parse($item->booking_date, 'Asia/Jakarta'))->locale('id');
                $diffDays = (int) $todayStartJakarta->diffInDays($tglObj->copy()->startOfDay(), false);
                $endTimeRaw = !empty($item->end_time)
                ? trim((string) $item->end_time)
                : (!empty($item->display_end_time) ? str_replace('.', ':', trim((string) $item->display_end_time)) . ':00' : '23:59:59');
                $endTimestampMs = \Carbon\Carbon::parse($tglObj->toDateString() . ' ' . $endTimeRaw, 'Asia/Jakarta')->valueOf();
                $startFmt = $item->display_start_time ?? str_replace(':', '.', substr((string) $item->start_time, 0, 5));
                $endFmt = $item->display_end_time ?? str_replace(':', '.', substr((string) $item->end_time, 0, 5));
                $venueName = optional($item->auditorium)->name ?? $item->event_name ?? 'Auditorium';
                $eventName = trim((string) ($item->event_name ?? ''));
                $hasDistinctEvent = $eventName !== '' && strcasecmp($eventName, (string) $venueName) !== 0;
                $organizerName = trim((string) ($item->display_organizer ?? ($item->organization ?: (optional($item->user)->name ?? ''))));
                $isToday = $diffDays <= 0;
                    @endphp
                    <div class="upcoming-card" data-end-ts="{{ $endTimestampMs }}">
                    <div class="upcoming-date-box">
                        <span class="upcoming-date-day">{{ $tglObj->format('d') }}</span>
                        <span class="upcoming-date-month">{{ strtoupper($tglObj->translatedFormat('M Y')) }}</span>
                    </div>
                    <div class="upcoming-body">
                        <div class="upcoming-card-top">
                            <div class="upcoming-heading">
                                <h3 class="upcoming-title" title="{{ $venueName }}">{{ $venueName }}</h3>
                                @if($hasDistinctEvent || $organizerName !== '')
                                <p class="upcoming-sub">
                                    @if($hasDistinctEvent)
                                    <span class="upcoming-sub-item" title="{{ $eventName }}">
                                        <i data-lucide="bookmark"></i>
                                        <span class="event-name">{{ $eventName }}</span>
                                    </span>
                                    @endif
                                    @if($hasDistinctEvent && $organizerName !== '')
                                    <span class="sub-dot">•</span>
                                    @endif
                                    @if($organizerName !== '')
                                    <span class="upcoming-sub-item" title="{{ $organizerName }}">
                                        <i data-lucide="user"></i>
                                        <span class="org-name">{{ $organizerName }}</span>
                                    </span>
                                    @endif
                                </p>
                                @endif
                            </div>
                            <span class="upcoming-status-pill {{ $isToday ? 'is-ongoing' : 'is-upcoming' }}">
                                {{ $isToday ? 'Hari ini' : ('Dalam ' . $diffDays . ' hari') }}
                            </span>
                        </div>
                        <div class="upcoming-schedule-bar">
                            <div class="upcoming-meta-item">
                                <i data-lucide="calendar"></i>
                                <span>{{ $tglObj->translatedFormat('d F Y') }}</span>
                            </div>
                            <div class="upcoming-meta-item">
                                <i data-lucide="clock"></i>
                                <span>{{ $startFmt }} WIB - {{ $endFmt }} WIB</span>
                            </div>
                        </div>
                    </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="dash-empty-state">Belum ada jadwal peminjaman auditorium mendatang.</div>
        @endif
    </div>
</div>

{{-- BARIS PENGAJUAN TERBARU & INFORMASI SIPADU --}}
<div class="dashboard-middle">
    <div class="dashboard-panel">
        <div class="section-head">
            <div>
                <div class="section-head-title">
                    <h2>Pengajuan Terbaru</h2>
                    <span class="section-head-count">({{ $bookings->count() }})</span>
                </div>
                <p>Klik pengajuan untuk langsung membuka detail beserta nomor kodenya</p>
            </div>
            <a href="{{ $bookingsIndexBaseUrl }}">
                Lihat semua
                <i data-lucide="arrow-right"></i>
            </a>
        </div>

        @if($bookings->isNotEmpty())
        <div class="borrower-feed-list">
            @foreach($bookings as $b)
            @php
            $bCode = !empty($b->submission_code)
            ? (string) $b->submission_code
            : 'SPD-' . str_pad((int) $b->id, 4, '0', STR_PAD_LEFT);
            $statusRaw = strtolower(trim((string) $b->status));
            $badgeClass = match ($statusRaw) {
            'disetujui', 'approved' => 'disetujui',
            'ditolak', 'rejected' => 'ditolak',
            'perlu revisi' => 'revisi',
            'dibatalkan', 'cancelled' => 'dibatalkan',
            default => 'pending',
            };
            $bDate = $b->booking_date
            ? \Carbon\Carbon::parse($b->booking_date, 'Asia/Jakarta')->locale('id')->translatedFormat('d F Y')
            : '-';
            $bTime = !empty($b->start_time)
            ? str_replace(':', '.', substr($b->start_time, 0, 5)) . ' WIB'
            . (!empty($b->end_time) ? ' - ' . str_replace(':', '.', substr($b->end_time, 0, 5)) . ' WIB' : '')
            : 'Waktu menyesuaikan';
            $bOrg = trim((string) ($b->organization ?? ''));
            $bVenue = optional($b->auditorium)->name ?? $b->event_name;
            $hasDistinctEvent = !empty(optional($b->auditorium)->name) && !empty($b->event_name);
            $bookingDetailUrl = route($routePrefix . '.bookings', [
            'q' => $bCode,
            'search' => $bCode,
            'booking_id' => $b->id,
            'open' => $b->id,
            ]);
            @endphp
            <a href="{{ $bookingDetailUrl }}"
                class="proto-card"
                data-booking-id="{{ $b->id }}"
                data-booking-code="{{ $bCode }}">
                <div class="proto-card-top">
                    <div class="proto-card-heading">
                        <h3 class="proto-card-title">{{ $bVenue }}</h3>
                        @if($hasDistinctEvent || $bOrg !== '')
                        <p class="proto-card-sub">
                            @if($hasDistinctEvent)
                            <span class="proto-sub-item" title="{{ $b->event_name }}">
                                <i data-lucide="bookmark"></i>
                                <span class="event-name">{{ $b->event_name }}</span>
                            </span>
                            @endif
                            @if($hasDistinctEvent && $bOrg !== '')
                            <span class="sub-dot">•</span>
                            @endif
                            @if($bOrg !== '')
                            <span class="proto-sub-item" title="{{ $bOrg }}">
                                <i data-lucide="user"></i>
                                <span class="org-name">{{ $bOrg }}</span>
                            </span>
                            @endif
                        </p>
                        @endif
                    </div>
                    <span class="proto-badge {{ $badgeClass }}">{{ $b->status }}</span>
                </div>
                <div class="proto-schedule-bar">
                    <div class="proto-meta-item">
                        <i data-lucide="calendar"></i>
                        <span>{{ $bDate }}</span>
                    </div>
                    <div class="proto-meta-item">
                        <i data-lucide="clock"></i>
                        <span>{{ $bTime }}</span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
        @else
        <div class="dash-empty-state">Belum ada pengajuan peminjaman.</div>
        @endif
    </div>

    <div class="dashboard-panel">
        <div class="section-head">
            <div>
                <h2>Informasi SIPADU</h2>
                <p>Panduan singkat peminjaman</p>
            </div>
            <a href="{{ route($routePrefix . '.guides') }}">
                Informasi lebih lanjut
                <i data-lucide="arrow-right"></i>
            </a>
        </div>
        <div class="guide-list">
            <div class="guide-item">
                <div class="guide-icon"><i data-lucide="building-2"></i></div>
                <div>
                    <strong>Pilih Auditorium</strong>
                    <p>Lihat informasi ruangan sebelum mengajukan peminjaman.</p>
                </div>
            </div>
            <div class="guide-item">
                <div class="guide-icon"><i data-lucide="file-check"></i></div>
                <div>
                    <strong>Lengkapi Pengajuan</strong>
                    <p>Isi informasi kegiatan dan jadwal dengan benar.</p>
                </div>
            </div>
            <div class="guide-item">
                <div class="guide-icon"><i data-lucide="list-checks"></i></div>
                <div>
                    <strong>Pantau Status</strong>
                    <p>Pantau perkembangan pengajuan di menu Peminjaman Saya.</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- PILIHAN AUDITORIUM --}}
<div class="dashboard-panel auditorium-section">
    <div class="section-head">
        <div>
            <h2>Pilihan Auditorium</h2>
            <p>Geser untuk melihat auditorium lainnya</p>
        </div>
        <div class="auditorium-carousel-controls">
            <button type="button" class="auditorium-arrow" aria-label="Auditorium sebelumnya" onclick="scrollAuditoriums(this, -1)">
                <i data-lucide="chevron-left"></i>
            </button>
            <button type="button" class="auditorium-arrow" aria-label="Auditorium berikutnya" onclick="scrollAuditoriums(this, 1)">
                <i data-lucide="chevron-right"></i>
            </button>
        </div>
    </div>

    <div class="auditorium-carousel-wrap">
        <div class="auditorium-cards" id="auditoriumCards">
            @forelse($auditoriums as $a)
            @php
            $isActive = (bool) ($a->is_active ?? true);
            $deactivationReason = trim((string) ($a->deactivation_reason ?? $a->inactive_reason ?? $a->keterangan_nonaktif ?? $a->alasan_nonaktif ?? $a->notes ?? $a->note ?? ''));
            $description = is_string($a->description) && trim($a->description) !== '' ? $a->description : 'Informasi auditorium belum tersedia.';
            $lokasiKampus = is_string($a->lokasi_kampus) && trim($a->lokasi_kampus) !== '' ? trim($a->lokasi_kampus) : (is_string($a->location) && trim($a->location) !== '' ? trim($a->location) : 'Lokasi kampus belum tersedia');
            $lokasiGedung = is_string($a->lokasi_gedung) && trim($a->lokasi_gedung) !== '' ? trim($a->lokasi_gedung) : null;
            $jamOperasional = ($a->jam_mulai ? \Carbon\Carbon::parse($a->jam_mulai)->format('H:i') : '07:00') . ' - ' . ($a->jam_selesai ? \Carbon\Carbon::parse($a->jam_selesai)->format('H:i') : '17:00');
            $capacity = is_scalar($a->capacity) && trim((string) $a->capacity) !== '' ? (is_numeric($a->capacity) ? $a->capacity . ' orang' : $a->capacity) : 'Belum tersedia';

            $rawFacilities = $a->facilities;
            if (is_string($rawFacilities)) {
            $decodedFacilities = json_decode($rawFacilities, true);
            $rawFacilities = is_array($decodedFacilities) ? $decodedFacilities : array_filter(array_map('trim', explode(',', $rawFacilities)));
            }
            $facilities = array_filter(is_array($rawFacilities) ? $rawFacilities : [], fn ($item) => is_scalar($item) && trim((string) $item) !== '');

            $rawImages = $a->images;
            if (is_string($rawImages)) {
            $decodedImages = json_decode($rawImages, true);
            $rawImages = is_array($decodedImages) ? $decodedImages : [];
            }
            $photoPaths = array_values(array_filter(is_array($rawImages) ? $rawImages : [], fn ($p) => is_string($p) && trim($p) !== ''));
            if (empty($photoPaths) && is_string($a->image_path) && trim($a->image_path) !== '') {
            $photoPaths[] = trim($a->image_path);
            }
            $photoItems = array_map(fn ($p) => ['path' => $p, 'url' => \App\Support\Media::url($p)], $photoPaths);
            $bookingCreateHref = route($routePrefix . '.booking.create', ['auditorium' => $a->id]);
            @endphp

            <article class="auditorium-card {{ !$isActive ? 'is-inactive-card' : '' }}"
                onclick="openAuditoriumModal('auditorium-modal-{{ $a->id }}', this)"
                role="button"
                tabindex="0"
                onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openAuditoriumModal('auditorium-modal-{{ $a->id }}',this);}">
                <div class="auditorium-image-wrap">
                    @if(count($photoItems) > 0)
                    <div class="aud-slider" data-aud-slider data-index="0" data-total="{{ count($photoItems) }}">
                        <div class="aud-slider-track">
                            @foreach($photoItems as $idx => $item)
                            <div class="aud-slide">
                                <img src="{{ $item['url'] }}" alt="Foto {{ $a->name }} ({{ $idx + 1 }})" loading="eager" decoding="async">
                            </div>
                            @endforeach
                        </div>
                        @if(count($photoItems) > 1)
                        <span class="aud-slider-count">1 / {{ count($photoItems) }}</span>
                        <button type="button" class="aud-slider-btn prev" aria-label="Foto sebelumnya" onclick="event.stopPropagation();stepAudSlider(this,-1)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <polyline points="15 18 9 12 15 6" />
                            </svg>
                        </button>
                        <button type="button" class="aud-slider-btn next" aria-label="Foto berikutnya" onclick="event.stopPropagation();stepAudSlider(this,1)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <polyline points="9 18 15 12 9 6" />
                            </svg>
                        </button>
                        <div class="aud-slider-dots" onclick="event.stopPropagation()">
                            @foreach($photoItems as $idx => $item)
                            <button type="button" class="aud-slider-dot {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}" onclick="event.stopPropagation();goToAudSlide(this)"></button>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @else
                    <div class="auditorium-no-image">
                        <i data-lucide="building-2"></i>
                        <span>Foto auditorium belum tersedia</span>
                    </div>
                    @endif
                </div>

                <div class="auditorium-card-content">
                    <div class="auditorium-card-head">
                        <h3>{{ $a->name }}</h3>
                        <span class="aud-status-pill {{ $isActive ? 'is-active' : 'is-inactive' }}">
                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p class="auditorium-description">{{ \Illuminate\Support\Str::limit($description, 90) }}</p>
                    <div class="auditorium-meta">
                        <span><i data-lucide="map-pin"></i>{{ $lokasiKampus }}</span>
                        @if($lokasiGedung)
                        <span><i data-lucide="building"></i>{{ \Illuminate\Support\Str::limit($lokasiGedung, 55) }}</span>
                        @endif
                        <span><i data-lucide="clock"></i>Jam Operasional: {{ $jamOperasional }}</span>
                        <span><i data-lucide="users"></i>Kapasitas: {{ $capacity }}</span>
                    </div>
                    @if(!$isActive && $deactivationReason !== '')
                    <div class="aud-inactive-alert">
                        <strong>Catatan Admin:</strong>{!! nl2br(e($deactivationReason)) !!}
                    </div>
                    @endif
                    <div class="auditorium-actions">
                        @if($isActive)
                        @if($isProfileComplete)
                        <a href="{{ $bookingCreateHref }}"
                            class="btn-booking"
                            data-auditorium-id="{{ $a->id }}"
                            data-auditorium-name="{{ $a->name }}"
                            onclick="event.stopPropagation();handleDashboardBookingStart(event, this.href, this.dataset.auditoriumId, this.dataset.auditoriumName)">
                            <i data-lucide="calendar-plus"></i>Ajukan Peminjaman
                        </a>
                        @else
                        <button type="button"
                            class="btn-booking"
                            data-booking-url="{{ $bookingCreateHref }}"
                            onclick="event.stopPropagation();handleProfileGuardedBooking(event, this.dataset.bookingUrl)">
                            <i data-lucide="calendar-plus"></i>Ajukan Peminjaman
                        </button>
                        @endif
                        @else
                        <button type="button" class="btn-booking-disabled" disabled aria-disabled="true" onclick="event.stopPropagation()">
                            <i data-lucide="ban"></i>Ajukan Peminjaman
                        </button>
                        @endif
                    </div>
                </div>
            </article>

            {{-- DRAWER DETAIL AUDITORIUM --}}
            <div class="auditorium-modal" id="auditorium-modal-{{ $a->id }}" onclick="if(event.target===this)closeAuditoriumModal(this.id)">
                <div class="auditorium-modal-box" tabindex="-1" role="dialog" aria-modal="true">
                    <button type="button" class="modal-close" onclick="closeAuditoriumModal('auditorium-modal-{{ $a->id }}')" aria-label="Tutup detail">
                        <i data-lucide="x"></i>
                    </button>
                    @if(count($photoItems) > 0)
                    <div class="aud-slider is-modal-slider" data-aud-slider data-index="0" data-total="{{ count($photoItems) }}">
                        <div class="aud-slider-track">
                            @foreach($photoItems as $idx => $item)
                            <div class="aud-slide">
                                <img src="{{ $item['url'] }}" alt="Foto {{ $a->name }} ({{ $idx + 1 }})" loading="eager" decoding="async">
                            </div>
                            @endforeach
                        </div>
                        @if(count($photoItems) > 1)
                        <span class="aud-slider-count">1 / {{ count($photoItems) }}</span>
                        <button type="button" class="aud-slider-btn prev" onclick="stepAudSlider(this,-1)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <polyline points="15 18 9 12 15 6" />
                            </svg>
                        </button>
                        <button type="button" class="aud-slider-btn next" onclick="stepAudSlider(this,1)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <polyline points="9 18 15 12 9 6" />
                            </svg>
                        </button>
                        <div class="aud-slider-dots">
                            @foreach($photoItems as $idx => $item)
                            <button type="button" class="aud-slider-dot {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}" onclick="goToAudSlide(this)"></button>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @else
                    <div class="modal-no-image">
                        <i data-lucide="building-2"></i>
                        <span>Foto auditorium belum tersedia</span>
                    </div>
                    @endif

                    <div class="modal-content">
                        <div class="modal-title-row">
                            <h2>{{ $a->name }}</h2>
                            <span class="aud-status-pill {{ $isActive ? 'is-active' : 'is-inactive' }}">
                                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        @if(!$isActive && $deactivationReason !== '')
                        <div class="modal-deactivation-box">
                            <strong>Catatan Admin</strong>{!! nl2br(e($deactivationReason)) !!}
                        </div>
                        @endif
                        <div class="modal-description">{{ $description }}</div>
                        <h3 class="modal-info-title">Informasi Auditorium</h3>
                        <div class="modal-info-list">
                            <div class="modal-info-item">
                                <i data-lucide="map-pin"></i>
                                <div><strong>Lokasi Kampus</strong><br>{{ $lokasiKampus }}</div>
                            </div>
                            <div class="modal-info-item">
                                <i data-lucide="building"></i>
                                <div><strong>Lokasi Gedung</strong><br>{{ $lokasiGedung ?: 'Informasi lokasi gedung belum tersedia' }}</div>
                            </div>
                            <div class="modal-info-item">
                                <i data-lucide="clock"></i>
                                <div><strong>Jam Operasional</strong><br>{{ $jamOperasional }}</div>
                            </div>
                            <div class="modal-info-item">
                                <i data-lucide="users"></i>
                                <div><strong>Kapasitas</strong><br>{{ $capacity }}</div>
                            </div>
                        </div>
                        <h3 class="modal-info-title">Fasilitas Auditorium</h3>
                        @if(count($facilities) > 0)
                        <div class="modal-facilities">
                            @foreach($facilities as $facility)
                            <span class="facility-tag">{{ $facility }}</span>
                            @endforeach
                        </div>
                        @else
                        <p class="auditorium-description">Informasi fasilitas belum tersedia.</p>
                        @endif
                        <div class="modal-actions">
                            @if($isActive)
                            @if($isProfileComplete)
                            <a href="{{ $bookingCreateHref }}"
                                data-auditorium-id="{{ $a->id }}"
                                data-auditorium-name="{{ $a->name }}"
                                onclick="handleDashboardBookingStart(event, this.href, this.dataset.auditoriumId, this.dataset.auditoriumName)">
                                <i data-lucide="calendar-plus"></i>Ajukan Peminjaman
                            </a>
                            @else
                            <button type="button"
                                class="modal-btn-booking"
                                data-booking-url="{{ $bookingCreateHref }}"
                                onclick="handleProfileGuardedBooking(event, this.dataset.bookingUrl)">
                                <i data-lucide="calendar-plus"></i>Ajukan Peminjaman
                            </button>
                            @endif
                            @else
                            <button type="button" class="modal-btn-disabled" disabled aria-disabled="true">
                                <i data-lucide="ban"></i>Ajukan Peminjaman
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="empty-auditorium">Data auditorium belum tersedia.</div>
            @endforelse
        </div>
    </div>
</div>
</div>

{{-- POP-UP TENGAH LAYAR PROFIL BELUM LENGKAP (SELARAS AJUKAN PEMINJAMAN + TOMBOL TUTUP) --}}
<div class="profile-guard-backdrop" id="profileGuardModal" role="dialog" aria-modal="true" aria-labelledby="profileGuardTitle" onclick="if(event.target===this)closeProfileGuardModal()">
    <div class="profile-guard-modal" tabindex="-1">
        <div class="profile-guard-head">
            <div class="profile-guard-icon-wrap" aria-hidden="true">
                <i data-lucide="user-x" style="width:20px;height:20px;"></i>
            </div>
            <h3 class="profile-guard-title" id="profileGuardTitle">Data Profil Belum Lengkap</h3>
        </div>
        <p class="profile-guard-desc">
            Anda belum bisa masuk ke halaman pengajuan peminjaman karena data profil Anda belum lengkap. Silakan lengkapi data berikut terlebih dahulu:
        </p>
        <div class="profile-guard-list-box">
            <span class="profile-guard-list-title">Field yang belum dilengkapi:</span>
            <div class="profile-guard-chips" id="profileGuardChips"></div>
        </div>
        <div class="profile-guard-actions">
            <button type="button" class="profile-guard-btn-secondary" onclick="closeProfileGuardModal()">Tutup</button>
            <a href="{{ $profileEditUrl }}" class="profile-guard-btn-primary" id="profileGuardGoBtn">
                <i data-lucide="user-pen" style="width:15px;height:15px;"></i>
                <span>Lengkapi Profil</span>
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const AUD_SLIDE_INTERVAL = 4000;
    let isAudScrollLocked = false;
    let lockedAudWindowX = 0;
    let lockedAudWindowY = 0;
    let prevAudHtmlOverflow = '';
    let prevAudBodyOverflow = '';
    let prevAudBodyPaddingRight = '';
    let compensatedAudFixedBars = [];
    let lockedAudScrollParents = [];

    function createInitialDashboardDraft(auditoriumId = '', auditoriumName = '') {
        const wrapper = document.getElementById('dashboardPageWrapper');
        const userId = wrapper?.dataset.userId || 'guest';
        const draftSyncUrl = wrapper?.dataset.draftUrl || '';
        const csrfToken = wrapper?.dataset.csrfToken || '';
        const storageKey = `sipadu_booking_drafts_user_${userId}`;
        const ttlMs = 7 * 24 * 60 * 60 * 1000;
        const nowMs = Date.now();

        let existingList = [];
        try {
            const parsed = JSON.parse(localStorage.getItem(storageKey) || '[]');
            if (Array.isArray(parsed)) {
                existingList = parsed.filter(d => {
                    if (!d || typeof d !== 'object') return false;
                    const ts = d.updated_at ? Date.parse(String(d.updated_at).replace(' ', 'T')) : NaN;
                    return !Number.isNaN(ts) && (nowMs - ts) <= ttlMs;
                });
            }
        } catch (e) {}

        let maxNum = 0;
        existingList.forEach((d, idx) => {
            const m = String(d?.draft_code || '').trim().match(/(\d+)$/);
            const n = m ? parseInt(m[1], 10) : (idx + 1);
            if (Number.isFinite(n) && n > maxNum) maxNum = n;
        });

        const draftId = 'draft_' + nowMs;
        const draftCode = 'DRAFT-' + String(maxNum + 1).padStart(4, '0');
        const payload = {
            id: draftId,
            draft_id: draftId,
            draft_code: draftCode,
            auditorium_id: String(auditoriumId || ''),
            auditorium_name: String(auditoriumName || ''),
            booking_date: '',
            start_time: '',
            end_time: '',
            event_name: '',
            organization: '',
            event_description: '',
            surat_number: '',
            surat_date: '',
            updated_at: new Date().toISOString(),
        };

        existingList.unshift(payload);
        try {
            localStorage.setItem(storageKey, JSON.stringify(existingList));
        } catch (e) {}

        if (draftSyncUrl && csrfToken && navigator.onLine) {
            fetch(draftSyncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
                keepalive: true,
            }).catch(() => {});
        }

        return draftId;
    }

    function handleDashboardBookingStart(event, targetUrl, auditoriumId = '', auditoriumName = '') {
        const wrapper = document.getElementById('dashboardPageWrapper');
        const complete = wrapper?.dataset.profileComplete === '1';
        if (!complete) {
            if (event) event.preventDefault();
            openProfileGuardModal();
            return false;
        }

        if (event) event.preventDefault();
        const draftId = createInitialDashboardDraft(auditoriumId, auditoriumName);

        try {
            const nextUrl = new URL(targetUrl || wrapper?.dataset.bookingCreateUrl, window.location.origin);
            nextUrl.searchParams.set('draft_id', draftId);
            if (auditoriumId) {
                nextUrl.searchParams.set('auditorium', String(auditoriumId));
            }
            window.location.href = nextUrl.toString();
        } catch (e) {
            window.location.href = targetUrl;
        }
        return false;
    }

    function openProfileGuardModal() {
        const wrapper = document.getElementById('dashboardPageWrapper');
        const modal = document.getElementById('profileGuardModal');
        const chipsEl = document.getElementById('profileGuardChips');
        const goBtn = document.getElementById('profileGuardGoBtn');
        if (!modal) return;

        if (modal.parentElement !== document.body) document.body.appendChild(modal);

        let fields = ['Data Profil'];
        try {
            const parsed = JSON.parse(wrapper?.dataset.missingFields || '[]');
            if (Array.isArray(parsed) && parsed.length > 0) fields = parsed;
        } catch (e) {}

        if (chipsEl) {
            chipsEl.innerHTML = '';
            fields.forEach(item => {
                const span = document.createElement('span');
                span.className = 'profile-guard-chip';
                span.textContent = item;
                chipsEl.appendChild(span);
            });
        }
        if (goBtn && wrapper?.dataset.profileUrl) {
            goBtn.href = wrapper.dataset.profileUrl;
        }
        if (window.lucide) window.lucide.createIcons();
        modal.classList.add('is-open');
    }

    function closeProfileGuardModal() {
        document.getElementById('profileGuardModal')?.classList.remove('is-open');
    }

    function handleProfileGuardedBooking(event, targetUrl) {
        const wrapper = document.getElementById('dashboardPageWrapper');
        const complete = wrapper?.dataset.profileComplete === '1';
        if (!complete) {
            if (event) event.preventDefault();
            openProfileGuardModal();
            return false;
        }
        return handleDashboardBookingStart(event, targetUrl);
    }

    function getAudScrollableAncestors(el) {
        const parents = [];
        let current = el ? el.parentElement : null;
        while (current && current !== document.body && current !== document.documentElement) {
            const style = window.getComputedStyle(current);
            if (/(auto|scroll)/.test(style.overflowY)) {
                parents.push({
                    el: current,
                    top: current.scrollTop,
                    left: current.scrollLeft,
                    prevOverflowY: current.style.overflowY,
                    prevPaddingRight: current.style.paddingRight,
                    sbWidth: Math.max(0, current.offsetWidth - current.clientWidth),
                });
            }
            current = current.parentElement;
        }
        return parents;
    }

    function getAudFixedOrStickyBars() {
        const bars = [];
        document.querySelectorAll('header, nav, .topbar, .navbar, .panel-topbar, .app-topbar, [data-topbar]').forEach(el => {
            if (el.closest('.auditorium-modal') || el.closest('.profile-guard-backdrop')) return;
            const style = window.getComputedStyle(el);
            if (style.position === 'fixed' || style.position === 'sticky') {
                bars.push({
                    el,
                    prevPaddingRight: el.style.paddingRight,
                    computedPaddingRight: parseFloat(style.paddingRight) || 0,
                });
            }
        });
        return bars;
    }

    function getAllowedAudScrollContainer(target) {
        return target instanceof Element ? target.closest('.auditorium-modal-box') : null;
    }

    function handleLockedAudWheel(e) {
        if (!isAudScrollLocked) return;
        const allowed = getAllowedAudScrollContainer(e.target);
        if (!allowed) {
            e.preventDefault();
            return;
        }
        const atTop = allowed.scrollTop <= 0 && e.deltaY < 0;
        const atBottom = Math.ceil(allowed.scrollTop + allowed.clientHeight) >= allowed.scrollHeight && e.deltaY > 0;
        if (atTop || atBottom) e.preventDefault();
    }

    function handleLockedAudTouchMove(e) {
        if (isAudScrollLocked && !getAllowedAudScrollContainer(e.target)) e.preventDefault();
    }

    function handleLockedAudScroll() {
        if (!isAudScrollLocked) return;
        if (window.scrollX !== lockedAudWindowX || window.scrollY !== lockedAudWindowY) {
            window.scrollTo({
                left: lockedAudWindowX,
                top: lockedAudWindowY,
                behavior: 'instant'
            });
        }
        lockedAudScrollParents.forEach(item => {
            if (item.el.scrollTop !== item.top) item.el.scrollTop = item.top;
            if (item.el.scrollLeft !== item.left) item.el.scrollLeft = item.left;
        });
    }

    function handleLockedAudKeydown(e) {
        if (!isAudScrollLocked) return;
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(e.key) && !getAllowedAudScrollContainer(e.target)) {
            e.preventDefault();
        }
    }

    function lockAudPageScroll() {
        if (isAudScrollLocked) return;
        isAudScrollLocked = true;
        lockedAudWindowX = window.scrollX;
        lockedAudWindowY = window.scrollY;

        const winScrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
        const bodyComputedPR = parseFloat(window.getComputedStyle(document.body).paddingRight) || 0;

        prevAudHtmlOverflow = document.documentElement.style.overflow;
        prevAudBodyOverflow = document.body.style.overflow;
        prevAudBodyPaddingRight = document.body.style.paddingRight;

        lockedAudScrollParents = getAudScrollableAncestors(document.querySelector('.dashboard-page'));
        compensatedAudFixedBars = getAudFixedOrStickyBars();

        if (winScrollbarWidth > 0) {
            document.body.style.paddingRight = (bodyComputedPR + winScrollbarWidth) + 'px';
            compensatedAudFixedBars.forEach(bar => {
                bar.el.style.paddingRight = (bar.computedPaddingRight + winScrollbarWidth) + 'px';
            });
        }

        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';

        lockedAudScrollParents.forEach(item => {
            const computedPR = parseFloat(window.getComputedStyle(item.el).paddingRight) || 0;
            if (item.sbWidth > 0) item.el.style.paddingRight = (computedPR + item.sbWidth) + 'px';
            item.el.style.overflowY = 'hidden';
            item.el.scrollTop = item.top;
            item.el.addEventListener('scroll', handleLockedAudScroll, {
                passive: true
            });
        });

        document.addEventListener('wheel', handleLockedAudWheel, {
            passive: false,
            capture: true
        });
        document.addEventListener('touchmove', handleLockedAudTouchMove, {
            passive: false,
            capture: true
        });
        window.addEventListener('scroll', handleLockedAudScroll, {
            passive: true
        });
        document.addEventListener('keydown', handleLockedAudKeydown, {
            passive: false
        });
    }

    function unlockAudPageScroll() {
        if (!isAudScrollLocked || document.querySelector('.auditorium-modal.show')) return;
        isAudScrollLocked = false;
        document.documentElement.style.overflow = prevAudHtmlOverflow;
        document.body.style.overflow = prevAudBodyOverflow;
        document.body.style.paddingRight = prevAudBodyPaddingRight;
        compensatedAudFixedBars.forEach(bar => {
            bar.el.style.paddingRight = bar.prevPaddingRight;
        });
        compensatedAudFixedBars = [];

        document.removeEventListener('wheel', handleLockedAudWheel, {
            capture: true
        });
        document.removeEventListener('touchmove', handleLockedAudTouchMove, {
            capture: true
        });
        window.removeEventListener('scroll', handleLockedAudScroll);
        lockedAudScrollParents.forEach(item => {
            item.el.removeEventListener('scroll', handleLockedAudScroll);
            item.el.style.overflowY = item.prevOverflowY;
            item.el.style.paddingRight = item.prevPaddingRight;
            item.el.scrollTop = item.top;
        });
        lockedAudScrollParents = [];
        document.removeEventListener('keydown', handleLockedAudKeydown);
    }

    function pruneExpiredBorrowerUpcoming() {
        const listEl = document.getElementById('borrowerUpcomingList');
        if (!listEl) return;
        const nowMs = Date.now();
        let removed = false;
        listEl.querySelectorAll('.upcoming-card[data-end-ts]').forEach(card => {
            const endTs = Number(card.dataset.endTs || 0);
            if (endTs > 0 && nowMs >= endTs) {
                card.remove();
                removed = true;
            }
        });
        if (removed) {
            const remaining = listEl.querySelectorAll('.upcoming-card[data-end-ts]').length;
            const countEl = document.getElementById('borrowerUpcomingCount');
            if (countEl) countEl.textContent = '(' + remaining + ')';
            if (remaining === 0) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'dash-empty-state';
                emptyDiv.textContent = 'Belum ada jadwal peminjaman auditorium mendatang.';
                listEl.replaceWith(emptyDiv);
            }
        }
    }

    function initBorrowerChart() {
        const canvas = document.getElementById('sipaduBorrowerChart');
        if (!canvas || typeof Chart === 'undefined') return;

        const labels = JSON.parse(canvas.dataset.labels || '[]');
        const yearlyData = JSON.parse(canvas.dataset.yearly || '{}');
        const availableYears = JSON.parse(canvas.dataset.years || '[]').map(Number);
        let currentYear = Number(canvas.dataset.defaultYear || availableYears[availableYears.length - 1] || new Date().getFullYear());

        const yearDropdown = document.getElementById('chartYearDropdown');
        const yearTrigger = document.getElementById('chartYearTrigger');
        const yearLabel = document.getElementById('chartYearLabel');
        const yearOptions = document.querySelectorAll('#chartYearMenu .chart-year-option');
        const prevBtn = document.getElementById('chartPrevYearBtn');
        const nextBtn = document.getElementById('chartNextYearBtn');
        const detailBox = document.getElementById('chartClickDetail');
        const detailMonth = document.getElementById('chartDetailMonth');
        const detailApproved = document.getElementById('chartDetailApproved');
        const detailRejected = document.getElementById('chartDetailRejected');
        const detailClose = document.getElementById('chartDetailClose');

        function getYearSeries(year) {
            const entry = yearlyData[String(year)] || {};
            return {
                approved: Array.isArray(entry.approved) ? entry.approved : new Array(12).fill(0),
                rejected: Array.isArray(entry.rejected) ? entry.rejected : new Array(12).fill(0),
            };
        }

        function closeYearDropdown() {
            if (yearDropdown && yearTrigger) {
                yearDropdown.classList.remove('is-open');
                yearTrigger.setAttribute('aria-expanded', 'false');
            }
        }

        function syncYearControls() {
            const idx = availableYears.indexOf(currentYear);
            if (yearLabel) yearLabel.textContent = String(currentYear);
            yearOptions.forEach(opt => {
                const isSelected = Number(opt.dataset.year) === currentYear;
                opt.classList.toggle('is-active', isSelected);
                opt.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });
            if (prevBtn) prevBtn.disabled = idx <= 0;
            if (nextBtn) nextBtn.disabled = idx === -1 || idx >= availableYears.length - 1;
        }

        function showMonthDetail(monthIndex) {
            if (!detailBox || monthIndex < 0 || monthIndex >= labels.length) return;
            const series = getYearSeries(currentYear);
            detailMonth.textContent = labels[monthIndex] + ' ' + currentYear;
            detailApproved.textContent = 'Disetujui: ' + (series.approved[monthIndex] ?? 0);
            detailRejected.textContent = 'Ditolak: ' + (series.rejected[monthIndex] ?? 0);
            detailBox.classList.remove('is-hidden');
        }

        const initialSeries = getYearSeries(currentYear);
        const borrowerChart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                        label: 'Disetujui',
                        data: initialSeries.approved,
                        backgroundColor: 'rgba(35, 124, 77, 0.85)',
                        hoverBackgroundColor: '#1a633c',
                        borderRadius: ctx => {
                            const topRadius = Number(ctx.chart.data.datasets[1]?.data?.[ctx.dataIndex] || 0) === 0 ? 6 : 0;
                            return {
                                topLeft: topRadius,
                                topRight: topRadius,
                                bottomLeft: 6,
                                bottomRight: 6
                            };
                        },
                        borderSkipped: false,
                        barPercentage: 0.62,
                        categoryPercentage: 0.78,
                    },
                    {
                        label: 'Ditolak',
                        data: initialSeries.rejected,
                        backgroundColor: 'rgba(220, 69, 69, 0.82)',
                        hoverBackgroundColor: '#b91c1c',
                        borderRadius: ctx => {
                            const bottomRadius = Number(ctx.chart.data.datasets[0]?.data?.[ctx.dataIndex] || 0) === 0 ? 6 : 0;
                            return {
                                topLeft: 6,
                                topRight: 6,
                                bottomLeft: bottomRadius,
                                bottomRight: bottomRadius
                            };
                        },
                        borderSkipped: false,
                        barPercentage: 0.62,
                        categoryPercentage: 0.78,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                onClick(event, elements, chart) {
                    const idx = elements?.[0]?.index ??
                        chart.getElementsAtEventForMode(event, 'index', {
                            intersect: false
                        }, true)?.[0]?.index ??
                        -1;
                    if (idx !== -1) showMonthDetail(idx);
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#163626',
                        titleColor: '#ffffff',
                        bodyColor: '#eef7f1',
                        padding: 10,
                        cornerRadius: 9,
                        usePointStyle: true,
                        callbacks: {
                            title: items => (items[0]?.label || '') + ' ' + currentYear,
                            label: ctx => ' ' + ctx.dataset.label + ': ' + ctx.parsed.y + ' peminjaman',
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: {
                            display: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            color: '#4c6456',
                            font: {
                                size: 11,
                                weight: '600'
                            }
                        },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        border: {
                            display: false
                        },
                        grid: {
                            color: 'rgba(22, 54, 38, 0.08)',
                            drawTicks: false
                        },
                        ticks: {
                            stepSize: 1,
                            precision: 0,
                            color: '#4c6456',
                            padding: 8,
                            font: {
                                size: 11,
                                weight: '600'
                            },
                        },
                    },
                },
            },
        });

        function changeChartYear(nextYear) {
            if (!availableYears.includes(nextYear)) return;
            currentYear = nextYear;
            const series = getYearSeries(currentYear);
            borrowerChart.data.datasets[0].data = series.approved;
            borrowerChart.data.datasets[1].data = series.rejected;
            borrowerChart.update();
            syncYearControls();
            closeYearDropdown();
            detailBox?.classList.add('is-hidden');
        }

        prevBtn?.addEventListener('click', () => {
            const idx = availableYears.indexOf(currentYear);
            if (idx > 0) changeChartYear(availableYears[idx - 1]);
        });
        nextBtn?.addEventListener('click', () => {
            const idx = availableYears.indexOf(currentYear);
            if (idx !== -1 && idx < availableYears.length - 1) changeChartYear(availableYears[idx + 1]);
        });
        yearTrigger?.addEventListener('click', e => {
            e.stopPropagation();
            const isOpen = yearDropdown.classList.toggle('is-open');
            yearTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        document.addEventListener('click', e => {
            if (yearDropdown && !yearDropdown.contains(e.target)) closeYearDropdown();
        });
        yearOptions.forEach(opt => opt.addEventListener('click', e => {
            e.stopPropagation();
            changeChartYear(Number(opt.dataset.year));
        }));
        detailClose?.addEventListener('click', () => detailBox?.classList.add('is-hidden'));

        syncYearControls();
    }

    function initWelcomeTypewriter() {
        const heading = document.querySelector('.dashboard-welcome h1[data-typewriter]');
        if (!heading) return;
        const fullText = heading.getAttribute('data-typewriter') || '';
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !fullText) {
            heading.textContent = fullText;
            return;
        }
        const initialHeight = heading.offsetHeight;
        if (initialHeight > 0) heading.style.minHeight = initialHeight + 'px';
        heading.textContent = '';
        heading.classList.add('is-typing');

        let index = 0;
        const timer = setInterval(() => {
            index++;
            heading.textContent = fullText.slice(0, index);
            if (index >= fullText.length) {
                clearInterval(timer);
                heading.style.minHeight = '';
                setTimeout(() => heading.classList.remove('is-typing'), 1200);
            }
        }, 42);
    }

    function scrollAuditoriums(button, direction) {
        const track = document.getElementById('auditoriumCards');
        if (!track) return;
        const card = track.querySelector('.auditorium-card');
        const distance = card ? card.getBoundingClientRect().width + 16 : track.clientWidth * 0.8;
        track.scrollBy({
            left: distance * direction,
            behavior: 'smooth'
        });
    }

    function setAudSliderIndex(slider, nextIndex) {
        const total = parseInt(slider.dataset.total || '1', 10);
        if (total <= 1) return;
        const normalized = ((nextIndex % total) + total) % total;
        slider.dataset.index = String(normalized);
        const track = slider.querySelector('.aud-slider-track');
        if (track) track.style.transform = 'translateX(-' + (normalized * 100) + '%)';
        const counter = slider.querySelector('.aud-slider-count');
        if (counter) counter.textContent = (normalized + 1) + ' / ' + total;
        slider.querySelectorAll('.aud-slider-dot').forEach((dot, idx) => dot.classList.toggle('is-active', idx === normalized));
    }

    function stopAudSliderAutoplay(slider) {
        if (slider._autoTimer) {
            clearInterval(slider._autoTimer);
            slider._autoTimer = null;
        }
    }

    function startAudSliderAutoplay(slider) {
        if (parseInt(slider.dataset.total || '1', 10) <= 1) return;
        stopAudSliderAutoplay(slider);
        slider._autoTimer = setInterval(() => {
            if (document.visibilityState === 'visible') {
                setAudSliderIndex(slider, parseInt(slider.dataset.index || '0', 10) + 1);
            }
        }, AUD_SLIDE_INTERVAL);
    }

    function resetAudSliderAutoplay(slider) {
        stopAudSliderAutoplay(slider);
        if (!slider.matches(':hover')) startAudSliderAutoplay(slider);
    }

    function stepAudSlider(btn, delta) {
        const slider = btn.closest('[data-aud-slider]');
        if (!slider) return;
        setAudSliderIndex(slider, parseInt(slider.dataset.index || '0', 10) + delta);
        resetAudSliderAutoplay(slider);
    }

    function goToAudSlide(dotBtn) {
        const slider = dotBtn.closest('[data-aud-slider]');
        if (!slider) return;
        setAudSliderIndex(slider, parseInt(dotBtn.dataset.slideIndex || '0', 10));
        resetAudSliderAutoplay(slider);
    }

    function openAuditoriumModal(modalId, triggerEl) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        triggerEl?.blur?.();
        if (modal.parentElement !== document.body) document.body.appendChild(modal);
        const box = modal.querySelector('.auditorium-modal-box');
        if (box) box.scrollTop = 0;
        if (window.lucide) window.lucide.createIcons();
        lockAudPageScroll();
        modal.classList.add('show');
        box?.focus?.({
            preventScroll: true
        });
    }

    function closeAuditoriumModal(modalId) {
        document.getElementById(modalId)?.classList.remove('show');
        unlockAudPageScroll();
    }

    document.addEventListener('DOMContentLoaded', () => {
        pruneExpiredBorrowerUpcoming();
        setInterval(pruneExpiredBorrowerUpcoming, 15000);
        initBorrowerChart();
        initWelcomeTypewriter();
        if (window.lucide) window.lucide.createIcons();

        const guardModal = document.getElementById('profileGuardModal');
        if (guardModal && guardModal.parentElement !== document.body) {
            document.body.appendChild(guardModal);
        }

        document.querySelectorAll('.auditorium-modal').forEach(modal => {
            document.body.appendChild(modal);
            modal.addEventListener('wheel', e => {
                const box = modal.querySelector('.auditorium-modal-box');
                if (!box || !box.contains(e.target)) {
                    e.preventDefault();
                    return;
                }
                const atTop = box.scrollTop <= 0 && e.deltaY < 0;
                const atBottom = Math.ceil(box.scrollTop + box.clientHeight) >= box.scrollHeight && e.deltaY > 0;
                if (atTop || atBottom) e.preventDefault();
            }, {
                passive: false
            });
        });

        document.querySelectorAll('[data-aud-slider]').forEach(slider => {
            let startX = 0;
            slider.addEventListener('mouseenter', () => stopAudSliderAutoplay(slider));
            slider.addEventListener('mouseleave', () => startAudSliderAutoplay(slider));
            slider.addEventListener('touchstart', e => {
                startX = e.touches[0].clientX;
                stopAudSliderAutoplay(slider);
            }, {
                passive: true
            });
            slider.addEventListener('touchend', e => {
                const diff = e.changedTouches[0].clientX - startX;
                if (Math.abs(diff) > 35) {
                    e.stopPropagation();
                    setAudSliderIndex(slider, parseInt(slider.dataset.index || '0', 10) + (diff < 0 ? 1 : -1));
                }
                startAudSliderAutoplay(slider);
            }, {
                passive: true
            });
            startAudSliderAutoplay(slider);
        });

        document.addEventListener('click', e => {
            const notifLink = e.target.closest('a[href]');
            if (!notifLink) return;
            const href = notifLink.getAttribute('href') || '';
            if (!/(bookings|peminjaman)/i.test(href)) return;

            try {
                const parsedUrl = new URL(notifLink.href, window.location.origin);
                if (parsedUrl.origin !== window.location.origin) return;

                const bookingId = parsedUrl.searchParams.get('booking_id') ||
                    parsedUrl.searchParams.get('id') ||
                    notifLink.dataset.bookingId ||
                    '';
                const codeMatch = (notifLink.textContent || '').match(/\bSPD-\d+\b/i) ||
                    href.match(/\bSPD-\d+\b/i);
                const detectedCode = codeMatch ?
                    codeMatch[0].toUpperCase() :
                    (notifLink.dataset.bookingCode || '');

                if (bookingId || detectedCode) {
                    if (bookingId) {
                        parsedUrl.searchParams.set('booking_id', bookingId);
                        parsedUrl.searchParams.set('open', bookingId);
                    }
                    if (detectedCode) {
                        parsedUrl.searchParams.set('q', detectedCode);
                        parsedUrl.searchParams.set('search', detectedCode);
                    }
                    notifLink.href = parsedUrl.toString();
                }
            } catch (err) {}
        }, true);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeProfileGuardModal();
            document.querySelectorAll('.auditorium-modal.show').forEach(modal => modal.classList.remove('show'));
            unlockAudPageScroll();
            const yearDropdown = document.getElementById('chartYearDropdown');
            const yearTrigger = document.getElementById('chartYearTrigger');
            if (yearDropdown && yearTrigger) {
                yearDropdown.classList.remove('is-open');
                yearTrigger.setAttribute('aria-expanded', 'false');
            }
        }
    });
</script>
@endsection
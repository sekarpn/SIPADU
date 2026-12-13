@extends('layouts.panel')

@section('panel')

@php
$pending = (int) ($stats['pending'] ?? 0);
$approved = (int) ($stats['approved'] ?? 0);
$revision = (int) ($stats['revision'] ?? $stats['need_revision'] ?? $stats['perlu_revisi'] ?? \App\Models\Booking::whereRaw('LOWER(TRIM(status)) IN (?, ?)', ['perlu revisi', 'revision'])->count());
$rejected = (int) ($stats['rejected'] ?? 0);
$cancelled = (int) ($stats['cancelled'] ?? 0);
$total = (int) ($stats['total'] ?? ($pending + $approved + $revision + $rejected + $cancelled));

$totalUsers = $stats['users'] ?? $stats['total_users'] ?? $totalUsers ?? \App\Models\User::count();
$totalAuditoriums = $stats['auditoriums'] ?? $stats['total_auditoriums'] ?? $totalAuditoriums ?? \App\Models\Auditorium::count();

$pendingPercent = $total > 0 ? ($pending / $total) * 100 : 0;
$approvedPercent = $total > 0 ? ($approved / $total) * 100 : 0;
$revisionPercent = $total > 0 ? ($revision / $total) * 100 : 0;
$rejectedPercent = $total > 0 ? ($rejected / $total) * 100 : 0;
$cancelledPercent = $total > 0 ? ($cancelled / $total) * 100 : 0;

$nowJakarta = \Carbon\Carbon::now('Asia/Jakarta');
$todayJakarta = $nowJakarta->toDateString();
$todayStartJakarta = $nowJakarta->copy()->startOfDay();

$pendingBookings = \App\Models\Booking::with(['user', 'auditorium'])
->whereRaw('LOWER(TRIM(status)) IN (?, ?)', ['pending', 'menunggu'])
->latest()
->get();

// Ambil pengajuan berstatus Disetujui yang tanggalnya tidak lewat dan waktu berakhirnya masih > waktu sekarang
$upcomingBookings = \App\Models\Booking::with(['user', 'auditorium'])
->whereRaw('LOWER(TRIM(status)) IN (?, ?)', ['disetujui', 'approved'])
->whereDate('booking_date', '>=', $todayJakarta)
->orderBy('booking_date', 'asc')
->orderBy('start_time', 'asc')
->get()
->filter(function ($item) use ($nowJakarta) {
$dateStr = \Carbon\Carbon::parse($item->booking_date, 'Asia/Jakarta')->toDateString();
$endTimeStr = !empty($item->end_time) ? trim((string) $item->end_time) : '23:59:59';
$endDateTime = \Carbon\Carbon::parse($dateStr . ' ' . $endTimeStr, 'Asia/Jakarta');

return $endDateTime->gt($nowJakarta);
})
->values();
@endphp

<style>
    .dashboard-page,
    .dashboard-page *,
    .dashboard-page *::before,
    .dashboard-page *::after {
        box-sizing: border-box;
    }

    .dashboard-page {
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
        padding: 10px 0 35px;
    }

    /* HEADER */
    .dashboard-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .dashboard-welcome {
        min-width: 0;
        flex: 1 1 auto;
    }

    .dashboard-welcome h1 {
        font-size: 26px;
        font-weight: 800;
        color: #163626;
        margin: 0 0 5px;
        letter-spacing: -0.03em;
    }

    .dashboard-welcome p {
        font-size: 13px;
        color: #4c6456;
        margin: 0;
    }

    .dashboard-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 18px;
        border-radius: 11px;
        background: #237c4d;
        color: #ffffff;
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 700;
        box-shadow: 0 4px 14px rgba(35, 124, 77, 0.25);
        transition: background .2s ease, transform .2s ease;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .dashboard-action:hover {
        background: #1a633c;
        color: #ffffff;
        transform: translateY(-2px);
    }

    .dashboard-action svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    /* STATISTIK (GLASSMORPHISM - 3 SCORECARD) */
    .stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }

    .stat-card {
        min-width: 0;
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.68) 0%, rgba(255, 255, 255, 0.42) 100%) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        border: 1px solid rgba(255, 255, 255, 0.55) !important;
        border-radius: 16px;
        padding: 17px 18px;
        box-shadow: 0 8px 28px rgba(22, 54, 38, 0.06) !important;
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
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        flex-shrink: 0;
    }

    .stat-icon svg {
        width: 16px;
        height: 16px;
    }

    .stat-icon.blue {
        background: rgba(33, 128, 77, 0.16);
        color: #1f7a49;
    }

    .stat-icon.sky {
        background: rgba(2, 132, 199, 0.15);
        color: #0284c7;
    }

    .stat-icon.amber {
        background: rgba(217, 119, 6, 0.16);
        color: #d97706;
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

    /* PANEL GLASS DIAGRAM PIE */
    .dashboard-panel {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.68) 0%, rgba(255, 255, 255, 0.42) 100%) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        border: 1px solid rgba(255, 255, 255, 0.55) !important;
        border-radius: 16px;
        padding: 16px 20px 20px !important;
        margin-bottom: 20px;
        box-shadow: 0 8px 28px rgba(22, 54, 38, 0.06) !important;
    }

    .section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 0 0 14px !important;
        padding: 0 !important;
    }

    .section-head>div {
        min-width: 0;
    }

    .section-head h2 {
        font-size: 15.5px;
        font-weight: 800;
        color: #163626;
        margin: 0 0 3px !important;
        padding: 0 !important;
        letter-spacing: -0.02em;
    }

    .section-head p {
        font-size: 11.5px;
        color: #4c6456;
        margin: 0;
    }

    .chart-content {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 65px;
        padding: 18px 0 6px;
        flex-wrap: wrap;
    }

    .pie-chart {
        width: 240px;
        height: 240px;
        max-width: 100%;
        position: relative;
        border-radius: 50%;
        flex-shrink: 0;
        box-shadow: 0 8px 24px rgba(22, 54, 38, 0.08);
        transition: transform .3s ease;
    }

    .pie-chart:hover {
        transform: scale(1.04);
    }

    .pie-center {
        position: absolute;
        width: 140px;
        height: 140px;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(255, 255, 255, 0.88);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.6);
        border-radius: 50%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 8px;
        text-align: center;
        box-shadow: 0 4px 16px rgba(22, 54, 38, 0.08);
        pointer-events: none;
    }

    .pie-center strong {
        font-size: 30px;
        font-weight: 800;
        color: #163626;
        line-height: 1.2;
    }

    .pie-center span {
        font-size: 11.5px;
        font-weight: 600;
        color: #4c6456;
    }

    .pie-tooltip {
        position: absolute;
        z-index: 5;
        top: -42px;
        left: 50%;
        transform: translateX(-50%);
        max-width: calc(100vw - 48px);
        background: #163626;
        color: #fff;
        padding: 8px 14px;
        border-radius: 9px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        opacity: 0;
        visibility: hidden;
        box-shadow: 0 6px 18px rgba(22, 54, 38, 0.2);
        transition: .2s ease;
        pointer-events: none;
    }

    .pie-tooltip.show {
        opacity: 1;
        visibility: visible;
    }

    .chart-legend {
        min-width: 0;
        max-width: 310px;
        width: 100%;
        flex: 1 1 240px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-width: 0;
        padding: 11px 14px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.48);
        border: 1px solid rgba(255, 255, 255, 0.45);
        transition: background .2s ease, transform .2s ease;
        cursor: pointer;
    }

    .legend-item:hover,
    .legend-item.active {
        background: rgba(255, 255, 255, 0.78);
        transform: translateX(4px);
    }

    .legend-label {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        color: #324a3c;
        font-size: 13px;
        font-weight: 600;
    }

    .legend-color {
        width: 12px;
        height: 12px;
        border-radius: 4px;
        flex-shrink: 0;
    }

    .legend-item strong {
        color: #163626;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .legend-color.pending {
        background: #f59e0b;
    }

    .legend-color.approved {
        background: #16a34a;
    }

    .legend-color.revision {
        background: #0284c7;
    }

    .legend-color.rejected {
        background: #ef4444;
    }

    .legend-color.cancelled {
        background: #94a3b8;
    }

    .chart-empty {
        color: #4c6456;
        text-align: center;
        font-size: 13px;
        padding: 25px;
    }

    /* GRID 2 KOLOM: PENGAJUAN TERBARU & PEMINJAMAN MENDATANG */
    .dash-cards-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        align-items: start;
    }

    .dash-feed-panel {
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.72) 0%, rgba(255, 255, 255, 0.46) 100%) !important;
        backdrop-filter: blur(18px) saturate(150%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(150%) !important;
        border: 1px solid rgba(255, 255, 255, 0.62) !important;
        border-radius: 16px !important;
        box-shadow: 0 8px 28px rgba(22, 54, 38, 0.05) !important;
        padding: 18px 20px 20px;
        min-width: 0;
        max-width: 100%;
    }

    .dash-feed-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
        min-width: 0;
    }

    .dash-feed-head-left {
        display: flex;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 7px;
        min-width: 0;
    }

    .dash-feed-head h2 {
        margin: 0;
        font-size: 15.5px;
        font-weight: 800;
        color: #163626;
        letter-spacing: -0.02em;
    }

    .dash-feed-count {
        font-size: 12px;
        font-weight: 700;
        color: #64786c;
    }

    .dash-feed-more {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: #1f7a49;
        text-decoration: none;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        transition: color .15s ease;
    }

    .dash-feed-more:hover {
        color: #145332;
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    .dash-feed-more svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
    }

    /* LIST SCROLL */
    .dash-feed-list {
        display: flex;
        flex-direction: column;
        gap: 11px;
        max-height: 430px;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 2px 3px 4px 1px;
        overscroll-behavior: contain;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    .dash-feed-list::-webkit-scrollbar {
        width: 5px;
    }

    .dash-feed-list::-webkit-scrollbar-thumb {
        background: rgba(22, 54, 38, 0.18);
        border-radius: 999px;
    }

    /* KARTU PENGAJUAN TERBARU */
    .proto-card {
        display: block;
        min-width: 0;
        max-width: 100%;
        padding: 14px 17px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(22, 54, 38, 0.09);
        box-shadow: 0 2px 8px rgba(22, 54, 38, 0.03);
        text-decoration: none;
        color: #163626;
        transition: background .18s ease, border-color .18s ease, transform .18s ease, box-shadow .18s ease;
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
        gap: 12px;
        margin-bottom: 11px;
        min-width: 0;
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
        line-height: 1.35;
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
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        line-height: 1.2;
    }

    .proto-badge.pending {
        background: #fef3c7;
        color: #854d0e;
        border: 1px solid rgba(217, 119, 6, 0.22);
    }

    .proto-schedule-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 9px;
        border-top: 1px solid rgba(22, 54, 38, 0.06);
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
        max-width: 100%;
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

    /* KARTU PEMINJAMAN MENDATANG */
    .upcoming-card {
        text-decoration: none;
        color: #163626;
        max-width: 100%;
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

    .dash-empty-state {
        text-align: center;
        color: #5e7366;
        padding: 34px 16px;
        font-size: 12.5px;
        background: rgba(255, 255, 255, 0.55);
        border: 1px dashed rgba(22, 54, 38, 0.16);
        border-radius: 13px;
    }

    /* RESPONSIVE */
    @media (max-width: 1120px) {
        .dash-cards-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 900px) {
        .chart-content {
            gap: 35px;
        }
    }

    @media (max-width: 768px) {
        .stats {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .dashboard-page {
            padding: 6px 0 28px;
        }

        .dashboard-topbar {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
            margin-bottom: 16px;
        }

        .dashboard-welcome h1 {
            font-size: 22px;
        }

        .dashboard-topbar .dashboard-action {
            width: 100%;
        }

        .stats,
        .dashboard-panel,
        .dash-cards-grid {
            margin-bottom: 16px;
        }

        .dashboard-panel,
        .dash-feed-panel {
            padding: 15px 16px 16px !important;
        }

        .dash-feed-list {
            max-height: 380px;
        }

        .proto-card {
            padding: 13px 14px;
        }

        .upcoming-card {
            padding: 10px 11px;
            gap: 9px;
            border-radius: 12px;
        }

        .upcoming-date-box {
            width: 48px;
            min-height: 52px;
            border-radius: 10px;
        }

        .upcoming-date-day {
            font-size: 16px;
        }

        .upcoming-date-month {
            font-size: 9px;
        }

        .upcoming-card-top {
            flex-wrap: nowrap;
            gap: 6px;
            margin-bottom: 5px;
        }

        .upcoming-schedule-bar {
            flex-direction: row;
            align-items: center;
            justify-content: flex-start;
            flex-wrap: wrap;
            gap: 3px 10px;
            padding-top: 5px;
        }

        .proto-schedule-bar {
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
        }

        .chart-content {
            gap: 24px;
            padding-top: 12px;
        }

        .pie-chart {
            width: 205px;
            height: 205px;
        }

        .pie-center {
            width: 120px;
            height: 120px;
        }

        .chart-legend {
            max-width: 100%;
            flex-basis: 100%;
        }

        .legend-item:hover,
        .legend-item.active {
            transform: none;
        }
    }

    @media (max-width: 480px) {
        .stats {
            gap: 10px;
        }

        .stat-card {
            padding: 13px;
        }

        .stat-card strong {
            font-size: 22px;
        }

        .legend-item {
            padding: 10px 12px;
            gap: 8px;
        }

        .proto-card-title,
        .upcoming-title {
            white-space: normal;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .pie-chart,
        .legend-item,
        .pie-tooltip,
        .proto-card,
        .upcoming-card,
        .dashboard-action {
            transition: none;
        }
    }
</style>

<div class="dashboard-page">

    {{-- JUDUL DASHBOARD --}}
    <div class="dashboard-topbar">
        <div class="dashboard-welcome">
            <h1>Dashboard Admin</h1>
            <p>Ringkasan aktivitas peminjaman auditorium pada SIPADU.</p>
        </div>

        <a class="dashboard-action" href="{{ route('admin.bookings') }}">
            <i data-lucide="clipboard-list"></i>
            Kelola Pengajuan
        </a>
    </div>

    {{-- STATISTIK (3 SCORECARD) --}}
    <div class="stats">
        <div class="stat-card">
            <div class="stat-top">
                <small>Total Pengajuan</small>
                <span class="stat-icon blue">
                    <i data-lucide="clipboard-list"></i>
                </span>
            </div>
            <strong>{{ $total }}</strong>
            <p>Seluruh pengajuan masuk</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Pengguna</small>
                <span class="stat-icon sky">
                    <i data-lucide="users"></i>
                </span>
            </div>
            <strong>{{ $totalUsers }}</strong>
            <p>Total seluruh pengguna terdaftar</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Auditorium</small>
                <span class="stat-icon amber">
                    <i data-lucide="building-2"></i>
                </span>
            </div>
            <strong>{{ $totalAuditoriums }}</strong>
            <p>Total seluruh auditorium terdaftar</p>
        </div>
    </div>

    {{-- DIAGRAM PIE --}}
    <div class="dashboard-panel">
        <div class="section-head">
            <div>
                <h2>Statistik Pengajuan</h2>
                <p>Arahkan kursor ke diagram atau kategori untuk melihat detail.</p>
            </div>
        </div>

        @if($total > 0)
        <div class="chart-content">
            <div class="pie-chart" id="bookingPie" data-total="{{ $total }}">
                <div class="pie-tooltip" id="pieTooltip"></div>

                <div class="pie-center">
                    <strong id="pieTotal">{{ $total }}</strong>
                    <span id="pieLabel">Total Pengajuan</span>
                </div>
            </div>

            <div class="chart-legend">
                <div class="legend-item" data-name="Pending" data-value="{{ $pending }}" data-percent="{{ number_format($pendingPercent, 1, '.', '') }}">
                    <div class="legend-label">
                        <span class="legend-color pending"></span>
                        Pending
                    </div>
                    <strong>{{ $pending }} pengajuan</strong>
                </div>

                <div class="legend-item" data-name="Disetujui" data-value="{{ $approved }}" data-percent="{{ number_format($approvedPercent, 1, '.', '') }}">
                    <div class="legend-label">
                        <span class="legend-color approved"></span>
                        Disetujui
                    </div>
                    <strong>{{ $approved }} pengajuan</strong>
                </div>

                <div class="legend-item" data-name="Perlu Revisi" data-value="{{ $revision }}" data-percent="{{ number_format($revisionPercent, 1, '.', '') }}">
                    <div class="legend-label">
                        <span class="legend-color revision"></span>
                        Perlu Revisi
                    </div>
                    <strong>{{ $revision }} pengajuan</strong>
                </div>

                <div class="legend-item" data-name="Ditolak" data-value="{{ $rejected }}" data-percent="{{ number_format($rejectedPercent, 1, '.', '') }}">
                    <div class="legend-label">
                        <span class="legend-color rejected"></span>
                        Ditolak
                    </div>
                    <strong>{{ $rejected }} pengajuan</strong>
                </div>

                <div class="legend-item" data-name="Dibatalkan" data-value="{{ $cancelled }}" data-percent="{{ number_format($cancelledPercent, 1, '.', '') }}">
                    <div class="legend-label">
                        <span class="legend-color cancelled"></span>
                        Dibatalkan
                    </div>
                    <strong>{{ $cancelled }} pengajuan</strong>
                </div>
            </div>
        </div>
        @else
        <div class="chart-empty">
            Belum ada data pengajuan untuk ditampilkan.
        </div>
        @endif
    </div>

    {{-- 2 PANEL CARD: PENGAJUAN TERBARU & PEMINJAMAN MENDATANG --}}
    <div class="dash-cards-grid">

        {{-- PANEL 1: PENGAJUAN TERBARU (PENDING) --}}
        <div class="dash-feed-panel">
            <div class="dash-feed-head">
                <div class="dash-feed-head-left">
                    <h2>Pengajuan Terbaru</h2>
                    <span class="dash-feed-count">({{ $pendingBookings->count() }})</span>
                </div>

                <a href="{{ route('admin.bookings', ['status' => 'Pending']) }}" class="dash-feed-more">
                    Lihat semua
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>

            @if($pendingBookings->isNotEmpty())
            <div class="dash-feed-list">
                @foreach($pendingBookings as $b)
                @php
                $bDate = $b->booking_date
                ? \Carbon\Carbon::parse($b->booking_date, 'Asia/Jakarta')->locale('id')->translatedFormat('d F Y')
                : '-';
                $bTime = !empty($b->start_time)
                ? str_replace(':', '.', substr($b->start_time, 0, 5)) . ' WIB'
                . (!empty($b->end_time) ? ' - ' . str_replace(':', '.', substr($b->end_time, 0, 5)) . ' WIB' : '')
                : 'Waktu menyesuaikan';
                $bOrg = trim((string) ($b->organization ?? $b->organizer ?? optional($b->user)->name ?? 'Peminjam'));
                $bVenue = optional($b->auditorium)->name ?? $b->event_name;
                $hasDistinctEvent = !empty(optional($b->auditorium)->name) && !empty($b->event_name);
                @endphp
                <a href="{{ route('admin.bookings', ['q' => !empty($b->submission_code) ? $b->submission_code : 'SPD-' . str_pad((int) $b->id, 4, '0', STR_PAD_LEFT), 'booking_id' => $b->id]) }}" class="proto-card">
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
                        <span class="proto-badge pending">Pending</span>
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
            <div class="dash-empty-state">
                Tidak ada pengajuan pending saat ini.
            </div>
            @endif
        </div>

        {{-- PANEL 2: PEMINJAMAN MENDATANG --}}
        <div class="dash-feed-panel" id="adminUpcomingPanel">
            <div class="dash-feed-head">
                <div class="dash-feed-head-left">
                    <h2>Peminjaman Mendatang</h2>
                    <span class="dash-feed-count" id="adminUpcomingCount">({{ $upcomingBookings->count() }})</span>
                </div>
            </div>

            @if($upcomingBookings->isNotEmpty())
            <div class="dash-feed-list" id="adminUpcomingList">
                @foreach($upcomingBookings as $u)
                @php
                $tglObj = \Carbon\Carbon::parse($u->booking_date, 'Asia/Jakarta')->locale('id');
                $eventDay = $tglObj->copy()->startOfDay();
                $diffDays = (int) $todayStartJakarta->diffInDays($eventDay, false);

                $endTimeRaw = !empty($u->end_time) ? trim((string) $u->end_time) : '23:59:59';
                $endTimestampMs = \Carbon\Carbon::parse($tglObj->toDateString() . ' ' . $endTimeRaw, 'Asia/Jakarta')->valueOf();

                $isToday = $diffDays <= 0;
                    $badgeText=$isToday ? 'Hari ini' : ('Dalam ' . $diffDays . ' hari');

                    $boxDay=$tglObj->format('d');
                    $boxMonthYear = strtoupper($tglObj->translatedFormat('M Y'));
                    $fullDateText = $tglObj->translatedFormat('d F Y');

                    $startFmt = !empty($u->start_time)
                    ? str_replace(':', '.', substr((string) $u->start_time, 0, 5))
                    : null;
                    $endFmt = !empty($u->end_time)
                    ? str_replace(':', '.', substr((string) $u->end_time, 0, 5))
                    : null;
                    $timeText = $startFmt
                    ? ($startFmt . ' WIB' . ($endFmt ? ' - ' . $endFmt . ' WIB' : ''))
                    : 'Waktu menyesuaikan';

                    $venueName = optional($u->auditorium)->name ?? $u->event_name ?? 'Auditorium';
                    $eventName = trim((string) ($u->event_name ?? ''));
                    $hasUpcomingEventName = $eventName !== '' && strcasecmp($eventName, (string) $venueName) !== 0;
                    $organizerName = trim((string) ($u->organization ?? $u->organizer ?? optional($u->user)->name ?? ''));
                    @endphp

                    <a href="{{ route('admin.reports', ['q' => !empty($u->submission_code) ? $u->submission_code : 'SPD-' . str_pad((int) $u->id, 4, '0', STR_PAD_LEFT), 'status' => 'Disetujui', 'booking_id' => $u->id]) }}"
                        class="upcoming-card"
                        data-end-ts="{{ $endTimestampMs }}">
                        <div class="upcoming-date-box">
                            <span class="upcoming-date-day">{{ $boxDay }}</span>
                            <span class="upcoming-date-month">{{ $boxMonthYear }}</span>
                        </div>

                        <div class="upcoming-body">
                            <div class="upcoming-card-top">
                                <div class="upcoming-heading">
                                    <h3 class="upcoming-title" title="{{ $venueName }}">{{ $venueName }}</h3>
                                    @if($hasUpcomingEventName || $organizerName !== '')
                                    <p class="upcoming-sub">
                                        @if($hasUpcomingEventName)
                                        <span class="upcoming-sub-item" title="{{ $eventName }}">
                                            <i data-lucide="bookmark"></i>
                                            <span class="event-name">{{ $eventName }}</span>
                                        </span>
                                        @endif
                                        @if($hasUpcomingEventName && $organizerName !== '')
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
                                    {{ $badgeText }}
                                </span>
                            </div>

                            <div class="upcoming-schedule-bar">
                                <div class="upcoming-meta-item">
                                    <i data-lucide="calendar"></i>
                                    <span>{{ $fullDateText }}</span>
                                </div>

                                <div class="upcoming-meta-item">
                                    <i data-lucide="clock"></i>
                                    <span>{{ $timeText }}</span>
                                </div>
                            </div>
                        </div>
                    </a>
                    @endforeach
            </div>
            @else
            <div class="dash-empty-state">
                Belum ada jadwal peminjaman auditorium mendatang.
            </div>
            @endif
        </div>

    </div>

</div>

<script>
    if (window.lucide) {
        lucide.createIcons();
    }

    function pruneExpiredAdminUpcoming() {
        const listEl = document.getElementById('adminUpcomingList');
        if (!listEl) return;

        const nowMs = Date.now();
        const cards = listEl.querySelectorAll('.upcoming-card[data-end-ts]');
        let removed = false;

        cards.forEach(function(card) {
            const endTs = Number(card.dataset.endTs || 0);
            if (endTs > 0 && nowMs >= endTs) {
                card.remove();
                removed = true;
            }
        });

        if (removed) {
            const remaining = listEl.querySelectorAll('.upcoming-card[data-end-ts]').length;
            const countEl = document.getElementById('adminUpcomingCount');
            if (countEl) {
                countEl.textContent = '(' + remaining + ')';
            }

            if (remaining === 0) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'dash-empty-state';
                emptyDiv.textContent = 'Belum ada jadwal peminjaman auditorium mendatang.';
                listEl.replaceWith(emptyDiv);
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        pruneExpiredAdminUpcoming();
        setInterval(pruneExpiredAdminUpcoming, 15000);

        const pie = document.getElementById('bookingPie');
        const tooltip = document.getElementById('pieTooltip');
        const pieTotal = document.getElementById('pieTotal');
        const pieLabel = document.getElementById('pieLabel');
        const legendItems = document.querySelectorAll('.legend-item');

        if (!pie || !tooltip) return;

        const total = pie.dataset.total;
        const colors = ['#f59e0b', '#16a34a', '#0284c7', '#ef4444', '#94a3b8'];

        let accumulated = 0;
        const gradientParts = [];

        legendItems.forEach(function(item, index) {
            const percent = parseFloat(item.dataset.percent) || 0;
            const start = accumulated;
            accumulated += percent;

            if (percent > 0) {
                gradientParts.push(colors[index] + ' ' + start + '% ' + accumulated + '%');
            }
        });

        pie.style.background = 'conic-gradient(' + gradientParts.join(', ') + ')';

        function showDetail(item) {
            tooltip.textContent = item.dataset.name + ': ' + item.dataset.value + ' pengajuan (' + item.dataset.percent + '%)';
            tooltip.classList.add('show');

            pieTotal.textContent = item.dataset.value;
            pieLabel.textContent = item.dataset.name;

            legendItems.forEach(function(legend) {
                legend.classList.toggle('active', legend === item);
            });
        }

        function resetDetail() {
            tooltip.classList.remove('show');
            pieTotal.textContent = total;
            pieLabel.textContent = 'Total Pengajuan';

            legendItems.forEach(function(item) {
                item.classList.remove('active');
            });
        }

        function selectPieSection(event) {
            const rect = pie.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;
            const x = event.clientX - centerX;
            const y = event.clientY - centerY;

            const distance = Math.sqrt(x * x + y * y);
            const radius = rect.width / 2;
            const innerRadius = radius * 0.58;

            if (distance < innerRadius) {
                resetDetail();
                return;
            }

            let angle = Math.atan2(y, x) * 180 / Math.PI + 90;
            if (angle < 0) {
                angle += 360;
            }

            const percent = (angle / 360) * 100;
            let currentAccumulated = 0;

            for (const item of legendItems) {
                const value = parseFloat(item.dataset.percent) || 0;
                if (value <= 0) continue;

                currentAccumulated += value;
                if (percent <= currentAccumulated) {
                    showDetail(item);
                    return;
                }
            }

            resetDetail();
        }

        legendItems.forEach(function(item) {
            item.addEventListener('mouseenter', function() {
                showDetail(item);
            });
            item.addEventListener('mouseleave', resetDetail);
            item.addEventListener('focus', function() {
                showDetail(item);
            });
            item.addEventListener('blur', resetDetail);
        });

        pie.addEventListener('mousemove', selectPieSection);
        pie.addEventListener('mouseleave', resetDetail);
        pie.addEventListener('click', selectPieSection);
    });
</script>

@endsection
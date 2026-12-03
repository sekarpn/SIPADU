@extends('layouts.panel')

@section('panel')
@php
    $userCollection = collect($users);
    $countAll = $roleCounts['all'] ?? $userCollection->count();
    $countMahasiswa = $roleCounts['mahasiswa'] ?? $userCollection->where('role', 'mahasiswa')->count();
    $countPegawai = $roleCounts['pegawai'] ?? $userCollection->where('role', 'pegawai')->count();
    $countAdmin = $roleCounts['admin'] ?? $userCollection->where('role', 'admin')->count();
    $activeRole = request('role', '');
@endphp

<style>
.user-page {
    --up-ink: #163626;
    --up-muted: #4c6456;
    --up-subtle: #64786c;
    --up-line: rgba(22, 54, 38, .09);
    --up-green: #1f7a49;
    --up-green-mid: #237c4d;
    --up-glass-bg: linear-gradient(
        145deg,
        rgba(255, 255, 255, .68) 0%,
        rgba(255, 255, 255, .42) 100%
    );
    --up-glass-border: 1px solid rgba(255, 255, 255, .55);
    --up-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
    color: var(--up-ink);
    width: 100%;
    box-sizing: border-box;
}

.user-page,
.user-page button,
.user-page input,
.user-page select,
.user-page textarea,
.sipadu-user-panel,
.sipadu-user-panel button,
.sipadu-user-panel input,
.sipadu-user-panel select,
.sipadu-user-delete-modal,
.sipadu-user-delete-modal button {
    font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

.user-page button,
.sipadu-user-panel button,
.sipadu-user-delete-modal button {
    box-shadow: none !important;
}

/* PAGE HEADER */
.user-page .up-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 18px;
    flex-wrap: wrap;
    margin: 0 0 22px;
}

.user-page .up-heading h1 {
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.03em;
    margin: 0;
    color: var(--up-ink);
}

.user-page .up-heading p {
    margin: 6px 0 0;
    color: var(--up-muted);
    font-size: 13px;
    line-height: 1.55;
}

/* TOMBOL CRUD (SELARAS WARNA PASTEL DATA AUDITORIUM) */
.user-page .up-btn,
.sipadu-user-panel .up-btn,
.sipadu-user-delete-modal .up-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 9px 15px;
    border: 1px solid transparent;
    border-radius: 11px;
    background: #edf1f4;
    color: #34424e;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
    box-shadow: none !important;
    cursor: pointer;
    white-space: nowrap;
    transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
}

.user-page .up-btn svg,
.sipadu-user-panel .up-btn svg,
.sipadu-user-delete-modal .up-btn svg {
    width: 15px;
    height: 15px;
}

.user-page .up-btn:hover,
.sipadu-user-panel .up-btn:hover,
.sipadu-user-delete-modal .up-btn:hover {
    transform: translateY(-1px);
    box-shadow: none !important;
}

.user-page .up-btn.primary,
.sipadu-user-panel .up-btn.primary {
    background: #237c4d !important;
    color: #fff !important;
    border-color: #237c4d !important;
    padding: 10px 18px;
    font-size: 12.5px;
    box-shadow: none !important;
}

.user-page .up-btn.primary:hover,
.sipadu-user-panel .up-btn.primary:hover {
    background: #1b663f !important;
    color: #fff !important;
    box-shadow: none !important;
}

/* TOMBOL DETAIL (HIJAU MINT SOFT) */
.user-page .up-btn.detail {
    background: #dcfce7 !important;
    color: #166534 !important;
    border-color: rgba(22, 163, 74, .24) !important;
}

.user-page .up-btn.detail:hover {
    background: #bbf7d0 !important;
    color: #14532d !important;
}

/* TOMBOL EDIT (KUNING KREM SOFT SEPERTI DATA AUDITORIUM) */
.user-page .up-btn.edit,
.sipadu-user-panel .up-btn.edit {
    background: #fef3c7 !important;
    color: #92400e !important;
    border-color: rgba(217, 119, 6, .24) !important;
}

.user-page .up-btn.edit:hover,
.sipadu-user-panel .up-btn.edit:hover {
    background: #fde68a !important;
    color: #78350f !important;
}

/* TOMBOL HAPUS (MERAH MUDA SOFT SEPERTI DATA AUDITORIUM) */
.user-page .up-btn.danger {
    background: #fee2e2 !important;
    color: #991b1b !important;
    border-color: rgba(220, 38, 38, .22) !important;
}

.user-page .up-btn.danger:hover {
    background: #fecaca !important;
    color: #7f1d1d !important;
}

.user-page .up-btn.danger:disabled {
    background: #fee2e2 !important;
    color: #991b1b !important;
    border-color: rgba(220, 38, 38, .18) !important;
    opacity: .45 !important;
    cursor: not-allowed;
    transform: none;
}

/* TOMBOL KONFIRMASI HAPUS DI MODAL TENGAH (MERAH SOLID) */
.sipadu-user-delete-modal .up-btn.danger-solid {
    background: #dc2626 !important;
    color: #ffffff !important;
    border-color: #dc2626 !important;
    padding: 10px 18px;
    font-size: 12.5px;
}

.sipadu-user-delete-modal .up-btn.danger-solid:hover {
    background: #b91c1c !important;
    border-color: #b91c1c !important;
    color: #ffffff !important;
}

.user-page .up-btn.secondary,
.sipadu-user-panel .up-btn.secondary,
.sipadu-user-delete-modal .up-btn.secondary {
    background: #f3f6f4 !important;
    color: #294735 !important;
    border-color: rgba(22, 54, 38, .14) !important;
}

.user-page .up-btn.secondary:hover,
.sipadu-user-panel .up-btn.secondary:hover,
.sipadu-user-delete-modal .up-btn.secondary:hover {
    background: #e7eeea !important;
    color: #163626 !important;
}

/* ALERT BANNERS */
.user-page .up-alert {
    border-radius: 14px;
    padding: 13px 16px;
    margin-bottom: 16px;
    font-size: 12.5px;
    font-weight: 600;
}

.user-page .up-alert.success {
    background: rgba(220, 252, 231, .88);
    color: #166534;
    border: 1px solid rgba(74, 222, 128, .35);
}

.user-page .up-alert.error {
    background: rgba(254, 226, 226, .88);
    color: #991b1b;
    border: 1px solid rgba(248, 113, 113, .35);
}

/* MAIN TABLE CARD */
.user-page .up-card {
    background: var(--up-glass-bg);
    backdrop-filter: blur(18px) saturate(150%);
    -webkit-backdrop-filter: blur(18px) saturate(150%);
    border: var(--up-glass-border);
    box-shadow: var(--up-glass-shadow);
    border-radius: 16px;
    overflow: hidden;
}

/* BARIS ATAS TABEL: TAMPILKAN X DATA SEJAJAR DENGAN SEARCH BAR & RESET */
.user-page .up-table-top-controls {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 18px;
    background: rgba(255, 255, 255, .25);
    border-bottom: 1px solid var(--up-line);
}

.user-page .up-table-top-controls .up-per-page {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 13px;
    font-weight: 600;
    color: var(--up-muted);
    white-space: nowrap;
}

.user-page .up-table-top-controls .up-per-page label,
.user-page .up-table-top-controls .up-per-page span {
    display: inline-block;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: var(--up-muted);
    line-height: 1.4;
}

.user-page .up-table-top-controls .up-per-page select {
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
    color: var(--up-ink) !important;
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

.user-page .up-table-top-controls .up-per-page select:hover,
.user-page .up-table-top-controls .up-per-page select:focus {
    border-color: var(--up-green) !important;
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14) !important;
}

/* PAGINATION: DISELARASKAN DENGAN KELOLA PENGAJUAN */
.user-page .up-pagination { padding:14px 18px; border-top:1px solid var(--up-line); background:rgba(255,255,255,.25); display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.user-page .up-pagination-info { font-size:12.5px; font-weight:500; color:var(--up-muted); }
.user-page .up-pagination-nav { display:inline-flex; align-items:center; gap:6px; margin-left:auto; }
.user-page .up-page-btn { min-width:32px; height:32px; padding:0 9px; border-radius:9px; border:1px solid rgba(22,54,38,.10); background:#fff; color:var(--up-ink); font-size:12px; font-weight:600; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:none !important; transition: background .18s ease, color .18s ease, border-color .18s ease; }
.user-page .up-page-btn.is-active { background:#1f7a49; color:#fff; border-color:#1f7a49; }
.user-page .up-page-btn.is-disabled { opacity:.4; cursor:default; }
.user-page .up-page-btn:hover:not(.is-active):not(.is-disabled) { background:#f1f7f3; }

/* TOOLBAR SEARCH & RESET SEJAJAR DENGAN TAMPILKAN X DATA */
.user-page .up-toolbar {
    padding: 0;
    margin-left: auto;
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: nowrap;
    min-width: 0;
}

.user-page .up-search {
    position: relative;
    flex: 0 1 280px;
    width: 280px;
    min-width: 200px;
}

.user-page .up-search input {
    width: 100%;
    height: 40px;
    padding: 0 34px 0 38px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 12px;
    background: rgba(255, 255, 255, .78);
    color: var(--up-ink);
    font-size: 12.5px;
    font-weight: 500;
    outline: none;
    box-sizing: border-box;
    transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
}

.user-page .up-search input:focus {
    background: #fff;
    border-color: var(--up-green);
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
}

.user-page .up-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--up-subtle);
    display: inline-flex;
    pointer-events: none;
}

.user-page .up-search-icon svg {
    width: 16px;
    height: 16px;
}

.user-page .up-search-clear {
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
    color: var(--up-muted);
    line-height: 0;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: none !important;
    transition: background .18s ease, color .18s ease;
}

.user-page .up-search-clear.show {
    display: inline-flex;
}

.user-page .up-search-clear svg {
    width: 13px;
    height: 13px;
    display: block;
}

.user-page .up-search-clear:hover {
    background: rgba(31, 122, 73, .16);
    color: var(--up-green);
}

/* TOMBOL RESET (SELARAS DENGAN HALAMAN KELOLA PEMINJAMAN & LAPORAN) */
.user-page .up-reset-btn {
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
    box-shadow: none !important;
    transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
}

.user-page .up-reset-btn svg,
.user-page .up-reset-btn span {
    color: #1f7a49;
}

.user-page .up-reset-btn svg {
    width: 14px;
    height: 14px;
    stroke: currentColor;
}

.user-page .up-reset-btn:hover {
    background: #f2f9f5;
    border-color: rgba(31, 122, 73, .38);
    color: #155934;
    transform: translateY(-1px);
    box-shadow: none !important;
}

.user-page .up-reset-btn:hover svg,
.user-page .up-reset-btn:hover span {
    color: #155934;
}

/* ROLE FILTER TABS + SLIDING INDICATOR SMOOTH */
.user-page .up-tabs {
    position: relative;
    display: flex;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
    padding: 26px 18px 0;
    border-bottom: 1px solid rgba(22, 54, 38, .12);
    background: rgba(255, 255, 255, .18);
    scrollbar-width: none;
}

.user-page .up-tabs::-webkit-scrollbar {
    display: none;
}

.user-page .up-tab-indicator {
    position: absolute;
    bottom: 0;
    left: 0;
    height: 2.5px;
    border-radius: 999px;
    background: #237c4d;
    pointer-events: none;
    opacity: 0;
    transition:
        transform .28s cubic-bezier(.22, 1, .36, 1),
        width .28s cubic-bezier(.22, 1, .36, 1),
        opacity .18s ease;
}

.user-page .up-tab {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 12px 18px 14px;
    margin: 0;
    border: 0 !important;
    border-bottom: 2.5px solid transparent !important;
    border-radius: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
    font-size: 13px;
    font-weight: 500;
    color: #4c6456 !important;
    white-space: nowrap;
    text-decoration: none;
    cursor: pointer;
    transition: color .22s ease, opacity .2s ease;
}

.user-page .up-tab:hover:not(.active) {
    background: transparent !important;
    color: #163626 !important;
    transform: none !important;
}

.user-page .up-tab.active {
    background: transparent !important;
    color: #163626 !important;
    font-weight: 700;
    border-bottom-color: transparent !important;
}

/* Fallback underline sebelum JS indikator aktif */
.user-page .up-tabs:not(.has-indicator) .up-tab.active {
    border-bottom: 2.5px solid #237c4d !important;
}

.user-page .up-tab span {
    font-size: 12px;
    font-weight: 600;
    color: #64786c;
    transition: color .22s ease;
}

.user-page .up-tab span::before {
    content: "(";
}

.user-page .up-tab span::after {
    content: ")";
}

.user-page .up-tab.active span {
    color: #237c4d;
    font-weight: 700;
}

/* ANIMASI HALUS SAAT BARIS TABEL BERGANTI */
@keyframes upTableSmoothIn {
    from {
        opacity: 0;
        transform: translateY(4px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.user-page tbody.is-switching {
    animation: upTableSmoothIn .24s cubic-bezier(.22, 1, .36, 1);
}

/* GLASS TABLE STYLING */
.user-page .up-table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.user-page table.user-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 820px;
    font-size: 13px;
}

.user-page table.user-table th {
    padding: 13px 18px;
    text-align: left;
    background: rgba(255, 255, 255, .44);
    border-bottom: 1px solid var(--up-line);
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: .07em;
    text-transform: uppercase;
    color: var(--up-muted);
    white-space: nowrap;
}

.user-page table.user-table td {
    padding: 15px 18px;
    border-bottom: 1px solid rgba(22, 54, 38, .06);
    vertical-align: middle;
    font-size: 12.5px;
    line-height: 1.5;
    color: var(--up-ink);
    background: transparent;
    transition: background .18s ease;
}

/* KOLOM AKSI MERAPAT KE KANAN TANPA SISA RUANG KOSONG */
.user-page table.user-table th:last-child,
.user-page table.user-table td:last-child {
    width: 1%;
    white-space: nowrap;
    text-align: right;
    padding-right: 18px;
}

.user-page table.user-table tbody tr:hover td {
    background: rgba(255, 255, 255, .52);
}

.user-page table.user-table tbody tr:last-child td {
    border-bottom: 0;
}

.user-page .up-primary {
    font-weight: 700;
    color: var(--up-ink);
    display: block;
}

.user-page .up-sub {
    display: block;
    color: var(--up-subtle);
    font-size: 11.5px;
    font-weight: 500;
    margin-top: 2px;
}

.user-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 7px;
}

.user-actions .up-btn {
    padding: 7px 13px;
    font-size: 11.5px;
    border-radius: 10px;
}

/* ROLE PILLS */
.role-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    padding: 5px 12px;
    font-size: 11px;
    font-weight: 700;
    background: #dcfce7;
    color: #166534;
    border: 1px solid rgba(22, 163, 74, .22);
    white-space: nowrap;
}

.role-pill.mahasiswa {
    background: #dcfce7;
    color: #166534;
    border: 1px solid rgba(22, 163, 74, .22);
}

.role-pill.admin {
    background: #e0f2fe;
    color: #075985;
    border: 1px solid rgba(2, 132, 199, .22);
}

.role-pill.pegawai {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid rgba(217, 119, 6, .22);
}

.user-page .up-empty {
    padding: 46px 20px;
    text-align: center;
    color: var(--up-muted);
    font-size: 13px;
}

.user-page .up-empty-icon {
    width: 46px;
    height: 46px;
    margin: 0 auto 10px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    background: rgba(33, 128, 77, .12);
    color: var(--up-green);
}

/* ==========================================================================
   BACKDROP BLUR & DRAWER CRUD + MODAL HAPUS (SAMA PERSIS DENGAN ADD AUDITORIUM)
   ========================================================================== */
.sipadu-user-overlay {
    position: fixed;
    inset: 0;
    z-index: 99990;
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

.sipadu-user-overlay.is-open {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}

.sipadu-user-panel {
    position: fixed;
    top: 18px;
    right: 18px;
    bottom: 18px;
    z-index: 99995;
    width: min(490px, calc(100vw - 36px));
    max-height: calc(100dvh - 36px);
    background: #ffffff;
    border: 1px solid #e2ebe5;
    border-radius: 18px;
    box-shadow: -12px 10px 42px rgba(22, 54, 38, .12);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    overscroll-behavior: contain;
    transform: translate3d(calc(100% + 28px), 0, 0);
    visibility: hidden;
    opacity: 0;
    pointer-events: none;
    transition:
        transform 0.38s cubic-bezier(0.22, 1, 0.36, 1),
        opacity 0.28s ease,
        visibility 0s linear 0.38s;
}

.sipadu-user-panel.is-open {
    transform: translate3d(0, 0, 0);
    visibility: visible;
    opacity: 1;
    pointer-events: auto;
    transition:
        transform 0.38s cubic-bezier(0.22, 1, 0.36, 1),
        opacity 0.28s ease,
        visibility 0s linear 0s;
}

.sipadu-user-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 20px 22px 14px;
    background: #fff;
    border-bottom: 1px solid #ebf0ed;
    flex-shrink: 0;
}

.sipadu-user-panel-header h2 {
    margin: 0;
    color: #163626;
    font-size: 16.5px;
    line-height: 1.35;
    font-weight: 800;
    letter-spacing: -.02em;
}

.sipadu-user-panel-header p {
    margin: 3px 0 0;
    color: #718078;
    font-size: 12px;
}

.sipadu-user-panel-close {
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
    cursor: pointer;
    box-shadow: none !important;
    transition: background .18s ease, color .18s ease;
}

.sipadu-user-panel-close:hover {
    background: #e9f0ec;
    color: #163626;
}

.sipadu-user-panel-close svg {
    width: 15px;
    height: 15px;
    display: block;
}

.sipadu-user-panel-body {
    flex: 1;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 16px 22px 20px;
}

.sipadu-user-panel-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 22px 18px;
    border-top: 1px solid #ebf0ed;
    background: #fff;
    flex-shrink: 0;
}

.sipadu-user-panel-footer .up-btn {
    min-height: 40px;
    border-radius: 11px;
    font-size: 12.5px;
    font-weight: 700;
}

.user-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.user-field label {
    display: block;
    font-size: 12.8px;
    font-weight: 700;
    color: #294735;
    margin-bottom: 6px;
}

.user-field label .req {
    color: #dc2626;
    margin-left: 2px;
}

.user-field input,
.user-field select {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #d5e1da;
    border-radius: 12px;
    padding: 10px 13px;
    font-family: inherit;
    font-size: 13px;
    color: #163626;
    background: #fff;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.user-password-wrap {
    position: relative;
    width: 100%;
}

.user-password-wrap input {
    padding-right: 42px;
}

.user-password-toggle {
    position: absolute;
    top: 50%;
    right: 9px;
    transform: translateY(-50%);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    padding: 0;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: #718078;
    cursor: pointer;
    box-shadow: none !important;
}

.user-password-toggle:hover {
    background: rgba(35, 124, 77, .08);
    color: #237c4d;
}

.user-password-toggle svg {
    width: 17px;
    height: 17px;
}

.user-field input:focus,
.user-field select:focus {
    border-color: #237c4d;
    box-shadow: 0 0 0 3px rgba(35, 124, 77, .12);
}

.user-field.full {
    grid-column: 1 / -1;
}

/* DETAIL PENGGUNA STYLING DI DALAM POPUP */
.user-detail-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 16px 18px;
    border-radius: 14px;
    background: #f5f9f6;
    border: 1px solid rgba(22, 54, 38, .08);
    margin-bottom: 18px;
}

.user-detail-avatar {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background: #dcfce7;
    color: #166534;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    font-weight: 800;
    flex-shrink: 0;
}

.user-detail-hero-info {
    min-width: 0;
    flex: 1;
}

.user-detail-hero-info h3 {
    margin: 0;
    font-size: 15.5px;
    font-weight: 800;
    color: #163626;
    line-height: 1.3;
}

.user-detail-hero-info p {
    margin: 3px 0 0;
    font-size: 12px;
    color: #5c7265;
    word-break: break-all;
}

.user-detail-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.user-detail-row {
    padding: 12px 15px;
    border-radius: 12px;
    border: 1px solid rgba(22, 54, 38, .08);
    background: #ffffff;
}

.user-detail-row small {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #64786c;
    margin-bottom: 3px;
}

.user-detail-row strong {
    display: block;
    font-size: 13.5px;
    font-weight: 700;
    color: #163626;
}

/* ==========================================================================
   POP-UP KONFIRMASI HAPUS PENGGUNA DI TENGAH + BLUR (SAMA DENGAN AUDITORIUM)
   ========================================================================== */
.sipadu-user-delete-backdrop {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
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

.sipadu-user-delete-backdrop.is-open {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}

.sipadu-user-delete-modal {
    width: min(440px, 100%);
    background: #ffffff;
    border-radius: 18px;
    padding: 26px 24px 22px;
    box-shadow: 0 20px 54px rgba(22, 54, 38, .18);
    border: 1px solid #e2ebe5;
    text-align: center;
    color: #163626;
    transform: translateY(8px) scale(0.97);
    opacity: 0;
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease;
}

.sipadu-user-delete-backdrop.is-open .sipadu-user-delete-modal {
    transform: translateY(0) scale(1);
    opacity: 1;
}

.sipadu-user-delete-icon {
    width: 52px;
    height: 52px;
    margin: 0 auto 14px;
    border-radius: 16px;
    background: #fee2e2;
    color: #dc2626;
    display: grid;
    place-items: center;
}

.sipadu-user-delete-icon svg {
    width: 24px;
    height: 24px;
}

.sipadu-user-delete-modal h3 {
    margin: 0 0 8px;
    font-size: 17px;
    font-weight: 800;
    color: #163626;
    letter-spacing: -.02em;
}

.sipadu-user-delete-modal p {
    margin: 0;
    font-size: 13px;
    color: #4c6456;
    line-height: 1.55;
}

.sipadu-user-delete-target {
    margin: 14px 0 0;
    padding: 11px 14px;
    border-radius: 12px;
    background: #fdf6f6;
    border: 1px solid rgba(220, 38, 38, .15);
    text-align: left;
}

.sipadu-user-delete-target strong {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #163626;
}

.sipadu-user-delete-target span {
    display: block;
    margin-top: 2px;
    font-size: 12px;
    color: #64786c;
    word-break: break-all;
}

.sipadu-user-delete-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-top: 20px;
}

.sipadu-user-delete-actions .up-btn {
    width: 100%;
    min-height: 40px;
    border-radius: 11px;
}

@media (max-width: 900px) {
    .sipadu-user-panel {
        top: 12px;
        right: 12px;
        bottom: 12px;
        width: min(440px, calc(100vw - 24px));
        max-height: calc(100dvh - 24px);
        border-radius: 18px;
    }
}

@media (max-width: 768px) {
    .user-page .up-heading {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 650px) {
    .user-page .up-heading h1 { font-size: 21px; }
    .user-page .up-tabs { padding: 20px 12px 0; }
    .user-page .up-tab { padding: 10px 14px 12px; font-size: 12.5px; }
    .sipadu-user-panel {
        top: 10px;
        right: 10px;
        bottom: 10px;
        left: 10px;
        width: auto;
        max-width: calc(100vw - 20px);
        max-height: calc(100dvh - 20px);
        border-radius: 18px;
    }
    .sipadu-user-panel-header { padding: 16px 18px 12px; }
    .sipadu-user-panel-body { padding: 12px 18px 18px; }
    .sipadu-user-panel-footer { padding: 12px 18px 14px; }
    .user-form-grid { grid-template-columns: 1fr; }
    .user-field.full { grid-column: auto; }
}

@media (max-width: 520px) {
    .user-page .up-table-top-controls {
        align-items: stretch;
        flex-direction: column;
        gap: 12px;
        padding: 12px;
    }

    .user-page .up-toolbar {
        width: 100%;
        margin-left: 0;
        flex-wrap: wrap;
    }

    .user-page .up-search {
        flex: 1 1 100%;
        width: 100%;
        min-width: 0;
    }

    .user-page .up-reset-btn {
        flex: 0 0 auto;
    }
}
</style>

<div class="user-page">
    {{-- HEADER --}}
    <div class="up-heading">
        <div>
            <h1>Data Pengguna</h1>
            <p>Kelola akun Mahasiswa, Dosen & Tendik, dan Administrator.</p>
        </div>
        <button class="up-btn primary" type="button" id="openAddUserDrawer">
            <i data-lucide="user-plus"></i>
            Tambah Pengguna
        </button>
    </div>

    @if(session('success'))<div class="up-alert success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="up-alert error">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="up-alert error">Periksa kembali data yang dimasukkan. {{ $errors->first() }}</div>@endif

    {{-- KARTU GLASS UTAMA --}}
    <section class="up-card">
        {{-- TAB PEMBAGIAN ROLE DENGAN SLIDING INDICATOR SMOOTH --}}
        <div class="up-tabs" id="userRoleTabs" data-active-role="{{ $activeRole }}">
            <button type="button" class="up-tab {{ $activeRole === '' ? 'active' : '' }}" data-role-tab="">
                Semua <span id="roleCountAll">{{ $countAll }}</span>
            </button>
            <button type="button" class="up-tab {{ $activeRole === 'mahasiswa' ? 'active' : '' }}" data-role-tab="mahasiswa">
                Mahasiswa <span id="roleCountMahasiswa">{{ $countMahasiswa }}</span>
            </button>
            <button type="button" class="up-tab {{ $activeRole === 'pegawai' ? 'active' : '' }}" data-role-tab="pegawai">
                Dosen & Tendik <span id="roleCountPegawai">{{ $countPegawai }}</span>
            </button>
            <button type="button" class="up-tab {{ $activeRole === 'admin' ? 'active' : '' }}" data-role-tab="admin">
                Admin <span id="roleCountAdmin">{{ $countAdmin }}</span>
            </button>

            <span class="up-tab-indicator" id="userTabIndicator" aria-hidden="true"></span>
        </div>

        {{-- BARIS ATAS TABEL: TAMPILKAN X DATA SEJAJAR DENGAN SEARCH BAR & RESET --}}
        <div class="up-table-top-controls" id="userTableTopControls">
            @if($userCollection->count() > 0)
                <div class="up-per-page">
                    <label for="userPerPageSelect">Tampilkan</label>
                    <select id="userPerPageSelect" name="per_page" aria-label="Jumlah data per halaman">
                        @foreach([5, 10, 15, 25, 50, 100] as $opt)
                            <option value="{{ $opt }}" {{ (int) request('per_page', 10) === $opt ? 'selected' : '' }}>
                                {{ $opt }}
                            </option>
                        @endforeach
                    </select>
                    <span>data</span>
                </div>
            @endif

            <form method="GET" action="{{ route('admin.users') }}" class="up-toolbar" id="userFilterForm">
                <div class="up-search">
                    <span class="up-search-icon">
                        <i data-lucide="search"></i>
                    </span>
                    <input
                        type="text"
                        name="q"
                        id="userSearchInput"
                        value="{{ request('q') }}"
                        placeholder="Cari..."
                        autocomplete="off"
                    >
                    <button
                        type="button"
                        class="up-search-clear {{ request('q') ? 'show' : '' }}"
                        id="clearUserSearch"
                        aria-label="Hapus pencarian"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>

                <a class="up-reset-btn" href="{{ route('admin.users') }}" id="resetUserFilter" title="Reset filter dan pencarian">
                    <i data-lucide="rotate-ccw"></i>
                    <span>Reset</span>
                </a>
            </form>
        </div>

        {{-- TABEL DATA PENGGUNA --}}
        <div class="up-table-wrap">
            <table class="user-table" id="usersDataTable">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>No. Telepon</th>
                        <th>NIM / NIP</th>
                        <th>Role</th>
                        <th>Bergabung</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    @if($users->count() > 0)
                        @foreach($users as $u)
                            @php
                                $roleLower = strtolower($u->role);
                                $roleLabel = match($roleLower) {
                                    'mahasiswa' => 'Mahasiswa',
                                    'pegawai'   => 'Dosen & Tendik',
                                    'admin'     => 'Admin',
                                    default     => ucfirst($u->role),
                                };
                                $joinedDate = optional($u->created_at)->format('d M Y') ?: '-';
                                $searchIndex = strtolower(trim(
                                    ($u->name ?? '') . ' ' .
                                    ($u->email ?? '') . ' ' .
                                    ($u->phone ?? '') . ' ' .
                                    ($u->nim_nip ?? '') . ' ' .
                                    ($u->role ?? '')
                                ));
                                $isSelf = (string) $u->getAuthIdentifier() === (string) auth()->id();
                                $initials = collect(explode(' ', trim($u->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn($part) => strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('') ?: 'U';
                            @endphp
                            <tr class="user-data-row" data-role="{{ $roleLower }}" data-search="{{ $searchIndex }}">
                                <td>
                                    <span class="up-primary">{{ $u->name }}</span>
                                    <span class="up-sub">{{ $u->email }}</span>
                                </td>
                                <td>{{ $u->phone ?: '—' }}</td>
                                <td>{{ $u->nim_nip ?: '—' }}</td>
                                <td>
                                    <span class="role-pill {{ $roleLower }}">
                                        {{ $roleLabel }}
                                    </span>
                                </td>
                                <td>{{ $joinedDate }}</td>
                                <td>
                                    <div class="user-actions">
                                        <button
                                            type="button"
                                            class="up-btn detail js-open-detail-user"
                                            data-name="{{ $u->name }}"
                                            data-initials="{{ $initials }}"
                                            data-email="{{ $u->email }}"
                                            data-phone="{{ $u->phone ?: '—' }}"
                                            data-nim="{{ $u->nim_nip ?: '—' }}"
                                            data-role="{{ $roleLower }}"
                                            data-role-label="{{ $roleLabel }}"
                                            data-joined="{{ $joinedDate }}"
                                            data-update-url="{{ route('admin.users.update', $u) }}"
                                        >
                                            Detail
                                        </button>

                                        <button
                                            type="button"
                                            class="up-btn edit js-open-edit-user"
                                            data-name="{{ $u->name }}"
                                            data-email="{{ $u->email }}"
                                            data-phone="{{ $u->phone ?? '' }}"
                                            data-nim="{{ $u->nim_nip ?? '' }}"
                                            data-role="{{ $roleLower }}"
                                            data-update-url="{{ route('admin.users.update', $u) }}"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            type="button"
                                            class="up-btn danger js-open-delete-user"
                                            data-delete-url="{{ route('admin.users.delete', $u) }}"
                                            data-user-name="{{ $u->name }}"
                                            data-user-email="{{ $u->email }}"
                                            {{ $isSelf ? 'disabled' : '' }}
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        <tr id="userFilterEmptyRow" style="display: none;">
                            <td colspan="6" style="text-align: center; width: auto; white: normal;">
                                <div class="up-empty">
                                    <div class="up-empty-icon">
                                        <i data-lucide="users"></i>
                                    </div>
                                    <strong>Tidak ada pengguna ditemukan</strong>
                                    <div style="margin-top:5px">
                                        Coba ubah kata kunci pencarian atau pilih tab role lainnya.
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td colspan="6" style="text-align: center; width: auto; white: normal;">
                                <div class="up-empty">
                                    <div class="up-empty-icon">
                                        <i data-lucide="users"></i>
                                    </div>
                                    <strong>Belum ada data pengguna</strong>
                                    <div style="margin-top:5px">
                                        Klik tombol Tambah Pengguna untuk membuat akun baru.
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="up-pagination" id="userPagination">
            <div class="up-pagination-info" id="userPaginationInfo">Menampilkan 0 data</div>
            <nav class="up-pagination-nav" id="userPaginationNav" aria-label="Navigasi Halaman Pengguna"></nav>
        </div>

    </section>
</div>

{{-- OVERLAY BERSAMA DENGAN EFEK BLUR BACKGROUND (SAMA SEPERTI ADD AUDITORIUM) --}}
<div class="sipadu-user-overlay" id="userDrawerOverlay"></div>

{{-- 1. POPUP TAMBAH PENGGUNA --}}
<aside class="sipadu-user-panel" id="addUserPanel" role="dialog" aria-modal="true" aria-labelledby="addUserDrawerTitle" data-has-errors="{{ ($errors->any() && old('_form_mode') !== 'edit') ? '1' : '0' }}">
    <header class="sipadu-user-panel-header">
        <div>
            <h2 id="addUserDrawerTitle">Tambah Pengguna Baru</h2>
            <p>Masukkan informasi akun pengguna baru.</p>
        </div>
        <button type="button" class="sipadu-user-panel-close js-close-user-drawer" aria-label="Tutup">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </header>
    <form method="POST" action="{{ route('admin.users.store') }}" style="display:flex; flex-direction:column; flex:1; min-height:0;">
        @csrf
        <input type="hidden" name="_form_mode" value="create">
        <div class="sipadu-user-panel-body">
            <div class="user-form-grid">
                <div class="user-field full">
                    <label for="newUserName">Nama Lengkap <span class="req">*</span></label>
                    <input id="newUserName" name="name" placeholder="Masukkan nama lengkap" value="{{ old('_form_mode') !== 'edit' ? old('name') : '' }}" required>
                </div>
                <div class="user-field full">
                    <label for="newUserEmail">Email <span class="req">*</span></label>
                    <input id="newUserEmail" type="email" name="email" placeholder="Contoh: nama@upnvj.ac.id" value="{{ old('_form_mode') !== 'edit' ? old('email') : '' }}" required>
                </div>
                <div class="user-field full">
                    <label for="newUserPhone">Nomor Telepon</label>
                    <input id="newUserPhone" name="phone" placeholder="Contoh: 081234567890" value="{{ old('_form_mode') !== 'edit' ? old('phone') : '' }}">
                </div>
                <div class="user-field full">
                    <label for="newUserRole">Role <span class="req">*</span></label>
                    <select id="newUserRole" name="role" required>
                        <option value="mahasiswa" @selected(old('role', 'mahasiswa') === 'mahasiswa')>Mahasiswa</option>
                        <option value="pegawai" @selected(old('role') === 'pegawai')>Dosen & Tendik</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                </div>
                <div class="user-field">
                    <label for="newUserPassword">Password <span class="req">*</span></label>
                    <div class="user-password-wrap">
                        <input id="newUserPassword" type="password" name="password" placeholder="Min. 8 karakter" required minlength="8" autocomplete="new-password">
                        <button type="button" class="user-password-toggle" data-toggle-password="newUserPassword" aria-label="Tampilkan password" aria-pressed="false">
                            <i data-lucide="eye"></i>
                        </button>
                    </div>
                </div>
                <div class="user-field">
                    <label for="newUserPasswordConfirm">Konfirmasi Password <span class="req">*</span></label>
                    <div class="user-password-wrap">
                        <input id="newUserPasswordConfirm" type="password" name="password_confirmation" placeholder="Ulangi password" required minlength="8" autocomplete="new-password">
                        <button type="button" class="user-password-toggle" data-toggle-password="newUserPasswordConfirm" aria-label="Tampilkan password" aria-pressed="false">
                            <i data-lucide="eye"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="sipadu-user-panel-footer">
            <button class="up-btn secondary js-close-user-drawer" type="button">Batal</button>
            <button class="up-btn primary" type="submit">Simpan Pengguna</button>
        </div>
    </form>
</aside>

{{-- 2. POPUP DETAIL PENGGUNA --}}
<aside class="sipadu-user-panel" id="detailUserPanel" role="dialog" aria-modal="true" aria-labelledby="detailUserDrawerTitle">
    <header class="sipadu-user-panel-header">
        <div>
            <h2 id="detailUserDrawerTitle">Detail Pengguna</h2>
            <p>Informasi lengkap akun pengguna terdaftar.</p>
        </div>
        <button type="button" class="sipadu-user-panel-close js-close-user-drawer" aria-label="Tutup">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </header>
    <div class="sipadu-user-panel-body">
        <div class="user-detail-hero">
            <div class="user-detail-avatar" id="detailUserAvatar">U</div>
            <div class="user-detail-hero-info">
                <h3 id="detailUserName">-</h3>
                <p id="detailUserEmail">-</p>
            </div>
            <span class="role-pill" id="detailUserRoleBadge">-</span>
        </div>

        <div class="user-detail-list">
            <div class="user-detail-row">
                <small>Nama Lengkap</small>
                <strong id="detailUserFullName">-</strong>
            </div>
            <div class="user-detail-row">
                <small>Alamat Email</small>
                <strong id="detailUserEmailRow">-</strong>
            </div>
            <div class="user-detail-row">
                <small>NIM / NIP</small>
                <strong id="detailUserNim">—</strong>
            </div>
            <div class="user-detail-row">
                <small>Nomor Telepon</small>
                <strong id="detailUserPhone">—</strong>
            </div>
            <div class="user-detail-row">
                <small>Tanggal Bergabung</small>
                <strong id="detailUserJoined">-</strong>
            </div>
        </div>
    </div>
    <div class="sipadu-user-panel-footer">
        <button class="up-btn secondary js-close-user-drawer" type="button">Tutup</button>
        <button class="up-btn edit" type="button" id="detailSwitchToEditBtn">
            <i data-lucide="pencil"></i>
            Edit Pengguna
        </button>
    </div>
</aside>

{{-- 3. POPUP EDIT PENGGUNA --}}
<aside class="sipadu-user-panel" id="editUserPanel" role="dialog" aria-modal="true" aria-labelledby="editUserDrawerTitle" data-has-errors="{{ ($errors->any() && old('_form_mode') === 'edit') ? '1' : '0' }}">
    <header class="sipadu-user-panel-header">
        <div>
            <h2 id="editUserDrawerTitle">Edit Pengguna</h2>
            <p>Perbarui data profil, role, atau kata sandi pengguna.</p>
        </div>
        <button type="button" class="sipadu-user-panel-close js-close-user-drawer" aria-label="Tutup">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </header>
    <form method="POST" id="editUserForm" action="{{ old('_edit_action', '') }}" style="display:flex; flex-direction:column; flex:1; min-height:0;">
        @csrf
        @method('PUT')
        <input type="hidden" name="_form_mode" value="edit">
        <input type="hidden" name="_edit_action" id="editUserActionInput" value="{{ old('_edit_action', '') }}">

        <div class="sipadu-user-panel-body">
            <div class="user-form-grid">
                <div class="user-field full">
                    <label for="editUserName">Nama Lengkap <span class="req">*</span></label>
                    <input id="editUserName" name="name" placeholder="Masukkan nama lengkap" value="{{ old('_form_mode') === 'edit' ? old('name') : '' }}" required>
                </div>
                <div class="user-field full">
                    <label for="editUserEmail">Email <span class="req">*</span></label>
                    <input id="editUserEmail" type="email" name="email" placeholder="Contoh: nama@upnvj.ac.id" value="{{ old('_form_mode') === 'edit' ? old('email') : '' }}" required>
                </div>
                <div class="user-field">
                    <label for="editUserNim">NIM / NIP</label>
                    <input id="editUserNim" name="nim_nip" placeholder="Opsional" value="{{ old('_form_mode') === 'edit' ? old('nim_nip') : '' }}">
                </div>
                <div class="user-field">
                    <label for="editUserPhone">Nomor Telepon</label>
                    <input id="editUserPhone" name="phone" placeholder="Contoh: 081234567890" value="{{ old('_form_mode') === 'edit' ? old('phone') : '' }}">
                </div>
                <div class="user-field full">
                    <label for="editUserRole">Role <span class="req">*</span></label>
                    <select id="editUserRole" name="role" required>
                        <option value="mahasiswa" @selected(old('role') === 'mahasiswa')>Mahasiswa</option>
                        <option value="pegawai" @selected(old('role') === 'pegawai')>Dosen & Tendik</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                </div>
                <div class="user-field">
                    <label for="editUserPassword">Password Baru</label>
                    <div class="user-password-wrap">
                        <input id="editUserPassword" type="password" name="password" placeholder="Kosongkan jika tetap" minlength="8" autocomplete="new-password">
                        <button type="button" class="user-password-toggle" data-toggle-password="editUserPassword" aria-label="Tampilkan password" aria-pressed="false">
                            <i data-lucide="eye"></i>
                        </button>
                    </div>
                </div>
                <div class="user-field">
                    <label for="editUserPasswordConfirm">Konfirmasi Password</label>
                    <div class="user-password-wrap">
                        <input id="editUserPasswordConfirm" type="password" name="password_confirmation" placeholder="Ulangi password baru" minlength="8" autocomplete="new-password">
                        <button type="button" class="user-password-toggle" data-toggle-password="editUserPasswordConfirm" aria-label="Tampilkan password" aria-pressed="false">
                            <i data-lucide="eye"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="sipadu-user-panel-footer">
            <button class="up-btn secondary js-close-user-drawer" type="button">Batal</button>
            <button class="up-btn primary" type="submit">Simpan Perubahan</button>
        </div>
    </form>
</aside>

{{-- 4. POP-UP KONFIRMASI HAPUS PENGGUNA DI TENGAH --}}
<div class="sipadu-user-delete-backdrop" id="deleteUserModal" role="dialog" aria-modal="true" aria-labelledby="deleteUserModalTitle">
    <div class="sipadu-user-delete-modal">
        <div class="sipadu-user-delete-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 6h18"/>
                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                <line x1="10" x2="10" y1="11" y2="17"/>
                <line x1="14" x2="14" y1="11" y2="17"/>
            </svg>
        </div>
        <h3 id="deleteUserModalTitle">Hapus Pengguna?</h3>
        <p>Tindakan ini bersifat permanen dan akun pengguna tidak dapat dipulihkan setelah dihapus.</p>

        <div class="sipadu-user-delete-target">
            <strong id="deleteUserTargetName">-</strong>
            <span id="deleteUserTargetEmail">-</span>
        </div>

        <form method="POST" id="deleteUserForm" action="">
            @csrf
            @method('DELETE')
            <div class="sipadu-user-delete-actions">
                <button type="button" class="up-btn secondary" id="cancelDeleteUserBtn">Batal</button>
                <button type="submit" class="up-btn danger-solid">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /* HOIST OVERLAY, DRAWER CRUD & MODAL HAPUS KE BODY AGAR BLUR MENUTUPI SELURUH LAYAR */
    ['userDrawerOverlay', 'addUserPanel', 'detailUserPanel', 'editUserPanel', 'deleteUserModal'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el && el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
    });

    /* KUNCI SCROLL BACKGROUND TANPA MENGUBAH LEBAR/POSISI LAYOUT (ANTI-GESER) */
    let isUserScrollLocked = false;
    let lockedWinX = 0;
    let lockedWinY = 0;
    let lockedParents = [];

    function getUserScrollableAncestors(el) {
        const parents = [];
        let current = el ? el.parentElement : null;
        while (current && current !== document.body && current !== document.documentElement) {
            const style = window.getComputedStyle(current);
            if (/(auto|scroll)/.test(style.overflowY) && current.scrollHeight > current.clientHeight) {
                parents.push({ el: current, top: current.scrollTop, left: current.scrollLeft });
            }
            current = current.parentElement;
        }
        return parents;
    }

    function handleLockedUserScroll() {
        if (!isUserScrollLocked) return;
        if (window.scrollX !== lockedWinX || window.scrollY !== lockedWinY) {
            window.scrollTo(lockedWinX, lockedWinY);
        }
        lockedParents.forEach(function (item) {
            if (item.el.scrollTop !== item.top) item.el.scrollTop = item.top;
            if (item.el.scrollLeft !== item.left) item.el.scrollLeft = item.left;
        });
    }

    function lockUserPageScroll() {
        if (isUserScrollLocked) return;
        isUserScrollLocked = true;
        lockedWinX = window.scrollX;
        lockedWinY = window.scrollY;
        lockedParents = getUserScrollableAncestors(document.querySelector('.user-page'));

        window.addEventListener('scroll', handleLockedUserScroll, { passive: true });
        lockedParents.forEach(function (item) {
            item.el.addEventListener('scroll', handleLockedUserScroll, { passive: true });
        });
    }

    function unlockUserPageScroll() {
        const anyDrawerOpen = document.getElementById('userDrawerOverlay')?.classList.contains('is-open');
        const deleteOpen = document.getElementById('deleteUserModal')?.classList.contains('is-open');
        if (anyDrawerOpen || deleteOpen) return;

        if (!isUserScrollLocked) return;
        isUserScrollLocked = false;
        window.removeEventListener('scroll', handleLockedUserScroll);
        lockedParents.forEach(function (item) {
            item.el.removeEventListener('scroll', handleLockedUserScroll);
        });
        lockedParents = [];
    }

    /* MANAJEMEN POPUP / DRAWER SAMPING (TAMBAH, DETAIL, EDIT) */
    const overlay = document.getElementById('userDrawerOverlay');
    const addPanel = document.getElementById('addUserPanel');
    const detailPanel = document.getElementById('detailUserPanel');
    const editPanel = document.getElementById('editUserPanel');
    const allPanels = [addPanel, detailPanel, editPanel].filter(Boolean);

    if (overlay) {
        overlay.addEventListener('wheel', function (e) { e.preventDefault(); }, { passive: false });
        overlay.addEventListener('touchmove', function (e) { e.preventDefault(); }, { passive: false });
    }

    function closeAllUserDrawers() {
        overlay?.classList.remove('is-open');
        allPanels.forEach(function (p) {
            p.classList.remove('is-open');
        });
        unlockUserPageScroll();
    }

    function openSpecificDrawer(targetPanel, focusSelector) {
        if (!overlay || !targetPanel) return;
        closeDeleteUserModal();
        allPanels.forEach(function (p) {
            p.classList.toggle('is-open', p === targetPanel);
        });
        lockUserPageScroll();
        overlay.classList.add('is-open');

        if (focusSelector) {
            setTimeout(function () {
                targetPanel.querySelector(focusSelector)?.focus();
            }, 180);
        }
    }

    // 1. Buka Popup Tambah Pengguna
    document.getElementById('openAddUserDrawer')?.addEventListener('click', function () {
        openSpecificDrawer(addPanel, '#newUserName');
    });

    // 2. Buka Popup Detail Pengguna
    let currentDetailPayload = null;
    document.querySelectorAll('.js-open-detail-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentDetailPayload = {
                name: btn.dataset.name || '-',
                initials: btn.dataset.initials || 'U',
                email: btn.dataset.email || '-',
                phone: btn.dataset.phone || '—',
                nim: btn.dataset.nim || '—',
                role: btn.dataset.role || 'mahasiswa',
                roleLabel: btn.dataset.roleLabel || 'Mahasiswa',
                joined: btn.dataset.joined || '-',
                updateUrl: btn.dataset.updateUrl || ''
            };

            document.getElementById('detailUserAvatar').textContent = currentDetailPayload.initials;
            document.getElementById('detailUserName').textContent = currentDetailPayload.name;
            document.getElementById('detailUserEmail').textContent = currentDetailPayload.email;
            document.getElementById('detailUserFullName').textContent = currentDetailPayload.name;
            document.getElementById('detailUserEmailRow').textContent = currentDetailPayload.email;
            document.getElementById('detailUserNim').textContent = currentDetailPayload.nim;
            document.getElementById('detailUserPhone').textContent = currentDetailPayload.phone;
            document.getElementById('detailUserJoined').textContent = currentDetailPayload.joined;

            const badgeEl = document.getElementById('detailUserRoleBadge');
            badgeEl.textContent = currentDetailPayload.roleLabel;
            badgeEl.className = 'role-pill ' + currentDetailPayload.role;

            openSpecificDrawer(detailPanel);
        });
    });

    // 3. Buka Popup Edit Pengguna
    const editForm = document.getElementById('editUserForm');
    const editActionInput = document.getElementById('editUserActionInput');
    const editNameInput = document.getElementById('editUserName');
    const editEmailInput = document.getElementById('editUserEmail');
    const editNimInput = document.getElementById('editUserNim');
    const editPhoneInput = document.getElementById('editUserPhone');
    const editRoleSelect = document.getElementById('editUserRole');
    const editPasswordInput = document.getElementById('editUserPassword');
    const editPasswordConfirmInput = document.getElementById('editUserPasswordConfirm');

    function populateAndOpenEdit(data) {
        if (!editForm) return;
        editForm.action = data.updateUrl || '';
        if (editActionInput) editActionInput.value = data.updateUrl || '';
        if (editNameInput) editNameInput.value = data.name || '';
        if (editEmailInput) editEmailInput.value = data.email || '';
        if (editNimInput) editNimInput.value = (data.nim && data.nim !== '—') ? data.nim : '';
        if (editPhoneInput) editPhoneInput.value = (data.phone && data.phone !== '—') ? data.phone : '';
        if (editRoleSelect) editRoleSelect.value = data.role || 'mahasiswa';
        if (editPasswordInput) editPasswordInput.value = '';
        if (editPasswordConfirmInput) editPasswordConfirmInput.value = '';

        openSpecificDrawer(editPanel, '#editUserName');
    }

    document.querySelectorAll('.js-open-edit-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            populateAndOpenEdit({
                name: btn.dataset.name,
                email: btn.dataset.email,
                nim: btn.dataset.nim,
                phone: btn.dataset.phone,
                role: btn.dataset.role,
                updateUrl: btn.dataset.updateUrl
            });
        });
    });

    document.getElementById('detailSwitchToEditBtn')?.addEventListener('click', function () {
        if (currentDetailPayload) {
            populateAndOpenEdit(currentDetailPayload);
        }
    });

    // 4. Pop-up Konfirmasi Hapus Pengguna di Tengah
    const deleteModal = document.getElementById('deleteUserModal');
    const deleteForm = document.getElementById('deleteUserForm');
    const deleteTargetName = document.getElementById('deleteUserTargetName');
    const deleteTargetEmail = document.getElementById('deleteUserTargetEmail');
    const cancelDeleteBtn = document.getElementById('cancelDeleteUserBtn');

    if (deleteModal) {
        deleteModal.addEventListener('wheel', function (e) { e.preventDefault(); }, { passive: false });
        deleteModal.addEventListener('touchmove', function (e) { e.preventDefault(); }, { passive: false });
    }

    function openDeleteUserModal(deleteUrl, userName, userEmail) {
        if (!deleteModal || !deleteForm) return;
        closeAllUserDrawers();
        deleteForm.action = deleteUrl || '';
        if (deleteTargetName) deleteTargetName.textContent = userName || 'Pengguna';
        if (deleteTargetEmail) deleteTargetEmail.textContent = userEmail || '-';
        lockUserPageScroll();
        deleteModal.classList.add('is-open');
    }

    function closeDeleteUserModal() {
        if (!deleteModal) return;
        deleteModal.classList.remove('is-open');
        unlockUserPageScroll();
    }

    document.querySelectorAll('.js-open-delete-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            openDeleteUserModal(
                btn.dataset.deleteUrl,
                btn.dataset.userName,
                btn.dataset.userEmail
            );
        });
    });

    cancelDeleteBtn?.addEventListener('click', closeDeleteUserModal);
    deleteModal?.addEventListener('click', function (e) {
        if (e.target === deleteModal) {
            closeDeleteUserModal();
        }
    });

    // Tutup popup drawer
    document.querySelectorAll('.js-close-user-drawer').forEach(function (btn) {
        btn.addEventListener('click', closeAllUserDrawers);
    });
    overlay?.addEventListener('click', closeAllUserDrawers);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (deleteModal?.classList.contains('is-open')) {
                closeDeleteUserModal();
                return;
            }
            if (overlay?.classList.contains('is-open')) {
                closeAllUserDrawers();
            }
        }
    });

    if (addPanel?.dataset.hasErrors === '1') {
        openSpecificDrawer(addPanel, '#newUserName');
    } else if (editPanel?.dataset.hasErrors === '1') {
        openSpecificDrawer(editPanel, '#editUserName');
    }

    /* TOGGLE SHOW / HIDE PASSWORD */
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            btn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
            btn.innerHTML = isPassword
                ? '<i data-lucide="eye-off"></i>'
                : '<i data-lucide="eye"></i>';

            if (window.lucide) {
                lucide.createIcons();
            }
        });
    });

    /* SEARCH & TAB FILTER TIAP ROLE DENGAN SLIDING INDICATOR SMOOTH */
    const filterForm = document.getElementById('userFilterForm');
    const searchInput = document.getElementById('userSearchInput');
    const clearSearchBtn = document.getElementById('clearUserSearch');
    const resetFilterBtn = document.getElementById('resetUserFilter');
    const roleTabsContainer = document.getElementById('userRoleTabs');
    const tabIndicator = document.getElementById('userTabIndicator');
    const roleTabs = document.querySelectorAll('[data-role-tab]');
    const perPageSelect = document.getElementById('userPerPageSelect');
    const userRows = Array.from(document.querySelectorAll('.user-data-row'));
    const emptyFilterRow = document.getElementById('userFilterEmptyRow');

    const countAllEl = document.getElementById('roleCountAll');
    const countMahasiswaEl = document.getElementById('roleCountMahasiswa');
    const countPegawaiEl = document.getElementById('roleCountPegawai');
    const countAdminEl = document.getElementById('roleCountAdmin');

    const urlParams = new URLSearchParams(window.location.search);
    const serverInitialRole = roleTabsContainer ? (roleTabsContainer.dataset.activeRole || '') : '';
    let activeRole = (urlParams.get('role') || serverInitialRole).toLowerCase();

    if (urlParams.get('q') && searchInput && !searchInput.value) {
        searchInput.value = urlParams.get('q');
    }

    function animateUserTableBody() {
        const tbody = document.getElementById('usersTableBody');
        if (!tbody) return;
        tbody.classList.remove('is-switching');
        void tbody.offsetWidth;
        tbody.classList.add('is-switching');
    }

    function moveUserTabIndicator(activeBtn, immediate = false) {
        if (!roleTabsContainer || !tabIndicator || !activeBtn) return;
        roleTabsContainer.classList.add('has-indicator');

        if (immediate) {
            tabIndicator.style.transition = 'none';
        }

        const left = activeBtn.offsetLeft;
        const width = activeBtn.offsetWidth;
        tabIndicator.style.width = width + 'px';
        tabIndicator.style.transform = 'translateX(' + left + 'px)';
        tabIndicator.style.opacity = '1';

        if (immediate) {
            void tabIndicator.offsetWidth;
            tabIndicator.style.transition = '';
        }
    }

    function syncActiveRoleTabUI(roleVal, immediate = false) {
        if (!roleTabsContainer) return;
        roleTabsContainer.dataset.activeRole = roleVal;
        let activeBtn = null;

        roleTabs.forEach(function (tab) {
            const tabRole = (tab.dataset.roleTab || '').toLowerCase();
            const isMatch = tabRole === roleVal;
            tab.classList.toggle('active', isMatch);
            if (isMatch) activeBtn = tab;
        });

        if (activeBtn) {
            moveUserTabIndicator(activeBtn, immediate);
            activeBtn.scrollIntoView({ behavior: immediate ? 'auto' : 'smooth', block: 'nearest', inline: 'nearest' });
        }
    }

    function syncUrlParams(query, role, perPage) {
        const nextUrl = new URL(window.location.href);
        if (query) {
            nextUrl.searchParams.set('q', query);
        } else {
            nextUrl.searchParams.delete('q');
        }

        if (role) {
            nextUrl.searchParams.set('role', role);
        } else {
            nextUrl.searchParams.delete('role');
        }

        if (perPage && perPage !== 10) {
            nextUrl.searchParams.set('per_page', String(perPage));
        } else {
            nextUrl.searchParams.delete('per_page');
        }

        window.history.replaceState({}, '', nextUrl.toString());
    }

    let usersPerPage = parseInt(perPageSelect?.value || urlParams.get('per_page') || '10', 10) || 10;
    let userCurrentPage = 1;
    const paginationInfo = document.getElementById('userPaginationInfo');
    const paginationNav = document.getElementById('userPaginationNav');

    function renderUserPagination(filteredRows) {
        const total = filteredRows.length;
        const pages = Math.max(1, Math.ceil(total / usersPerPage));
        userCurrentPage = Math.min(userCurrentPage, pages);
        const first = total ? (userCurrentPage - 1) * usersPerPage + 1 : 0;
        const last = Math.min(userCurrentPage * usersPerPage, total);
        if (paginationInfo) paginationInfo.textContent = total ? `Menampilkan ${first}–${last} dari ${total} data` : 'Menampilkan 0 data';
        if (paginationNav) {
            paginationNav.innerHTML = '';
            const addButton = (label, page, disabled, active = false) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'up-page-btn' + (active ? ' is-active' : '') + (disabled ? ' is-disabled' : '');
                btn.textContent = label;
                btn.disabled = disabled;
                if (!disabled) {
                    btn.addEventListener('click', () => {
                        userCurrentPage = page;
                        applyUserFilter({ animate: true });
                    });
                }
                paginationNav.appendChild(btn);
            };
            addButton('‹', userCurrentPage - 1, userCurrentPage <= 1);
            for (let p = 1; p <= pages; p++) addButton(String(p), p, false, p === userCurrentPage);
            addButton('›', userCurrentPage + 1, userCurrentPage >= pages);
        }
        filteredRows.forEach((row, index) => {
            row.style.display = (index >= (userCurrentPage - 1) * usersPerPage && index < userCurrentPage * usersPerPage) ? '' : 'none';
        });
    }

    function applyUserFilter(options = {}) {
        const query = (searchInput?.value || '').trim().toLowerCase();

        if (clearSearchBtn) {
            clearSearchBtn.classList.toggle('show', query.length > 0);
        }

        syncActiveRoleTabUI(activeRole, Boolean(options.immediateTab));

        const filterKey = query + '|' + activeRole;
        if (window.__sipaduUserFilterKey !== filterKey) {
            userCurrentPage = 1;
            window.__sipaduUserFilterKey = filterKey;
        }

        let matchedAll = 0;
        let matchedMahasiswa = 0;
        let matchedPegawai = 0;
        let matchedAdmin = 0;
        let visibleCount = 0;

        userRows.forEach(function (row) {
            const rowRole = (row.dataset.role || '').toLowerCase();
            const rowText = (row.dataset.search || '').toLowerCase();
            const matchesSearch = query === '' || rowText.includes(query);

            if (matchesSearch) {
                matchedAll++;
                if (rowRole === 'mahasiswa') matchedMahasiswa++;
                if (rowRole === 'pegawai') matchedPegawai++;
                if (rowRole === 'admin') matchedAdmin++;
            }

            const matchesRole = activeRole === '' || rowRole === activeRole;
            const isVisible = matchesSearch && matchesRole;

            row.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        if (countAllEl) countAllEl.textContent = matchedAll;
        if (countMahasiswaEl) countMahasiswaEl.textContent = matchedMahasiswa;
        if (countPegawaiEl) countPegawaiEl.textContent = matchedPegawai;
        if (countAdminEl) countAdminEl.textContent = matchedAdmin;

        if (emptyFilterRow) {
            emptyFilterRow.style.display = (userRows.length > 0 && visibleCount === 0) ? '' : 'none';
        }

        renderUserPagination(userRows.filter(row => {
            const rowRole = (row.dataset.role || '').toLowerCase();
            const rowText = (row.dataset.search || '').toLowerCase();
            return (query === '' || rowText.includes(query)) && (activeRole === '' || rowRole === activeRole);
        }));

        if (options.animate) {
            animateUserTableBody();
        }

        syncUrlParams(query, activeRole, usersPerPage);
    }

    perPageSelect?.addEventListener('change', function () {
        usersPerPage = parseInt(this.value, 10) || 10;
        userCurrentPage = 1;
        applyUserFilter({ animate: true });
    });

    searchInput?.addEventListener('input', function () {
        applyUserFilter();
    });

    filterForm?.addEventListener('submit', function (e) {
        e.preventDefault();
        applyUserFilter();
    });

    clearSearchBtn?.addEventListener('click', function () {
        if (!searchInput) return;
        searchInput.value = '';
        applyUserFilter({ animate: true });
        searchInput.focus();
    });

    resetFilterBtn?.addEventListener('click', function (event) {
        event.preventDefault();
        if (searchInput) searchInput.value = '';
        activeRole = '';
        userCurrentPage = 1;
        applyUserFilter({ animate: true });
    });

    roleTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const nextRole = (tab.dataset.roleTab || '').toLowerCase();
            if (nextRole === activeRole) return;
            activeRole = nextRole;
            applyUserFilter({ animate: true });
        });
    });

    window.addEventListener('resize', function () {
        const currentTab = roleTabsContainer?.querySelector('.up-tab.active');
        if (currentTab) moveUserTabIndicator(currentTab, true);
    });

    requestAnimationFrame(function () {
        applyUserFilter({ immediateTab: true });
    });

    if (window.lucide) {
        lucide.createIcons();
    }
});
</script>
@endsection
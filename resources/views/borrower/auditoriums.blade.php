@extends('layouts.panel')

@section('panel')
@php
$user = auth()->user();
$role = strtolower((string) data_get($user, 'role', 'mahasiswa'));
$isEmployee = $role === 'pegawai';
$profileRoutePrefix = $isEmployee ? 'pegawai' : 'borrower';

$profileName = trim((string) data_get($user, 'name', ''));
$profileIdNumber = trim((string) data_get($user, 'nim_nip', ''));
$profileEmail = trim((string) data_get($user, 'email', ''));
$profilePhone = trim((string) (
data_get($user, 'phone')
?: data_get($user, 'phone_number')
?: data_get($user, 'no_telepon')
?: data_get($user, 'no_hp', '')
));
$profileAffiliation = trim((string) ($isEmployee
? data_get($user, 'employee_unit', '')
: data_get($user, 'faculty', '')
));
$profileRoleDetail = trim((string) ($isEmployee
? data_get($user, 'position', '')
: data_get($user, 'study_program', '')
));

$missingProfileFields = [];
if ($profileName === '') $missingProfileFields[] = 'Nama Lengkap';
if ($profileIdNumber === '') $missingProfileFields[] = $isEmployee ? 'NIP' : 'NIM';
if ($profileEmail === '') $missingProfileFields[] = 'Email';
if ($profilePhone === '') $missingProfileFields[] = 'Nomor Telepon';
if ($profileAffiliation === '') $missingProfileFields[] = $isEmployee ? 'Unit / Biro' : 'Fakultas';
if ($profileRoleDetail === '') $missingProfileFields[] = $isEmployee ? 'Jabatan' : 'Program Studi';

$isProfileComplete = count($missingProfileFields) === 0;
$profileEditUrl = route($profileRoutePrefix . '.profile');
@endphp

<style>
    .aud-page {
        --ap-ink: #163626;
        --ap-muted: #4c6456;
        --ap-subtle: #64786c;
        --ap-line: #e2ebe5;
        --ap-green: #237c4d;
        --ap-green-hover: #1b663f;
        --ap-ease: cubic-bezier(.22, 1, .36, 1);
        --ap-glass-bg: linear-gradient(145deg, rgba(255, 255, 255, .72) 0%, rgba(255, 255, 255, .45) 100%);
        --ap-glass-border: 1px solid rgba(255, 255, 255, .58);
        --ap-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
        color: var(--ap-ink);
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow-x: hidden;
        box-sizing: border-box;
        font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
    }

    .aud-page,
    .aud-page *,
    .aud-page *::before,
    .aud-page *::after,
    .profile-guard-backdrop,
    .profile-guard-backdrop *,
    .profile-guard-backdrop *::before,
    .profile-guard-backdrop *::after {
        font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
        box-sizing: border-box;
    }

    /* PAGE HEADER */
    .aud-page .ap-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 18px;
        flex-wrap: wrap;
        margin: 0 0 20px;
    }

    .aud-page .ap-heading>div {
        min-width: 0;
    }

    .aud-page .ap-heading h1 {
        font-size: 25px;
        font-weight: 800;
        letter-spacing: -.03em;
        margin: 0;
        color: var(--ap-ink);
        line-height: 1.25;
    }

    .aud-page .ap-heading p {
        margin: 6px 0 0;
        color: var(--ap-muted);
        font-size: 13px;
        line-height: 1.55;
    }

    /* FILTER BAR */
    .aud-page .ap-toolbar {
        position: relative;
        z-index: 5;
        background: var(--ap-glass-bg);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        border: var(--ap-glass-border);
        box-shadow: var(--ap-glass-shadow);
        border-radius: 16px;
        padding: 14px 16px;
        margin-bottom: 20px;
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: nowrap;
        width: 100%;
        min-width: 0;
    }

    .aud-page .ap-search {
        position: relative;
        flex: 1.5 1 0;
        width: auto;
        min-width: 180px;
    }

    .aud-page .ap-search input {
        width: 100%;
        height: 40px;
        padding: 0 14px 0 38px;
        border: 1px solid rgba(22, 54, 38, .12);
        border-radius: 12px;
        background: rgba(255, 255, 255, .82);
        color: var(--ap-ink);
        font-size: 12.5px;
        font-weight: 500;
        outline: none;
        box-shadow: none !important;
        transition: border-color .2s ease, background .2s ease;
    }

    .aud-page .ap-search input:focus {
        background: #ffffff;
        border-color: var(--ap-green);
        box-shadow: none !important;
        outline: none;
    }

    .aud-page .ap-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--ap-subtle);
        display: inline-flex;
        pointer-events: none;
    }

    .aud-page .ap-search-icon svg {
        width: 16px;
        height: 16px;
    }

    /* TOMBOL RESET PUTIH DENGAN TULISAN & IKON HIJAU */
    .aud-page .ap-reset-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 40px;
        padding: 0 16px;
        border: 1px solid rgba(22, 54, 38, .12);
        border-radius: 12px;
        background: rgba(255, 255, 255, .86);
        color: var(--ap-green);
        font-size: 12.5px;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        box-shadow: none !important;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        transition: background .2s ease, transform .15s ease, border-color .2s ease, color .2s ease;
    }

    .aud-page .ap-reset-btn:hover,
    .aud-page .ap-reset-btn:focus-visible {
        background: #ffffff;
        border-color: var(--ap-green);
        color: var(--ap-green-hover);
        box-shadow: none !important;
        outline: none;
        transform: translateY(-1px);
    }

    .aud-page .ap-reset-btn:active {
        transform: translateY(0);
    }

    .aud-page .ap-reset-btn svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
        color: currentColor;
    }

    /* CUSTOM GLASS SELECT DROPDOWN */
    .aud-page .glass-select {
        position: relative;
        z-index: 6;
        min-width: 0;
    }

    .aud-page .glass-select.is-open {
        z-index: 10;
    }

    .aud-page .glass-select--filter {
        flex: 1 1 0;
        min-width: 195px;
    }

    .aud-page .glass-select--status {
        flex: 1 1 0;
        min-width: 155px;
    }

    .aud-page .glass-select-trigger {
        width: 100%;
        min-width: 0;
        height: 40px;
        padding: 0 36px 0 13px;
        border-radius: 12px;
        border: 1px solid rgba(22, 54, 38, .12);
        background-color: rgba(255, 255, 255, .86);
        color: #172b20;
        font-size: 12.5px;
        font-weight: 600;
        text-align: left;
        box-shadow: none !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        cursor: pointer;
        outline: none;
        transition: border-color .22s var(--ap-ease), background-color .22s var(--ap-ease), color .22s var(--ap-ease);
    }

    .aud-page .glass-select-trigger.is-placeholder {
        color: #64786c;
        font-weight: 500;
    }

    .aud-page .glass-select-trigger:hover {
        border-color: var(--ap-green);
        background-color: #ffffff;
        box-shadow: none !important;
    }

    .aud-page .glass-select.is-open .glass-select-trigger,
    .aud-page .glass-select-trigger:focus-visible {
        background-color: #ffffff;
        border-color: var(--ap-green);
        box-shadow: none !important;
    }

    .aud-page .glass-select-value {
        display: block;
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .aud-page .glass-select-chevron {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        width: 15px;
        height: 15px;
        color: #68736c;
        pointer-events: none;
        transition: transform .25s var(--ap-ease), color .22s var(--ap-ease);
    }

    .aud-page .glass-select.is-open .glass-select-chevron {
        transform: translateY(-50%) rotate(180deg);
        color: var(--ap-green);
    }

    .aud-page .glass-select-menu {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        z-index: 15;
        max-height: 248px;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 6px;
        border-radius: 12px;
        background-color: #ffffff;
        border: 1px solid #d6e0da;
        box-shadow: 0 12px 28px rgba(15, 23, 42, .12);
        scrollbar-width: thin;
        scrollbar-color: var(--ap-green) rgba(35, 124, 77, .10);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(-6px) scale(.99);
        transition: opacity .22s var(--ap-ease), transform .22s var(--ap-ease), visibility .22s var(--ap-ease);
    }

    .aud-page .glass-select-menu::-webkit-scrollbar {
        width: 7px;
    }

    .aud-page .glass-select-menu::-webkit-scrollbar-track {
        background-color: rgba(35, 124, 77, .10);
        border-radius: 999px;
    }

    .aud-page .glass-select-menu::-webkit-scrollbar-thumb {
        background-color: var(--ap-green);
        border-radius: 999px;
    }

    .aud-page .glass-select.is-open .glass-select-menu {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translateY(0) scale(1);
    }

    .aud-page .glass-select-menu.has-search {
        padding-top: 0;
        max-height: 280px;
    }

    .aud-page .glass-select-search-wrap {
        position: sticky;
        top: 0;
        z-index: 3;
        background-color: #ffffff;
        padding: 7px 2px 6px;
        margin-bottom: 4px;
        border-bottom: 1px solid #e7eee9;
    }

    .aud-page .glass-select-search-box {
        position: relative;
        display: flex;
        align-items: center;
    }

    .aud-page .glass-select-search-icon {
        position: absolute;
        left: 10px;
        width: 14px;
        height: 14px;
        color: #68736c;
        pointer-events: none;
    }

    .aud-page input.glass-select-search-input {
        width: 100%;
        height: 34px;
        padding: 0 10px 0 30px;
        border-radius: 8px;
        border: 1px solid #d6e0da;
        background-color: #f7faf8;
        font-size: 12px;
        color: var(--ap-ink);
        box-shadow: none !important;
        outline: none;
    }

    .aud-page input.glass-select-search-input:focus {
        background-color: #ffffff;
        border-color: var(--ap-green);
        box-shadow: none !important;
    }

    .aud-page .glass-select-empty {
        padding: 12px 10px;
        text-align: center;
        font-size: 12px;
        font-weight: 600;
        color: var(--ap-subtle);
    }

    .aud-page .glass-select-option {
        width: 100%;
        padding: 8px 10px;
        border: 0;
        border-radius: 8px;
        background-color: transparent;
        color: var(--ap-ink);
        font-size: 12.5px;
        font-weight: 500;
        text-align: left;
        box-shadow: none !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        cursor: pointer;
        transition: background-color .18s var(--ap-ease), color .18s var(--ap-ease);
    }

    .aud-page .glass-select-option span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .aud-page .glass-select-option:hover,
    .aud-page .glass-select-option:focus-visible {
        background-color: #eaf4ef;
        color: var(--ap-green);
        box-shadow: none !important;
        outline: none;
    }

    .aud-page .glass-select-option.is-selected {
        background-color: rgba(35, 124, 77, .14);
        color: var(--ap-green);
        font-weight: 700;
    }

    .aud-page .glass-select-option svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
        color: var(--ap-green);
    }

    /* GRID KARTU AUDITORIUM */
    .aud-page .ap-grid {
        position: relative;
        z-index: 1;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        width: 100%;
        min-width: 0;
    }

    .aud-page .ap-card {
        position: relative;
        z-index: 1;
        min-width: 0;
        background: #ffffff;
        border: 1px solid rgba(22, 54, 38, .09);
        border-radius: 20px;
        padding: 16px;
        box-shadow: 0 6px 24px rgba(22, 54, 38, .05);
        display: flex;
        flex-direction: column;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }

    .aud-page .ap-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 32px rgba(22, 54, 38, .09);
        border-color: rgba(35, 124, 77, .24);
    }

    /* HEADER DROPDOWN KARTU (AKTIF DI LAYAR KECIL / HP) */
    .aud-page .ap-mobile-toggle {
        display: none;
        width: 100%;
        padding: 0;
        border: 0;
        background: transparent;
        color: var(--ap-ink);
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        text-align: left;
        cursor: pointer;
    }

    .aud-page .ap-mobile-toggle:focus-visible {
        outline: none;
    }

    .aud-page .ap-mobile-toggle-main {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex: 1;
        min-width: 0;
    }

    .aud-page .ap-mobile-title {
        font-size: 15px;
        font-weight: 800;
        line-height: 1.35;
        color: var(--ap-ink);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .aud-page .ap-mobile-chevron {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #f0f6f2;
        color: var(--ap-ink);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform .25s var(--ap-ease), background .18s ease, color .18s ease;
    }

    .aud-page .ap-mobile-chevron svg {
        width: 16px;
        height: 16px;
    }

    .aud-page .ap-card.is-mobile-open .ap-mobile-chevron {
        transform: rotate(180deg);
        background: #e1f2e8;
        color: var(--ap-green-hover);
    }

    .aud-page .ap-mobile-collapse {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-width: 0;
    }

    .aud-page .ap-mobile-collapse-inner {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-width: 0;
    }

    /* THUMBNAIL FOTO / PLACEHOLDER GEDUNG */
    .aud-page .ap-thumb {
        position: relative;
        width: 100%;
        height: 220px;
        border-radius: 14px;
        background: #e1eee7;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2c7a52;
        margin-bottom: 16px;
    }

    .aud-page .ap-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .aud-page .ap-thumb-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        color: #2c7a52;
        text-align: center;
        padding: 12px;
    }

    .aud-page .ap-thumb-placeholder svg {
        width: 28px;
        height: 28px;
        stroke-width: 1.8;
    }

    .aud-page .ap-thumb-placeholder span {
        font-size: 11.5px;
        font-weight: 600;
        color: #3d7d5b;
    }

    /* HEADER JUDUL + BADGE AKTIF */
    .aud-page .ap-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 12px;
    }

    .aud-page .ap-card-head h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 800;
        color: var(--ap-ink);
        line-height: 1.35;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .aud-page .ap-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .aud-page .ap-badge.is-active {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid rgba(22, 163, 74, .2);
    }

    .aud-page .ap-badge.is-inactive {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid rgba(220, 38, 38, .2);
    }

    /* LIST DETAIL INFORMASI LENGKAP */
    .aud-page .ap-details {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 12.5px;
        line-height: 1.55;
        color: var(--ap-muted);
        margin-bottom: 16px;
    }

    .aud-page .ap-detail-row {
        margin: 0;
        color: var(--ap-muted);
        overflow-wrap: anywhere;
    }

    .aud-page .ap-detail-row strong {
        color: var(--ap-ink);
        font-weight: 700;
    }

    /* FOOTER TOMBOL AKSI */
    .aud-page .ap-card-footer {
        margin-top: auto;
        padding-top: 14px;
        border-top: 1px solid rgba(22, 54, 38, .08);
        display: flex;
        align-items: center;
        justify-content: flex-end;
    }

    .aud-page .ap-cta {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        min-height: 42px;
        padding: 8px 14px;
        border-radius: 12px;
        background: var(--ap-green);
        color: #ffffff !important;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none !important;
        text-align: center;
        border: 0;
        cursor: pointer;
        transition: background .18s ease, transform .18s ease;
    }

    .aud-page .ap-cta:hover {
        background: var(--ap-green-hover);
        transform: translateY(-1px);
    }

    .aud-page .ap-cta.is-disabled {
        background: #e2e8f0;
        color: #64748b !important;
        cursor: default;
        pointer-events: auto;
    }

    .aud-page .ap-cta.is-disabled:hover {
        background: #e2e8f0;
        transform: none;
    }

    .aud-page .ap-cta svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    /* POP-UP PERINGATAN PROFIL BELUM LENGKAP */
    .profile-guard-backdrop {
        position: fixed;
        inset: 0;
        z-index: 999999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        background-color: rgba(12, 28, 19, 0.36);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        touch-action: none;
        overscroll-behavior: none;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity .26s ease, visibility .26s ease;
    }

    .profile-guard-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .profile-guard-modal {
        position: relative;
        z-index: 1000000;
        width: min(460px, 100%);
        max-height: calc(100dvh - 36px);
        overflow-y: auto;
        overscroll-behavior: contain;
        scrollbar-width: none;
        -ms-overflow-style: none;
        background-color: #ffffff;
        border: 1px solid #e2ebe5;
        border-radius: 20px;
        padding: 24px;
        box-shadow: 0 20px 48px rgba(12, 32, 21, 0.22);
        transform: translateY(10px) scale(0.98);
        transition: transform .26s cubic-bezier(.22, 1, .36, 1);
        color: #163626;
    }

    .profile-guard-modal::-webkit-scrollbar {
        width: 0;
        height: 0;
        display: none;
    }

    .profile-guard-backdrop.is-open .profile-guard-modal {
        transform: translateY(0) scale(1);
    }

    .profile-guard-head {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 12px;
        margin-bottom: 12px;
    }

    .profile-guard-icon-wrap {
        width: 42px;
        height: 42px;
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
        margin: 0 0 14px;
        font-size: 13px;
        line-height: 1.55;
        color: #4c6456;
    }

    .profile-guard-list-box {
        padding: 12px 14px;
        border-radius: 12px;
        background-color: #fef9ec;
        border: 1px solid rgba(217, 119, 6, .26);
        margin-bottom: 20px;
    }

    .profile-guard-list-title {
        display: block;
        font-size: 11.5px;
        font-weight: 800;
        color: #92400e;
        margin-bottom: 8px;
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
        gap: 10px;
        flex-wrap: wrap;
    }

    .profile-guard-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0 16px;
        border-radius: 10px;
        border: 1px solid rgba(22, 54, 38, .18);
        background-color: #ffffff;
        color: #163626;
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
        min-height: 40px;
        padding: 0 18px;
        border-radius: 10px;
        border: 1px solid var(--ap-green-hover);
        background-color: var(--ap-green);
        color: #ffffff !important;
        text-decoration: none !important;
        font-size: 12.5px;
        font-weight: 700;
    }

    .profile-guard-btn-primary:hover {
        background-color: var(--ap-green-hover);
    }

    /* EMPTY STATE */
    .aud-page .ap-empty {
        grid-column: 1 / -1;
        background: var(--ap-glass-bg);
        border: var(--ap-glass-border);
        border-radius: 16px;
        padding: 46px 20px;
        text-align: center;
        color: var(--ap-muted);
        font-size: 13px;
    }

    /* RESPONSIVE TABLET & LAYAR MENENGAH (<= 1024px) */
    @media (max-width: 1024px) {
        .aud-page .ap-toolbar {
            flex-wrap: wrap;
            gap: 10px;
        }

        .aud-page .ap-search {
            flex: 1 1 100%;
            width: 100%;
            min-width: 0;
        }

        .aud-page .glass-select--filter,
        .aud-page .glass-select--status {
            flex: 1 1 calc(50% - 6px);
            min-width: 0;
            width: auto;
        }

        .aud-page .ap-reset-btn {
            flex: 0 0 auto;
        }
    }

    /* RESPONSIVE HP & LAYAR KECIL (<= 540px): TIAP KARTU MENJADI DROPDOWN */
    @media (max-width: 540px) {
        .aud-page .ap-heading {
            flex-direction: column;
            align-items: stretch;
            gap: 6px;
            margin-bottom: 14px;
        }

        .aud-page .ap-heading h1 {
            font-size: 21px;
        }

        .aud-page .ap-toolbar {
            padding: 12px;
            gap: 10px;
            margin-bottom: 16px;
            flex-direction: column;
            align-items: stretch;
            border-radius: 14px;
        }

        .aud-page .ap-search {
            flex: 1 1 auto;
            width: 100%;
            min-width: 0;
        }

        .aud-page .glass-select--filter,
        .aud-page .glass-select--status,
        .aud-page .ap-reset-btn {
            flex: 1 1 auto;
            width: 100%;
        }

        .aud-page .ap-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }

        .aud-page .ap-card {
            padding: 14px 16px;
            border-radius: 16px;
        }

        .aud-page .ap-card:hover {
            transform: none;
        }

        .aud-page .ap-mobile-toggle {
            display: flex;
        }

        .aud-page .ap-card.is-mobile-open .ap-mobile-toggle {
            padding-bottom: 12px;
            margin-bottom: 12px;
            border-bottom: 1px solid #ebf0ed;
        }

        .aud-page .ap-mobile-collapse {
            display: grid;
            grid-template-rows: 0fr;
            flex: initial;
            opacity: 0;
            transition: grid-template-rows 0.28s var(--ap-ease), opacity 0.2s ease;
        }

        .aud-page .ap-card.is-mobile-open .ap-mobile-collapse {
            grid-template-rows: 1fr;
            opacity: 1;
        }

        .aud-page .ap-mobile-collapse-inner {
            overflow: hidden;
            min-height: 0;
        }

        .aud-page .ap-card-head {
            display: none;
        }

        .aud-page .ap-thumb {
            height: 165px;
            margin-bottom: 12px;
            border-radius: 12px;
        }

        .aud-page .ap-details {
            margin-bottom: 14px;
            gap: 5px;
        }

        .aud-page .ap-card-footer {
            padding-top: 12px;
        }

        .profile-guard-modal {
            padding: 20px 18px;
            border-radius: 16px;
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
</style>

<div class="aud-page"
    id="auditoriumPageWrapper"
    data-profile-complete="{{ $isProfileComplete ? '1' : '0' }}"
    data-missing-fields="{{ json_encode($missingProfileFields, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
    data-profile-url="{{ $profileEditUrl }}">
    {{-- HEADER --}}
    <div class="ap-heading">
        <div>
            <h1>Data Auditorium</h1>
            <p>Informasi lengkap ruangan auditorium yang tersedia dan dapat dipinjam.</p>
        </div>
    </div>

    {{-- FILTER & PENCARIAN --}}
    <div class="ap-toolbar">
        <div class="ap-search">
            <span class="ap-search-icon">
                <i data-lucide="search"></i>
            </span>
            <input
                type="text"
                id="auditoriumSearchInput"
                placeholder="Cari..."
                autocomplete="off">
        </div>

        <div class="glass-select glass-select--filter" data-glass-select="auditoriumFilter">
            <input type="hidden" id="auditoriumNameFilter" value="" data-glass-input>
            <button type="button"
                class="glass-select-trigger is-placeholder"
                id="auditoriumFilterTrigger"
                data-glass-trigger
                data-placeholder="Semua Auditorium"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-label="Filter auditorium">
                <span class="glass-select-value" data-glass-label>Semua Auditorium</span>
                <i data-lucide="chevron-down" class="glass-select-chevron"></i>
            </button>
            <div class="glass-select-menu {{ $auditoriums->count() > 5 ? 'has-search' : '' }}" role="listbox" data-glass-menu>
                @if($auditoriums->count() > 5)
                <div class="glass-select-search-wrap">
                    <div class="glass-select-search-box">
                        <i data-lucide="search" class="glass-select-search-icon"></i>
                        <input type="text"
                            class="glass-select-search-input"
                            data-glass-search
                            placeholder="Cari..."
                            aria-label="Cari"
                            autocomplete="off">
                    </div>
                </div>
                @endif
                <button type="button"
                    class="glass-select-option is-selected"
                    role="option"
                    aria-selected="true"
                    data-value=""
                    data-name="Semua Auditorium"
                    data-search-text="semua auditorium">
                    <span>Semua Auditorium</span>
                    <i data-lucide="check" class="glass-check-svg"></i>
                </button>
                @foreach($auditoriums as $filterAuditorium)
                @php
                $filterCampus = trim((string) ($filterAuditorium->lokasi_kampus ?? $filterAuditorium->location ?? ''));
                @endphp
                <button type="button"
                    class="glass-select-option"
                    role="option"
                    aria-selected="false"
                    data-value="{{ $filterAuditorium->id }}"
                    data-name="{{ $filterAuditorium->name }}"
                    data-search-text="{{ strtolower($filterAuditorium->name . ' ' . $filterCampus) }}">
                    <span>{{ $filterAuditorium->name }}</span>
                </button>
                @endforeach
                @if($auditoriums->count() > 5)
                <div class="glass-select-empty" data-glass-empty style="display:none;">Auditorium tidak ditemukan.</div>
                @endif
            </div>
        </div>

        <div class="glass-select glass-select--status" data-glass-select="statusFilter">
            <input type="hidden" id="auditoriumStatusFilter" value="" data-glass-input>
            <button type="button"
                class="glass-select-trigger is-placeholder"
                id="auditoriumStatusTrigger"
                data-glass-trigger
                data-placeholder="Semua Status"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-label="Filter status">
                <span class="glass-select-value" data-glass-label>Semua Status</span>
                <i data-lucide="chevron-down" class="glass-select-chevron"></i>
            </button>
            <div class="glass-select-menu" role="listbox" data-glass-menu>
                <button type="button"
                    class="glass-select-option is-selected"
                    role="option"
                    aria-selected="true"
                    data-value=""
                    data-name="Semua Status"
                    data-search-text="semua status">
                    <span>Semua Status</span>
                    <i data-lucide="check" class="glass-check-svg"></i>
                </button>
                <button type="button"
                    class="glass-select-option"
                    role="option"
                    aria-selected="false"
                    data-value="aktif"
                    data-name="Aktif"
                    data-search-text="aktif">
                    <span>Aktif</span>
                </button>
                <button type="button"
                    class="glass-select-option"
                    role="option"
                    aria-selected="false"
                    data-value="nonaktif"
                    data-name="Nonaktif"
                    data-search-text="nonaktif non aktif">
                    <span>Nonaktif</span>
                </button>
            </div>
        </div>

        <button type="button" class="ap-reset-btn" id="resetAuditoriumFilter" title="Reset filter pencarian">
            <i data-lucide="rotate-ccw"></i>
            <span>Reset</span>
        </button>
    </div>

    {{-- DAFTAR KARTU AUDITORIUM --}}
    <div class="ap-grid" id="auditoriumGrid">
        @forelse($auditoriums as $aud)
        @php
        $toText = function ($val, $fallback = '') {
        if (is_array($val)) {
        $flat = array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $val));
        return count($flat) ? implode(', ', $flat) : $fallback;
        }
        $str = trim((string) ($val ?? ''));
        return $str !== '' ? $str : $fallback;
        };

        $isActive = isset($aud->is_active)
        ? (bool) $aud->is_active
        : (!isset($aud->status) || in_array(strtolower((string) $aud->status), ['aktif', 'active', 'tersedia', '1'], true));

        $rawPhoto = $aud->image ?? $aud->photo ?? $aud->foto ?? $aud->image_path ?? null;
        $photoPath = is_array($rawPhoto) ? ($rawPhoto[0] ?? null) : $rawPhoto;
        $photoUrl = null;
        if (!empty($photoPath) && is_string($photoPath)) {
        if (\Illuminate\Support\Str::startsWith($photoPath, ['http://', 'https://', 'data:'])) {
        $photoUrl = $photoPath;
        } else {
        $cleanPath = ltrim(preg_replace('#^(public/|storage/)#', '', str_replace('\\', '/', $photoPath)), '/');
        $photoUrl = asset('storage/' . $cleanPath);
        }
        }

        $campusLocation = $toText($aud->lokasi_kampus ?? $aud->campus_location ?? $aud->location ?? null, 'UPN Veteran Jakarta');
        $buildingLocation = $toText($aud->lokasi_gedung ?? $aud->building_location ?? $aud->building ?? null, 'Belum diisi');
        $hoursText = $toText($aud->operational_hours ?? $aud->jam_operasional ?? null, '07:00 - 17:00');
        $capacityVal = is_scalar($aud->capacity ?? $aud->kapasitas ?? null) ? ($aud->capacity ?? $aud->kapasitas) : null;
        $facilitiesText = $toText($aud->facilities ?? $aud->fasilitas ?? null, 'Informasi menyusul');
        $descText = $toText($aud->description ?? $aud->deskripsi ?? null, 'Informasi kapasitas dan fasilitas menunggu konfirmasi pengelola.');

        $searchBlob = strtolower(implode(' ', [
        $toText($aud->name ?? ''),
        $campusLocation,
        $buildingLocation,
        $facilitiesText,
        $descText,
        $capacityVal ? $capacityVal . ' orang' : '',
        ]));
        @endphp

        <article
            class="ap-card auditorium-card-item"
            id="userAuditoriumCard-{{ $aud->id }}"
            data-auditorium-id="{{ $aud->id }}"
            data-status="{{ $isActive ? 'aktif' : 'nonaktif' }}"
            data-search="{{ $searchBlob }}">
            <button type="button"
                class="ap-mobile-toggle"
                aria-expanded="false"
                aria-controls="userAudCollapse-{{ $aud->id }}"
                onclick="toggleMobileUserAudCard(this)">
                <span class="ap-mobile-toggle-main">
                    <span class="ap-mobile-title">{{ $aud->name }}</span>
                    <span class="ap-badge {{ $isActive ? 'is-active' : 'is-inactive' }}">
                        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </span>
                <span class="ap-mobile-chevron" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </span>
            </button>

            <div class="ap-mobile-collapse" id="userAudCollapse-{{ $aud->id }}">
                <div class="ap-mobile-collapse-inner">
                    <div class="ap-thumb">
                        @if($photoUrl)
                        <img
                            src="{{ $photoUrl }}"
                            alt="Foto {{ $aud->name }}"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="ap-thumb-placeholder" style="display: none;">
                            <i data-lucide="building-2"></i>
                            <span>Foto auditorium belum tersedia</span>
                        </div>
                        @else
                        <div class="ap-thumb-placeholder">
                            <i data-lucide="building-2"></i>
                            <span>Foto auditorium belum tersedia</span>
                        </div>
                        @endif
                    </div>

                    <div class="ap-card-head">
                        <h3>{{ $aud->name }}</h3>
                        <span class="ap-badge {{ $isActive ? 'is-active' : 'is-inactive' }}">
                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="ap-details">
                        <p class="ap-detail-row">
                            <strong>Lokasi Kampus:</strong> {{ $campusLocation ?: 'Belum diisi' }}
                        </p>
                        <p class="ap-detail-row">
                            <strong>Lokasi Gedung:</strong> {{ $buildingLocation ?: 'Belum diisi' }}
                        </p>
                        <p class="ap-detail-row">
                            <strong>Jam Operasional:</strong> {{ $hoursText ?: '07:00 - 17:00' }}
                        </p>
                        <p class="ap-detail-row">
                            <strong>Kapasitas:</strong> {{ $capacityVal ? $capacityVal . ' orang' : 'Belum diisi' }}
                        </p>
                        <p class="ap-detail-row">
                            <strong>Fasilitas:</strong> {{ $facilitiesText ?: 'Informasi menyusul' }}
                        </p>
                        <p class="ap-detail-row">
                            <strong>Deskripsi:</strong> {{ $descText ?: 'Informasi kapasitas dan fasilitas menunggu konfirmasi pengelola.' }}
                        </p>
                    </div>

                    <div class="ap-card-footer">
                        @if($isActive)
                        @if($isProfileComplete)
                        <a href="{{ route('borrower.booking.create', ['auditorium_id' => $aud->id]) }}"
                            class="ap-cta"
                            onclick="event.stopPropagation()">
                            <i data-lucide="calendar-plus"></i>
                            <span>Ajukan Peminjaman</span>
                        </a>
                        @else
                        <button type="button"
                            class="ap-cta"
                            data-booking-url="{{ route('borrower.booking.create', ['auditorium_id' => $aud->id]) }}"
                            onclick="event.stopPropagation(); handleProfileGuardedBooking(event, this.dataset.bookingUrl)">
                            <i data-lucide="calendar-plus"></i>
                            <span>Ajukan Peminjaman</span>
                        </button>
                        @endif
                        @else
                        <span class="ap-cta is-disabled" onclick="event.stopPropagation()">
                            Tidak Tersedia untuk Dipinjam
                        </span>
                        @endif
                    </div>
                </div>
            </div>
        </article>
        @empty
        <div class="ap-empty">
            <strong>Belum ada data auditorium</strong>
            <div style="margin-top: 4px;">Data ruangan auditorium akan tampil di sini setelah ditambahkan oleh admin.</div>
        </div>
        @endforelse

        <div class="ap-empty" id="auditoriumEmptySearch" style="display: none;">
            <strong>Auditorium tidak ditemukan</strong>
            <div style="margin-top: 4px;">Coba gunakan kata kunci pencarian atau filter status lainnya.</div>
        </div>
    </div>
</div>

{{-- POP-UP PERINGATAN PROFIL BELUM LENGKAP --}}
<div class="profile-guard-backdrop"
    id="profileGuardModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="profileGuardTitle"
    onclick="if(event.target===this)closeProfileGuardModal()">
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

<script>
    function toggleMobileUserAudCard(btn) {
        if (window.innerWidth > 540) return;
        const card = btn.closest('.auditorium-card-item');
        if (!card) return;

        const willOpen = !card.classList.contains('is-mobile-open');
        document.querySelectorAll('.auditorium-card-item.is-mobile-open').forEach(function(otherCard) {
            if (otherCard !== card) {
                otherCard.classList.remove('is-mobile-open');
                const otherBtn = otherCard.querySelector('.ap-mobile-toggle');
                if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
            }
        });

        card.classList.toggle('is-mobile-open', willOpen);
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    }

    let audGuardScrollLocked = false;
    let audGuardScrollX = 0;
    let audGuardScrollY = 0;
    let audGuardScrollTargets = [];
    let audGuardPrevHtmlOverflow = '';
    let audGuardPrevBodyOverflow = '';
    let audGuardPrevBodyPaddingRight = '';
    let audGuardCompensatedBars = [];

    function getAudGuardScrollTargets() {
        const targets = [];
        const wrapper = document.getElementById('auditoriumPageWrapper');
        let el = wrapper ? wrapper.parentElement : null;
        while (el && el !== document.documentElement) {
            const style = window.getComputedStyle(el);
            if (/(auto|scroll)/.test(style.overflowY) || /(auto|scroll)/.test(style.overflow)) {
                const sbWidth = Math.max(0, el.offsetWidth - el.clientWidth);
                targets.push({
                    el,
                    top: el.scrollTop,
                    left: el.scrollLeft,
                    prevOverflowY: el.style.overflowY,
                    prevOverflow: el.style.overflow,
                    prevPaddingRight: el.style.paddingRight,
                    sbWidth
                });
            }
            el = el.parentElement;
        }
        return targets;
    }

    function getAudGuardFixedBars() {
        const bars = [];
        document.querySelectorAll('header, nav, .topbar, .navbar, .panel-topbar, .app-topbar, [data-topbar]').forEach(el => {
            if (el.closest('#profileGuardModal')) return;
            const style = window.getComputedStyle(el);
            if (style.position === 'fixed' || style.position === 'sticky') {
                bars.push({
                    el,
                    prevPaddingRight: el.style.paddingRight,
                    computedPaddingRight: parseFloat(style.paddingRight) || 0
                });
            }
        });
        return bars;
    }

    function preventAudGuardWheel(e) {
        if (!audGuardScrollLocked) return;
        const modalBox = e.target instanceof Element ? e.target.closest('.profile-guard-modal') : null;
        if (!modalBox) {
            e.preventDefault();
            return;
        }
        const atTop = modalBox.scrollTop <= 0 && e.deltaY < 0;
        const atBottom = (modalBox.scrollTop + modalBox.clientHeight >= modalBox.scrollHeight - 1) && e.deltaY > 0;
        if (atTop || atBottom || modalBox.scrollHeight <= modalBox.clientHeight) {
            e.preventDefault();
        }
    }

    function preventAudGuardTouchMove(e) {
        if (!audGuardScrollLocked) return;
        const modalBox = e.target instanceof Element ? e.target.closest('.profile-guard-modal') : null;
        if (!modalBox || modalBox.scrollHeight <= modalBox.clientHeight) {
            e.preventDefault();
        }
    }

    function preventAudGuardScroll() {
        if (!audGuardScrollLocked) return;
        if (window.scrollX !== audGuardScrollX || window.scrollY !== audGuardScrollY) {
            window.scrollTo({
                left: audGuardScrollX,
                top: audGuardScrollY,
                behavior: 'instant'
            });
        }
        audGuardScrollTargets.forEach(item => {
            if (item.el.scrollTop !== item.top) item.el.scrollTop = item.top;
            if (item.el.scrollLeft !== item.left) item.el.scrollLeft = item.left;
        });
    }

    function preventAudGuardKeydown(e) {
        if (!audGuardScrollLocked) return;
        const keys = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
        if (!keys.includes(e.key)) return;
        if (e.target instanceof Element && e.target.closest('.profile-guard-modal')) return;
        e.preventDefault();
    }

    function lockAudGuardScroll() {
        if (audGuardScrollLocked) return;
        audGuardScrollLocked = true;
        audGuardScrollX = window.scrollX;
        audGuardScrollY = window.scrollY;

        const winSbWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
        const bodyComputedPR = parseFloat(window.getComputedStyle(document.body).paddingRight) || 0;

        audGuardPrevHtmlOverflow = document.documentElement.style.overflow;
        audGuardPrevBodyOverflow = document.body.style.overflow;
        audGuardPrevBodyPaddingRight = document.body.style.paddingRight;

        audGuardScrollTargets = getAudGuardScrollTargets();
        audGuardCompensatedBars = getAudGuardFixedBars();

        if (winSbWidth > 0) {
            document.body.style.paddingRight = (bodyComputedPR + winSbWidth) + 'px';
            audGuardCompensatedBars.forEach(bar => {
                bar.el.style.paddingRight = (bar.computedPaddingRight + winSbWidth) + 'px';
            });
        }

        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';

        audGuardScrollTargets.forEach(item => {
            const computedPR = parseFloat(window.getComputedStyle(item.el).paddingRight) || 0;
            if (item.sbWidth > 0) {
                item.el.style.paddingRight = (computedPR + item.sbWidth) + 'px';
            }
            item.el.scrollTop = item.top;
            item.el.scrollLeft = item.left;
            item.el.style.overflowY = 'hidden';
            item.el.addEventListener('scroll', preventAudGuardScroll, {
                passive: true
            });
        });

        document.addEventListener('wheel', preventAudGuardWheel, {
            passive: false,
            capture: true
        });
        document.addEventListener('touchmove', preventAudGuardTouchMove, {
            passive: false,
            capture: true
        });
        window.addEventListener('scroll', preventAudGuardScroll, {
            passive: true
        });
        document.addEventListener('keydown', preventAudGuardKeydown, {
            passive: false
        });
    }

    function unlockAudGuardScroll() {
        if (!audGuardScrollLocked) return;
        audGuardScrollLocked = false;

        document.documentElement.style.overflow = audGuardPrevHtmlOverflow;
        document.body.style.overflow = audGuardPrevBodyOverflow;
        document.body.style.paddingRight = audGuardPrevBodyPaddingRight;

        audGuardCompensatedBars.forEach(bar => {
            bar.el.style.paddingRight = bar.prevPaddingRight;
        });
        audGuardCompensatedBars = [];

        document.removeEventListener('wheel', preventAudGuardWheel, {
            capture: true
        });
        document.removeEventListener('touchmove', preventAudGuardTouchMove, {
            capture: true
        });
        window.removeEventListener('scroll', preventAudGuardScroll);
        document.removeEventListener('keydown', preventAudGuardKeydown);

        audGuardScrollTargets.forEach(item => {
            item.el.removeEventListener('scroll', preventAudGuardScroll);
            item.el.style.overflowY = item.prevOverflowY;
            item.el.style.paddingRight = item.prevPaddingRight;
            item.el.scrollTop = item.top;
            item.el.scrollLeft = item.left;
        });
        audGuardScrollTargets = [];
    }

    function openProfileGuardModal() {
        const wrapper = document.getElementById('auditoriumPageWrapper');
        const modal = document.getElementById('profileGuardModal');
        const chipsEl = document.getElementById('profileGuardChips');
        const goBtn = document.getElementById('profileGuardGoBtn');
        if (!modal) return;

        if (modal.parentElement !== document.body) document.body.appendChild(modal);

        let fields = ['Data Profil'];
        try {
            const parsed = JSON.parse(wrapper?.dataset.missingFields || '[]');
            if (Array.isArray(parsed) && parsed.length) fields = parsed;
        } catch (e) {}

        if (chipsEl) {
            chipsEl.innerHTML = '';
            fields.forEach(item => {
                const chip = document.createElement('span');
                chip.className = 'profile-guard-chip';
                chip.textContent = item;
                chipsEl.appendChild(chip);
            });
        }
        if (goBtn && wrapper?.dataset.profileUrl) goBtn.href = wrapper.dataset.profileUrl;
        if (window.lucide) window.lucide.createIcons();
        const modalBox = modal.querySelector('.profile-guard-modal');
        if (modalBox) modalBox.scrollTop = 0;
        lockAudGuardScroll();
        modal.classList.add('is-open');
    }

    function closeProfileGuardModal() {
        document.getElementById('profileGuardModal')?.classList.remove('is-open');
        unlockAudGuardScroll();
    }

    function handleProfileGuardedBooking(event, targetUrl) {
        const wrapper = document.getElementById('auditoriumPageWrapper');
        if (wrapper?.dataset.profileComplete !== '1') {
            event?.preventDefault();
            openProfileGuardModal();
            return false;
        }
        if (targetUrl) window.location.href = targetUrl;
        return true;
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (window.lucide) {
            window.lucide.createIcons();
        }

        const guardModal = document.getElementById('profileGuardModal');
        if (guardModal && guardModal.parentElement !== document.body) {
            document.body.appendChild(guardModal);
        }

        const searchInput = document.getElementById('auditoriumSearchInput');
        const resetFilterBtn = document.getElementById('resetAuditoriumFilter');
        const cards = Array.from(document.querySelectorAll('.auditorium-card-item'));
        const emptyNotice = document.getElementById('auditoriumEmptySearch');

        function filterAuditoriums() {
            const q = (searchInput?.value || '').trim().toLowerCase();
            const selectedAuditorium = (document.getElementById('auditoriumNameFilter')?.value || '').trim();
            const selectedStatus = (document.getElementById('auditoriumStatusFilter')?.value || '').trim();
            let visibleCount = 0;

            cards.forEach(card => {
                const matchSearch = !q || (card.dataset.search || '').includes(q);
                const matchAuditorium = !selectedAuditorium || card.dataset.auditoriumId === selectedAuditorium;
                const matchStatus = !selectedStatus || card.dataset.status === selectedStatus;
                const show = matchSearch && matchAuditorium && matchStatus;
                card.style.display = show ? 'flex' : 'none';
                if (show) visibleCount++;
            });

            if (emptyNotice) {
                emptyNotice.style.display = (cards.length > 0 && visibleCount === 0) ? 'block' : 'none';
            }
        }

        /* CUSTOM GLASS SELECT */
        const allGlassSelects = Array.from(document.querySelectorAll('.aud-page [data-glass-select]'));
        const glassSelectControllers = {};

        const closeAllGlassSelects = (exceptEl = null) => {
            allGlassSelects.forEach(selectEl => {
                if (selectEl !== exceptEl) {
                    selectEl.classList.remove('is-open');
                    selectEl.querySelector('[data-glass-trigger]')?.setAttribute('aria-expanded', 'false');
                }
            });
        };

        allGlassSelects.forEach(selectEl => {
            const key = selectEl.dataset.glassSelect;
            const hiddenInput = selectEl.querySelector('[data-glass-input]');
            const trigger = selectEl.querySelector('[data-glass-trigger]');
            const labelSpan = selectEl.querySelector('[data-glass-label]');
            const options = Array.from(selectEl.querySelectorAll('.glass-select-option'));
            const searchInputEl = selectEl.querySelector('[data-glass-search]');
            const emptyEl = selectEl.querySelector('[data-glass-empty]');
            const placeholderText = trigger?.dataset.placeholder || '-- Pilih opsi --';

            const applySearchFilter = () => {
                if (!searchInputEl) return;
                const query = searchInputEl.value.trim().toLowerCase();
                let visibleCount = 0;

                options.forEach(opt => {
                    const hay = (opt.dataset.searchText || opt.dataset.name || opt.textContent || '').toLowerCase();
                    const match = query === '' || hay.includes(query);
                    opt.style.display = match ? '' : 'none';
                    if (match) visibleCount++;
                });

                if (emptyEl) emptyEl.style.display = visibleCount === 0 ? '' : 'none';
            };

            const setValue = (val, silent = false) => {
                const matched = options.find(opt => opt.dataset.value === String(val));
                if (hiddenInput) hiddenInput.value = matched ? matched.dataset.value : '';

                options.forEach(opt => {
                    const isMatch = Boolean(matched && opt === matched);
                    opt.classList.toggle('is-selected', isMatch);
                    opt.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                    opt.querySelector('.glass-check-svg')?.remove();

                    if (isMatch) {
                        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                        svg.setAttribute('viewBox', '0 0 24 24');
                        svg.setAttribute('width', '14');
                        svg.setAttribute('height', '14');
                        svg.setAttribute('fill', 'none');
                        svg.setAttribute('stroke', 'currentColor');
                        svg.setAttribute('stroke-width', '2.5');
                        svg.setAttribute('stroke-linecap', 'round');
                        svg.setAttribute('stroke-linejoin', 'round');
                        svg.classList.add('glass-check-svg');
                        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                        path.setAttribute('d', 'M20 6 9 17l-5-5');
                        svg.appendChild(path);
                        opt.appendChild(svg);
                    }
                });

                if (labelSpan) {
                    labelSpan.textContent = matched ? (matched.dataset.name || matched.textContent.trim()) : placeholderText;
                }
                if (trigger) {
                    const isPlaceholderState = !matched || matched.dataset.value === '';
                    trigger.classList.toggle('is-placeholder', isPlaceholderState);
                }

                if (!silent) {
                    filterAuditoriums();
                }
            };

            trigger?.addEventListener('click', e => {
                e.preventDefault();
                e.stopPropagation();
                const willOpen = !selectEl.classList.contains('is-open');
                closeAllGlassSelects(willOpen ? selectEl : null);
                selectEl.classList.toggle('is-open', willOpen);
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (willOpen && searchInputEl) {
                    searchInputEl.value = '';
                    applySearchFilter();
                    setTimeout(() => searchInputEl.focus(), 40);
                }
            });

            searchInputEl?.addEventListener('click', e => e.stopPropagation());
            searchInputEl?.addEventListener('input', applySearchFilter);

            options.forEach(opt => {
                opt.addEventListener('click', e => {
                    e.preventDefault();
                    e.stopPropagation();
                    setValue(opt.dataset.value, false);
                    selectEl.classList.remove('is-open');
                    trigger?.setAttribute('aria-expanded', 'false');
                });
            });

            if (key) glassSelectControllers[key] = {
                setValue
            };
        });

        document.addEventListener('click', () => closeAllGlassSelects(null));
        searchInput?.addEventListener('input', filterAuditoriums);

        resetFilterBtn?.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            glassSelectControllers.auditoriumFilter?.setValue('', true);
            glassSelectControllers.statusFilter?.setValue('', true);
            filterAuditoriums();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllGlassSelects(null);
                closeProfileGuardModal();
            }
        });
    });
</script>
@endsection
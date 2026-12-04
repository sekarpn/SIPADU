@extends('layouts.panel')

@section('panel')

@php
    $user = auth()->user();
    $role = strtolower((string) data_get($user, 'role', 'mahasiswa'));
    $isEmployee = $role === 'pegawai';

    $applicantEmail = data_get($user, 'email') ?: 'Belum diisi pada profil';
    $applicantPhone = data_get($user, 'phone')
        ?: (data_get($user, 'phone_number')
        ?: (data_get($user, 'no_telepon')
        ?: (data_get($user, 'no_hp') ?: 'Belum diisi pada profil')));

    $selectedAuditoriumId = (string) old('auditorium_id', $selected ?? '');
    $selectedAuditoriumModel = $auditoriums->firstWhere('id', (int) $selectedAuditoriumId)
        ?: $auditoriums->first(fn ($item) => (string) $item->id === $selectedAuditoriumId);
    $selectedAuditoriumLabel = $selectedAuditoriumModel ? $selectedAuditoriumModel->name : '';

    $defaultOrmawaGroups = [
        'UKM Universitas' => [
            'USWAH',
            'Hindu Dharma',
            'Keluarga Mahasiswa Katolik (KMK)',
            'Persekutuan Mahasiswa Kristen (PMK) AGAPE',
            'Seni Tari Veteran Jakarta',
            'Paduan Suara Mahasiswa Gita Advayatva',
            'Teater Hijau 51',
            'UPN Band Veteran (UBV)',
            'ASPIRASI',
            'Master Of Ceremony (MC)',
            'Fotografi dan Videografi (UFO)',
            'Bulu Tangkis',
            'Bola Voli',
            'Basket Veteran Jakarta',
            'Tarung Derajat',
            'Catur (CUVETJA)',
            'JU JIT-SU Veteran Jakarta',
            'Pencak Silat Veteran Jakarta',
            'Veteran Conference',
            'KSR PMI UPNVJ',
            'AIESEC',
            'Taekwondo Veteran Jakarta',
            'Content Creator Club (C3)',
            'Jakarta Veteran E-Sport',
            'Mahasiswa Pencinta Alam (MAPALA)',
            'Resimen Mahasiswa',
            'Sepakbola',
            'Forum Penerima Beasiswa Kartu Jakarta Mahasiswa Unggul (FKJMU)',
            'Forum Mahasiswa Bidikmisi Kartu Indonesia Pintar Kuliah (FORMASI KIP)',
            'Korps Protokoler',
            'Himpunan Pengusaha Muda Indonesia Perguruan Tinggi UPNVJ (HIPMI PT)',
            'Veteran Consulting Club (VCC)',
            'Society Of Renewable Energy',
        ],
        'Fakultas Teknik' => [
            'HMTM',
            'HMTI',
            'HMTP',
            'HMTE',
            'BEM FT',
            'SENAT FT',
            'KSM IoT',
            'KSM JALASATVA',
            'KSM MEKATRONIK',
            'KSM REKSA TEAM',
            'KSMI IRON',
            'KSM Skuadronnusantara',
        ],
        'Fakultas Ilmu Sosial dan Ilmu Politik' => [
            'SM FISIP',
            'BEM FISIP',
            'HIMAIKOM',
            'HIMAHI',
            'HIMAPOL',
            'HIMASIFO',
            'FPCI (Foreign Policy Community of Indonesia)',
            'FOP (Frame of Photography)',
            'TIM PROTOKOLER',
            'FOURTYFIVE RADIO',
            'FIVE TV',
            'COMIC (Community Islamic Center of FISIP)',
            'EOS (English of Siloence)',
            'FIBER PRODUCTION',
        ],
        'Fakultas Hukum' => [
            'BEM FH',
            'SM FH',
            'FRDM (Forum Riset dan Debat Mahasiswa)',
            'UPS (Unit Peradilan Semu)',
            'FKI (Forum Komunikasi Islam)',
            'ILSA CHAPTER UPNVJ',
        ],
        'Fakultas Kedokteran' => [
            'BEM Fakultas Kedokteran',
            'Bursa Kedokteran',
            'KSM Veteran Education Research and Science Association',
            'Senat Mahasiswa Fakultas Kedokteran',
            'KBK “AVICENNA”',
            "AMSA (Asian Medical Students' Association)",
            'KSM-KEDOKTERAN',
            'PMK Fakultas Kedokteran UPNVJ',
            'FKI ASY-SYIFA',
            'Himpunan Mahasiswa Farmasi',
        ],
        'Fakultas Ekonomi dan Bisnis' => [
            'MPM FEB',
            'BEM FEB',
            'HIMA S1 Manajemen',
            'HIMA S1 Akuntansi',
            'HIMA DIII Perbankan',
            'HIMA Eksyar',
            'HIMA EP',
            'HIMA DIII Akuntansi',
            'Tax Center',
            'EDC',
            'BI Corner',
            'KSPM',
            'KSEI Useful FEB',
            'KSM Rohis Al Jihad',
        ],
        'Fakultas Ilmu Komputer' => [
            'BEM FIK',
            'SENAT FIK',
            'HIMA Informatika',
            'HIMA S-1 Sistem Informasi',
            'HIMA D-3 Sistem Informasi',
            'KSM Ar-Risalah',
            'KSM Android',
            'KSM Multimedia',
            'KSM Robotika',
            'KSM Cyber Security',
        ],
        'Fakultas Ilmu Kesehatan' => [
            'BEM FIKES',
            'SENAT FIKES',
            'HIMA S-1 Keperawatan',
            'HIMA D-3 Keperawatan',
            'HIMA S-1 Fisiotrapi',
            'HIMA D-3 Fisiotrapi',
            'HIMA S-1 KGizi',
            'HIMA S-1 Kesehatan Masyarakat',
            'KSM An-Nahl',
            'KSM Batavia',
        ],
    ];

    $configuredStudentOrgs = config('organization.student_organizations');
    $organizationGroups = (is_array($configuredStudentOrgs) && count($configuredStudentOrgs) > 0)
        ? $configuredStudentOrgs
        : $defaultOrmawaGroups;

    $selectedOrganization = (string) old('organization', '');

    $minBookingDate = \Carbon\Carbon::now('Asia/Jakarta')->addDays(7)->toDateString();

    $initialWizardStep = $errors->hasAny(['auditorium_id', 'booking_date', 'start_time', 'end_time'])
        ? 1
        : ($errors->hasAny(['event_name', 'organization', 'event_description'])
            ? 3
            : ($errors->hasAny(['surat_number', 'surat_date', 'surat', 'proposal']) ? 4 : 1));
@endphp

<style>
    .booking-page-wrapper {
        --bp-ink: #172b20;
        --bp-muted: #556b5f;
        --bp-subtle: #68736c;
        --bp-line: rgba(22, 54, 38, .10);
        --bp-green: #1f7a49;
        --bp-green-mid: #2f7d58;
        --bp-green-dark: #276b4c;
        --bp-green-soft: rgba(47, 125, 88, .12);
        --bp-glass-base: rgba(255, 255, 255, .66);
        --bp-glass-top: rgba(255, 255, 255, .92);
        --bp-border: 1px solid rgba(255, 255, 255, .78);
        --bp-shadow: 0 8px 24px rgba(15, 23, 42, .05), inset 0 1px 0 rgba(255, 255, 255, .90);
        --bp-ease: cubic-bezier(.22, 1, .36, 1);
        width: 100%;
        max-width: 100%;
        padding-bottom: 36px;
        box-sizing: border-box;
        overflow-x: clip;
        color: var(--bp-ink);
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    }

    .booking-page-wrapper,
    .booking-page-wrapper *,
    .booking-page-wrapper *::before,
    .booking-page-wrapper *::after {
        box-sizing: border-box;
    }

    .booking-page-wrapper *:not(.preview-media-overlay),
    .booking-page-wrapper *:not(.preview-media-overlay)::before,
    .booking-page-wrapper *:not(.preview-media-overlay)::after {
        background-image: none !important;
    }

    /* HEADER */
    .bp-page-head {
        margin: 0 0 20px;
    }

    .bp-page-head h1 {
        margin: 0;
        font-size: clamp(20px, 2.4vw, 25px);
        font-weight: 800;
        letter-spacing: -.03em;
        line-height: 1.2;
        color: var(--bp-ink);
    }

    .bp-page-head p {
        margin: 5px 0 0;
        font-size: 13px;
        line-height: 1.45;
        color: var(--bp-muted);
    }

    /* LAYOUT 2 KOLOM */
    .booking-layout {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: flex-start;
        gap: 0;
        width: 100%;
        min-width: 0;
        transition: gap .42s var(--bp-ease);
    }

    .booking-layout.has-sidebar {
        gap: 22px;
    }

    /* LAYER 1: KONTAINER GLASS UTAMA */
    .booking-form-col {
        flex: 1 1 auto;
        min-width: 0;
        width: 100%;
        margin: 0;
        padding: 22px;
        border-radius: 20px;
        background-color: var(--bp-glass-base);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        border: var(--bp-border);
        box-shadow: var(--bp-shadow);
        transition: all .42s var(--bp-ease);
    }

    /* LAYER 2: GLASS PUTIH BERSIH */
    .bp-glass-white-layer {
        background-color: var(--bp-glass-top);
        backdrop-filter: blur(16px) saturate(155%);
        -webkit-backdrop-filter: blur(16px) saturate(155%);
        border: 1px solid rgba(255, 255, 255, .90);
        border-radius: 16px;
        padding: 20px 22px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, .04), inset 0 1px 0 rgba(255, 255, 255, .95);
        min-width: 0;
    }

    /* AREA STEPS DENGAN JARAK ATAS-BAWAH-KIRI-KANAN SEIMBANG */
    .bp-stepper-container {
        padding: 18px;
        margin-bottom: 18px;
    }

    .wizard-stepper {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        align-items: start;
        gap: 8px;
        padding: 2px;
        width: 100%;
    }

    .wizard-step-item {
        position: relative;
        min-width: 0;
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        background-color: transparent;
        border: 0;
        padding: 4px 6px;
        cursor: pointer;
        font-family: inherit;
    }

    .wizard-step-item:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 21px;
        left: calc(50% + 22px);
        width: calc(100% - 44px);
        border-top: 2px dashed rgba(22, 54, 38, .18);
        pointer-events: none;
        transition: border-color .35s var(--bp-ease);
    }

    .wizard-step-item.is-completed:not(:last-child)::after {
        border-top: 2px dashed var(--bp-green-mid);
    }

    .wizard-step-circle {
        position: relative;
        z-index: 1;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background-color: #ffffff;
        color: var(--bp-subtle);
        border: 1.5px solid #dce5e0;
        font-size: 13px;
        font-weight: 800;
        line-height: 1;
        flex-shrink: 0;
        transition:
            background-color .32s var(--bp-ease),
            border-color .32s var(--bp-ease),
            color .32s var(--bp-ease),
            box-shadow .32s var(--bp-ease),
            transform .28s var(--bp-ease);
    }

    .wizard-step-circle .step-check-icon {
        display: none;
        width: 16px;
        height: 16px;
        stroke-width: 2.6;
    }

    .wizard-step-item.is-completed .wizard-step-circle .step-number {
        display: none;
    }

    .wizard-step-item.is-completed .wizard-step-circle .step-check-icon {
        display: block;
    }

    .wizard-step-label {
        margin-top: 8px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.3;
        color: var(--bp-subtle);
        max-width: 100%;
        overflow-wrap: anywhere;
        transition: color .3s var(--bp-ease);
    }

    .wizard-step-item.is-active .wizard-step-circle {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff;
        transform: scale(1.04);
        box-shadow: 0 0 0 4px rgba(47, 125, 88, .16);
    }

    .wizard-step-item.is-active .wizard-step-label {
        color: var(--bp-ink);
        font-weight: 800;
    }

    .wizard-step-item.is-completed .wizard-step-circle {
        background-color: rgba(47, 125, 88, .14);
        border-color: rgba(47, 125, 88, .45);
        color: var(--bp-green);
    }

    .wizard-step-item.is-completed .wizard-step-label {
        color: var(--bp-ink);
        font-weight: 700;
    }

    .wizard-step-item:hover:not(.is-active) .wizard-step-circle {
        border-color: var(--bp-green-mid);
        transform: translateY(-1px);
    }

    /* STEP STAGE & TRANSISI HALUS TANPA TERSENTAK */
    .wizard-steps-viewport {
        position: relative;
        width: 100%;
        transition: height .38s var(--bp-ease);
    }

    .wizard-steps-viewport.is-animating {
        overflow: hidden;
    }

    .form-step-panel {
        display: none;
        opacity: 0;
        transform: translate3d(0, 0, 0);
        will-change: opacity, transform;
    }

    .form-step-panel.is-active {
        display: block;
        opacity: 1;
    }

    .form-step-panel.is-entering-next {
        display: block;
        animation: stepSlideInNext .36s var(--bp-ease) forwards;
    }

    .form-step-panel.is-entering-prev {
        display: block;
        animation: stepSlideInPrev .36s var(--bp-ease) forwards;
    }

    @keyframes stepSlideInNext {
        from {
            opacity: 0;
            transform: translate3d(16px, 0, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes stepSlideInPrev {
        from {
            opacity: 0;
            transform: translate3d(-16px, 0, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    .step-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px 12px;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--bp-line);
    }

    .step-panel-header h3 {
        margin: 0;
        font-size: clamp(15px, 1.8vw, 16.5px);
        font-weight: 800;
        color: var(--bp-ink);
        letter-spacing: -.015em;
    }

    .step-counter-pill {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--bp-green);
        background-color: var(--bp-green-soft);
        padding: 4px 11px;
        border-radius: 999px;
        white-space: nowrap;
    }

    /* GRID & INPUT */
    .form-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 18px;
    }

    .form-group {
        min-width: 0;
        margin-bottom: 14px;
    }

    .form-group:last-child {
        margin-bottom: 0;
    }

    .booking-form label {
        display: block;
        margin: 0 0 7px;
        font-size: 12px;
        font-weight: 700;
        color: #20372a;
    }

    .required-star {
        color: #dc2626;
        font-weight: 800;
    }

    .booking-form input[type="text"],
    .booking-form input[type="date"],
    .booking-form textarea {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        padding: 0 13px;
        border: 1px solid #dce5e0;
        border-radius: 8px;
        background-color: #ffffff;
        color: var(--bp-ink);
        font-family: inherit;
        font-size: 14px;
        font-weight: 400;
        outline: none;
        transition: border-color .22s var(--bp-ease), box-shadow .22s var(--bp-ease), background-color .22s var(--bp-ease);
    }

    .booking-form input[type="text"],
    .booking-form input[type="date"] {
        height: 44px;
    }

    .booking-form textarea {
        min-height: 104px;
        padding: 11px 13px;
        resize: vertical;
        line-height: 1.5;
    }

    .booking-form input::placeholder,
    .booking-form textarea::placeholder {
        color: #8c9991;
        font-size: 13px;
    }

    .booking-form input:focus,
    .booking-form textarea:focus {
        border-color: var(--bp-green-mid);
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .14);
        background-color: #ffffff;
    }

    /* CUSTOM GLASSMORPHISM DROPDOWN (+ SEARCHABLE) */
    .glass-select {
        position: relative;
        width: 100%;
        min-width: 0;
    }

    .glass-select-trigger {
        width: 100%;
        min-width: 0;
        height: 44px;
        padding: 0 38px 0 13px;
        border-radius: 8px;
        border: 1px solid #dce5e0;
        background-color: #ffffff;
        color: #172b20;
        font-family: inherit;
        font-size: 13px;
        font-weight: 400;
        text-align: left;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        outline: none;
        transition: border-color .22s var(--bp-ease), box-shadow .22s var(--bp-ease), background-color .22s var(--bp-ease), color .22s var(--bp-ease);
    }

    .glass-select-trigger.is-placeholder {
        color: #8c9991;
    }

    .glass-select-trigger:hover {
        border-color: #2f7d58;
        background-color: #ffffff;
    }

    .glass-select.is-open .glass-select-trigger,
    .glass-select-trigger:focus-visible {
        background-color: #ffffff;
        border-color: #2f7d58;
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .14);
    }

    .glass-select-value {
        display: block;
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .glass-select-chevron {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        width: 16px;
        height: 16px;
        color: #68736c;
        pointer-events: none;
        transition: transform .25s var(--bp-ease), color .22s var(--bp-ease);
    }

    .glass-select.is-open .glass-select-chevron {
        transform: translateY(-50%) rotate(180deg);
        color: #2f7d58;
    }

    .glass-select-menu {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        z-index: 95;
        max-height: 248px;
        overflow-y: auto;
        padding: 6px;
        border-radius: 12px;
        background-color: #ffffff;
        border: 1px solid #d6e0da;
        box-shadow: 0 12px 28px rgba(15, 23, 42, .12);
        scrollbar-width: thin;
        scrollbar-color: #2f7d58 rgba(47, 125, 88, .10);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(-6px) scale(.99);
        transition:
            opacity .22s var(--bp-ease),
            transform .22s var(--bp-ease),
            visibility .22s var(--bp-ease);
    }

    .glass-select.is-open .glass-select-menu {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translateY(0) scale(1);
    }

    .glass-select-menu.has-search {
        padding-top: 0;
        max-height: 280px;
    }

    .glass-select-search-wrap {
        position: sticky;
        top: 0;
        z-index: 3;
        background-color: #ffffff;
        padding: 7px 2px 6px;
        margin-bottom: 4px;
        border-bottom: 1px solid #e7eee9;
    }

    .glass-select-search-box {
        position: relative;
        display: flex;
        align-items: center;
    }

    .glass-select-search-icon {
        position: absolute;
        left: 10px;
        width: 14px;
        height: 14px;
        color: #68736c;
        pointer-events: none;
    }

    .booking-form input.glass-select-search-input {
        width: 100%;
        height: 36px;
        padding: 0 10px 0 31px;
        border-radius: 8px;
        border: 1px solid #d6e0da;
        background-color: #f7faf8;
        font-size: 12.5px;
        color: var(--bp-ink);
    }

    .booking-form input.glass-select-search-input:focus {
        background-color: #ffffff;
        border-color: var(--bp-green-mid);
        box-shadow: 0 0 0 2.5px rgba(47, 125, 88, .13);
    }

    .glass-select-group-label {
        padding: 7px 10px 4px;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--bp-green);
    }

    .glass-select-group-label:not(:first-of-type) {
        margin-top: 4px;
        border-top: 1px dashed #e6ede9;
        padding-top: 8px;
    }

    .glass-select-empty {
        padding: 14px 10px;
        text-align: center;
        font-size: 12px;
        font-weight: 600;
        color: var(--bp-subtle);
    }

    .glass-select-menu::-webkit-scrollbar {
        width: 7px;
    }

    .glass-select-menu::-webkit-scrollbar-track {
        background-color: rgba(47, 125, 88, .10);
        border-radius: 999px;
    }

    .glass-select-menu::-webkit-scrollbar-thumb {
        background-color: #2f7d58;
        border-radius: 999px;
    }

    .glass-select-option {
        width: 100%;
        padding: 9px 11px;
        border: 0;
        border-radius: 8px;
        background-color: transparent;
        color: var(--bp-ink);
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 500;
        text-align: left;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        transition: background-color .18s var(--bp-ease), color .18s var(--bp-ease);
    }

    .glass-select-option span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .glass-select-option:hover,
    .glass-select-option:focus-visible {
        background-color: #eaf4ef;
        color: #2f7d58;
        outline: none;
    }

    .glass-select-option.is-selected {
        background-color: rgba(47, 125, 88, .14);
        color: #2f7d58;
        font-weight: 700;
    }

    .glass-select-option svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
        color: #2f7d58;
    }

    /* KARTU DATA PEMOHON */
    .applicant-card {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 18px;
        padding: 16px 18px;
        background-color: rgba(244, 249, 246, .90);
        border: 1px solid #dce5e0;
        border-radius: 12px;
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
        overflow-wrap: anywhere;
    }

    .applicant-profile-notice {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        margin-top: 14px;
        padding: 13px 16px;
        border-radius: 12px;
        background-color: rgba(47, 125, 88, .08);
        border: 1px solid rgba(47, 125, 88, .24);
    }

    .applicant-profile-notice-text {
        flex: 1 1 230px;
        min-width: 0;
    }

    .applicant-profile-notice-text strong {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--bp-ink);
        margin-bottom: 2px;
    }

    .applicant-profile-notice-text span {
        display: block;
        font-size: 12px;
        color: var(--bp-muted);
        line-height: 1.45;
    }

    .btn-edit-profile-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 38px;
        padding: 7px 14px;
        border-radius: 8px;
        border: 1px solid rgba(47, 125, 88, .35);
        background-color: #ffffff;
        color: var(--bp-green) !important;
        text-decoration: none !important;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        transition:
            background-color .22s var(--bp-ease),
            color .22s var(--bp-ease),
            border-color .22s var(--bp-ease),
            transform .22s var(--bp-ease);
    }

    .btn-edit-profile-link:hover {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    /* PILIHAN SESI: BOX BISA DIPILIH + TITIK HIJAU DI KANAN ATAS SAAT AKTIF */
    .session-help {
        color: var(--bp-subtle);
        font-size: 12px;
        margin: -2px 0 12px;
        line-height: 1.45;
    }

    .session-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .session-card {
        position: relative;
        min-width: 0;
        min-height: 76px;
        border: 1.5px solid #dce5e0;
        border-radius: 12px;
        background-color: #ffffff;
        padding: 14px 12px;
        cursor: pointer;
        text-align: center;
        font-family: inherit;
        color: var(--bp-ink);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        transition:
            border-color .24s var(--bp-ease),
            background-color .24s var(--bp-ease),
            box-shadow .24s var(--bp-ease),
            transform .22s var(--bp-ease);
    }

    .session-card:hover {
        border-color: rgba(47, 125, 88, .45);
        background-color: #f7fbf9;
        transform: translateY(-1px);
    }

    .session-card.active,
    .session-card.active:hover {
        border-color: var(--bp-green-mid);
        background-color: rgba(47, 125, 88, .08);
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .12);
        transform: translateY(0);
    }

    .session-card strong {
        display: block;
        font-size: 13.5px;
        font-weight: 800;
        margin-bottom: 4px;
        color: var(--bp-ink);
        transition: color .22s var(--bp-ease);
    }

    .session-card span:not(.session-check) {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--bp-muted);
        transition: color .22s var(--bp-ease);
    }

    .session-card.active strong,
    .session-card.active span:not(.session-check) {
        color: var(--bp-green);
    }

    .session-card .session-check {
        display: block;
        position: absolute;
        top: 9px;
        right: 9px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: #16a34a;
        box-shadow: 0 0 0 2px #ffffff, 0 0 0 3.5px rgba(22, 163, 74, .28);
        opacity: 0;
        transform: scale(.4);
        transition: opacity .22s var(--bp-ease), transform .24s var(--bp-ease);
    }

    .session-card.active .session-check {
        opacity: 1;
        transform: scale(1);
    }

    /* UPLOAD SURAT & PROPOSAL */
    .letter-upload {
        padding: 2px 0 0;
    }

    .template-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 16px;
        margin-bottom: 18px;
        background-color: rgba(47, 125, 88, .08);
        border: 1px solid rgba(47, 125, 88, .24);
        border-radius: 12px;
        flex-wrap: wrap;
    }

    .template-box-text {
        flex: 1 1 220px;
        min-width: 0;
    }

    .template-box-text strong {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: var(--bp-ink);
        margin-bottom: 2px;
    }

    .template-box-text span {
        display: block;
        font-size: 12px;
        color: var(--bp-muted);
        line-height: 1.45;
    }

    .btn-template {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        padding: 8px 15px;
        background-color: var(--bp-green-mid);
        color: #ffffff !important;
        text-decoration: none;
        font-size: 12px;
        font-weight: 700;
        border-radius: 8px;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color .22s var(--bp-ease), transform .22s var(--bp-ease);
    }

    .btn-template:hover {
        background-color: var(--bp-green-dark);
        transform: translateY(-1px);
    }

    .upload-field-block + .upload-field-block {
        margin-top: 18px;
        padding-top: 18px;
        border-top: 1px solid var(--bp-line);
    }

    .letter-upload input[type="file"] {
        display: none;
    }

    .document-upload-zone {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 15px 16px;
        border: 1.5px dashed rgba(47, 125, 88, .45);
        border-radius: 12px;
        background-color: #f8fbf9;
        color: var(--bp-ink);
        cursor: pointer;
        width: 100%;
        min-width: 0;
        transition: background-color .22s var(--bp-ease), border-color .22s var(--bp-ease), transform .22s var(--bp-ease);
    }

    .document-upload-zone:hover {
        background-color: #edf6f1;
        border-color: var(--bp-green-mid);
    }

    .upload-zone-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        flex: 1 1 auto;
    }

    .document-upload-zone .upload-symbol {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background-color: rgba(47, 125, 88, .14);
        color: var(--bp-green);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .upload-zone-copy {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        text-align: left;
        gap: 2px;
        min-width: 0;
    }

    .document-upload-zone strong {
        font-size: 13px;
        font-weight: 700;
        line-height: 1.35;
        color: var(--bp-ink);
        overflow-wrap: anywhere;
    }

    .document-upload-zone small {
        margin: 0;
        font-size: 11.5px;
        color: var(--bp-subtle);
        line-height: 1.35;
    }

    .upload-zone-meta {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 5px;
        flex-shrink: 0;
        max-width: 230px;
    }

    .upload-choose-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 32px;
        padding: 5px 12px;
        border-radius: 7px;
        background-color: #ffffff;
        border: 1px solid #cfe0d7;
        color: var(--bp-green);
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
        transition: background-color .22s var(--bp-ease), border-color .22s var(--bp-ease), color .22s var(--bp-ease);
    }

    .document-upload-zone:hover .upload-choose-chip {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff;
    }

    .document-upload-zone .selected-file {
        font-size: 11.5px;
        color: var(--bp-muted);
        font-weight: 600;
        text-align: right;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        transition: color .2s var(--bp-ease);
    }

    .document-upload-zone .selected-file.has-file {
        color: var(--bp-green);
        font-weight: 700;
    }

    .submit-note-banner {
        margin: 18px 0 0;
        padding: 12px 14px;
        border-radius: 10px;
        background-color: rgba(244, 249, 246, .92);
        border: 1px solid #dce5e0;
        font-size: 12px;
        color: var(--bp-muted);
        line-height: 1.5;
    }

    .notice {
        margin: 6px 0 0;
        font-size: 11.5px;
        font-weight: 600;
        color: #b32e2e;
        line-height: 1.4;
    }

    /* FOOTER NAVIGASI STEP & TOMBOL RESPONSIF */
    .wizard-nav-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px 12px;
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid var(--bp-line);
    }

    .wizard-nav-footer.is-first-step {
        justify-content: flex-end;
    }

    .btn-wizard-prev {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 42px;
        padding: 0 16px;
        border-radius: 8px;
        border: 1px solid #dce5e0;
        background-color: #ffffff;
        color: var(--bp-muted);
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
        transition:
            background-color .22s var(--bp-ease),
            color .22s var(--bp-ease),
            border-color .22s var(--bp-ease),
            transform .22s var(--bp-ease);
    }

    .btn-wizard-prev:hover {
        background-color: #f4f8f5;
        color: var(--bp-ink);
        border-color: #c7d4cd;
        transform: translateY(-1px);
    }

    .btn-wizard-next,
    .btn-submit-booking {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 42px;
        padding: 0 20px;
        border-radius: 8px;
        border: 1px solid var(--bp-green-dark);
        background-color: var(--bp-green-mid);
        color: #ffffff;
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
        transition:
            background-color .22s var(--bp-ease),
            transform .22s var(--bp-ease),
            box-shadow .22s var(--bp-ease);
    }

    .btn-wizard-next:hover,
    .btn-submit-booking:hover {
        background-color: var(--bp-green-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(31, 122, 73, .18);
    }

    .btn-wizard-prev:active,
    .btn-wizard-next:active,
    .btn-submit-booking:active {
        transform: translateY(0);
    }

    /* KOLOM KANAN: GLASS CONTAINER + LAYER GLASS PUTIH */
    .booking-summary-col {
        flex: 0 0 0;
        width: 0;
        max-width: 0;
        opacity: 0;
        overflow: hidden;
        pointer-events: none;
        transform: translate3d(14px, 0, 0);
        position: sticky;
        top: 90px;
        display: flex;
        flex-direction: column;
        transition:
            flex-basis .42s var(--bp-ease),
            width .42s var(--bp-ease),
            max-width .42s var(--bp-ease),
            opacity .32s var(--bp-ease) .06s,
            transform .42s var(--bp-ease);
    }

    .booking-summary-col.is-visible {
        flex: 0 0 350px;
        width: 350px;
        max-width: 38%;
        opacity: 1;
        overflow: visible;
        pointer-events: auto;
        transform: translate3d(0, 0, 0);
    }

    .summary-sidebar-inner {
        width: 100%;
        min-width: 0;
        padding: 16px;
        border-radius: 20px;
        background-color: var(--bp-glass-base);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        border: var(--bp-border);
        box-shadow: var(--bp-shadow);
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .auditorium-preview,
    .summary-card {
        width: 100%;
        min-width: 0;
        background-color: var(--bp-glass-top);
        backdrop-filter: blur(16px) saturate(155%);
        -webkit-backdrop-filter: blur(16px) saturate(155%);
        border: 1px solid rgba(255, 255, 255, .90);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, .04), inset 0 1px 0 rgba(255, 255, 255, .95);
        display: none;
        animation: cardRevealSmooth .34s var(--bp-ease);
    }

    @keyframes cardRevealSmooth {
        from {
            opacity: 0;
            transform: translate3d(0, 8px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    /* SLIDESHOW FOTO AUDITORIUM (AUTO 2 DETIK + CROSSFADE HALUS) */
    .preview-media {
        position: relative;
        width: 100%;
        height: 176px;
        background-color: #cfe8da;
        overflow: hidden;
    }

    .preview-slides-track {
        position: relative;
        width: 100%;
        height: 100%;
    }

    .preview-slide-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        opacity: 0;
        transform: scale(1.03);
        transition: opacity .65s var(--bp-ease), transform 1.8s ease-out;
        pointer-events: none;
    }

    .preview-slide-img.is-active {
        opacity: 1;
        transform: scale(1);
    }

    .preview-slide-dots {
        position: absolute;
        top: 10px;
        right: 12px;
        z-index: 3;
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 4px 7px;
        border-radius: 999px;
        background-color: rgba(13, 35, 24, .38);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
    }

    .preview-slide-dot {
        width: 6px;
        height: 6px;
        border-radius: 999px;
        border: 0;
        padding: 0;
        background-color: rgba(255, 255, 255, .48);
        cursor: pointer;
        transition: width .28s var(--bp-ease), background-color .28s var(--bp-ease);
    }

    .preview-slide-dot.is-active {
        width: 16px;
        background-color: #ffffff;
    }

    .preview-media-fallback {
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: var(--bp-green);
        font-size: 12px;
        font-weight: 700;
        padding: 12px;
        text-align: center;
    }

    .preview-media-overlay {
        position: absolute;
        inset: auto 0 0 0;
        z-index: 2;
        padding: 26px 15px 11px;
        background: linear-gradient(to top, rgba(13, 35, 24, .82) 0%, rgba(13, 35, 24, 0) 100%) !important;
        color: #ffffff;
    }

    .preview-media-overlay h4 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.3;
        color: #ffffff;
        overflow-wrap: anywhere;
    }

    .preview-media-overlay span {
        display: block;
        margin-top: 2px;
        font-size: 11.5px;
        color: rgba(255, 255, 255, .88);
        overflow-wrap: anywhere;
    }

    .preview-info {
        padding: 14px 15px 15px;
    }

    .preview-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px 8px;
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px dashed var(--bp-line);
        font-size: 12px;
    }

    .preview-meta-row span {
        color: var(--bp-subtle);
        font-weight: 600;
    }

    .preview-meta-row strong {
        color: var(--bp-green);
        font-weight: 800;
        background-color: var(--bp-green-soft);
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
    }

    .preview-detail-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px dashed var(--bp-line);
        font-size: 12px;
    }

    .preview-detail-row {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .preview-detail-label {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--bp-subtle);
    }

    .preview-detail-value {
        font-size: 12px;
        font-weight: 700;
        color: var(--bp-ink);
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .preview-detail-value.is-muted {
        font-weight: 600;
        color: var(--bp-muted);
    }

    .preview-facilities-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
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
        background-color: #f1f6f3;
        color: var(--bp-ink);
        font-size: 11.5px;
        font-weight: 600;
        max-width: 100%;
        overflow-wrap: anywhere;
    }

    .summary-card {
        padding: 15px 16px;
    }

    .summary-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 10px;
        margin-bottom: 12px;
        border-bottom: 1px solid var(--bp-line);
    }

    .summary-card-header h3 {
        margin: 0;
        font-size: 14.5px;
        font-weight: 800;
        color: var(--bp-ink);
    }

    .summary-badge {
        background-color: var(--bp-green-soft);
        color: var(--bp-green);
        font-size: 10.5px;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 999px;
        white-space: nowrap;
    }

    .summary-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        font-size: 12.5px;
    }

    .summary-item {
        display: none;
        flex-direction: column;
        gap: 2px;
        padding-bottom: 8px;
        border-bottom: 1px dashed var(--bp-line);
        min-width: 0;
        animation: summaryItemFade .26s var(--bp-ease);
    }

    @keyframes summaryItemFade {
        from {
            opacity: 0;
            transform: translateY(4px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .summary-label {
        font-size: 10.5px;
        font-weight: 700;
        color: var(--bp-subtle);
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .summary-value {
        font-weight: 700;
        color: var(--bp-ink);
        overflow-wrap: anywhere;
    }

    /* TABLET & LAYAR MENENGAH (<= 1024px) */
    @media (max-width: 1024px) {
        .booking-layout,
        .booking-layout.has-sidebar {
            flex-direction: column;
            flex-wrap: wrap;
            gap: 18px;
        }

        .booking-form-col {
            width: 100%;
            max-width: 100%;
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
            width: 100%;
        }
    }

    /* PONSEL BESAR / PHABLET (<= 680px) */
    @media (max-width: 680px) {
        .document-upload-zone {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
            padding: 14px;
        }

        .upload-zone-meta {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            max-width: 100%;
            padding-top: 10px;
            border-top: 1px dashed var(--bp-line);
        }

        .document-upload-zone .selected-file {
            text-align: left;
            flex: 1 1 auto;
            min-width: 0;
            white-space: normal;
            overflow-wrap: anywhere;
        }
    }

    /* PONSEL / LAYAR KECIL (<= 600px) */
    @media (max-width: 600px) {
        .booking-page-wrapper {
            padding-bottom: 24px;
        }

        .bp-page-head {
            margin-bottom: 14px;
        }

        .booking-form-col {
            padding: 14px;
            border-radius: 16px;
        }

        .bp-stepper-container {
            padding: 14px;
            margin-bottom: 14px;
            border-radius: 14px;
        }

        .bp-glass-white-layer {
            padding: 14px;
            border-radius: 14px;
        }

        .wizard-stepper {
            gap: 4px;
        }

        .wizard-step-item {
            padding: 2px;
        }

        .wizard-step-item:not(:last-child)::after {
            top: 17px;
            left: calc(50% + 16px);
            width: calc(100% - 28px);
        }

        .wizard-step-circle {
            width: 28px;
            height: 28px;
            font-size: 11.5px;
        }

        .wizard-step-circle .step-check-icon {
            width: 14px;
            height: 14px;
        }

        .wizard-step-label {
            margin-top: 6px;
            font-size: 10px;
            line-height: 1.25;
        }

        .form-grid-2,
        .applicant-card,
        .session-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .applicant-card {
            padding: 13px 14px;
        }

        .template-box,
        .applicant-profile-notice {
            padding: 12px 13px;
            gap: 10px;
        }

        .btn-template,
        .btn-edit-profile-link {
            width: 100%;
        }

        .wizard-nav-footer {
            flex-direction: column-reverse;
            align-items: stretch;
            gap: 10px;
            margin-top: 16px;
            padding-top: 14px;
        }

        .wizard-nav-footer.is-first-step {
            justify-content: stretch;
        }

        .btn-wizard-prev,
        .btn-wizard-next,
        .btn-submit-booking {
            width: 100%;
        }

        .preview-media {
            height: 164px;
        }
    }

    /* PONSEL SANGAT KECIL (<= 380px) */
    @media (max-width: 380px) {
        .wizard-step-item:not(:last-child)::after {
            display: none;
        }

        .wizard-step-label {
            font-size: 9.5px;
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

        {{-- KOLOM KIRI: LAYER 1 GLASS CONTAINER --}}
        <form class="booking-form booking-form-col"
              id="multiStepBookingForm"
              data-initial-wizard-step="{{ $initialWizardStep }}"
              method="POST"
              action="{{ route('borrower.booking.store') }}"
              enctype="multipart/form-data">
            @csrf

            {{-- LAYER 2: GLASS PUTIH BERSIH (AREA STEPS DENGAN JARAK SEIMBANG) --}}
            <div class="bp-glass-white-layer bp-stepper-container">
                <div class="wizard-stepper" id="wizardStepper" role="tablist" aria-label="Tahapan pengajuan peminjaman">
                    <button type="button" class="wizard-step-item is-active" data-step-target="1" aria-current="step">
                        <span class="wizard-step-circle">
                            <span class="step-number">1</span>
                            <i data-lucide="check" class="step-check-icon"></i>
                        </span>
                        <span class="wizard-step-label">Informasi Peminjaman</span>
                    </button>

                    <button type="button" class="wizard-step-item" data-step-target="2">
                        <span class="wizard-step-circle">
                            <span class="step-number">2</span>
                            <i data-lucide="check" class="step-check-icon"></i>
                        </span>
                        <span class="wizard-step-label">Data Pemohon</span>
                    </button>

                    <button type="button" class="wizard-step-item" data-step-target="3">
                        <span class="wizard-step-circle">
                            <span class="step-number">3</span>
                            <i data-lucide="check" class="step-check-icon"></i>
                        </span>
                        <span class="wizard-step-label">Informasi Kegiatan</span>
                    </button>

                    <button type="button" class="wizard-step-item" data-step-target="4">
                        <span class="wizard-step-circle">
                            <span class="step-number">4</span>
                            <i data-lucide="check" class="step-check-icon"></i>
                        </span>
                        <span class="wizard-step-label">PJ &amp; Dokumen</span>
                    </button>
                </div>
            </div>

            {{-- LAYER 2: GLASS PUTIH BERSIH (PANEL STEP & NAVIGASI) --}}
            <div class="bp-glass-white-layer">

                <div class="wizard-steps-viewport" id="wizardStepsViewport">

                    {{-- STEP 1: INFORMASI PEMINJAMAN --}}
                    <div class="form-step-panel is-active" data-step-panel="1">
                        <div class="step-panel-header">
                            <h3>Informasi Peminjaman</h3>
                            <span class="step-counter-pill">Langkah 1 dari 4</span>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label id="labelAuditoriumSelect">Pilih Auditorium <span class="required-star">*</span></label>
                                <div class="glass-select" data-glass-select="auditorium">
                                    <input type="hidden" name="auditorium_id" id="auditoriumSelect" value="{{ $selectedAuditoriumId }}" data-glass-input>
                                    <button type="button"
                                            class="glass-select-trigger {{ $selectedAuditoriumId === '' ? 'is-placeholder' : '' }}"
                                            id="auditoriumSelectTrigger"
                                            data-glass-trigger
                                            data-placeholder="-- Pilih auditorium --"
                                            aria-haspopup="listbox"
                                            aria-expanded="false"
                                            aria-labelledby="labelAuditoriumSelect">
                                        <span class="glass-select-value" data-glass-label>{{ $selectedAuditoriumLabel !== '' ? $selectedAuditoriumLabel : '-- Pilih auditorium --' }}</span>
                                        <i data-lucide="chevron-down" class="glass-select-chevron"></i>
                                    </button>
                                    <div class="glass-select-menu" role="listbox" data-glass-menu>
                                        @foreach($auditoriums as $a)
                                            @php
                                                $normalizeImgUrl = function ($path) {
                                                    $raw = trim((string) $path);
                                                    if ($raw === '') return '';
                                                    if (\Illuminate\Support\Str::startsWith($raw, ['http://', 'https://', 'data:'])) {
                                                        return $raw;
                                                    }
                                                    $clean = ltrim(preg_replace('#^(public/|storage/)#', '', str_replace('\\', '/', $raw)), '/');
                                                    return $clean !== '' ? asset('storage/' . $clean) : '';
                                                };

                                                $collectedImages = [];
                                                $candidateImageSources = [
                                                    $a->images ?? null,
                                                    $a->photos ?? null,
                                                    $a->gallery ?? null,
                                                    $a->image_paths ?? null,
                                                    $a->image_path ?? null,
                                                ];

                                                foreach ($candidateImageSources as $source) {
                                                    if (empty($source)) continue;

                                                    if (is_string($source)) {
                                                        $decoded = json_decode($source, true);
                                                        $items = is_array($decoded) ? $decoded : [$source];
                                                    } elseif ($source instanceof \Illuminate\Support\Collection) {
                                                        $items = $source->all();
                                                    } elseif (is_array($source)) {
                                                        $items = $source;
                                                    } else {
                                                        $items = [];
                                                    }

                                                    foreach ($items as $entry) {
                                                        $pathVal = is_array($entry)
                                                            ? ($entry['image_path'] ?? $entry['path'] ?? $entry['url'] ?? '')
                                                            : (is_object($entry)
                                                                ? ($entry->image_path ?? $entry->path ?? $entry->url ?? '')
                                                                : $entry);
                                                        $resolved = $normalizeImgUrl($pathVal);
                                                        if ($resolved !== '' && !in_array($resolved, $collectedImages, true)) {
                                                            $collectedImages[] = $resolved;
                                                        }
                                                    }
                                                }

                                                $imgUrl = $collectedImages[0] ?? '';
                                                $isSelectedAud = $selectedAuditoriumId === (string) $a->id;

                                                $rawFacilities = $a->facilities;
                                                if (is_string($rawFacilities)) {
                                                    $decodedFac = json_decode($rawFacilities, true);
                                                    $rawFacilities = is_array($decodedFac)
                                                        ? $decodedFac
                                                        : array_filter(array_map('trim', explode(',', $rawFacilities)));
                                                }
                                                $facilitiesArray = array_values(array_filter(
                                                    is_array($rawFacilities) ? $rawFacilities : [],
                                                    fn ($item) => is_scalar($item) && trim((string) $item) !== ''
                                                ));

                                                $jamMulaiFmt = !empty($a->jam_mulai) ? \Carbon\Carbon::parse($a->jam_mulai)->format('H:i') : '';
                                                $jamSelesaiFmt = !empty($a->jam_selesai) ? \Carbon\Carbon::parse($a->jam_selesai)->format('H:i') : '';
                                                $jamOperasionalFmt = ($jamMulaiFmt && $jamSelesaiFmt)
                                                    ? ($jamMulaiFmt . ' - ' . $jamSelesaiFmt)
                                                    : 'Belum diisi';

                                                $lokasiKampusFmt = $a->lokasi_kampus ?: ($a->location ?: 'Belum diisi');
                                                $lokasiGedungFmt = $a->lokasi_gedung ?: 'Belum diisi';
                                                $deskripsiFmt = $a->description ?: 'Belum ada deskripsi';
                                                $overlayLocation = $a->location ?: ($a->lokasi_kampus ?: ($a->lokasi_gedung ?: 'Lokasi belum ditentukan'));
                                            @endphp
                                            <button type="button"
                                                    class="glass-select-option {{ $isSelectedAud ? 'is-selected' : '' }}"
                                                    role="option"
                                                    aria-selected="{{ $isSelectedAud ? 'true' : 'false' }}"
                                                    data-value="{{ $a->id }}"
                                                    data-name="{{ $a->name }}"
                                                    data-image="{{ $imgUrl }}"
                                                    data-images='@json($collectedImages)'
                                                    data-location="{{ $overlayLocation }}"
                                                    data-campus="{{ $lokasiKampusFmt }}"
                                                    data-building="{{ $lokasiGedungFmt }}"
                                                    data-hours="{{ $jamOperasionalFmt }}"
                                                    data-capacity="{{ $a->capacity ?: 'Belum ditentukan' }}"
                                                    data-facilities="{{ implode('|', $facilitiesArray) }}"
                                                    data-description="{{ $deskripsiFmt }}">
                                                <span>{{ $a->name }}</span>
                                                @if($isSelectedAud)
                                                    <i data-lucide="check"></i>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                                <p id="auditoriumError" class="notice" style="display:none;">Silakan pilih auditorium terlebih dahulu.</p>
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
                                    min="{{ $minBookingDate }}"
                                    value="{{ old('booking_date') }}"
                                    required
                                >
                                @error('booking_date')
                                    <p class="notice">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <p id="bookingDateWarning" class="notice" style="display:none;" role="alert">
                            Tanggal acara harus minimal 7 hari dari tanggal pengajuan. Silakan pilih tanggal yang memenuhi batas H-7.
                        </p>

                        <div class="form-group" style="margin-top:16px;">
                            <label>Pilih Sesi Peminjaman <span class="required-star">*</span></label>
                            <p class="session-help">Pilih salah satu sesi waktu yang tersedia (minimal H-7 sebelum acara).</p>

                            <div class="session-grid">
                                @foreach (config('booking_sessions.sessions') as $session)
                                    <button type="button"
                                            class="session-card"
                                            data-label="{{ $session['label'] }}"
                                            data-start="{{ $session['start'] }}"
                                            data-end="{{ $session['end'] }}">
                                        <span class="session-check" aria-hidden="true"></span>
                                        <strong>{{ $session['label'] }}</strong>
                                        <span>{{ $session['start'] }} - {{ $session['end'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            <input type="hidden" name="start_time" id="start_time" value="{{ old('start_time') }}">
                            <input type="hidden" name="end_time" id="end_time" value="{{ old('end_time') }}">

                            <p id="sessionError" class="notice" style="display:none;">
                                Silakan pilih salah satu sesi peminjaman.
                            </p>

                            @error('start_time') <p class="notice">{{ $message }}</p> @enderror
                            @error('end_time') <p class="notice">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- STEP 2: DATA PEMOHON --}}
                    <div class="form-step-panel" data-step-panel="2">
                        <div class="step-panel-header">
                            <h3>Data Pemohon</h3>
                            <span class="step-counter-pill">Langkah 2 dari 4</span>
                        </div>

                        <div class="applicant-card">
                            <div class="applicant-item">
                                <small>Nama Lengkap</small>
                                <strong>{{ data_get($user, 'name') }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>Jenis Akun &amp; {{ $isEmployee ? 'NIP' : 'NIM' }}</small>
                                <strong>{{ $isEmployee ? 'Dosen & Tendik' : 'Mahasiswa' }} · {{ data_get($user, 'nim_nip') }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>Email</small>
                                <strong>{{ $applicantEmail }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>Nomor Telepon</small>
                                <strong>{{ $applicantPhone }}</strong>
                            </div>
                            @if($isEmployee)
                                <div class="applicant-item">
                                    <small>Unit / Biro</small>
                                    <strong>{{ data_get($user, 'employee_unit') ?: 'Belum diisi pada profil' }}</strong>
                                </div>
                                <div class="applicant-item">
                                    <small>Jabatan</small>
                                    <strong>{{ data_get($user, 'position') ?: 'Belum diisi pada profil' }}</strong>
                                </div>
                            @else
                                <div class="applicant-item">
                                    <small>Fakultas</small>
                                    <strong>{{ data_get($user, 'faculty') ?: 'Belum diisi pada profil' }}</strong>
                                </div>
                                <div class="applicant-item">
                                    <small>Program Studi</small>
                                    <strong>{{ data_get($user, 'study_program') ?: 'Belum diisi pada profil' }}</strong>
                                </div>
                            @endif
                        </div>

                        <div class="applicant-profile-notice">
                            <div class="applicant-profile-notice-text">
                                <strong>Data pemohon tidak sesuai atau belum lengkap?</strong>
                                <span>Jika terdapat kesalahan pada data identitas, nomor telepon, atau prodi, silakan perbaiki terlebih dahulu di halaman profil.</span>
                            </div>
                            <a href="{{ route('borrower.profile') }}" class="btn-edit-profile-link">
                                <i data-lucide="user-pen" style="width:14px;height:14px;"></i>
                                <span>Perbaiki di Halaman Profil</span>
                            </a>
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
                                <input type="text" name="event_name" id="eventNameInput" value="{{ old('event_name') }}" placeholder="Contoh: Seminar Nasional Teknologi" required>
                                @error('event_name')
                                    <p class="notice">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label id="labelOrganizationSelect">Organisasi Mahasiswa (Ormawa) <span class="required-star">*</span></label>
                                <div class="glass-select" data-glass-select="organization">
                                    <input type="hidden" name="organization" id="organizationInput" value="{{ $selectedOrganization }}" data-glass-input>
                                    <button type="button"
                                            class="glass-select-trigger {{ $selectedOrganization === '' ? 'is-placeholder' : '' }}"
                                            id="organizationSelectTrigger"
                                            data-glass-trigger
                                            data-placeholder="-- Pilih ormawa --"
                                            aria-haspopup="listbox"
                                            aria-expanded="false"
                                            aria-labelledby="labelOrganizationSelect">
                                        <span class="glass-select-value" data-glass-label>{{ $selectedOrganization !== '' ? $selectedOrganization : '-- Pilih ormawa --' }}</span>
                                        <i data-lucide="chevron-down" class="glass-select-chevron"></i>
                                    </button>
                                    <div class="glass-select-menu has-search" role="listbox" data-glass-menu>
                                        <div class="glass-select-search-wrap">
                                            <div class="glass-select-search-box">
                                                <i data-lucide="search" class="glass-select-search-icon"></i>
                                                <input type="text"
                                                       class="glass-select-search-input"
                                                       data-glass-search
                                                       placeholder="Cari nama ormawa, UKM, HIMA, atau KSM..."
                                                       aria-label="Cari organisasi mahasiswa"
                                                       autocomplete="off">
                                            </div>
                                        </div>

                                        @foreach($organizationGroups as $groupLabel => $orgItems)
                                            <div class="glass-select-group-label" data-group-label="{{ $groupLabel }}">{{ $groupLabel }}</div>
                                            @foreach($orgItems as $orgName)
                                                @php
                                                    $isSelectedOrg = $selectedOrganization === (string) $orgName;
                                                @endphp
                                                <button type="button"
                                                        class="glass-select-option {{ $isSelectedOrg ? 'is-selected' : '' }}"
                                                        role="option"
                                                        aria-selected="{{ $isSelectedOrg ? 'true' : 'false' }}"
                                                        data-value="{{ $orgName }}"
                                                        data-name="{{ $orgName }}"
                                                        data-group="{{ $groupLabel }}"
                                                        data-search-text="{{ strtolower($orgName . ' ' . $groupLabel) }}">
                                                    <span>{{ $orgName }}</span>
                                                    @if($isSelectedOrg)
                                                        <i data-lucide="check"></i>
                                                    @endif
                                                </button>
                                            @endforeach
                                        @endforeach

                                        <div class="glass-select-empty" data-glass-empty style="display:none;">
                                            Ormawa tidak ditemukan.
                                        </div>
                                    </div>
                                </div>
                                <p id="organizationError" class="notice" style="display:none;">Silakan pilih ormawa penyelenggara kegiatan.</p>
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
                                    <span>Unduh template resmi UPNVJ, isi detail acara, dan mintakan tanda tangan sebelum diunggah.</span>
                                </div>
                                <a href="{{ route('borrower.booking.template') }}" class="btn-template">
                                    <i data-lucide="download" style="width:14px;height:14px;"></i>
                                    <span>Download Template Surat</span>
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
                                    <div class="upload-zone-left">
                                        <span class="upload-symbol" aria-hidden="true">
                                            <i data-lucide="file-up" style="width:18px;height:18px;"></i>
                                        </span>
                                        <div class="upload-zone-copy">
                                            <strong>Surat Peminjaman Auditorium</strong>
                                            <small>Format PDF · Maksimal 5 MB</small>
                                        </div>
                                    </div>
                                    <div class="upload-zone-meta">
                                        <span class="upload-choose-chip">Pilih File PDF</span>
                                        <span class="selected-file" id="suratFileName">Belum ada file dipilih</span>
                                    </div>
                                </label>
                                <input type="file" name="surat" id="surat" accept=".pdf,application/pdf" required>
                                @error('surat') <p class="notice">{{ $message }}</p> @enderror
                            </div>

                            <div class="upload-field-block">
                                <label for="proposal">Upload Proposal Kegiatan (PDF) <span class="required-star">*</span></label>
                                <label class="document-upload-zone" for="proposal">
                                    <div class="upload-zone-left">
                                        <span class="upload-symbol" aria-hidden="true">
                                            <i data-lucide="file-up" style="width:18px;height:18px;"></i>
                                        </span>
                                        <div class="upload-zone-copy">
                                            <strong>Proposal Kegiatan</strong>
                                            <small>Format PDF · Maksimal 5 MB</small>
                                        </div>
                                    </div>
                                    <div class="upload-zone-meta">
                                        <span class="upload-choose-chip">Pilih File PDF</span>
                                        <span class="selected-file" id="proposalFileName">Belum ada file dipilih</span>
                                    </div>
                                </label>
                                <input type="file" name="proposal" id="proposal" accept=".pdf,application/pdf" required>
                                @error('proposal') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="submit-note-banner">
                            Pengajuan berstatus <strong>Pending</strong> hingga diverifikasi Admin. Jadwal dianggap bentrok jika sudah ada peminjaman lain yang <strong>Disetujui</strong> pada waktu yang sama.
                        </div>
                    </div>

                </div>

                {{-- FOOTER TOMBOL NAVIGASI STEP --}}
                <div class="wizard-nav-footer is-first-step" id="wizardNavFooter">
                    <button type="button" class="btn-wizard-prev" id="btnPrevStep" style="display:none;">
                        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i>
                        <span>Sebelumnya</span>
                    </button>

                    <button type="button" class="btn-wizard-next" id="btnNextStep">
                        <span>Selanjutnya</span>
                        <i data-lucide="arrow-right" style="width:15px;height:15px;"></i>
                    </button>

                    <button type="submit" class="btn-submit-booking" id="btnSubmitBooking" style="display:none;">
                        <i data-lucide="send" style="width:15px;height:15px;"></i>
                        <span>Kirim Pengajuan</span>
                    </button>
                </div>

            </div>
        </form>

        {{-- KOLOM KANAN: PREVIEW FOTO AUDITORIUM & RINGKASAN LIVE --}}
        <aside class="booking-summary-col" id="summarySidebar">
            <div class="summary-sidebar-inner">

                {{-- KARTU 1: FOTO & DETAIL AUDITORIUM DIPILIH --}}
                <div class="auditorium-preview" id="auditoriumPreviewCard">
                    <div class="preview-media" id="previewMediaContainer">
                        <div class="preview-slides-track" id="previewSlidesTrack"></div>
                        <div class="preview-slide-dots" id="previewSlideDots" style="display:none;"></div>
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

                        <div class="preview-detail-list">
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Lokasi Kampus</span>
                                <span class="preview-detail-value" id="previewCampus"></span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Lokasi Gedung</span>
                                <span class="preview-detail-value" id="previewBuilding"></span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Jam Operasional</span>
                                <span class="preview-detail-value" id="previewHours"></span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Deskripsi</span>
                                <span class="preview-detail-value is-muted" id="previewDescription"></span>
                            </div>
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
                            <span class="summary-label">Ormawa</span>
                            <span class="summary-value" id="sumOrganization"></span>
                        </div>
                        <div class="summary-item" id="rowFile">
                            <span class="summary-label">Berkas Surat (PDF)</span>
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
                    Sebelum mengajukan peminjaman auditorium, lengkapi data identitas pada profil akun Anda terlebih dahulu.
                </p>
                <a href="{{ route('borrower.profile') }}" class="profile-required-button">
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
                padding: 16px;
                background-color: rgba(15, 23, 42, .58);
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
                padding: 26px 22px;
                border: 1px solid #e2e8f0;
                border-radius: 18px;
                background-color: #fff;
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
                width: 54px;
                height: 54px;
                margin: 0 auto 15px;
                border-radius: 50%;
                background-color: #eaf5ee;
                color: #16834a;
            }

            .profile-required-icon svg {
                width: 26px;
                height: 26px;
            }

            .profile-required-modal h2 {
                margin: 0 0 8px;
                color: #172b20;
                font-size: clamp(18px, 4.5vw, 21px);
                font-weight: 750;
                line-height: 1.35;
            }

            .profile-required-modal p {
                margin: 0 0 20px;
                color: #64736a;
                font-size: 13px;
                line-height: 1.65;
            }

            .profile-required-button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 100%;
                min-height: 44px;
                padding: 10px 18px;
                border: 1px solid #11643a;
                border-radius: 9px;
                background-color: #16834a;
                color: #fff !important;
                font-size: 13px;
                font-weight: 700;
                text-decoration: none !important;
                transition: background-color .2s ease, transform .2s ease;
            }

            .profile-required-button:hover {
                background-color: #11643a;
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
document.addEventListener('DOMContentLoaded', function () {
    const bookingLayout = document.getElementById('bookingLayout');
    const auditoriumSelect = document.getElementById('auditoriumSelect');
    const auditoriumSelectTrigger = document.getElementById('auditoriumSelectTrigger');
    const auditoriumError = document.getElementById('auditoriumError');
    const bookingDateInput = document.getElementById('bookingDateInput');
    const bookingDateWarning = document.getElementById('bookingDateWarning');
    const eventNameInput = document.getElementById('eventNameInput');
    const organizationInput = document.getElementById('organizationInput');
    const organizationSelectTrigger = document.getElementById('organizationSelectTrigger');
    const organizationError = document.getElementById('organizationError');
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
    const sumFile = document.getElementById('sumFile');
    const sumProposal = document.getElementById('sumProposal');

    const previewSlidesTrack = document.getElementById('previewSlidesTrack');
    const previewSlideDots = document.getElementById('previewSlideDots');
    const previewFallback = document.getElementById('previewFallback');
    const previewName = document.getElementById('previewName');
    const previewLocation = document.getElementById('previewLocation');
    const previewCapacity = document.getElementById('previewCapacity');
    const previewCampus = document.getElementById('previewCampus');
    const previewBuilding = document.getElementById('previewBuilding');
    const previewHours = document.getElementById('previewHours');
    const previewDescription = document.getElementById('previewDescription');
    const previewFacilities = document.getElementById('previewFacilities');

    const sessionCards = document.querySelectorAll('.session-card');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const sessionError = document.getElementById('sessionError');
    const bookingForm = document.getElementById('multiStepBookingForm');

    let selectedSessionLabel = '';
    let selectedAuditoriumOptionEl = null;
    let slideshowTimer = null;
    let activeSlideIndex = 0;

    function stopAuditoriumSlideshow() {
        if (slideshowTimer) {
            clearInterval(slideshowTimer);
            slideshowTimer = null;
        }
    }

    function setActiveSlide(index) {
        if (!previewSlidesTrack) return;
        const slides = previewSlidesTrack.querySelectorAll('.preview-slide-img');
        const dots = previewSlideDots ? previewSlideDots.querySelectorAll('.preview-slide-dot') : [];
        if (slides.length === 0) return;

        activeSlideIndex = ((index % slides.length) + slides.length) % slides.length;

        slides.forEach((img, idx) => {
            img.classList.toggle('is-active', idx === activeSlideIndex);
        });

        dots.forEach((dot, idx) => {
            dot.classList.toggle('is-active', idx === activeSlideIndex);
        });
    }

    function startAuditoriumSlideshow(totalSlides) {
        stopAuditoriumSlideshow();
        if (totalSlides <= 1) return;

        slideshowTimer = setInterval(function () {
            setActiveSlide(activeSlideIndex + 1);
        }, 2000);
    }

    function renderAuditoriumSlideshow(images) {
        stopAuditoriumSlideshow();
        if (!previewSlidesTrack || !previewSlideDots || !previewFallback) return;

        previewSlidesTrack.innerHTML = '';
        previewSlideDots.innerHTML = '';
        previewSlideDots.style.display = 'none';
        activeSlideIndex = 0;

        if (!Array.isArray(images) || images.length === 0) {
            previewSlidesTrack.style.display = 'none';
            previewFallback.style.display = 'flex';
            return;
        }

        previewSlidesTrack.style.display = 'block';
        previewFallback.style.display = 'none';

        let validImages = [];

        images.forEach((src, idx) => {
            const img = document.createElement('img');
            img.src = src;
            img.alt = 'Foto auditorium ' + (idx + 1);
            img.className = 'preview-slide-img' + (idx === 0 ? ' is-active' : '');
            img.onerror = function () {
                img.remove();
                const remainingSlides = previewSlidesTrack.querySelectorAll('.preview-slide-img');
                if (remainingSlides.length === 0) {
                    stopAuditoriumSlideshow();
                    previewSlidesTrack.style.display = 'none';
                    previewSlideDots.style.display = 'none';
                    previewFallback.style.display = 'flex';
                } else {
                    rebuildSlideDots(remainingSlides.length);
                    setActiveSlide(0);
                    startAuditoriumSlideshow(remainingSlides.length);
                }
            };
            previewSlidesTrack.appendChild(img);
            validImages.push(img);
        });

        function rebuildSlideDots(count) {
            previewSlideDots.innerHTML = '';
            if (count <= 1) {
                previewSlideDots.style.display = 'none';
                return;
            }
            previewSlideDots.style.display = 'flex';
            for (let i = 0; i < count; i++) {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'preview-slide-dot' + (i === 0 ? ' is-active' : '');
                dot.setAttribute('aria-label', 'Lihat foto ' + (i + 1));
                dot.addEventListener('click', function () {
                    setActiveSlide(i);
                    startAuditoriumSlideshow(count);
                });
                previewSlideDots.appendChild(dot);
            }
        }

        rebuildSlideDots(validImages.length);
        startAuditoriumSlideshow(validImages.length);
    }

    function filterGlassSelectOptions(menu, rawQuery) {
        const query = (rawQuery || '').trim().toLowerCase();
        const options = menu.querySelectorAll('.glass-select-option');
        const groupLabels = menu.querySelectorAll('.glass-select-group-label');
        const emptyState = menu.querySelector('[data-glass-empty]');
        const visibleGroups = new Set();
        let visibleCount = 0;

        options.forEach(function (opt) {
            const searchable = (opt.dataset.searchText || opt.textContent || '').toLowerCase();
            const isMatch = query === '' || searchable.includes(query);
            opt.style.display = isMatch ? 'flex' : 'none';
            if (isMatch) {
                visibleCount++;
                if (opt.dataset.group) {
                    visibleGroups.add(opt.dataset.group);
                }
            }
        });

        groupLabels.forEach(function (lbl) {
            const groupName = lbl.dataset.groupLabel || '';
            lbl.style.display = (query === '' || visibleGroups.has(groupName)) ? 'block' : 'none';
        });

        if (emptyState) {
            emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    function closeAllGlassSelects(exceptSelect) {
        document.querySelectorAll('[data-glass-select].is-open').forEach(function (sel) {
            if (exceptSelect && sel === exceptSelect) return;
            sel.classList.remove('is-open');
            const trig = sel.querySelector('[data-glass-trigger]');
            if (trig) trig.setAttribute('aria-expanded', 'false');
        });
    }

    document.querySelectorAll('[data-glass-select]').forEach(function (selectRoot) {
        const selectType = selectRoot.dataset.glassSelect || '';
        const trigger = selectRoot.querySelector('[data-glass-trigger]');
        const menu = selectRoot.querySelector('[data-glass-menu]');
        const hiddenInput = selectRoot.querySelector('[data-glass-input]');
        const labelEl = selectRoot.querySelector('[data-glass-label]');
        const searchInput = selectRoot.querySelector('[data-glass-search]');

        if (!trigger || !menu) return;

        const initialVal = hiddenInput ? hiddenInput.value : '';
        if (initialVal && selectType === 'auditorium') {
            const matched = menu.querySelector('.glass-select-option[data-value="' + CSS.escape(initialVal) + '"]');
            if (matched) selectedAuditoriumOptionEl = matched;
        }

        if (searchInput) {
            searchInput.addEventListener('click', function (e) {
                e.stopPropagation();
            });

            searchInput.addEventListener('input', function () {
                filterGlassSelectOptions(menu, this.value);
            });

            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeAllGlassSelects();
                    trigger.focus();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const firstVisible = Array.from(menu.querySelectorAll('.glass-select-option')).find(
                        opt => opt.style.display !== 'none'
                    );
                    if (firstVisible) firstVisible.click();
                }
            });
        }

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const willOpen = !selectRoot.classList.contains('is-open');
            closeAllGlassSelects(selectRoot);
            selectRoot.classList.toggle('is-open', willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

            if (willOpen && searchInput) {
                searchInput.value = '';
                filterGlassSelectOptions(menu, '');
                requestAnimationFrame(() => searchInput.focus());
            }
        });

        menu.addEventListener('click', function (e) {
            const option = e.target.closest('.glass-select-option');
            if (!option) return;

            const newValue = option.dataset.value || '';
            const newText = option.dataset.name || option.textContent.trim();

            if (hiddenInput) hiddenInput.value = newValue;
            if (labelEl) {
                labelEl.textContent = newValue ? newText : (trigger.dataset.placeholder || '-- Pilih opsi --');
                trigger.classList.toggle('is-placeholder', !newValue);
            }

            menu.querySelectorAll('.glass-select-option').forEach(function (opt) {
                const isMatch = opt === option;
                opt.classList.toggle('is-selected', isMatch);
                opt.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                const oldSvg = opt.querySelector('svg');
                if (oldSvg) oldSvg.remove();
                if (isMatch) {
                    const icon = document.createElement('i');
                    icon.setAttribute('data-lucide', 'check');
                    opt.appendChild(icon);
                }
            });

            if (window.lucide) window.lucide.createIcons();

            if (selectType === 'auditorium') {
                selectedAuditoriumOptionEl = option;
                if (auditoriumError) auditoriumError.style.display = 'none';
                updateAuditoriumPreview();
            } else if (selectType === 'organization') {
                if (organizationError) organizationError.style.display = 'none';
                updateSummaryInputs();
            }

            closeAllGlassSelects();
            trigger.focus();
        });
    });

    document.addEventListener('click', function () {
        closeAllGlassSelects();
    });

    function toggleSummaryItem(rowId, valueEl, text) {
        const row = document.getElementById(rowId);
        if (!row || !valueEl) return;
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
        const hasAuditoriumPreview = auditoriumPreviewCard && auditoriumPreviewCard.style.display === 'block';
        const shouldShow = hasSummaryItems || hasAuditoriumPreview;

        if (summaryCard) summaryCard.style.display = hasSummaryItems ? 'block' : 'none';

        if (shouldShow) {
            bookingLayout.classList.add('has-sidebar');
            summarySidebar.classList.add('is-visible');
        } else {
            bookingLayout.classList.remove('has-sidebar');
            summarySidebar.classList.remove('is-visible');
        }

        visibleItems.forEach((item, index) => {
            item.style.borderBottom = (index === visibleItems.length - 1) ? 'none' : '1px dashed rgba(22, 54, 38, .10)';
            item.style.paddingBottom = (index === visibleItems.length - 1) ? '0' : '8px';
        });
    }

    function updateSummarySchedule() {
        const rawDate = bookingDateInput.value;
        let formattedDate = '';
        if (rawDate) {
            const parts = rawDate.split('-');
            if (parts.length === 3) {
                formattedDate = `${parts[2]}/${parts[1]}/${parts[0]}`;
            }
        }

        const start = startTimeInput.value;
        const end = endTimeInput.value;
        const sessionText = (start && end)
            ? (selectedSessionLabel ? `${selectedSessionLabel} (${start} - ${end})` : `${start} - ${end}`)
            : '';

        const combined = [formattedDate, sessionText].filter(Boolean).join(' · ');
        toggleSummaryItem('rowDateTime', sumDateTime, combined);
    }

    function updateSummaryInputs() {
        toggleSummaryItem('rowEventName', sumEventName, eventNameInput.value);
        toggleSummaryItem('rowOrganization', sumOrganization, organizationInput.value);
    }

    function updateAuditoriumPreview() {
        if (!auditoriumSelect.value || !selectedAuditoriumOptionEl) {
            stopAuditoriumSlideshow();
            auditoriumPreviewCard.style.display = 'none';
            if (previewSlidesTrack) previewSlidesTrack.innerHTML = '';
            if (previewFallback) previewFallback.style.display = 'none';
            toggleSummaryItem('rowAuditorium', sumAuditorium, '');
            return;
        }

        let imagesList = [];
        try {
            const parsed = JSON.parse(selectedAuditoriumOptionEl.dataset.images || '[]');
            if (Array.isArray(parsed)) {
                imagesList = parsed.filter(Boolean);
            }
        } catch (err) {
            imagesList = [];
        }

        if (imagesList.length === 0 && selectedAuditoriumOptionEl.dataset.image) {
            imagesList = [selectedAuditoriumOptionEl.dataset.image];
        }

        renderAuditoriumSlideshow(imagesList);

        const audName = selectedAuditoriumOptionEl.dataset.name || '';
        const capRaw = selectedAuditoriumOptionEl.dataset.capacity || '-';

        previewName.textContent = audName;
        previewLocation.textContent = selectedAuditoriumOptionEl.dataset.location || '';
        previewCapacity.textContent = (/orang/i.test(capRaw) || capRaw === 'Belum ditentukan') ? capRaw : (capRaw + ' Orang');

        if (previewCampus) previewCampus.textContent = selectedAuditoriumOptionEl.dataset.campus || 'Belum diisi';
        if (previewBuilding) previewBuilding.textContent = selectedAuditoriumOptionEl.dataset.building || 'Belum diisi';
        if (previewHours) previewHours.textContent = selectedAuditoriumOptionEl.dataset.hours || 'Belum diisi';
        if (previewDescription) previewDescription.textContent = selectedAuditoriumOptionEl.dataset.description || 'Belum ada deskripsi';

        const facilitiesRaw = (selectedAuditoriumOptionEl.dataset.facilities || '').split('|').filter(Boolean);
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
        toggleSummaryItem('rowAuditorium', sumAuditorium, audName);
    }

    function validateBookingDateSelection() {
        const selectedDate = bookingDateInput.value;
        const minimumDate = bookingDateInput.min;
        if (selectedDate && minimumDate && selectedDate < minimumDate) {
            bookingDateInput.value = '';
            bookingDateWarning.style.display = 'block';
            bookingDateWarning.textContent = 'Tanggal acara terlalu dekat. Pengajuan wajib dilakukan minimal H-7 dari tanggal acara. Pilih tanggal ' + minimumDate + ' atau setelahnya.';
            updateSummarySchedule();
            syncStepsViewportHeight(false);
            return false;
        }
        bookingDateWarning.style.display = 'none';
        updateSummarySchedule();
        syncStepsViewportHeight(false);
        return true;
    }

    bookingDateInput.addEventListener('change', validateBookingDateSelection);
    bookingDateInput.addEventListener('input', validateBookingDateSelection);
    eventNameInput.addEventListener('input', updateSummaryInputs);
    organizationInput.addEventListener('input', updateSummaryInputs);

    suratInput.addEventListener('change', function () {
        const fileName = this.files && this.files[0] ? this.files[0].name : '';
        if (suratFileName) {
            suratFileName.textContent = fileName || 'Belum ada file dipilih';
            suratFileName.classList.toggle('has-file', Boolean(fileName));
        }
        toggleSummaryItem('rowFile', sumFile, fileName);
    });

    proposalInput.addEventListener('change', function () {
        const fileName = this.files && this.files[0] ? this.files[0].name : '';
        if (proposalFileName) {
            proposalFileName.textContent = fileName || 'Belum ada file dipilih';
            proposalFileName.classList.toggle('has-file', Boolean(fileName));
        }
        toggleSummaryItem('rowProposal', sumProposal, fileName);
    });

    function selectSession(card) {
        sessionCards.forEach(item => item.classList.remove('active'));
        card.classList.add('active');

        startTimeInput.value = card.dataset.start;
        endTimeInput.value = card.dataset.end;
        selectedSessionLabel = card.dataset.label;

        sessionError.style.display = 'none';
        updateSummarySchedule();
        syncStepsViewportHeight(false);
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

    /* MULTI-STEP WIZARD DENGAN TRANSISI TINGGI & SLIDE HALUS */
    let currentStep = 1;
    const totalSteps = 4;
    const stepsViewport = document.getElementById('wizardStepsViewport');
    const stepItems = document.querySelectorAll('.wizard-step-item');
    const stepPanels = document.querySelectorAll('.form-step-panel');
    const wizardNavFooter = document.getElementById('wizardNavFooter');
    const btnPrevStep = document.getElementById('btnPrevStep');
    const btnNextStep = document.getElementById('btnNextStep');
    const btnSubmitBooking = document.getElementById('btnSubmitBooking');
    let viewportResetTimer = null;

    function syncStepsViewportHeight(animate) {
        if (!stepsViewport) return;
        const activePanel = stepsViewport.querySelector('.form-step-panel.is-active');
        if (!activePanel) return;

        if (!animate) {
            stepsViewport.style.height = 'auto';
            return;
        }

        const startHeight = stepsViewport.getBoundingClientRect().height;
        stepsViewport.classList.add('is-animating');
        stepsViewport.style.height = startHeight + 'px';

        requestAnimationFrame(() => {
            const targetHeight = activePanel.offsetHeight;
            stepsViewport.style.height = targetHeight + 'px';

            clearTimeout(viewportResetTimer);
            viewportResetTimer = setTimeout(() => {
                stepsViewport.style.height = 'auto';
                stepsViewport.classList.remove('is-animating');
            }, 390);
        });
    }

    function validateStep(step) {
        if (step === 1) {
            if (!auditoriumSelect.value) {
                if (auditoriumError) auditoriumError.style.display = 'block';
                if (auditoriumSelectTrigger) auditoriumSelectTrigger.focus();
                syncStepsViewportHeight(false);
                return false;
            }
            if (!validateBookingDateSelection() || !bookingDateInput.value) {
                bookingDateInput.reportValidity();
                return false;
            }
            if (!startTimeInput.value || !endTimeInput.value) {
                sessionError.style.display = 'block';
                sessionError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                syncStepsViewportHeight(false);
                return false;
            }
            return true;
        }

        if (step === 3) {
            if (!eventNameInput.value.trim()) {
                eventNameInput.reportValidity();
                return false;
            }
            if (!organizationInput.value.trim()) {
                if (organizationError) organizationError.style.display = 'block';
                if (organizationSelectTrigger) organizationSelectTrigger.focus();
                syncStepsViewportHeight(false);
                return false;
            }
            return true;
        }

        return true;
    }

    function goToStep(targetStep, shouldAnimate = true) {
        if (targetStep < 1 || targetStep > totalSteps) return;
        closeAllGlassSelects();

        const direction = targetStep >= currentStep ? 'next' : 'prev';
        const isStepChanged = targetStep !== currentStep;
        currentStep = targetStep;

        if (shouldAnimate && isStepChanged && stepsViewport) {
            const startHeight = stepsViewport.getBoundingClientRect().height;
            stepsViewport.classList.add('is-animating');
            stepsViewport.style.height = startHeight + 'px';
        }

        let nextActivePanel = null;

        stepPanels.forEach(panel => {
            const panelStep = parseInt(panel.dataset.stepPanel, 10);
            const isTarget = panelStep === currentStep;
            panel.classList.remove('is-active', 'is-entering-next', 'is-entering-prev');

            if (isTarget) {
                panel.classList.add('is-active');
                if (shouldAnimate && isStepChanged) {
                    void panel.offsetWidth;
                    panel.classList.add(direction === 'next' ? 'is-entering-next' : 'is-entering-prev');
                }
                nextActivePanel = panel;
            }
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

        if (shouldAnimate && isStepChanged && stepsViewport && nextActivePanel) {
            requestAnimationFrame(() => {
                const targetHeight = nextActivePanel.offsetHeight;
                stepsViewport.style.height = targetHeight + 'px';

                clearTimeout(viewportResetTimer);
                viewportResetTimer = setTimeout(() => {
                    stepsViewport.style.height = 'auto';
                    stepsViewport.classList.remove('is-animating');
                    nextActivePanel.classList.remove('is-entering-next', 'is-entering-prev');
                }, 390);
            });
        } else if (stepsViewport) {
            stepsViewport.style.height = 'auto';
            stepsViewport.classList.remove('is-animating');
        }

        if (currentStep === 4) {
            updateSummaryInputs();
        }
    }

    btnNextStep.addEventListener('click', function () {
        if (validateStep(currentStep)) {
            goToStep(currentStep + 1, true);
            bookingForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });

    btnPrevStep.addEventListener('click', function () {
        goToStep(currentStep - 1, true);
        bookingForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    stepItems.forEach(item => {
        item.addEventListener('click', function () {
            const targetStep = parseInt(this.dataset.stepTarget, 10);
            if (targetStep === currentStep) return;
            if (targetStep < currentStep) {
                goToStep(targetStep, true);
                return;
            }
            for (let s = currentStep; s < targetStep; s++) {
                if (!validateStep(s)) return;
            }
            goToStep(targetStep, true);
        });
    });

    updateAuditoriumPreview();
    updateSummarySchedule();
    updateSummaryInputs();

    const initialWizardStep = Number(bookingForm.dataset.initialWizardStep || 1);
    goToStep(initialWizardStep, false);

    bookingForm.addEventListener('submit', function (event) {
        if (!auditoriumSelect.value) {
            event.preventDefault();
            goToStep(1, true);
            if (auditoriumError) auditoriumError.style.display = 'block';
            return;
        }
        if (!validateBookingDateSelection() || !bookingDateInput.value) {
            event.preventDefault();
            goToStep(1, true);
            bookingDateWarning.style.display = 'block';
            bookingDateWarning.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (!startTimeInput.value || !endTimeInput.value) {
            event.preventDefault();
            goToStep(1, true);
            sessionError.style.display = 'block';
            sessionError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (!organizationInput.value.trim()) {
            event.preventDefault();
            goToStep(3, true);
            if (organizationError) organizationError.style.display = 'block';
            if (organizationSelectTrigger) organizationSelectTrigger.focus();
        }
    });

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>

@endsection
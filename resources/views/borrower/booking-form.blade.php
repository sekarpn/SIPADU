@extends('layouts.panel')

@section('panel')

@php
    $user = auth()->user();
    $role = strtolower((string) data_get($user, 'role', 'mahasiswa'));
    $isEmployee = $role === 'pegawai';
    $routePrefix = $isEmployee ? 'pegawai' : 'borrower';

    $applicantName = data_get($user, 'name') ?: '-';
    $applicantIdLabel = $isEmployee ? 'NIP' : 'NIM';
    $applicantIdValue = data_get($user, 'nim_nip') ?: '-';
    $applicantEmail = data_get($user, 'email') ?: 'Belum diisi pada profil';
    $applicantPhone = data_get($user, 'phone')
        ?: (data_get($user, 'phone_number')
        ?: (data_get($user, 'no_telepon')
        ?: (data_get($user, 'no_hp') ?: 'Belum diisi pada profil')));

    $applicantAffiliationLabel = $isEmployee ? 'Unit / Biro' : 'Fakultas';
    $applicantAffiliationValue = $isEmployee
        ? (data_get($user, 'employee_unit') ?: 'Belum diisi pada profil')
        : (data_get($user, 'faculty') ?: 'Belum diisi pada profil');

    $applicantRoleDetailLabel = $isEmployee ? 'Jabatan' : 'Program Studi';
    $applicantRoleDetailValue = $isEmployee
        ? (data_get($user, 'position') ?: 'Belum diisi pada profil')
        : (data_get($user, 'study_program') ?: 'Belum diisi pada profil');

    $applicantSummaryRows = array_values(array_filter([
        [
            'label' => 'Nama Lengkap',
            'icon' => 'user',
            'text' => $applicantName,
        ],
        [
            'label' => $applicantIdLabel,
            'icon' => 'id-card',
            'text' => $applicantIdValue,
        ],
        [
            'label' => 'Email',
            'icon' => 'mail',
            'text' => $applicantEmail,
        ],
        [
            'label' => 'Nomor Telepon',
            'icon' => 'phone',
            'text' => $applicantPhone,
        ],
        [
            'label' => $applicantAffiliationLabel,
            'icon' => 'building',
            'text' => $applicantAffiliationValue,
        ],
        [
            'label' => $applicantRoleDetailLabel,
            'icon' => 'graduation-cap',
            'text' => $applicantRoleDetailValue,
        ],
    ], fn ($item) => trim((string) ($item['text'] ?? '')) !== ''));

    $activeDraftData = is_array($activeDraft ?? null) ? $activeDraft : [];

    $selectedAuditoriumId = (string) old('auditorium_id', $activeDraftData['auditorium_id'] ?? ($selected ?? ''));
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

    $selectedOrganization = (string) old('organization', $activeDraftData['organization'] ?? '');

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
        padding: clamp(4px, 1vw, 10px) clamp(2px, 0.8vw, 6px) clamp(28px, 4vw, 44px);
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
        margin: 0 0 clamp(18px, 2.4vw, 24px);
    }

    .bp-page-head h1 {
        margin: 0;
        font-size: clamp(20px, 2.4vw, 25px);
        font-weight: 800;
        letter-spacing: -.03em;
        line-height: 1.25;
        color: var(--bp-ink);
    }

    .bp-page-head p {
        margin: 6px 0 0;
        font-size: clamp(12.5px, 1.4vw, 13.5px);
        line-height: 1.55;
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
        gap: clamp(18px, 2.2vw, 26px);
    }

    /* LAYER 1: KONTAINER GLASS UTAMA */
    .booking-form-col {
        flex: 1 1 auto;
        min-width: 0;
        width: 100%;
        margin: 0;
        padding: clamp(16px, 2.2vw, 26px);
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
        padding: clamp(18px, 2.4vw, 26px);
        box-shadow: 0 4px 16px rgba(15, 23, 42, .04), inset 0 1px 0 rgba(255, 255, 255, .95);
        min-width: 0;
    }

    /* AREA STEPS DENGAN JARAK SEIMBANG */
    .bp-stepper-container {
        padding: clamp(16px, 2vw, 22px);
        margin-bottom: clamp(16px, 2vw, 22px);
    }

    .wizard-stepper {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        align-items: start;
        gap: 6px;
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
        padding: 4px 4px;
        cursor: pointer;
        font-family: inherit;
    }

    .wizard-step-item:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 21px;
        left: calc(50% + 20px);
        width: calc(100% - 40px);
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
        font-size: 11.5px;
        font-weight: 600;
        line-height: 1.32;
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
        gap: 10px 14px;
        margin-bottom: 22px;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--bp-line);
    }

    .step-panel-header h3 {
        margin: 0;
        font-size: clamp(15.5px, 1.8vw, 17px);
        font-weight: 800;
        color: var(--bp-ink);
        letter-spacing: -.015em;
    }

    .step-counter-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border: 1px solid rgba(217, 119, 6, .28);
        border-radius: 999px;
        background-color: #fef3c7;
        color: #92400e;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* GRID & JARAK ANTAR FIELD YANG LEGA (ANTI-DEMPET) */
    .form-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 22px;
        margin-bottom: 18px;
    }

    .form-grid-2:last-child {
        margin-bottom: 0;
    }

    .form-grid-2 .form-group {
        margin-bottom: 0;
    }

    .form-group {
        min-width: 0;
        margin-bottom: 18px;
    }

    .form-group:last-child {
        margin-bottom: 0;
    }

    .form-section-block {
        margin-top: 22px;
    }

    .booking-form label {
        display: block;
        margin: 0 0 8px;
        font-size: 12.5px;
        font-weight: 700;
        color: #20372a;
        line-height: 1.35;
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
        padding: 0 14px;
        border: 1px solid #dce5e0;
        border-radius: 9px;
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
        height: 46px;
    }

    .booking-form textarea {
        min-height: 112px;
        padding: 12px 14px;
        resize: vertical;
        line-height: 1.55;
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
        height: 46px;
        padding: 0 38px 0 14px;
        border-radius: 9px;
        border: 1px solid #dce5e0;
        background-color: #ffffff;
        color: #172b20;
        font-family: inherit;
        font-size: 13.5px;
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
        right: 13px;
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

    /* KARTU DATA PEMINJAM */
    .applicant-card {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 22px;
        padding: 20px 22px;
        background-color: rgba(244, 249, 246, .90);
        border: 1px solid #dce5e0;
        border-radius: 14px;
    }

    .applicant-item {
        min-width: 0;
    }

    .applicant-item small {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: var(--bp-subtle);
        margin-bottom: 4px;
    }

    .applicant-item strong {
        display: block;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--bp-ink);
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .applicant-profile-notice {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px 18px;
        flex-wrap: wrap;
        margin-top: 18px;
        padding: 15px 18px;
        border-radius: 12px;
        background-color: rgba(254, 243, 199, .72);
        border: 1px solid rgba(217, 119, 6, .28);
    }

    .applicant-profile-notice-text {
        flex: 1 1 240px;
        min-width: 0;
    }

    .applicant-profile-notice-text strong {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--bp-ink);
        margin-bottom: 3px;
    }

    .applicant-profile-notice-text span {
        display: block;
        font-size: 12px;
        color: var(--bp-muted);
        line-height: 1.5;
    }

    .btn-edit-profile-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        padding: 8px 16px;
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

    .btn-edit-profile-link span,
    .btn-edit-profile-link svg {
        white-space: nowrap;
        flex-shrink: 0;
    }

    .btn-edit-profile-link:hover {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    /* PILIHAN SESI: RESPONSIVE AUTO-FIT GRID */
    .session-help {
        color: var(--bp-subtle);
        font-size: 12px;
        margin: 0 0 14px;
        line-height: 1.5;
    }

    .session-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .session-card {
        position: relative;
        min-width: 0;
        min-height: 82px;
        border: 1.5px solid #dce5e0;
        border-radius: 12px;
        background-color: #ffffff;
        padding: 15px 14px;
        cursor: pointer;
        text-align: center;
        font-family: inherit;
        color: var(--bp-ink);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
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
        color: var(--bp-ink);
        white-space: nowrap;
        transition: color .22s var(--bp-ease);
    }

    .session-card span:not(.session-check) {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--bp-muted);
        white-space: nowrap;
        transition: color .22s var(--bp-ease);
    }

    .session-card.active strong,
    .session-card.active span:not(.session-check) {
        color: var(--bp-green);
    }

    .session-card .session-check {
        display: block;
        position: absolute;
        top: 10px;
        right: 10px;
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
        gap: 14px 18px;
        padding: 16px 18px;
        margin-bottom: 22px;
        background-color: rgba(254, 243, 199, .72);
        border: 1px solid rgba(217, 119, 6, .28);
        border-radius: 12px;
        flex-wrap: wrap;
    }

    .template-box-text {
        flex: 1 1 240px;
        min-width: 0;
    }

    .template-box-text strong {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: var(--bp-ink);
        margin-bottom: 3px;
    }

    .template-box-text span {
        display: block;
        font-size: 12px;
        color: var(--bp-muted);
        line-height: 1.5;
    }

    /* Tombol unduh template disamakan dengan tombol Perbaiki Profil */
    .btn-template {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        padding: 8px 16px;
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

    .btn-template span,
    .btn-template svg {
        white-space: nowrap;
        flex-shrink: 0;
    }

    .btn-template:hover {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    .upload-field-block + .upload-field-block {
        margin-top: 22px;
        padding-top: 22px;
        border-top: 1px solid var(--bp-line);
    }

    .letter-upload input[type="file"] {
        display: none;
    }

    .doc-upload-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin: 0 0 10px;
    }

    .doc-upload-label-row label {
        margin: 0 !important;
    }

    /* DROPZONE MIRIP HALAMAN DATA AUDITORIUM */
    .doc-aud-upload-zone {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 24px 20px;
        border: 1.5px dashed #3e9b6b !important;
        border-radius: 16px;
        background-color: #f2f8f4;
        color: #163626;
        cursor: pointer;
        user-select: none;
        width: 100%;
        min-width: 0;
        transition: background-color .2s ease, border-color .2s ease, box-shadow .2s ease, transform .15s ease;
    }

    .doc-aud-upload-zone:hover,
    .doc-aud-upload-zone:focus-visible {
        background-color: #e7f3ec;
        border-color: #237c4d !important;
        box-shadow: 0 4px 16px rgba(35, 124, 77, 0.08);
        outline: none;
    }

    .doc-aud-upload-zone.is-dragover {
        background-color: #dff1e7;
        border-color: #1b663f !important;
        box-shadow: 0 0 0 3px rgba(35, 124, 77, 0.18);
        transform: scale(0.995);
    }

    .doc-aud-upload-icon {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        background-color: #dcefe4;
        color: #237c4d;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 11px;
        flex-shrink: 0;
        transition: transform .2s ease, background-color .2s ease;
    }

    .doc-aud-upload-zone:hover .doc-aud-upload-icon {
        background-color: #cde7d8;
        transform: translateY(-2px);
    }

    .doc-aud-upload-text-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
    }

    .doc-aud-upload-title {
        font-size: 13px;
        font-weight: 700;
        color: #163626;
        line-height: 1.45;
    }

    .doc-aud-upload-title span {
        color: #237c4d;
        text-decoration: underline;
        text-underline-offset: 2px;
    }

    .doc-aud-upload-sub {
        margin-top: 5px;
        font-size: 11.5px;
        font-weight: 500;
        color: #566e60;
        line-height: 1.5;
    }

    .doc-upload-warning {
        display: none;
        margin-top: 10px;
        padding: 9px 12px;
        border-radius: 10px;
        background-color: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        font-size: 11.5px;
        font-weight: 600;
        line-height: 1.45;
    }

    /* TAMPILAN FILE TERUPLOAD DISAMAKAN DENGAN STEP RINGKASAN (TANPA PREVIEW DI STEP 4) */
    .doc-uploaded-inline {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 100%;
        max-width: 100%;
        padding: 10px 14px;
        border-radius: 10px;
        background-color: #ffffff;
        border: 1px solid #dce5e0;
        animation: cardRevealSmooth .24s var(--bp-ease);
    }

    .doc-uploaded-inline.is-visible {
        display: flex;
    }

    .doc-uploaded-meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        flex: 1 1 auto;
    }

    .doc-uploaded-pdf-icon {
        width: 18px;
        height: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: var(--bp-green);
    }

    .doc-uploaded-name {
        font-size: 13px;
        font-weight: 700;
        color: var(--bp-ink);
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .doc-uploaded-size {
        font-size: 11.5px;
        font-weight: 600;
        color: var(--bp-subtle);
        white-space: nowrap;
        flex-shrink: 0;
    }

    .doc-uploaded-remove {
        height: 30px;
        padding: 0 11px;
        border: 1px solid #fecaca;
        border-radius: 7px;
        background-color: #fef2f2;
        color: #b91c1c;
        font-family: inherit;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        cursor: pointer;
        transition: background-color .18s ease, color .18s ease, border-color .18s ease;
    }

    .doc-uploaded-remove span,
    .doc-uploaded-remove svg {
        white-space: nowrap;
        flex-shrink: 0;
    }

    .doc-uploaded-remove:hover {
        background-color: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    /* STEP 5: RINGKASAN PENGAJUAN LENGKAP */
    .review-sections-stack {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .review-group-card {
        padding: 16px 18px;
        border-radius: 13px;
        background-color: rgba(244, 249, 246, .85);
        border: 1px solid #dce5e0;
    }

    .review-group-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin: 0 0 12px;
        padding-bottom: 8px;
        border-bottom: 1px dashed var(--bp-line);
        font-size: 12.5px;
        font-weight: 800;
        color: var(--bp-green);
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .review-grid-rows {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 20px;
    }

    .review-field-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }

    .review-field-item.is-full {
        grid-column: 1 / -1;
    }

    .review-field-label {
        font-size: 11px;
        font-weight: 700;
        color: var(--bp-subtle);
    }

    .review-field-value {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 13px;
        font-weight: 700;
        color: var(--bp-ink);
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .review-field-value svg {
        width: 14px;
        height: 14px;
        color: var(--bp-green);
        flex-shrink: 0;
    }

    .review-preview-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        width: fit-content;
        max-width: 100%;
        min-width: 0;
        padding: 7px 12px;
        border-radius: 8px;
        border: 1px solid rgba(47, 125, 88, .35);
        background-color: #ffffff;
        color: var(--bp-green);
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
        flex-wrap: nowrap;
        overflow: hidden;
        cursor: pointer;
        text-align: left;
        transition: background-color .18s ease, color .18s ease, border-color .18s ease;
    }

    .review-preview-btn span:first-of-type {
        display: block;
        flex: 1 1 auto;
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .review-preview-btn svg {
        flex: 0 0 auto;
    }

    .review-preview-btn span:last-child {
        flex: 0 0 auto;
        font-size: 11.5px;
        white-space: nowrap;
    }

    #reviewSuratFileWrap,
    #reviewProposalFileWrap {
        min-width: 0;
        max-width: 100%;
    }

    .review-preview-btn:hover,
    .review-preview-btn:focus-visible {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff;
        outline: none;
    }

    /* Tombol dan nama file tetap satu baris, dengan elipsis pada layar sempit */
    .template-box,
    .applicant-profile-notice {
        min-width: 0;
    }

    .template-box-text,
    .applicant-profile-notice-text {
        min-width: 0;
    }

    @media (max-width: 600px) {
        .template-box,
        .applicant-profile-notice {
            align-items: flex-start;
        }

        .btn-template,
        .btn-edit-profile-link {
            max-width: 100%;
        }

        .review-preview-btn {
            max-width: 100%;
            padding: 7px 9px;
            gap: 5px;
            font-size: 11.5px;
        }

        .review-preview-btn span:last-child {
            font-size: 10px !important;
        }
    }

    @media (max-width: 380px) {
        .review-preview-btn {
            gap: 4px;
            padding: 6px 8px;
            font-size: 10.5px;
        }

        .review-preview-btn span:last-child {
            font-size: 9.5px !important;
        }
    }

    /* MODAL PREVIEW FILE PDF */
    .doc-preview-backdrop {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        background-color: rgba(12, 28, 19, 0.45);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity .26s ease, visibility .26s ease;
    }

    .doc-preview-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .doc-preview-modal {
        width: min(860px, 100%);
        height: min(86vh, 760px);
        background-color: #ffffff;
        border: 1px solid #e2ebe5;
        border-radius: 18px;
        box-shadow: 0 24px 64px rgba(15, 23, 42, 0.24);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transform: translateY(10px) scale(0.98);
        opacity: 0;
        transition: transform .28s var(--bp-ease), opacity .24s ease;
    }

    .doc-preview-backdrop.is-open .doc-preview-modal {
        transform: translateY(0) scale(1);
        opacity: 1;
    }

    .doc-preview-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 20px;
        border-bottom: 1px solid #ebf0ed;
        background-color: #ffffff;
        flex-shrink: 0;
    }

    .doc-preview-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .doc-preview-badge {
        padding: 3px 8px;
        border-radius: 6px;
        background-color: #fee2e2;
        color: #b91c1c;
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .doc-preview-title {
        margin: 0;
        font-size: 14.5px;
        font-weight: 800;
        color: #163626;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .doc-preview-close {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: 1px solid #dce5df;
        background-color: #f6f9f7;
        color: #163626;
        font-size: 14px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color .18s ease;
    }

    .doc-preview-close:hover {
        background-color: #e9f0ec;
    }

    .doc-preview-body {
        flex: 1 1 auto;
        min-height: 0;
        background-color: #f1f5f3;
        position: relative;
    }

    .doc-preview-frame {
        width: 100%;
        height: 100%;
        border: 0;
        display: block;
    }

    .submit-note-banner {
        margin: 18px 0 0;
        padding: 14px 16px;
        border-radius: 11px;
        background-color: #fef3c7;
        border: 1px solid rgba(217, 119, 6, .28);
        font-size: 12px;
        color: #92400e;
        line-height: 1.55;
    }

    .notice {
        margin: 8px 0 0;
        font-size: 11.5px;
        font-weight: 600;
        color: #b32e2e;
        line-height: 1.45;
    }

    /* FOOTER NAVIGASI STEP & TOMBOL RESPONSIF (TANPA WRAP TEKS DI DALAM TOMBOL) */
    .wizard-nav-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px 14px;
        margin-top: 24px;
        padding-top: 18px;
        border-top: 1px solid var(--bp-line);
    }

    .wizard-nav-footer.is-first-step {
        justify-content: flex-end;
    }

    .btn-wizard-prev {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 44px;
        padding: 0 18px;
        border-radius: 9px;
        border: 1px solid #dce5e0;
        background-color: #ffffff;
        color: var(--bp-muted);
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        transition:
            background-color .22s var(--bp-ease),
            color .22s var(--bp-ease),
            border-color .22s var(--bp-ease),
            transform .22s var(--bp-ease);
    }

    .btn-wizard-prev span,
    .btn-wizard-prev svg {
        white-space: nowrap;
        flex-shrink: 0;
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
        gap: 7px;
        min-height: 44px;
        padding: 0 22px;
        border-radius: 9px;
        border: 1px solid var(--bp-green-dark);
        background-color: var(--bp-green-mid);
        color: #ffffff;
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        transition:
            background-color .22s var(--bp-ease),
            transform .22s var(--bp-ease),
            box-shadow .22s var(--bp-ease);
    }

    .btn-wizard-next span,
    .btn-wizard-next svg,
    .btn-submit-booking span,
    .btn-submit-booking svg {
        white-space: nowrap;
        flex-shrink: 0;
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

    /* KOLOM KANAN: PREVIEW FOTO AUDITORIUM */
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
        flex: 0 0 clamp(300px, 29vw, 360px);
        width: clamp(300px, 29vw, 360px);
        max-width: 38%;
        opacity: 1;
        overflow: visible;
        pointer-events: auto;
        transform: translate3d(0, 0, 0);
    }

    .summary-sidebar-inner {
        width: 100%;
        min-width: 0;
        padding: clamp(14px, 1.6vw, 18px);
        border-radius: 20px;
        background-color: var(--bp-glass-base);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        border: var(--bp-border);
        box-shadow: var(--bp-shadow);
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .auditorium-preview {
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

    .preview-info {
        padding: 15px 16px 16px;
    }

    .preview-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px 8px;
        padding-bottom: 11px;
        margin-bottom: 11px;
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
        gap: 9px;
        padding-bottom: 11px;
        margin-bottom: 11px;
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
        margin-bottom: 8px;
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

    /* LAPTOP KECIL & TABLET BESAR (<= 1180px): SUSUNAN RAPI TANPA TERJEPIT */
    @media (max-width: 1180px) {
        .booking-layout,
        .booking-layout.has-sidebar {
            flex-direction: column;
            flex-wrap: wrap;
            gap: 20px;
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

    /* TABLET & LAYAR MENENGAH (<= 768px) */
    @media (max-width: 768px) {
        .form-grid-2,
        .review-grid-rows {
            grid-template-columns: 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .session-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
    }

    /* PONSEL / LAYAR KECIL (<= 600px) */
    @media (max-width: 600px) {
        .booking-page-wrapper {
            padding: 2px 0 28px;
        }

        .bp-page-head {
            margin-bottom: 16px;
        }

        .booking-form-col {
            padding: 14px;
            border-radius: 16px;
        }

        .bp-stepper-container {
            padding: 14px 8px;
            margin-bottom: 16px;
            border-radius: 14px;
        }

        .bp-glass-white-layer {
            padding: 15px;
            border-radius: 14px;
        }

        .step-panel-header {
            margin-bottom: 18px;
            padding-bottom: 12px;
        }

        .wizard-stepper {
            gap: 2px;
        }

        .wizard-step-item {
            padding: 2px;
        }

        .wizard-step-item:not(:last-child)::after {
            top: 15px;
            left: calc(50% + 14px);
            width: calc(100% - 26px);
        }

        .wizard-step-circle {
            width: 26px;
            height: 26px;
            font-size: 11px;
        }

        .wizard-step-circle .step-check-icon {
            width: 13px;
            height: 13px;
        }

        .wizard-step-label {
            margin-top: 5px;
            font-size: 9px;
            line-height: 1.2;
        }

        .applicant-card,
        .session-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .applicant-card {
            padding: 15px 16px;
        }

        .template-box,
        .applicant-profile-notice {
            padding: 14px 15px;
            gap: 12px;
        }

        .btn-template,
        .btn-edit-profile-link {
            width: auto;
            max-width: 100%;
            align-self: flex-start;
        }

        .doc-aud-upload-zone {
            padding: 20px 14px;
        }

        .doc-uploaded-inline {
            gap: 8px;
            padding: 10px 12px;
        }

        .doc-preview-backdrop {
            padding: 10px;
        }

        .doc-preview-modal {
            height: 88vh;
        }

        .wizard-nav-footer {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
            padding-top: 16px;
        }

        .wizard-nav-footer.is-first-step {
            justify-content: flex-end;
        }

        .btn-wizard-prev,
        .btn-wizard-next,
        .btn-submit-booking {
            min-height: 40px;
            padding: 0 14px;
            font-size: 12px;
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
            font-size: 8.5px;
        }

        .btn-wizard-prev,
        .btn-wizard-next,
        .btn-submit-booking {
            padding: 0 11px;
            font-size: 11.5px;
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
              data-user-id="{{ auth()->id() }}"
              data-draft-url="{{ route($routePrefix . '.booking.draft') }}"
              data-csrf-token="{{ csrf_token() }}"
              data-server-draft='@json($activeDraftData)'
              method="POST"
              action="{{ route($routePrefix . '.booking.store') }}"
              enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="draft_id" id="draftIdInput" value="{{ old('draft_id', $draftId ?? '') }}">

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
                        <span class="wizard-step-label">Data Peminjam</span>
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
                        <span class="wizard-step-label">Upload Dokumen</span>
                    </button>

                    <button type="button" class="wizard-step-item" data-step-target="5">
                        <span class="wizard-step-circle">
                            <span class="step-number">5</span>
                            <i data-lucide="check" class="step-check-icon"></i>
                        </span>
                        <span class="wizard-step-label">Ringkasan Pengajuan</span>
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
                            <span class="step-counter-pill">Langkah 1 dari 5</span>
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
                                            @endphp
                                            <button type="button"
                                                    class="glass-select-option {{ $isSelectedAud ? 'is-selected' : '' }}"
                                                    role="option"
                                                    aria-selected="{{ $isSelectedAud ? 'true' : 'false' }}"
                                                    data-value="{{ $a->id }}"
                                                    data-name="{{ $a->name }}"
                                                    data-image="{{ $imgUrl }}"
                                                    data-images='@json($collectedImages)'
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
                                <label for="bookingDateInput">Tanggal Kegiatan <span class="required-star">*</span></label>
                                <input
                                    type="date"
                                    name="booking_date"
                                    id="bookingDateInput"
                                    min="{{ $minBookingDate }}"
                                    value="{{ old('booking_date', $activeDraftData['booking_date'] ?? '') }}"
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

                        <div class="form-group form-section-block">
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

                            <input type="hidden" name="start_time" id="start_time" value="{{ old('start_time', $activeDraftData['start_time'] ?? '') }}">
                            <input type="hidden" name="end_time" id="end_time" value="{{ old('end_time', $activeDraftData['end_time'] ?? '') }}">

                            <p id="sessionError" class="notice" style="display:none;">
                                Silakan pilih salah satu sesi peminjaman.
                            </p>

                            @error('start_time') <p class="notice">{{ $message }}</p> @enderror
                            @error('end_time') <p class="notice">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- STEP 2: DATA PEMINJAM --}}
                    <div class="form-step-panel" data-step-panel="2">
                        <div class="step-panel-header">
                            <h3>Data Peminjam</h3>
                            <span class="step-counter-pill">Langkah 2 dari 5</span>
                        </div>

                        <div class="applicant-card">
                            <div class="applicant-item">
                                <small>Nama Lengkap</small>
                                <strong>{{ $applicantName }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>{{ $applicantIdLabel }}</small>
                                <strong>{{ $applicantIdValue }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>Email</small>
                                <strong>{{ $applicantEmail }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>Nomor Telepon</small>
                                <strong>{{ $applicantPhone }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>{{ $applicantAffiliationLabel }}</small>
                                <strong>{{ $applicantAffiliationValue }}</strong>
                            </div>
                            <div class="applicant-item">
                                <small>{{ $applicantRoleDetailLabel }}</small>
                                <strong>{{ $applicantRoleDetailValue }}</strong>
                            </div>
                        </div>

                        <div class="applicant-profile-notice">
                            <div class="applicant-profile-notice-text">
                                <strong>Data peminjam belum sesuai?</strong>
                                <span>Jika terdapat kesalahan pada data diri diatas, silakan perbaiki di halaman profil.</span>
                            </div>
                            <a href="{{ route($routePrefix . '.profile') }}" class="btn-edit-profile-link">
                                <i data-lucide="user-pen" style="width:14px;height:14px;"></i>
                                <span>Perbaiki Profil</span>
                            </a>
                        </div>
                    </div>

                    {{-- STEP 3: INFORMASI KEGIATAN --}}
                    <div class="form-step-panel" data-step-panel="3">
                        <div class="step-panel-header">
                            <h3>Informasi Kegiatan</h3>
                            <span class="step-counter-pill">Langkah 3 dari 5</span>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="eventNameInput">Nama Kegiatan <span class="required-star">*</span></label>
                                <input type="text" name="event_name" id="eventNameInput" value="{{ old('event_name', $activeDraftData['event_name'] ?? '') }}" placeholder="Contoh: Seminar Nasional Teknologi" required>
                                @error('event_name')
                                    <p class="notice">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label id="labelOrganizationSelect">{{ $isEmployee ? 'Unit Kerja / Organisasi' : 'Organisasi Mahasiswa (Ormawa)' }} <span class="required-star">*</span></label>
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
                            <textarea name="event_description" id="eventDescriptionInput" rows="4" placeholder="Jelaskan secara singkat tujuan dan rangkaian kegiatan...">{{ old('event_description', $activeDraftData['event_description'] ?? '') }}</textarea>
                            @error('event_description')
                                <p class="notice">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- STEP 4: PENANGGUNG JAWAB & DOKUMEN --}}
                    <div class="form-step-panel" data-step-panel="4">
                        <div class="step-panel-header">
                            <h3>Upload Dokumen Surat &amp; Proposal</h3>
                            <span class="step-counter-pill">Langkah 4 dari 5</span>
                        </div>

                        <div class="letter-upload">
                            <div class="template-box">
                                <div class="template-box-text">
                                    <strong>Belum punya format Surat Peminjaman?</strong>
                                    <span>Unduh template surat peminjaman resmi UPNVJ disini!</span>
                                </div>
                                <a
                                    href="https://docs.google.com/document/d/16iRJXhMFEUNlwXjZ417tB1h7EGl6KCp3GBWgR7t_7Ts/edit?usp=sharing"
                                    class="btn-template"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <i data-lucide="download" style="width:14px;height:14px;"></i>
                                    <span>Download Template Surat</span>
                                </a>
                            </div>

                            {{-- BLOK 1: SURAT PEMINJAMAN --}}
                            <div class="upload-field-block">
                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label for="surat_number">Nomor Surat <span class="required-star">*</span></label>
                                        <input type="text" name="surat_number" id="surat_number" value="{{ old('surat_number', $activeDraftData['surat_number'] ?? '') }}" placeholder="Nomor surat resmi" required>
                                        @error('surat_number') <p class="notice">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="form-group">
                                        <label for="surat_date">Tanggal Surat <span class="required-star">*</span></label>
                                        <input type="date" name="surat_date" id="surat_date" value="{{ old('surat_date', $activeDraftData['surat_date'] ?? '') }}" required>
                                        @error('surat_date') <p class="notice">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="doc-upload-label-row">
                                    <label for="surat">Upload Surat Peminjaman (PDF) <span class="required-star">*</span></label>
                                </div>

                                <input type="file" name="surat" id="surat" accept=".pdf,application/pdf" required>

                                <div class="doc-aud-upload-zone"
                                     id="suratDropzone"
                                     role="button"
                                     tabindex="0"
                                     aria-label="Unggah Surat Peminjaman PDF">
                                    <div class="doc-aud-upload-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="17 8 12 3 7 8"/>
                                            <line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                    </div>
                                    <div class="doc-aud-upload-text-wrap">
                                        <div class="doc-aud-upload-title">Seret &amp; lepas surat di sini, atau <span>pilih file</span></div>
                                        <div class="doc-aud-upload-sub">Unggah 1 file surat peminjaman resmi, maksimal 5 MB (PDF)</div>
                                    </div>
                                </div>

                                <div class="doc-uploaded-inline" id="suratUploadedCard">
                                    <div class="doc-uploaded-meta">
                                        <span class="doc-uploaded-pdf-icon" aria-hidden="true">
                                            <i data-lucide="file-text" style="width:16px;height:16px;"></i>
                                        </span>
                                        <span class="doc-uploaded-name" id="suratFileName">-</span>
                                        <span class="doc-uploaded-size" id="suratFileSize">-</span>
                                    </div>
                                    <button type="button"
                                            class="doc-uploaded-remove"
                                            id="suratRemoveBtn"
                                            title="Hapus file surat"
                                            aria-label="Hapus file surat">
                                        <span>Hapus</span>
                                    </button>
                                </div>

                                <div class="doc-upload-warning" id="suratWarning"></div>
                                @error('surat') <p class="notice">{{ $message }}</p> @enderror
                            </div>

                            {{-- BLOK 2: PROPOSAL KEGIATAN --}}
                            <div class="upload-field-block">
                                <div class="doc-upload-label-row">
                                    <label for="proposal">Upload Proposal Kegiatan (PDF) <span class="required-star">*</span></label>
                                </div>

                                <input type="file" name="proposal" id="proposal" accept=".pdf,application/pdf" required>

                                <div class="doc-aud-upload-zone"
                                     id="proposalDropzone"
                                     role="button"
                                     tabindex="0"
                                     aria-label="Unggah Proposal Kegiatan PDF">
                                    <div class="doc-aud-upload-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="17 8 12 3 7 8"/>
                                            <line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                    </div>
                                    <div class="doc-aud-upload-text-wrap">
                                        <div class="doc-aud-upload-title">Seret &amp; lepas proposal di sini, atau <span>pilih file</span></div>
                                        <div class="doc-aud-upload-sub">Unggah 1 file proposal kegiatan, maksimal 5 MB (PDF)</div>
                                    </div>
                                </div>

                                <div class="doc-uploaded-inline" id="proposalUploadedCard">
                                    <div class="doc-uploaded-meta">
                                        <span class="doc-uploaded-pdf-icon" aria-hidden="true">
                                            <i data-lucide="file-text" style="width:16px;height:16px;"></i>
                                        </span>
                                        <span class="doc-uploaded-name" id="proposalFileName">-</span>
                                        <span class="doc-uploaded-size" id="proposalFileSize">-</span>
                                    </div>
                                    <button type="button"
                                            class="doc-uploaded-remove"
                                            id="proposalRemoveBtn"
                                            title="Hapus file proposal"
                                            aria-label="Hapus file proposal">
                                        <span>Hapus</span>
                                    </button>
                                </div>

                                <div class="doc-upload-warning" id="proposalWarning"></div>
                                @error('proposal') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- STEP 5: RINGKASAN PENGAJUAN (SEMUA DATA PENGAJUAN) --}}
                    <div class="form-step-panel" data-step-panel="5">
                        <div class="step-panel-header">
                            <h3>Ringkasan Pengajuan</h3>
                            <span class="step-counter-pill">Langkah 5 dari 5</span>
                        </div>

                        <div class="review-sections-stack">
                            {{-- BAGIAN 1: INFORMASI PEMINJAMAN --}}
                            <div class="review-group-card">
                                <div class="review-group-title">
                                    <span>1. Informasi Peminjaman</span>
                                </div>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Auditorium</span>
                                        <span class="review-field-value">
                                            <i data-lucide="building-2"></i>
                                            <span id="reviewAuditorium">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Tanggal Kegiatan</span>
                                        <span class="review-field-value">
                                            <i data-lucide="calendar"></i>
                                            <span id="reviewBookingDate">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item is-full">
                                        <span class="review-field-label">Sesi Peminjaman</span>
                                        <span class="review-field-value">
                                            <i data-lucide="clock"></i>
                                            <span id="reviewSession">-</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- BAGIAN 2: DATA PEMINJAM --}}
                            <div class="review-group-card">
                                <div class="review-group-title">
                                    <span>2. Data Pemohon</span>
                                </div>
                                <div class="review-grid-rows">
                                    @foreach($applicantSummaryRows as $row)
                                        <div class="review-field-item">
                                            <span class="review-field-label">{{ $row['label'] }}</span>
                                            <span class="review-field-value">
                                                <i data-lucide="{{ $row['icon'] }}"></i>
                                                <span>{{ $row['text'] }}</span>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- BAGIAN 3: INFORMASI KEGIATAN --}}
                            <div class="review-group-card">
                                <div class="review-group-title">
                                    <span>3. Informasi Kegiatan</span>
                                </div>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Nama Kegiatan</span>
                                        <span class="review-field-value">
                                            <i data-lucide="sparkles"></i>
                                            <span id="reviewEventName">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">{{ $isEmployee ? 'Unit Kerja / Organisasi' : 'Organisasi Mahasiswa (Ormawa)' }}</span>
                                        <span class="review-field-value">
                                            <i data-lucide="users"></i>
                                            <span id="reviewOrganization">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item is-full">
                                        <span class="review-field-label">Deskripsi Kegiatan</span>
                                        <span class="review-field-value" style="font-weight:600;">
                                            <i data-lucide="align-left"></i>
                                            <span id="reviewEventDescription">-</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- BAGIAN 4: DOKUMEN SURAT & PROPOSAL --}}
                            <div class="review-group-card">
                                <div class="review-group-title">
                                    <span>4. Dokumen Surat &amp; Proposal</span>
                                </div>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Nomor Surat</span>
                                        <span class="review-field-value">
                                            <i data-lucide="hash"></i>
                                            <span id="reviewSuratNumber">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Tanggal Surat</span>
                                        <span class="review-field-value">
                                            <i data-lucide="calendar-check"></i>
                                            <span id="reviewSuratDate">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Berkas Surat (PDF)</span>
                                        <div id="reviewSuratFileWrap">
                                            <button type="button"
                                                    class="review-preview-btn"
                                                    id="reviewSuratPreviewBtn"
                                                    style="display:none;">
                                                <i data-lucide="file-text" style="width:14px;height:14px;"></i>
                                                <span id="reviewSuratFileName">-</span>
                                                <span id="reviewSuratFileSize" style="font-size:11.5px;opacity:.8;"></span>
                                            </button>
                                            <span class="review-field-value" id="reviewSuratFileEmpty">Belum diunggah</span>
                                        </div>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Proposal Kegiatan (PDF)</span>
                                        <div id="reviewProposalFileWrap">
                                            <button type="button"
                                                    class="review-preview-btn"
                                                    id="reviewProposalPreviewBtn"
                                                    style="display:none;">
                                                <i data-lucide="file-text" style="width:14px;height:14px;"></i>
                                                <span id="reviewProposalFileName">-</span>
                                                <span id="reviewProposalFileSize" style="font-size:11.5px;opacity:.8;"></span>
                                            </button>
                                            <span class="review-field-value" id="reviewProposalFileEmpty">Belum diunggah</span>
                                        </div>
                                    </div>
                                </div>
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

        {{-- KOLOM KANAN: PREVIEW FOTO AUDITORIUM --}}
        <aside class="booking-summary-col" id="summarySidebar">
            <div class="summary-sidebar-inner">

                {{-- KARTU FOTO & DETAIL AUDITORIUM DIPILIH --}}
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

            </div>
        </aside>

    </div>

    {{-- MODAL PREVIEW DOKUMEN PDF --}}
    <div class="doc-preview-backdrop" id="docPreviewModal" role="dialog" aria-modal="true" aria-labelledby="docPreviewModalTitle">
        <div class="doc-preview-modal">
            <div class="doc-preview-header">
                <div class="doc-preview-title-wrap">
                    <span class="doc-preview-badge">PDF</span>
                    <h4 class="doc-preview-title" id="docPreviewModalTitle">Preview Dokumen</h4>
                </div>
                <button type="button" class="doc-preview-close" id="docPreviewCloseBtn" title="Tutup Preview">✕</button>
            </div>
            <div class="doc-preview-body">
                <iframe class="doc-preview-frame" id="docPreviewFrame" title="Preview Dokumen PDF"></iframe>
            </div>
        </div>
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
                <a href="{{ route($routePrefix . '.profile') }}" class="profile-required-button">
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
                white-space: nowrap;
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
    const eventDescriptionInput = document.getElementById('eventDescriptionInput');
    const suratNumberInput = document.getElementById('surat_number');
    const suratDateInput = document.getElementById('surat_date');

    const summarySidebar = document.getElementById('summarySidebar');
    const auditoriumPreviewCard = document.getElementById('auditoriumPreviewCard');

    const reviewAuditorium = document.getElementById('reviewAuditorium');
    const reviewBookingDate = document.getElementById('reviewBookingDate');
    const reviewSession = document.getElementById('reviewSession');
    const reviewEventName = document.getElementById('reviewEventName');
    const reviewOrganization = document.getElementById('reviewOrganization');
    const reviewEventDescription = document.getElementById('reviewEventDescription');
    const reviewSuratNumber = document.getElementById('reviewSuratNumber');
    const reviewSuratDate = document.getElementById('reviewSuratDate');
    const reviewSuratPreviewBtn = document.getElementById('reviewSuratPreviewBtn');
    const reviewSuratFileName = document.getElementById('reviewSuratFileName');
    const reviewSuratFileSize = document.getElementById('reviewSuratFileSize');
    const reviewSuratFileEmpty = document.getElementById('reviewSuratFileEmpty');
    const reviewProposalPreviewBtn = document.getElementById('reviewProposalPreviewBtn');
    const reviewProposalFileName = document.getElementById('reviewProposalFileName');
    const reviewProposalFileSize = document.getElementById('reviewProposalFileSize');
    const reviewProposalFileEmpty = document.getElementById('reviewProposalFileEmpty');

    const previewSlidesTrack = document.getElementById('previewSlidesTrack');
    const previewSlideDots = document.getElementById('previewSlideDots');
    const previewFallback = document.getElementById('previewFallback');
    const previewName = document.getElementById('previewName');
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
    let currentStep = 1;
    let suratPreviewMeta = { url: null, name: '', size: '' };
    let proposalPreviewMeta = { url: null, name: '', size: '' };

    function formatDisplayDate(rawDate) {
        if (!rawDate) return '';
        const parts = rawDate.split('-');
        if (parts.length !== 3) return rawDate;
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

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

    function applyGlassSelectValue(selectRoot, newValue) {
        if (!selectRoot) return;
        const selectType = selectRoot.dataset.glassSelect || '';
        const trigger = selectRoot.querySelector('[data-glass-trigger]');
        const menu = selectRoot.querySelector('[data-glass-menu]');
        const hiddenInput = selectRoot.querySelector('[data-glass-input]');
        const labelEl = selectRoot.querySelector('[data-glass-label]');

        if (!trigger || !menu) return;

        const targetOption = newValue
            ? menu.querySelector('.glass-select-option[data-value="' + CSS.escape(String(newValue)) + '"]')
            : null;

        const finalVal = targetOption ? (targetOption.dataset.value || '') : '';
        const finalText = targetOption
            ? (targetOption.dataset.name || targetOption.textContent.trim())
            : (trigger.dataset.placeholder || '-- Pilih opsi --');

        if (hiddenInput) hiddenInput.value = finalVal;
        if (labelEl) {
            labelEl.textContent = finalText;
            trigger.classList.toggle('is-placeholder', !finalVal);
        }

        menu.querySelectorAll('.glass-select-option').forEach(function (opt) {
            const isMatch = opt === targetOption;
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
            selectedAuditoriumOptionEl = targetOption;
            if (finalVal && auditoriumError) auditoriumError.style.display = 'none';
            updateAuditoriumPreview();
        } else if (selectType === 'organization') {
            if (finalVal && organizationError) organizationError.style.display = 'none';
            updateReviewPanel();
        }
    }

    document.querySelectorAll('[data-glass-select]').forEach(function (selectRoot) {
        const selectType = selectRoot.dataset.glassSelect || '';
        const trigger = selectRoot.querySelector('[data-glass-trigger]');
        const menu = selectRoot.querySelector('[data-glass-menu]');
        const hiddenInput = selectRoot.querySelector('[data-glass-input]');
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

            applyGlassSelectValue(selectRoot, option.dataset.value || '');
            scheduleAutoSaveDraft();

            closeAllGlassSelects();
            trigger.focus();
        });
    });

    document.addEventListener('click', function () {
        closeAllGlassSelects();
    });

    function refreshSidebarVisibility() {
        const hasAuditoriumPreview = auditoriumPreviewCard && auditoriumPreviewCard.style.display === 'block';
        if (hasAuditoriumPreview) {
            bookingLayout.classList.add('has-sidebar');
            summarySidebar.classList.add('is-visible');
        } else {
            bookingLayout.classList.remove('has-sidebar');
            summarySidebar.classList.remove('is-visible');
        }
    }

    function updateReviewPanel() {
        const audName = (auditoriumSelect.value && selectedAuditoriumOptionEl)
            ? (selectedAuditoriumOptionEl.dataset.name || '-')
            : '-';
        const formattedDate = formatDisplayDate(bookingDateInput ? bookingDateInput.value : '') || '-';
        const start = startTimeInput ? startTimeInput.value : '';
        const end = endTimeInput ? endTimeInput.value : '';
        const sessionText = (start && end)
            ? (selectedSessionLabel ? `${selectedSessionLabel} (${start} - ${end})` : `${start} - ${end}`)
            : '-';

        if (reviewAuditorium) reviewAuditorium.textContent = audName;
        if (reviewBookingDate) reviewBookingDate.textContent = formattedDate;
        if (reviewSession) reviewSession.textContent = sessionText;

        const evName = eventNameInput ? eventNameInput.value.trim() : '';
        const orgName = organizationInput ? organizationInput.value.trim() : '';
        const evDesc = eventDescriptionInput ? eventDescriptionInput.value.trim() : '';
        const suratNum = suratNumberInput ? suratNumberInput.value.trim() : '';
        const suratDt = suratDateInput ? formatDisplayDate(suratDateInput.value) : '';

        if (reviewEventName) reviewEventName.textContent = evName || '-';
        if (reviewOrganization) reviewOrganization.textContent = orgName || '-';
        if (reviewEventDescription) reviewEventDescription.textContent = evDesc || '-';
        if (reviewSuratNumber) reviewSuratNumber.textContent = suratNum || '-';
        if (reviewSuratDate) reviewSuratDate.textContent = suratDt || '-';

        if (reviewSuratPreviewBtn && reviewSuratFileEmpty) {
            if (suratPreviewMeta.url && suratPreviewMeta.name) {
                reviewSuratFileName.textContent = suratPreviewMeta.name;
                reviewSuratFileSize.textContent = suratPreviewMeta.size;
                reviewSuratPreviewBtn.style.display = 'inline-flex';
                reviewSuratFileEmpty.style.display = 'none';
            } else {
                reviewSuratPreviewBtn.style.display = 'none';
                reviewSuratFileEmpty.style.display = 'inline-flex';
            }
        }

        if (reviewProposalPreviewBtn && reviewProposalFileEmpty) {
            if (proposalPreviewMeta.url && proposalPreviewMeta.name) {
                reviewProposalFileName.textContent = proposalPreviewMeta.name;
                reviewProposalFileSize.textContent = proposalPreviewMeta.size;
                reviewProposalPreviewBtn.style.display = 'inline-flex';
                reviewProposalFileEmpty.style.display = 'none';
            } else {
                reviewProposalPreviewBtn.style.display = 'none';
                reviewProposalFileEmpty.style.display = 'inline-flex';
            }
        }
    }

    function updateAuditoriumPreview() {
        if (!auditoriumSelect.value || !selectedAuditoriumOptionEl) {
            stopAuditoriumSlideshow();
            auditoriumPreviewCard.style.display = 'none';
            if (previewSlidesTrack) previewSlidesTrack.innerHTML = '';
            if (previewFallback) previewFallback.style.display = 'none';
            refreshSidebarVisibility();
            updateReviewPanel();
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
        refreshSidebarVisibility();
        updateReviewPanel();
    }

    function validateBookingDateSelection() {
        const selectedDate = bookingDateInput.value;
        const minimumDate = bookingDateInput.min;
        if (selectedDate && minimumDate && selectedDate < minimumDate) {
            bookingDateInput.value = '';
            bookingDateWarning.style.display = 'block';
            bookingDateWarning.textContent = 'Tanggal acara terlalu dekat. Pengajuan wajib dilakukan minimal H-7 dari tanggal acara. Pilih tanggal ' + minimumDate + ' atau setelahnya.';
            updateReviewPanel();
            syncStepsViewportHeight(false);
            return false;
        }
        bookingDateWarning.style.display = 'none';
        updateReviewPanel();
        syncStepsViewportHeight(false);
        return true;
    }

    bookingDateInput.addEventListener('change', validateBookingDateSelection);
    bookingDateInput.addEventListener('input', validateBookingDateSelection);
    eventNameInput.addEventListener('input', updateReviewPanel);
    organizationInput.addEventListener('input', updateReviewPanel);
    eventDescriptionInput?.addEventListener('input', updateReviewPanel);
    suratNumberInput?.addEventListener('input', updateReviewPanel);
    suratDateInput?.addEventListener('change', updateReviewPanel);
    suratDateInput?.addEventListener('input', updateReviewPanel);

    /* STEP 4 & STEP 5: SINGLE-FILE PDF UPLOAD + PREVIEW MODAL DI STEP 5 */
    const DOC_MAX_BYTES = 5 * 1024 * 1024;
    const docPreviewModal = document.getElementById('docPreviewModal');
    const docPreviewModalTitle = document.getElementById('docPreviewModalTitle');
    const docPreviewFrame = document.getElementById('docPreviewFrame');
    const docPreviewCloseBtn = document.getElementById('docPreviewCloseBtn');

    if (docPreviewModal) {
        document.body.appendChild(docPreviewModal);
    }

    function formatDocFileSize(bytes) {
        if (!bytes || bytes <= 0) return '0 KB';
        if (bytes < 1024 * 1024) {
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function openDocPreviewModal(fileUrl, titleText) {
        if (!docPreviewModal || !docPreviewFrame || !fileUrl) return;
        if (docPreviewModalTitle) docPreviewModalTitle.textContent = titleText || 'Preview Dokumen PDF';
        docPreviewFrame.src = fileUrl;
        docPreviewModal.classList.add('is-open');
    }

    function closeDocPreviewModal() {
        if (!docPreviewModal) return;
        docPreviewModal.classList.remove('is-open');
        if (docPreviewFrame) {
            setTimeout(() => {
                if (!docPreviewModal.classList.contains('is-open')) {
                    docPreviewFrame.src = 'about:blank';
                }
            }, 260);
        }
    }

    docPreviewCloseBtn?.addEventListener('click', closeDocPreviewModal);
    docPreviewModal?.addEventListener('click', function (e) {
        if (e.target === docPreviewModal) {
            closeDocPreviewModal();
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && docPreviewModal?.classList.contains('is-open')) {
            closeDocPreviewModal();
        }
    });

    reviewSuratPreviewBtn?.addEventListener('click', function () {
        if (suratPreviewMeta.url) {
            openDocPreviewModal(suratPreviewMeta.url, suratPreviewMeta.name || 'Berkas Surat (PDF)');
        }
    });

    reviewProposalPreviewBtn?.addEventListener('click', function () {
        if (proposalPreviewMeta.url) {
            openDocPreviewModal(proposalPreviewMeta.url, proposalPreviewMeta.name || 'Proposal Kegiatan (PDF)');
        }
    });

    function setupSinglePdfUploader(config) {
        const inputEl = document.getElementById(config.inputId);
        const dropzoneEl = document.getElementById(config.dropzoneId);
        const uploadedCardEl = document.getElementById(config.uploadedCardId);
        const fileNameEl = document.getElementById(config.fileNameId);
        const fileSizeEl = document.getElementById(config.fileSizeId);
        const removeBtnEl = document.getElementById(config.removeBtnId);
        const warningEl = document.getElementById(config.warningId);

        if (!inputEl || !dropzoneEl || !uploadedCardEl) return;

        let currentObjectUrl = null;
        let currentFileName = '';

        function revokeCurrentUrl() {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
        }

        function showWarning(msg) {
            if (!warningEl) return;
            if (msg) {
                warningEl.style.display = 'block';
                warningEl.textContent = msg;
            } else {
                warningEl.style.display = 'none';
                warningEl.textContent = '';
            }
            syncStepsViewportHeight(false);
        }

        function setSingleFile(file) {
            if (!file) return;

            const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
            if (!isPdf) {
                inputEl.value = '';
                showWarning('Format file harus PDF (.pdf).');
                return;
            }

            if (file.size > DOC_MAX_BYTES) {
                inputEl.value = '';
                showWarning('Ukuran file "' + file.name + '" melebihi batas maksimal 5 MB.');
                return;
            }

            showWarning('');
            revokeCurrentUrl();

            const dt = new DataTransfer();
            dt.items.add(file);
            inputEl.files = dt.files;

            const formattedSize = '(' + formatDocFileSize(file.size) + ')';
            currentFileName = file.name;
            currentObjectUrl = URL.createObjectURL(file);

            if (config.docType === 'surat') {
                suratPreviewMeta = { url: currentObjectUrl, name: currentFileName, size: formattedSize };
            } else if (config.docType === 'proposal') {
                proposalPreviewMeta = { url: currentObjectUrl, name: currentFileName, size: formattedSize };
            }

            if (fileNameEl) {
                fileNameEl.textContent = file.name;
                fileNameEl.title = file.name;
            }
            if (fileSizeEl) fileSizeEl.textContent = formattedSize;

            dropzoneEl.style.display = 'none';
            uploadedCardEl.classList.add('is-visible');

            updateReviewPanel();
            syncStepsViewportHeight(false);
        }

        function clearSingleFile() {
            revokeCurrentUrl();
            currentFileName = '';
            inputEl.value = '';
            showWarning('');

            if (config.docType === 'surat') {
                suratPreviewMeta = { url: null, name: '', size: '' };
            } else if (config.docType === 'proposal') {
                proposalPreviewMeta = { url: null, name: '', size: '' };
            }

            if (fileNameEl) {
                fileNameEl.textContent = '-';
                fileNameEl.removeAttribute('title');
            }
            if (fileSizeEl) fileSizeEl.textContent = '-';

            uploadedCardEl.classList.remove('is-visible');
            dropzoneEl.style.display = 'flex';

            updateReviewPanel();
            syncStepsViewportHeight(false);
        }

        dropzoneEl.addEventListener('click', function () {
            inputEl.click();
        });

        dropzoneEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                inputEl.click();
            }
        });

        ['dragenter', 'dragover'].forEach(evtName => {
            dropzoneEl.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzoneEl.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend'].forEach(evtName => {
            dropzoneEl.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (!dropzoneEl.contains(e.relatedTarget)) {
                    dropzoneEl.classList.remove('is-dragover');
                }
            });
        });

        dropzoneEl.addEventListener('drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropzoneEl.classList.remove('is-dragover');
            const files = e.dataTransfer?.files;
            if (files && files.length > 0) {
                setSingleFile(files[0]);
            }
        });

        inputEl.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                setSingleFile(this.files[0]);
            }
        });

        removeBtnEl?.addEventListener('click', function (e) {
            e.stopPropagation();
            clearSingleFile();
        });
    }

    setupSinglePdfUploader({
        inputId: 'surat',
        dropzoneId: 'suratDropzone',
        uploadedCardId: 'suratUploadedCard',
        fileNameId: 'suratFileName',
        fileSizeId: 'suratFileSize',
        removeBtnId: 'suratRemoveBtn',
        warningId: 'suratWarning',
        docType: 'surat',
    });

    setupSinglePdfUploader({
        inputId: 'proposal',
        dropzoneId: 'proposalDropzone',
        uploadedCardId: 'proposalUploadedCard',
        fileNameId: 'proposalFileName',
        fileSizeId: 'proposalFileSize',
        removeBtnId: 'proposalRemoveBtn',
        warningId: 'proposalWarning',
        docType: 'proposal',
    });

    function selectSession(card) {
        sessionCards.forEach(item => item.classList.remove('active'));
        card.classList.add('active');

        startTimeInput.value = card.dataset.start;
        endTimeInput.value = card.dataset.end;
        selectedSessionLabel = card.dataset.label;

        sessionError.style.display = 'none';
        updateReviewPanel();
        syncStepsViewportHeight(false);
    }

    sessionCards.forEach(card => {
        card.addEventListener('click', function () {
            selectSession(this);
            scheduleAutoSaveDraft();
        });
    });

    function syncSessionCardFromInputs() {
        const startVal = startTimeInput.value;
        const endVal = endTimeInput.value;
        if (startVal && endVal) {
            const matchedCard = Array.from(sessionCards).find(card =>
                card.dataset.start === startVal && card.dataset.end === endVal
            );
            if (matchedCard) selectSession(matchedCard);
        }
    }

    syncSessionCardFromInputs();

    /* AUTO-SAVE DRAFT OFFLINE-FIRST (LOCALSTORAGE) + SYNC KE SERVER */
    const userId = bookingForm?.dataset.userId || '';
    const draftEndpoint = bookingForm?.dataset.draftUrl || '';
    const csrfToken = bookingForm?.dataset.csrfToken || '';
    const storageKey = `sipadu_booking_drafts_user_${userId}`;
    const draftIdInput = document.getElementById('draftIdInput');

    const urlParams = new URLSearchParams(window.location.search);
    const requestedDraftId = urlParams.get('draft_id') || (draftIdInput ? draftIdInput.value : '');
    let currentDraftId = requestedDraftId || ('draft_' + Date.now());
    let isSubmittingBooking = false;
    let serverSyncTimer = null;

    if (draftIdInput) {
        draftIdInput.value = currentDraftId;
    }

    function readLocalDrafts() {
        try {
            const raw = localStorage.getItem(storageKey);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (err) {
            return [];
        }
    }

    function writeLocalDrafts(list) {
        try {
            localStorage.setItem(storageKey, JSON.stringify(list));
        } catch (err) {}
    }

    function restoreDraftFields(draftObj) {
        if (!draftObj || typeof draftObj !== 'object') return;

        if (draftObj.auditorium_id) {
            const audSelectEl = document.querySelector('[data-glass-select="auditorium"]');
            applyGlassSelectValue(audSelectEl, draftObj.auditorium_id);
        }

        if (draftObj.booking_date && bookingDateInput) {
            bookingDateInput.value = draftObj.booking_date;
            validateBookingDateSelection();
        }

        if (draftObj.start_time && draftObj.end_time && startTimeInput && endTimeInput) {
            startTimeInput.value = draftObj.start_time;
            endTimeInput.value = draftObj.end_time;
            syncSessionCardFromInputs();
        }

        if (draftObj.event_name && eventNameInput) {
            eventNameInput.value = draftObj.event_name;
        }

        if (draftObj.organization) {
            const orgSelectEl = document.querySelector('[data-glass-select="organization"]');
            applyGlassSelectValue(orgSelectEl, draftObj.organization);
        }

        if (draftObj.event_description && eventDescriptionInput) {
            eventDescriptionInput.value = draftObj.event_description;
        }

        if (draftObj.surat_number && suratNumberInput) {
            suratNumberInput.value = draftObj.surat_number;
        }

        if (draftObj.surat_date && suratDateInput) {
            suratDateInput.value = draftObj.surat_date;
        }

        updateReviewPanel();
    }

    if (requestedDraftId) {
        const localDraft = readLocalDrafts().find(item => item.id === requestedDraftId);
        let serverDraft = null;
        try {
            const rawServer = bookingForm?.dataset.serverDraft || '{}';
            const parsedServer = JSON.parse(rawServer);
            if (parsedServer && typeof parsedServer === 'object' && Object.keys(parsedServer).length > 0) {
                serverDraft = parsedServer;
            }
        } catch (err) {
            serverDraft = null;
        }

        const chosenDraft = localDraft || serverDraft;
        if (chosenDraft) {
            restoreDraftFields(chosenDraft);
        }
    }

    function buildDraftPayload() {
        const audName = (auditoriumSelect?.value && selectedAuditoriumOptionEl)
            ? (selectedAuditoriumOptionEl.dataset.name || '')
            : '';

        const payload = {
            id: currentDraftId,
            draft_code: 'DRAFT-' + currentDraftId.slice(-4).toUpperCase(),
            auditorium_id: auditoriumSelect ? String(auditoriumSelect.value || '').trim() : '',
            auditorium_name: audName,
            booking_date: bookingDateInput ? String(bookingDateInput.value || '').trim() : '',
            start_time: startTimeInput ? String(startTimeInput.value || '').trim() : '',
            end_time: endTimeInput ? String(endTimeInput.value || '').trim() : '',
            session_label: selectedSessionLabel || '',
            event_name: eventNameInput ? String(eventNameInput.value || '').trim() : '',
            organization: organizationInput ? String(organizationInput.value || '').trim() : '',
            event_description: eventDescriptionInput ? String(eventDescriptionInput.value || '').trim() : '',
            surat_number: suratNumberInput ? String(suratNumberInput.value || '').trim() : '',
            surat_date: suratDateInput ? String(suratDateInput.value || '').trim() : '',
            updated_at: new Date().toISOString()
        };

        const hasContent = [
            payload.auditorium_id,
            payload.booking_date,
            payload.start_time,
            payload.event_name,
            payload.organization,
            payload.event_description,
            payload.surat_number,
            payload.surat_date
        ].some(val => val !== '');

        return hasContent ? payload : null;
    }

    function saveDraftImmediately(syncServerNow) {
        if (isSubmittingBooking || !userId) return;

        const payload = buildDraftPayload();
        if (!payload) return;

        const drafts = readLocalDrafts();
        const existingIdx = drafts.findIndex(item => item.id === currentDraftId);
        if (existingIdx >= 0) {
            drafts[existingIdx] = payload;
        } else {
            drafts.unshift(payload);
        }
        writeLocalDrafts(drafts);

        if (navigator.onLine && draftEndpoint) {
            const sendToServer = () => {
                fetch(draftEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload),
                    keepalive: true
                }).catch(() => {});
            };

            if (syncServerNow) {
                clearTimeout(serverSyncTimer);
                sendToServer();
            } else {
                clearTimeout(serverSyncTimer);
                serverSyncTimer = setTimeout(sendToServer, 700);
            }
        }
    }

    function scheduleAutoSaveDraft() {
        saveDraftImmediately(false);
    }

    bookingForm?.addEventListener('input', scheduleAutoSaveDraft);
    bookingForm?.addEventListener('change', scheduleAutoSaveDraft);
    window.addEventListener('offline', () => saveDraftImmediately(false));
    window.addEventListener('online', () => saveDraftImmediately(true));
    window.addEventListener('beforeunload', () => saveDraftImmediately(true));
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            saveDraftImmediately(true);
        }
    });

    /* MULTI-STEP WIZARD DENGAN TRANSISI TINGGI & SLIDE HALUS */
    const totalSteps = 5;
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

        if (targetStep === totalSteps) {
            updateReviewPanel();
        }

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
    updateReviewPanel();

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
            return;
        }

        // Hapus draft dari localStorage saat form benar-benar dikirim
        isSubmittingBooking = true;
        clearTimeout(serverSyncTimer);
        const remaining = readLocalDrafts().filter(item => item.id !== currentDraftId);
        writeLocalDrafts(remaining);
    });

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>

@endsection
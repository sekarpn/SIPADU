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

    $draftExpirationCutoff = \Carbon\Carbon::now('Asia/Jakarta')->subDays(7);
    $rawActiveDraft = is_array($activeDraft ?? null) ? $activeDraft : [];
    $isServerDraftExpired = false;

    if (!empty($rawActiveDraft)) {
        $draftUpdatedRaw = $rawActiveDraft['updated_at'] ?? null;
        if (!empty($draftUpdatedRaw)) {
            try {
                $draftUpdatedAt = \Carbon\Carbon::parse($draftUpdatedRaw, 'Asia/Jakarta');
                if ($draftUpdatedAt->lt($draftExpirationCutoff)) {
                    $isServerDraftExpired = true;
                }
            } catch (\Throwable $e) {
                $isServerDraftExpired = true;
            }
        } elseif (!empty($rawActiveDraft['id']) && preg_match('/^draft_(\d+)$/', (string) $rawActiveDraft['id'], $draftIdMatch)) {
            $rawTs = (int) $draftIdMatch[1];
            $epochSec = $rawTs > 9999999999 ? (int) floor($rawTs / 1000) : $rawTs;
            if (\Carbon\Carbon::createFromTimestamp($epochSec, 'Asia/Jakarta')->lt($draftExpirationCutoff)) {
                $isServerDraftExpired = true;
            }
        }
    }

    if ($isServerDraftExpired && $user && !empty($draftId)) {
        $sessionDraftKey = "booking_drafts.{$user->id}";
        $storedSessionDrafts = session()->get($sessionDraftKey, []);
        if (is_array($storedSessionDrafts) && isset($storedSessionDrafts[$draftId])) {
            unset($storedSessionDrafts[$draftId]);
            session()->put($sessionDraftKey, $storedSessionDrafts);
        }
        $activeDraftData = [];
        $effectiveDraftId = '';
    } else {
        $activeDraftData = $rawActiveDraft;
        $effectiveDraftId = (string) ($draftId ?? '');
    }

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

    $todayJakarta = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
    $minBookingCarbon = $todayJakarta->copy()->addDays(7);
    $minBookingDate = $minBookingCarbon->toDateString();
    $minBookingDateFormatted = $minBookingCarbon->translatedFormat('d F Y');

    $rawInitialBookingDate = (string) old('booking_date', $activeDraftData['booking_date'] ?? '');
    $initialBookingDate = ($rawInitialBookingDate !== '' && $rawInitialBookingDate >= $minBookingDate)
        ? $rawInitialBookingDate
        : '';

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

    .date-rule-hint {
        margin: 6px 0 0;
        font-size: 11.5px;
        font-weight: 500;
        color: var(--bp-subtle);
        line-height: 1.45;
    }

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
        position: absolute;
        inset: 0;
        z-index: 1;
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

    /* Perapihan field form agar konsisten dan tidak overflow di berbagai layar */
    .booking-form-col, .booking-form-col * { box-sizing:border-box; }
    .booking-form .form-grid-2 { grid-template-columns:repeat(2,minmax(0,1fr)); align-items:start; }
    .booking-form .form-group { min-width:0; width:100%; }
    .booking-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
    .booking-form select,
    .booking-form textarea,
    .booking-form .glass-select,
    .booking-form .glass-select-trigger { width:100%; max-width:100%; min-width:0; }
    .booking-form input[type="file"] { display:block; width:100%; max-width:100%; min-width:0; }
    .booking-form .glass-select-menu { max-width:min(100%,520px); }
    .booking-form .form-group label { overflow-wrap:anywhere; }
    .booking-form .field-hint, .booking-form .date-rule-hint, .booking-form .error-message { max-width:100%; overflow-wrap:anywhere; }
    .booking-form .upload-field-block, .booking-form .doc-uploaded-inline, .booking-form .doc-aud-upload-zone { min-width:0; max-width:100%; }
    .booking-form .doc-uploaded-inline > * { min-width:0; overflow-wrap:anywhere; }
    @media(max-width:768px) {
        .booking-form .form-grid-2 { grid-template-columns:minmax(0,1fr); gap:14px; }
        .booking-form .form-group { margin-bottom:14px; }
        .booking-form .form-grid-2 .form-group { margin-bottom:0; }
        .booking-form .session-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    }
    @media(max-width:480px) {
        .booking-form .session-grid { grid-template-columns:minmax(0,1fr); }
        .booking-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        .booking-form select, .booking-form textarea { font-size:13px; }
        .booking-form .glass-select-trigger { min-height:44px; padding-left:11px; padding-right:11px; }
        .booking-form .doc-uploaded-inline { align-items:flex-start; flex-wrap:wrap; }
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
            <input type="hidden" name="draft_id" id="draftIdInput" value="{{ old('draft_id', $effectiveDraftId) }}">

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
                                                    data-capacity="{{ !empty($a->capacity) ? $a->capacity : 'Belum Tersedia' }}"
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
                                    data-min-date="{{ $minBookingDate }}"
                                    data-min-date-label="{{ $minBookingDateFormatted }}"
                                    value="{{ $initialBookingDate }}"
                                    required
                                >
                                <p class="date-rule-hint">
                                    Pengajuan wajib minimal H-7 sebelum kegiatan.
                                </p>
                                @error('booking_date')
                                    <p class="notice">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <p id="bookingDateWarning" class="notice" style="display:none;" role="alert">
                            Tanggal kegiatan tidak memenuhi batas H-7. Pengajuan wajib dilakukan minimal 7 hari sebelum tanggal kegiatan.
                        </p>

                        <div class="form-group form-section-block">
                            <label>Pilih Sesi Peminjaman <span class="required-star">*</span></label>
                            <p class="session-help">Pilih salah satu sesi waktu yang tersedia (minimal H-7 sebelum acara).</p>

                            <div class="session-grid">
                                @foreach (config('booking_sessions.sessions', []) as $session)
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

                    {{-- STEP 5: RINGKASAN PENGAJUAN --}}
                    <div class="form-step-panel" data-step-panel="5">
                        <div class="step-panel-header">
                            <h3>Ringkasan Pengajuan</h3>
                            <span class="step-counter-pill">Langkah 5 dari 5</span>
                        </div>

                        <div class="review-sections-stack">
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

                            <div class="review-group-card">
                                <div class="review-group-title">
                                    <span>2. Data Peminjam</span>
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

        <aside class="booking-summary-col" id="summarySidebar">
            <div class="summary-sidebar-inner">

                <div class="auditorium-preview" id="auditoriumPreviewCard">
                    <div class="preview-media" id="previewMediaContainer">
                        <div class="preview-slides-track" id="previewSlidesTrack"></div>
                        <div class="preview-slide-dots" id="previewSlideDots" style="display:none;"></div>
                        <div class="preview-media-fallback" id="previewFallback" style="display:none;">
                            <i data-lucide="building-2" style="width:28px;height:28px;"></i>
                            <span>Foto auditorium belum tersedia</span>
                        </div>
                        <div class="preview-media-overlay">
                            <h4 id="previewAudName">-</h4>
                        </div>
                    </div>

                    <div class="preview-info">
                        <div class="preview-meta-row">
                            <span>Kapasitas Ruangan</span>
                            <strong id="previewAudCapacity">-</strong>
                        </div>

                        <div class="preview-detail-list">
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Lokasi Kampus</span>
                                <span class="preview-detail-value" id="previewAudCampus">-</span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Lokasi Gedung</span>
                                <span class="preview-detail-value" id="previewAudBuilding">-</span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Jam Operasional</span>
                                <span class="preview-detail-value" id="previewAudHours">-</span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Deskripsi</span>
                                <span class="preview-detail-value" id="previewAudDescription">-</span>
                            </div>
                        </div>

                        <span class="preview-facilities-label">Fasilitas Tersedia</span>
                        <div class="preview-facility-tags" id="previewAudFacilities"></div>
                    </div>
                </div>

            </div>
        </aside>

    </div>
</div>

<div class="doc-preview-backdrop" id="docPreviewModal" role="dialog" aria-modal="true" aria-labelledby="docPreviewTitle">
    <div class="doc-preview-modal">
        <div class="doc-preview-header">
            <div class="doc-preview-title-wrap">
                <span class="doc-preview-badge">PDF</span>
                <h4 class="doc-preview-title" id="docPreviewTitle">Pratinjau Dokumen</h4>
            </div>
            <button type="button" class="doc-preview-close" id="docPreviewCloseBtn" aria-label="Tutup pratinjau dokumen">✕</button>
        </div>
        <div class="doc-preview-body">
            <iframe class="doc-preview-frame" id="docPreviewFrame" title="Pratinjau Berkas PDF"></iframe>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formEl = document.getElementById('multiStepBookingForm');
    const bookingLayout = document.getElementById('bookingLayout');
    const summarySidebar = document.getElementById('summarySidebar');
    const stepperEl = document.getElementById('wizardStepper');
    const viewportEl = document.getElementById('wizardStepsViewport');
    const stepItems = Array.from(document.querySelectorAll('.wizard-step-item'));
    const stepPanels = Array.from(document.querySelectorAll('.form-step-panel'));
    const btnPrevStep = document.getElementById('btnPrevStep');
    const btnNextStep = document.getElementById('btnNextStep');
    const btnSubmitBooking = document.getElementById('btnSubmitBooking');
    const wizardNavFooter = document.getElementById('wizardNavFooter');

    const dateInput = document.getElementById('bookingDateInput');
    const dateWarning = document.getElementById('bookingDateWarning');
    const auditoriumInput = document.getElementById('auditoriumSelect');
    const auditoriumError = document.getElementById('auditoriumError');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const sessionError = document.getElementById('sessionError');
    const sessionCards = Array.from(document.querySelectorAll('.session-card'));
    const eventNameInput = document.getElementById('eventNameInput');
    const organizationInput = document.getElementById('organizationInput');
    const organizationError = document.getElementById('organizationError');
    const eventDescriptionInput = document.getElementById('eventDescriptionInput');
    const suratNumberInput = document.getElementById('surat_number');
    const suratDateInput = document.getElementById('surat_date');

    const previewCard = document.getElementById('auditoriumPreviewCard');
    const slidesTrack = document.getElementById('previewSlidesTrack');
    const slideDotsWrap = document.getElementById('previewSlideDots');
    const previewFallback = document.getElementById('previewFallback');
    const previewName = document.getElementById('previewAudName');
    const previewCap = document.getElementById('previewAudCapacity');
    const previewCampus = document.getElementById('previewAudCampus');
    const previewBuilding = document.getElementById('previewAudBuilding');
    const previewHours = document.getElementById('previewAudHours');
    const previewDesc = document.getElementById('previewAudDescription');
    const previewFacilities = document.getElementById('previewAudFacilities');

    const draftIdInput = document.getElementById('draftIdInput');
    const USER_ID = formEl?.dataset.userId || 'guest';
    const DRAFT_URL = formEl?.dataset.draftUrl || '';
    const CSRF_TOKEN = formEl?.dataset.csrfToken || '';
    const DRAFT_STORAGE_KEY = `sipadu_booking_drafts_user_${USER_ID}`;
    const DRAFT_TTL_MS = 7 * 24 * 60 * 60 * 1000;

    let serverDraftData = {};
    try {
        serverDraftData = JSON.parse(formEl?.dataset.serverDraft || '{}') || {};
    } catch (e) {
        serverDraftData = {};
    }

    const totalSteps = 5;
    let currentStep = 1;
    let isTransitioningStep = false;
    let stepTransitionTimer = null;
    let slideIntervalId = null;
    let activeSlideIdx = 0;
    let totalSlidesCount = 0;

    function isDraftExpired(draftObj, nowMs = Date.now()) {
        if (!draftObj || typeof draftObj !== 'object') return true;
        let ts = draftObj.updated_at ? Date.parse(draftObj.updated_at) : NaN;
        if (Number.isNaN(ts) && typeof draftObj.id === 'string') {
            const m = draftObj.id.match(/^draft_(\d+)$/);
            if (m) {
                const raw = Number(m[1]);
                ts = raw > 9999999999 ? raw : raw * 1000;
            }
        }
        if (Number.isNaN(ts)) return true;
        return (nowMs - ts) > DRAFT_TTL_MS;
    }

    function readDraftsFromStorage() {
        try {
            const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(parsed)) return [];
            const nowMs = Date.now();
            const valid = parsed.filter(d => !isDraftExpired(d, nowMs));
            let changed = valid.length !== parsed.length;
            valid.forEach((draft, index) => {
                const expectedCode = 'DRAFT-' + String(index + 1).padStart(4, '0');
                if (draft.draft_code !== expectedCode) changed = true;
                draft.draft_code = expectedCode;
            });
            if (changed) {
                localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(valid));
            }
            return valid;
        } catch (e) {
            return [];
        }
    }

    function writeDraftsToStorage(list) {
        try {
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(list));
        } catch (e) {}
    }

    function ensureDraftId() {
        if (draftIdInput && !draftIdInput.value) {
            draftIdInput.value = 'draft_' + Date.now();
        }
        return draftIdInput ? draftIdInput.value : '';
    }

    function getDraftNumberFromId(idStr) {
        const match = String(idStr || '').match(/(\d+)$/);
        if (match) {
            const n = parseInt(match[1], 10);
            if (Number.isFinite(n) && n > 0) return n;
        }
        return 1;
    }

    function collectCurrentDraftPayload() {
        const id = ensureDraftId();
        const existingList = readDraftsFromStorage();
        const existingIndex = existingList.findIndex(d => d.id === id);
        const draftNum = existingIndex >= 0 ? existingIndex + 1 : existingList.length + 1;

        return {
            id: id,
            draft_code: 'DRAFT-' + String(draftNum).padStart(4, '0'),
            auditorium_id: auditoriumInput?.value || '',
            event_name: eventNameInput?.value || '',
            event_description: eventDescriptionInput?.value || '',
            organization: organizationInput?.value || '',
            surat_number: suratNumberInput?.value || '',
            surat_date: suratDateInput?.value || '',
            booking_date: dateInput?.value || '',
            start_time: startTimeInput?.value || '',
            end_time: endTimeInput?.value || '',
            updated_at: new Date().toISOString()
        };
    }

    let draftSaveTimer = null;
    function saveBookingDraft(immediate = false) {
        const payload = collectCurrentDraftPayload();
        const hasAnyData = Boolean(
            payload.auditorium_id ||
            payload.event_name.trim() ||
            payload.event_description.trim() ||
            payload.organization.trim() ||
            payload.surat_number.trim() ||
            payload.surat_date ||
            payload.booking_date ||
            payload.start_time ||
            payload.end_time
        );

        if (!hasAnyData) return;

        const list = readDraftsFromStorage();
        const idx = list.findIndex(item => item.id === payload.id);
        if (idx >= 0) {
            list[idx] = payload;
        } else {
            list.unshift(payload);
        }
        writeDraftsToStorage(list.slice(0, 20));

        const persistServer = () => {
            if (!DRAFT_URL || !navigator.onLine || !CSRF_TOKEN) return;
            fetch(DRAFT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload),
                keepalive: true
            }).catch(() => {});
        };

        if (immediate) {
            if (draftSaveTimer) clearTimeout(draftSaveTimer);
            persistServer();
        } else {
            if (draftSaveTimer) clearTimeout(draftSaveTimer);
            draftSaveTimer = setTimeout(persistServer, 450);
        }
    }

    function removeCurrentDraftOnSubmit() {
        if (draftSaveTimer) {
            clearTimeout(draftSaveTimer);
            draftSaveTimer = null;
        }
        const activeId = draftIdInput?.value || '';
        if (!activeId) return;
        const list = readDraftsFromStorage().filter(item => item.id !== activeId);
        writeDraftsToStorage(list);
    }

    const allGlassSelects = Array.from(document.querySelectorAll('[data-glass-select]'));
    const glassSelectControllers = {};

    function closeAllGlassSelects(exceptEl = null) {
        allGlassSelects.forEach(selectEl => {
            if (selectEl !== exceptEl) {
                selectEl.classList.remove('is-open');
                const trigger = selectEl.querySelector('[data-glass-trigger]');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    allGlassSelects.forEach(selectEl => {
        const key = selectEl.dataset.glassSelect;
        const hiddenInput = selectEl.querySelector('[data-glass-input]');
        const trigger = selectEl.querySelector('[data-glass-trigger]');
        const labelSpan = selectEl.querySelector('[data-glass-label]');
        const menu = selectEl.querySelector('[data-glass-menu]');
        const options = Array.from(selectEl.querySelectorAll('.glass-select-option'));
        const searchInput = selectEl.querySelector('[data-glass-search]');
        const groupLabels = Array.from(selectEl.querySelectorAll('.glass-select-group-label'));
        const emptyEl = selectEl.querySelector('[data-glass-empty]');
        const placeholderText = trigger?.dataset.placeholder || '-- Pilih opsi --';

        function applySearchFilter() {
            if (!searchInput) return;
            const query = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            options.forEach(opt => {
                const hay = (opt.dataset.searchText || opt.dataset.name || opt.textContent || '').toLowerCase();
                const match = query === '' || hay.includes(query);
                opt.style.display = match ? '' : 'none';
                if (match) visibleCount++;
            });

            groupLabels.forEach(groupEl => {
                let next = groupEl.nextElementSibling;
                let hasVisibleOption = false;
                while (next && !next.classList.contains('glass-select-group-label')) {
                    if (next.classList.contains('glass-select-option') && next.style.display !== 'none') {
                        hasVisibleOption = true;
                        break;
                    }
                    next = next.nextElementSibling;
                }
                groupEl.style.display = hasVisibleOption ? '' : 'none';
            });

            if (emptyEl) {
                emptyEl.style.display = visibleCount === 0 ? '' : 'none';
            }
        }

        function setValue(val, silent = false) {
            const matched = options.find(opt => opt.dataset.value === String(val));
            if (hiddenInput) hiddenInput.value = matched ? matched.dataset.value : '';

            options.forEach(opt => {
                const isMatch = Boolean(matched && opt === matched);
                opt.classList.toggle('is-selected', isMatch);
                opt.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                const existingCheck = opt.querySelector('.glass-check-svg');
                if (existingCheck) existingCheck.remove();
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
                trigger.classList.toggle('is-placeholder', !matched);
            }

            if (!silent) {
                if (key === 'auditorium') {
                    if (auditoriumError) auditoriumError.style.display = 'none';
                    updateAuditoriumPreview();
                    saveBookingDraft();
                } else if (key === 'organization') {
                    if (organizationError) organizationError.style.display = 'none';
                    saveBookingDraft();
                }
            }
        }

        trigger?.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const willOpen = !selectEl.classList.contains('is-open');
            closeAllGlassSelects(willOpen ? selectEl : null);
            selectEl.classList.toggle('is-open', willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen && searchInput) {
                searchInput.value = '';
                applySearchFilter();
                setTimeout(() => searchInput.focus(), 40);
            }
        });

        searchInput?.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        searchInput?.addEventListener('input', function () {
            applySearchFilter();
        });

        options.forEach(opt => {
            opt.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                setValue(opt.dataset.value, false);
                selectEl.classList.remove('is-open');
                trigger?.setAttribute('aria-expanded', 'false');
            });
        });

        if (key) {
            glassSelectControllers[key] = { setValue };
        }
    });

    document.addEventListener('click', function () {
        closeAllGlassSelects(null);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllGlassSelects(null);
        }
    });

    function clearSlideTimer() {
        if (slideIntervalId) {
            clearInterval(slideIntervalId);
            slideIntervalId = null;
        }
    }

    function setActiveSlide(index) {
        if (!slidesTrack || totalSlidesCount <= 0) return;
        activeSlideIdx = ((index % totalSlidesCount) + totalSlidesCount) % totalSlidesCount;

        const slideImgs = Array.from(slidesTrack.querySelectorAll('.preview-slide-img'));
        slideImgs.forEach((img, i) => {
            img.classList.toggle('is-active', i === activeSlideIdx);
        });

        if (slideDotsWrap) {
            const dots = Array.from(slideDotsWrap.querySelectorAll('.preview-slide-dot'));
            dots.forEach((dot, i) => {
                dot.classList.toggle('is-active', i === activeSlideIdx);
            });
        }
    }

    function startSlideShow() {
        clearSlideTimer();
        if (totalSlidesCount > 1) {
            slideIntervalId = setInterval(() => {
                setActiveSlide(activeSlideIdx + 1);
            }, 3400);
        }
    }

    function parseAuditoriumImages(optionEl) {
        const urls = [];
        const rawList = optionEl?.dataset.images;
        if (rawList) {
            try {
                const parsed = JSON.parse(rawList);
                if (Array.isArray(parsed)) {
                    parsed.forEach(u => {
                        const clean = String(u || '').trim();
                        if (clean && !urls.includes(clean)) urls.push(clean);
                    });
                }
            } catch (e) {}
        }
        const fallbackSingle = String(optionEl?.dataset.image || '').trim();
        if (urls.length === 0 && fallbackSingle) {
            urls.push(fallbackSingle);
        }
        return urls;
    }

    function updateAuditoriumPreview() {
        const selectedVal = auditoriumInput?.value || '';
        const selectedOption = Array.from(document.querySelectorAll('[data-glass-select="auditorium"] .glass-select-option'))
            .find(opt => opt.dataset.value === selectedVal);

        clearSlideTimer();
        activeSlideIdx = 0;
        totalSlidesCount = 0;

        if (!selectedOption) {
            if (previewCard) previewCard.style.display = 'none';
            if (slidesTrack) slidesTrack.innerHTML = '';
            if (slideDotsWrap) {
                slideDotsWrap.innerHTML = '';
                slideDotsWrap.style.display = 'none';
            }
            if (previewFallback) previewFallback.style.display = 'none';
            return;
        }

        const name = selectedOption.dataset.name || '-';
        const cap = selectedOption.dataset.capacity || 'Belum Tersedia';
        const campus = selectedOption.dataset.campus || 'Belum diisi';
        const building = selectedOption.dataset.building || 'Belum diisi';
        const hours = selectedOption.dataset.hours || 'Belum diisi';
        const desc = selectedOption.dataset.description || 'Belum ada deskripsi';
        const facilitiesRaw = selectedOption.dataset.facilities || '';
        const imageUrls = parseAuditoriumImages(selectedOption);

        if (previewName) previewName.textContent = name;
        if (previewCap) previewCap.textContent = cap === 'Belum Tersedia' ? cap : `${cap} Orang`;
        if (previewCampus) previewCampus.textContent = campus;
        if (previewBuilding) previewBuilding.textContent = building;
        if (previewHours) previewHours.textContent = hours;
        if (previewDesc) previewDesc.textContent = desc;

        if (slidesTrack) slidesTrack.innerHTML = '';
        if (slideDotsWrap) {
            slideDotsWrap.innerHTML = '';
            slideDotsWrap.style.display = 'none';
        }

        // Tampilkan fallback terlebih dahulu. Fallback baru disembunyikan
        // setelah browser berhasil memuat foto, bukan hanya karena URL tersedia.
        if (previewFallback) previewFallback.style.display = 'flex';

        if (imageUrls.length > 0 && slidesTrack) {
            totalSlidesCount = imageUrls.length;

            imageUrls.forEach((url, idx) => {
                const img = document.createElement('img');
                img.src = url;
                img.alt = `${name} - Foto ${idx + 1}`;
                img.className = 'preview-slide-img' + (idx === 0 ? ' is-active' : '');
                img.addEventListener('load', function () {
                    if (this.naturalWidth > 0 && previewFallback) {
                        previewFallback.style.display = 'none';
                    }
                });
                img.addEventListener('error', function () {
                    this.remove();
                    const remaining = Array.from(slidesTrack.querySelectorAll('.preview-slide-img'));
                    totalSlidesCount = remaining.length;
                    if (totalSlidesCount === 0) {
                        clearSlideTimer();
                        if (slideDotsWrap) slideDotsWrap.style.display = 'none';
                        if (previewFallback) previewFallback.style.display = 'flex';
                    } else {
                        setActiveSlide(0);
                        startSlideShow();
                    }
                });
                slidesTrack.appendChild(img);
                // Tangani gambar dari cache yang mungkin selesai dimuat sebelum listener.
                if (img.complete && img.naturalWidth > 0 && previewFallback) {
                    previewFallback.style.display = 'none';
                }
            });

            if (totalSlidesCount > 1 && slideDotsWrap) {
                slideDotsWrap.style.display = 'flex';
                for (let i = 0; i < totalSlidesCount; i++) {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'preview-slide-dot' + (i === 0 ? ' is-active' : '');
                    dot.setAttribute('aria-label', `Tampilkan foto ${i + 1}`);
                    dot.addEventListener('click', function (e) {
                        e.stopPropagation();
                        setActiveSlide(i);
                        startSlideShow();
                    });
                    slideDotsWrap.appendChild(dot);
                }
            }

            startSlideShow();
        } else {
            if (previewFallback) previewFallback.style.display = 'flex';
        }

        if (previewFacilities) {
            previewFacilities.innerHTML = '';
            const items = facilitiesRaw
                .split('|')
                .map(s => s.trim())
                .filter(Boolean);

            if (items.length === 0) {
                const emptyTag = document.createElement('span');
                emptyTag.className = 'preview-facility-tag';
                emptyTag.textContent = 'Fasilitas standar';
                previewFacilities.appendChild(emptyTag);
            } else {
                items.forEach(fac => {
                    const tag = document.createElement('span');
                    tag.className = 'preview-facility-tag';
                    tag.textContent = fac;
                    previewFacilities.appendChild(tag);
                });
            }
        }

        if (previewCard) {
            previewCard.style.display = 'block';
        }
    }

    function syncSidebarVisibility() {
        const hasSelectedAuditorium = Boolean(auditoriumInput && auditoriumInput.value);
        if (summarySidebar) {
            summarySidebar.classList.toggle('is-visible', hasSelectedAuditorium);
        }
        if (bookingLayout) {
            bookingLayout.classList.toggle('has-sidebar', hasSelectedAuditorium);
        }
    }

    function getMinBookingDateStr() {
        return dateInput?.dataset.minDate || dateInput?.min || '';
    }

    function validateBookingDate() {
        if (!dateInput) return true;
        const val = dateInput.value;
        const minDate = getMinBookingDateStr();

        if (!val) {
            if (dateWarning) dateWarning.style.display = 'none';
            return false;
        }

        if (minDate && val < minDate) {
            if (dateWarning) dateWarning.style.display = 'block';
            return false;
        }

        if (dateWarning) dateWarning.style.display = 'none';
        return true;
    }

    function syncActiveSessionCard() {
        const currentStart = startTimeInput?.value || '';
        const currentEnd = endTimeInput?.value || '';

        sessionCards.forEach(card => {
            const isMatch = currentStart !== ''
                && currentEnd !== ''
                && card.dataset.start === currentStart
                && card.dataset.end === currentEnd;
            card.classList.toggle('active', isMatch);
        });
    }

    sessionCards.forEach(card => {
        card.addEventListener('click', function () {
            const isAlreadyActive = this.classList.contains('active');
            sessionCards.forEach(c => c.classList.remove('active'));

            if (isAlreadyActive) {
                if (startTimeInput) startTimeInput.value = '';
                if (endTimeInput) endTimeInput.value = '';
            } else {
                this.classList.add('active');
                if (startTimeInput) startTimeInput.value = this.dataset.start || '';
                if (endTimeInput) endTimeInput.value = this.dataset.end || '';
                if (sessionError) sessionError.style.display = 'none';
            }
            saveBookingDraft();
        });
    });

    function formatFileSize(bytes) {
        if (!Number.isFinite(bytes) || bytes <= 0) return '0 KB';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    const MAX_PDF_BYTES = 5 * 1024 * 1024;
    const docPreviewModal = document.getElementById('docPreviewModal');
    const docPreviewTitle = document.getElementById('docPreviewTitle');
    const docPreviewFrame = document.getElementById('docPreviewFrame');
    const docPreviewCloseBtn = document.getElementById('docPreviewCloseBtn');
    let activeDocObjectUrl = null;

    function revokeActiveDocPreviewUrl() {
        if (activeDocObjectUrl) {
            URL.revokeObjectURL(activeDocObjectUrl);
            activeDocObjectUrl = null;
        }
    }

    function openPdfFilePreview(file, labelText) {
        if (!file || !docPreviewModal || !docPreviewFrame) return;
        revokeActiveDocPreviewUrl();
        activeDocObjectUrl = URL.createObjectURL(file);
        if (docPreviewTitle) {
            docPreviewTitle.textContent = labelText ? `${labelText} — ${file.name}` : file.name;
        }
        docPreviewFrame.src = activeDocObjectUrl;
        docPreviewModal.classList.add('is-open');
    }

    function closePdfFilePreview() {
        if (!docPreviewModal) return;
        docPreviewModal.classList.remove('is-open');
        setTimeout(() => {
            if (!docPreviewModal.classList.contains('is-open') && docPreviewFrame) {
                docPreviewFrame.src = 'about:blank';
                revokeActiveDocPreviewUrl();
            }
        }, 260);
    }

    docPreviewCloseBtn?.addEventListener('click', closePdfFilePreview);
    docPreviewModal?.addEventListener('click', function (e) {
        if (e.target === docPreviewModal) {
            closePdfFilePreview();
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && docPreviewModal?.classList.contains('is-open')) {
            closePdfFilePreview();
        }
    });

    const suratInput = document.getElementById('surat');
    const suratDropzone = document.getElementById('suratDropzone');
    const suratUploadedCard = document.getElementById('suratUploadedCard');
    const suratFileNameEl = document.getElementById('suratFileName');
    const suratFileSizeEl = document.getElementById('suratFileSize');
    const suratRemoveBtn = document.getElementById('suratRemoveBtn');
    const suratWarningEl = document.getElementById('suratWarning');

    const proposalInput = document.getElementById('proposal');
    const proposalDropzone = document.getElementById('proposalDropzone');
    const proposalUploadedCard = document.getElementById('proposalUploadedCard');
    const proposalFileNameEl = document.getElementById('proposalFileName');
    const proposalFileSizeEl = document.getElementById('proposalFileSize');
    const proposalRemoveBtn = document.getElementById('proposalRemoveBtn');
    const proposalWarningEl = document.getElementById('proposalWarning');

    function hideWarning(warningEl) {
        if (!warningEl) return;
        warningEl.style.display = 'none';
        warningEl.textContent = '';
    }

    function showWarning(warningEl, message) {
        if (!warningEl) return;
        warningEl.textContent = message;
        warningEl.style.display = 'block';
    }

    function isPdfFile(file) {
        if (!file) return false;
        const nameLower = (file.name || '').toLowerCase();
        return file.type === 'application/pdf' || nameLower.endsWith('.pdf');
    }

    function assignValidatedFile(inputEl, file, dropzoneEl, cardEl, nameEl, sizeEl, warningEl) {
        if (!inputEl || !file) return false;
        hideWarning(warningEl);

        if (!isPdfFile(file)) {
            inputEl.value = '';
            if (cardEl) cardEl.classList.remove('is-visible');
            if (dropzoneEl) dropzoneEl.style.display = 'flex';
            showWarning(warningEl, 'Format berkas tidak sesuai. Hanya file PDF (.pdf) yang diperbolehkan.');
            return false;
        }

        if (file.size > MAX_PDF_BYTES) {
            inputEl.value = '';
            if (cardEl) cardEl.classList.remove('is-visible');
            if (dropzoneEl) dropzoneEl.style.display = 'flex';
            showWarning(warningEl, 'Ukuran berkas melebihi batas maksimal 5 MB. Silakan kompres atau pilih berkas yang lebih kecil.');
            return false;
        }

        try {
            const dt = new DataTransfer();
            dt.items.add(file);
            inputEl.files = dt.files;
        } catch (e) {}

        if (nameEl) nameEl.textContent = file.name;
        if (sizeEl) sizeEl.textContent = formatFileSize(file.size);
        if (dropzoneEl) dropzoneEl.style.display = 'none';
        if (cardEl) cardEl.classList.add('is-visible');
        return true;
    }

    function resetFileField(inputEl, dropzoneEl, cardEl, nameEl, sizeEl, warningEl) {
        if (inputEl) inputEl.value = '';
        if (nameEl) nameEl.textContent = '-';
        if (sizeEl) sizeEl.textContent = '-';
        if (cardEl) cardEl.classList.remove('is-visible');
        if (dropzoneEl) dropzoneEl.style.display = 'flex';
        hideWarning(warningEl);
    }

    function bindUploadZone({
        inputEl,
        dropzoneEl,
        cardEl,
        nameEl,
        sizeEl,
        removeBtnEl,
        warningEl
    }) {
        if (!inputEl || !dropzoneEl) return;

        dropzoneEl.addEventListener('click', function (e) {
            e.preventDefault();
            inputEl.click();
        });

        dropzoneEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                inputEl.click();
            }
        });

        inputEl.addEventListener('change', function () {
            const file = this.files && this.files[0] ? this.files[0] : null;
            if (!file) {
                resetFileField(inputEl, dropzoneEl, cardEl, nameEl, sizeEl, warningEl);
                return;
            }
            assignValidatedFile(inputEl, file, dropzoneEl, cardEl, nameEl, sizeEl, warningEl);
        });

        ['dragenter', 'dragover'].forEach(evtName => {
            dropzoneEl.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzoneEl.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(evtName => {
            dropzoneEl.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzoneEl.classList.remove('is-dragover');
            });
        });

        dropzoneEl.addEventListener('drop', function (e) {
            const files = e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files : null;
            if (!files || !files.length) return;
            assignValidatedFile(inputEl, files[0], dropzoneEl, cardEl, nameEl, sizeEl, warningEl);
        });

        removeBtnEl?.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            resetFileField(inputEl, dropzoneEl, cardEl, nameEl, sizeEl, warningEl);
        });
    }

    bindUploadZone({
        inputEl: suratInput,
        dropzoneEl: suratDropzone,
        cardEl: suratUploadedCard,
        nameEl: suratFileNameEl,
        sizeEl: suratFileSizeEl,
        removeBtnEl: suratRemoveBtn,
        warningEl: suratWarningEl
    });

    bindUploadZone({
        inputEl: proposalInput,
        dropzoneEl: proposalDropzone,
        cardEl: proposalUploadedCard,
        nameEl: proposalFileNameEl,
        sizeEl: proposalFileSizeEl,
        removeBtnEl: proposalRemoveBtn,
        warningEl: proposalWarningEl
    });

    function populateReviewSummary() {
        const selectedVal = auditoriumInput?.value || '';
        const selectedOption = Array.from(document.querySelectorAll('[data-glass-select="auditorium"] .glass-select-option'))
            .find(opt => opt.dataset.value === selectedVal);

        const revAud = document.getElementById('reviewAuditorium');
        if (revAud) {
            revAud.textContent = selectedOption ? (selectedOption.dataset.name || '-') : '-';
        }

        const revDate = document.getElementById('reviewBookingDate');
        if (revDate) {
            revDate.textContent = dateInput?.value || '-';
        }

        const revSession = document.getElementById('reviewSession');
        if (revSession) {
            const activeCard = sessionCards.find(c => c.classList.contains('active'));
            if (activeCard) {
                revSession.textContent = `${activeCard.dataset.label} (${activeCard.dataset.start} - ${activeCard.dataset.end})`;
            } else if (startTimeInput?.value && endTimeInput?.value) {
                revSession.textContent = `${startTimeInput.value} - ${endTimeInput.value}`;
            } else {
                revSession.textContent = '-';
            }
        }

        const revEvent = document.getElementById('reviewEventName');
        if (revEvent) revEvent.textContent = (eventNameInput?.value || '').trim() || '-';

        const revOrg = document.getElementById('reviewOrganization');
        if (revOrg) revOrg.textContent = (organizationInput?.value || '').trim() || '-';

        const revDesc = document.getElementById('reviewEventDescription');
        if (revDesc) revDesc.textContent = (eventDescriptionInput?.value || '').trim() || '-';

        const revSuratNum = document.getElementById('reviewSuratNumber');
        if (revSuratNum) revSuratNum.textContent = (suratNumberInput?.value || '').trim() || '-';

        const revSuratDate = document.getElementById('reviewSuratDate');
        if (revSuratDate) revSuratDate.textContent = suratDateInput?.value || '-';

        const suratFile = suratInput?.files && suratInput.files[0] ? suratInput.files[0] : null;
        const revSuratBtn = document.getElementById('reviewSuratPreviewBtn');
        const revSuratName = document.getElementById('reviewSuratFileName');
        const revSuratSize = document.getElementById('reviewSuratFileSize');
        const revSuratEmpty = document.getElementById('reviewSuratFileEmpty');

        if (suratFile) {
            if (revSuratName) revSuratName.textContent = suratFile.name;
            if (revSuratSize) revSuratSize.textContent = `(${formatFileSize(suratFile.size)})`;
            if (revSuratBtn) {
                revSuratBtn.style.display = 'inline-flex';
                revSuratBtn.onclick = () => openPdfFilePreview(suratFile, 'Surat Peminjaman');
            }
            if (revSuratEmpty) revSuratEmpty.style.display = 'none';
        } else {
            if (revSuratBtn) {
                revSuratBtn.style.display = 'none';
                revSuratBtn.onclick = null;
            }
            if (revSuratEmpty) revSuratEmpty.style.display = '';
        }

        const proposalFile = proposalInput?.files && proposalInput.files[0] ? proposalInput.files[0] : null;
        const revProposalBtn = document.getElementById('reviewProposalPreviewBtn');
        const revProposalName = document.getElementById('reviewProposalFileName');
        const revProposalSize = document.getElementById('reviewProposalFileSize');
        const revProposalEmpty = document.getElementById('reviewProposalFileEmpty');

        if (proposalFile) {
            if (revProposalName) revProposalName.textContent = proposalFile.name;
            if (revProposalSize) revProposalSize.textContent = `(${formatFileSize(proposalFile.size)})`;
            if (revProposalBtn) {
                revProposalBtn.style.display = 'inline-flex';
                revProposalBtn.onclick = () => openPdfFilePreview(proposalFile, 'Proposal Kegiatan');
            }
            if (revProposalEmpty) revProposalEmpty.style.display = 'none';
        } else {
            if (revProposalBtn) {
                revProposalBtn.style.display = 'none';
                revProposalBtn.onclick = null;
            }
            if (revProposalEmpty) revProposalEmpty.style.display = '';
        }
    }

    function validateStep(stepNum) {
        if (stepNum === 1) {
            const hasAud = Boolean(auditoriumInput && auditoriumInput.value);
            if (!hasAud) {
                if (auditoriumError) auditoriumError.style.display = 'block';
                return false;
            }
            if (auditoriumError) auditoriumError.style.display = 'none';

            if (!dateInput || !dateInput.value) {
                dateInput?.reportValidity();
                return false;
            }

            if (!validateBookingDate()) {
                dateInput.focus();
                return false;
            }

            const hasSession = Boolean(startTimeInput?.value && endTimeInput?.value);
            if (!hasSession) {
                if (sessionError) sessionError.style.display = 'block';
                return false;
            }
            if (sessionError) sessionError.style.display = 'none';
            return true;
        }

        if (stepNum === 3) {
            if (!eventNameInput || !eventNameInput.value.trim()) {
                eventNameInput?.reportValidity();
                return false;
            }

            const hasOrg = Boolean(organizationInput && organizationInput.value.trim());
            if (!hasOrg) {
                if (organizationError) organizationError.style.display = 'block';
                return false;
            }
            if (organizationError) organizationError.style.display = 'none';
            return true;
        }

        if (stepNum === 4) {
            if (!suratNumberInput || !suratNumberInput.value.trim()) {
                suratNumberInput?.reportValidity();
                return false;
            }
            if (!suratDateInput || !suratDateInput.value) {
                suratDateInput?.reportValidity();
                return false;
            }
            const hasSurat = Boolean(suratInput && suratInput.files && suratInput.files.length > 0);
            if (!hasSurat) {
                showWarning(suratWarningEl, 'Silakan unggah berkas Surat Peminjaman berformat PDF terlebih dahulu.');
                suratDropzone?.focus();
                return false;
            }
            const hasProposal = Boolean(proposalInput && proposalInput.files && proposalInput.files.length > 0);
            if (!hasProposal) {
                showWarning(proposalWarningEl, 'Silakan unggah berkas Proposal Kegiatan berformat PDF terlebih dahulu.');
                proposalDropzone?.focus();
                return false;
            }
            return true;
        }

        return true;
    }

    function updateNavigationButtons() {
        if (btnPrevStep) {
            btnPrevStep.style.display = currentStep > 1 ? 'inline-flex' : 'none';
        }
        if (btnNextStep) {
            btnNextStep.style.display = currentStep < totalSteps ? 'inline-flex' : 'none';
        }
        if (btnSubmitBooking) {
            btnSubmitBooking.style.display = currentStep === totalSteps ? 'inline-flex' : 'none';
        }
        if (wizardNavFooter) {
            wizardNavFooter.classList.toggle('is-first-step', currentStep === 1);
        }
    }

    function syncStepperVisuals() {
        stepItems.forEach(item => {
            const target = parseInt(item.dataset.stepTarget, 10);
            const isActive = target === currentStep;
            const isCompleted = target < currentStep;

            item.classList.toggle('is-active', isActive);
            item.classList.toggle('is-completed', isCompleted);

            if (isActive) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });
    }

    function measurePanelHeight(panelEl) {
        if (!panelEl) return 0;
        const prevDisplay = panelEl.style.display;
        const prevVisibility = panelEl.style.visibility;
        const prevPosition = panelEl.style.position;
        const prevWidth = panelEl.style.width;

        panelEl.style.position = 'absolute';
        panelEl.style.visibility = 'hidden';
        panelEl.style.display = 'block';
        panelEl.style.width = viewportEl ? `${viewportEl.clientWidth}px` : '100%';

        const height = panelEl.scrollHeight;

        panelEl.style.position = prevPosition;
        panelEl.style.visibility = prevVisibility;
        panelEl.style.display = prevDisplay;
        panelEl.style.width = prevWidth;

        return height;
    }

    function goToStep(targetStep, options = {}) {
        const { instant = false, direction = null } = options;
        const clamped = Math.max(1, Math.min(totalSteps, parseInt(targetStep, 10) || 1));

        if (clamped === currentStep && !instant) return;

        if (clamped === 5) {
            populateReviewSummary();
        }

        const prevStep = currentStep;
        const resolvedDirection = direction || (clamped >= prevStep ? 'next' : 'prev');
        currentStep = clamped;

        syncStepperVisuals();
        updateNavigationButtons();

        if (stepTransitionTimer) {
            clearTimeout(stepTransitionTimer);
            stepTransitionTimer = null;
        }

        const outgoingPanel = stepPanels.find(p => parseInt(p.dataset.stepPanel, 10) === prevStep);
        const incomingPanel = stepPanels.find(p => parseInt(p.dataset.stepPanel, 10) === currentStep);

        if (instant || !viewportEl || !outgoingPanel || !incomingPanel || prevStep === currentStep) {
            stepPanels.forEach(panel => {
                const panelStep = parseInt(panel.dataset.stepPanel, 10);
                panel.classList.remove('is-active', 'is-entering-next', 'is-entering-prev');
                if (panelStep === currentStep) {
                    panel.classList.add('is-active');
                }
            });
            if (viewportEl) {
                viewportEl.style.height = 'auto';
                viewportEl.classList.remove('is-animating');
            }
            isTransitioningStep = false;
            return;
        }

        isTransitioningStep = true;
        const startHeight = outgoingPanel.offsetHeight || measurePanelHeight(outgoingPanel);
        const targetHeight = measurePanelHeight(incomingPanel);

        viewportEl.classList.add('is-animating');
        viewportEl.style.height = `${startHeight}px`;

        stepPanels.forEach(panel => {
            panel.classList.remove('is-active', 'is-entering-next', 'is-entering-prev');
        });

        incomingPanel.classList.add(
            resolvedDirection === 'next' ? 'is-entering-next' : 'is-entering-prev'
        );

        requestAnimationFrame(() => {
            viewportEl.style.height = `${targetHeight}px`;
        });

        stepTransitionTimer = setTimeout(() => {
            stepPanels.forEach(panel => {
                const panelStep = parseInt(panel.dataset.stepPanel, 10);
                panel.classList.remove('is-entering-next', 'is-entering-prev');
                panel.classList.toggle('is-active', panelStep === currentStep);
            });
            viewportEl.style.height = 'auto';
            viewportEl.classList.remove('is-animating');
            isTransitioningStep = false;
            stepTransitionTimer = null;
        }, 380);
    }

    btnNextStep?.addEventListener('click', function () {
        if (isTransitioningStep) return;
        if (!validateStep(currentStep)) return;
        saveBookingDraft(true);
        goToStep(currentStep + 1, { direction: 'next' });
    });

    btnPrevStep?.addEventListener('click', function () {
        if (isTransitioningStep) return;
        goToStep(currentStep - 1, { direction: 'prev' });
    });

    stepItems.forEach(item => {
        item.addEventListener('click', function () {
            if (isTransitioningStep) return;
            const targetStep = parseInt(this.dataset.stepTarget, 10);
            if (!targetStep || targetStep === currentStep) return;

            if (targetStep > currentStep) {
                for (let s = currentStep; s < targetStep; s++) {
                    if (!validateStep(s)) {
                        goToStep(s, { direction: 'prev' });
                        return;
                    }
                }
            }

            goToStep(targetStep);
        });
    });

    dateInput?.addEventListener('click', function () {
        if (typeof this.showPicker === 'function') {
            try {
                this.showPicker();
            } catch (e) {}
        }
    });

    dateInput?.addEventListener('change', function () {
        validateBookingDate();
        saveBookingDraft();
    });

    suratDateInput?.addEventListener('click', function () {
        if (typeof this.showPicker === 'function') {
            try {
                this.showPicker();
            } catch (e) {}
        }
    });

    suratDateInput?.addEventListener('change', function () {
        saveBookingDraft();
    });

    [eventNameInput, eventDescriptionInput, suratNumberInput].forEach(el => {
        el?.addEventListener('input', function () {
            saveBookingDraft();
        });
    });

    formEl?.addEventListener('submit', function (e) {
        if (!validateStep(1)) {
            e.preventDefault();
            goToStep(1, { direction: 'prev' });
            return;
        }
        if (!validateStep(3)) {
            e.preventDefault();
            goToStep(3, { direction: 'prev' });
            return;
        }
        if (!validateStep(4)) {
            e.preventDefault();
            goToStep(4, { direction: 'prev' });
            return;
        }

        removeCurrentDraftOnSubmit();
    });

    const urlDraftId = new URLSearchParams(window.location.search).get('draft_id') || '';
    const storageDrafts = readDraftsFromStorage();
    let hydratedDraft = null;

    if (urlDraftId) {
        hydratedDraft = storageDrafts.find(d => d.id === urlDraftId) || null;
        if (!hydratedDraft && serverDraftData && serverDraftData.id === urlDraftId) {
            hydratedDraft = serverDraftData;
        }
    }

    if (hydratedDraft) {
        if (draftIdInput) draftIdInput.value = hydratedDraft.id || urlDraftId;

        if (!auditoriumInput?.value && hydratedDraft.auditorium_id) {
            glassSelectControllers.auditorium?.setValue(hydratedDraft.auditorium_id, true);
        }
        if (!dateInput?.value && hydratedDraft.booking_date) {
            const minDate = getMinBookingDateStr();
            if (!minDate || hydratedDraft.booking_date >= minDate) {
                dateInput.value = hydratedDraft.booking_date;
            }
        }
        if (!startTimeInput?.value && hydratedDraft.start_time) {
            startTimeInput.value = hydratedDraft.start_time;
        }
        if (!endTimeInput?.value && hydratedDraft.end_time) {
            endTimeInput.value = hydratedDraft.end_time;
        }
        if (!eventNameInput?.value && hydratedDraft.event_name) {
            eventNameInput.value = hydratedDraft.event_name;
        }
        if (!organizationInput?.value && hydratedDraft.organization) {
            glassSelectControllers.organization?.setValue(hydratedDraft.organization, true);
        }
        if (!eventDescriptionInput?.value && hydratedDraft.event_description) {
            eventDescriptionInput.value = hydratedDraft.event_description;
        }
        if (!suratNumberInput?.value && hydratedDraft.surat_number) {
            suratNumberInput.value = hydratedDraft.surat_number;
        }
        if (!suratDateInput?.value && hydratedDraft.surat_date) {
            suratDateInput.value = hydratedDraft.surat_date;
        }
    }

    if (auditoriumInput?.value) {
        glassSelectControllers.auditorium?.setValue(auditoriumInput.value, true);
    }
    if (organizationInput?.value) {
        glassSelectControllers.organization?.setValue(organizationInput.value, true);
    }

    if (dateInput?.value) {
        const minDate = getMinBookingDateStr();
        if (minDate && dateInput.value < minDate) {
            dateInput.value = '';
        }
    }

    validateBookingDate();
    syncActiveSessionCard();
    updateAuditoriumPreview();
    syncSidebarVisibility();

    if (auditoriumInput) {
        const observer = new MutationObserver(syncSidebarVisibility);
        observer.observe(auditoriumInput, { attributes: true, attributeFilter: ['value'] });
        auditoriumInput.addEventListener('change', syncSidebarVisibility);
    }
    document.addEventListener('click', function () {
        setTimeout(syncSidebarVisibility, 0);
    });

    const initialStepAttr = parseInt(formEl?.dataset.initialWizardStep || '1', 10);
    goToStep(initialStepAttr, { instant: true });

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
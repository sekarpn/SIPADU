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
        ?: (data_get($user, 'phone_number')
        ?: (data_get($user, 'no_telepon')
        ?: data_get($user, 'no_hp', '')))
    ));
    $rawAffiliation = trim((string) ($isEmployee ? data_get($user, 'employee_unit', '') : data_get($user, 'faculty', '')));
    $rawRoleDetail = trim((string) ($isEmployee ? data_get($user, 'position', '') : data_get($user, 'study_program', '')));

    $applicantName = $rawName !== '' ? $rawName : '-';
    $applicantIdLabel = $isEmployee ? 'NIP' : 'NIM';
    $applicantIdValue = $rawNimNip !== '' ? $rawNimNip : '-';
    $applicantEmail = $rawEmail !== '' ? $rawEmail : 'Belum diisi pada profil';
    $applicantPhone = $rawPhone !== '' ? $rawPhone : 'Belum diisi pada profil';

    $applicantAffiliationLabel = $isEmployee ? 'Unit / Biro' : 'Fakultas';
    $applicantAffiliationValue = $rawAffiliation !== '' ? $rawAffiliation : 'Belum diisi pada profil';

    $applicantRoleDetailLabel = $isEmployee ? 'Jabatan' : 'Program Studi';
    $applicantRoleDetailValue = $rawRoleDetail !== '' ? $rawRoleDetail : 'Belum diisi pada profil';

    $missingProfileFields = array_values(array_filter([
        $rawName === '' ? 'Nama Lengkap' : null,
        $rawNimNip === '' ? $applicantIdLabel : null,
        $rawEmail === '' ? 'Email' : null,
        $rawPhone === '' ? 'Nomor Telepon' : null,
        $rawAffiliation === '' ? $applicantAffiliationLabel : null,
        $rawRoleDetail === '' ? $applicantRoleDetailLabel : null,
    ]));

    $isProfileComplete = count($missingProfileFields) === 0;
    $profileEditUrl = route("{$routePrefix}.profile");

    $applicantSummaryRows = array_values(array_filter([
        ['label' => 'Nama Lengkap', 'icon' => 'user', 'text' => $applicantName],
        ['label' => $applicantIdLabel, 'icon' => 'id-card', 'text' => $applicantIdValue],
        ['label' => 'Email', 'icon' => 'mail', 'text' => $applicantEmail],
        ['label' => 'Nomor Telepon', 'icon' => 'phone', 'text' => $applicantPhone],
        ['label' => $applicantAffiliationLabel, 'icon' => 'building', 'text' => $applicantAffiliationValue],
        ['label' => $applicantRoleDetailLabel, 'icon' => 'graduation-cap', 'text' => $applicantRoleDetailValue],
    ], fn ($item) => trim((string) ($item['text'] ?? '')) !== ''));

    // Cek masa berlaku draft (7 hari)
    $draftExpirationCutoff = \Carbon\Carbon::now('Asia/Jakarta')->subDays(7);
    $rawActiveDraft = is_array($activeDraft ?? null) ? $activeDraft : [];
    $isServerDraftExpired = false;

    if (!empty($rawActiveDraft)) {
        $draftUpdatedRaw = $rawActiveDraft['updated_at'] ?? null;
        if (!empty($draftUpdatedRaw)) {
            try {
                $isServerDraftExpired = \Carbon\Carbon::parse($draftUpdatedRaw, 'Asia/Jakarta')->lt($draftExpirationCutoff);
            } catch (\Throwable) {
                $isServerDraftExpired = true;
            }
        } elseif (!empty($rawActiveDraft['id']) && preg_match('/^draft_(\d+)$/', (string) $rawActiveDraft['id'], $draftIdMatch)) {
            $rawTs = (int) $draftIdMatch[1];
            $epochSec = $rawTs > 9999999999 ? (int) floor($rawTs / 1000) : $rawTs;
            $isServerDraftExpired = \Carbon\Carbon::createFromTimestamp($epochSec, 'Asia/Jakarta')->lt($draftExpirationCutoff);
        }
    }

    $activeDraftData = $isServerDraftExpired ? [] : $rawActiveDraft;
    $effectiveDraftId = $isServerDraftExpired ? '' : (string) ($draftId ?? '');

    $selectedAuditoriumId = (string) old('auditorium_id', $activeDraftData['auditorium_id'] ?? ($selected ?? ''));
    $selectedAuditoriumModel = $auditoriums->firstWhere('id', (int) $selectedAuditoriumId)
        ?: $auditoriums->first(fn ($item) => (string) $item->id === $selectedAuditoriumId);
    $selectedAuditoriumLabel = $selectedAuditoriumModel ? $selectedAuditoriumModel->name : '';

    $defaultOrmawaGroups = [
        'UKM Universitas' => [
            'USWAH', 'Hindu Dharma', 'Keluarga Mahasiswa Katolik (KMK)',
            'Persekutuan Mahasiswa Kristen (PMK) AGAPE', 'Seni Tari Veteran Jakarta',
            'Paduan Suara Mahasiswa Gita Advayatva', 'Teater Hijau 51',
            'UPN Band Veteran (UBV)', 'ASPIRASI', 'Master Of Ceremony (MC)',
            'Fotografi dan Videografi (UFO)', 'Bulu Tangkis', 'Bola Voli',
            'Basket Veteran Jakarta', 'Tarung Derajat', 'Catur (CUVETJA)',
            'JU JIT-SU Veteran Jakarta', 'Pencak Silat Veteran Jakarta',
            'Veteran Conference', 'KSR PMI UPNVJ', 'AIESEC',
            'Taekwondo Veteran Jakarta', 'Content Creator Club (C3)',
            'Jakarta Veteran E-Sport', 'Mahasiswa Pencinta Alam (MAPALA)',
            'Resimen Mahasiswa', 'Sepakbola',
            'Forum Penerima Beasiswa Kartu Jakarta Mahasiswa Unggul (FKJMU)',
            'Forum Mahasiswa Bidikmisi Kartu Indonesia Pintar Kuliah (FORMASI KIP)',
            'Korps Protokoler',
            'Himpunan Pengusaha Muda Indonesia Perguruan Tinggi UPNVJ (HIPMI PT)',
            'Veteran Consulting Club (VCC)', 'Society Of Renewable Energy',
        ],
        'Fakultas Teknik' => [
            'HMTM', 'HMTI', 'HMTP', 'HMTE', 'BEM FT', 'SENAT FT',
            'KSM IoT', 'KSM JALASATVA', 'KSM MEKATRONIK', 'KSM REKSA TEAM',
            'KSMI IRON', 'KSM Skuadronnusantara',
        ],
        'Fakultas Ilmu Sosial dan Ilmu Politik' => [
            'SM FISIP', 'BEM FISIP', 'HIMAIKOM', 'HIMAHI', 'HIMAPOL', 'HIMASIFO',
            'FPCI (Foreign Policy Community of Indonesia)', 'FOP (Frame of Photography)',
            'TIM PROTOKOLER', 'FOURTYFIVE RADIO', 'FIVE TV',
            'COMIC (Community Islamic Center of FISIP)', 'EOS (English of Siloence)',
            'FIBER PRODUCTION',
        ],
        'Fakultas Hukum' => [
            'BEM FH', 'SM FH', 'FRDM (Forum Riset dan Debat Mahasiswa)',
            'UPS (Unit Peradilan Semu)', 'FKI (Forum Komunikasi Islam)', 'ILSA CHAPTER UPNVJ',
        ],
        'Fakultas Kedokteran' => [
            'BEM Fakultas Kedokteran', 'Bursa Kedokteran',
            'KSM Veteran Education Research and Science Association',
            'Senat Mahasiswa Fakultas Kedokteran', 'KBK “AVICENNA”',
            "AMSA (Asian Medical Students' Association)", 'KSM-KEDOKTERAN',
            'PMK Fakultas Kedokteran UPNVJ', 'FKI ASY-SYIFA', 'Himpunan Mahasiswa Farmasi',
        ],
        'Fakultas Ekonomi dan Bisnis' => [
            'MPM FEB', 'BEM FEB', 'HIMA S1 Manajemen', 'HIMA S1 Akuntansi',
            'HIMA DIII Perbankan', 'HIMA Eksyar', 'HIMA EP', 'HIMA DIII Akuntansi',
            'Tax Center', 'EDC', 'BI Corner', 'KSPM', 'KSEI Useful FEB', 'KSM Rohis Al Jihad',
        ],
        'Fakultas Ilmu Komputer' => [
            'BEM FIK', 'SENAT FIK', 'HIMA Informatika', 'HIMA S-1 Sistem Informasi',
            'HIMA D-3 Sistem Informasi', 'KSM Ar-Risalah', 'KSM Android',
            'KSM Multimedia', 'KSM Robotika', 'KSM Cyber Security',
        ],
        'Fakultas Ilmu Kesehatan' => [
            'BEM FIKES', 'SENAT FIKES', 'HIMA S-1 Keperawatan', 'HIMA D-3 Keperawatan',
            'HIMA S-1 Fisiotrapi', 'HIMA D-3 Fisiotrapi', 'HIMA S-1 KGizi',
            'HIMA S-1 Kesehatan Masyarakat', 'KSM An-Nahl', 'KSM Batavia',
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

    $initialWizardStep = match (true) {
        $errors->hasAny(['auditorium_id', 'booking_date', 'start_time', 'end_time']) => 1,
        $errors->hasAny(['event_name', 'organization', 'event_description'])         => 3,
        $errors->hasAny(['surat_number', 'surat_date', 'surat', 'proposal'])         => 4,
        default                                                                      => 1,
    };

    $wizardSteps = [
        1 => 'Informasi Peminjaman',
        2 => 'Data Peminjam',
        3 => 'Informasi Kegiatan',
        4 => 'Upload Dokumen',
        5 => 'Ringkasan Pengajuan',
    ];
@endphp

<style>
    /* ==========================================================================
       1. VARIABLES, RESET & WATERMARK REMOVAL
       ========================================================================== */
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
    .booking-page-wrapper *:not(.preview-media-overlay)::after,
    .profile-guard-backdrop,
    .profile-guard-backdrop *,
    .profile-guard-backdrop *::before,
    .profile-guard-backdrop *::after,
    .doc-preview-backdrop,
    .doc-preview-backdrop *,
    .doc-preview-backdrop *::before,
    .doc-preview-backdrop *::after {
        background-image: none !important;
    }

    html.bp-popup-locked,
    html.bp-popup-locked body {
        overflow: hidden !important;
        overscroll-behavior: none !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    html.bp-popup-locked::-webkit-scrollbar,
    html.bp-popup-locked body::-webkit-scrollbar {
        width: 0 !important;
        height: 0 !important;
        display: none !important;
    }

    /* ==========================================================================
       2. LAYOUT & CONTAINERS
       ========================================================================== */
    .bp-page-head { margin: 0 0 clamp(18px, 2.4vw, 24px); }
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
    .booking-layout.has-sidebar { gap: clamp(18px, 2.2vw, 26px); }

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

    /* ==========================================================================
       3. WIZARD STEPPER & TRANSITIONS
       ========================================================================== */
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
        padding: 4px;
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
    .wizard-step-item.is-completed:not(:last-child)::after { border-top-color: var(--bp-green-mid); }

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
        transition: all .3s var(--bp-ease);
    }

    .wizard-step-circle .step-check-icon { display: none; width: 16px; height: 16px; stroke-width: 2.6; }
    .wizard-step-item.is-completed .wizard-step-circle .step-number { display: none; }
    .wizard-step-item.is-completed .wizard-step-circle .step-check-icon { display: block; }

    .wizard-step-label {
        margin-top: 8px;
        font-size: 11.5px;
        font-weight: 600;
        line-height: 1.32;
        color: var(--bp-subtle);
        max-width: 100%;
        overflow-wrap: anywhere;
    }

    .wizard-step-item.is-active .wizard-step-circle {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff;
        transform: scale(1.04);
        box-shadow: 0 0 0 4px rgba(47, 125, 88, .16);
    }
    .wizard-step-item.is-active .wizard-step-label { color: var(--bp-ink); font-weight: 800; }
    .wizard-step-item.is-completed .wizard-step-circle {
        background-color: rgba(47, 125, 88, .14);
        border-color: rgba(47, 125, 88, .45);
        color: var(--bp-green);
    }
    .wizard-step-item.is-completed .wizard-step-label { color: var(--bp-ink); font-weight: 700; }

    .wizard-steps-viewport { position: relative; width: 100%; transition: height .38s var(--bp-ease); }
    .wizard-steps-viewport.is-animating { overflow: hidden; }

    .form-step-panel { display: none; opacity: 0; }
    .form-step-panel.is-active { display: block; opacity: 1; }
    .form-step-panel.is-entering-next { display: block; animation: stepSlideInNext .36s var(--bp-ease) forwards; }
    .form-step-panel.is-entering-prev { display: block; animation: stepSlideInPrev .36s var(--bp-ease) forwards; }

    @keyframes stepSlideInNext {
        from { opacity: 0; transform: translate3d(16px, 0, 0); }
        to { opacity: 1; transform: translate3d(0, 0, 0); }
    }
    @keyframes stepSlideInPrev {
        from { opacity: 0; transform: translate3d(-16px, 0, 0); }
        to { opacity: 1; transform: translate3d(0, 0, 0); }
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
    .step-panel-header h3 { margin: 0; font-size: clamp(15.5px, 1.8vw, 17px); font-weight: 800; color: var(--bp-ink); }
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
    }

    /* ==========================================================================
       4. FORM FIELDS & CUSTOM GLASS SELECT
       ========================================================================== */
    .form-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 22px;
        margin-bottom: 18px;
        align-items: start;
    }
    .form-grid-2:last-child,
    .form-grid-2 .form-group { margin-bottom: 0; }

    .form-group { min-width: 0; width: 100%; margin-bottom: 18px; }
    .form-group:last-child { margin-bottom: 0; }
    .form-section-block { margin-top: 22px; }

    .booking-form label {
        display: block;
        margin: 0 0 8px;
        font-size: 12.5px;
        font-weight: 700;
        color: #20372a;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }
    .required-star { color: #dc2626; font-weight: 800; }

    .booking-form input[type="text"],
    .booking-form input[type="date"],
    .booking-form select,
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
        outline: none;
        transition: border-color .22s var(--bp-ease), box-shadow .22s var(--bp-ease);
    }
    .booking-form input[type="text"],
    .booking-form input[type="date"] { height: 46px; }
    .booking-form textarea { min-height: 112px; padding: 12px 14px; resize: vertical; line-height: 1.55; }
    .booking-form input::placeholder,
    .booking-form textarea::placeholder { color: #8c9991; font-size: 13px; }
    .booking-form input:focus,
    .booking-form textarea:focus {
        border-color: var(--bp-green-mid);
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .14);
    }

    .date-rule-hint,
    .field-hint,
    .error-message {
        margin: 6px 0 0;
        max-width: 100%;
        overflow-wrap: anywhere;
        font-size: 11.5px;
        font-weight: 500;
        color: var(--bp-subtle);
        line-height: 1.45;
    }

    .glass-select { position: relative; width: 100%; max-width: 100%; min-width: 0; }
    .glass-select-trigger {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        height: 46px;
        padding: 0 38px 0 14px;
        border-radius: 9px;
        border: 1px solid #dce5e0;
        background-color: #ffffff;
        color: #172b20;
        font-family: inherit;
        font-size: 13.5px;
        text-align: left;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
    }
    .glass-select-trigger.is-placeholder { color: #8c9991; }
    .glass-select.is-open .glass-select-trigger,
    .glass-select-trigger:focus-visible {
        border-color: #2f7d58;
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .14);
        outline: none;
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
        transition: transform .25s var(--bp-ease);
    }
    .glass-select.is-open .glass-select-chevron { transform: translateY(-50%) rotate(180deg); color: #2f7d58; }

    .glass-select-menu {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        z-index: 95;
        max-width: min(100%, 520px);
        max-height: 248px;
        overflow-y: auto;
        padding: 6px;
        border-radius: 12px;
        background-color: #ffffff;
        border: 1px solid #d6e0da;
        box-shadow: 0 12px 28px rgba(15, 23, 42, .12);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(-6px);
        transition: opacity .22s var(--bp-ease), transform .22s var(--bp-ease), visibility .22s var(--bp-ease);
    }
    .glass-select.is-open .glass-select-menu { opacity: 1; visibility: visible; pointer-events: auto; transform: translateY(0); }
    .glass-select-menu.has-search { padding-top: 0; max-height: 280px; }

    .glass-select-search-wrap {
        position: sticky;
        top: 0;
        z-index: 3;
        background-color: #ffffff;
        padding: 7px 2px 6px;
        margin-bottom: 4px;
        border-bottom: 1px solid #e7eee9;
    }
    .glass-select-search-box { position: relative; display: flex; align-items: center; }
    .glass-select-search-icon { position: absolute; left: 10px; width: 14px; height: 14px; color: #68736c; pointer-events: none; }
    .booking-form input.glass-select-search-input {
        width: 100%;
        height: 36px;
        padding: 0 10px 0 31px;
        border-radius: 8px;
        border: 1px solid #d6e0da;
        background-color: #f7faf8;
        font-size: 12.5px;
    }

    .glass-select-group-label {
        padding: 7px 10px 4px;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--bp-green);
    }
    .glass-select-group-label:not(:first-of-type) { margin-top: 4px; border-top: 1px dashed #e6ede9; padding-top: 8px; }
    .glass-select-empty { padding: 14px 10px; text-align: center; font-size: 12px; font-weight: 600; color: var(--bp-subtle); }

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
    }
    .glass-select-option span { min-width: 0; overflow-wrap: anywhere; }
    .glass-select-option:hover,
    .glass-select-option:focus-visible { background-color: #eaf4ef; color: #2f7d58; outline: none; }
    .glass-select-option.is-selected { background-color: rgba(47, 125, 88, .14); color: #2f7d58; font-weight: 700; }
    .glass-select-option svg { width: 14px; height: 14px; flex-shrink: 0; color: #2f7d58; }

    /* ==========================================================================
       5. APPLICANT CARD, SESSIONS & UPLOAD DROPZONES
       ========================================================================== */
    .applicant-card {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 22px;
        padding: 20px 22px;
        background-color: rgba(244, 249, 246, .90);
        border: 1px solid #dce5e0;
        border-radius: 14px;
    }
    .applicant-item { min-width: 0; }
    .applicant-item small { display: block; font-size: 11px; font-weight: 600; color: var(--bp-subtle); margin-bottom: 4px; }
    .applicant-item strong { display: block; font-size: 13.5px; font-weight: 700; color: var(--bp-ink); overflow-wrap: anywhere; }

    .applicant-profile-notice,
    .template-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px 18px;
        flex-wrap: wrap;
        min-width: 0;
        padding: 15px 18px;
        border-radius: 12px;
        background-color: rgba(254, 243, 199, .72);
        border: 1px solid rgba(217, 119, 6, .28);
    }
    .applicant-profile-notice { margin-top: 18px; }
    .template-box { margin-bottom: 22px; padding: 16px 18px; }

    .applicant-profile-notice-text,
    .template-box-text { flex: 1 1 240px; min-width: 0; }
    .applicant-profile-notice-text strong,
    .template-box-text strong { display: block; font-size: 12.5px; font-weight: 700; color: var(--bp-ink); margin-bottom: 3px; }
    .applicant-profile-notice-text span,
    .template-box-text span { display: block; font-size: 12px; color: var(--bp-muted); line-height: 1.5; }

    .btn-edit-profile-link,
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
        transition: all .22s var(--bp-ease);
    }
    .btn-edit-profile-link:hover,
    .btn-template:hover { background-color: var(--bp-green-mid); border-color: var(--bp-green-mid); color: #ffffff !important; }

    .session-help { color: var(--bp-subtle); font-size: 12px; margin: 0 0 14px; }
    .session-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }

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
        transition: all .22s var(--bp-ease);
    }
    .session-card:hover { border-color: rgba(47, 125, 88, .45); background-color: #f7fbf9; }
    .session-card.active,
    .session-card.active:hover {
        border-color: var(--bp-green-mid);
        background-color: rgba(47, 125, 88, .08);
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .12);
    }
    .session-card strong { font-size: 13.5px; font-weight: 800; white-space: nowrap; }
    .session-card span:not(.session-check) { font-size: 12px; font-weight: 600; color: var(--bp-muted); white-space: nowrap; }
    .session-card.active strong,
    .session-card.active span:not(.session-check) { color: var(--bp-green); }

    .session-card .session-check {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: #16a34a;
        opacity: 0;
        transform: scale(.4);
        transition: all .22s var(--bp-ease);
    }
    .session-card.active .session-check { opacity: 1; transform: scale(1); }

    .upload-field-block { min-width: 0; max-width: 100%; }
    .upload-field-block + .upload-field-block { margin-top: 22px; padding-top: 22px; border-top: 1px solid var(--bp-line); }
    .letter-upload input[type="file"] { display: none; }
    .doc-upload-label-row { display: flex; align-items: center; justify-content: space-between; margin: 0 0 10px; }
    .doc-upload-label-row label { margin: 0 !important; }

    .doc-aud-upload-zone {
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
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }
    .doc-aud-upload-zone.is-dragover { background-color: #dff1e7; border-color: #1b663f !important; }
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
    }
    .doc-aud-upload-title { font-size: 13px; font-weight: 700; color: #163626; }
    .doc-aud-upload-title span { color: #237c4d; text-decoration: underline; }
    .doc-aud-upload-sub { margin-top: 5px; font-size: 11.5px; color: #566e60; }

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
    }

    .doc-uploaded-inline {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        padding: 10px 14px;
        border-radius: 10px;
        background-color: #ffffff;
        border: 1px solid #dce5e0;
    }
    .doc-uploaded-inline.is-visible { display: flex; }
    .doc-uploaded-inline > * { min-width: 0; overflow-wrap: anywhere; }
    .doc-uploaded-meta { display: inline-flex; align-items: center; gap: 8px; min-width: 0; flex: 1 1 auto; }
    .doc-uploaded-pdf-icon { color: var(--bp-green); display: inline-flex; flex-shrink: 0; }
    .doc-uploaded-name { font-size: 13px; font-weight: 700; color: var(--bp-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .doc-uploaded-size { font-size: 11.5px; font-weight: 600; color: var(--bp-subtle); white-space: nowrap; flex-shrink: 0; }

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
        cursor: pointer;
    }
    .doc-uploaded-remove:hover { background-color: #dc2626; border-color: #dc2626; color: #ffffff; }

    /* ==========================================================================
       6. REVIEW SUMMARY & WIZARD NAVIGATION
       ========================================================================== */
    .review-sections-stack { display: flex; flex-direction: column; gap: 16px; }
    .review-group-card {
        padding: 16px 18px;
        border-radius: 13px;
        background-color: rgba(244, 249, 246, .85);
        border: 1px solid #dce5e0;
    }
    .review-group-title {
        margin: 0 0 12px;
        padding-bottom: 8px;
        border-bottom: 1px dashed var(--bp-line);
        font-size: 12.5px;
        font-weight: 800;
        color: var(--bp-green);
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .review-grid-rows { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 20px; }
    .review-field-item { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .review-field-item.is-full { grid-column: 1 / -1; }
    .review-field-label { font-size: 11px; font-weight: 700; color: var(--bp-subtle); }
    .review-field-value {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 13px;
        font-weight: 700;
        color: var(--bp-ink);
        overflow-wrap: anywhere;
    }
    .review-field-value svg { width: 14px; height: 14px; color: var(--bp-green); flex-shrink: 0; }

    .review-preview-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        max-width: 100%;
        padding: 7px 12px;
        border-radius: 8px;
        border: 1px solid rgba(47, 125, 88, .35);
        background-color: #ffffff;
        color: var(--bp-green);
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        cursor: pointer;
    }
    .review-preview-btn span:first-of-type { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .review-preview-btn:hover { background-color: var(--bp-green-mid); border-color: var(--bp-green-mid); color: #ffffff; }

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
    .notice { margin: 8px 0 0; font-size: 11.5px; font-weight: 600; color: #b32e2e; }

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
    .wizard-nav-footer.is-first-step { justify-content: flex-end; }

    .btn-wizard-prev {
        display: inline-flex;
        align-items: center;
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
        cursor: pointer;
    }
    .btn-wizard-next,
    .btn-submit-booking {
        display: inline-flex;
        align-items: center;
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
        cursor: pointer;
    }
    .btn-wizard-next:hover,
    .btn-submit-booking:hover { background-color: var(--bp-green-dark); }

    /* ==========================================================================
       7. SIDEBAR AUDITORIUM PREVIEW
       ========================================================================== */
    .booking-summary-col {
        flex: 0 0 0;
        width: 0;
        max-width: 0;
        opacity: 0;
        overflow: hidden;
        pointer-events: none;
        position: sticky;
        top: 90px;
        transition: all .42s var(--bp-ease);
    }
    .booking-summary-col.is-visible {
        flex: 0 0 clamp(300px, 29vw, 360px);
        width: clamp(300px, 29vw, 360px);
        max-width: 38%;
        opacity: 1;
        overflow: visible;
        pointer-events: auto;
    }
    .summary-sidebar-inner {
        width: 100%;
        padding: clamp(14px, 1.6vw, 18px);
        border-radius: 20px;
        background-color: var(--bp-glass-base);
        backdrop-filter: blur(18px) saturate(150%);
        border: var(--bp-border);
        box-shadow: var(--bp-shadow);
    }
    .auditorium-preview {
        width: 100%;
        background-color: var(--bp-glass-top);
        border: 1px solid rgba(255, 255, 255, .90);
        border-radius: 16px;
        overflow: hidden;
        display: none;
    }
    .preview-media { position: relative; width: 100%; height: 176px; background-color: #cfe8da; overflow: hidden; }
    .preview-slides-track { position: relative; width: 100%; height: 100%; }
    .preview-slide-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0;
        transition: opacity .65s var(--bp-ease);
    }
    .preview-slide-img.is-active { opacity: 1; }
    .preview-slide-dots {
        position: absolute;
        top: 10px;
        right: 12px;
        z-index: 3;
        display: flex;
        gap: 5px;
        padding: 4px 7px;
        border-radius: 999px;
        background-color: rgba(13, 35, 24, .38);
    }
    .preview-slide-dot { width: 6px; height: 6px; border-radius: 999px; border: 0; padding: 0; background-color: rgba(255, 255, 255, .48); cursor: pointer; }
    .preview-slide-dot.is-active { width: 16px; background-color: #ffffff; }
    .preview-media-fallback {
        position: absolute;
        inset: 0;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: var(--bp-green);
        background-color: #e6f2eb;
        font-size: 12px;
        font-weight: 700;
        user-select: none;
    }
    .preview-media-overlay {
        position: absolute;
        inset: auto 0 0 0;
        z-index: 2;
        padding: 26px 15px 11px;
        background-image: linear-gradient(180deg, rgba(12, 48, 29, .20) 0%, rgba(12, 48, 29, .35) 40%, rgba(12, 48, 29, .88) 100%);
        color: #ffffff;
    }
    .preview-media-overlay h4 { margin: 0; font-size: 15px; font-weight: 800; color: #ffffff; }
    .preview-info { padding: 15px 16px 16px; }
    .preview-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 11px;
        margin-bottom: 11px;
        border-bottom: 1px dashed var(--bp-line);
        font-size: 12px;
    }
    .preview-meta-row span { color: var(--bp-subtle); font-weight: 600; }
    .preview-meta-row strong { color: var(--bp-green); background-color: var(--bp-green-soft); padding: 3px 10px; border-radius: 999px; font-size: 11.5px; }
    .preview-detail-list { display: flex; flex-direction: column; gap: 9px; padding-bottom: 11px; margin-bottom: 11px; border-bottom: 1px dashed var(--bp-line); }
    .preview-detail-row { display: flex; flex-direction: column; gap: 2px; }
    .preview-detail-label { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--bp-subtle); }
    .preview-detail-value { font-size: 12px; font-weight: 700; color: var(--bp-ink); }
    .preview-facilities-label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--bp-subtle); margin-bottom: 8px; }
    .preview-facility-tags { display: flex; flex-wrap: wrap; gap: 6px; }
    .preview-facility-tag { padding: 4px 9px; border-radius: 7px; background-color: #f1f6f3; font-size: 11.5px; font-weight: 600; }

    /* ==========================================================================
       8. POPUP PROFILE GUARD & PDF PREVIEW MODAL
       ========================================================================== */
    .profile-guard-backdrop,
    .doc-preview-backdrop {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        background-color: rgba(12, 28, 19, 0.36);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        overscroll-behavior: contain;
        transition: opacity .26s ease, visibility .26s ease;
    }

    .profile-guard-backdrop { z-index: 99995; }
    .doc-preview-backdrop { z-index: 99999; }

    .profile-guard-backdrop.is-open,
    .doc-preview-backdrop.is-open { opacity: 1; visibility: visible; pointer-events: auto; }

    .profile-guard-modal {
        width: min(460px, 100%);
        max-height: calc(100dvh - 36px);
        overflow-y: auto;
        overscroll-behavior: contain;
        background-color: #ffffff;
        border: 1px solid #e2ebe5;
        border-radius: 20px;
        padding: 24px;
        box-shadow: 0 20px 48px rgba(12, 32, 21, 0.22);
        transform: translateY(10px) scale(0.98);
        transition: transform .26s cubic-bezier(.22, 1, .36, 1);
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    }
    .profile-guard-backdrop.is-open .profile-guard-modal { transform: translateY(0) scale(1); }

    .profile-guard-head { display: flex; align-items: flex-start; justify-content: flex-start; gap: 12px; margin-bottom: 12px; }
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
    .profile-guard-title { margin: 0 0 6px; font-size: 17px; font-weight: 800; color: #163626; }
    .profile-guard-desc { margin: 0 0 14px; font-size: 13px; line-height: 1.55; color: #4c6456; }
    .profile-guard-list-box {
        padding: 12px 14px;
        border-radius: 12px;
        background-color: #fef9ec;
        border: 1px solid rgba(217, 119, 6, .26);
        margin-bottom: 20px;
    }
    .profile-guard-list-title { display: block; font-size: 11.5px; font-weight: 800; color: #92400e; margin-bottom: 8px; }
    .profile-guard-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .profile-guard-chip {
        padding: 4px 10px;
        border-radius: 999px;
        background-color: #ffffff;
        border: 1px solid rgba(217, 119, 6, .35);
        color: #92400e;
        font-size: 11.5px;
        font-weight: 700;
    }
    .profile-guard-actions { display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap; }
    .profile-guard-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        width: 100%;
        min-height: 42px;
        padding: 0 18px;
        border-radius: 10px;
        border: 1px solid #176139;
        background-color: #1f7a49;
        color: #ffffff !important;
        text-decoration: none !important;
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
    }
    .profile-guard-btn-primary:hover { background-color: #176139; }

    .doc-preview-modal {
        width: min(860px, 100%);
        height: min(86vh, 760px);
        background-color: #ffffff;
        border-radius: 18px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        overscroll-behavior: contain;
    }
    .doc-preview-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 15px 20px; border-bottom: 1px solid #ebf0ed; }
    .doc-preview-title-wrap { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .doc-preview-badge { padding: 3px 8px; border-radius: 6px; background-color: #fee2e2; color: #b91c1c; font-size: 10.5px; font-weight: 800; }
    .doc-preview-title { margin: 0; font-size: 14.5px; font-weight: 800; color: #163626; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .doc-preview-close { width: 32px; height: 32px; border-radius: 10px; border: 1px solid #dce5df; background-color: #f6f9f7; color: #163626; cursor: pointer; }
    .doc-preview-body { flex: 1 1 auto; min-height: 0; background-color: #f1f5f3; }
    .doc-preview-frame { width: 100%; height: 100%; border: 0; display: block; }

    /* ==========================================================================
       9. RESPONSIVE MEDIA QUERIES
       ========================================================================== */
    @media (max-width: 1180px) {
        .booking-layout,
        .booking-layout.has-sidebar { flex-direction: column; flex-wrap: wrap; gap: 20px; }
        .booking-summary-col { display: none; }
        .booking-summary-col.is-visible { display: block; flex: 1 1 100%; width: 100%; max-width: 100%; position: static; }
    }
    @media (max-width: 768px) {
        .booking-form .form-grid-2,
        .review-grid-rows { grid-template-columns: minmax(0, 1fr); gap: 14px; }
        .booking-form .session-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    }
    @media (max-width: 600px) {
        .wizard-step-item:not(:last-child)::after { top: 15px; left: calc(50% + 14px); width: calc(100% - 26px); }
        .wizard-step-circle { width: 26px; height: 26px; font-size: 11px; }
        .wizard-step-label { font-size: 9px; }
        .applicant-card { grid-template-columns: 1fr; }
    }
    @media (max-width: 480px) {
        .booking-form .session-grid { grid-template-columns: minmax(0, 1fr); }
        .booking-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        .booking-form select,
        .booking-form textarea { font-size: 13px; }
        .booking-form .glass-select-trigger { min-height: 44px; padding-left: 11px; padding-right: 11px; }
        .booking-form .doc-uploaded-inline { align-items: flex-start; flex-wrap: wrap; }
    }
</style>

<div class="booking-page-wrapper"
     id="bookingPageWrapper"
     data-profile-complete="{{ $isProfileComplete ? '1' : '0' }}"
     data-profile-url="{{ $profileEditUrl }}"
     data-missing-fields='@json($missingProfileFields)'>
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
              data-draft-url="{{ route("{$routePrefix}.booking.draft") }}"
              data-csrf-token="{{ csrf_token() }}"
              data-server-draft='@json($activeDraftData)'
              method="POST"
              action="{{ route("{$routePrefix}.booking.store") }}"
              enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="draft_id" id="draftIdInput" value="{{ old('draft_id', $effectiveDraftId) }}">

            <div class="bp-glass-white-layer bp-stepper-container">
                <div class="wizard-stepper" id="wizardStepper" role="tablist" aria-label="Tahapan pengajuan peminjaman">
                    @foreach($wizardSteps as $stepNum => $stepTitle)
                        <button type="button"
                                class="wizard-step-item {{ $stepNum === 1 ? 'is-active' : '' }}"
                                data-step-target="{{ $stepNum }}"
                                {!! $stepNum === 1 ? 'aria-current="step"' : '' !!}>
                            <span class="wizard-step-circle">
                                <span class="step-number">{{ $stepNum }}</span>
                                <i data-lucide="check" class="step-check-icon"></i>
                            </span>
                            <span class="wizard-step-label">{{ $stepTitle }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="bp-glass-white-layer">
                <div class="wizard-steps-viewport" id="wizardStepsViewport">

                    {{-- STEP 1 --}}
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
                                                $normalizeImgUrl = function ($path): string {
                                                    $raw = trim((string) $path);
                                                    if ($raw === '') return '';
                                                    if (\Illuminate\Support\Str::startsWith($raw, ['http://', 'https://', 'data:'])) {
                                                        return $raw;
                                                    }
                                                    $clean = ltrim(preg_replace('#^(public/|storage/)#', '', str_replace('\\', '/', $raw)), '/');
                                                    return $clean !== '' ? asset('storage/' . $clean) : '';
                                                };

                                                $collectedImages = [];
                                                foreach ([$a->images ?? null, $a->photos ?? null, $a->gallery ?? null, $a->image_paths ?? null, $a->image_path ?? null] as $source) {
                                                    if (empty($source)) continue;
                                                    $items = is_string($source)
                                                        ? (is_array($decoded = json_decode($source, true)) ? $decoded : [$source])
                                                        : ($source instanceof \Illuminate\Support\Collection ? $source->all() : (is_array($source) ? $source : []));

                                                    foreach ($items as $entry) {
                                                        $pathVal = is_array($entry)
                                                            ? ($entry['image_path'] ?? $entry['path'] ?? $entry['url'] ?? '')
                                                            : (is_object($entry) ? ($entry->image_path ?? $entry->path ?? $entry->url ?? '') : $entry);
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
                                                $jamOperasionalFmt = ($jamMulaiFmt && $jamSelesaiFmt) ? "{$jamMulaiFmt} - {$jamSelesaiFmt}" : 'Belum diisi';
                                            @endphp
                                            <button type="button"
                                                    class="glass-select-option {{ $isSelectedAud ? 'is-selected' : '' }}"
                                                    role="option"
                                                    aria-selected="{{ $isSelectedAud ? 'true' : 'false' }}"
                                                    data-value="{{ $a->id }}"
                                                    data-name="{{ $a->name }}"
                                                    data-image="{{ $imgUrl }}"
                                                    data-images='@json($collectedImages)'
                                                    data-campus="{{ $a->lokasi_kampus ?: ($a->location ?: 'Belum diisi') }}"
                                                    data-building="{{ $a->lokasi_gedung ?: 'Belum diisi' }}"
                                                    data-hours="{{ $jamOperasionalFmt }}"
                                                    data-capacity="{{ !empty($a->capacity) ? $a->capacity : 'Belum Tersedia' }}"
                                                    data-facilities="{{ implode('|', $facilitiesArray) }}"
                                                    data-description="{{ $a->description ?: 'Belum ada deskripsi' }}">
                                                <span>{{ $a->name }}</span>
                                                @if($isSelectedAud)
                                                    <i data-lucide="check" class="glass-check-svg"></i>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                                <p id="auditoriumError" class="notice" style="display:none;">Silakan pilih auditorium terlebih dahulu.</p>
                                @error('auditorium_id') <p class="notice">{{ $message }}</p> @enderror
                            </div>

                            <div class="form-group">
                                <label for="bookingDateInput">Tanggal Kegiatan <span class="required-star">*</span></label>
                                <input type="date"
                                       name="booking_date"
                                       id="bookingDateInput"
                                       min="{{ $minBookingDate }}"
                                       data-min-date="{{ $minBookingDate }}"
                                       data-min-date-label="{{ $minBookingDateFormatted }}"
                                       value="{{ $initialBookingDate }}"
                                       required>
                                <p class="date-rule-hint">Pengajuan wajib minimal H-7 sebelum kegiatan.</p>
                                @error('booking_date') <p class="notice">{{ $message }}</p> @enderror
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
                            <p id="sessionError" class="notice" style="display:none;">Silakan pilih salah satu sesi peminjaman.</p>
                            @error('start_time') <p class="notice">{{ $message }}</p> @enderror
                            @error('end_time') <p class="notice">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- STEP 2 --}}
                    <div class="form-step-panel" data-step-panel="2">
                        <div class="step-panel-header">
                            <h3>Data Peminjam</h3>
                            <span class="step-counter-pill">Langkah 2 dari 5</span>
                        </div>

                        <div class="applicant-card">
                            @foreach($applicantSummaryRows as $row)
                                <div class="applicant-item">
                                    <small>{{ $row['label'] }}</small>
                                    <strong>{{ $row['text'] }}</strong>
                                </div>
                            @endforeach
                        </div>

                        <div class="applicant-profile-notice">
                            <div class="applicant-profile-notice-text">
                                <strong>Data peminjam belum sesuai atau belum lengkap?</strong>
                                <span>Jika terdapat kesalahan atau data yang belum terisi pada profil, silakan lengkapi di halaman profil.</span>
                            </div>
                            <a href="{{ $profileEditUrl }}" class="btn-edit-profile-link">
                                <i data-lucide="user-pen" style="width:14px;height:14px;"></i>
                                <span>Perbaiki Profil</span>
                            </a>
                        </div>
                    </div>

                    {{-- STEP 3 --}}
                    <div class="form-step-panel" data-step-panel="3">
                        <div class="step-panel-header">
                            <h3>Informasi Kegiatan</h3>
                            <span class="step-counter-pill">Langkah 3 dari 5</span>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="eventNameInput">Nama Kegiatan <span class="required-star">*</span></label>
                                <input type="text" name="event_name" id="eventNameInput" value="{{ old('event_name', $activeDraftData['event_name'] ?? '') }}" placeholder="Contoh: Seminar Nasional Teknologi" required>
                                @error('event_name') <p class="notice">{{ $message }}</p> @enderror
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
                                                @php $isSelectedOrg = $selectedOrganization === (string) $orgName; @endphp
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
                                                        <i data-lucide="check" class="glass-check-svg"></i>
                                                    @endif
                                                </button>
                                            @endforeach
                                        @endforeach

                                        <div class="glass-select-empty" data-glass-empty style="display:none;">Ormawa tidak ditemukan.</div>
                                    </div>
                                </div>
                                <p id="organizationError" class="notice" style="display:none;">Silakan pilih ormawa penyelenggara kegiatan.</p>
                                @error('organization') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="eventDescriptionInput">Deskripsi Kegiatan</label>
                            <textarea name="event_description" id="eventDescriptionInput" rows="4" placeholder="Jelaskan secara singkat tujuan dan rangkaian kegiatan...">{{ old('event_description', $activeDraftData['event_description'] ?? '') }}</textarea>
                            @error('event_description') <p class="notice">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- STEP 4 --}}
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
                                <a href="https://docs.google.com/document/d/16iRJXhMFEUNlwXjZ417tB1h7EGl6KCp3GBWgR7t_7Ts/edit?usp=sharing"
                                   class="btn-template"
                                   target="_blank"
                                   rel="noopener noreferrer">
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

                                <div class="doc-aud-upload-zone" id="suratDropzone" role="button" tabindex="0" aria-label="Unggah Surat Peminjaman PDF">
                                    <div class="doc-aud-upload-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                    </div>
                                    <div class="doc-aud-upload-title">Seret &amp; lepas surat di sini, atau <span>pilih file</span></div>
                                    <div class="doc-aud-upload-sub">Unggah 1 file surat peminjaman resmi, maksimal 5 MB (PDF)</div>
                                </div>

                                <div class="doc-uploaded-inline" id="suratUploadedCard">
                                    <div class="doc-uploaded-meta">
                                        <span class="doc-uploaded-pdf-icon" aria-hidden="true"><i data-lucide="file-text" style="width:16px;height:16px;"></i></span>
                                        <span class="doc-uploaded-name" id="suratFileName">-</span>
                                        <span class="doc-uploaded-size" id="suratFileSize">-</span>
                                    </div>
                                    <button type="button" class="doc-uploaded-remove" id="suratRemoveBtn" aria-label="Hapus file surat">Hapus</button>
                                </div>
                                <div class="doc-upload-warning" id="suratWarning"></div>
                                @error('surat') <p class="notice">{{ $message }}</p> @enderror
                            </div>

                            <div class="upload-field-block">
                                <div class="doc-upload-label-row">
                                    <label for="proposal">Upload Proposal Kegiatan (PDF) <span class="required-star">*</span></label>
                                </div>
                                <input type="file" name="proposal" id="proposal" accept=".pdf,application/pdf" required>

                                <div class="doc-aud-upload-zone" id="proposalDropzone" role="button" tabindex="0" aria-label="Unggah Proposal Kegiatan PDF">
                                    <div class="doc-aud-upload-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                    </div>
                                    <div class="doc-aud-upload-title">Seret &amp; lepas proposal di sini, atau <span>pilih file</span></div>
                                    <div class="doc-aud-upload-sub">Unggah 1 file proposal kegiatan, maksimal 5 MB (PDF)</div>
                                </div>

                                <div class="doc-uploaded-inline" id="proposalUploadedCard">
                                    <div class="doc-uploaded-meta">
                                        <span class="doc-uploaded-pdf-icon" aria-hidden="true"><i data-lucide="file-text" style="width:16px;height:16px;"></i></span>
                                        <span class="doc-uploaded-name" id="proposalFileName">-</span>
                                        <span class="doc-uploaded-size" id="proposalFileSize">-</span>
                                    </div>
                                    <button type="button" class="doc-uploaded-remove" id="proposalRemoveBtn" aria-label="Hapus file proposal">Hapus</button>
                                </div>
                                <div class="doc-upload-warning" id="proposalWarning"></div>
                                @error('proposal') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- STEP 5 --}}
                    <div class="form-step-panel" data-step-panel="5">
                        <div class="step-panel-header">
                            <h3>Ringkasan Pengajuan</h3>
                            <span class="step-counter-pill">Langkah 5 dari 5</span>
                        </div>

                        <div class="review-sections-stack">
                            <div class="review-group-card">
                                <div class="review-group-title">1. Informasi Peminjaman</div>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Auditorium</span>
                                        <span class="review-field-value"><i data-lucide="building-2"></i><span id="reviewAuditorium">-</span></span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Tanggal Kegiatan</span>
                                        <span class="review-field-value"><i data-lucide="calendar"></i><span id="reviewBookingDate">-</span></span>
                                    </div>
                                    <div class="review-field-item is-full">
                                        <span class="review-field-label">Sesi Peminjaman</span>
                                        <span class="review-field-value"><i data-lucide="clock"></i><span id="reviewSession">-</span></span>
                                    </div>
                                </div>
                            </div>

                            <div class="review-group-card">
                                <div class="review-group-title">2. Data Peminjam</div>
                                <div class="review-grid-rows">
                                    @foreach($applicantSummaryRows as $row)
                                        <div class="review-field-item">
                                            <span class="review-field-label">{{ $row['label'] }}</span>
                                            <span class="review-field-value"><i data-lucide="{{ $row['icon'] }}"></i><span>{{ $row['text'] }}</span></span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="review-group-card">
                                <div class="review-group-title">3. Informasi Kegiatan</div>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Nama Kegiatan</span>
                                        <span class="review-field-value"><i data-lucide="sparkles"></i><span id="reviewEventName">-</span></span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">{{ $isEmployee ? 'Unit Kerja / Organisasi' : 'Organisasi Mahasiswa (Ormawa)' }}</span>
                                        <span class="review-field-value"><i data-lucide="users"></i><span id="reviewOrganization">-</span></span>
                                    </div>
                                    <div class="review-field-item is-full">
                                        <span class="review-field-label">Deskripsi Kegiatan</span>
                                        <span class="review-field-value" style="font-weight:600;"><i data-lucide="align-left"></i><span id="reviewEventDescription">-</span></span>
                                    </div>
                                </div>
                            </div>

                            <div class="review-group-card">
                                <div class="review-group-title">4. Dokumen Surat &amp; Proposal</div>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Nomor Surat</span>
                                        <span class="review-field-value"><i data-lucide="hash"></i><span id="reviewSuratNumber">-</span></span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Tanggal Surat</span>
                                        <span class="review-field-value"><i data-lucide="calendar-check"></i><span id="reviewSuratDate">-</span></span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Surat Peminjaman (PDF)</span>
                                        <div id="reviewSuratFileWrap">
                                            <button type="button" class="review-preview-btn" id="reviewSuratPreviewBtn" style="display:none;">
                                                <i data-lucide="file-text" style="width:14px;height:14px;"></i>
                                                <span id="reviewSuratFileName">-</span>
                                                <span id="reviewSuratFileSize"></span>
                                            </button>
                                            <span class="review-field-value" id="reviewSuratFileEmpty">Belum diunggah</span>
                                        </div>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Proposal Kegiatan (PDF)</span>
                                        <div id="reviewProposalFileWrap">
                                            <button type="button" class="review-preview-btn" id="reviewProposalPreviewBtn" style="display:none;">
                                                <i data-lucide="file-text" style="width:14px;height:14px;"></i>
                                                <span id="reviewProposalFileName">-</span>
                                                <span id="reviewProposalFileSize"></span>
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
                        <div class="preview-media-overlay"><h4 id="previewAudName">-</h4></div>
                    </div>

                    <div class="preview-info">
                        <div class="preview-meta-row">
                            <span>Kapasitas Ruangan</span>
                            <strong id="previewAudCapacity">-</strong>
                        </div>
                        <div class="preview-detail-list">
                            <div class="preview-detail-row"><span class="preview-detail-label">Lokasi Kampus</span><span class="preview-detail-value" id="previewAudCampus">-</span></div>
                            <div class="preview-detail-row"><span class="preview-detail-label">Lokasi Gedung</span><span class="preview-detail-value" id="previewAudBuilding">-</span></div>
                            <div class="preview-detail-row"><span class="preview-detail-label">Jam Operasional</span><span class="preview-detail-value" id="previewAudHours">-</span></div>
                            <div class="preview-detail-row"><span class="preview-detail-label">Deskripsi</span><span class="preview-detail-value" id="previewAudDescription">-</span></div>
                        </div>
                        <span class="preview-facilities-label">Fasilitas Tersedia</span>
                        <div class="preview-facility-tags" id="previewAudFacilities"></div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

{{-- POP-UP WAJIB LENGKAPI PROFIL (TIDAK BISA DI-CLOSE) --}}
<div class="profile-guard-backdrop" id="profileGuardModal" role="dialog" aria-modal="true" aria-labelledby="profileGuardTitle">
    <div class="profile-guard-modal" tabindex="-1">
        <div class="profile-guard-head">
            <div class="profile-guard-icon-wrap" aria-hidden="true">
                <i data-lucide="user-x" style="width:20px;height:20px;"></i>
            </div>
        </div>
        <h3 class="profile-guard-title" id="profileGuardTitle">Data Profil Belum Lengkap</h3>
        <p class="profile-guard-desc">
            Anda wajib melengkapi data profil terlebih dahulu sebelum dapat mengajukan peminjaman auditorium.
        </p>
        <div class="profile-guard-list-box">
            <span class="profile-guard-list-title">Field yang wajib dilengkapi:</span>
            <div class="profile-guard-chips" id="profileGuardChips"></div>
        </div>
        <div class="profile-guard-actions">
            <a href="{{ $profileEditUrl }}" class="profile-guard-btn-primary" id="profileGuardGoBtn">
                <i data-lucide="user-pen" style="width:15px;height:15px;"></i>
                <span>Lengkapi Profil Sekarang</span>
            </a>
        </div>
    </div>
</div>

{{-- MODAL PRATINJAU PDF --}}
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
document.addEventListener('DOMContentLoaded', () => {
    const pageWrapper = document.getElementById('bookingPageWrapper');
    const profileGuardModal = document.getElementById('profileGuardModal');
    const profileGuardChips = document.getElementById('profileGuardChips');
    const profileGuardGoBtn = document.getElementById('profileGuardGoBtn');
    const docPreviewModal = document.getElementById('docPreviewModal');

    /* ==========================================================================
       1. POPUP SCROLL LOCK & PROFILE COMPLETENESS GUARD
       ========================================================================== */
    let savedHtmlOverflow = '';
    let savedBodyOverflow = '';
    let savedBodyPaddingRight = '';

    const syncPopupScrollLock = () => {
        const isLocked = Boolean(
            profileGuardModal?.classList.contains('is-open') ||
            docPreviewModal?.classList.contains('is-open')
        );
        const htmlEl = document.documentElement;
        const bodyEl = document.body;

        if (isLocked) {
            if (!htmlEl.classList.contains('bp-popup-locked')) {
                const scrollbarWidth = window.innerWidth - htmlEl.clientWidth;
                savedHtmlOverflow = htmlEl.style.overflow;
                savedBodyOverflow = bodyEl.style.overflow;
                savedBodyPaddingRight = bodyEl.style.paddingRight;

                htmlEl.classList.add('bp-popup-locked');
                htmlEl.style.overflow = 'hidden';
                bodyEl.style.overflow = 'hidden';
                if (scrollbarWidth > 0) bodyEl.style.paddingRight = `${scrollbarWidth}px`;
            }
        } else if (htmlEl.classList.contains('bp-popup-locked')) {
            htmlEl.classList.remove('bp-popup-locked');
            htmlEl.style.overflow = savedHtmlOverflow;
            bodyEl.style.overflow = savedBodyOverflow;
            bodyEl.style.paddingRight = savedBodyPaddingRight;
        }
    };

    const isProfileComplete = pageWrapper?.dataset.profileComplete === '1';
    let missingProfileFields = [];
    try {
        missingProfileFields = JSON.parse(pageWrapper?.dataset.missingFields || '[]') || [];
    } catch {}

    const openProfileIncompleteModal = (customFields = null, customUrl = null) => {
        if (!profileGuardModal) return;
        if (profileGuardModal.parentElement !== document.body) {
            document.body.appendChild(profileGuardModal);
        }

        const fields = Array.isArray(customFields) && customFields.length > 0
            ? customFields
            : (missingProfileFields.length > 0 ? missingProfileFields : ['Data Profil']);

        if (profileGuardChips) {
            profileGuardChips.innerHTML = '';
            fields.forEach(field => {
                const chip = document.createElement('span');
                chip.className = 'profile-guard-chip';
                chip.textContent = field;
                profileGuardChips.appendChild(chip);
            });
        }
        if (customUrl && profileGuardGoBtn) profileGuardGoBtn.href = customUrl;
        window.lucide?.createIcons();
        profileGuardModal.classList.add('is-open');
        syncPopupScrollLock();
    };

    if (!isProfileComplete) {
        openProfileIncompleteModal(missingProfileFields, pageWrapper?.dataset.profileUrl || null);
    }

    const getActiveBackdrop = () => profileGuardModal?.classList.contains('is-open')
        ? profileGuardModal
        : (docPreviewModal?.classList.contains('is-open') ? docPreviewModal : null);

    document.addEventListener('wheel', e => {
        const activeBackdrop = getActiveBackdrop();
        if (!activeBackdrop) return;
        const scrollBox = activeBackdrop.querySelector('.profile-guard-modal, .doc-preview-modal');
        if (!scrollBox || !scrollBox.contains(e.target)) {
            e.preventDefault();
            return;
        }
        const atTop = scrollBox.scrollTop <= 0 && e.deltaY < 0;
        const atBottom = (scrollBox.scrollTop + scrollBox.clientHeight >= scrollBox.scrollHeight - 1) && e.deltaY > 0;
        if (atTop || atBottom || scrollBox.scrollHeight <= scrollBox.clientHeight) e.preventDefault();
    }, { passive: false });

    document.addEventListener('touchmove', e => {
        const activeBackdrop = getActiveBackdrop();
        if (!activeBackdrop) return;
        const scrollBox = activeBackdrop.querySelector('.profile-guard-modal, .doc-preview-modal');
        if (!scrollBox || !scrollBox.contains(e.target) || scrollBox.scrollHeight <= scrollBox.clientHeight) {
            e.preventDefault();
        }
    }, { passive: false });

    /* ==========================================================================
       2. ELEMENTS & STATE INITIALIZATION
       ========================================================================== */
    const formEl = document.getElementById('multiStepBookingForm');
    const bookingLayout = document.getElementById('bookingLayout');
    const summarySidebar = document.getElementById('summarySidebar');
    const viewportEl = document.getElementById('wizardStepsViewport');
    const stepItems = Array.from(document.querySelectorAll('.wizard-step-item'));
    const stepPanels = Array.from(document.querySelectorAll('.form-step-panel'));
    const btnPrevStep = document.getElementById('btnPrevStep');
    const btnNextStep = document.getElementById('btnNextStep');
    const btnSubmitBooking = document.getElementById('btnSubmitBooking');
    const wizardNavFooter = document.getElementById('wizardNavFooter');

    const auditoriumSelect = document.getElementById('auditoriumSelect');
    const auditoriumError = document.getElementById('auditoriumError');
    const bookingDateInput = document.getElementById('bookingDateInput');
    const bookingDateWarning = document.getElementById('bookingDateWarning');
    const sessionCards = document.querySelectorAll('.session-card');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const sessionError = document.getElementById('sessionError');

    const eventNameInput = document.getElementById('eventNameInput');
    const organizationInput = document.getElementById('organizationInput');
    const organizationError = document.getElementById('organizationError');
    const eventDescriptionInput = document.getElementById('eventDescriptionInput');

    const suratNumberInput = document.getElementById('surat_number');
    const suratDateInput = document.getElementById('surat_date');
    const suratInput = document.getElementById('surat');
    const proposalInput = document.getElementById('proposal');

    const previewCard = document.getElementById('auditoriumPreviewCard');
    const previewSlidesTrack = document.getElementById('previewSlidesTrack');
    const previewSlideDots = document.getElementById('previewSlideDots');
    const previewFallback = document.getElementById('previewFallback');
    const previewAudName = document.getElementById('previewAudName');
    const previewAudCapacity = document.getElementById('previewAudCapacity');
    const previewAudCampus = document.getElementById('previewAudCampus');
    const previewAudBuilding = document.getElementById('previewAudBuilding');
    const previewAudHours = document.getElementById('previewAudHours');
    const previewAudDescription = document.getElementById('previewAudDescription');
    const previewAudFacilities = document.getElementById('previewAudFacilities');

    const docPreviewTitle = document.getElementById('docPreviewTitle');
    const docPreviewFrame = document.getElementById('docPreviewFrame');
    const docPreviewCloseBtn = document.getElementById('docPreviewCloseBtn');

    if (docPreviewModal && docPreviewModal.parentElement !== document.body) {
        document.body.appendChild(docPreviewModal);
    }

    const totalSteps = 5;
    let currentStep = Math.min(totalSteps, Math.max(1, parseInt(formEl?.dataset.initialWizardStep || '1', 10)));
    let maxUnlockedStep = currentStep;
    let isStepTransitioning = false;
    let currentPreviewBlobUrl = null;
    let slideIntervalId = null;
    let currentSlideIndex = 0;

    /* ==========================================================================
       3. DRAFT PERSISTENCE (SERVER & LOCALSTORAGE)
       ========================================================================== */
    const CURRENT_USER_ID = formEl?.dataset.userId || 'guest';
    const DRAFT_SYNC_URL = formEl?.dataset.draftUrl || '';
    const CSRF_TOKEN = formEl?.dataset.csrfToken || '';
    const DRAFT_STORAGE_KEY = `sipadu_booking_drafts_user_${CURRENT_USER_ID}`;
    const DRAFT_TTL_MS = 7 * 24 * 60 * 60 * 1000;
    const urlQueryParams = new URLSearchParams(window.location.search);
    const requestedDraftId = urlQueryParams.get('draft_id') || document.getElementById('draftIdInput')?.value || '';
    let activeDraftId = requestedDraftId || null;

    let SERVER_DRAFT_DATA = null;
    try {
        const parsedServer = JSON.parse(formEl?.dataset.serverDraft || 'null');
        if (parsedServer && typeof parsedServer === 'object' && Object.keys(parsedServer).length > 0) {
            SERVER_DRAFT_DATA = parsedServer;
        }
    } catch {}

    const isDraftExpired = (draftObj, nowMs = Date.now()) => {
        if (!draftObj || typeof draftObj !== 'object') return true;
        let ts = draftObj.updated_at ? Date.parse(draftObj.updated_at) : NaN;
        if (Number.isNaN(ts) && typeof draftObj.id === 'string') {
            const m = draftObj.id.match(/^draft_(\d+)$/);
            if (m) {
                const raw = Number(m[1]);
                ts = raw > 9999999999 ? raw : raw * 1000;
            }
        }
        return Number.isNaN(ts) ? true : (nowMs - ts) > DRAFT_TTL_MS;
    };

    const readDraftsList = () => {
        try {
            const parsed = JSON.parse(localStorage.getItem(DRAFT_STORAGE_KEY) || '[]');
            if (!Array.isArray(parsed)) return [];
            const nowMs = Date.now();
            const valid = parsed.filter(d => !isDraftExpired(d, nowMs));
            if (valid.length !== parsed.length) writeDraftsList(valid);
            return valid;
        } catch {
            return [];
        }
    };

    const writeDraftsList = list => {
        try {
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(list));
        } catch (e) {
            console.warn('Gagal menyimpan draft pengajuan:', e);
        }
    };

    let serverSyncTimer = null;
    const syncDraftToServer = (payload, isUnloading = false) => {
        if (!DRAFT_SYNC_URL || !CSRF_TOKEN || !payload?.id) return;
        const bodyData = JSON.stringify({
            draft_key: payload.id,
            draft_code: payload.draft_code || '',
            auditorium_id: payload.auditorium_id || '',
            auditorium_name: payload.auditorium_name || '',
            booking_date: payload.booking_date || '',
            start_time: payload.start_time || '',
            end_time: payload.end_time || '',
            event_name: payload.event_name || '',
            organization: payload.organization || '',
            event_description: payload.event_description || '',
            surat_number: payload.surat_number || '',
            surat_date: payload.surat_date || '',
            updated_at: payload.updated_at || new Date().toISOString(),
        });

        fetch(DRAFT_SYNC_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: bodyData,
            keepalive: isUnloading,
        }).catch(() => {});
    };

    const saveCurrentDraft = (isUnloading = false) => {
        if (!isProfileComplete) return;

        const minAllowedDate = bookingDateInput?.dataset.minDate || bookingDateInput?.min || '';
        const rawDraftDate = (bookingDateInput?.value || '').trim();
        const safeDraftDate = (rawDraftDate && (!minAllowedDate || rawDraftDate >= minAllowedDate)) ? rawDraftDate : '';

        const audVal = (auditoriumSelect?.value || '').trim();
        const audOption = audVal ? document.querySelector(`.glass-select[data-glass-select="auditorium"] .glass-select-option[data-value="${CSS.escape(audVal)}"]`) : null;
        const audName = audOption?.dataset.name || '';

        const payload = {
            auditorium_id: audVal,
            auditorium_name: audName,
            booking_date: safeDraftDate,
            start_time: (startTimeInput?.value || '').trim(),
            end_time: (endTimeInput?.value || '').trim(),
            event_name: (eventNameInput?.value || '').trim(),
            organization: (organizationInput?.value || '').trim(),
            event_description: (eventDescriptionInput?.value || '').trim(),
            surat_number: (suratNumberInput?.value || '').trim(),
            surat_date: (suratDateInput?.value || '').trim(),
        };

        const hasMeaningfulInput = Object.entries(payload).some(([key, val]) => key !== 'auditorium_name' && val !== '');
        if (!hasMeaningfulInput) return;

        const drafts = readDraftsList();
        const existingIndex = activeDraftId ? drafts.findIndex(item => item.id === activeDraftId) : -1;

        if (!activeDraftId) {
            activeDraftId = `draft_${Date.now()}`;
            const draftInput = document.getElementById('draftIdInput');
            if (draftInput) draftInput.value = activeDraftId;
        }

        const existingDraft = existingIndex >= 0 ? drafts[existingIndex] : null;
        const existingNumberMatch = String(existingDraft?.draft_code || SERVER_DRAFT_DATA?.draft_code || '').match(/(\d+)$/);
        const maxSequence = drafts.reduce((maxSeq, item, idx) => {
            const m = String(item?.draft_code || '').match(/(\d+)$/);
            const num = m ? parseInt(m[1], 10) : (idx + 1);
            return Number.isFinite(num) && num > maxSeq ? num : maxSeq;
        }, 0);

        const nextSeq = existingNumberMatch ? parseInt(existingNumberMatch[1], 10) : (maxSequence + 1);
        const draftCode = `DRAFT-${String(Math.max(1, nextSeq)).padStart(4, '0')}`;

        const record = {
            id: activeDraftId,
            draft_code: draftCode,
            ...payload,
            updated_at: new Date().toISOString(),
        };

        if (existingIndex >= 0) {
            drafts[existingIndex] = record;
        } else {
            drafts.unshift(record);
        }

        writeDraftsList(drafts);

        if (isUnloading) {
            clearTimeout(serverSyncTimer);
            syncDraftToServer(record, true);
        } else {
            clearTimeout(serverSyncTimer);
            serverSyncTimer = setTimeout(() => syncDraftToServer(record, false), 650);
        }
    };

    const removeDraftById = draftId => {
        if (!draftId) return;
        writeDraftsList(readDraftsList().filter(item => item.id !== draftId));
    };

    /* ==========================================================================
       4. CUSTOM GLASS SELECT INITIALIZATION
       ========================================================================== */
    const allGlassSelects = Array.from(document.querySelectorAll('.glass-select'));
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
        const searchInput = selectEl.querySelector('[data-glass-search]');
        const groupLabels = Array.from(selectEl.querySelectorAll('.glass-select-group-label'));
        const emptyEl = selectEl.querySelector('[data-glass-empty]');
        const placeholderText = trigger?.dataset.placeholder || '-- Pilih opsi --';

        const applySearchFilter = () => {
            if (!searchInput) return;
            const query = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            options.forEach(opt => {
                const hay = (opt.dataset.searchText || opt.dataset.name || opt.textContent || '').toLowerCase();
                const match = query === '' || hay.includes(query);
                opt.style.display = match ? '' : 'none';
                if (match) visibleCount++;
            });

            groupLabels.forEach(lbl => {
                const groupName = lbl.dataset.groupLabel || '';
                const hasVisibleChild = options.some(opt => opt.dataset.group === groupName && opt.style.display !== 'none');
                lbl.style.display = hasVisibleChild ? '' : 'none';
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
            if (trigger) trigger.classList.toggle('is-placeholder', !matched);

            if (!silent) {
                if (key === 'auditorium') {
                    if (auditoriumError) auditoriumError.style.display = 'none';
                    updateAuditoriumPreview();
                    syncReviewData();
                    saveCurrentDraft();
                } else if (key === 'organization') {
                    if (organizationError) organizationError.style.display = 'none';
                    syncReviewData();
                    saveCurrentDraft();
                }
            }
        };

        trigger?.addEventListener('click', e => {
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

        searchInput?.addEventListener('click', e => e.stopPropagation());
        searchInput?.addEventListener('input', applySearchFilter);

        options.forEach(opt => {
            opt.addEventListener('click', e => {
                e.preventDefault();
                e.stopPropagation();
                setValue(opt.dataset.value, false);
                selectEl.classList.remove('is-open');
                trigger?.setAttribute('aria-expanded', 'false');
            });
        });

        if (key) glassSelectControllers[key] = { setValue };
    });

    document.addEventListener('click', () => closeAllGlassSelects(null));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeAllGlassSelects(null);
    });

    /* ==========================================================================
       5. DATE VALIDATION (H-7), SESSION PICKER & SIDEBAR PREVIEW
       ========================================================================== */
    const formatIndonesianDate = dateStr => {
        if (!dateStr || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return '-';
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const [y, m, d] = dateStr.split('-').map(Number);
        return (!y || !m || !d || !months[m - 1]) ? dateStr : `${String(d).padStart(2, '0')} ${months[m - 1]} ${y}`;
    };

    const getMinBookingDate = () => bookingDateInput?.dataset.minDate || bookingDateInput?.min || '';

    const validateMinBookingDate = (showMessage = true) => {
        if (!bookingDateInput) return true;
        const val = (bookingDateInput.value || '').trim();
        const minDate = getMinBookingDate();
        const minLabel = bookingDateInput.dataset.minDateLabel || formatIndonesianDate(minDate);

        if (!val) {
            bookingDateInput.setCustomValidity('');
            if (bookingDateWarning) bookingDateWarning.style.display = 'none';
            return false;
        }

        if (minDate && val < minDate) {
            const msg = `Tanggal kegiatan tidak memenuhi batas H-7. Peminjaman wajib diajukan minimal 7 hari sebelum kegiatan (paling cepat tanggal ${minLabel}).`;
            bookingDateInput.setCustomValidity(msg);
            if (bookingDateWarning && showMessage) {
                bookingDateWarning.textContent = msg;
                bookingDateWarning.style.display = 'block';
            }
            return false;
        }

        bookingDateInput.setCustomValidity('');
        if (bookingDateWarning) bookingDateWarning.style.display = 'none';
        return true;
    };

    const formatFileSize = bytes => {
        if (!Number.isFinite(bytes) || bytes <= 0) return '';
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const stopAuditoriumSlideshow = () => {
        if (slideIntervalId) {
            clearInterval(slideIntervalId);
            slideIntervalId = null;
        }
    };

    const goToAuditoriumSlide = index => {
        if (!previewSlidesTrack) return;
        const slides = Array.from(previewSlidesTrack.querySelectorAll('.preview-slide-img'));
        const dots = previewSlideDots ? Array.from(previewSlideDots.querySelectorAll('.preview-slide-dot')) : [];
        if (slides.length === 0) return;

        currentSlideIndex = ((index % slides.length) + slides.length) % slides.length;
        slides.forEach((img, idx) => img.classList.toggle('is-active', idx === currentSlideIndex));
        dots.forEach((dot, idx) => dot.classList.toggle('is-active', idx === currentSlideIndex));
    };

    const startAuditoriumSlideshow = totalSlides => {
        stopAuditoriumSlideshow();
        if (totalSlides <= 1) return;
        slideIntervalId = setInterval(() => goToAuditoriumSlide(currentSlideIndex + 1), 3500);
    };

    const renderAuditoriumSlides = imagesList => {
        stopAuditoriumSlideshow();
        currentSlideIndex = 0;

        if (!previewSlidesTrack || !previewSlideDots || !previewFallback) return;
        previewSlidesTrack.innerHTML = '';
        previewSlideDots.innerHTML = '';
        previewSlideDots.style.display = 'none';

        const validUrls = Array.isArray(imagesList) ? imagesList.filter(u => typeof u === 'string' && u.trim() !== '') : [];
        if (validUrls.length === 0) {
            previewFallback.style.display = 'flex';
            return;
        }

        previewFallback.style.display = 'none';
        validUrls.forEach((url, idx) => {
            const img = document.createElement('img');
            img.src = url;
            img.alt = previewAudName?.textContent || 'Foto Auditorium';
            img.className = `preview-slide-img${idx === 0 ? ' is-active' : ''}`;
            img.onerror = function () {
                this.remove();
                const remaining = Array.from(previewSlidesTrack.querySelectorAll('.preview-slide-img'));
                if (remaining.length === 0) {
                    stopAuditoriumSlideshow();
                    previewSlideDots.style.display = 'none';
                    previewFallback.style.display = 'flex';
                } else {
                    goToAuditoriumSlide(0);
                    if (remaining.length <= 1) {
                        stopAuditoriumSlideshow();
                        previewSlideDots.style.display = 'none';
                    }
                }
            };
            previewSlidesTrack.appendChild(img);
        });

        if (validUrls.length > 1) {
            previewSlideDots.style.display = 'flex';
            validUrls.forEach((_, idx) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = `preview-slide-dot${idx === 0 ? ' is-active' : ''}`;
                dot.setAttribute('aria-label', `Foto ${idx + 1}`);
                dot.addEventListener('click', e => {
                    e.stopPropagation();
                    goToAuditoriumSlide(idx);
                    startAuditoriumSlideshow(validUrls.length);
                });
                previewSlideDots.appendChild(dot);
            });
            startAuditoriumSlideshow(validUrls.length);
        }
    };

    const updateAuditoriumPreview = () => {
        const val = auditoriumSelect?.value || '';
        const selectedOption = val ? document.querySelector(`.glass-select[data-glass-select="auditorium"] .glass-select-option[data-value="${CSS.escape(val)}"]`) : null;

        if (!val || !selectedOption) {
            stopAuditoriumSlideshow();
            bookingLayout?.classList.remove('has-sidebar');
            summarySidebar?.classList.remove('is-visible');
            if (previewCard) previewCard.style.display = 'none';
            return;
        }

        const name = selectedOption.dataset.name || '-';
        let imagesList = [];
        try {
            const parsed = JSON.parse(selectedOption.dataset.images || '[]');
            if (Array.isArray(parsed)) imagesList = parsed;
        } catch {}
        if (imagesList.length === 0 && selectedOption.dataset.image) {
            imagesList = [selectedOption.dataset.image];
        }

        const cap = selectedOption.dataset.capacity || 'Belum Tersedia';
        const facilities = (selectedOption.dataset.facilities || '').split('|').map(s => s.trim()).filter(Boolean);

        if (previewAudName) previewAudName.textContent = name;
        if (previewAudCapacity) previewAudCapacity.textContent = cap === 'Belum Tersedia' ? cap : `${cap} Orang`;
        if (previewAudCampus) previewAudCampus.textContent = selectedOption.dataset.campus || 'Belum diisi';
        if (previewAudBuilding) previewAudBuilding.textContent = selectedOption.dataset.building || 'Belum diisi';
        if (previewAudHours) previewAudHours.textContent = selectedOption.dataset.hours || 'Belum diisi';
        if (previewAudDescription) previewAudDescription.textContent = selectedOption.dataset.description || 'Belum ada deskripsi';

        renderAuditoriumSlides(imagesList);

        if (previewAudFacilities) {
            previewAudFacilities.innerHTML = '';
            (facilities.length > 0 ? facilities : ['Standar Auditorium']).forEach(f => {
                const tag = document.createElement('span');
                tag.className = 'preview-facility-tag';
                tag.textContent = f;
                previewAudFacilities.appendChild(tag);
            });
        }

        bookingLayout?.classList.add('has-sidebar');
        summarySidebar?.classList.add('is-visible');
        if (previewCard) previewCard.style.display = 'block';
    };

    const syncSessionCardStates = () => {
        sessionCards.forEach(card => {
            const isMatch = card.dataset.start === startTimeInput.value && card.dataset.end === endTimeInput.value;
            card.classList.toggle('active', isMatch);
        });
    };

    sessionCards.forEach(card => {
        card.addEventListener('click', () => {
            sessionCards.forEach(c => c.classList.remove('active'));
            card.classList.add('active');
            startTimeInput.value = card.dataset.start;
            endTimeInput.value = card.dataset.end;
            if (sessionError) sessionError.style.display = 'none';
            syncReviewData();
            saveCurrentDraft();
        });
    });

    /* ==========================================================================
       6. RESTORE DRAFT DATA
       ========================================================================== */
    (() => {
        let draftData = null;
        if (requestedDraftId) {
            draftData = SERVER_DRAFT_DATA || readDraftsList().find(d => d.id === requestedDraftId) || null;
        }

        if (draftData && !isDraftExpired(draftData)) {
            if (!auditoriumSelect.value && draftData.auditorium_id) {
                glassSelectControllers.auditorium?.setValue(draftData.auditorium_id, true);
            }
            const minAllowedDate = getMinBookingDate();
            if (!bookingDateInput.value && draftData.booking_date && (!minAllowedDate || draftData.booking_date >= minAllowedDate)) {
                bookingDateInput.value = draftData.booking_date;
            }
            if (!startTimeInput.value && draftData.start_time) startTimeInput.value = draftData.start_time;
            if (!endTimeInput.value && draftData.end_time) endTimeInput.value = draftData.end_time;
            if (eventNameInput && !eventNameInput.value && draftData.event_name) eventNameInput.value = draftData.event_name;
            if (!organizationInput.value && draftData.organization) {
                glassSelectControllers.organization?.setValue(draftData.organization, true);
            }
            if (eventDescriptionInput && !eventDescriptionInput.value && draftData.event_description) {
                eventDescriptionInput.value = draftData.event_description;
            }
            if (suratNumberInput && !suratNumberInput.value && draftData.surat_number) suratNumberInput.value = draftData.surat_number;
            if (suratDateInput && !suratDateInput.value && draftData.surat_date) suratDateInput.value = draftData.surat_date;
        }
    })();

    validateMinBookingDate(false);
    updateAuditoriumPreview();
    syncSessionCardStates();

    /* ==========================================================================
       7. PDF UPLOAD DROPZONE & MODAL PREVIEW
       ========================================================================== */
    const setupPdfDropzone = ({ inputEl, dropzoneEl, uploadedCardEl, fileNameEl, fileSizeEl, removeBtnEl, warningEl, labelText }) => {
        if (!inputEl || !dropzoneEl || !uploadedCardEl) return;

        const showWarning = msg => {
            if (!warningEl) return;
            warningEl.textContent = msg;
            warningEl.style.display = 'block';
        };

        const hideWarning = () => {
            if (!warningEl) return;
            warningEl.textContent = '';
            warningEl.style.display = 'none';
        };

        const renderFileState = file => {
            if (!file) {
                dropzoneEl.style.display = 'flex';
                uploadedCardEl.classList.remove('is-visible');
                if (fileNameEl) fileNameEl.textContent = '-';
                if (fileSizeEl) fileSizeEl.textContent = '-';
                syncReviewData();
                return;
            }
            if (fileNameEl) fileNameEl.textContent = file.name;
            if (fileSizeEl) fileSizeEl.textContent = `(${formatFileSize(file.size)})`;
            dropzoneEl.style.display = 'none';
            uploadedCardEl.classList.add('is-visible');
            syncReviewData();
        };

        const validateAndAssignFile = file => {
            hideWarning();
            if (!file) {
                renderFileState(null);
                return;
            }

            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
            if (!isPdf) {
                inputEl.value = '';
                renderFileState(null);
                showWarning(`Format file ${labelText} harus berupa PDF (.pdf).`);
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                inputEl.value = '';
                renderFileState(null);
                showWarning(`Ukuran file ${labelText} melebihi batas maksimal 5 MB.`);
                return;
            }

            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                inputEl.files = dt.files;
            } catch {}

            renderFileState(file);
        };

        dropzoneEl.addEventListener('click', () => inputEl.click());
        dropzoneEl.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                inputEl.click();
            }
        });

        ['dragenter', 'dragover'].forEach(evtName => {
            dropzoneEl.addEventListener(evtName, e => {
                e.preventDefault();
                dropzoneEl.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(evtName => {
            dropzoneEl.addEventListener(evtName, e => {
                e.preventDefault();
                dropzoneEl.classList.remove('is-dragover');
            });
        });

        dropzoneEl.addEventListener('drop', e => {
            const file = e.dataTransfer?.files?.[0];
            if (file) validateAndAssignFile(file);
        });

        inputEl.addEventListener('change', () => validateAndAssignFile(inputEl.files?.[0] || null));

        removeBtnEl?.addEventListener('click', e => {
            e.preventDefault();
            e.stopPropagation();
            inputEl.value = '';
            hideWarning();
            renderFileState(null);
        });
    };

    const closePdfPreviewModal = () => {
        if (!docPreviewModal) return;
        docPreviewModal.classList.remove('is-open');
        syncPopupScrollLock();
        if (docPreviewFrame) docPreviewFrame.src = 'about:blank';
        if (currentPreviewBlobUrl) {
            URL.revokeObjectURL(currentPreviewBlobUrl);
            currentPreviewBlobUrl = null;
        }
    };

    const openPdfPreviewModal = file => {
        if (!file || !docPreviewModal || !docPreviewFrame) return;
        if (currentPreviewBlobUrl) URL.revokeObjectURL(currentPreviewBlobUrl);
        currentPreviewBlobUrl = URL.createObjectURL(file);
        if (docPreviewTitle) docPreviewTitle.textContent = file.name;
        docPreviewFrame.src = currentPreviewBlobUrl;
        docPreviewModal.classList.add('is-open');
        syncPopupScrollLock();
    };

    docPreviewCloseBtn?.addEventListener('click', closePdfPreviewModal);
    docPreviewModal?.addEventListener('click', e => {
        if (e.target === docPreviewModal) closePdfPreviewModal();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && docPreviewModal?.classList.contains('is-open')) closePdfPreviewModal();
    });

    /* ==========================================================================
       8. REVIEW SUMMARY & WIZARD STEP NAVIGATION
       ========================================================================== */
    function syncReviewData() {
        const audVal = auditoriumSelect?.value || '';
        const selectedOption = audVal ? document.querySelector(`.glass-select[data-glass-select="auditorium"] .glass-select-option[data-value="${CSS.escape(audVal)}"]`) : null;
        const activeSessionCard = document.querySelector('.session-card.active');

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setText('reviewAuditorium', selectedOption ? (selectedOption.dataset.name || '-') : '-');
        setText('reviewBookingDate', formatIndonesianDate(bookingDateInput?.value || ''));

        if (activeSessionCard) {
            setText('reviewSession', `${activeSessionCard.dataset.label} (${activeSessionCard.dataset.start} - ${activeSessionCard.dataset.end})`);
        } else if (startTimeInput?.value && endTimeInput?.value) {
            setText('reviewSession', `${startTimeInput.value} - ${endTimeInput.value}`);
        } else {
            setText('reviewSession', '-');
        }

        setText('reviewEventName', (eventNameInput?.value || '').trim() || '-');
        setText('reviewOrganization', (organizationInput?.value || '').trim() || '-');
        setText('reviewEventDescription', (eventDescriptionInput?.value || '').trim() || 'Tidak ada deskripsi tambahan.');
        setText('reviewSuratNumber', (suratNumberInput?.value || '').trim() || '-');
        setText('reviewSuratDate', formatIndonesianDate(suratDateInput?.value || ''));

        const syncReviewFile = (file, btnId, nameId, sizeId, emptyId) => {
            const btn = document.getElementById(btnId);
            const nameEl = document.getElementById(nameId);
            const sizeEl = document.getElementById(sizeId);
            const emptyEl = document.getElementById(emptyId);

            if (file) {
                if (nameEl) nameEl.textContent = file.name;
                if (sizeEl) sizeEl.textContent = `(${formatFileSize(file.size)})`;
                if (btn) btn.style.display = 'inline-flex';
                if (emptyEl) emptyEl.style.display = 'none';
            } else {
                if (btn) btn.style.display = 'none';
                if (emptyEl) emptyEl.style.display = 'inline-flex';
            }
        };

        syncReviewFile(suratInput?.files?.[0], 'reviewSuratPreviewBtn', 'reviewSuratFileName', 'reviewSuratFileSize', 'reviewSuratFileEmpty');
        syncReviewFile(proposalInput?.files?.[0], 'reviewProposalPreviewBtn', 'reviewProposalFileName', 'reviewProposalFileSize', 'reviewProposalFileEmpty');
    }

    document.getElementById('reviewSuratPreviewBtn')?.addEventListener('click', () => {
        const file = suratInput?.files?.[0];
        if (file) openPdfPreviewModal(file);
    });
    document.getElementById('reviewProposalPreviewBtn')?.addEventListener('click', () => {
        const file = proposalInput?.files?.[0];
        if (file) openPdfPreviewModal(file);
    });

    setupPdfDropzone({
        inputEl: suratInput,
        dropzoneEl: document.getElementById('suratDropzone'),
        uploadedCardEl: document.getElementById('suratUploadedCard'),
        fileNameEl: document.getElementById('suratFileName'),
        fileSizeEl: document.getElementById('suratFileSize'),
        removeBtnEl: document.getElementById('suratRemoveBtn'),
        warningEl: document.getElementById('suratWarning'),
        labelText: 'Surat Peminjaman',
    });

    setupPdfDropzone({
        inputEl: proposalInput,
        dropzoneEl: document.getElementById('proposalDropzone'),
        uploadedCardEl: document.getElementById('proposalUploadedCard'),
        fileNameEl: document.getElementById('proposalFileName'),
        fileSizeEl: document.getElementById('proposalFileSize'),
        removeBtnEl: document.getElementById('proposalRemoveBtn'),
        warningEl: document.getElementById('proposalWarning'),
        labelText: 'Proposal Kegiatan',
    });

    const validateStep = step => {
        if (!isProfileComplete) {
            openProfileIncompleteModal();
            return false;
        }

        if (step === 1) {
            if (!auditoriumSelect?.value) {
                if (auditoriumError) auditoriumError.style.display = 'block';
                document.getElementById('auditoriumSelectTrigger')?.focus();
                return false;
            }
            if (auditoriumError) auditoriumError.style.display = 'none';

            if (!bookingDateInput?.value) {
                bookingDateInput?.reportValidity();
                bookingDateInput?.focus();
                return false;
            }
            if (!validateMinBookingDate(true)) {
                bookingDateInput?.reportValidity();
                bookingDateInput?.focus();
                return false;
            }

            if (!startTimeInput?.value || !endTimeInput?.value) {
                if (sessionError) sessionError.style.display = 'block';
                return false;
            }
            if (sessionError) sessionError.style.display = 'none';
            return true;
        }

        if (step === 3) {
            if (!eventNameInput?.checkValidity()) {
                eventNameInput?.reportValidity();
                eventNameInput?.focus();
                return false;
            }
            if (!organizationInput?.value) {
                if (organizationError) organizationError.style.display = 'block';
                document.getElementById('organizationSelectTrigger')?.focus();
                return false;
            }
            if (organizationError) organizationError.style.display = 'none';
            return true;
        }

        if (step === 4) {
            if (!suratNumberInput?.checkValidity()) {
                suratNumberInput?.reportValidity();
                suratNumberInput?.focus();
                return false;
            }
            if (!suratDateInput?.checkValidity()) {
                suratDateInput?.reportValidity();
                suratDateInput?.focus();
                return false;
            }
            if (!suratInput?.files?.length) {
                const w = document.getElementById('suratWarning');
                if (w) {
                    w.textContent = 'Silakan unggah berkas Surat Peminjaman (PDF) terlebih dahulu.';
                    w.style.display = 'block';
                }
                return false;
            }
            if (!proposalInput?.files?.length) {
                const w = document.getElementById('proposalWarning');
                if (w) {
                    w.textContent = 'Silakan unggah berkas Proposal Kegiatan (PDF) terlebih dahulu.';
                    w.style.display = 'block';
                }
                return false;
            }
            return true;
        }

        return true;
    };

    const goToStep = (targetStep, animate = true) => {
        const nextStep = Math.min(totalSteps, Math.max(1, targetStep));
        const prevStep = currentStep;
        const direction = nextStep >= prevStep ? 'next' : 'prev';

        if (nextStep === totalSteps) syncReviewData();

        stepItems.forEach(item => {
            const num = parseInt(item.dataset.stepTarget, 10);
            item.classList.toggle('is-active', num === nextStep);
            item.classList.toggle('is-completed', num < nextStep);
            if (num === nextStep) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });

        if (btnPrevStep) btnPrevStep.style.display = nextStep > 1 ? 'inline-flex' : 'none';
        if (btnNextStep) btnNextStep.style.display = nextStep < totalSteps ? 'inline-flex' : 'none';
        if (btnSubmitBooking) btnSubmitBooking.style.display = nextStep === totalSteps ? 'inline-flex' : 'none';
        wizardNavFooter?.classList.toggle('is-first-step', nextStep === 1);

        const prevPanel = stepPanels.find(p => parseInt(p.dataset.stepPanel, 10) === prevStep);
        const nextPanel = stepPanels.find(p => parseInt(p.dataset.stepPanel, 10) === nextStep);

        if (!animate || !prevPanel || !nextPanel || prevStep === nextStep || !viewportEl) {
            stepPanels.forEach(p => {
                const isTarget = parseInt(p.dataset.stepPanel, 10) === nextStep;
                p.classList.toggle('is-active', isTarget);
                p.classList.remove('is-entering-next', 'is-entering-prev');
            });
            if (viewportEl) viewportEl.style.height = 'auto';
            currentStep = nextStep;
            return;
        }

        isStepTransitioning = true;
        const startHeight = prevPanel.offsetHeight;
        viewportEl.style.height = `${startHeight}px`;
        viewportEl.classList.add('is-animating');

        prevPanel.classList.remove('is-active', 'is-entering-next', 'is-entering-prev');
        nextPanel.classList.remove('is-entering-next', 'is-entering-prev');
        nextPanel.classList.add('is-active', direction === 'next' ? 'is-entering-next' : 'is-entering-prev');

        const endHeight = nextPanel.offsetHeight;
        void viewportEl.offsetHeight;
        requestAnimationFrame(() => { viewportEl.style.height = `${endHeight}px`; });

        currentStep = nextStep;
        setTimeout(() => {
            nextPanel.classList.remove('is-entering-next', 'is-entering-prev');
            viewportEl.classList.remove('is-animating');
            viewportEl.style.height = 'auto';
            isStepTransitioning = false;
        }, 380);
    };

    btnNextStep?.addEventListener('click', () => {
        if (isStepTransitioning || !validateStep(currentStep)) return;
        saveCurrentDraft();
        const target = currentStep + 1;
        if (target > maxUnlockedStep) maxUnlockedStep = target;
        goToStep(target, true);
        formEl?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    btnPrevStep?.addEventListener('click', () => {
        if (isStepTransitioning || currentStep <= 1) return;
        saveCurrentDraft();
        goToStep(currentStep - 1, true);
        formEl?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    stepItems.forEach(item => {
        item.addEventListener('click', () => {
            if (isStepTransitioning) return;
            const target = parseInt(item.dataset.stepTarget, 10);
            if (target === currentStep) return;

            if (target < currentStep) {
                saveCurrentDraft();
                goToStep(target, true);
                return;
            }

            if (target <= maxUnlockedStep) {
                for (let s = currentStep; s < target; s++) {
                    if (!validateStep(s)) return;
                }
                saveCurrentDraft();
                goToStep(target, true);
            }
        });
    });

    // Auto-save listeners
    [bookingDateInput, eventNameInput, eventDescriptionInput, suratNumberInput, suratDateInput].forEach(el => {
        el?.addEventListener('input', () => {
            if (el === bookingDateInput) validateMinBookingDate(true);
            saveCurrentDraft();
        });
        el?.addEventListener('change', () => {
            if (el === bookingDateInput) validateMinBookingDate(true);
            saveCurrentDraft();
        });
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') saveCurrentDraft(true);
    });
    window.addEventListener('pagehide', () => saveCurrentDraft(true));

    let isSubmittingBooking = false;
    formEl?.addEventListener('submit', e => {
        if (!isProfileComplete) {
            e.preventDefault();
            openProfileIncompleteModal();
            return;
        }
        if (isSubmittingBooking) {
            e.preventDefault();
            return;
        }
        for (const stepNum of [1, 3, 4]) {
            if (!validateStep(stepNum)) {
                e.preventDefault();
                goToStep(stepNum, true);
                return;
            }
        }
        isSubmittingBooking = true;
        removeDraftById(activeDraftId);
        if (btnSubmitBooking) {
            btnSubmitBooking.disabled = true;
            btnSubmitBooking.style.opacity = '.72';
            btnSubmitBooking.style.cursor = 'not-allowed';
            btnSubmitBooking.innerHTML = '<span>Mengirim Pengajuan...</span>';
        }
    });

    window.lucide?.createIcons();
    goToStep(currentStep, false);
    syncReviewData();
});
</script>
@endsection
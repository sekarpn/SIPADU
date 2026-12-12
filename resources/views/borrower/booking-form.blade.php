@extends('layouts.panel')

@section('panel')
@php
$user = auth()->user();
$role = strtolower((string) data_get($user, 'role', 'mahasiswa'));
$isEmployee = in_array($role, ['pegawai', 'dosen', 'tendik', 'dosen & tendik'], true);
$routePrefix = $isEmployee ? 'pegawai' : 'borrower';
$urlPrefix = $isEmployee ? 'pegawai' : 'mahasiswa';

$isEditMode = isset($booking) && $booking instanceof \App\Models\Booking;
$editBookingCode = $isEditMode
? ($bookingCode ?? (!empty($booking->submission_code) ? (string) $booking->submission_code : 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT)))
: '';

$latestRevisionNote = '';
if ($isEditMode) {
$revHistory = $booking->relationLoaded('histories')
? $booking->histories->sortBy([['created_at', 'desc'], ['id', 'desc']])->firstWhere('to_status', 'Perlu Revisi')
: $booking->histories()->where('to_status', 'Perlu Revisi')->orderByDesc('created_at')->orderByDesc('id')->first();

$rawRev = trim((string) ($revHistory->note ?? $booking->admin_note ?? ''));
if ($rawRev !== '') {
$parts = preg_split("/\r\n\r\n|\n\n/", $rawRev) ?: [];
$lastPart = trim((string) (end($parts) ?: $rawRev));
$stripped = trim((string) preg_replace('/^\[[^\]]+\]\s*/u', '', $lastPart));
$latestRevisionNote = $stripped !== '' ? "[Pengajuan perlu revisi] {$stripped}" : '[Pengajuan perlu revisi]';
}
}

$resolveBookingDocUrl = static function (bool $hasDoc, $bookingModel, string $prefix, string $urlSeg, array $routeCandidates): string {
if (!$hasDoc || !$bookingModel) {
return '';
}
foreach ($routeCandidates as $routeName) {
if (\Illuminate\Support\Facades\Route::has($routeName)) {
try {
return route($routeName, $bookingModel);
} catch (\Throwable) {
// lanjut ke kandidat berikutnya
}
}
}
return url("/{$prefix}/pengajuan/{$bookingModel->id}/{$urlSeg}");
};

$hasExistingSurat = $isEditMode && filled($booking->surat_path);
$hasExistingProposal = $isEditMode && filled($booking->proposal_path);

$existingSuratUrl = $resolveBookingDocUrl(
$hasExistingSurat,
$isEditMode ? $booking : null,
$urlPrefix,
'surat',
[
"{$routePrefix}.booking.letter",
"{$routePrefix}.bookings.letter",
"{$routePrefix}.booking.surat",
"{$routePrefix}.bookings.surat",
]
);

$existingProposalUrl = $resolveBookingDocUrl(
$hasExistingProposal,
$isEditMode ? $booking : null,
$urlPrefix,
'proposal',
[
"{$routePrefix}.booking.proposal",
"{$routePrefix}.bookings.proposal",
]
);

$existingSuratName = $hasExistingSurat ? "Surat-Peminjaman-{$editBookingCode}.pdf" : '';
$existingProposalName = $hasExistingProposal ? "Proposal-Kegiatan-{$editBookingCode}.pdf" : '';

$draftSyncUrl = (!$isEditMode && \Illuminate\Support\Facades\Route::has("{$routePrefix}.booking.draft"))
? route("{$routePrefix}.booking.draft")
: '';
$templateDownloadUrl = \Illuminate\Support\Facades\Route::has("{$routePrefix}.booking.template")
? route("{$routePrefix}.booking.template")
: '#';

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
], static fn ($item) => trim((string) ($item['text'] ?? '')) !== ''));

// Cek masa berlaku draft (7 hari) — hanya aktif di mode buat pengajuan baru
$requestedDraftId = trim((string) request()->query('draft_id', $draftId ?? ''));
$draftExpirationCutoff = \Carbon\Carbon::now('Asia/Jakarta')->subDays(7);
$rawActiveDraft = (!$isEditMode && $requestedDraftId !== '' && is_array($activeDraft ?? null)) ? $activeDraft : [];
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
$effectiveDraftId = ($isEditMode || $isServerDraftExpired) ? '' : $requestedDraftId;

// File PDF yang sudah tersimpan di draft (surat & proposal)
$draftFileShowUrl = static function (string $kind) use ($effectiveDraftId, $routePrefix): string {
if ($effectiveDraftId === '' || !\Illuminate\Support\Facades\Route::has("{$routePrefix}.booking.draft.file.show")) {
return '';
}
return route("{$routePrefix}.booking.draft.file.show", ['draftKey' => $effectiveDraftId, 'kind' => $kind]);
};
$draftFileUploadUrl = (!$isEditMode && \Illuminate\Support\Facades\Route::has("{$routePrefix}.booking.draft.file.upload"))
? route("{$routePrefix}.booking.draft.file.upload")
: '';
$draftFileShowTemplate = (!$isEditMode && \Illuminate\Support\Facades\Route::has("{$routePrefix}.booking.draft.file.show"))
? route("{$routePrefix}.booking.draft.file.show", ['draftKey' => '__KEY__', 'kind' => '__KIND__'])
: '';
$existingSuratSize = !$isEditMode ? (int) ($activeDraftData['surat_size'] ?? 0) : 0;
$existingProposalSize = !$isEditMode ? (int) ($activeDraftData['proposal_size'] ?? 0) : 0;
$draftFileDeleteTemplate = (!$isEditMode && \Illuminate\Support\Facades\Route::has("{$routePrefix}.booking.draft.file.delete"))
? route("{$routePrefix}.booking.draft.file.delete", ['draftKey' => '__KEY__', 'kind' => '__KIND__'])
: '';
$hasDraftSurat = !$isEditMode && !empty($activeDraftData['surat_path']);
$hasDraftProposal = !$isEditMode && !empty($activeDraftData['proposal_path']);
if ($hasDraftSurat) {
$hasExistingSurat = true;
$existingSuratName = trim((string) ($activeDraftData['surat_name'] ?? '')) ?: 'Surat-Peminjaman.pdf';
$existingSuratUrl = $draftFileShowUrl('surat');
}
if ($hasDraftProposal) {
$hasExistingProposal = true;
$existingProposalName = trim((string) ($activeDraftData['proposal_name'] ?? '')) ?: 'Proposal-Kegiatan.pdf';
$existingProposalUrl = $draftFileShowUrl('proposal');
}
unset($activeDraftData['surat_path'], $activeDraftData['proposal_path']);

$preselectedAuditorium = (string) ($selected ?? request()->query('selected', request()->query('auditorium_id', '')));
$defaultAuditoriumId = $isEditMode
? (string) $booking->auditorium_id
: (string) ($activeDraftData['auditorium_id'] ?? $preselectedAuditorium);
$selectedAuditoriumId = (string) old('auditorium_id', $defaultAuditoriumId);
$selectedAuditoriumModel = $auditoriums->firstWhere('id', (int) $selectedAuditoriumId)
?: $auditoriums->first(static fn ($item) => (string) $item->id === $selectedAuditoriumId);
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

$defaultOrganization = $isEditMode
? (string) ($booking->organization ?? '')
: (string) ($activeDraftData['organization'] ?? '');
$selectedOrganization = (string) old('organization', $defaultOrganization);

if ($selectedOrganization !== '') {
$orgFound = false;
foreach ($organizationGroups as $items) {
if (in_array($selectedOrganization, $items, true)) {
$orgFound = true;
break;
}
}
if (!$orgFound) {
$organizationGroups = array_merge(
['Pilihan Tersimpan' => [$selectedOrganization]],
$organizationGroups
);
}
}

$todayJakarta = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
$minBookingCarbon = $todayJakarta->copy()->addDays(7);
$minBookingDate = $minBookingCarbon->toDateString();
$minBookingDateFormatted = $minBookingCarbon->translatedFormat('d F Y');

$existingBookingDate = ($isEditMode && !empty($booking->booking_date))
? \Carbon\Carbon::parse($booking->booking_date)->toDateString()
: (string) ($activeDraftData['booking_date'] ?? '');

$rawInitialBookingDate = (string) old('booking_date', $existingBookingDate);
$initialBookingDate = ($isEditMode || ($rawInitialBookingDate !== '' && $rawInitialBookingDate >= $minBookingDate))
? $rawInitialBookingDate
: '';

$initialStartTime = (string) old(
'start_time',
$isEditMode ? substr((string) $booking->start_time, 0, 5) : ($activeDraftData['start_time'] ?? '')
);
$initialEndTime = (string) old(
'end_time',
$isEditMode ? substr((string) $booking->end_time, 0, 5) : ($activeDraftData['end_time'] ?? '')
);

$initialEventName = (string) old(
'event_name',
$isEditMode ? ($booking->event_name ?? '') : ($activeDraftData['event_name'] ?? '')
);
$initialEventDescription = (string) old(
'event_description',
$isEditMode ? ($booking->event_description ?? '') : ($activeDraftData['event_description'] ?? '')
);
$initialSuratNumber = (string) old(
'surat_number',
$isEditMode ? ($booking->surat_number ?? '') : ($activeDraftData['surat_number'] ?? '')
);
$existingSuratDate = ($isEditMode && !empty($booking->surat_date))
? \Carbon\Carbon::parse($booking->surat_date)->toDateString()
: (string) ($activeDraftData['surat_date'] ?? '');
$initialSuratDate = (string) old('surat_date', $existingSuratDate);

$initialWizardStep = match (true) {
$errors->hasAny(['auditorium_id', 'booking_date', 'start_time', 'end_time']) => 1,
$errors->hasAny(['event_name', 'organization', 'event_description']) => 3,
$errors->hasAny(['surat_number', 'surat_date', 'surat', 'proposal']) => 4,
(!$isEditMode && !empty($activeDraftData['step'])) => max(1, min(5, (int) $activeDraftData['step'])),
default => 1,
};

$wizardSteps = [
1 => 'Informasi Pengajuan',
2 => 'Data Peminjam',
3 => 'Informasi Kegiatan',
4 => 'Upload Dokumen',
5 => 'Ringkasan Pengajuan',
];
@endphp

<style>
    /* ==========================================================================
1. VARIABLES, FONT CONSISTENCY & WATERMARK REMOVAL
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
        min-width: 0;
        padding: clamp(4px, 1vw, 10px) clamp(2px, 0.8vw, 6px) clamp(28px, 4vw, 44px);
        overflow-x: clip;
        color: var(--bp-ink);
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif !important;
    }

    .booking-page-wrapper,
    .booking-page-wrapper *,
    .booking-page-wrapper *::before,
    .booking-page-wrapper *::after,
    .profile-guard-backdrop,
    .profile-guard-backdrop *,
    .profile-guard-backdrop *::before,
    .profile-guard-backdrop *::after,
    .doc-preview-backdrop,
    .doc-preview-backdrop *,
    .doc-preview-backdrop *::before,
    .doc-preview-backdrop *::after {
        box-sizing: border-box;
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif !important;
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

    html.bp-popup-locked {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }

    body.bp-popup-locked {
        position: fixed !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        overflow-y: scroll !important;
        overscroll-behavior: none !important;
    }

    /* ==========================================================================
2. LAYOUT & CONTAINERS
       ========================================================================== */
    .bp-page-head {
        margin: 0 0 clamp(16px, 2.2vw, 24px);
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px 14px;
        flex-wrap: wrap;
        min-width: 0;
    }

    .bp-page-head>div {
        min-width: 0;
        flex: 1 1 240px;
    }

    .bp-page-head h1 {
        margin: 0;
        font-size: clamp(20px, 2.4vw, 25px);
        font-weight: 800;
        letter-spacing: -.03em;
        line-height: 1.25;
        color: var(--bp-ink);
        overflow-wrap: anywhere;
    }

    .bp-page-head p {
        margin: 6px 0 0;
        font-size: clamp(12.5px, 1.4vw, 13.5px);
        line-height: 1.55;
        color: var(--bp-muted);
        overflow-wrap: anywhere;
    }

    .bp-back-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        padding: 0 15px;
        border-radius: 11px;
        border: 1px solid rgba(22, 54, 38, .14);
        background-color: rgba(255, 255, 255, .86);
        color: var(--bp-ink) !important;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none !important;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color .18s ease, border-color .18s ease;
    }

    .bp-back-link:hover {
        background-color: #ffffff;
        border-color: var(--bp-green-mid);
        color: var(--bp-green) !important;
    }

    .bp-revision-banner {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        margin-bottom: 18px;
        padding: 15px 18px;
        border-radius: 15px;
        background-color: #fffbeb;
        border: 1px solid rgba(217, 119, 6, .35);
        border-left: 4px solid #d97706;
        color: #92400e;
        min-width: 0;
    }

    .bp-revision-banner-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background-color: #fef3c7;
        color: #b45309;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .bp-revision-banner-body {
        min-width: 0;
        flex: 1 1 auto;
    }

    .bp-revision-banner-body strong {
        display: block;
        font-size: 13px;
        font-weight: 800;
        margin-bottom: 3px;
    }

    .bp-revision-banner-body p {
        margin: 0;
        font-size: 12.5px;
        line-height: 1.5;
        white-space: pre-line;
        overflow-wrap: anywhere;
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
        padding: clamp(14px, 2vw, 26px);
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
        padding: clamp(14px, 2.2vw, 26px);
        box-shadow: 0 4px 16px rgba(15, 23, 42, .04), inset 0 1px 0 rgba(255, 255, 255, .95);
        min-width: 0;
    }

    .bp-stepper-container {
        padding: clamp(12px, 1.8vw, 22px);
        margin-bottom: clamp(14px, 2vw, 22px);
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
        min-width: 0;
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
        padding: 4px 2px;
        cursor: pointer;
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
        border-top-color: var(--bp-green-mid);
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
        transition: all .3s var(--bp-ease);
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

    .wizard-steps-viewport {
        position: relative;
        width: 100%;
        min-width: 0;
        transition: height .38s var(--bp-ease);
    }

    .wizard-steps-viewport.is-animating {
        overflow: hidden;
    }

    .form-step-panel {
        display: none;
        opacity: 0;
        min-width: 0;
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
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--bp-line);
        min-width: 0;
    }

    .step-panel-header h3 {
        margin: 0;
        font-size: clamp(15.5px, 1.8vw, 17px);
        font-weight: 800;
        color: var(--bp-ink);
        overflow-wrap: anywhere;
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
    .form-grid-2 .form-group {
        margin-bottom: 0;
    }

    .form-group {
        min-width: 0;
        width: 100%;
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
        overflow-wrap: anywhere;
    }

    .required-star {
        color: #dc2626;
        font-weight: 800;
    }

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
        font-size: 14px;
        outline: none;
        transition: border-color .22s var(--bp-ease), box-shadow .22s var(--bp-ease);
    }

    .booking-form input[type="text"],
    .booking-form input[type="date"] {
        height: 46px;
        min-height: 46px;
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

    .glass-select {
        position: relative;
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }

    .glass-select-trigger {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        min-height: 46px;
        padding: 8px 38px 8px 14px;
        border-radius: 9px;
        border: 1px solid #dce5e0;
        background-color: #ffffff;
        color: #172b20;
        font-size: 13.5px;
        text-align: left;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
    }

    .glass-select-trigger.is-placeholder {
        color: #8c9991;
    }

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
        line-height: 1.35;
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
        max-width: 100%;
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

    .glass-select.is-open .glass-select-menu {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translateY(0);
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
        min-height: 36px;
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

    .glass-select-option {
        width: 100%;
        padding: 9px 11px;
        border: 0;
        border-radius: 8px;
        background-color: transparent;
        color: var(--bp-ink);
        font-size: 12.5px;
        font-weight: 500;
        text-align: left;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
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

    /* ==========================================================================
5. APPLICANT CARD, SESSIONS & UPLOAD DROPZONES
       ========================================================================== */
    .applicant-card {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 22px;
        padding: clamp(14px, 2vw, 20px) clamp(14px, 2.2vw, 22px);
        background-color: rgba(244, 249, 246, .90);
        border: 1px solid #dce5e0;
        border-radius: 14px;
        min-width: 0;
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
        overflow-wrap: anywhere;
    }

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

    .applicant-profile-notice {
        margin-top: 18px;
    }

    .template-box {
        margin-bottom: 22px;
        padding: 16px 18px;
    }

    .applicant-profile-notice-text,
    .template-box-text {
        flex: 1 1 240px;
        min-width: 0;
    }

    .applicant-profile-notice-text strong,
    .template-box-text strong {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--bp-ink);
        margin-bottom: 3px;
        overflow-wrap: anywhere;
    }

    .applicant-profile-notice-text span,
    .template-box-text span {
        display: block;
        font-size: 12px;
        color: var(--bp-muted);
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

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
    .btn-template:hover {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff !important;
    }

    .session-help {
        color: var(--bp-subtle);
        font-size: 12px;
        margin: 0 0 14px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .session-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px 14px;
        min-width: 0;
    }

    .session-card {
        position: relative;
        min-width: 0;
        min-height: 82px;
        border: 1.5px solid #dce5e0;
        border-radius: 12px;
        background-color: #ffffff;
        padding: 14px 12px;
        cursor: pointer;
        text-align: center;
        color: var(--bp-ink);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        transition: all .22s var(--bp-ease);
    }

    .session-card:hover {
        border-color: rgba(47, 125, 88, .45);
        background-color: #f7fbf9;
    }

    .session-card.active,
    .session-card.active:hover {
        border-color: var(--bp-green-mid);
        background-color: rgba(47, 125, 88, .08);
        box-shadow: 0 0 0 3px rgba(47, 125, 88, .12);
    }

    .session-card strong {
        font-size: 13.5px;
        font-weight: 800;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .session-card span:not(.session-check) {
        font-size: 12px;
        font-weight: 600;
        color: var(--bp-muted);
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .session-card.active strong,
    .session-card.active span:not(.session-check) {
        color: var(--bp-green);
    }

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

    .session-card.active .session-check {
        opacity: 1;
        transform: scale(1);
    }

    .upload-field-block {
        min-width: 0;
        max-width: 100%;
    }

    .upload-field-block+.upload-field-block {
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
        margin: 0 0 10px;
    }

    .doc-upload-label-row label {
        margin: 0 !important;
    }

    .doc-existing-card {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 12px;
        padding: 11px 14px;
        border-radius: 11px;
        background-color: #f0fdf4;
        border: 1px solid #bbf7d0;
        min-width: 0;
    }

    .doc-existing-meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        flex: 1 1 auto;
    }

    .doc-existing-badge {
        padding: 2px 8px;
        border-radius: 999px;
        background-color: #dcfce7;
        color: #166534;
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .doc-existing-name {
        font-size: 12.5px;
        font-weight: 700;
        color: #163626;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .doc-aud-upload-zone {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: clamp(18px, 3vw, 24px) clamp(14px, 2.5vw, 20px);
        border: 1.5px dashed #3e9b6b !important;
        border-radius: 16px;
        background-color: #f2f8f4;
        color: #163626;
        cursor: pointer;
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }

    .doc-aud-upload-zone.is-dragover {
        background-color: #dff1e7;
        border-color: #1b663f !important;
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
    }

    .doc-aud-upload-title {
        font-size: 13px;
        font-weight: 700;
        color: #163626;
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .doc-aud-upload-title span {
        color: #237c4d;
        text-decoration: underline;
    }

    .doc-aud-upload-sub {
        margin-top: 5px;
        font-size: 11.5px;
        color: #566e60;
        line-height: 1.45;
        overflow-wrap: anywhere;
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
        overflow-wrap: anywhere;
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

    .doc-uploaded-inline.is-visible {
        display: flex;
    }

    .doc-uploaded-inline>* {
        min-width: 0;
    }

    .doc-uploaded-meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        flex: 1 1 auto;
    }

    .doc-uploaded-pdf-icon {
        color: var(--bp-green);
        display: inline-flex;
        flex-shrink: 0;
    }

    .doc-uploaded-name {
        font-size: 13px;
        font-weight: 700;
        color: var(--bp-ink);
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

    .doc-uploaded-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }

    .doc-uploaded-remove {
        height: 30px;
        padding: 0 11px;
        border: 1px solid #fecaca;
        border-radius: 7px;
        background-color: #fef2f2;
        color: #b91c1c;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
    }

    .doc-uploaded-remove:hover {
        background-color: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    /* ==========================================================================
6. REVIEW SUMMARY & WIZARD NAVIGATION
       ========================================================================== */
    .review-sections-stack {
        display: flex;
        flex-direction: column;
        gap: 16px;
        min-width: 0;
    }

    .review-group-card {
        padding: clamp(14px, 2vw, 16px) clamp(14px, 2.2vw, 18px);
        border-radius: 13px;
        background-color: rgba(244, 249, 246, .85);
        border: 1px solid #dce5e0;
        min-width: 0;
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

    .review-grid-rows {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 20px;
        min-width: 0;
    }

    .review-field-item {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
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
        align-items: flex-start;
        gap: 7px;
        max-width: 100%;
        font-size: 13px;
        font-weight: 700;
        color: var(--bp-ink);
        overflow-wrap: anywhere;
    }

    .review-field-value svg {
        width: 14px;
        height: 14px;
        margin-top: 2px;
        color: var(--bp-green);
        flex-shrink: 0;
    }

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
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        cursor: pointer;
    }

    .review-preview-btn span:first-of-type {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .review-preview-btn:hover {
        background-color: var(--bp-green-mid);
        border-color: var(--bp-green-mid);
        color: #ffffff;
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
        overflow-wrap: anywhere;
    }

    .notice {
        margin: 8px 0 0;
        font-size: 11.5px;
        font-weight: 600;
        color: #b32e2e;
        overflow-wrap: anywhere;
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
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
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
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .btn-wizard-next:hover,
    .btn-submit-booking:hover {
        background-color: var(--bp-green-dark);
    }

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
        opacity: 0;
        transition: opacity .65s var(--bp-ease);
    }

    .preview-slide-img.is-active {
        opacity: 1;
    }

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

    .preview-slide-dot {
        width: 6px;
        height: 6px;
        border-radius: 999px;
        border: 0;
        padding: 0;
        background-color: rgba(255, 255, 255, .48);
        cursor: pointer;
    }

    .preview-slide-dot.is-active {
        width: 16px;
        background-color: #ffffff;
    }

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

    .preview-media-overlay h4 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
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
        gap: 10px;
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
        background-color: var(--bp-green-soft);
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        white-space: nowrap;
    }

    .preview-detail-list {
        display: flex;
        flex-direction: column;
        gap: 9px;
        padding-bottom: 11px;
        margin-bottom: 11px;
        border-bottom: 1px dashed var(--bp-line);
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
        color: var(--bp-subtle);
    }

    .preview-detail-value {
        font-size: 12px;
        font-weight: 700;
        color: var(--bp-ink);
        overflow-wrap: anywhere;
    }

    .preview-facilities-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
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
        font-size: 11.5px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    /* ==========================================================================
8. POPUP PROFILE GUARD & PDF MODAL
       ========================================================================== */
    .profile-guard-backdrop,
    .doc-preview-backdrop {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: clamp(12px, 3vw, 18px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        overscroll-behavior: contain;
        transition: opacity .24s ease, visibility .24s ease;
    }

    .profile-guard-backdrop {
        z-index: 99996;
        background-color: rgba(12, 28, 19, 0.45);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
    }

    .doc-preview-backdrop {
        z-index: 999999;
        background-color: rgba(12, 28, 19, 0.28);
        backdrop-filter: blur(1.5px);
        -webkit-backdrop-filter: blur(1.5px);
    }

    .profile-guard-backdrop.is-open,
    .doc-preview-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .profile-guard-backdrop.is-open.is-animating-in {
        animation: profileGuardBackdropIn .28s ease forwards;
    }

    .profile-guard-modal {
        width: min(460px, 100%);
        max-height: calc(100dvh - 24px);
        overflow-y: auto;
        overscroll-behavior: contain;
        background-color: #ffffff;
        border: 1px solid #e2ebe5;
        border-radius: 20px;
        padding: clamp(18px, 3vw, 24px);
        box-shadow: 0 20px 48px rgba(12, 32, 21, 0.22);
        opacity: 0;
        transform: translate3d(0, 12px, 0) scale(0.98);
        transition: opacity .28s cubic-bezier(.22, 1, .36, 1), transform .28s cubic-bezier(.22, 1, .36, 1);
    }

    .profile-guard-backdrop.is-open .profile-guard-modal {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }

    .profile-guard-backdrop.is-open.is-animating-in .profile-guard-modal {
        animation: profileGuardModalIn .32s cubic-bezier(.22, 1, .36, 1) forwards;
    }

    @keyframes profileGuardBackdropIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes profileGuardModalIn {
        from {
            opacity: 0;
            transform: translate3d(0, 12px, 0) scale(0.98);
        }

        to {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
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
        overflow-wrap: anywhere;
    }

    .profile-guard-desc {
        margin: 0 0 14px;
        font-size: 13px;
        line-height: 1.55;
        color: #4c6456;
        overflow-wrap: anywhere;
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

    .profile-guard-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        width: 100%;
        min-height: 40px;
        padding: 0 18px;
        border-radius: 10px;
        border: 1px solid #176139;
        background-color: #1f7a49;
        color: #ffffff !important;
        text-decoration: none !important;
        font-size: 12.5px;
        font-weight: 700;
    }

    .profile-guard-btn-primary:hover {
        background-color: #176139;
    }

    .doc-preview-modal {
        position: relative;
        z-index: 2;
        width: min(860px, 100%);
        height: min(86dvh, 760px);
        background-color: #ffffff;
        border: 1px solid #dce5df;
        border-radius: 18px;
        box-shadow: 0 24px 60px rgba(12, 32, 21, 0.24);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        overscroll-behavior: contain;
    }

    .doc-preview-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px 12px;
        padding: 14px 18px;
        border-bottom: 1px solid #ebf0ed;
        background-color: #ffffff;
    }

    .doc-preview-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        flex: 1 1 200px;
    }

    .doc-preview-badge {
        padding: 3px 8px;
        border-radius: 6px;
        background-color: #fee2e2;
        color: #b91c1c;
        font-size: 10.5px;
        font-weight: 800;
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

    .doc-preview-header-actions {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .doc-preview-newtab {
        height: 32px;
        padding: 0 11px;
        border-radius: 9px;
        border: 1px solid #dce5df;
        background-color: #f6f9f7;
        color: #163626 !important;
        text-decoration: none !important;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
    }

    .doc-preview-newtab:hover {
        background-color: #e8f3ed;
        border-color: #2f7d58;
        color: #1f7a49 !important;
    }

    .doc-preview-close {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: 1px solid #dce5df;
        background-color: #f6f9f7;
        color: #163626;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .doc-preview-close:hover {
        background-color: #fee2e2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .doc-preview-body {
        flex: 1 1 auto;
        min-height: 0;
        background-color: #f1f5f3;
    }

    .doc-preview-frame {
        width: 100%;
        height: 100%;
        border: 0;
        display: block;
    }

    /* ==========================================================================
9. RESPONSIVE MEDIA QUERIES
       ========================================================================== */
    @media (max-width: 1180px) {

        .booking-layout,
        .booking-layout.has-sidebar {
            flex-direction: column;
            flex-wrap: wrap;
            gap: 20px;
        }

        .booking-summary-col {
            display: none;
        }

        .booking-summary-col.is-visible {
            display: block;
            flex: 1 1 100%;
            width: 100%;
            max-width: 100%;
            position: static;
        }
    }

    @media (max-width: 768px) {

        .bp-back-link,
        .btn-edit-profile-link,
        .btn-template {
            width: 100%;
        }

        .booking-form .form-grid-2,
        .review-grid-rows {
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
        }

        .booking-form .session-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .wizard-nav-footer {
            flex-direction: column-reverse;
            align-items: stretch;
        }

        .wizard-nav-footer .btn-wizard-prev,
        .wizard-nav-footer .btn-wizard-next,
        .wizard-nav-footer .btn-submit-booking {
            width: 100%;
        }
    }

    @media (max-width: 600px) {
        .wizard-stepper {
            gap: 2px;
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

        .wizard-step-label {
            margin-top: 6px;
            font-size: 9px;
            line-height: 1.25;
        }

        .applicant-card {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .doc-preview-modal {
            height: min(90dvh, 760px);
            border-radius: 14px;
        }

        .profile-guard-modal {
            padding: 20px 16px;
        }
    }

    @media (max-width: 480px) {
        .booking-form .session-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .booking-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        .booking-form select,
        .booking-form textarea {
            font-size: 13px;
        }

        .booking-form .glass-select-trigger {
            min-height: 44px;
            padding-left: 11px;
            padding-right: 34px;
            font-size: 13px;
        }

        .booking-form .doc-uploaded-inline {
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .booking-form .doc-uploaded-actions {
            width: 100%;
            justify-content: flex-end;
        }

        .review-preview-btn {
            width: 100%;
            justify-content: flex-start;
        }
    }
</style>

<div class="booking-page-wrapper"
    id="bookingPageWrapper"
    data-profile-complete="{{ $isProfileComplete ? '1' : '0' }}"
    data-profile-url="{{ $profileEditUrl }}"
    data-missing-fields='@json($missingProfileFields)'>
    <div class="bp-page-head">
        <div>
            <h1>{{ $isEditMode ? "Revisi Pengajuan ({$editBookingCode})" : 'Ajukan Peminjaman' }}</h1>
            <p>
                {{ $isEditMode
                    ? 'Perbarui bagian data atau dokumen yang diminta admin, lalu kirim ulang pengajuan Anda.'
                    : 'Isi informasi kegiatan dan jadwal auditorium yang dibutuhkan.' }}
            </p>
        </div>

        @if($isEditMode)
        <a href="{{ route("{$routePrefix}.bookings") }}" class="bp-back-link">
            <i data-lucide="arrow-left" style="width:15px;height:15px;"></i>
            <span>Kembali ke Daftar Pengajuan</span>
        </a>
        @endif
    </div>

    @if($isEditMode && $latestRevisionNote !== '')
    <div class="bp-revision-banner" role="alert">
        <div class="bp-revision-banner-icon" aria-hidden="true">
            <i data-lucide="alert-circle" style="width:18px;height:18px;"></i>
        </div>
        <div class="bp-revision-banner-body">
            <strong>Catatan Revisi dari Admin</strong>
            <p>{{ $latestRevisionNote }}</p>
        </div>
    </div>
    @endif

    <div class="booking-layout" id="bookingLayout">
        <form class="booking-form booking-form-col"
            id="multiStepBookingForm"
            data-is-edit-mode="{{ $isEditMode ? '1' : '0' }}"
            data-initial-wizard-step="{{ $initialWizardStep }}"
            data-user-id="{{ auth()->id() }}"
            data-draft-url="{{ $draftSyncUrl }}"
            data-csrf-token="{{ csrf_token() }}"
            data-server-draft='@json($activeDraftData)'
            data-draft-file-upload-url="{{ $draftFileUploadUrl }}"
            data-draft-file-show-template="{{ $draftFileShowTemplate }}"
            data-draft-file-delete-template="{{ $draftFileDeleteTemplate }}"
            data-existing-surat-size="{{ $existingSuratSize }}"
            data-existing-proposal-size="{{ $existingProposalSize }}"
            data-has-existing-surat="{{ $hasExistingSurat ? '1' : '0' }}"
            data-existing-surat-url="{{ $existingSuratUrl }}"
            data-existing-surat-name="{{ $existingSuratName }}"
            data-has-existing-proposal="{{ $hasExistingProposal ? '1' : '0' }}"
            data-existing-proposal-url="{{ $existingProposalUrl }}"
            data-existing-proposal-name="{{ $existingProposalName }}"
            method="POST"
            action="{{ $isEditMode ? route("{$routePrefix}.booking.update", $booking) : route("{$routePrefix}.booking.store") }}"
            enctype="multipart/form-data">
            @csrf
            @if($isEditMode)
            @method('PUT')
            @else
            <input type="hidden" name="draft_id" id="draftIdInput" value="{{ old('draft_id', $effectiveDraftId) }}">
            @endif

            <div class="bp-glass-white-layer bp-stepper-container">
                <div class="wizard-stepper" id="wizardStepper" role="tablist" aria-label="Tahapan pengajuan peminjaman">
                    @foreach($wizardSteps as $stepNum => $stepTitle)
                    <button type="button"
                        class="wizard-step-item {{ $stepNum === 1 ? 'is-active' : '' }}"
                        data-step-target="{{ $stepNum }}"
                        {!! $stepNum===1 ? 'aria-current="step"' : '' !!}>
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
                            <h3>Informasi Pengajuan</h3>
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
                                        $normalizeImgUrl = static function ($path): string {
                                        $raw = trim((string) $path);
                                        if ($raw === '') return '';
                                        if (\Illuminate\Support\Str::startsWith($raw, ['http://', 'https://', 'data:'])) {
                                        return $raw;
                                        }
                                        $clean = ltrim((string) preg_replace('#^(public/|storage/)#', '', str_replace('\\', '/', $raw)), '/');
                                        return $clean !== '' ? \App\Support\Media::url($clean) : '';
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
                                        static fn ($item) => is_scalar($item) && trim((string) $item) !== ''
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
                            <input type="hidden" name="start_time" id="start_time" value="{{ $initialStartTime }}">
                            <input type="hidden" name="end_time" id="end_time" value="{{ $initialEndTime }}">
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
                                <input type="text" name="event_name" id="eventNameInput" value="{{ $initialEventName }}" placeholder="Contoh: Seminar Nasional Teknologi" required>
                                @error('event_name') <p class="notice">{{ $message }}</p> @enderror
                            </div>

                            <div class="form-group">
                                <label id="labelOrganizationSelect">{{ $isEmployee ? 'Unit Kerja / Organisasi' : 'ORMAWA Penyelenggara' }} <span class="required-star">*</span></label>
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
                                                    placeholder="Cari nama ormawa atau fakultas..."
                                                    aria-label="Cari nama ormawa"
                                                    autocomplete="off">
                                            </div>
                                        </div>

                                        @foreach($organizationGroups as $groupLabel => $groupItems)
                                        <div class="glass-select-group-label" data-group-label="{{ strtolower($groupLabel) }}">{{ $groupLabel }}</div>
                                        @foreach($groupItems as $orgName)
                                        @php $isSelectedOrg = $selectedOrganization === $orgName; @endphp
                                        <button type="button"
                                            class="glass-select-option {{ $isSelectedOrg ? 'is-selected' : '' }}"
                                            role="option"
                                            aria-selected="{{ $isSelectedOrg ? 'true' : 'false' }}"
                                            data-value="{{ $orgName }}"
                                            data-name="{{ $orgName }}"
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
                                <p id="organizationError" class="notice" style="display:none;">Silakan pilih organisasi terlebih dahulu.</p>
                                @error('organization') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="form-group form-section-block">
                            <label for="eventDescriptionInput">Deskripsi Kegiatan <span class="required-star">*</span></label>
                            <textarea name="event_description" id="eventDescriptionInput" placeholder="Jelaskan tujuan, susunan acara, serta kebutuhan peralatan..." required>{{ $initialEventDescription }}</textarea>
                            @error('event_description') <p class="notice">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- STEP 4 --}}
                    <div class="form-step-panel" data-step-panel="4">
                        <div class="step-panel-header">
                            <h3>Upload Dokumen</h3>
                            <span class="step-counter-pill">Langkah 4 dari 5</span>
                        </div>

                        <div class="template-box">
                            <div class="template-box-text">
                                <strong>Template Surat Peminjaman</strong>
                                <span>Unduh template resmi terlebih dahulu sebelum mengunggah surat bertanda tangan.</span>
                            </div>
                            <a href="{{ $templateDownloadUrl }}" target="_blank" rel="noopener noreferrer" class="btn-template">
                                <i data-lucide="download" style="width:14px;height:14px;"></i>
                                <span>Download Template Surat</span>
                            </a>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="suratNumberInput">Nomor Surat Peminjaman <span class="required-star">*</span></label>
                                <input type="text" name="surat_number" id="suratNumberInput" value="{{ $initialSuratNumber }}" placeholder="Contoh: 012/BEM-UPNVJ/III/2026" required>
                                @error('surat_number') <p class="notice">{{ $message }}</p> @enderror
                            </div>

                            <div class="form-group">
                                <label for="suratDateInput">Tanggal Surat <span class="required-star">*</span></label>
                                <input type="date" name="surat_date" id="suratDateInput" value="{{ $initialSuratDate }}" required>
                                @error('surat_date') <p class="notice">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="letter-upload form-section-block">
                            {{-- UPLOAD SURAT PEMINJAMAN --}}
                            <div class="upload-field-block">
                                <div class="doc-upload-label-row">
                                    <label for="suratFileInput">
                                        Upload Surat Peminjaman (PDF)
                                        @if(!$hasExistingSurat)
                                        <span class="required-star">*</span>
                                        @endif
                                    </label>
                                </div>

                                <div class="doc-existing-card" id="existingSuratCard" data-visible="{{ $hasExistingSurat ? '1' : '0' }}" @if(!($isEditMode && $hasExistingSurat)) style="display:none;" @endif>
                                    <div class="doc-existing-meta">
                                        <span class="doc-existing-badge" id="existingSuratBadge">{{ $hasDraftSurat ? 'Tersimpan di Draft' : 'File Terunggah' }}</span>
                                        <span class="doc-existing-name" id="existingSuratNameEl" title="{{ $existingSuratName }}">{{ $existingSuratName }}</span>
                                    </div>
                                </div>

                                <input type="file" id="suratFileInput" name="surat" accept="application/pdf,.pdf" {{ $hasExistingSurat ? '' : 'required' }}>
                                <div class="doc-aud-upload-zone" id="suratDropzone" role="button" tabindex="0">
                                    <div class="doc-aud-upload-icon">
                                        <i data-lucide="upload-cloud" style="width:20px;height:20px;"></i>
                                    </div>
                                    <div class="doc-aud-upload-title">
                                        {{ $hasExistingSurat ? 'Seret PDF baru untuk mengganti surat, atau' : 'Seret surat peminjaman PDF ke sini, atau' }}
                                        <span>pilih berkas</span>
                                    </div>
                                    <div class="doc-aud-upload-sub">
                                        {{ $hasExistingSurat ? 'Opsional jika tidak mengganti · Otomatis mengganti file lama saat dipilih · Maksimal 5 MB.' : 'Format PDF (.pdf) · Maksimal 5 MB.' }}
                                    </div>
                                </div>
                                <div class="doc-uploaded-inline" id="suratUploadedBar">
                                    <div class="doc-uploaded-meta">
                                        <span class="doc-uploaded-pdf-icon"><i data-lucide="file-text" style="width:16px;height:16px;"></i></span>
                                        <span class="doc-uploaded-name" id="suratUploadedName">-</span>
                                        <span class="doc-uploaded-size" id="suratUploadedSize"></span>
                                    </div>
                                    <div class="doc-uploaded-actions">
                                        <button type="button" class="doc-uploaded-remove" id="removeSuratFileBtn">Hapus</button>
                                    </div>
                                </div>
                                <p class="notice" id="suratUploadWarning" role="alert" style="display:none;"></p>
                                <p id="suratClientError" class="notice" style="display:none;">Silakan unggah dokumen Surat Peminjaman terlebih dahulu.</p>
                                @error('surat') <p class="notice">{{ $message }}</p> @enderror
                            </div>

                            {{-- UPLOAD PROPOSAL KEGIATAN --}}
                            <div class="upload-field-block">
                                <div class="doc-upload-label-row">
                                    <label for="proposalFileInput">
                                        Upload Proposal Kegiatan (PDF)
                                        @if(!$hasExistingProposal)
                                        <span class="required-star">*</span>
                                        @endif
                                    </label>
                                </div>

                                <div class="doc-existing-card" id="existingProposalCard" data-visible="{{ $hasExistingProposal ? '1' : '0' }}" @if(!($isEditMode && $hasExistingProposal)) style="display:none;" @endif>
                                    <div class="doc-existing-meta">
                                        <span class="doc-existing-badge" id="existingProposalBadge">{{ $hasDraftProposal ? 'Tersimpan di Draft' : 'File Terunggah' }}</span>
                                        <span class="doc-existing-name" id="existingProposalNameEl" title="{{ $existingProposalName }}">{{ $existingProposalName }}</span>
                                    </div>
                                </div>

                                <input type="file" id="proposalFileInput" name="proposal" accept="application/pdf,.pdf" {{ $hasExistingProposal ? '' : 'required' }}>
                                <div class="doc-aud-upload-zone" id="proposalDropzone" role="button" tabindex="0">
                                    <div class="doc-aud-upload-icon">
                                        <i data-lucide="upload-cloud" style="width:20px;height:20px;"></i>
                                    </div>
                                    <div class="doc-aud-upload-title">
                                        {{ $hasExistingProposal ? 'Seret PDF baru untuk mengganti proposal, atau' : 'Seret proposal kegiatan PDF ke sini, atau' }}
                                        <span>pilih berkas</span>
                                    </div>
                                    <div class="doc-aud-upload-sub">
                                        {{ $hasExistingProposal ? 'Opsional jika tidak mengganti · Otomatis mengganti file lama saat dipilih · Maksimal 5 MB.' : 'Format PDF (.pdf) · Maksimal 5 MB.' }}
                                    </div>
                                </div>
                                <div class="doc-uploaded-inline" id="proposalUploadedBar">
                                    <div class="doc-uploaded-meta">
                                        <span class="doc-uploaded-pdf-icon"><i data-lucide="file-text" style="width:16px;height:16px;"></i></span>
                                        <span class="doc-uploaded-name" id="proposalUploadedName">-</span>
                                        <span class="doc-uploaded-size" id="proposalUploadedSize"></span>
                                    </div>
                                    <div class="doc-uploaded-actions">
                                        <button type="button" class="doc-uploaded-remove" id="removeProposalFileBtn">Hapus</button>
                                    </div>
                                </div>
                                <p class="notice" id="proposalUploadWarning" role="alert" style="display:none;"></p>
                                <p id="proposalClientError" class="notice" style="display:none;">Silakan unggah dokumen Proposal Kegiatan terlebih dahulu.</p>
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
                                <h4 class="review-group-title">Informasi Pengajuan</h4>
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
                                            <span id="reviewDate">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item is-full">
                                        <span class="review-field-label">Sesi Waktu</span>
                                        <span class="review-field-value">
                                            <i data-lucide="clock"></i>
                                            <span id="reviewSession">-</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="review-group-card">
                                <h4 class="review-group-title">Data Peminjam</h4>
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
                                <h4 class="review-group-title">Informasi Kegiatan</h4>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Nama Kegiatan</span>
                                        <span class="review-field-value">
                                            <i data-lucide="sparkles"></i>
                                            <span id="reviewEventName">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">{{ $isEmployee ? 'Unit Kerja / Organisasi' : 'Organisasi Mahasiswa' }}</span>
                                        <span class="review-field-value">
                                            <i data-lucide="users"></i>
                                            <span id="reviewOrganization">-</span>
                                        </span>
                                    </div>
                                    <div class="review-field-item is-full">
                                        <span class="review-field-label">Deskripsi Kegiatan</span>
                                        <span class="review-field-value">
                                            <i data-lucide="align-left"></i>
                                            <span id="reviewDescription">-</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="review-group-card">
                                <h4 class="review-group-title">Dokumen Pengajuan</h4>
                                <div class="review-grid-rows">
                                    <div class="review-field-item">
                                        <span class="review-field-label">Nomor Surat Peminjaman</span>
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
                                        <span class="review-field-label">Surat Peminjaman (PDF)</span>
                                        <button type="button" class="review-preview-btn" id="reviewSuratBtn">
                                            <i data-lucide="eye" style="width:14px;height:14px;"></i>
                                            <span id="reviewSuratFile">-</span>
                                        </button>
                                    </div>
                                    <div class="review-field-item">
                                        <span class="review-field-label">Proposal Kegiatan (PDF)</span>
                                        <button type="button" class="review-preview-btn" id="reviewProposalBtn">
                                            <i data-lucide="eye" style="width:14px;height:14px;"></i>
                                            <span id="reviewProposalFile">-</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="submit-note-banner">
                            {!! $isEditMode
                            ? 'Pastikan seluruh perbaikan sudah sesuai catatan admin sebelum menekan tombol <strong>Kirim Revisi Pengajuan</strong>.'
                            : 'Pengajuan akan otomatis berstatus <strong>Pending</strong> setelah dikirim dan dapat dipantau melalui menu <strong>Peminjaman Saya</strong>.' !!}
                        </p>
                    </div>
                </div>

                <div class="wizard-nav-footer is-first-step" id="wizardNavFooter">
                    <button type="button" class="btn-wizard-prev" id="wizardPrevBtn" style="display:none;">
                        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i>
                        <span>Sebelumnya</span>
                    </button>
                    <button type="button" class="btn-wizard-next" id="wizardNextBtn">
                        <span>Selanjutnya</span>
                        <i data-lucide="arrow-right" style="width:15px;height:15px;"></i>
                    </button>
                    <button type="submit" class="btn-submit-booking" id="wizardSubmitBtn" style="display:none;">
                        <i data-lucide="send" style="width:15px;height:15px;"></i>
                        <span>{{ $isEditMode ? 'Kirim Revisi Pengajuan' : 'Kirim Pengajuan' }}</span>
                    </button>
                </div>
            </div>
        </form>

        <aside class="booking-summary-col" id="bookingSummaryCol" aria-label="Pratinjau Auditorium">
            <div class="summary-sidebar-inner">
                <div id="auditoriumPreviewCard" class="auditorium-preview">
                    <div class="preview-media">
                        <div class="preview-slides-track" id="previewSlidesTrack"></div>
                        <div class="preview-slide-dots" id="previewSlideDots"></div>
                        <div id="previewImageFallback" class="preview-media-fallback">
                            <i data-lucide="building-2" style="width:28px;height:28px;"></i>
                            <span>Foto auditorium belum tersedia</span>
                        </div>
                        <div class="preview-media-overlay">
                            <h4 id="previewTitle">-</h4>
                        </div>
                    </div>

                    <div class="preview-info">
                        <div class="preview-meta-row">
                            <span>Kapasitas</span>
                            <strong id="previewCapacity">-</strong>
                        </div>

                        <div class="preview-detail-list">
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Lokasi Kampus</span>
                                <span class="preview-detail-value" id="previewCampus">-</span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Lokasi Gedung</span>
                                <span class="preview-detail-value" id="previewBuilding">-</span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Jam Operasional</span>
                                <span class="preview-detail-value" id="previewHours">-</span>
                            </div>
                            <div class="preview-detail-row">
                                <span class="preview-detail-label">Deskripsi</span>
                                <span class="preview-detail-value" id="previewDescription">-</span>
                            </div>
                        </div>

                        <div>
                            <span class="preview-facilities-label">Fasilitas Tersedia</span>
                            <div class="preview-facility-tags" id="previewFacilities"></div>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

{{-- POPUP GUARD KELENGKAPAN PROFIL --}}
<div class="profile-guard-backdrop" id="profileGuardModal" role="dialog" aria-modal="true" aria-labelledby="profileGuardTitle">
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
            <div class="profile-guard-chips" id="profileGuardMissingList"></div>
        </div>

        <div class="profile-guard-actions">
            <a href="{{ $profileEditUrl }}" class="profile-guard-btn-primary" id="profileGuardGoBtn">
                <i data-lucide="user-pen" style="width:15px;height:15px;"></i>
                <span>Lengkapi Profil</span>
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
                <h3 class="doc-preview-title" id="docPreviewTitle">Pratinjau Dokumen</h3>
            </div>
            <div class="doc-preview-header-actions">
                <a href="#" target="_blank" rel="noopener noreferrer" class="doc-preview-newtab" id="openDocNewTabBtn">
                    <i data-lucide="external-link" style="width:13px;height:13px;"></i>
                    <span>Tab Baru</span>
                </a>
                <button type="button" class="doc-preview-close" id="closeDocPreviewBtn" aria-label="Tutup pratinjau">
                    <i data-lucide="x" style="width:16px;height:16px;"></i>
                </button>
            </div>
        </div>
        <div class="doc-preview-body">
            <iframe class="doc-preview-frame" id="docPreviewFrame" title="Pratinjau Dokumen PDF"></iframe>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.lucide?.createIcons();

        const bookingWrapper = document.getElementById('bookingPageWrapper');
        const bookingForm = document.getElementById('multiStepBookingForm');
        const isEditMode = bookingForm?.dataset.isEditMode === '1';
        const initialWizardStep = parseInt(bookingForm?.dataset.initialWizardStep || '1', 10) || 1;
        let hasExistingSurat = bookingForm?.dataset.hasExistingSurat === '1';
        let existingSuratUrl = (bookingForm?.dataset.existingSuratUrl || '').trim();
        let existingSuratName = (bookingForm?.dataset.existingSuratName || '').trim();
        let hasExistingProposal = bookingForm?.dataset.hasExistingProposal === '1';
        let existingProposalUrl = (bookingForm?.dataset.existingProposalUrl || '').trim();
        let existingProposalName = (bookingForm?.dataset.existingProposalName || '').trim();

        const parseJsonData = (raw, fallback) => {
            try {
                return JSON.parse(raw || '') ?? fallback;
            } catch {
                return fallback;
            }
        };

        /* ==========================================================================
0. POPUP SCROLL LOCK & LOCKED PROFILE GUARD
           ========================================================================== */
        let popupWheelBlocker = null;
        let popupTouchBlocker = null;
        let lockedScrollY = 0;

        const setPopupPageLock = shouldLock => {
            const htmlEl = document.documentElement;
            const bodyEl = document.body;

            if (shouldLock) {
                if (!bodyEl.classList.contains('bp-popup-locked')) {
                    lockedScrollY = window.scrollY || window.pageYOffset || htmlEl.scrollTop || 0;
                    bodyEl.style.top = `-${lockedScrollY}px`;
                }

                htmlEl.classList.add('bp-popup-locked');
                bodyEl.classList.add('bp-popup-locked');

                if (!popupWheelBlocker) {
                    popupWheelBlocker = e => {
                        if (!e.target.closest('.profile-guard-modal, .doc-preview-modal')) {
                            e.preventDefault();
                        }
                    };
                    window.addEventListener('wheel', popupWheelBlocker, {
                        passive: false
                    });
                }

                if (!popupTouchBlocker) {
                    popupTouchBlocker = e => {
                        if (!e.target.closest('.profile-guard-modal, .doc-preview-modal')) {
                            e.preventDefault();
                        }
                    };
                    window.addEventListener('touchmove', popupTouchBlocker, {
                        passive: false
                    });
                }
            } else {
                const wasLocked = bodyEl.classList.contains('bp-popup-locked');
                htmlEl.classList.remove('bp-popup-locked');
                bodyEl.classList.remove('bp-popup-locked');
                bodyEl.style.top = '';

                if (wasLocked) {
                    window.scrollTo(0, lockedScrollY);
                }

                if (popupWheelBlocker) {
                    window.removeEventListener('wheel', popupWheelBlocker);
                    popupWheelBlocker = null;
                }
                if (popupTouchBlocker) {
                    window.removeEventListener('touchmove', popupTouchBlocker);
                    popupTouchBlocker = null;
                }
            }
        };

        const isProfileComplete = bookingWrapper?.dataset.profileComplete === '1';
        const missingFields = parseJsonData(bookingWrapper?.dataset.missingFields, []);
        const profileGuardModal = document.getElementById('profileGuardModal');
        const profileGuardMissingList = document.getElementById('profileGuardMissingList');

        if (profileGuardModal && profileGuardModal.parentElement !== document.body) {
            document.body.appendChild(profileGuardModal);
        }

        let profileGuardAnimTimer = null;

        const openProfileGuardModal = () => {
            if (!profileGuardModal) return;
            if (profileGuardMissingList) {
                const fields = Array.isArray(missingFields) && missingFields.length > 0 ?
                    missingFields : ['Data Profil'];
                profileGuardMissingList.innerHTML = '';
                fields.forEach(field => {
                    const chip = document.createElement('span');
                    chip.className = 'profile-guard-chip';
                    chip.textContent = field;
                    profileGuardMissingList.appendChild(chip);
                });
            }
            window.lucide?.createIcons();
            const modalBox = profileGuardModal.querySelector('.profile-guard-modal');
            if (modalBox) modalBox.scrollTop = 0;

            clearTimeout(profileGuardAnimTimer);
            profileGuardModal.classList.remove('is-animating-in');
            profileGuardModal.classList.add('is-open');
            setPopupPageLock(true);

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    profileGuardModal.classList.add('is-animating-in');
                    profileGuardAnimTimer = setTimeout(() => {
                        profileGuardModal.classList.remove('is-animating-in');
                    }, 340);
                });
            });
        };

        if (!isProfileComplete && !isEditMode) {
            openProfileGuardModal();
        }

        /* ==========================================================================
1. CUSTOM GLASS SELECT
           ========================================================================== */
        const allGlassSelects = Array.from(document.querySelectorAll('.booking-page-wrapper [data-glass-select]'));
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
            const groupLabels = Array.from(selectEl.querySelectorAll('.glass-select-group-label'));
            const searchInput = selectEl.querySelector('[data-glass-search]');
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
                    let next = lbl.nextElementSibling;
                    let hasVisibleOption = false;
                    while (next && !next.classList.contains('glass-select-group-label') && !next.classList.contains('glass-select-empty')) {
                        if (next.classList.contains('glass-select-option') && next.style.display !== 'none') {
                            hasVisibleOption = true;
                            break;
                        }
                        next = next.nextElementSibling;
                    }
                    lbl.style.display = hasVisibleOption ? '' : 'none';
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
                        updateAuditoriumPreview();
                        scheduleSaveDraft();
                    } else if (key === 'organization') {
                        const orgErr = document.getElementById('organizationError');
                        if (orgErr) orgErr.style.display = 'none';
                        scheduleSaveDraft();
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

            if (key) {
                glassSelectControllers[key] = {
                    setValue,
                    getSelectedOption: () => options.find(opt => opt.classList.contains('is-selected')) || null,
                };
            }
        });

        document.addEventListener('click', () => closeAllGlassSelects(null));
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeAllGlassSelects(null);
        });

        /* ==========================================================================
2. SIDEBAR AUDITORIUM PREVIEW & SLIDESHOW
           ========================================================================== */
        const auditoriumSelect = document.getElementById('auditoriumSelect');
        const auditoriumError = document.getElementById('auditoriumError');
        const bookingLayout = document.getElementById('bookingLayout');
        const summaryCol = document.getElementById('bookingSummaryCol');
        const previewCard = document.getElementById('auditoriumPreviewCard');
        const previewSlidesTrack = document.getElementById('previewSlidesTrack');
        const previewSlideDots = document.getElementById('previewSlideDots');
        const previewImageFallback = document.getElementById('previewImageFallback');

        let previewSlideTimer = null;
        let previewActiveSlide = 0;
        let previewTotalSlides = 0;

        const stopPreviewSlideshow = () => {
            if (previewSlideTimer) {
                clearInterval(previewSlideTimer);
                previewSlideTimer = null;
            }
        };

        const goToPreviewSlide = index => {
            if (previewTotalSlides <= 0) return;
            previewActiveSlide = ((index % previewTotalSlides) + previewTotalSlides) % previewTotalSlides;
            previewSlidesTrack?.querySelectorAll('.preview-slide-img').forEach((img, i) => {
                img.classList.toggle('is-active', i === previewActiveSlide);
            });
            previewSlideDots?.querySelectorAll('.preview-slide-dot').forEach((dot, i) => {
                dot.classList.toggle('is-active', i === previewActiveSlide);
            });
        };

        const startPreviewSlideshow = () => {
            stopPreviewSlideshow();
            if (previewTotalSlides <= 1) return;
            previewSlideTimer = setInterval(() => goToPreviewSlide(previewActiveSlide + 1), 3500);
        };

        const renderPreviewSlides = imagesList => {
            stopPreviewSlideshow();
            if (previewSlidesTrack) previewSlidesTrack.innerHTML = '';
            if (previewSlideDots) previewSlideDots.innerHTML = '';
            previewActiveSlide = 0;
            previewTotalSlides = 0;

            const validUrls = Array.isArray(imagesList) ? imagesList.filter(Boolean) : [];
            if (validUrls.length === 0) {
                if (previewImageFallback) previewImageFallback.style.display = 'flex';
                return;
            }

            if (previewImageFallback) previewImageFallback.style.display = 'none';
            previewTotalSlides = validUrls.length;

            validUrls.forEach((url, idx) => {
                const img = document.createElement('img');
                img.src = url;
                img.alt = 'Foto Auditorium';
                img.className = 'preview-slide-img' + (idx === 0 ? ' is-active' : '');
                img.onerror = () => {
                    img.remove();
                    const remaining = previewSlidesTrack?.querySelectorAll('.preview-slide-img').length || 0;
                    if (remaining === 0 && previewImageFallback) {
                        previewImageFallback.style.display = 'flex';
                    }
                };
                previewSlidesTrack?.appendChild(img);

                if (validUrls.length > 1 && previewSlideDots) {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'preview-slide-dot' + (idx === 0 ? ' is-active' : '');
                    dot.addEventListener('click', () => {
                        goToPreviewSlide(idx);
                        startPreviewSlideshow();
                    });
                    previewSlideDots.appendChild(dot);
                }
            });

            startPreviewSlideshow();
        };

        const updateAuditoriumPreview = () => {
            const selectedOpt = glassSelectControllers.auditorium?.getSelectedOption();
            const hasSelection = Boolean(auditoriumSelect?.value && selectedOpt);

            bookingLayout?.classList.toggle('has-sidebar', hasSelection);
            summaryCol?.classList.toggle('is-visible', hasSelection);

            if (!hasSelection) {
                stopPreviewSlideshow();
                if (previewCard) previewCard.style.display = 'none';
                return;
            }

            if (auditoriumError) auditoriumError.style.display = 'none';
            if (previewCard) previewCard.style.display = 'block';

            const setText = (id, value, fallback = '-') => {
                const el = document.getElementById(id);
                if (el) el.textContent = value || fallback;
            };

            setText('previewTitle', selectedOpt.dataset.name);
            setText('previewCampus', selectedOpt.dataset.campus);
            setText('previewBuilding', selectedOpt.dataset.building);
            setText('previewHours', selectedOpt.dataset.hours);
            setText('previewDescription', selectedOpt.dataset.description);

            const cap = selectedOpt.dataset.capacity;
            setText('previewCapacity', (cap && cap !== 'Belum Tersedia') ? `${cap} Orang` : 'Belum Tersedia');

            const facilitiesWrap = document.getElementById('previewFacilities');
            if (facilitiesWrap) {
                facilitiesWrap.innerHTML = '';
                const items = (selectedOpt.dataset.facilities || '').split('|').filter(Boolean);
                if (items.length === 0) {
                    const emptyTag = document.createElement('span');
                    emptyTag.className = 'preview-facility-tag';
                    emptyTag.textContent = 'Belum ada fasilitas';
                    facilitiesWrap.appendChild(emptyTag);
                } else {
                    items.forEach(item => {
                        const tag = document.createElement('span');
                        tag.className = 'preview-facility-tag';
                        tag.textContent = item;
                        facilitiesWrap.appendChild(tag);
                    });
                }
            }

            const rawImages = parseJsonData(selectedOpt.dataset.images, []);
            renderPreviewSlides(rawImages.length ? rawImages : (selectedOpt.dataset.image ? [selectedOpt.dataset.image] : []));
        };

        /* ==========================================================================
3. H-7 DATE VALIDATION & SESSION CARDS
           ========================================================================== */
        const bookingDateInput = document.getElementById('bookingDateInput');
        const bookingDateWarning = document.getElementById('bookingDateWarning');
        const minBookingDate = bookingDateInput?.dataset.minDate || '';
        const minBookingDateLabel = bookingDateInput?.dataset.minDateLabel || '';

        const validateBookingDateH7 = (clearIfInvalid = false) => {
            if (!bookingDateInput || !minBookingDate) return true;
            if (isEditMode) {
                if (bookingDateWarning) bookingDateWarning.style.display = 'none';
                return Boolean(bookingDateInput.value);
            }

            const chosen = bookingDateInput.value;
            if (chosen && chosen < minBookingDate) {
                if (bookingDateWarning) {
                    bookingDateWarning.textContent = `Tanggal tidak valid. Peminjaman wajib minimal H-7 sebelum acara (paling cepat tanggal ${minBookingDateLabel}).`;
                    bookingDateWarning.style.display = 'block';
                }
                if (clearIfInvalid) bookingDateInput.value = '';
                return false;
            }
            if (bookingDateWarning) bookingDateWarning.style.display = 'none';
            return true;
        };

        bookingDateInput?.addEventListener('change', () => {
            validateBookingDateH7(true);
            scheduleSaveDraft();
        });

        const startInput = document.getElementById('start_time');
        const endInput = document.getElementById('end_time');
        const sessionCards = Array.from(document.querySelectorAll('.session-card'));
        const sessionError = document.getElementById('sessionError');

        const syncSessionCardUI = () => {
            sessionCards.forEach(card => {
                const isMatch = card.dataset.start === startInput?.value && card.dataset.end === endInput?.value;
                card.classList.toggle('active', isMatch);
            });
        };

        sessionCards.forEach(card => {
            card.addEventListener('click', () => {
                if (startInput) startInput.value = card.dataset.start;
                if (endInput) endInput.value = card.dataset.end;
                syncSessionCardUI();
                if (sessionError) sessionError.style.display = 'none';
                scheduleSaveDraft();
            });
        });

        /* ==========================================================================
4. FILE UPLOAD & PDF PREVIEW (STEP 5)
           ========================================================================== */
        const MAX_PDF_BYTES = 5 * 1024 * 1024; // 5 MB
        const formatBytes = bytes => {
            if (!Number.isFinite(bytes) || bytes <= 0) return '';
            const units = ['B', 'KB', 'MB'];
            let i = 0;
            let val = bytes;
            while (val >= 1024 && i < units.length - 1) {
                val /= 1024;
                i++;
            }
            return `${val >= 10 || i === 0 ? val.toFixed(0) : val.toFixed(1)} ${units[i]}`;
        };

        const docPreviewModal = document.getElementById('docPreviewModal');
        const docPreviewTitle = document.getElementById('docPreviewTitle');
        const docPreviewFrame = document.getElementById('docPreviewFrame');
        const openDocNewTabBtn = document.getElementById('openDocNewTabBtn');
        let activePreviewBlobUrl = null;

        if (docPreviewModal && docPreviewModal.parentElement !== document.body) {
            document.body.appendChild(docPreviewModal);
        }

        const openDocPreviewModal = (fileOrUrl, titleFallback = 'Pratinjau Dokumen PDF') => {
            if (!fileOrUrl || !docPreviewModal || !docPreviewFrame) return;

            if (activePreviewBlobUrl) {
                URL.revokeObjectURL(activePreviewBlobUrl);
                activePreviewBlobUrl = null;
            }

            let resolvedSrc = '';
            if (typeof fileOrUrl === 'string') {
                resolvedSrc = fileOrUrl.trim();
                if (!resolvedSrc) return;
                if (docPreviewTitle) docPreviewTitle.textContent = titleFallback;
            } else {
                activePreviewBlobUrl = URL.createObjectURL(fileOrUrl);
                resolvedSrc = activePreviewBlobUrl;
                if (docPreviewTitle) docPreviewTitle.textContent = fileOrUrl.name || titleFallback;
            }

            docPreviewFrame.src = resolvedSrc;
            if (openDocNewTabBtn) {
                openDocNewTabBtn.href = resolvedSrc;
            }

            docPreviewModal.classList.add('is-open');
            setPopupPageLock(true);
        };

        const closeDocPreviewModal = () => {
            docPreviewModal?.classList.remove('is-open');
            if (docPreviewFrame) docPreviewFrame.src = 'about:blank';
            if (openDocNewTabBtn) openDocNewTabBtn.href = '#';
            if (activePreviewBlobUrl) {
                URL.revokeObjectURL(activePreviewBlobUrl);
                activePreviewBlobUrl = null;
            }
            if (!profileGuardModal?.classList.contains('is-open')) {
                setPopupPageLock(false);
            }
        };

        document.getElementById('closeDocPreviewBtn')?.addEventListener('click', closeDocPreviewModal);
        docPreviewModal?.addEventListener('click', e => {
            if (e.target === docPreviewModal) closeDocPreviewModal();
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && docPreviewModal?.classList.contains('is-open')) {
                closeDocPreviewModal();
            }
        });

        /* Simpan PDF yang dipilih ke draft di server agar tetap ada saat pengajuan dilanjutkan.
           Hasil: { status: 'saved' | 'rejected' | 'unsaved', message } */
        const syncDraftFile = async (kind, file) => {
            if (isEditMode || !file) return { status: 'unsaved' };
            const uploadUrl = bookingForm?.dataset.draftFileUploadUrl || '';
            const showTemplate = bookingForm?.dataset.draftFileShowTemplate || '';
            const csrf = bookingForm?.dataset.csrfToken || '';
            const draftKey = document.getElementById('draftIdInput')?.value || '';
            const warningEl = document.getElementById(kind === 'surat' ? 'suratUploadWarning' : 'proposalUploadWarning');
            if (!uploadUrl || !csrf || !draftKey || !navigator.onLine) return { status: 'unsaved' };

            const body = new FormData();
            body.append('draft_key', draftKey);
            body.append('kind', kind);
            body.append('file', file, file.name);

            try {
                const payload = await window.SipaduUpload.prepare(body, csrf);
                const res = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: payload,
                    credentials: 'same-origin',
                });

                // File ditolak server (mis. > 5 MB): hanya file ini yang dibatalkan.
                if (res.status === 413 || res.status === 422) {
                    const j = await res.json().catch(() => ({}));
                    return {
                        status: 'rejected',
                        message: (res.status === 413 ? '' : (j.message || '')) || 'Ukuran berkas melebihi batas maksimal 5 MB.',
                    };
                }

                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.ok) throw new Error(json.message || 'gagal');

                const url = showTemplate.replace('__KEY__', encodeURIComponent(draftKey)).replace('__KIND__', kind);
                if (kind === 'surat') {
                    hasExistingSurat = true; existingSuratUrl = url; existingSuratName = json.name || file.name;
                } else {
                    hasExistingProposal = true; existingProposalUrl = url; existingProposalName = json.name || file.name;
                }
                if (warningEl) { warningEl.textContent = ''; warningEl.style.display = 'none'; }
                return { status: 'saved' };
            } catch (err) {
                if (warningEl) {
                    warningEl.textContent = 'File belum tersimpan di draft (koneksi bermasalah). File tetap bisa dikirim saat pengajuan.';
                    warningEl.style.display = 'block';
                }
                return { status: 'unsaved' };
            }
        };

        /* Hapus file draft di server saat pengguna menekan "Hapus" */
        const removeDraftFile = async kind => {
            if (isEditMode) return;
            if (kind === 'surat') {
                hasExistingSurat = false; existingSuratUrl = ''; existingSuratName = '';
            } else {
                hasExistingProposal = false; existingProposalUrl = ''; existingProposalName = '';
            }

            const tpl = bookingForm?.dataset.draftFileDeleteTemplate || '';
            const csrf = bookingForm?.dataset.csrfToken || '';
            const draftKey = document.getElementById('draftIdInput')?.value || '';
            if (!tpl || !csrf || !draftKey) return;

            try {
                await fetch(tpl.replace('__KEY__', encodeURIComponent(draftKey)).replace('__KIND__', kind), {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });
            } catch {}
        };

        const setupPdfDropzone = ({
            inputId,
            dropzoneId,
            barId,
            nameId,
            sizeId,
            removeBtnId,
            warningId,
            errorId,
            existingCardId,
            onPicked = null,
            onRemoved = null
        }) => {
            const input = document.getElementById(inputId);
            const dropzone = document.getElementById(dropzoneId);
            const bar = document.getElementById(barId);
            const nameEl = document.getElementById(nameId);
            const sizeEl = document.getElementById(sizeId);
            const removeBtn = document.getElementById(removeBtnId);
            const warningEl = document.getElementById(warningId);
            const errorEl = document.getElementById(errorId);
            const existingCard = existingCardId ? document.getElementById(existingCardId) : null;

            let pickedFile = null; // file yang dipilih (tetap diingat walau input dikosongkan)
            let synced = false; // true jika file sudah tersimpan di draft server
            let pickToken = 0;

            const showWarning = msg => {
                if (!warningEl) return;
                warningEl.textContent = msg;
                warningEl.style.display = msg ? 'block' : 'none';
            };

            const showBar = (name, size) => {
                if (nameEl) nameEl.textContent = name;
                if (sizeEl) sizeEl.textContent = formatBytes(size) ? `(${formatBytes(size)})` : '';
                bar?.classList.add('is-visible');
                if (dropzone) dropzone.style.display = 'none';
                if (existingCard) existingCard.style.display = 'none';
            };

            // Hanya membuang file milik dropzone ini; dropzone lain tidak disentuh.
            const resetThisFile = () => {
                pickToken++;
                pickedFile = null;
                synced = false;
                if (input) {
                    input.value = '';
                    input.required = !(isEditMode && existingCard && existingCard.dataset.visible === '1');
                }
                bar?.classList.remove('is-visible');
                if (dropzone) dropzone.style.display = 'flex';
                if (isEditMode && existingCard && existingCard.dataset.visible === '1') existingCard.style.display = 'flex';
            };

            const rejectFile = msg => {
                // Kembalikan input ke file valid sebelumnya (jika ada), hanya file bermasalah yang dibuang.
                if (input) {
                    input.value = '';
                    if (pickedFile && !synced) {
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(pickedFile);
                            input.files = dt.files;
                        } catch {}
                    }
                }
                showWarning(msg);
            };

            const applyFile = file => {
                if (!file) {
                    const wasSynced = synced;
                    resetThisFile();
                    showWarning('');
                    if (wasSynced && typeof onRemoved === 'function') onRemoved();
                    return;
                }

                const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                if (!isPdf) {
                    rejectFile('Format berkas tidak valid. Harap pilih dokumen berformat PDF (.pdf).');
                    return;
                }

                if (file.size > MAX_PDF_BYTES) {
                    rejectFile(`Ukuran berkas (${formatBytes(file.size)}) melebihi batas maksimal 5 MB. Silakan pilih file yang lebih kecil.`);
                    return;
                }

                showWarning('');
                if (errorEl) errorEl.style.display = 'none';
                pickedFile = file;
                synced = false;
                const token = ++pickToken;
                showBar(file.name, file.size);

                if (typeof onPicked === 'function') {
                    Promise.resolve(onPicked(file)).then(result => {
                        if (token !== pickToken || !result) return; // file sudah diganti/dihapus
                        if (result.status === 'saved') {
                            // File sudah aman di draft: kosongkan input agar tidak ikut terkirim lagi
                            // saat submit (penyebab error 413). Tampilan tetap seperti file terunggah.
                            synced = true;
                            if (input) {
                                input.value = '';
                                input.required = false;
                            }
                        } else if (result.status === 'rejected') {
                            // Hanya file yang gagal yang dibuang.
                            resetThisFile();
                            showWarning(result.message || 'Ukuran berkas melebihi batas maksimal 5 MB.');
                        }
                    });
                }
            };

            dropzone?.addEventListener('click', () => input?.click());
            dropzone?.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    input?.click();
                }
            });

            ['dragenter', 'dragover'].forEach(evt => {
                dropzone?.addEventListener(evt, e => {
                    e.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });

            ['dragleave', 'drop'].forEach(evt => {
                dropzone?.addEventListener(evt, e => {
                    e.preventDefault();
                    dropzone.classList.remove('is-dragover');
                });
            });

            dropzone?.addEventListener('drop', e => {
                const files = e.dataTransfer?.files;
                if (files && files.length > 0 && input) {
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(files[0]);
                        input.files = dt.files;
                    } catch {}
                    applyFile(files[0]);
                }
            });

            input?.addEventListener('change', () => {
                const f = input.files?.[0] || null;
                if (f) applyFile(f);
            });
            removeBtn?.addEventListener('click', () => applyFile(null));

            return {
                getFile: () => input?.files?.[0] || pickedFile || null,
                // Tampilkan file draft yang sudah tersimpan di server dengan tampilan yang sama seperti file terunggah.
                showSavedDraft: (name, size) => {
                    pickedFile = null;
                    synced = true;
                    showBar(name, size);
                    if (input) input.required = false;
                },
                checkSize: () => {
                    const f = input?.files?.[0] || pickedFile;
                    if (f && f.size > MAX_PDF_BYTES) {
                        resetThisFile();
                        showWarning(`Ukuran berkas (${formatBytes(f.size)}) melebihi batas maksimal 5 MB. Silakan pilih file yang lebih kecil.`);
                        return false;
                    }
                    return true;
                },
                showError: () => {
                    if (errorEl) errorEl.style.display = 'block';
                },
                hideError: () => {
                    if (errorEl) errorEl.style.display = 'none';
                },
            };
        };

        const suratUploader = setupPdfDropzone({
            inputId: 'suratFileInput',
            dropzoneId: 'suratDropzone',
            barId: 'suratUploadedBar',
            nameId: 'suratUploadedName',
            sizeId: 'suratUploadedSize',
            removeBtnId: 'removeSuratFileBtn',
            warningId: 'suratUploadWarning',
            errorId: 'suratClientError',
            existingCardId: 'existingSuratCard',
            onPicked: file => syncDraftFile('surat', file),
            onRemoved: () => removeDraftFile('surat'),
        });

        const proposalUploader = setupPdfDropzone({
            inputId: 'proposalFileInput',
            dropzoneId: 'proposalDropzone',
            barId: 'proposalUploadedBar',
            nameId: 'proposalUploadedName',
            sizeId: 'proposalUploadedSize',
            removeBtnId: 'removeProposalFileBtn',
            warningId: 'proposalUploadWarning',
            errorId: 'proposalClientError',
            existingCardId: 'existingProposalCard',
            onPicked: file => syncDraftFile('proposal', file),
            onRemoved: () => removeDraftFile('proposal'),
        });

        if (hasExistingSurat) {
            suratUploader.hideError();
            const sIn = document.getElementById('suratFileInput'); if (sIn) sIn.required = false;
            if (!isEditMode) {
                suratUploader.showSavedDraft(existingSuratName || 'Surat-Peminjaman.pdf', parseInt(bookingForm?.dataset.existingSuratSize || '0', 10) || 0);
            }
        }
        if (hasExistingProposal) {
            proposalUploader.hideError();
            const pIn = document.getElementById('proposalFileInput'); if (pIn) pIn.required = false;
            if (!isEditMode) {
                proposalUploader.showSavedDraft(existingProposalName || 'Proposal-Kegiatan.pdf', parseInt(bookingForm?.dataset.existingProposalSize || '0', 10) || 0);
            }
        }

        document.getElementById('reviewSuratBtn')?.addEventListener('click', e => {
            e.preventDefault();
            const newSurat = suratUploader.getFile();
            if (newSurat) {
                openDocPreviewModal(newSurat);
            } else if (existingSuratUrl) {
                openDocPreviewModal(existingSuratUrl, existingSuratName || 'Surat Peminjaman');
            }
        });

        document.getElementById('reviewProposalBtn')?.addEventListener('click', e => {
            e.preventDefault();
            const newProposal = proposalUploader.getFile();
            if (newProposal) {
                openDocPreviewModal(newProposal);
            } else if (existingProposalUrl) {
                openDocPreviewModal(existingProposalUrl, existingProposalName || 'Proposal Kegiatan');
            }
        });

        /* ==========================================================================
5. AUTO-SAVE DRAFT (7 DAYS TTL)
           ========================================================================== */
        const CURRENT_USER_ID = bookingForm?.dataset.userId || 'guest';
        const DRAFT_SYNC_URL = bookingForm?.dataset.draftUrl || '';
        const CSRF_TOKEN = bookingForm?.dataset.csrfToken || '';
        const SERVER_DRAFT = isEditMode ? {} : parseJsonData(bookingForm?.dataset.serverDraft, {});
        const DRAFT_STORAGE_KEY = `sipadu_booking_drafts_user_${CURRENT_USER_ID}`;
        const DRAFT_TTL_MS = 7 * 24 * 60 * 60 * 1000;
        const draftIdInput = document.getElementById('draftIdInput');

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

        const getDraftsList = () => {
            const nowMs = Date.now();
            try {
                const parsed = JSON.parse(localStorage.getItem(DRAFT_STORAGE_KEY) || '[]');
                if (!Array.isArray(parsed)) return [];
                const valid = parsed.filter(d => !isDraftExpired(d, nowMs));
                if (valid.length !== parsed.length) {
                    localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(valid));
                }
                return valid;
            } catch {
                return [];
            }
        };

        const saveDraftsList = list => {
            try {
                localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(list));
            } catch {}
        };

        const resolveNextDraftNumber = drafts => {
            let maxNum = 0;
            drafts.forEach((d, idx) => {
                const m = String(d?.draft_code || '').trim().match(/(\d+)$/);
                const n = m ? parseInt(m[1], 10) : (idx + 1);
                if (Number.isFinite(n) && n > maxNum) maxNum = n;
            });
            return maxNum + 1;
        };

        const urlParams = new URLSearchParams(window.location.search);
        const explicitDraftParam = urlParams.get('draft_id') || '';
        let activeDraftId = isEditMode ? '' : (draftIdInput?.value || explicitDraftParam || '');
        let isSubmitted = false;

        if (!isEditMode && !activeDraftId) {
            activeDraftId = 'draft_' + Date.now();
        }
        if (!isEditMode && draftIdInput) {
            draftIdInput.value = activeDraftId;
        }

        const saveBookingDraft = (forceCreate = false) => {
            if (isEditMode || isSubmitted) return;
            if (!isProfileComplete && !forceCreate) return;

            const selectedAudOpt = glassSelectControllers.auditorium?.getSelectedOption();
            const audId = auditoriumSelect?.value || '';
            const bDate = bookingDateInput?.value || '';
            const sTime = startInput?.value || '';
            const eTime = endInput?.value || '';
            const evName = document.getElementById('eventNameInput')?.value || '';
            const orgName = document.getElementById('organizationInput')?.value || '';
            const evDesc = document.getElementById('eventDescriptionInput')?.value || '';
            const sNum = document.getElementById('suratNumberInput')?.value || '';
            const sDate = document.getElementById('suratDateInput')?.value || '';

            const drafts = getDraftsList();
            if (!activeDraftId) {
                activeDraftId = 'draft_' + Date.now();
                if (draftIdInput) draftIdInput.value = activeDraftId;
            }

            const existingIdx = drafts.findIndex(d => String(d.id) === String(activeDraftId));
            const existingDraftCode = existingIdx >= 0 ? drafts[existingIdx].draft_code : null;
            const nextNum = resolveNextDraftNumber(drafts);
            const draftCode = existingDraftCode || ('DRAFT-' + String(nextNum).padStart(4, '0'));

            const payload = {
                id: activeDraftId,
                draft_code: draftCode,
                auditorium_id: audId,
                auditorium_name: selectedAudOpt?.dataset.name || '',
                booking_date: bDate,
                start_time: sTime,
                end_time: eTime,
                event_name: evName,
                organization: orgName,
                event_description: evDesc,
                surat_number: sNum,
                surat_date: sDate,
                step: (() => { try { return currentStep; } catch { return 1; } })(),
                updated_at: new Date().toISOString(),
            };

            if (existingIdx >= 0) {
                drafts[existingIdx] = payload;
            } else {
                drafts.unshift(payload);
            }
            saveDraftsList(drafts);

            try {
                const currentUrl = new URL(window.location.href);
                if (currentUrl.searchParams.get('draft_id') !== activeDraftId) {
                    currentUrl.searchParams.set('draft_id', activeDraftId);
                    window.history.replaceState({}, '', currentUrl.toString());
                }
            } catch {}

            if (DRAFT_SYNC_URL && CSRF_TOKEN && navigator.onLine) {
                fetch(DRAFT_SYNC_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify(payload),
                    keepalive: true,
                }).catch(() => {});
            }
        };

        let draftSaveTimer = null;
        const scheduleSaveDraft = () => {
            if (isEditMode || isSubmitted) return;
            clearTimeout(draftSaveTimer);
            draftSaveTimer = setTimeout(() => saveBookingDraft(false), 300);
        };

        ['eventNameInput', 'eventDescriptionInput', 'suratNumberInput', 'suratDateInput'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', scheduleSaveDraft);
        });

        window.addEventListener('pagehide', () => {
            if (!isEditMode && !isSubmitted && isProfileComplete) {
                clearTimeout(draftSaveTimer);
                saveBookingDraft(false);
            }
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden' && !isEditMode && !isSubmitted && isProfileComplete) {
                clearTimeout(draftSaveTimer);
                saveBookingDraft(false);
            }
        });

        /* ==========================================================================
6. MULTI-STEP WIZARD NAVIGATION & SUMMARY
           ========================================================================== */
        const stepButtons = Array.from(document.querySelectorAll('.wizard-step-item'));
        const stepPanels = Array.from(document.querySelectorAll('.form-step-panel'));
        const wizardViewport = document.getElementById('wizardStepsViewport');
        const navFooter = document.getElementById('wizardNavFooter');
        const prevBtn = document.getElementById('wizardPrevBtn');
        const nextBtn = document.getElementById('wizardNextBtn');
        const submitBtn = document.getElementById('wizardSubmitBtn');

        let currentStep = initialWizardStep;
        let maxReachedStep = isEditMode ? 5 : initialWizardStep;

        const formatIndonesianDate = isoDate => {
            if (!isoDate) return '-';
            const [y, m, d] = isoDate.split('-').map(Number);
            if (!y || !m || !d) return isoDate;
            return new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(new Date(y, m - 1, d));
        };

        const populateReviewSummary = () => {
            const setReview = (id, text) => {
                const el = document.getElementById(id);
                if (el) el.textContent = (text && String(text).trim()) ? String(text).trim() : '-';
            };

            const selectedAudOpt = glassSelectControllers.auditorium?.getSelectedOption();
            const activeSession = sessionCards.find(c => c.classList.contains('active'));

            setReview('reviewAuditorium', selectedAudOpt?.dataset.name);
            setReview('reviewDate', formatIndonesianDate(bookingDateInput?.value));
            setReview(
                'reviewSession',
                activeSession ?
                `${activeSession.dataset.label} (${activeSession.dataset.start} - ${activeSession.dataset.end})` :
                (startInput?.value && endInput?.value ? `${startInput.value} - ${endInput.value}` : '-')
            );
            setReview('reviewEventName', document.getElementById('eventNameInput')?.value);
            setReview('reviewOrganization', document.getElementById('organizationInput')?.value);
            setReview('reviewDescription', document.getElementById('eventDescriptionInput')?.value);
            setReview('reviewSuratNumber', document.getElementById('suratNumberInput')?.value);
            setReview('reviewSuratDate', formatIndonesianDate(document.getElementById('suratDateInput')?.value));

            const suratFile = suratUploader.getFile();
            const proposalFile = proposalUploader.getFile();
            setReview('reviewSuratFile', suratFile ? suratFile.name : (existingSuratName || '-'));
            setReview('reviewProposalFile', proposalFile ? proposalFile.name : (existingProposalName || '-'));
        };

        const validateWizardStep = step => {
            if (step === 1) {
                if (!auditoriumSelect?.value) {
                    if (auditoriumError) auditoriumError.style.display = 'block';
                    document.getElementById('auditoriumSelectTrigger')?.focus();
                    return false;
                }
                if (!bookingDateInput?.value) {
                    bookingDateInput?.reportValidity();
                    return false;
                }
                if (!validateBookingDateH7(true)) {
                    bookingDateInput?.focus();
                    return false;
                }
                if (!startInput?.value || !endInput?.value) {
                    if (sessionError) sessionError.style.display = 'block';
                    return false;
                }
            }

            if (step === 3) {
                const eventNameInput = document.getElementById('eventNameInput');
                const orgInput = document.getElementById('organizationInput');
                const orgErr = document.getElementById('organizationError');
                const descInput = document.getElementById('eventDescriptionInput');

                if (eventNameInput && !eventNameInput.checkValidity()) {
                    eventNameInput.reportValidity();
                    return false;
                }
                if (!orgInput?.value.trim()) {
                    if (orgErr) orgErr.style.display = 'block';
                    document.getElementById('organizationSelectTrigger')?.focus();
                    return false;
                }
                if (descInput && !descInput.checkValidity()) {
                    descInput.reportValidity();
                    return false;
                }
            }

            if (step === 4) {
                const sNumInput = document.getElementById('suratNumberInput');
                const sDateInput = document.getElementById('suratDateInput');

                if (sNumInput && !sNumInput.checkValidity()) {
                    sNumInput.reportValidity();
                    return false;
                }
                if (sDateInput && !sDateInput.checkValidity()) {
                    sDateInput.reportValidity();
                    return false;
                }
                if (!suratUploader.getFile() && !hasExistingSurat && !existingSuratUrl) {
                    suratUploader.showError();
                    return false;
                }
                if (!proposalUploader.getFile() && !hasExistingProposal && !existingProposalUrl) {
                    proposalUploader.showError();
                    return false;
                }
            }

            return true;
        };

        let stepTransitionTimer = null;
        const goToWizardStep = (targetStep, animate = true) => {
            const clamped = Math.max(1, Math.min(5, targetStep));
            const prevStep = currentStep;
            const directionClass = clamped >= prevStep ? 'is-entering-next' : 'is-entering-prev';

            const oldPanel = stepPanels.find(p => Number(p.dataset.stepPanel) === prevStep);
            const newPanel = stepPanels.find(p => Number(p.dataset.stepPanel) === clamped);
            const startHeight = wizardViewport && oldPanel ? oldPanel.offsetHeight : 0;

            currentStep = clamped;
            if (clamped > maxReachedStep) maxReachedStep = clamped;
            if (clamped === 5) populateReviewSummary();

            stepButtons.forEach(btn => {
                const btnStep = Number(btn.dataset.stepTarget);
                const isActive = btnStep === clamped;
                const isCompleted = btnStep < clamped || (isEditMode && !isActive);

                btn.classList.toggle('is-active', isActive);
                btn.classList.toggle('is-completed', isCompleted);

                if (isActive) {
                    btn.setAttribute('aria-current', 'step');
                } else {
                    btn.removeAttribute('aria-current');
                }
            });

            stepPanels.forEach(panel => {
                const panelStep = Number(panel.dataset.stepPanel);
                panel.classList.remove('is-active', 'is-entering-next', 'is-entering-prev');
                if (panelStep === clamped) {
                    panel.classList.add('is-active');
                    if (animate && prevStep !== clamped) {
                        void panel.offsetWidth;
                        panel.classList.add(directionClass);
                    }
                }
            });

            if (animate && wizardViewport && newPanel && startHeight > 0 && prevStep !== clamped) {
                clearTimeout(stepTransitionTimer);
                const targetHeight = newPanel.offsetHeight;
                wizardViewport.classList.add('is-animating');
                wizardViewport.style.height = `${startHeight}px`;
                void wizardViewport.offsetHeight;
                wizardViewport.style.height = `${targetHeight}px`;

                stepTransitionTimer = setTimeout(() => {
                    wizardViewport.style.height = '';
                    wizardViewport.classList.remove('is-animating');
                }, 400);
            }

            if (prevBtn) prevBtn.style.display = clamped > 1 ? 'inline-flex' : 'none';
            if (nextBtn) nextBtn.style.display = clamped < 5 ? 'inline-flex' : 'none';
            if (submitBtn) submitBtn.style.display = clamped === 5 ? 'inline-flex' : 'none';
            navFooter?.classList.toggle('is-first-step', clamped === 1);

            if (animate && !isEditMode) scheduleSaveDraft();
        };

        nextBtn?.addEventListener('click', () => {
            if (!validateWizardStep(currentStep)) return;
            saveBookingDraft(false);
            goToWizardStep(currentStep + 1, true);
        });

        prevBtn?.addEventListener('click', () => goToWizardStep(currentStep - 1, true));

        stepButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetStep = Number(btn.dataset.stepTarget);
                if (targetStep === currentStep) return;
                if (targetStep < currentStep) {
                    goToWizardStep(targetStep, true);
                    return;
                }
                for (let step = currentStep; step < targetStep; step++) {
                    if (!validateWizardStep(step)) return;
                }
                goToWizardStep(targetStep, true);
            });
        });

        bookingForm?.addEventListener('submit', e => {
            if (!isProfileComplete && !isEditMode) {
                e.preventDefault();
                openProfileGuardModal();
                return;
            }
            for (const step of [1, 3, 4]) {
                if (!validateWizardStep(step)) {
                    e.preventDefault();
                    goToWizardStep(step, true);
                    return;
                }
            }
            // Pastikan tidak ada file > 5 MB yang terkirim. Hanya file bermasalah yang dibuang.
            const suratSizeOk = suratUploader.checkSize();
            const proposalSizeOk = proposalUploader.checkSize();
            if (!suratSizeOk || !proposalSizeOk) {
                e.preventDefault();
                goToWizardStep(4, true);
                return;
            }
            isSubmitted = true;
            if (!isEditMode && activeDraftId) {
                saveDraftsList(getDraftsList().filter(d => String(d.id) !== String(activeDraftId)));
            }
        });

        /* ==========================================================================
7. INITIALIZATION
           ========================================================================== */
        const restoreDraftToForm = () => {
            if (isEditMode) return;
            const drafts = getDraftsList();
            const localDraft = explicitDraftParam ? drafts.find(d => String(d.id) === String(explicitDraftParam)) : null;
            const hasValidServerDraft = Boolean(
                explicitDraftParam &&
                SERVER_DRAFT &&
                typeof SERVER_DRAFT === 'object' &&
                SERVER_DRAFT.id &&
                !isDraftExpired(SERVER_DRAFT)
            );

            let draft = localDraft;
            let preferLocalOverride = false;

            if (hasValidServerDraft) {
                const serverTs = Date.parse(SERVER_DRAFT.updated_at || '') || 0;
                const localTs = localDraft ? (Date.parse(localDraft.updated_at || '') || 0) : -1;
                if (!localDraft || serverTs >= localTs) {
                    draft = SERVER_DRAFT;
                    const merged = [draft, ...drafts.filter(d => String(d.id) !== String(draft.id))];
                    saveDraftsList(merged);
                } else {
                    draft = localDraft;
                    preferLocalOverride = true;
                }
            }

            if (!draft) return;

            if ((!auditoriumSelect?.value || preferLocalOverride) && draft.auditorium_id) {
                glassSelectControllers.auditorium?.setValue(draft.auditorium_id, true);
            }
            if (bookingDateInput && (!bookingDateInput.value || preferLocalOverride) && draft.booking_date) {
                if (!minBookingDate || draft.booking_date >= minBookingDate) {
                    bookingDateInput.value = draft.booking_date;
                }
            }
            if (startInput && (!startInput.value || preferLocalOverride) && draft.start_time) {
                startInput.value = draft.start_time;
            }
            if (endInput && (!endInput.value || preferLocalOverride) && draft.end_time) {
                endInput.value = draft.end_time;
            }

            const applyTextField = (id, val) => {
                const el = document.getElementById(id);
                if (el && (!el.value || preferLocalOverride) && val) {
                    el.value = val;
                }
            };

            applyTextField('eventNameInput', draft.event_name);
            if ((!document.getElementById('organizationInput')?.value || preferLocalOverride) && draft.organization) {
                glassSelectControllers.organization?.setValue(draft.organization, true);
            }
            applyTextField('eventDescriptionInput', draft.event_description);
            applyTextField('suratNumberInput', draft.surat_number);
            applyTextField('suratDateInput', draft.surat_date);
        };

        restoreDraftToForm();
        updateAuditoriumPreview();
        syncSessionCardUI();
        goToWizardStep(initialWizardStep, false);

        if (!isEditMode && isProfileComplete) {
            saveBookingDraft(true);
        }
    });
</script>
@endsection
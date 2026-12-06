@extends('layouts.panel')

@section('panel')
@php
$user = auth()->user();
$isEmployee = strtolower((string) data_get($user, 'role', 'mahasiswa')) === 'pegawai';
$bookingRoutePrefix = $isEmployee ? 'pegawai' : 'borrower';

$applicantFaculty = trim((string) (
$isEmployee
? (data_get($user, 'employee_unit') ?? '')
: (data_get($user, 'faculty') ?? '')
));
$applicantStudyProgram = trim((string) (
$isEmployee
? (data_get($user, 'position') ?? '')
: (data_get($user, 'study_program') ?? '')
));

$applicantFacultyProdiLabel = $isEmployee ? 'Unit / Biro dan Jabatan' : 'Fakultas dan Prodi';
$applicantFacultyProdi = match (true) {
$applicantFaculty !== '' && $applicantStudyProgram !== '' => "{$applicantFaculty} - {$applicantStudyProgram}",
$applicantFaculty !== '' => $applicantFaculty,
$applicantStudyProgram !== '' => $applicantStudyProgram,
default => '—',
};

$applicantPhone = data_get($user, 'phone')
?: (data_get($user, 'phone_number')
?: (data_get($user, 'no_telepon')
?: (data_get($user, 'no_hp') ?: '—')));

$allUserBookings = ($allUserBookings ?? null) instanceof \Illuminate\Support\Collection
? $allUserBookings
: \App\Models\Booking::with([
'auditorium',
'histories' => fn ($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
])->where('user_id', $user->id)->latest()->get();

$auditoriumMap = \App\Models\Auditorium::pluck('name', 'id');
$serverDraftsList = array_values(is_array($serverDrafts ?? null) ? $serverDrafts : []);

$bookingCreateUrl = route("{$bookingRoutePrefix}.booking.create");
$draftSyncUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.draft")
? route("{$bookingRoutePrefix}.booking.draft")
: '';
$deleteDraftUrlTemplate = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.draft.delete")
? route("{$bookingRoutePrefix}.booking.draft.delete", ['draftKey' => '__DRAFT_KEY__'])
: url('/peminjam/pengajuan/draft/__DRAFT_KEY__');

$initialSearchQuery = trim((string) (request('q') ?: request('search', '')));

$stats = [
'total' => $allUserBookings->count(),
'pending' => $allUserBookings->where('status', 'Pending')->count(),
'approved' => $allUserBookings->where('status', 'Disetujui')->count(),
'rejected' => $allUserBookings->where('status', 'Ditolak')->count(),
'revision' => $allUserBookings->where('status', 'Perlu Revisi')->count(),
'cancelled' => $allUserBookings->where('status', 'Dibatalkan')->count(),
];

$auditoriums = $allUserBookings->pluck('auditorium')
->filter()
->unique('id')
->sortBy('name');

$statusClasses = [
'Pending' => 'st-pending',
'Disetujui' => 'st-approved',
'Ditolak' => 'st-rejected',
'Perlu Revisi' => 'st-revision',
'Dibatalkan' => 'st-cancelled',
'Draft' => 'st-draft',
];

$formatBookingCode = static fn ($booking): string => !empty($booking->submission_code)
? (string) $booking->submission_code
: 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);

$formatSessionRange = static function ($booking): string {
if (!empty($booking->session_display)) {
return (string) $booking->session_display;
}

$startRaw = substr((string) $booking->start_time, 0, 5);
$endRaw = substr((string) $booking->end_time, 0, 5);
$startDot = str_replace(':', '.', $startRaw);
$endDot = str_replace(':', '.', $endRaw);

$sessionLabel = 'Sesi Acara';
foreach (config('booking_sessions.sessions', []) as $session) {
if ($startRaw === ($session['start'] ?? '') && $endRaw === ($session['end'] ?? '')) {
$sessionLabel = $session['label'] ?? 'Sesi Acara';
break;
}
}

return "{$sessionLabel} ({$startDot}–{$endDot})";
};

$canonicalAutoTags = [
'menunggu verifikasi admin' => 'Pengajuan menunggu verifikasi admin',
'pengajuan menunggu verifikasi admin' => 'Pengajuan menunggu verifikasi admin',
'pengajuan peminjaman dikirim oleh peminjam' => 'Pengajuan menunggu verifikasi admin',
'disetujui admin' => 'Pengajuan disetujui admin',
'pengajuan disetujui admin' => 'Pengajuan disetujui admin',
'pengajuan disetujui oleh admin' => 'Pengajuan disetujui admin',
'ditolak oleh admin' => 'Pengajuan ditolak admin',
'ditolak admin' => 'Pengajuan ditolak admin',
'pengajuan ditolak admin' => 'Pengajuan ditolak admin',
'pengajuan ditolak oleh admin' => 'Pengajuan ditolak admin',
'ditolak otomatis karena bentrok' => 'Pengajuan ditolak otomatis karena bentrok',
'pengajuan ditolak otomatis karena bentrok' => 'Pengajuan ditolak otomatis karena bentrok',
'perlu revisi' => 'Pengajuan perlu revisi',
'pengajuan perlu revisi' => 'Pengajuan perlu revisi',
'pengajuan dikembalikan untuk direvisi' => 'Pengajuan perlu revisi',
'revisi pengajuan dikirim peminjam' => 'Revisi pengajuan dikirim peminjam',
'dibatalkan oleh peminjam' => 'Pengajuan dibatalkan peminjam',
'pengajuan dibatalkan peminjam' => 'Pengajuan dibatalkan peminjam',
'pengajuan dibatalkan oleh peminjam' => 'Pengajuan dibatalkan peminjam',
];

$defaultStatusNote = static function (?string $status): string {
return match (mb_strtolower(trim((string) $status))) {
'pending' => '[Pengajuan menunggu verifikasi admin]',
'disetujui', 'approved' => '[Pengajuan disetujui admin]',
'ditolak', 'rejected' => '[Pengajuan ditolak admin]',
'perlu revisi', 'revision' => '[Pengajuan perlu revisi]',
'dibatalkan', 'cancelled', 'canceled' => '[Pengajuan dibatalkan peminjam]',
default => '[Pengajuan menunggu verifikasi admin]',
};
};

$wrapBracketTag = static function (string $tag) use ($canonicalAutoTags): string {
$clean = trim($tag, "[] \t\n\r\0\x0B.");
if ($clean === '') {
return '';
}
$normalized = mb_strtolower($clean);
$resolved = $canonicalAutoTags[$normalized] ?? $clean;
return "[{$resolved}]";
};

$simplifyAutoNote = static function (string $text, ?string $fallbackStatus = null) use ($wrapBracketTag, $canonicalAutoTags, $defaultStatusNote): string {
$raw = trim($text);
if ($raw === '') {
return $fallbackStatus !== null ? $defaultStatusNote($fallbackStatus) : '';
}

$isOnlySystemText = static function (string $val) use ($canonicalAutoTags): bool {
$clean = trim($val, " \t\n\r\0\x0B[]");
$clean = preg_replace('/^(?:dan|serta)\s+/iu', '', $clean);
$clean = preg_replace('/\s+(?:dan|serta)\s+/iu', ' ', $clean);
$clean = trim((string) $clean, " \t\n\r\0\x0B.[]");

return $clean === '' || isset($canonicalAutoTags[mb_strtolower($clean)]);
};

if (preg_match('/^\[(?:Pengajuan\s+)?ditolak otomatis karena bentrok\s*:\s*(.+?)\]$/iu', $raw, $mBentrok)) {
$reason = trim($mBentrok[1]);
return $reason !== ''
? "[Pengajuan ditolak otomatis karena bentrok] {$reason}"
: '[Pengajuan ditolak otomatis karena bentrok]';
}

if (preg_match('/^\[([^\]]+)\]\s*(.*)$/su', $raw, $m)) {
$bracketTag = $wrapBracketTag($m[1]);
$rest = preg_replace('/^(Alasan|Catatan)\s*:\s*/iu', '', trim($m[2]));
$restClean = trim((string) $rest);

if (
$restClean === '' ||
$isOnlySystemText($restClean) ||
mb_strtolower(trim($restClean, " \t\n\r\0\x0B.[]")) === mb_strtolower(trim($m[1], " \t\n\r\0\x0B.[]"))
) {
return $bracketTag;
}

return "{$bracketTag} {$restClean}";
}

$plainPatterns = [
'/^(?:Pengajuan peminjaman dikirim oleh peminjam|Menunggu verifikasi admin|Pengajuan menunggu verifikasi admin)\.?\s*(.*)$/iu' => 'Pengajuan menunggu verifikasi admin',
'/^(?:Pengajuan disetujui oleh admin|Disetujui admin|Pengajuan disetujui admin)\.?\s*(.*)$/iu' => 'Pengajuan disetujui admin',
'/^(?:Pengajuan ditolak otomatis karena jadwal bentrok dengan pengajuan lain yang diprioritaskan|Ditolak otomatis karena bentrok|Pengajuan ditolak otomatis karena bentrok)\.?\s*:?\s*(.*)$/iu' => 'Pengajuan ditolak otomatis karena bentrok',
'/^(?:Pengajuan ditolak oleh admin|Ditolak oleh admin|Ditolak admin|Pengajuan ditolak admin)\.?\s*:?\s*(.*)$/iu' => 'Pengajuan ditolak admin',
'/^(?:Pengajuan dikembalikan untuk direvisi|Perlu revisi|Pengajuan perlu revisi)\.?\s*:?\s*(.*)$/iu' => 'Pengajuan perlu revisi',
'/^Revisi pengajuan dikirim peminjam\.?\s*:?\s*(.*)$/iu' => 'Revisi pengajuan dikirim peminjam',
'/^(?:Pengajuan dibatalkan oleh peminjam|Dibatalkan oleh peminjam|Pengajuan dibatalkan peminjam)\.?\s*:?\s*(.*)$/iu' => 'Pengajuan dibatalkan peminjam',
];

foreach ($plainPatterns as $regex => $sysLabel) {
if (preg_match($regex, $raw, $matches)) {
$bracketTag = $wrapBracketTag($sysLabel);
$adminNote = trim((string) preg_replace('/^(Alasan|Catatan)\s*:\s*/iu', '', trim($matches[1] ?? '')));

return ($adminNote === '' || $isOnlySystemText($adminNote))
? $bracketTag
: "{$bracketTag} {$adminNote}";
}
}

$trimmedPlain = trim($raw, " \t\n\r\0\x0B:");
if ($isOnlySystemText($trimmedPlain)) {
return $wrapBracketTag($trimmedPlain);
}

if ($fallbackStatus !== null && trim($fallbackStatus) !== '') {
$prefixTag = $defaultStatusNote($fallbackStatus);
return "{$prefixTag} {$trimmedPlain}";
}

return $trimmedPlain;
};

$statusMeta = static function (?string $toStatus, bool $isConflict = false, bool $isResubmit = false): array {
return match (true) {
$isResubmit => ['is-resubmit', 'Revisi Dikirim', 'Revisi Dikirim'],
$toStatus === 'Disetujui' => ['is-approved', 'Disetujui', 'Disetujui'],
$toStatus === 'Perlu Revisi' => ['is-revision', 'Perlu Revisi', 'Perlu Revisi'],
$toStatus === 'Ditolak' || $isConflict => ['is-rejected', $isConflict ? 'Ditolak (Bentrok)' : 'Ditolak', 'Ditolak'],
$toStatus === 'Dibatalkan' => ['is-cancelled', 'Dibatalkan', 'Dibatalkan'],
$toStatus === 'Pending' => ['is-general', 'Pending', 'Pending'],
default => ['is-general', 'Catatan Admin', $toStatus ?: 'Catatan'],
};
};

$collectFeedbacks = static function ($booking) use ($simplifyAutoNote, $defaultStatusNote, $statusMeta): array {
$items = [];
$seen = [];

$pushFeedback = static function (
string $noteText,
?string $toStatus,
$createdAt = null,
int $sortOrder = 0,
bool $allowFallback = false
) use (&$items, &$seen, $simplifyAutoNote, $defaultStatusNote, $statusMeta): void {
$trimmed = trim($noteText);
if ($trimmed === '' && !$allowFallback) {
return;
}

$lowerTrimmed = mb_strtolower($trimmed);
$isConflict = $trimmed !== '' && str_contains($lowerTrimmed, 'bentrok');
$isResubmit = $trimmed !== '' && str_contains($lowerTrimmed, 'revisi pengajuan dikirim peminjam');

$cleanText = match (true) {
$isResubmit => '[Revisi pengajuan dikirim peminjam]',
mb_strtolower(trim((string) $toStatus)) === 'pending' => $defaultStatusNote($toStatus),
$trimmed !== '' => $simplifyAutoNote($trimmed, $toStatus),
default => '',
};

if ($cleanText === '') {
if (!$allowFallback) {
return;
}
$cleanText = $defaultStatusNote($toStatus);
}

$dedupKey = mb_strtolower(($isResubmit ? 'resubmit' : ($toStatus ?? '')) . '|' . $cleanText);
if (isset($seen[$dedupKey])) {
return;
}
$seen[$dedupKey] = true;

$ts = $createdAt ? \Carbon\Carbon::parse($createdAt)->timestamp : 0;
$timeLabel = $createdAt
? \Carbon\Carbon::parse($createdAt)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
: null;

[$type, $title, $status] = $statusMeta($toStatus, $isConflict, $isResubmit);

$items[] = [
'type' => $type,
'title' => $title,
'status' => $status,
'time' => $timeLabel,
'text' => $cleanText,
'ts' => $ts,
'sort_order' => $sortOrder,
];
};

$orderCounter = 0;
$hasHistories = $booking->relationLoaded('histories') && $booking->histories->isNotEmpty();

if ($hasHistories) {
foreach ($booking->histories->sortBy([['created_at', 'asc'], ['id', 'asc']]) as $history) {
$orderCounter++;
$pushFeedback(
(string) ($history->note ?? ''),
$history->to_status ?? null,
$history->created_at ?? null,
$orderCounter,
true
);
}
} elseif (!empty($booking->admin_note)) {
$parts = preg_split("/\r\n\r\n|\n\n/", trim((string) $booking->admin_note)) ?: [];
foreach ($parts as $part) {
$orderCounter++;
$pushFeedback(
(string) $part,
$booking->status ?? null,
$booking->updated_at ?? null,
$orderCounter,
false
);
}
}

if (empty($items) && !empty($booking->status)) {
$pushFeedback('', $booking->status, $booking->updated_at ?? $booking->created_at ?? null, ++$orderCounter, true);
}

usort($items, static fn ($a, $b) => ($a['ts'] <=> $b['ts']) ?: ($a['sort_order'] <=> $b['sort_order']));

        return $items;
        };

        $resolveTableCurrentFeedback = static function ($booking) use ($simplifyAutoNote, $defaultStatusNote, $statusMeta): array {
        $orderedHistories = $booking->relationLoaded('histories')
        ? $booking->histories->sortBy([['created_at', 'asc'], ['id', 'asc']])->values()
        : collect();

        $latestHistory = $orderedHistories->last();
        $currentStatus = $booking->status ?: ($latestHistory->to_status ?? 'Pending');
        $rawNote = '';

        if ($latestHistory) {
        $histStatus = $latestHistory->to_status ?? $currentStatus;
        $rawNote = trim((string) ($latestHistory->note ?? ''));
        if ($rawNote === '' && mb_strtolower(trim((string) $histStatus)) === mb_strtolower(trim((string) $currentStatus)) && !empty($booking->admin_note)) {
        $parts = preg_split("/\r\n\r\n|\n\n/", trim((string) $booking->admin_note)) ?: [];
        $rawNote = trim((string) (end($parts) ?: ''));
        }
        $currentStatus = $histStatus;
        } elseif (!empty($booking->admin_note)) {
        $parts = preg_split("/\r\n\r\n|\n\n/", trim((string) $booking->admin_note)) ?: [];
        $rawNote = trim((string) (end($parts) ?: ''));
        }

        $lowerRaw = mb_strtolower($rawNote);
        $isResubmit = str_contains($lowerRaw, 'revisi pengajuan dikirim peminjam');
        $isConflict = !$isResubmit && str_contains($lowerRaw, 'bentrok');

        $cleanText = match (true) {
        $isResubmit => '[Revisi pengajuan dikirim peminjam]',
        mb_strtolower(trim((string) $currentStatus)) === 'pending' => $defaultStatusNote($currentStatus),
        $rawNote !== '' => $simplifyAutoNote($rawNote, $currentStatus),
        default => $defaultStatusNote($currentStatus),
        };

        if ($cleanText === '') {
        $cleanText = $defaultStatusNote($currentStatus);
        }

        [$type, $title] = $statusMeta($currentStatus, $isConflict, $isResubmit);

        return [
        'type' => $type,
        'title' => $title,
        'text' => $cleanText,
        ];
        };
        @endphp

        <style>
            /* ==========================================================================
       1. VARIABLES & BASE
       ========================================================================== */
            .booking-page {
                --bp-ink: #163626;
                --bp-muted: #4c6456;
                --bp-subtle: #64786c;
                --bp-line: rgba(22, 54, 38, .09);
                --bp-green: #1f7a49;
                --bp-green-mid: #237c4d;
                --bp-ease: cubic-bezier(.22, 1, .36, 1);
                --bp-glass-bg: linear-gradient(145deg, rgba(255, 255, 255, .68) 0%, rgba(255, 255, 255, .42) 100%);
                --bp-glass-border: 1px solid rgba(255, 255, 255, .55);
                --bp-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
                color: var(--bp-ink);
                width: 100%;
                padding: clamp(6px, 1.2vw, 14px) 0 clamp(22px, 2.8vw, 34px);
                box-sizing: border-box;
            }

            .booking-page,
            .booking-page button,
            .booking-page input,
            .booking-page select,
            .booking-page textarea,
            .sipadu-booking-panel,
            .sipadu-booking-panel button,
            .sipadu-booking-delete-modal,
            .sipadu-booking-delete-modal button {
                font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
            }

            .booking-page svg {
                max-width: 100%;
                max-height: 100%;
            }

            /* ==========================================================================
       2. PAGE HEADER & ALERTS
       ========================================================================== */
            .booking-page .bp-heading {
                position: relative;
                z-index: 20;
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 14px 18px;
                margin: 0 0 clamp(16px, 2vw, 22px);
                padding: 2px 0;
                flex-wrap: wrap;
            }

            .booking-page .bp-heading h1 {
                font-size: clamp(21px, 2.2vw, 26px);
                font-weight: 800;
                letter-spacing: -.03em;
                margin: 0;
                color: var(--bp-ink);
                line-height: 1.25;
            }

            .booking-page .bp-heading p {
                margin: 5px 0 0;
                color: var(--bp-muted);
                font-size: clamp(12.5px, 1.15vw, 13.5px);
                line-height: 1.5;
            }

            .booking-page .bp-primary-cta {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                height: 42px;
                padding: 0 18px;
                border-radius: 12px;
                background: #1f7a49;
                color: #ffffff !important;
                font-size: 12.5px;
                font-weight: 700;
                text-decoration: none !important;
                border: 1px solid #1f7a49;
                box-shadow: 0 4px 14px rgba(31, 122, 73, .22);
                white-space: nowrap;
                flex-shrink: 0;
                transition: background .18s ease, transform .18s ease;
            }

            .booking-page .bp-primary-cta:hover {
                background: #176139;
                border-color: #176139;
                transform: translateY(-1px);
            }

            .booking-page .bp-primary-cta svg {
                width: 16px;
                height: 16px;
            }

            .booking-page .bp-alert {
                border-radius: 14px;
                padding: 13px 16px;
                margin-bottom: 16px;
                font-size: 12.5px;
                font-weight: 600;
            }

            .booking-page .bp-alert.is-success {
                background: rgba(220, 252, 231, .88);
                color: #166534;
                border: 1px solid rgba(74, 222, 128, .35);
            }

            .booking-page .bp-alert.is-warning {
                background: rgba(254, 243, 199, .92);
                color: #92400e;
                border: 1px solid rgba(217, 119, 6, .35);
            }

            /* ==========================================================================
       3. DRAFT BOX
       ========================================================================== */
            .booking-page .bp-draft-box {
                display: none;
                background: #fffbeb;
                border: 1px solid rgba(217, 119, 6, .18);
                box-shadow: 0 6px 20px rgba(146, 64, 14, .04);
                border-radius: 16px;
                margin-bottom: 18px;
                overflow: hidden;
            }

            .booking-page .bp-draft-box.has-drafts {
                display: block;
            }

            .booking-page .bp-draft-toggle {
                width: 100%;
                padding: 15px 20px;
                border: 0;
                background: transparent;
                box-shadow: none !important;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 14px;
                text-align: left;
                cursor: pointer;
                transition: background .18s ease;
            }

            .booking-page .bp-draft-toggle:hover {
                background: rgba(254, 243, 199, .72);
            }

            .booking-page .bp-draft-title-group {
                display: flex;
                align-items: center;
                gap: 12px;
                min-width: 0;
            }

            .booking-page .bp-draft-badge-icon {
                width: 38px;
                height: 38px;
                border-radius: 11px;
                background: #fef3c7;
                border: 1px solid rgba(217, 119, 6, .2);
                color: #92400e;
                display: grid;
                place-items: center;
                flex-shrink: 0;
            }

            .booking-page .bp-draft-badge-icon svg {
                width: 18px;
                height: 18px;
            }

            .booking-page .bp-draft-title-group h2 {
                margin: 0;
                font-size: 14.5px;
                font-weight: 800;
                color: #92400e;
                letter-spacing: -0.015em;
            }

            .booking-page .bp-draft-title-group p {
                margin: 2px 0 0;
                font-size: 12px;
                color: #92400e;
                opacity: .84;
                font-weight: 500;
                line-height: 1.45;
            }

            .booking-page .bp-draft-chevron-pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 6px 12px;
                border-radius: 10px;
                background: #fef3c7;
                border: 1px solid rgba(217, 119, 6, .2);
                color: #92400e;
                font-size: 11.5px;
                font-weight: 700;
                white-space: nowrap;
                flex-shrink: 0;
            }

            .booking-page .bp-draft-chevron-pill svg {
                width: 15px;
                height: 15px;
                transition: transform .22s ease;
            }

            .booking-page .bp-draft-box.is-expanded .bp-draft-chevron-pill svg {
                transform: rotate(180deg);
            }

            .booking-page .bp-draft-collapse {
                display: none;
                padding: 4px 20px 18px;
                border-top: 1px solid rgba(217, 119, 6, .14);
            }

            .booking-page .bp-draft-box.is-expanded .bp-draft-collapse {
                display: block;
            }

            .booking-page .bp-draft-list {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 12px;
                margin-top: 14px;
                max-height: 360px;
                overflow-y: auto;
                overflow-x: hidden;
                padding: 2px 6px 2px 0;
                scrollbar-width: thin;
                scrollbar-color: rgba(146, 64, 14, .28) transparent;
                overscroll-behavior-y: contain;
            }

            .booking-page .bp-draft-list::-webkit-scrollbar {
                width: 6px;
            }

            .booking-page .bp-draft-list::-webkit-scrollbar-thumb {
                background: rgba(146, 64, 14, .28);
                border-radius: 999px;
            }

            .booking-page .bp-draft-item {
                background: #ffffff;
                border: 1px solid rgba(217, 119, 6, .18);
                border-radius: 13px;
                padding: 14px 16px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                gap: 12px;
                transition: border-color .18s ease;
            }

            .booking-page .bp-draft-item:hover {
                border-color: rgba(217, 119, 6, .45);
            }

            .booking-page .bp-draft-item-top {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 10px;
            }

            .booking-page .bp-draft-item-title {
                margin: 4px 0 2px;
                font-size: 13.5px;
                font-weight: 800;
                color: #163626;
                line-height: 1.35;
            }

            .booking-page .bp-draft-item-meta {
                font-size: 11.5px;
                color: #5c7265;
                line-height: 1.45;
            }

            .booking-page .bp-draft-item-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding-top: 10px;
                border-top: 1px solid rgba(22, 54, 38, .08);
            }

            .booking-page .bp-draft-time {
                font-size: 11px;
                font-weight: 600;
                color: #92400e;
            }

            .booking-page .bp-draft-actions {
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            .bp-btn-continue {
                background: #1f7a49;
                border-color: #1f7a49;
                color: #ffffff !important;
                padding: 7px 12px;
                font-size: 11.5px;
            }

            .bp-btn-continue:hover {
                background: #176139;
            }

            .bp-btn-draft-del {
                background: #fee2e2;
                border-color: rgba(220, 38, 38, .22);
                color: #991b1b;
                padding: 7px 10px;
                font-size: 11.5px;
            }

            .bp-btn-draft-del:hover {
                background: #fecaca;
                color: #7f1d1d;
            }

            /* ==========================================================================
       4. MAIN CARD, TOOLBAR, CUSTOM GLASS SELECT & TABS
       ========================================================================== */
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
                position: relative;
                z-index: 15;
                padding: 16px 20px;
                display: flex;
                gap: 10px;
                align-items: center;
                flex-wrap: wrap;
                border-bottom: 1px solid var(--bp-line);
                background: rgba(255, 255, 255, .25);
            }

            .booking-page .bp-search {
                position: relative;
                flex: 1 1 280px;
                min-width: 220px;
            }

            .booking-page .bp-search input {
                width: 100%;
                height: 40px;
                padding: 0 34px 0 38px;
                border: 1px solid rgba(22, 54, 38, .12);
                border-radius: 12px;
                background: rgba(255, 255, 255, .82);
                color: var(--bp-ink);
                font-size: 12.5px;
                font-weight: 500;
                outline: none;
                box-shadow: none !important;
                box-sizing: border-box;
                transition: border-color .2s ease, background .2s ease;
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
                background: rgba(255, 255, 255, .82);
                color: var(--bp-ink);
                font-size: 12.5px;
                font-weight: 600;
                box-shadow: none !important;
                box-sizing: border-box;
                cursor: pointer;
                transition: border-color .2s ease, background .2s ease;
            }

            .booking-page input[type="date"].bp-filter {
                min-width: 160px;
            }

            .booking-page .bp-filter:focus,
            .booking-page .bp-search input:focus {
                background: #fff;
                border-color: var(--bp-green);
                outline: none;
            }

            .booking-page .glass-select {
                position: relative;
                min-width: 0;
                box-sizing: border-box;
            }

            .booking-page .glass-select--filter {
                min-width: 210px;
                flex: 0 1 auto;
            }

            .booking-page .glass-select--perpage {
                min-width: 78px;
                width: 78px;
            }

            .booking-page .glass-select-trigger {
                width: 100%;
                min-width: 0;
                height: 40px;
                padding: 0 36px 0 13px;
                border-radius: 12px;
                border: 1px solid rgba(22, 54, 38, .12);
                background-color: rgba(255, 255, 255, .86);
                color: #172b20;
                font-family: inherit;
                font-size: 12.5px;
                font-weight: 600;
                text-align: left;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                cursor: pointer;
                outline: none;
                box-sizing: border-box;
                transition: border-color .22s var(--bp-ease), background-color .22s var(--bp-ease), color .22s var(--bp-ease);
            }

            .booking-page .glass-select--perpage .glass-select-trigger {
                height: 32px;
                padding: 0 28px 0 10px;
                border-radius: 9px;
                border: 1px solid rgba(22, 54, 38, .14);
                background-color: #ffffff;
                font-size: 12px;
                font-weight: 700;
            }

            .booking-page .glass-select-trigger.is-placeholder {
                color: #64786c;
                font-weight: 500;
            }

            .booking-page .glass-select-trigger:hover,
            .booking-page .glass-select.is-open .glass-select-trigger,
            .booking-page .glass-select-trigger:focus-visible {
                border-color: #2f7d58;
                background-color: #ffffff;
            }

            .booking-page .glass-select-value {
                display: block;
                flex: 1 1 auto;
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .booking-page .glass-select-chevron {
                position: absolute;
                right: 12px;
                top: 50%;
                transform: translateY(-50%);
                width: 15px;
                height: 15px;
                color: #68736c;
                pointer-events: none;
                transition: transform .25s var(--bp-ease), color .22s var(--bp-ease);
            }

            .booking-page .glass-select--perpage .glass-select-chevron {
                right: 8px;
                width: 13px;
                height: 13px;
            }

            .booking-page .glass-select.is-open .glass-select-chevron {
                transform: translateY(-50%) rotate(180deg);
                color: #2f7d58;
            }

            .booking-page .glass-select-menu {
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
                transition: opacity .22s var(--bp-ease), transform .22s var(--bp-ease), visibility .22s var(--bp-ease);
            }

            .booking-page .glass-select-menu::-webkit-scrollbar {
                width: 7px;
            }

            .booking-page .glass-select-menu::-webkit-scrollbar-track {
                background-color: rgba(47, 125, 88, .10);
                border-radius: 999px;
            }

            .booking-page .glass-select-menu::-webkit-scrollbar-thumb {
                background-color: #2f7d58;
                border-radius: 999px;
            }

            .booking-page .glass-select.is-open .glass-select-menu {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
                transform: translateY(0) scale(1);
            }

            .booking-page .glass-select-menu.has-search {
                padding-top: 0;
                max-height: 280px;
            }

            .booking-page .glass-select-search-wrap {
                position: sticky;
                top: 0;
                z-index: 3;
                background-color: #ffffff;
                padding: 7px 2px 6px;
                margin-bottom: 4px;
                border-bottom: 1px solid #e7eee9;
            }

            .booking-page .glass-select-search-box {
                position: relative;
                display: flex;
                align-items: center;
            }

            .booking-page .glass-select-search-icon {
                position: absolute;
                left: 10px;
                width: 14px;
                height: 14px;
                color: #68736c;
                pointer-events: none;
            }

            .booking-page input.glass-select-search-input {
                width: 100%;
                height: 34px;
                padding: 0 10px 0 30px;
                border-radius: 8px;
                border: 1px solid #d6e0da;
                background-color: #f7faf8;
                font-size: 12px;
                color: var(--bp-ink);
                outline: none;
                box-sizing: border-box;
            }

            .booking-page input.glass-select-search-input:focus {
                background-color: #ffffff;
                border-color: #2f7d58;
            }

            .booking-page .glass-select-empty {
                padding: 12px 10px;
                text-align: center;
                font-size: 12px;
                font-weight: 600;
                color: var(--bp-subtle);
            }

            .booking-page .glass-select-option {
                width: 100%;
                padding: 8px 10px;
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
                gap: 8px;
                cursor: pointer;
                transition: background-color .18s var(--bp-ease), color .18s var(--bp-ease);
            }

            .booking-page .glass-select-option span {
                min-width: 0;
                overflow-wrap: anywhere;
            }

            .booking-page .glass-select-option:hover,
            .booking-page .glass-select-option:focus-visible {
                background-color: #eaf4ef;
                color: #2f7d58;
                outline: none;
            }

            .booking-page .glass-select-option.is-selected {
                background-color: rgba(47, 125, 88, .14);
                color: #2f7d58;
                font-weight: 700;
            }

            .booking-page .glass-select-option svg {
                width: 14px;
                height: 14px;
                flex-shrink: 0;
                color: #2f7d58;
            }

            .booking-page .bp-reset {
                height: 40px;
                padding: 0 14px;
                border-radius: 12px;
                border: 1px solid rgba(22, 54, 38, .14);
                background: rgba(255, 255, 255, .82);
                color: var(--bp-muted);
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
                cursor: pointer;
                transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
            }

            .booking-page .bp-reset svg {
                width: 14px;
                height: 14px;
            }

            .booking-page .bp-reset:hover {
                background: #ffffff;
                border-color: rgba(31, 122, 73, .32);
                color: var(--bp-green);
                transform: translateY(-1px);
            }

            .booking-page .bp-tabs {
                display: flex;
                align-items: center;
                gap: 8px;
                overflow-x: auto;
                padding: 0 20px;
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
                background: transparent;
                font-size: 13px;
                font-weight: 500;
                color: var(--bp-muted);
                white-space: nowrap;
                cursor: pointer;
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

            .booking-page .bp-table-top-controls {
                position: relative;
                z-index: 12;
                display: flex;
                align-items: center;
                justify-content: flex-start;
                padding: 12px 18px;
                background: rgba(255, 255, 255, .25);
                border-bottom: 1px solid var(--bp-line);
            }

            .booking-page .bp-table-top-controls .bp-per-page {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                font-size: 12.5px;
                font-weight: 600;
                color: var(--bp-muted);
            }

            /* ==========================================================================
       5. TABLE, BADGES, NOTES & BUTTONS
       ========================================================================== */
            .booking-page .bp-table-wrap {
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .booking-page table,
            .booking-page table.dataTable {
                width: 100% !important;
                border-collapse: collapse !important;
                table-layout: fixed !important;
                min-width: 1060px;
                font-size: 13px;
            }

            .booking-page thead th,
            .booking-page table.dataTable thead th {
                padding: 13px 18px !important;
                background: rgba(255, 255, 255, .44) !important;
                border-bottom: 1px solid var(--bp-line) !important;
                font-size: 10.5px !important;
                font-weight: 800 !important;
                letter-spacing: .07em;
                text-transform: uppercase;
                color: var(--bp-muted) !important;
                text-align: left !important;
                white-space: nowrap !important;
                vertical-align: middle !important;
                box-sizing: border-box !important;
            }

            .booking-page tbody td,
            .booking-page table.dataTable tbody td {
                padding: 16px 18px !important;
                border-bottom: 1px solid rgba(22, 54, 38, .06) !important;
                vertical-align: middle !important;
                font-size: 12.5px;
                line-height: 1.5;
                color: var(--bp-ink);
                text-align: left !important;
                box-sizing: border-box !important;
                transition: background .18s ease;
            }

            .booking-page thead th:nth-child(1),
            .booking-page tbody td:nth-child(1) {
                width: 14% !important;
            }

            .booking-page thead th:nth-child(2),
            .booking-page tbody td:nth-child(2) {
                width: 20% !important;
            }

            .booking-page thead th:nth-child(3),
            .booking-page tbody td:nth-child(3) {
                width: 20% !important;
            }

            .booking-page thead th:nth-child(4),
            .booking-page tbody td:nth-child(4) {
                width: 12% !important;
                white-space: nowrap !important;
            }

            .booking-page thead th:nth-child(5),
            .booking-page tbody td:nth-child(5) {
                width: 16% !important;
            }

            .booking-page thead th:nth-child(6),
            .booking-page tbody td:nth-child(6) {
                width: 18% !important;
                white-space: nowrap !important;
                padding-left: 14px !important;
                padding-right: 18px !important;
            }

            .booking-page tbody td:nth-child(4) .bp-status {
                margin: 0;
            }

            .booking-page tbody td.bp-empty-cell {
                width: 100% !important;
                white-space: normal !important;
                text-align: center !important;
            }

            .booking-page .bp-action-row {
                display: flex;
                width: 100%;
                align-items: center;
                justify-content: flex-start !important;
                gap: 7px;
                white-space: nowrap;
            }

            .booking-page .bp-action-row>.bp-btn {
                flex: 0 0 auto;
            }

            .booking-page tbody tr:hover td {
                background: rgba(255, 255, 255, .52);
            }

            .booking-page tbody tr.is-deep-linked td {
                background: rgba(31, 122, 73, .12) !important;
            }

            .booking-page tbody tr:last-child td {
                border-bottom: 0 !important;
            }

            .booking-page .bp-code,
            .sipadu-booking-panel .bp-code {
                font-size: 11px;
                font-weight: 800;
                color: #1f7a49;
                letter-spacing: .02em;
                display: block;
            }

            .booking-page .bp-primary {
                font-weight: 700;
                color: var(--bp-ink);
                display: block;
                max-width: 240px;
                white-space: normal;
                line-height: 1.45;
            }

            .booking-page .bp-sub {
                display: block;
                color: var(--bp-subtle);
                font-size: 11px;
                font-weight: 500;
                margin-top: 2px;
                line-height: 1.4;
            }

            .bp-note-stack {
                display: flex;
                flex-direction: column;
                gap: 6px;
                min-width: 150px;
                max-width: 250px;
            }

            .bp-note-box {
                padding: 7px 10px;
                border-radius: 10px;
                font-size: 11.5px;
                line-height: 1.4;
            }

            .bp-note-box strong {
                display: block;
                font-size: 10.5px;
                font-weight: 800;
                margin-bottom: 1px;
            }

            .bp-note-box p {
                margin: 0;
                white-space: pre-line;
                overflow-wrap: anywhere;
            }

            .bp-note-box.is-approved {
                background: #f0fdf4;
                border: 1px solid #bbf7d0;
                border-left: 3.5px solid #16a34a;
                color: #166534;
            }

            .bp-note-box.is-revision {
                background: #fffbeb;
                border: 1px solid #fde68a;
                border-left: 3.5px solid #d97706;
                color: #92400e;
            }

            .bp-note-box.is-resubmit {
                background: #eef2ff;
                border: 1px solid #c7d2fe;
                border-left: 3.5px solid #4f46e5;
                color: #3730a3;
            }

            .bp-note-box.is-rejected,
            .bp-note-box.is-conflict {
                background: #fef2f2;
                border: 1px solid #fecaca;
                border-left: 3.5px solid #dc2626;
                color: #991b1b;
            }

            .bp-note-box.is-cancelled {
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                border-left: 3.5px solid #64748b;
                color: #334155;
            }

            .bp-note-box.is-general {
                background: #f0f9ff;
                border: 1px solid #bae6fd;
                border-left: 3.5px solid #0284c7;
                color: #075985;
            }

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

            .bp-status>span:not(.bp-status-dot) {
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
                border: 1px solid rgba(217, 119, 6, .24);
            }

            .st-draft {
                background: #fffbeb;
                color: #92400e;
                border: 1px solid rgba(217, 119, 6, .24);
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

            .bp-btn,
            .sipadu-booking-delete-modal .bp-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                border: 1px solid transparent;
                border-radius: 11px;
                padding: 8px 13px;
                font-size: 12px;
                font-weight: 700;
                box-shadow: none !important;
                cursor: pointer;
                text-decoration: none;
                white-space: nowrap;
                flex-shrink: 0;
                transition: transform .18s ease, background .18s ease, color .18s ease;
            }

            .bp-btn svg,
            .sipadu-booking-delete-modal .bp-btn svg {
                width: 14px;
                height: 14px;
                flex-shrink: 0;
            }

            .bp-btn:hover,
            .sipadu-booking-delete-modal .bp-btn:hover {
                transform: translateY(-1px);
            }

            .bp-view {
                background: #dcfce7;
                border-color: rgba(22, 163, 74, .24);
                color: #166534;
            }

            .bp-view:hover {
                background: #bbf7d0;
                border-color: rgba(22, 163, 74, .34);
                color: #14532d;
            }

            .bp-edit {
                background: #fef3c7;
                border-color: rgba(217, 119, 6, .28);
                color: #92400e !important;
            }

            .bp-edit:hover {
                background: #fde68a;
                border-color: rgba(217, 119, 6, .42);
                color: #78350f !important;
            }

            .bp-reject {
                background: #fee2e2;
                border-color: rgba(220, 38, 38, .22);
                color: #991b1b;
            }

            .bp-reject:hover {
                background: #fecaca;
                color: #7f1d1d;
            }

            .sipadu-booking-delete-modal .bp-btn.secondary {
                background: #f3f6f4;
                color: #294735;
                border-color: rgba(22, 54, 38, .14);
            }

            .sipadu-booking-delete-modal .bp-btn.secondary:hover {
                background: #e7eeea;
                color: #163626;
            }

            .sipadu-booking-delete-modal .bp-btn.danger-solid {
                background: #dc2626;
                color: #ffffff;
                border-color: #dc2626;
            }

            .sipadu-booking-delete-modal .bp-btn.danger-solid:hover {
                background: #b91c1c;
                border-color: #b91c1c;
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
                background: rgba(31, 122, 73, .12);
                color: var(--bp-green);
            }

            .booking-page .bp-empty-icon svg {
                width: 20px;
                height: 20px;
            }

            .booking-page .bp-empty strong {
                display: block;
                color: var(--bp-ink);
                font-size: 13.5px;
                font-weight: 700;
            }

            .booking-page .bp-empty-sub {
                margin-top: 5px;
                color: var(--bp-muted);
                font-size: 12.5px;
            }

            /* ==========================================================================
       6. PAGINATION
       ========================================================================== */
            .booking-page .bp-pagination {
                padding: 14px 18px;
                border-top: 1px solid var(--bp-line);
                background: rgba(255, 255, 255, .25);
                display: none;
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
                cursor: pointer;
                transition: background .18s ease, color .18s ease, border-color .18s ease;
                box-sizing: border-box;
                user-select: none;
            }

            .booking-page .bp-page-btn svg {
                width: 14px;
                height: 14px;
            }

            .booking-page .bp-page-btn:hover:not(.is-active):not(.is-disabled):not(:disabled) {
                background: #f2f8f4;
                border-color: rgba(31, 122, 73, .32);
                color: var(--bp-green);
            }

            .booking-page .bp-page-btn.is-active {
                background: #1f7a49;
                border-color: #1f7a49;
                color: #ffffff;
                font-weight: 700;
                cursor: default;
            }

            .booking-page .bp-page-btn.is-disabled,
            .booking-page .bp-page-btn:disabled {
                opacity: .42;
                cursor: not-allowed;
                background: rgba(255, 255, 255, .65);
            }

            .booking-page .bp-page-btn.is-dots {
                cursor: default;
                color: var(--bp-muted);
            }

            /* ==========================================================================
       7. DRAWER PANEL, PDF MODAL & DELETE MODAL
       ========================================================================== */
            .sipadu-booking-overlay {
                position: fixed;
                inset: 0;
                z-index: 99990;
                background: rgba(12, 28, 19, .36);
                backdrop-filter: blur(2px);
                -webkit-backdrop-filter: blur(2px);
                touch-action: none;
                overscroll-behavior: none;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity .32s ease, visibility .32s ease;
            }

            .sipadu-booking-overlay.is-open {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            .sipadu-booking-panel {
                position: fixed;
                top: 12px;
                right: 12px;
                bottom: 12px;
                z-index: 99995;
                width: min(560px, calc(100vw - 24px));
                background: linear-gradient(165deg, rgba(255, 255, 255, .94) 0%, rgba(247, 252, 249, .88) 100%);
                backdrop-filter: blur(22px) saturate(155%);
                -webkit-backdrop-filter: blur(22px) saturate(155%);
                border: 1px solid rgba(255, 255, 255, .75);
                border-radius: 20px;
                box-shadow: -14px 0 44px rgba(12, 32, 21, .2);
                display: flex;
                flex-direction: column;
                overflow: hidden;
                overscroll-behavior: contain;
                outline: none;
                transform: translate3d(calc(100% + 28px), 0, 0);
                visibility: hidden;
                opacity: 0;
                pointer-events: none;
                transition: transform .32s cubic-bezier(.22, 1, .36, 1), opacity .22s ease, visibility 0s linear .32s;
                color: #163626;
            }

            .sipadu-booking-panel.is-open {
                transform: translate3d(0, 0, 0);
                visibility: visible;
                opacity: 1;
                pointer-events: auto;
                transition: transform .32s cubic-bezier(.22, 1, .36, 1), opacity .22s ease, visibility 0s linear 0s;
            }

            .sipadu-booking-panel-header {
                position: relative;
                z-index: 20;
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 14px;
                padding: 20px 22px 15px;
                background: linear-gradient(145deg, rgba(255, 255, 255, .86) 0%, rgba(248, 252, 250, .78) 100%);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                border-bottom: 1px solid rgba(22, 54, 38, .08);
                flex-shrink: 0;
                touch-action: none;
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
                background: rgba(255, 255, 255, .86);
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
                background: #ffffff;
                color: #163626;
            }

            .sipadu-booking-panel-body {
                flex: 1;
                min-height: 0;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                padding: 0;
                background: transparent;
            }

            .bp-drawer-scroll {
                position: relative;
                z-index: 1;
                flex: 1;
                min-height: 0;
                overflow-y: auto;
                overflow-x: hidden;
                overscroll-behavior: contain;
                -webkit-overflow-scrolling: touch;
                padding: 18px 22px 22px;
                background: transparent;
            }

            .bp-drawer-footer {
                position: relative;
                z-index: 25;
                flex-shrink: 0;
                padding: 15px 22px 18px;
                background: linear-gradient(145deg, rgba(255, 255, 255, .88) 0%, rgba(247, 252, 249, .80) 100%);
                backdrop-filter: blur(20px) saturate(155%);
                -webkit-backdrop-filter: blur(20px) saturate(155%);
                border-top: 1px solid rgba(22, 54, 38, .08);
            }

            .bp-drawer-footer .bp-btn {
                width: 100%;
                min-height: 42px;
                border-radius: 12px;
                font-size: 12.5px;
                font-weight: 700;
            }

            .bp-drawer-summary {
                padding: 20px;
                border: 1.5px solid #2b8a57;
                border-radius: 18px;
                background: rgba(255, 255, 255, .78);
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

            .bp-request-detail-list {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px 12px;
                margin-top: 14px;
            }

            .bp-request-detail-row {
                min-width: 0;
                padding: 11px 13px;
                border: 1px solid rgba(22, 54, 38, .08);
                border-radius: 12px;
                background: rgba(255, 255, 255, .86);
            }

            .bp-request-detail-row.is-full {
                grid-column: 1 / -1;
            }

            .bp-request-detail-row small {
                display: block;
                margin-bottom: 3px;
                color: #64786c;
                font-size: 10.5px;
                font-weight: 700;
            }

            .bp-request-detail-row strong,
            .bp-request-detail-row p {
                display: block;
                margin: 0;
                color: #163626;
                font-size: 12px;
                font-weight: 700;
                line-height: 1.5;
                overflow-wrap: anywhere;
                white-space: pre-wrap;
            }

            .bp-request-detail-row strong.bp-detail-email-single {
                font-size: 10.75px;
                letter-spacing: -0.01em;
                line-height: 1.45;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                overflow-wrap: normal;
                word-break: normal;
            }

            .bp-request-documents {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                margin-top: 12px;
            }

            .bp-request-document {
                display: flex;
                flex-direction: column;
                gap: 6px;
                min-width: 0;
                padding: 12px 14px;
                border: 1px solid rgba(22, 54, 38, .08);
                border-radius: 12px;
                background: rgba(255, 255, 255, .86);
            }

            .bp-request-document small {
                color: #64786c;
                font-size: 11px;
                font-weight: 700;
            }

            .bp-request-document button {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                width: max-content;
                border: 0;
                background: transparent;
                color: #237c4d;
                padding: 0;
                font-size: 12px;
                font-weight: 700;
                cursor: pointer;
            }

            .bp-request-document button:hover {
                color: #165934;
                text-decoration: underline;
            }

            .bp-request-document button svg {
                width: 14px;
                height: 14px;
            }

            .bp-document-empty {
                color: #64786c;
                font-size: 12px;
                font-weight: 500;
            }

            .bp-drawer-admin-notes {
                margin-top: 14px;
                padding: 14px;
                border: 1px solid rgba(22, 54, 38, .08);
                border-radius: 14px;
                background: rgba(255, 255, 255, .86);
            }

            .bp-drawer-admin-notes-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 10px;
            }

            .bp-drawer-admin-notes-head strong {
                color: #163626;
                font-size: 12px;
                font-weight: 800;
            }

            .bp-drawer-admin-notes-head span {
                font-size: 11px;
                font-weight: 700;
                color: #4c6456;
                background: #f1f6f3;
                border: 1px solid rgba(22, 54, 38, .1);
                padding: 2px 9px;
                border-radius: 999px;
            }

            .bp-admin-note-history-list {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .bp-admin-note-history-item {
                padding: 10px 12px;
                border-radius: 11px;
                border: 1px solid rgba(22, 54, 38, .1);
                border-left-width: 3.5px;
                background: #ffffff;
            }

            .bp-admin-note-history-item.is-approved {
                border-color: #bbf7d0;
                border-left-color: #16a34a;
                background: #f0fdf4;
            }

            .bp-admin-note-history-item.is-revision {
                border-color: #fde68a;
                border-left-color: #d97706;
                background: #fffbeb;
            }

            .bp-admin-note-history-item.is-resubmit {
                border-color: #c7d2fe;
                border-left-color: #4f46e5;
                background: #eef2ff;
            }

            .bp-admin-note-history-item.is-rejected,
            .bp-admin-note-history-item.is-conflict {
                border-color: #fecaca;
                border-left-color: #dc2626;
                background: #fef2f2;
            }

            .bp-admin-note-history-item.is-cancelled {
                border-color: #cbd5e1;
                border-left-color: #64748b;
                background: #f8fafc;
            }

            .bp-admin-note-history-item.is-general {
                border-color: #bae6fd;
                border-left-color: #0284c7;
                background: #f0f9ff;
            }

            .bp-admin-note-history-meta {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                flex-wrap: wrap;
                margin-bottom: 4px;
            }

            .bp-admin-note-history-meta strong {
                font-size: 11px;
                font-weight: 800;
                color: #163626;
            }

            .bp-admin-note-history-item.is-approved .bp-admin-note-history-meta strong {
                color: #166534;
            }

            .bp-admin-note-history-item.is-revision .bp-admin-note-history-meta strong {
                color: #92400e;
            }

            .bp-admin-note-history-item.is-resubmit .bp-admin-note-history-meta strong {
                color: #3730a3;
            }

            .bp-admin-note-history-item.is-rejected .bp-admin-note-history-meta strong,
            .bp-admin-note-history-item.is-conflict .bp-admin-note-history-meta strong {
                color: #991b1b;
            }

            .bp-admin-note-history-item.is-cancelled .bp-admin-note-history-meta strong {
                color: #334155;
            }

            .bp-admin-note-history-item.is-general .bp-admin-note-history-meta strong {
                color: #075985;
            }

            .bp-admin-note-history-meta time {
                font-size: 10.5px;
                font-weight: 600;
                color: #64786c;
            }

            .bp-admin-note-history-item p {
                margin: 0;
                font-size: 12px;
                line-height: 1.5;
                color: #163626;
                white-space: pre-line;
                overflow-wrap: anywhere;
            }

            .bp-drawer-history {
                margin-top: 18px;
                padding-top: 14px;
                border-top: 1px solid rgba(22, 54, 38, .08);
            }

            .bp-drawer-history>strong {
                display: block;
                margin-bottom: 16px;
                color: #163626;
                font-size: 12.5px;
            }

            .bp-history-steps {
                position: relative;
                isolation: isolate;
                display: flex;
                align-items: flex-start;
                gap: 0;
                overflow-x: auto;
                padding: 4px 2px 6px;
                scrollbar-width: thin;
            }

            .bp-history-step {
                position: relative;
                z-index: 1;
                flex: 1 0 124px;
                min-width: 124px;
                text-align: center;
                padding: 0 8px;
                box-sizing: border-box;
            }

            .bp-history-step:not(:last-child)::after {
                content: "";
                position: absolute;
                z-index: 0;
                height: 0;
                border-top: 2px dotted rgba(35, 124, 77, .42);
                top: 13px;
                left: calc(50% + 16px);
                width: calc(100% - 32px);
                pointer-events: none;
            }

            .bp-history-step.is-ongoing:not(:last-child)::after {
                border-top-color: rgba(217, 119, 6, .45);
            }

            .bp-history-step-circle {
                position: relative;
                z-index: 2;
                margin: 0 auto 8px;
                width: 28px;
                height: 28px;
                border-radius: 50%;
                display: grid;
                place-items: center;
                background: #dcfce7;
                border: 1.5px solid rgba(35, 124, 77, .35);
                color: #1f7a49;
                font-size: 11px;
                font-weight: 800;
            }

            .bp-history-step.is-ongoing .bp-history-step-circle {
                background: #fef3c7;
                border-color: #f59e0b;
                color: #b45309;
            }

            .bp-history-step.is-ongoing .bp-history-step-content span {
                color: #92400e;
            }

            .bp-history-step.is-resubmit .bp-history-step-circle {
                background: #e0e7ff;
                border-color: #818cf8;
                color: #3730a3;
            }

            .bp-history-step.is-resubmit .bp-history-step-content span {
                color: #3730a3;
            }

            .bp-history-step.is-final .bp-history-step-circle {
                background: #237c4d;
                border-color: #237c4d;
                color: #ffffff;
            }

            .bp-history-step.is-rejected .bp-history-step-circle {
                background: #fee2e2;
                border-color: #fca5a5;
                color: #b91c1c;
            }

            .bp-history-step-content {
                position: relative;
                z-index: 2;
                min-width: 0;
            }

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
                margin-top: 3px;
                color: #64786c;
                font-size: 10px;
                line-height: 1.35;
            }

            .bp-history-step-content p {
                margin: 5px 0 0;
                color: #4c6456;
                font-size: 10.5px;
                line-height: 1.45;
                text-align: center;
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .sipadu-pdf-backdrop,
            .sipadu-booking-delete-backdrop {
                position: fixed;
                inset: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(12, 28, 19, .36);
                backdrop-filter: blur(2px);
                -webkit-backdrop-filter: blur(2px);
                touch-action: none;
                overscroll-behavior: none;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity .28s ease, visibility .28s ease;
            }

            .sipadu-pdf-backdrop {
                z-index: 99997;
                padding: 24px;
            }

            .sipadu-booking-delete-backdrop {
                z-index: 99999;
                padding: 20px;
            }

            .sipadu-pdf-backdrop.is-open,
            .sipadu-booking-delete-backdrop.is-open {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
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
                transform: translateY(8px) scale(0.98);
                opacity: 0;
                transition: transform .28s cubic-bezier(.22, 1, .36, 1), opacity .24s ease;
            }

            .sipadu-pdf-backdrop.is-open .sipadu-pdf-window {
                transform: translateY(0) scale(1);
                opacity: 1;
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

            .sipadu-booking-delete-modal {
                width: min(440px, 100%);
                background: #ffffff;
                border-radius: 18px;
                padding: 26px 24px 22px;
                box-shadow: 0 20px 54px rgba(22, 54, 38, .18);
                border: 1px solid #e2ebe5;
                text-align: center;
                color: #163626;
                transform: translateY(8px) scale(.97);
                opacity: 0;
                transition: transform .28s cubic-bezier(.22, 1, .36, 1), opacity .24s ease;
            }

            .sipadu-booking-delete-backdrop.is-open .sipadu-booking-delete-modal {
                transform: translateY(0) scale(1);
                opacity: 1;
            }

            .sipadu-booking-delete-icon {
                width: 52px;
                height: 52px;
                margin: 0 auto 14px;
                border-radius: 16px;
                background: #fee2e2;
                color: #dc2626;
                display: grid;
                place-items: center;
            }

            .sipadu-booking-delete-icon svg {
                width: 24px;
                height: 24px;
            }

            .sipadu-booking-delete-modal h3 {
                margin: 0 0 8px;
                font-size: 17px;
                font-weight: 800;
                color: #163626;
                letter-spacing: -.02em;
            }

            .sipadu-booking-delete-modal p {
                margin: 0;
                font-size: 13px;
                color: #4c6456;
                line-height: 1.55;
            }

            .sipadu-booking-delete-target {
                margin: 14px 0 0;
                padding: 11px 14px;
                border-radius: 12px;
                background: #fdf6f6;
                border: 1px solid rgba(220, 38, 38, .15);
                text-align: left;
            }

            .sipadu-booking-delete-target strong {
                display: block;
                font-size: 13px;
                font-weight: 700;
                color: #163626;
            }

            .sipadu-booking-delete-target span {
                display: block;
                margin-top: 2px;
                font-size: 12px;
                color: #64786c;
                word-break: break-word;
            }

            .sipadu-booking-delete-actions {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                margin-top: 20px;
            }

            .sipadu-booking-delete-actions .bp-btn {
                width: 100%;
                min-height: 40px;
                border-radius: 11px;
            }

            /* ==========================================================================
       8. RESPONSIVE MEDIA QUERIES
       ========================================================================== */
            @media (max-width: 900px) {
                .booking-page .bp-draft-list {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    max-height: 540px;
                }
            }

            @media (max-width: 768px) {
                .booking-page .bp-heading {
                    flex-direction: column;
                    align-items: flex-start;
                }

                .booking-page .bp-primary-cta {
                    width: 100%;
                }

                .booking-page .bp-search,
                .booking-page .glass-select--filter,
                .booking-page input[type="date"].bp-filter {
                    flex: 1 1 100%;
                    min-width: 0;
                    width: 100%;
                }

                .booking-page .bp-reset {
                    width: 100%;
                }
            }

            @media (max-width: 640px) {
                .bp-history-step {
                    flex-basis: 114px;
                    min-width: 114px;
                }
            }

            @media (max-width: 600px) {
                .booking-page .bp-draft-list {
                    grid-template-columns: minmax(0, 1fr);
                    max-height: 720px;
                }

                .sipadu-booking-panel {
                    top: 10px;
                    right: 10px;
                    bottom: 10px;
                    left: 10px;
                    width: auto;
                    max-width: calc(100vw - 20px);
                    border-radius: 18px;
                }

                .sipadu-booking-panel-header {
                    padding: 15px 17px;
                }

                .bp-drawer-scroll {
                    padding: 16px 16px 18px;
                }

                .bp-drawer-footer {
                    padding: 13px 16px 16px;
                }

                .sipadu-pdf-backdrop {
                    padding: 8px;
                }

                .sipadu-pdf-window {
                    height: 96vh;
                    border-radius: 12px;
                }

                .bp-request-documents,
                .bp-request-detail-list {
                    grid-template-columns: 1fr;
                }

                .bp-request-detail-row.is-full {
                    grid-column: auto;
                }
            }

            @media (max-width: 560px) {
                .booking-page .bp-pagination {
                    align-items: flex-start;
                }
            }

            @media (max-width: 520px) {
                .booking-page .bp-toolbar {
                    padding: 12px;
                }

                .booking-page .bp-draft-toggle {
                    padding: 13px 14px;
                }

                .booking-page .bp-draft-collapse {
                    padding: 4px 14px 14px;
                }
            }
        </style>

        <div class="booking-page"
            id="borrowerBookingsRoot"
            data-user-id="{{ $user->id }}"
            data-create-url="{{ $bookingCreateUrl }}"
            data-draft-sync-url="{{ $draftSyncUrl }}"
            data-csrf-token="{{ csrf_token() }}"
            data-delete-draft-template="{{ $deleteDraftUrlTemplate }}"
            data-server-drafts='@json($serverDraftsList)'
            data-auditoriums='@json($auditoriumMap)'>

            <div class="bp-heading">
                <div>
                    <h1>Peminjaman Saya</h1>
                    <p>Riwayat pengajuan, pantau jadwal pemakaian, dan cek catatan verifikasi admin untuk setiap permohonan.</p>
                </div>

                <a href="{{ $bookingCreateUrl }}"
                    class="bp-primary-cta"
                    onclick="return handleBorrowerBookingCreate(event, this.href)">
                    <i data-lucide="plus"></i>
                    <span>Ajukan Peminjaman</span>
                </a>
            </div>

            <section class="bp-draft-box {{ count($serverDraftsList) > 0 ? 'has-drafts' : '' }}" id="borrowerDraftBox" aria-label="Kotak Draft Pengajuan">
                <button type="button" class="bp-draft-toggle" id="borrowerDraftToggle" aria-expanded="false" aria-controls="borrowerDraftCollapse">
                    <div class="bp-draft-title-group">
                        <div class="bp-draft-badge-icon">
                            <i data-lucide="file-edit"></i>
                        </div>
                        <div>
                            <h2>Kotak Draft Pengajuan (<span id="draftBoxCount">{{ count($serverDraftsList) }}</span>)</h2>
                            <p>Klik untuk melihat atau melanjutkan pengajuan yang tersimpan otomatis.</p>
                        </div>
                    </div>

                    <span class="bp-draft-chevron-pill">
                        <span id="draftToggleLabel">Lihat Draft</span>
                        <i data-lucide="chevron-down"></i>
                    </span>
                </button>

                <div class="bp-draft-collapse" id="borrowerDraftCollapse">
                    <div class="bp-draft-list" id="borrowerDraftList"></div>
                </div>
            </section>

            @if(session('success'))
            <div class="bp-alert is-success">{{ session('success') }}</div>
            @endif

            @if(session('warning'))
            <div class="bp-alert is-warning">{{ session('warning') }}</div>
            @endif

            <div class="bp-card">
                <div class="bp-toolbar">
                    <div class="bp-search">
                        <span class="bp-search-icon"><i data-lucide="search"></i></span>
                        <input type="text"
                            id="borrowerSearchInput"
                            value="{{ $initialSearchQuery }}"
                            placeholder="Cari kode, kegiatan, atau auditorium..."
                            autocomplete="off">
                        <button type="button"
                            class="bp-search-clear {{ $initialSearchQuery !== '' ? 'show' : '' }}"
                            id="clearBorrowerSearch"
                            aria-label="Hapus pencarian">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 6 6 18" />
                                <path d="m6 6 12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="glass-select glass-select--filter" data-glass-select="auditoriumFilter">
                        <input type="hidden" id="borrowerAuditoriumFilter" value="" data-glass-input>
                        <button type="button"
                            class="glass-select-trigger is-placeholder"
                            id="borrowerAuditoriumTrigger"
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
                                    <input type="text" class="glass-select-search-input" data-glass-search placeholder="Cari..." aria-label="Cari" autocomplete="off">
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

                            @foreach($auditoriums as $auditorium)
                            <button type="button"
                                class="glass-select-option"
                                role="option"
                                aria-selected="false"
                                data-value="{{ $auditorium->id }}"
                                data-name="{{ $auditorium->name }}"
                                data-search-text="{{ strtolower($auditorium->name) }}">
                                <span>{{ $auditorium->name }}</span>
                            </button>
                            @endforeach

                            @if($auditoriums->count() > 5)
                            <div class="glass-select-empty" data-glass-empty style="display:none;">Auditorium tidak ditemukan.</div>
                            @endif
                        </div>
                    </div>

                    <input class="bp-filter" type="date" id="borrowerDateFilter" aria-label="Filter tanggal">

                    <button type="button" class="bp-reset" id="resetBorrowerFilter" title="Reset filter pencarian">
                        <i data-lucide="rotate-ccw"></i>
                        <span>Reset</span>
                    </button>
                </div>

                <div class="bp-tabs" id="borrowerStatusTabs">
                    <button type="button" class="bp-tab active" data-status-tab="" onclick="setBorrowerStatusTab('')">
                        Semua <span>{{ $stats['total'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-status-tab="Draft" onclick="setBorrowerStatusTab('Draft')">
                        Draft <span id="tabDraftCount">{{ count($serverDraftsList) }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-status-tab="Pending" onclick="setBorrowerStatusTab('Pending')">
                        Pending <span>{{ $stats['pending'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-status-tab="Disetujui" onclick="setBorrowerStatusTab('Disetujui')">
                        Disetujui <span>{{ $stats['approved'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-status-tab="Ditolak" onclick="setBorrowerStatusTab('Ditolak')">
                        Ditolak <span>{{ $stats['rejected'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-status-tab="Perlu Revisi" onclick="setBorrowerStatusTab('Perlu Revisi')">
                        Perlu Revisi <span>{{ $stats['revision'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-status-tab="Dibatalkan" onclick="setBorrowerStatusTab('Dibatalkan')">
                        Dibatalkan <span>{{ $stats['cancelled'] }}</span>
                    </button>
                </div>

                <div class="bp-table-top-controls" id="borrowerTableTopControls">
                    <div class="bp-per-page">
                        <label id="labelBorrowerPerPage">Tampilkan</label>

                        <div class="glass-select glass-select--perpage" data-glass-select="perPage">
                            <input type="hidden" id="borrowerPerPageSelect" value="10" data-glass-input>
                            <button type="button"
                                class="glass-select-trigger"
                                id="borrowerPerPageTrigger"
                                data-glass-trigger
                                data-placeholder="10"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                aria-labelledby="labelBorrowerPerPage">
                                <span class="glass-select-value" data-glass-label>10</span>
                                <i data-lucide="chevron-down" class="glass-select-chevron"></i>
                            </button>
                            <div class="glass-select-menu" role="listbox" data-glass-menu>
                                @foreach([5, 10, 15, 25, 50, 100] as $perPageOpt)
                                <button type="button"
                                    class="glass-select-option {{ $perPageOpt === 10 ? 'is-selected' : '' }}"
                                    role="option"
                                    aria-selected="{{ $perPageOpt === 10 ? 'true' : 'false' }}"
                                    data-value="{{ $perPageOpt }}"
                                    data-name="{{ $perPageOpt }}">
                                    <span>{{ $perPageOpt }}</span>
                                    @if($perPageOpt === 10)
                                    <i data-lucide="check" class="glass-check-svg"></i>
                                    @endif
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <span>data</span>
                    </div>
                </div>

                <div class="bp-table-wrap">
                    <table id="borrowerDataTable">
                        <colgroup>
                            <col style="width: 14%;">
                            <col style="width: 20%;">
                            <col style="width: 20%;">
                            <col style="width: 12%;">
                            <col style="width: 16%;">
                            <col style="width: 18%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Pengajuan</th>
                                <th>Kegiatan &amp; Organisasi</th>
                                <th>Auditorium &amp; Jadwal</th>
                                <th>Status</th>
                                <th>Catatan Admin</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="borrowerTableBody">
                            @foreach($allUserBookings as $b)
                            @php
                            $statusClass = $statusClasses[$b->status] ?? 'st-cancelled';
                            $bookingCode = $formatBookingCode($b);
                            $currentTableFeedback = $resolveTableCurrentFeedback($b);
                            $dateIso = $b->booking_date ? \Carbon\Carbon::parse($b->booking_date)->format('Y-m-d') : '';
                            $dateDisplay = $b->booking_date ? \Carbon\Carbon::parse($b->booking_date)->translatedFormat('d M Y') : '-';
                            $timeDisplay = substr((string) $b->start_time, 0, 5) . '–' . substr((string) $b->end_time, 0, 5);
                            $searchBlob = strtolower(implode(' ', [
                            $bookingCode,
                            $b->event_name,
                            $b->organization,
                            $b->auditorium->name ?? '',
                            $dateDisplay,
                            $b->status,
                            ]));
                            @endphp

                            <tr class="borrower-booking-row"
                                data-booking-id="{{ $b->id }}"
                                data-booking-code="{{ $bookingCode }}"
                                data-status="{{ $b->status }}"
                                data-auditorium="{{ $b->auditorium_id }}"
                                data-date="{{ $dateIso }}"
                                data-search="{{ $searchBlob }}">
                                <td>
                                    <span class="bp-code">{{ $bookingCode }}</span>
                                    <span class="bp-sub">
                                        {{ $b->created_at ? \Carbon\Carbon::parse($b->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') : '-' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="bp-primary">{{ $b->event_name }}</span>
                                    @if(!empty($b->organization))
                                    <span class="bp-sub">{{ $b->organization }}</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="bp-primary">{{ $b->auditorium->name ?? '-' }}</span>
                                    <span class="bp-sub">{{ $dateDisplay }} · {{ $timeDisplay }}</span>
                                </td>

                                <td>
                                    <span class="bp-status {{ $statusClass }}">
                                        <span class="bp-status-dot"></span>
                                        {{ $b->status }}
                                    </span>
                                </td>

                                <td>
                                    <div class="bp-note-stack">
                                        <div class="bp-note-box {{ $currentTableFeedback['type'] }}">
                                            <strong>{{ $currentTableFeedback['title'] }}</strong>
                                            <p>{{ $currentTableFeedback['text'] }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="bp-action-row">
                                        <button type="button"
                                            class="bp-btn bp-view"
                                            data-open-drawer="{{ $b->id }}"
                                            data-booking-subtitle="{{ $bookingCode }}">
                                            <i data-lucide="eye"></i>
                                            Detail
                                        </button>

                                        @if($b->status === 'Perlu Revisi')
                                        <a href="{{ route("{$bookingRoutePrefix}.booking.edit", $b) }}"
                                            class="bp-btn bp-edit"
                                            title="Perbaiki data pengajuan yang diminta revisi">
                                            <i data-lucide="pencil"></i>
                                            Edit
                                        </a>
                                        @endif

                                        @if($b->status === 'Pending')
                                        <button type="button"
                                            class="bp-btn bp-reject js-open-cancel-booking"
                                            data-cancel-url="{{ route("{$bookingRoutePrefix}.booking.cancel", $b) }}"
                                            data-booking-title="{{ $b->event_name }}"
                                            data-booking-meta="{{ $bookingCode }} · {{ $b->auditorium->name ?? '-' }} ({{ $dateDisplay }})">
                                            <i data-lucide="x"></i>
                                            Batalkan
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach

                            <tr id="borrowerFilterEmptyRow" style="display: none;">
                                <td colspan="6" class="bp-empty-cell">
                                    <div class="bp-empty">
                                        <div class="bp-empty-icon"><i data-lucide="inbox"></i></div>
                                        <strong id="borrowerEmptyTitle">Belum ada data peminjaman</strong>
                                        <div class="bp-empty-sub" id="borrowerEmptySub">Belum ada data peminjaman pada tab ini.</div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="bp-pagination" id="borrowerPagination">
                    <div class="bp-pagination-info" id="borrowerPaginationInfo">Menampilkan 0–0 dari 0 data</div>
                    <nav class="bp-pagination-nav" id="borrowerPaginationNav" aria-label="Navigasi Halaman"></nav>
                </div>
            </div>

            {{-- TEMPLATE PANEL DETAIL --}}
            <div id="bpDrawerTemplates">
                @foreach($allUserBookings as $item)
                @php
                $itemStatusClass = $statusClasses[$item->status] ?? 'st-cancelled';
                $itemCode = $formatBookingCode($item);
                $itemSession = $formatSessionRange($item);
                $itemDateDisplay = $item->booking_date ? \Carbon\Carbon::parse($item->booking_date)->translatedFormat('d M Y') : '-';
                $submittedAtFormatted = $item->created_at
                ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
                : '—';

                $adminNoteHistories = $collectFeedbacks($item);
                $orderedHistories = $item->histories->sortBy([['created_at', 'asc'], ['id', 'asc']])->values();
                $firstHistory = $orderedHistories->first();
                $hasInitialPending = $firstHistory && mb_strtolower(trim((string) ($firstHistory->to_status ?? ''))) === 'pending';

                $pendingTimeFormatted = ($hasInitialPending && $firstHistory->created_at)
                ? \Carbon\Carbon::parse($firstHistory->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
                : $submittedAtFormatted;

                $pendingNoteFormatted = ($hasInitialPending && !empty($firstHistory->note))
                ? $simplifyAutoNote((string) $firstHistory->note, 'Pending')
                : '';

                $adminDecisionHistories = ($hasInitialPending ? $orderedHistories->slice(1) : $orderedHistories)
                ->filter(static function ($hist): bool {
                $statusLower = mb_strtolower(trim((string) ($hist->to_status ?? '')));
                $noteLower = mb_strtolower(trim((string) ($hist->note ?? '')));
                return !($statusLower === 'pending' && !str_contains($noteLower, 'revisi pengajuan dikirim peminjam'));
                })
                ->values();

                $isCurrentOngoing = in_array($item->status, ['Pending', 'Perlu Revisi'], true);
                $isPendingOngoing = $item->status === 'Pending' && $adminDecisionHistories->isEmpty();

                $proposalPreviewUrl = null;
                if (!empty($item->proposal_path)) {
                if (\Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.proposal")) {
                $proposalPreviewUrl = route("{$bookingRoutePrefix}.booking.proposal", $item);
                } elseif (\Illuminate\Support\Facades\Route::has('borrower.booking.proposal')) {
                $proposalPreviewUrl = route('borrower.booking.proposal', $item);
                } else {
                $proposalPreviewUrl = \Illuminate\Support\Facades\Storage::url($item->proposal_path);
                }
                }
                @endphp

                <template id="booking-drawer-{{ $item->id }}">
                    <div class="bp-drawer-scroll">
                        <div class="bp-drawer-summary">
                            <div class="bp-drawer-summary-top">
                                <span class="bp-code">{{ $itemCode }}</span>
                                <span class="bp-status {{ $itemStatusClass }}">
                                    <span class="bp-status-dot"></span>
                                    {{ $item->status }}
                                </span>
                            </div>

                            <h3>{{ $item->event_name }}</h3>
                            <p class="bp-drawer-date">{{ $itemDateDisplay }} / {{ $itemSession }}</p>

                            <div class="bp-request-detail-list">
                                <div class="bp-request-detail-row">
                                    <small>Nama Peminjam</small>
                                    <strong>{{ $user->name ?? '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>{{ $applicantFacultyProdiLabel }}</small>
                                    <strong>{{ $applicantFacultyProdi }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Email</small>
                                    <strong class="bp-detail-email-single" title="{{ $user->email ?? '—' }}">{{ $user->email ?? '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Nomor Telepon</small>
                                    <strong>{{ $applicantPhone }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Organisasi</small>
                                    <strong>{{ $item->organization ?: '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Auditorium</small>
                                    <strong>{{ $item->auditorium->name ?? '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Nama Kegiatan</small>
                                    <strong>{{ $item->event_name ?: '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Tanggal Kegiatan</small>
                                    <strong>{{ $item->booking_date ? \Carbon\Carbon::parse($item->booking_date)->translatedFormat('d F Y') : '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row is-full">
                                    <small>Deskripsi Kegiatan</small>
                                    <p>{{ $item->event_description ?: 'Tidak ada deskripsi kegiatan.' }}</p>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Sesi Peminjaman</small>
                                    <strong>{{ $itemSession }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Nomor Surat</small>
                                    <strong>{{ $item->surat_number ?: '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Tanggal Pengajuan</small>
                                    <strong>{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') : '—' }}</strong>
                                </div>
                                <div class="bp-request-detail-row">
                                    <small>Tanggal Surat</small>
                                    <strong>{{ $item->surat_date ? \Carbon\Carbon::parse($item->surat_date)->translatedFormat('d F Y') : '—' }}</strong>
                                </div>
                            </div>

                            <div class="bp-request-documents">
                                <div class="bp-request-document">
                                    <small>Surat Permohonan</small>
                                    @if($item->surat_path)
                                    <button type="button" data-preview-pdf="{{ route("{$bookingRoutePrefix}.booking.letter", $item) }}" data-pdf-title="Pratinjau Surat Permohonan">
                                        <i data-lucide="file-text"></i> Pratinjau surat
                                    </button>
                                    @else
                                    <span class="bp-document-empty">Belum dilampirkan</span>
                                    @endif
                                </div>
                                <div class="bp-request-document">
                                    <small>Proposal Kegiatan</small>
                                    @if($proposalPreviewUrl)
                                    <button type="button" data-preview-pdf="{{ $proposalPreviewUrl }}" data-pdf-title="Pratinjau Proposal Kegiatan">
                                        <i data-lucide="file-text"></i> Pratinjau proposal
                                    </button>
                                    @else
                                    <span class="bp-document-empty">Belum dilampirkan</span>
                                    @endif
                                </div>
                            </div>

                            @if(count($adminNoteHistories) > 0)
                            <div class="bp-drawer-admin-notes">
                                <div class="bp-drawer-admin-notes-head">
                                    <strong>Riwayat Catatan &amp; Aktivitas</strong>
                                    <span>{{ count($adminNoteHistories) }} catatan</span>
                                </div>
                                <div class="bp-admin-note-history-list">
                                    @foreach($adminNoteHistories as $noteEntry)
                                    <div class="bp-admin-note-history-item {{ $noteEntry['type'] }}">
                                        <div class="bp-admin-note-history-meta">
                                            <strong>{{ $noteEntry['title'] }}</strong>
                                            @if(!empty($noteEntry['time']))
                                            <time>{{ $noteEntry['time'] }}</time>
                                            @endif
                                        </div>
                                        <p>{{ $noteEntry['text'] }}</p>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>

                        <div class="bp-drawer-history">
                            <strong>Riwayat Keputusan</strong>
                            <div class="bp-history-steps">
                                <div class="bp-history-step is-completed">
                                    <div class="bp-history-step-circle">1</div>
                                    <div class="bp-history-step-content">
                                        <span>Pengajuan Terkirim</span>
                                        <small>{{ $submittedAtFormatted }}</small>
                                        <p>[Pengajuan dikirim]</p>
                                    </div>
                                </div>

                                <div class="bp-history-step {{ $isPendingOngoing ? 'is-ongoing' : 'is-completed' }}">
                                    <div class="bp-history-step-circle">2</div>
                                    <div class="bp-history-step-content">
                                        <span>Pending</span>
                                        <small>{{ $pendingTimeFormatted }}</small>
                                        <p>{{ $pendingNoteFormatted !== '' ? $pendingNoteFormatted : $defaultStatusNote('Pending') }}</p>
                                    </div>
                                </div>

                                @foreach($adminDecisionHistories as $history)
                                @php
                                $stepNumber = $loop->iteration + 2;
                                $isLastHistory = $loop->last;
                                $stepStatus = mb_strtolower(trim((string) ($history->to_status ?? '')));
                                $rawHistNote = trim((string) ($history->note ?? ''));
                                $isResubmitStep = str_contains(mb_strtolower($rawHistNote), 'revisi pengajuan dikirim peminjam');

                                $cleanHistoryNote = $isResubmitStep
                                ? '[Revisi pengajuan dikirim peminjam]'
                                : ($rawHistNote !== '' ? $simplifyAutoNote($rawHistNote, $history->to_status ?? null) : '');

                                if ($cleanHistoryNote === '') {
                                $cleanHistoryNote = $defaultStatusNote($history->to_status ?? null);
                                }

                                $stepTitle = $isResubmitStep
                                ? 'Revisi Dikirim'
                                : ($history->to_status ?? 'Status');

                                $stepClass = match (true) {
                                $isResubmitStep && $isLastHistory && $isCurrentOngoing => 'is-resubmit is-ongoing',
                                $isResubmitStep => 'is-resubmit',
                                $isLastHistory && $isCurrentOngoing => 'is-ongoing',
                                in_array($stepStatus, ['ditolak', 'rejected'], true) => 'is-rejected',
                                in_array($stepStatus, ['disetujui', 'approved', 'dibatalkan', 'cancelled', 'canceled'], true) => 'is-final',
                                default => 'is-completed',
                                };
                                @endphp
                                <div class="bp-history-step {{ $stepClass }}">
                                    <div class="bp-history-step-circle">{{ $stepNumber }}</div>
                                    <div class="bp-history-step-content">
                                        <span>{{ $stepTitle }}</span>
                                        <small>{{ $history->created_at ? \Carbon\Carbon::parse($history->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i') : '—' }}</small>
                                        <p>{{ $cleanHistoryNote }}</p>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @if($item->status === 'Perlu Revisi')
                    <footer class="bp-drawer-footer">
                        <a href="{{ route("{$bookingRoutePrefix}.booking.edit", $item) }}" class="bp-btn bp-edit">
                            <i data-lucide="pencil"></i>
                            Edit &amp; Kirim Revisi Pengajuan
                        </a>
                    </footer>
                    @elseif($item->status === 'Pending')
                    <footer class="bp-drawer-footer">
                        <button type="button"
                            class="bp-btn bp-reject js-open-cancel-booking"
                            data-cancel-url="{{ route("{$bookingRoutePrefix}.booking.cancel", $item) }}"
                            data-booking-title="{{ $item->event_name }}"
                            data-booking-meta="{{ $itemCode }} · {{ $item->auditorium->name ?? '-' }} ({{ $itemDateDisplay }})">
                            Batalkan Pengajuan
                        </button>
                    </footer>
                    @endif
                </template>
                @endforeach
            </div>
        </div>

        {{-- PANEL DETAIL DARI SISI KANAN --}}
        <div class="sipadu-booking-overlay" id="bookingOverlay"></div>
        <aside class="sipadu-booking-panel" id="bookingPanel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="bookingDrawerTitle">
            <header class="sipadu-booking-panel-header">
                <div>
                    <h2 id="bookingDrawerTitle">Detail Pengajuan Peminjaman</h2>
                    <p id="bookingDrawerSubtitle">Rincian jadwal, kelengkapan dokumen, dan catatan verifikasi.</p>
                </div>
                <button type="button" class="sipadu-booking-panel-close" id="closeBookingDrawer" aria-label="Tutup">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </header>
            <div class="sipadu-booking-panel-body" id="bookingDrawerBody"></div>
        </aside>

        {{-- PENAMPIL PDF --}}
        <div class="sipadu-pdf-backdrop" id="pdfPreviewModal">
            <div class="sipadu-pdf-window" role="dialog" aria-modal="true" aria-label="Pratinjau Dokumen PDF">
                <header class="sipadu-pdf-header">
                    <strong id="pdfPreviewTitle">Pratinjau Surat Permohonan</strong>
                    <button type="button" id="closePdfPreview" aria-label="Tutup">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </header>
                <iframe id="pdfPreviewFrame" title="Pratinjau dokumen PDF"></iframe>
            </div>
        </div>

        {{-- MODAL KONFIRMASI HAPUS / BATAL --}}
        <div class="sipadu-booking-delete-backdrop" id="deleteBookingModal" role="dialog" aria-modal="true" aria-labelledby="deleteBookingModalTitle">
            <div class="sipadu-booking-delete-modal">
                <div class="sipadu-booking-delete-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18" />
                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                        <line x1="10" x2="10" y1="11" y2="17" />
                        <line x1="14" x2="14" y1="11" y2="17" />
                    </svg>
                </div>
                <h3 id="deleteBookingModalTitle">Hapus Draft Pengajuan?</h3>
                <p id="deleteBookingModalDesc">Tindakan ini bersifat permanen dan data draft tidak dapat dipulihkan setelah dihapus.</p>

                <div class="sipadu-booking-delete-target">
                    <strong id="deleteBookingTargetName">-</strong>
                    <span id="deleteBookingTargetMeta">-</span>
                </div>

                <form method="POST" id="deleteBookingForm" action="">
                    @csrf
                    @method('PATCH')
                    <div class="sipadu-booking-delete-actions">
                        <button type="button" class="bp-btn secondary" id="cancelDeleteBookingBtn">Batal</button>
                        <button type="submit" class="bp-btn danger-solid" id="confirmDeleteBookingBtn">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function createInitialBookingDraft() {
                const rootEl = document.getElementById('borrowerBookingsRoot');
                const userId = rootEl?.dataset.userId || 'guest';
                const draftSyncUrl = rootEl?.dataset.draftSyncUrl || '';
                const csrfToken = rootEl?.dataset.csrfToken || '';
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
                } catch {}

                let maxNum = 0;
                existingList.forEach((d, idx) => {
                    const m = String(d?.draft_code || '').trim().match(/(\d+)$/);
                    const n = m ? parseInt(m[1], 10) : (idx + 1);
                    if (Number.isFinite(n) && n > maxNum) maxNum = n;
                });

                const draftId = `draft_${nowMs}`;
                const draftCode = `DRAFT-${String(maxNum + 1).padStart(4, '0')}`;
                const payload = {
                    id: draftId,
                    draft_id: draftId,
                    draft_code: draftCode,
                    auditorium_id: '',
                    auditorium_name: '',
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
                } catch {}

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

            function handleBorrowerBookingCreate(event, targetUrl) {
                if (event) event.preventDefault();
                const rootEl = document.getElementById('borrowerBookingsRoot');
                const draftId = createInitialBookingDraft();

                try {
                    const nextUrl = new URL(targetUrl || rootEl?.dataset.createUrl, window.location.origin);
                    nextUrl.searchParams.set('draft_id', draftId);
                    window.location.href = nextUrl.toString();
                } catch {
                    window.location.href = targetUrl;
                }
                return false;
            }

            document.addEventListener('DOMContentLoaded', () => {
                const rootEl = document.getElementById('borrowerBookingsRoot');

                const parseJsonData = (raw, fallback) => {
                    try {
                        return JSON.parse(raw || '') ?? fallback;
                    } catch {
                        return fallback;
                    }
                };

                const AUDITORIUM_NAMES = parseJsonData(rootEl?.dataset.auditoriums, {});
                const rawServerDrafts = parseJsonData(rootEl?.dataset.serverDrafts, []);
                let SERVER_DRAFTS = Array.isArray(rawServerDrafts) ? rawServerDrafts : [];

                const CURRENT_USER_ID = rootEl?.dataset.userId || 'guest';
                const BOOKING_CREATE_URL = rootEl?.dataset.createUrl || '/peminjam/pengajuan/baru';
                const DELETE_DRAFT_TEMPLATE = rootEl?.dataset.deleteDraftTemplate || '/peminjam/pengajuan/draft/__DRAFT_KEY__';
                const CSRF_TOKEN = rootEl?.dataset.csrfToken || '';
                const DRAFT_STORAGE_KEY = `sipadu_booking_drafts_user_${CURRENT_USER_ID}`;
                const DRAFT_TTL_MS = 7 * 24 * 60 * 60 * 1000;

                let borrowerStatusTab = '';
                let borrowerPage = 1;
                let borrowerPerPage = 10;
                let pendingDraftDeleteId = null;

                ['bookingOverlay', 'bookingPanel', 'deleteBookingModal', 'pdfPreviewModal'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el && el.parentElement !== document.body) {
                        document.body.appendChild(el);
                    }
                });

                /* ==========================================================================
                   1. CUSTOM GLASS SELECT
                   ========================================================================== */
                const allGlassSelects = Array.from(document.querySelectorAll('.booking-page [data-glass-select]'));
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
                            trigger.classList.toggle('is-placeholder', key === 'auditoriumFilter' ? isPlaceholderState : !matched);
                        }

                        if (!silent) {
                            if (key === 'auditoriumFilter') {
                                borrowerPage = 1;
                                renderBorrowerBookings();
                            } else if (key === 'perPage') {
                                borrowerPerPage = Math.max(1, parseInt(hiddenInput?.value || '10', 10) || 10);
                                borrowerPage = 1;
                                renderBorrowerBookings();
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
                            setValue
                        };
                    }
                });

                document.addEventListener('click', () => closeAllGlassSelects(null));
                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape') closeAllGlassSelects(null);
                });

                /* ==========================================================================
                   2. SCROLL LOCK CONTROLLER (DRAWER & MODAL)
                   ========================================================================== */
                let isBookingScrollLocked = false;
                let lockedWindowX = 0;
                let lockedWindowY = 0;
                let prevHtmlOverflow = '';
                let prevBodyOverflow = '';
                let prevBodyPaddingRight = '';
                let compensatedFixedBars = [];
                let lockedScrollParents = [];

                const getScrollableAncestors = el => {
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
                };

                const getBookingFixedOrStickyBars = () => {
                    const bars = [];
                    document.querySelectorAll('header, nav, .topbar, .navbar, .panel-topbar, .app-topbar, [data-topbar]').forEach(el => {
                        if (el.closest('#bookingPanel, #bookingOverlay, #pdfPreviewModal, #deleteBookingModal')) return;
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
                };

                const getAllowedScrollContainer = target =>
                    target instanceof Element ? target.closest('.bp-drawer-scroll, .bp-history-steps') : null;

                const handleLockedBookingWheel = e => {
                    if (!isBookingScrollLocked) return;
                    const allowed = getAllowedScrollContainer(e.target);
                    if (!allowed) {
                        e.preventDefault();
                        return;
                    }
                    const atTop = allowed.scrollTop <= 0 && e.deltaY < 0;
                    const atBottom = Math.ceil(allowed.scrollTop + allowed.clientHeight) >= allowed.scrollHeight && e.deltaY > 0;
                    if (atTop || atBottom) e.preventDefault();
                };

                const handleLockedBookingTouchMove = e => {
                    if (isBookingScrollLocked && !getAllowedScrollContainer(e.target)) {
                        e.preventDefault();
                    }
                };

                const handleLockedBookingScroll = () => {
                    if (!isBookingScrollLocked) return;
                    if (window.scrollX !== lockedWindowX || window.scrollY !== lockedWindowY) {
                        window.scrollTo({
                            left: lockedWindowX,
                            top: lockedWindowY,
                            behavior: 'instant'
                        });
                    }
                    lockedScrollParents.forEach(item => {
                        if (item.el.scrollTop !== item.top) item.el.scrollTop = item.top;
                        if (item.el.scrollLeft !== item.left) item.el.scrollLeft = item.left;
                    });
                };

                const handleLockedBookingKeydown = e => {
                    if (!isBookingScrollLocked) return;
                    const scrollKeys = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
                    if (scrollKeys.includes(e.key) && !getAllowedScrollContainer(e.target)) {
                        e.preventDefault();
                    }
                };

                const lockBookingPageScroll = () => {
                    if (isBookingScrollLocked) return;
                    isBookingScrollLocked = true;
                    lockedWindowX = window.scrollX;
                    lockedWindowY = window.scrollY;

                    const winScrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
                    const bodyComputedPR = parseFloat(window.getComputedStyle(document.body).paddingRight) || 0;

                    prevHtmlOverflow = document.documentElement.style.overflow;
                    prevBodyOverflow = document.body.style.overflow;
                    prevBodyPaddingRight = document.body.style.paddingRight;

                    lockedScrollParents = getScrollableAncestors(document.querySelector('.booking-page'));
                    compensatedFixedBars = getBookingFixedOrStickyBars();

                    if (winScrollbarWidth > 0) {
                        document.body.style.paddingRight = `${bodyComputedPR + winScrollbarWidth}px`;
                        compensatedFixedBars.forEach(bar => {
                            bar.el.style.paddingRight = `${bar.computedPaddingRight + winScrollbarWidth}px`;
                        });
                    }

                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';

                    lockedScrollParents.forEach(item => {
                        const computedPR = parseFloat(window.getComputedStyle(item.el).paddingRight) || 0;
                        if (item.sbWidth > 0) item.el.style.paddingRight = `${computedPR + item.sbWidth}px`;
                        item.el.style.overflowY = 'hidden';
                        item.el.scrollTop = item.top;
                        item.el.addEventListener('scroll', handleLockedBookingScroll, {
                            passive: true
                        });
                    });

                    document.addEventListener('wheel', handleLockedBookingWheel, {
                        passive: false,
                        capture: true
                    });
                    document.addEventListener('touchmove', handleLockedBookingTouchMove, {
                        passive: false,
                        capture: true
                    });
                    window.addEventListener('scroll', handleLockedBookingScroll, {
                        passive: true
                    });
                    document.addEventListener('keydown', handleLockedBookingKeydown, {
                        passive: false
                    });
                };

                const unlockBookingPageScroll = () => {
                    const anyOpen = ['bookingPanel', 'deleteBookingModal', 'pdfPreviewModal']
                        .some(id => document.getElementById(id)?.classList.contains('is-open'));
                    if (anyOpen || !isBookingScrollLocked) return;

                    isBookingScrollLocked = false;
                    document.documentElement.style.overflow = prevHtmlOverflow;
                    document.body.style.overflow = prevBodyOverflow;
                    document.body.style.paddingRight = prevBodyPaddingRight;

                    compensatedFixedBars.forEach(bar => {
                        bar.el.style.paddingRight = bar.prevPaddingRight;
                    });
                    compensatedFixedBars = [];

                    document.removeEventListener('wheel', handleLockedBookingWheel, {
                        capture: true
                    });
                    document.removeEventListener('touchmove', handleLockedBookingTouchMove, {
                        capture: true
                    });
                    window.removeEventListener('scroll', handleLockedBookingScroll);
                    lockedScrollParents.forEach(item => {
                        item.el.removeEventListener('scroll', handleLockedBookingScroll);
                        item.el.style.overflowY = item.prevOverflowY;
                        item.el.style.paddingRight = item.prevPaddingRight;
                        item.el.scrollTop = item.top;
                    });
                    lockedScrollParents = [];
                    document.removeEventListener('keydown', handleLockedBookingKeydown);
                };

                /* ==========================================================================
                   3. DRAFTS MANAGEMENT
                   ========================================================================== */
                const escapeHtml = str => {
                    const div = document.createElement('div');
                    div.textContent = str == null ? '' : String(str);
                    return div.innerHTML;
                };

                const isDraftExpired = (draftObj, nowMs = Date.now()) => {
                    if (!draftObj || typeof draftObj !== 'object') return true;
                    let ts = draftObj.updated_at ? Date.parse(String(draftObj.updated_at).replace(' ', 'T')) : NaN;
                    if (Number.isNaN(ts) && typeof draftObj.id === 'string') {
                        const m = draftObj.id.match(/^draft_(\d+)$/);
                        if (m) {
                            const raw = Number(m[1]);
                            ts = raw > 9999999999 ? raw : raw * 1000;
                        }
                    }
                    return Number.isNaN(ts) ? true : (nowMs - ts) > DRAFT_TTL_MS;
                };

                const saveDraftsList = list => {
                    try {
                        localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(list));
                    } catch {}
                };

                const getSavedDrafts = () => {
                    const nowMs = Date.now();
                    const mergedMap = new Map();

                    SERVER_DRAFTS.forEach(d => {
                        if (d?.id && !isDraftExpired(d, nowMs)) mergedMap.set(String(d.id), d);
                    });

                    try {
                        const parsed = JSON.parse(localStorage.getItem(DRAFT_STORAGE_KEY) || '[]');
                        if (Array.isArray(parsed)) {
                            parsed.forEach(d => {
                                if (d?.id && !isDraftExpired(d, nowMs) && !mergedMap.has(String(d.id))) {
                                    mergedMap.set(String(d.id), d);
                                }
                            });
                        }
                    } catch {}

                    const valid = Array.from(mergedMap.values());
                    saveDraftsList(valid);
                    return valid;
                };

                const deleteBookingDraft = draftId => {
                    SERVER_DRAFTS = SERVER_DRAFTS.filter(d => String(d.id) !== String(draftId));
                    saveDraftsList(getSavedDrafts().filter(d => String(d.id) !== String(draftId)));

                    if (draftId && navigator.onLine && CSRF_TOKEN) {
                        const deleteUrl = DELETE_DRAFT_TEMPLATE.replace('__DRAFT_KEY__', encodeURIComponent(draftId));
                        fetch(deleteUrl, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'Accept': 'application/json',
                            },
                            keepalive: true,
                        }).catch(() => {});
                    }

                    renderDraftSectionAndRows();
                    renderBorrowerBookings();
                };

                const formatDraftNumber = (draft, index) => {
                    const match = String(draft.draft_code || '').trim().match(/(\d+)$/);
                    const num = match ? parseInt(match[1], 10) : (index + 1);
                    const safeNum = Number.isFinite(num) && num > 0 ? num : (index + 1);
                    return 'DRAFT-' + String(safeNum).padStart(4, '0');
                };

                const formatDraftUpdatedAt = isoString => {
                    if (!isoString) return 'Baru saja';
                    try {
                        const d = new Date(isoString);
                        if (Number.isNaN(d.getTime())) return 'Tersimpan';
                        return d.toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric',
                        }) + ', ' + d.toLocaleTimeString('id-ID', {
                            hour: '2-digit',
                            minute: '2-digit',
                        });
                    } catch {
                        return 'Tersimpan';
                    }
                };

                function renderDraftSectionAndRows() {
                    const drafts = getSavedDrafts();
                    const draftBox = document.getElementById('borrowerDraftBox');
                    const draftList = document.getElementById('borrowerDraftList');
                    const draftBoxCount = document.getElementById('draftBoxCount');
                    const tabDraftCount = document.getElementById('tabDraftCount');
                    const tbody = document.getElementById('borrowerTableBody');

                    if (draftBoxCount) draftBoxCount.textContent = String(drafts.length);
                    if (tabDraftCount) tabDraftCount.textContent = String(drafts.length);

                    document.querySelectorAll('.borrower-draft-table-row').forEach(el => el.remove());

                    if (drafts.length === 0) {
                        draftBox?.classList.remove('has-drafts', 'is-expanded');
                        const toggleBtn = document.getElementById('borrowerDraftToggle');
                        const toggleLabel = document.getElementById('draftToggleLabel');
                        toggleBtn?.setAttribute('aria-expanded', 'false');
                        if (toggleLabel) toggleLabel.textContent = 'Lihat Draft';
                        if (draftList) draftList.innerHTML = '';
                        return;
                    }

                    draftBox?.classList.add('has-drafts');

                    const mapDraftData = (draft, idx) => {
                        const draftCode = formatDraftNumber(draft, idx);
                        const eventTitle = (draft.event_name || '').trim() || 'Pengajuan Belum Berjudul';
                        const audName = AUDITORIUM_NAMES[draft.auditorium_id] || draft.auditorium_name || 'Auditorium belum dipilih';
                        const dateText = draft.booking_date || 'Tanggal belum diisi';
                        const timeText = (draft.start_time && draft.end_time) ? ` · ${draft.start_time}–${draft.end_time}` : '';
                        const continueUrl = `${BOOKING_CREATE_URL}?draft_id=${encodeURIComponent(draft.id)}`;
                        const draftMeta = `${draftCode} · ${audName} (${dateText}${timeText})`;
                        return {
                            draftCode,
                            eventTitle,
                            audName,
                            dateText,
                            timeText,
                            continueUrl,
                            draftMeta
                        };
                    };

                    if (draftList) {
                        draftList.innerHTML = drafts.map((draft, idx) => {
                            const {
                                draftCode,
                                eventTitle,
                                audName,
                                dateText,
                                timeText,
                                continueUrl,
                                draftMeta
                            } = mapDraftData(draft, idx);
                            return `
                        <div class="bp-draft-item">
                            <div>
                                <div class="bp-draft-item-top">
                                    <span class="bp-status st-draft">
                                        <span class="bp-status-dot"></span>
                                        Draft Otomatis
                                    </span>
                                    <span class="bp-code">${escapeHtml(draftCode)}</span>
                                </div>
                                <h3 class="bp-draft-item-title">${escapeHtml(eventTitle)}</h3>
                                <div class="bp-draft-item-meta">
                                    <div>${escapeHtml(audName)}</div>
                                    <div>${escapeHtml(dateText + timeText)}</div>
                                </div>
                            </div>

                            <div class="bp-draft-item-footer">
                                <span class="bp-draft-time">Disimpan ${escapeHtml(formatDraftUpdatedAt(draft.updated_at))}</span>
                                <div class="bp-draft-actions">
                                    <a href="${continueUrl}" class="bp-btn bp-btn-continue">Lanjutkan</a>
                                    <button type="button"
                                        class="bp-btn bp-btn-draft-del js-open-delete-draft"
                                        data-draft-id="${escapeHtml(draft.id)}"
                                        data-draft-title="${escapeHtml(eventTitle)}"
                                        data-draft-meta="${escapeHtml(draftMeta)}"
                                        title="Hapus Draft">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                        }).join('');
                    }

                    if (tbody) {
                        const fragment = document.createDocumentFragment();
                        drafts.forEach((draft, idx) => {
                            const {
                                draftCode,
                                eventTitle,
                                audName,
                                timeText,
                                continueUrl,
                                draftMeta
                            } = mapDraftData(draft, idx);
                            const dateText = draft.booking_date || '-';
                            const searchBlob = [draftCode, eventTitle, draft.organization || '', audName, dateText, 'draft'].join(' ').toLowerCase();

                            const tr = document.createElement('tr');
                            tr.className = 'borrower-booking-row borrower-draft-table-row';
                            tr.dataset.status = 'Draft';
                            tr.dataset.auditorium = draft.auditorium_id || '';
                            tr.dataset.date = draft.booking_date || '';
                            tr.dataset.search = searchBlob;

                            tr.innerHTML = `
                        <td>
                            <span class="bp-code">${escapeHtml(draftCode)}</span>
                            <span class="bp-sub">${escapeHtml(formatDraftUpdatedAt(draft.updated_at))}</span>
                        </td>
                        <td>
                            <span class="bp-primary">${escapeHtml(eventTitle)}</span>
                            ${draft.organization ? `<span class="bp-sub">${escapeHtml(draft.organization)}</span>` : ''}
                        </td>
                        <td>
                            <span class="bp-primary">${escapeHtml(audName)}</span>
                            <span class="bp-sub">${escapeHtml(dateText + timeText)}</span>
                        </td>
                        <td>
                            <span class="bp-status st-draft">
                                <span class="bp-status-dot"></span>
                                Draft
                            </span>
                        </td>
                        <td><span class="bp-sub">[Draft tersimpan]</span></td>
                        <td>
                            <div class="bp-action-row">
                                <a href="${continueUrl}" class="bp-btn bp-view">
                                    <i data-lucide="edit-3"></i>
                                    Lanjutkan
                                </a>
                                <button type="button"
                                    class="bp-btn bp-reject js-open-delete-draft"
                                    data-draft-id="${escapeHtml(draft.id)}"
                                    data-draft-title="${escapeHtml(eventTitle)}"
                                    data-draft-meta="${escapeHtml(draftMeta)}">
                                    <i data-lucide="trash-2"></i>
                                    Hapus
                                </button>
                            </div>
                        </td>
                    `;
                            fragment.appendChild(tr);
                        });
                        tbody.prepend(fragment);
                    }

                    window.lucide?.createIcons();
                }

                /* ==========================================================================
                   4. MODALS & DRAWERS (DELETE / CANCEL / DETAIL / PDF)
                   ========================================================================== */
                const deleteBookingModal = document.getElementById('deleteBookingModal');
                const deleteBookingForm = document.getElementById('deleteBookingForm');
                const deleteBookingModalTitle = document.getElementById('deleteBookingModalTitle');
                const deleteBookingModalDesc = document.getElementById('deleteBookingModalDesc');
                const deleteBookingTargetName = document.getElementById('deleteBookingTargetName');
                const deleteBookingTargetMeta = document.getElementById('deleteBookingTargetMeta');
                const confirmDeleteBookingBtn = document.getElementById('confirmDeleteBookingBtn');

                const closeBookingDrawer = () => {
                    document.getElementById('bookingOverlay')?.classList.remove('is-open');
                    document.getElementById('bookingPanel')?.classList.remove('is-open');
                    unlockBookingPageScroll();
                };

                const openBookingDrawer = (id, button) => {
                    const template = document.getElementById(`booking-drawer-${id}`);
                    const overlay = document.getElementById('bookingOverlay');
                    const panel = document.getElementById('bookingPanel');
                    const body = document.getElementById('bookingDrawerBody');
                    const subtitle = document.getElementById('bookingDrawerSubtitle');

                    if (!template || !overlay || !panel || !body) return;
                    button?.blur?.();

                    body.innerHTML = template.innerHTML;
                    const scrollArea = body.querySelector('.bp-drawer-scroll');
                    if (scrollArea) scrollArea.scrollTop = 0;

                    if (subtitle) {
                        subtitle.textContent = button?.dataset.bookingSubtitle ||
                            'Rincian jadwal, kelengkapan dokumen, dan catatan verifikasi.';
                    }

                    window.lucide?.createIcons();
                    lockBookingPageScroll();
                    overlay.classList.add('is-open');
                    panel.classList.add('is-open');
                    panel.focus({
                        preventScroll: true
                    });
                };

                const openDeleteDraftModal = (draftId, title, meta) => {
                    if (!deleteBookingModal) return;
                    closeBookingDrawer();
                    pendingDraftDeleteId = draftId;
                    if (deleteBookingForm) deleteBookingForm.action = '';
                    if (deleteBookingModalTitle) deleteBookingModalTitle.textContent = 'Hapus Draft Pengajuan?';
                    if (deleteBookingModalDesc) deleteBookingModalDesc.textContent = 'Tindakan ini bersifat permanen dan data draft tidak dapat dipulihkan setelah dihapus.';
                    if (deleteBookingTargetName) deleteBookingTargetName.textContent = title || 'Draft Pengajuan';
                    if (deleteBookingTargetMeta) deleteBookingTargetMeta.textContent = meta || '-';
                    if (confirmDeleteBookingBtn) confirmDeleteBookingBtn.textContent = 'Ya, Hapus';

                    lockBookingPageScroll();
                    deleteBookingModal.classList.add('is-open');
                };

                const openCancelBookingModal = (cancelUrl, title, meta) => {
                    if (!deleteBookingModal || !deleteBookingForm) return;
                    closeBookingDrawer();
                    pendingDraftDeleteId = null;
                    deleteBookingForm.action = cancelUrl || '';
                    if (deleteBookingModalTitle) deleteBookingModalTitle.textContent = 'Batalkan Pengajuan?';
                    if (deleteBookingModalDesc) deleteBookingModalDesc.textContent = 'Pengajuan peminjaman yang dibatalkan tidak akan diproses lebih lanjut oleh admin.';
                    if (deleteBookingTargetName) deleteBookingTargetName.textContent = title || 'Pengajuan Peminjaman';
                    if (deleteBookingTargetMeta) deleteBookingTargetMeta.textContent = meta || '-';
                    if (confirmDeleteBookingBtn) confirmDeleteBookingBtn.textContent = 'Ya, Batalkan';

                    lockBookingPageScroll();
                    deleteBookingModal.classList.add('is-open');
                };

                const closeDeleteBookingModal = () => {
                    if (!deleteBookingModal) return;
                    pendingDraftDeleteId = null;
                    deleteBookingModal.classList.remove('is-open');
                    unlockBookingPageScroll();
                };

                deleteBookingForm?.addEventListener('submit', e => {
                    if (pendingDraftDeleteId) {
                        e.preventDefault();
                        const idToDelete = pendingDraftDeleteId;
                        closeDeleteBookingModal();
                        deleteBookingDraft(idToDelete);
                    }
                });

                document.getElementById('cancelDeleteBookingBtn')?.addEventListener('click', closeDeleteBookingModal);
                deleteBookingModal?.addEventListener('click', e => {
                    if (e.target === deleteBookingModal) closeDeleteBookingModal();
                });

                const openBorrowerPdfPreview = (url, titleText) => {
                    const modal = document.getElementById('pdfPreviewModal');
                    const frame = document.getElementById('pdfPreviewFrame');
                    const titleEl = document.getElementById('pdfPreviewTitle');
                    if (!modal || !frame) return;

                    if (document.activeElement instanceof HTMLElement) document.activeElement.blur();
                    if (titleEl) titleEl.textContent = titleText || 'Pratinjau Dokumen PDF';

                    lockBookingPageScroll();
                    frame.src = url;
                    modal.classList.add('is-open');
                };

                const closeBorrowerPdfPreview = () => {
                    const modal = document.getElementById('pdfPreviewModal');
                    const frame = document.getElementById('pdfPreviewFrame');
                    modal?.classList.remove('is-open');
                    if (frame) frame.src = 'about:blank';
                    unlockBookingPageScroll();
                };

                /* ==========================================================================
                   5. FILTERING, TABS & PAGINATION
                   ========================================================================== */
                window.setBorrowerStatusTab = status => {
                    borrowerStatusTab = status;
                    borrowerPage = 1;
                    document.querySelectorAll('#borrowerStatusTabs .bp-tab').forEach(tab => {
                        tab.classList.toggle('active', tab.dataset.statusTab === status);
                    });
                    renderBorrowerBookings();
                };

                const getPaginationItems = (currentPage, lastPage) => {
                    if (lastPage <= 5) {
                        return Array.from({
                            length: Math.max(1, lastPage)
                        }, (_, i) => i + 1);
                    }
                    const pageItems = [1];
                    if (currentPage > 3) pageItems.push('...');

                    const startPage = currentPage <= 3 ? 2 : Math.max(2, currentPage - 1);
                    const endPage = currentPage <= 3 ? 3 : Math.min(lastPage - 1, currentPage + 1);
                    for (let p = startPage; p <= endPage; p++) pageItems.push(p);

                    if (currentPage < lastPage - 2) pageItems.push('...');
                    pageItems.push(lastPage);
                    return pageItems;
                };

                const updateBorrowerEmptyState = (q, auditorium, dateVal, statusTab) => {
                    const emptyTitleEl = document.getElementById('borrowerEmptyTitle');
                    const emptySubEl = document.getElementById('borrowerEmptySub');
                    if (!emptyTitleEl || !emptySubEl) return;

                    emptyTitleEl.textContent = 'Belum ada data peminjaman';
                    const hasFilter = Boolean(q || auditorium || dateVal);

                    if (hasFilter) {
                        emptySubEl.textContent = statusTab ?
                            `Belum ada data peminjaman pada tab ${statusTab} yang sesuai filter.` :
                            'Belum ada data peminjaman yang sesuai filter.';
                    } else if (statusTab) {
                        emptySubEl.textContent = `Belum ada data peminjaman pada tab ${statusTab}.`;
                    } else {
                        emptySubEl.innerHTML = 'Klik tombol <strong>Ajukan Peminjaman</strong> untuk membuat pengajuan baru.';
                    }
                };

                function getMatchedBookingRows() {
                    const rows = Array.from(document.querySelectorAll('.borrower-booking-row'));
                    const q = (document.getElementById('borrowerSearchInput')?.value || '').trim().toLowerCase();
                    const auditorium = (document.getElementById('borrowerAuditoriumFilter')?.value || '').trim();
                    const dateVal = (document.getElementById('borrowerDateFilter')?.value || '').trim();

                    return {
                        rows,
                        q,
                        auditorium,
                        dateVal,
                        matched: rows.filter(row => {
                            if (borrowerStatusTab && row.dataset.status !== borrowerStatusTab) return false;
                            if (auditorium && row.dataset.auditorium !== auditorium) return false;
                            if (dateVal && row.dataset.date !== dateVal) return false;
                            if (q && !(row.dataset.search || '').includes(q)) return false;
                            return true;
                        }),
                    };
                }

                function renderBorrowerBookings() {
                    const {
                        rows,
                        q,
                        auditorium,
                        dateVal,
                        matched
                    } = getMatchedBookingRows();
                    const emptyRow = document.getElementById('borrowerFilterEmptyRow');
                    const pagination = document.getElementById('borrowerPagination');
                    const info = document.getElementById('borrowerPaginationInfo');
                    const nav = document.getElementById('borrowerPaginationNav');

                    const total = matched.length;
                    const totalPages = Math.max(1, Math.ceil(total / borrowerPerPage));
                    if (borrowerPage > totalPages) borrowerPage = totalPages;
                    const start = total === 0 ? 0 : (borrowerPage - 1) * borrowerPerPage;
                    const end = Math.min(start + borrowerPerPage, total);

                    rows.forEach(row => {
                        row.style.display = 'none';
                    });
                    matched.slice(start, end).forEach(row => {
                        row.style.display = '';
                    });

                    if (emptyRow) {
                        const isEmpty = total === 0;
                        emptyRow.style.display = isEmpty ? 'table-row' : 'none';
                        if (isEmpty) {
                            updateBorrowerEmptyState(q, auditorium, dateVal, borrowerStatusTab);
                            window.lucide?.createIcons();
                        }
                    }

                    if (info) {
                        info.textContent = total === 0 ?
                            'Menampilkan 0–0 dari 0 data' :
                            `Menampilkan ${start + 1}–${end} dari ${total} data`;
                    }

                    if (pagination) pagination.style.display = total > 0 ? 'flex' : 'none';
                    if (nav) {
                        nav.innerHTML = '';
                        const prevSvg = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>`;
                        const nextSvg = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>`;

                        const createNavArrow = (isDisabled, label, svg, onClick) => {
                            const el = document.createElement(isDisabled ? 'span' : 'button');
                            if (!isDisabled) el.type = 'button';
                            el.className = `bp-page-btn${isDisabled ? ' is-disabled' : ''}`;
                            if (isDisabled) el.setAttribute('aria-disabled', 'true');
                            el.setAttribute('aria-label', label);
                            el.innerHTML = svg;
                            if (!isDisabled) el.addEventListener('click', onClick);
                            return el;
                        };

                        nav.appendChild(createNavArrow(borrowerPage <= 1, 'Halaman sebelumnya', prevSvg, () => {
                            borrowerPage -= 1;
                            renderBorrowerBookings();
                        }));

                        getPaginationItems(borrowerPage, totalPages).forEach(itemPage => {
                            if (itemPage === '...') {
                                const dots = document.createElement('span');
                                dots.className = 'bp-page-btn is-dots';
                                dots.textContent = '...';
                                nav.appendChild(dots);
                            } else if (itemPage === borrowerPage) {
                                const activeSpan = document.createElement('span');
                                activeSpan.className = 'bp-page-btn is-active';
                                activeSpan.setAttribute('aria-current', 'page');
                                activeSpan.textContent = String(itemPage);
                                nav.appendChild(activeSpan);
                            } else {
                                const pageBtn = document.createElement('button');
                                pageBtn.type = 'button';
                                pageBtn.className = 'bp-page-btn';
                                pageBtn.textContent = String(itemPage);
                                pageBtn.addEventListener('click', () => {
                                    borrowerPage = itemPage;
                                    renderBorrowerBookings();
                                });
                                nav.appendChild(pageBtn);
                            }
                        });

                        nav.appendChild(createNavArrow(borrowerPage >= totalPages, 'Halaman berikutnya', nextSvg, () => {
                            borrowerPage += 1;
                            renderBorrowerBookings();
                        }));
                    }
                }

                /* ==========================================================================
                   6. INITIALIZATION, DEEP-LINK SYNC & GLOBAL EVENT LISTENERS
                   ========================================================================== */
                renderDraftSectionAndRows();
                window.lucide?.createIcons();

                const draftBox = document.getElementById('borrowerDraftBox');
                const draftToggleBtn = document.getElementById('borrowerDraftToggle');
                const draftToggleLabel = document.getElementById('draftToggleLabel');

                draftToggleBtn?.addEventListener('click', () => {
                    const expanded = draftBox.classList.toggle('is-expanded');
                    draftToggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    if (draftToggleLabel) draftToggleLabel.textContent = expanded ? 'Tutup Draft' : 'Lihat Draft';
                });

                const searchInput = document.getElementById('borrowerSearchInput');
                const clearBtn = document.getElementById('clearBorrowerSearch');
                const dateInput = document.getElementById('borrowerDateFilter');
                const resetBtn = document.getElementById('resetBorrowerFilter');

                const toggleClear = () => clearBtn?.classList.toggle('show', (searchInput?.value || '').trim().length > 0);

                searchInput?.addEventListener('input', () => {
                    toggleClear();
                    borrowerPage = 1;
                    renderBorrowerBookings();
                });

                clearBtn?.addEventListener('click', () => {
                    searchInput.value = '';
                    toggleClear();
                    searchInput.focus();
                    borrowerPage = 1;
                    renderBorrowerBookings();
                });

                dateInput?.addEventListener('click', function() {
                    if (typeof this.showPicker === 'function') {
                        try {
                            this.showPicker();
                        } catch {}
                    }
                });

                dateInput?.addEventListener('change', () => {
                    borrowerPage = 1;
                    renderBorrowerBookings();
                });

                resetBtn?.addEventListener('click', () => {
                    if (searchInput) searchInput.value = '';
                    glassSelectControllers.auditoriumFilter?.setValue('', true);
                    if (dateInput) dateInput.value = '';
                    toggleClear();
                    document.querySelectorAll('.borrower-booking-row.is-deep-linked')
                        .forEach(tr => tr.classList.remove('is-deep-linked'));
                    window.setBorrowerStatusTab('');
                });

                // Sinkronisasi parameter pencarian & auto-open detail dari Dashboard / Notifikasi
                const urlParams = new URLSearchParams(window.location.search);
                const queryFromUrl = (urlParams.get('q') || urlParams.get('search') || '').trim();
                const targetBookingId = (urlParams.get('booking_id') || urlParams.get('open') || '').trim();

                if (queryFromUrl && searchInput) {
                    searchInput.value = queryFromUrl;
                }
                toggleClear();
                renderBorrowerBookings();

                if (targetBookingId || queryFromUrl) {
                    let targetBtn = targetBookingId ?
                        document.querySelector(`[data-open-drawer="${CSS.escape(targetBookingId)}"]`) :
                        null;

                    if (!targetBtn && queryFromUrl) {
                        const {
                            matched
                        } = getMatchedBookingRows();
                        if (matched.length === 1) {
                            targetBtn = matched[0].querySelector('[data-open-drawer]');
                        }
                    }

                    if (targetBtn) {
                        const targetRow = targetBtn.closest('tr');
                        if (targetRow) {
                            const {
                                matched
                            } = getMatchedBookingRows();
                            const rowIndex = matched.indexOf(targetRow);
                            if (rowIndex >= 0) {
                                borrowerPage = Math.floor(rowIndex / borrowerPerPage) + 1;
                                renderBorrowerBookings();
                            }
                            targetRow.classList.add('is-deep-linked');
                            targetRow.scrollIntoView({
                                behavior: 'smooth',
                                block: 'center'
                            });
                        }

                        if (targetBookingId) {
                            openBookingDrawer(targetBtn.dataset.openDrawer, targetBtn);
                        }
                    }

                    if (targetBookingId) {
                        urlParams.delete('booking_id');
                        urlParams.delete('open');
                        const cleanUrl = window.location.pathname + (urlParams.toString() ? `?${urlParams.toString()}` : '');
                        window.history.replaceState({}, '', cleanUrl);
                    }
                }

                window.addEventListener('storage', e => {
                    if (e.key === DRAFT_STORAGE_KEY) {
                        renderDraftSectionAndRows();
                        renderBorrowerBookings();
                    }
                });

                document.addEventListener('click', event => {
                    const detailButton = event.target.closest('[data-open-drawer]');
                    if (detailButton) {
                        openBookingDrawer(detailButton.dataset.openDrawer, detailButton);
                        return;
                    }

                    const deleteDraftBtn = event.target.closest('.js-open-delete-draft');
                    if (deleteDraftBtn) {
                        openDeleteDraftModal(
                            deleteDraftBtn.dataset.draftId,
                            deleteDraftBtn.dataset.draftTitle,
                            deleteDraftBtn.dataset.draftMeta
                        );
                        return;
                    }

                    const previewButton = event.target.closest('[data-preview-pdf]');
                    if (previewButton) {
                        openBorrowerPdfPreview(previewButton.dataset.previewPdf, previewButton.dataset.pdfTitle);
                        return;
                    }

                    if (event.target.closest('#closePdfPreview') || event.target.id === 'pdfPreviewModal') {
                        closeBorrowerPdfPreview();
                        return;
                    }

                    const cancelBookingBtn = event.target.closest('.js-open-cancel-booking');
                    if (cancelBookingBtn) {
                        openCancelBookingModal(
                            cancelBookingBtn.dataset.cancelUrl,
                            cancelBookingBtn.dataset.bookingTitle,
                            cancelBookingBtn.dataset.bookingMeta
                        );
                        return;
                    }

                    if (event.target.closest('#closeBookingDrawer') || event.target.id === 'bookingOverlay') {
                        closeBookingDrawer();
                    }
                });

                document.addEventListener('keydown', event => {
                    if (event.key !== 'Escape') return;
                    if (document.getElementById('pdfPreviewModal')?.classList.contains('is-open')) {
                        closeBorrowerPdfPreview();
                    } else if (deleteBookingModal?.classList.contains('is-open')) {
                        closeDeleteBookingModal();
                    } else if (document.getElementById('bookingPanel')?.classList.contains('is-open')) {
                        closeBookingDrawer();
                    }
                });
            });
        </script>
        @endsection
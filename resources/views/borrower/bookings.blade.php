@extends('layouts.panel')

@section('panel')
@php
/* ==========================================================================
1. KONTEKS PENGGUNA, RUTE & DATA AWAL
========================================================================== */
$user = auth()->user();
$userRole = mb_strtolower(trim((string) data_get($user, 'role', 'mahasiswa')));
$isEmployee = in_array($userRole, ['pegawai', 'dosen', 'tendik', 'dosen_tendik', 'dosen & tendik', 'staff'], true);
$bookingRoutePrefix = $isEmployee ? 'pegawai' : 'mahasiswa';

$applicantPhoneDefault = data_get($user, 'phone')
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

$bookingCreateUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.create")
? route("{$bookingRoutePrefix}.booking.create")
: url("/{$bookingRoutePrefix}/pengajuan/baru");

$draftSyncUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.draft")
? route("{$bookingRoutePrefix}.booking.draft")
: url("/{$bookingRoutePrefix}/pengajuan/draft");

$deleteDraftUrlTemplate = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.draft.delete")
? route("{$bookingRoutePrefix}.booking.draft.delete", ['draftKey' => '__DRAFT_KEY__'])
: url("/{$bookingRoutePrefix}/pengajuan/draft/__DRAFT_KEY__");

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

/* ==========================================================================
2. HELPER FORMAT KODE, SESI & NORMALISASI CATATAN ADMIN
========================================================================== */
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
$restClean === ''
|| $isOnlySystemText($restClean)
|| mb_strtolower(trim($restClean, " \t\n\r\0\x0B.[]")) === mb_strtolower(trim($m[1], " \t\n\r\0\x0B.[]"))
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
$toStatus === 'Pending' => ['is-pending', 'Pending', 'Pending'],
default => ['is-general', 'Catatan Admin', $toStatus ?: 'Catatan'],
};
};

/* ==========================================================================
3. HELPER RIWAYAT CATATAN ADMIN & TIMELINE KEPUTUSAN
========================================================================== */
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
        if (
        $rawNote === ''
        && mb_strtolower(trim((string) $histStatus)) === mb_strtolower(trim((string) $currentStatus))
        && !empty($booking->admin_note)
        ) {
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
1. DESIGN TOKENS & BASE RESET
       ========================================================================== */
            .booking-page {
                --bp-ink: #163626;
                --bp-muted: #4c6456;
                --bp-subtle: #64786c;
                --bp-line: rgba(22, 54, 38, .09);
                --bp-green: #1f7a49;
                --bp-green-mid: #237c4d;
                --bp-font: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                --bp-ease: cubic-bezier(.22, 1, .36, 1);
                --bp-glass-bg: linear-gradient(145deg, rgba(255, 255, 255, .68) 0%, rgba(255, 255, 255, .42) 100%);
                --bp-glass-border: 1px solid rgba(255, 255, 255, .55);
                --bp-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
                color: var(--bp-ink);
                width: 100%;
                max-width: 100%;
                min-width: 0;
                padding: clamp(4px, 1vw, 12px) 0 clamp(20px, 2.8vw, 34px);
                box-sizing: border-box;
                font-family: var(--bp-font);
            }

            .booking-page,
            .booking-page *,
            .booking-page *::before,
            .booking-page *::after,
            .sipadu-booking-panel,
            .sipadu-booking-panel *,
            .sipadu-booking-delete-modal,
            .sipadu-booking-delete-modal *,
            .sipadu-pdf-window,
            .sipadu-pdf-window * {
                font-family: var(--bp-font);
                box-sizing: border-box;
            }

            .booking-page button,
            .booking-page input,
            .booking-page select,
            .booking-page textarea,
            .sipadu-booking-panel button,
            .sipadu-booking-delete-modal button,
            .sipadu-pdf-window button {
                font-family: inherit;
            }

            .booking-page svg {
                max-width: 100%;
                max-height: 100%;
            }

            /* ==========================================================================
2. PAGE HEADER, PRIMARY CTA & ALERTS
       ========================================================================== */
            .booking-page .bp-heading {
                position: relative;
                z-index: 20;
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: clamp(6px, 1vw, 14px) 16px;
                margin: 0 0 clamp(8px, 1.4vw, 18px);
                padding: 0;
                flex-wrap: wrap;
            }

            .booking-page .bp-heading>div {
                min-width: 0;
                flex: 0 1 auto;
            }

            .booking-page .bp-heading h1 {
                font-size: clamp(20px, 2.2vw, 26px);
                font-weight: 800;
                letter-spacing: -0.03em;
                margin: 0;
                color: var(--bp-ink);
                line-height: 1.25;
            }

            .booking-page .bp-heading p {
                margin: 3px 0 0;
                color: var(--bp-muted);
                font-size: clamp(12.5px, 1.15vw, 13.5px);
                line-height: 1.48;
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
                color: #ffffff;
                font-size: 12.5px;
                font-weight: 700;
                text-decoration: none;
                border: 1px solid #1f7a49;
                box-shadow: none !important;
                white-space: nowrap;
                flex-shrink: 0;
                transition: background .18s ease, transform .18s ease;
            }

            .booking-page .bp-primary-cta:hover,
            .booking-page .bp-primary-cta:focus,
            .booking-page .bp-primary-cta:active {
                background: #176139;
                border-color: #176139;
                color: #ffffff;
                box-shadow: none !important;
                transform: translateY(-1px);
            }

            .booking-page .bp-primary-cta svg {
                width: 16px;
                height: 16px;
            }

            .booking-page .bp-alert {
                border-radius: 14px;
                padding: 13px 16px;
                margin-bottom: 14px;
                font-size: 12.5px;
                font-weight: 600;
                overflow-wrap: anywhere;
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
3. KOTAK DRAFT PENGAJUAN
       ========================================================================== */
            .booking-page .bp-draft-box {
                display: none;
                background: #fffbeb;
                border: 1px solid rgba(217, 119, 6, .18);
                box-shadow: 0 6px 20px rgba(146, 64, 14, .04);
                border-radius: 16px;
                margin-bottom: 16px;
                overflow: hidden;
            }

            .booking-page .bp-draft-box.has-drafts {
                display: block;
            }

            .booking-page .bp-draft-toggle {
                width: 100%;
                padding: 14px 18px;
                border: 0;
                background: transparent;
                box-shadow: none !important;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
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
                padding: 4px 18px 16px;
                border-top: 1px solid rgba(217, 119, 6, .14);
            }

            .booking-page .bp-draft-box.is-expanded .bp-draft-collapse {
                display: block;
            }

            .booking-page .bp-draft-list {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 12px;
                margin-top: 12px;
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
                min-width: 0;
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
                overflow-wrap: anywhere;
            }

            .booking-page .bp-draft-item-meta {
                font-size: 11.5px;
                color: #5c7265;
                line-height: 1.45;
                overflow-wrap: anywhere;
            }

            .booking-page .bp-draft-item-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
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
                flex-wrap: wrap;
                gap: 6px;
            }

            .bp-btn-continue {
                background: #1f7a49;
                border-color: #1f7a49;
                color: #ffffff;
                padding: 7px 12px;
                font-size: 11.5px;
                box-shadow: none !important;
            }

            .bp-btn-continue:hover {
                background: #176139;
                color: #ffffff;
            }

            .bp-btn-draft-del {
                background: #fee2e2;
                border-color: rgba(220, 38, 38, .22);
                color: #991b1b;
                padding: 7px 10px;
                font-size: 11.5px;
                box-shadow: none !important;
            }

            .bp-btn-draft-del:hover {
                background: #fecaca;
                color: #7f1d1d;
            }

            /* ==========================================================================
4. MAIN CARD, TOOLBAR FILTER & CUSTOM GLASS SELECT
       ========================================================================== */
            .booking-page .bp-card {
                background: var(--bp-glass-bg);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                border: var(--bp-glass-border);
                box-shadow: var(--bp-glass-shadow);
                border-radius: 16px;
                overflow: hidden;
                min-width: 0;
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
                min-width: 200px;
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
                box-shadow: none;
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
                box-shadow: none !important;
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
                box-shadow: none;
                cursor: pointer;
                transition: border-color .2s ease, background .2s ease;
            }

            .booking-page input[type="date"].bp-filter {
                min-width: 160px;
            }

            .booking-page .bp-filter:focus,
            .booking-page .bp-search input:focus {
                background: #ffffff;
                border-color: var(--bp-green);
                outline: none;
            }

            .booking-page .glass-select {
                position: relative;
                min-width: 0;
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
                font-size: 12.5px;
                font-weight: 500;
                text-align: left;
                box-shadow: none !important;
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
                border: 1px solid rgba(31, 122, 73, .26);
                background: rgba(255, 255, 255, .88);
                color: var(--bp-green);
                font-size: 12.5px;
                font-weight: 700;
                text-decoration: none;
                box-shadow: none !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                white-space: nowrap;
                flex-shrink: 0;
                cursor: pointer;
                transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
            }

            .booking-page .bp-reset svg {
                width: 14px;
                height: 14px;
                color: var(--bp-green);
            }

            .booking-page .bp-reset:hover,
            .booking-page .bp-reset:focus,
            .booking-page .bp-reset:active {
                background: #eaf4ef;
                border-color: rgba(31, 122, 73, .42);
                color: #176139;
                box-shadow: none !important;
                transform: translateY(-1px);
            }

            .booking-page .bp-reset:hover svg {
                color: #176139;
            }

            /* ==========================================================================
5. STATUS TABS, TABLE, NOTES, BADGES, BUTTONS & PAGINATION
       ========================================================================== */
            .booking-page .bp-tabs {
                display: flex;
                align-items: center;
                gap: 8px;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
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
                box-shadow: none !important;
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

            .booking-page .bp-table-top-controls.is-hidden {
                display: none;
            }

            .booking-page .bp-table-top-controls .bp-per-page {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                font-size: 12.5px;
                font-weight: 600;
                color: var(--bp-muted);
            }

            .booking-page .bp-table-wrap {
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .booking-page table,
            .booking-page table.dataTable {
                width: 100%;
                border-collapse: collapse;
                table-layout: auto;
                min-width: 980px;
                font-size: 13px;
            }

            .booking-page thead th,
            .booking-page table.dataTable thead th {
                padding: 13px 16px;
                background: rgba(255, 255, 255, .44);
                border-bottom: 1px solid var(--bp-line);
                font-size: 10.5px;
                font-weight: 800;
                letter-spacing: 0.07em;
                text-transform: uppercase;
                color: var(--bp-muted);
                text-align: left;
                white-space: nowrap;
                vertical-align: middle;
            }

            .booking-page tbody td,
            .booking-page table.dataTable tbody td {
                padding: 16px 16px;
                border-bottom: 1px solid rgba(22, 54, 38, .06);
                vertical-align: middle;
                font-size: 12.5px;
                line-height: 1.5;
                color: var(--bp-ink);
                text-align: left;
                white-space: normal;
                overflow: visible;
                text-overflow: clip;
                overflow-wrap: anywhere;
                word-break: normal;
                transition: background .18s ease;
            }

            .booking-page tbody td:nth-child(4) {
                white-space: nowrap;
            }

            .booking-page tbody td:nth-child(6) {
                white-space: nowrap;
                padding-left: 14px;
                padding-right: 16px;
            }

            .booking-page tbody td:nth-child(4) .bp-status {
                margin: 0;
            }

            .booking-page tbody td.bp-empty-cell {
                width: 100%;
                white-space: normal;
                text-align: center;
            }

            .booking-page .bp-action-row {
                display: flex;
                width: max-content;
                align-items: center;
                justify-content: flex-start;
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
                background: rgba(31, 122, 73, .12);
            }

            .booking-page tbody tr:last-child td {
                border-bottom: 0;
            }

            .booking-page .bp-code,
            .sipadu-booking-panel .bp-code {
                font-size: 11px;
                font-weight: 800;
                color: #1f7a49;
                letter-spacing: 0.02em;
                display: block;
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .booking-page .bp-primary {
                font-weight: 700;
                color: var(--bp-ink);
                display: block;
                max-width: none;
                white-space: normal;
                overflow: visible;
                text-overflow: clip;
                overflow-wrap: anywhere;
                line-height: 1.45;
            }

            .booking-page .bp-sub {
                display: block;
                color: var(--bp-subtle);
                font-size: 11px;
                font-weight: 500;
                margin-top: 2px;
                line-height: 1.4;
                white-space: normal;
                overflow: visible;
                text-overflow: clip;
                overflow-wrap: anywhere;
            }

            .bp-note-stack {
                display: flex;
                flex-direction: column;
                gap: 6px;
                min-width: 180px;
                max-width: none;
            }

            .bp-note-box {
                padding: 7px 10px;
                border-radius: 10px;
                font-size: 11.5px;
                line-height: 1.45;
                white-space: normal;
                overflow: visible;
                text-overflow: clip;
            }

            .bp-note-box strong {
                display: block;
                font-size: 10.5px;
                font-weight: 800;
                margin-bottom: 1px;
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .bp-note-box p {
                margin: 0;
                white-space: pre-line;
                overflow: visible;
                text-overflow: clip;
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

            .bp-note-box.is-pending {
                background: #fefce8;
                border: 1px solid #fef08a;
                border-left: 3.5px solid #eab308;
                color: #854d0e;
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
            .bp-btn:focus,
            .bp-btn:active,
            .sipadu-booking-delete-modal .bp-btn:hover,
            .sipadu-booking-delete-modal .bp-btn:focus,
            .sipadu-booking-delete-modal .bp-btn:active {
                box-shadow: none !important;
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
                color: #92400e;
            }

            .bp-edit:hover {
                background: #fde68a;
                border-color: rgba(217, 119, 6, .42);
                color: #78350f;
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
                white-space: normal;
            }

            .booking-page .bp-empty-sub strong {
                display: inline;
                color: inherit;
                font-size: inherit;
            }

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
                flex-wrap: wrap;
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
                box-shadow: none !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                cursor: pointer;
                transition: background .18s ease, color .18s ease, border-color .18s ease;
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
6. DETAIL SLIDE-OVER PANEL & TIMELINE (DISAMAKAN DENGAN LAPORAN ADMIN)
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
                border: 1px solid #2b8a57;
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
                transition:
                    transform .32s cubic-bezier(.22, 1, .36, 1),
                    opacity .22s ease,
                    visibility 0s linear .32s;
                color: #163626;
            }

            .sipadu-booking-panel.is-open {
                transform: translate3d(0, 0, 0);
                visibility: visible;
                opacity: 1;
                pointer-events: auto;
                transition:
                    transform .32s cubic-bezier(.22, 1, .36, 1),
                    opacity .22s ease,
                    visibility 0s linear 0s;
            }

            .sipadu-booking-panel-header {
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
                box-shadow: none !important;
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
                box-shadow: none !important;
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
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .bp-drawer-footer .bp-btn {
                width: 100%;
                min-height: 42px;
                border-radius: 12px;
                font-size: 12.5px;
                font-weight: 700;
                box-shadow: none !important;
            }

            .bp-drawer-summary {
                padding: 20px;
                border: 1px solid rgba(22, 54, 38, .12);
                border-radius: 18px;
                background: rgba(255, 255, 255, .78);
                box-shadow: 0 3px 14px rgba(31, 122, 73, .035);
            }

            .bp-drawer-summary.is-pending {
                border: 1.5px solid #2b8a57;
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
                overflow-wrap: anywhere;
            }

            .bp-drawer-date {
                margin: 0;
                color: #52665a;
                font-size: 12px;
                font-weight: 500;
                overflow-wrap: anywhere;
            }

            .bp-request-detail-list {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px 12px;
                margin-top: 14px;
            }

            .bp-request-detail-row {
                min-width: 0;
                padding: 12px 14px;
                border: 1px solid rgba(22, 54, 38, .08);
                border-radius: 12px;
                background: rgba(255, 255, 255, .86);
                overflow: visible;
            }

            .bp-request-detail-row.is-full {
                grid-column: 1 / -1;
                min-height: 0;
                height: auto;
            }

            .bp-request-detail-row small {
                display: block;
                margin-bottom: 4px;
                color: #64786c;
                font-size: 11px;
                font-weight: 700;
            }

            .bp-request-detail-row strong,
            .bp-request-detail-row p {
                display: block;
                margin: 0;
                color: #163626;
                font-size: 13px;
                font-weight: 700;
                line-height: 1.55;
                white-space: pre-wrap;
                overflow: visible;
                text-overflow: clip;
                overflow-wrap: break-word;
                word-break: break-word;
            }

            .bp-request-detail-row .bp-detail-secondary {
                display: block;
                width: 100%;
                margin-top: 3px;
                color: #5c7265;
                font-size: 12px;
                font-weight: 500;
                line-height: 1.45;
                white-space: normal;
                overflow: visible;
                text-overflow: clip;
                overflow-wrap: break-word;
                word-break: break-word;
            }

            .bp-applicant-meta-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px 14px;
                margin-top: 10px;
                padding-top: 10px;
                border-top: 1px dashed rgba(22, 54, 38, .12);
            }

            .bp-applicant-meta-item {
                min-width: 0;
                overflow-x: auto;
            }

            .bp-applicant-meta-item.is-wide {
                grid-column: 1 / -1;
            }

            .bp-applicant-meta-item span {
                display: block;
                font-size: 10.5px;
                font-weight: 600;
                color: #64786c;
                margin-bottom: 1px;
            }

            .bp-applicant-meta-item b {
                display: block;
                width: 100%;
                font-size: 12px;
                font-weight: 700;
                color: #163626;
                line-height: 1.45;
                white-space: normal;
                overflow: visible;
                text-overflow: clip;
                overflow-wrap: break-word;
                word-break: break-word;
            }

            .bp-applicant-meta-item b.bp-email-nowrap {
                white-space: nowrap;
                word-break: normal;
                overflow-wrap: normal;
                font-size: 11px;
                letter-spacing: -0.01em;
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
                box-shadow: none !important;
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
                flex-shrink: 0;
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

            .bp-admin-note-history-item.is-pending {
                border-color: #fef08a;
                border-left-color: #eab308;
                background: #fefce8;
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

            .bp-admin-note-history-item.is-pending .bp-admin-note-history-meta strong {
                color: #854d0e;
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
                box-shadow: none !important;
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

            /* ==========================================================================
7. MODAL PDF PREVIEW & MODAL KONFIRMASI BATAL / HAPUS DRAFT
       ========================================================================== */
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
                background: #ffffff;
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
                gap: 10px;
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
                letter-spacing: -0.02em;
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
                overflow-wrap: anywhere;
            }

            .sipadu-booking-delete-target span {
                display: block;
                margin-top: 2px;
                font-size: 12px;
                color: #64786c;
                overflow-wrap: anywhere;
            }

            .sipadu-booking-delete-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                margin-top: 20px;
            }

            .sipadu-booking-delete-actions .bp-btn {
                width: 100%;
                min-height: 40px;
                border-radius: 11px;
                box-shadow: none !important;
            }

            /* ==========================================================================
8. RESPONSIVE BREAKPOINTS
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
                    align-items: stretch;
                    gap: 8px;
                    margin-bottom: 8px;
                }

                .booking-page .bp-heading p {
                    margin-top: 2px;
                    line-height: 1.42;
                }

                .booking-page .bp-primary-cta {
                    width: 100%;
                }

                .booking-page .bp-draft-box {
                    margin-bottom: 12px;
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

                .bp-drawer-summary {
                    padding: 15px;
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
                .bp-request-detail-list,
                .bp-applicant-meta-grid {
                    grid-template-columns: 1fr;
                }

                .bp-request-detail-row.is-full,
                .bp-applicant-meta-item.is-wide {
                    grid-column: auto;
                    min-height: 0;
                    height: auto;
                }
            }

            @media (max-width: 540px) {
                .booking-page {
                    padding: 4px 0 22px;
                }

                .booking-page .bp-heading {
                    gap: 6px;
                    margin-bottom: 6px;
                }

                .booking-page .bp-heading p {
                    margin-top: 2px;
                    line-height: 1.4;
                }

                .booking-page .bp-primary-cta {
                    height: 40px;
                }

                .booking-page .bp-draft-box {
                    margin-bottom: 10px;
                    border-radius: 14px;
                }

                .booking-page .bp-card {
                    border-radius: 14px;
                }

                .booking-page .bp-toolbar {
                    padding: 12px;
                    gap: 8px;
                }

                .booking-page .bp-tabs {
                    padding: 0 12px;
                    gap: 4px;
                }

                .booking-page .bp-tab {
                    padding: 12px 10px;
                    font-size: 12px;
                }

                .booking-page .bp-table-top-controls {
                    padding: 10px 12px;
                }

                .booking-page table,
                .booking-page table.dataTable {
                    min-width: 820px;
                }

                .booking-page thead th,
                .booking-page table.dataTable thead th {
                    padding: 11px 12px;
                }

                .booking-page tbody td,
                .booking-page table.dataTable tbody td {
                    padding: 12px 12px;
                    font-size: 12px;
                }

                .booking-page .bp-pagination {
                    padding: 12px;
                    flex-direction: column;
                    align-items: stretch;
                }

                .booking-page .bp-pagination-nav {
                    margin-left: 0;
                    justify-content: center;
                }

                .booking-page .bp-empty-sub {
                    white-space: normal;
                }

                .booking-page .bp-draft-toggle {
                    padding: 11px 13px;
                    flex-direction: column;
                    align-items: stretch;
                    gap: 8px;
                }

                .booking-page .bp-draft-chevron-pill {
                    align-self: flex-start;
                }

                .booking-page .bp-draft-collapse {
                    padding: 4px 13px 13px;
                }

                .sipadu-booking-delete-modal {
                    padding: 20px 18px;
                }

                .sipadu-booking-delete-actions {
                    grid-template-columns: 1fr;
                }
            }
        </style>

        {{-- ==========================================================================
     HALAMAN UTAMA PEMINJAMAN SAYA
     ========================================================================== --}}
        <div class="booking-page"
            id="borrowerBookingsRoot"
            data-user-id="{{ $user->id }}"
            data-create-url="{{ $bookingCreateUrl }}"
            data-draft-sync-url="{{ $draftSyncUrl }}"
            data-csrf-token="{{ csrf_token() }}"
            data-delete-draft-template="{{ $deleteDraftUrlTemplate }}"
            data-server-drafts='@json($serverDraftsList)'
            data-auditoriums='@json($auditoriumMap)'>

            {{-- Header Halaman & Tombol Ajukan Peminjaman --}}
            <div class="bp-heading">
                <div>
                    <h1>Peminjaman Saya</h1>
                    <p>{{ $isEmployee
                ? 'Riwayat pengajuan pegawai, pantau jadwal peminjaman, dan cek catatan verifikasi admin untuk setiap pengajuan.'
                : 'Riwayat pengajuan mahasiswa, pantau jadwal peminjaman, dan cek catatan verifikasi admin untuk setiap pengajuan.' }}</p>
                </div>

                <a href="{{ $bookingCreateUrl }}"
                    class="bp-primary-cta"
                    onclick="return handleBorrowerBookingCreate(event, this.href)">
                    <i data-lucide="plus"></i>
                    <span>Ajukan Peminjaman</span>
                </a>
            </div>

            {{-- Kotak Draft Pengajuan Otomatis --}}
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

            {{-- Flash Alert --}}
            @if(session('success'))
            <div class="bp-alert is-success">{{ session('success') }}</div>
            @endif

            @if(session('warning'))
            <div class="bp-alert is-warning">{{ session('warning') }}</div>
            @endif

            {{-- Card Utama Tabel Peminjaman --}}
            <div class="bp-card">
                {{-- Toolbar Pencarian & Filter --}}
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

                {{-- Tab Filter Status --}}
                <div class="bp-tabs" role="tablist">
                    <button type="button" class="bp-tab active" data-tab="all" role="tab">
                        Semua <span id="count-all">{{ $stats['total'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-tab="Draft" role="tab">
                        Draft <span id="count-Draft">{{ count($serverDraftsList) }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-tab="Pending" role="tab">
                        Pending <span id="count-Pending">{{ $stats['pending'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-tab="Disetujui" role="tab">
                        Disetujui <span id="count-Disetujui">{{ $stats['approved'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-tab="Ditolak" role="tab">
                        Ditolak <span id="count-Ditolak">{{ $stats['rejected'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-tab="Perlu Revisi" role="tab">
                        Perlu Revisi <span id="count-Perlu Revisi">{{ $stats['revision'] }}</span>
                    </button>
                    <button type="button" class="bp-tab" data-tab="Dibatalkan" role="tab">
                        Dibatalkan <span id="count-Dibatalkan">{{ $stats['cancelled'] }}</span>
                    </button>
                </div>

                {{-- Kontrol Jumlah Baris Per Halaman --}}
                <div class="bp-table-top-controls {{ $allUserBookings->isEmpty() && count($serverDraftsList) === 0 ? 'is-hidden' : '' }}" id="borrowerTopControls">
                    <div class="bp-per-page">
                        <span>Tampilkan</span>
                        <div class="glass-select glass-select--perpage" data-glass-select="borrowerPerPage">
                            <input type="hidden" id="borrowerPerPage" value="10" data-glass-input>
                            <button type="button"
                                class="glass-select-trigger"
                                id="borrowerPerPageTrigger"
                                data-glass-trigger
                                data-placeholder="10"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                aria-label="Jumlah baris per halaman">
                                <span class="glass-select-value" data-glass-label>10</span>
                                <i data-lucide="chevron-down" class="glass-select-chevron"></i>
                            </button>
                            <div class="glass-select-menu" role="listbox" data-glass-menu>
                                @foreach([5, 10, 15, 25, 50, 100] as $size)
                                <button type="button"
                                    class="glass-select-option {{ $size === 10 ? 'is-selected' : '' }}"
                                    role="option"
                                    aria-selected="{{ $size === 10 ? 'true' : 'false' }}"
                                    data-value="{{ $size }}"
                                    data-name="{{ $size }}"
                                    data-search-text="{{ $size }}">
                                    <span>{{ $size }}</span>
                                    @if($size === 10)
                                    <i data-lucide="check" class="glass-check-svg"></i>
                                    @endif
                                </button>
                                @endforeach
                            </div>
                        </div>
                        <span>data</span>
                    </div>
                </div>

                {{-- Tabel Riwayat Pengajuan --}}
                <div class="bp-table-wrap">
                    <table id="borrowerBookingsTable">
                        <thead>
                            <tr>
                                <th>PENGAJUAN</th>
                                <th>{{ $isEmployee ? 'KEGIATAN & UNIT' : 'KEGIATAN & ORMAWA' }}</th>
                                <th>AUDITORIUM &amp; JADWAL</th>
                                <th>STATUS</th>
                                <th>CATATAN ADMIN</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allUserBookings as $b)
                            @php
                            $code = $formatBookingCode($b);
                            $sessionText = $formatSessionRange($b);
                            $dateText = $b->booking_date ? \Carbon\Carbon::parse($b->booking_date)->translatedFormat('d M Y') : '-';
                            $timeDisplay = substr((string) $b->start_time, 0, 5) . '–' . substr((string) $b->end_time, 0, 5);
                            $badgeClass = $statusClasses[$b->status] ?? 'st-pending';
                            $tableFeedback = $resolveTableCurrentFeedback($b);

                            $editUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.edit")
                            ? route("{$bookingRoutePrefix}.booking.edit", $b)
                            : url("/{$bookingRoutePrefix}/pengajuan/{$b->id}/edit");

                            $cancelUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.cancel")
                            ? route("{$bookingRoutePrefix}.booking.cancel", $b)
                            : url("/{$bookingRoutePrefix}/pengajuan/{$b->id}/batal");

                            $searchBlob = strtolower(
                            $code . ' ' .
                            ($b->event_name ?? '') . ' ' .
                            ($b->organization ?? '') . ' ' .
                            ($b->auditorium->name ?? '') . ' ' .
                            $dateText . ' ' .
                            ($b->status ?? '') . ' ' .
                            $tableFeedback['text']
                            );
                            @endphp

                            <tr class="borrower-booking-row"
                                data-status="{{ $b->status }}"
                                data-auditorium="{{ $b->auditorium_id }}"
                                data-date="{{ $b->booking_date ? \Carbon\Carbon::parse($b->booking_date)->format('Y-m-d') : '' }}"
                                data-code="{{ strtolower($code) }}"
                                data-search="{{ $searchBlob }}">
                                <td>
                                    <span class="bp-code">{{ $code }}</span>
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
                                    <span class="bp-primary">{{ $b->auditorium->name ?? '—' }}</span>
                                    <span class="bp-sub">{{ $dateText }} · {{ $timeDisplay }}</span>
                                </td>
                                <td>
                                    <span class="bp-status {{ $badgeClass }}">
                                        <span class="bp-status-dot"></span>
                                        <span>{{ $b->status }}</span>
                                    </span>
                                </td>
                                <td>
                                    <div class="bp-note-stack">
                                        <div class="bp-note-box {{ $tableFeedback['type'] }}">
                                            <strong>{{ $tableFeedback['title'] }}</strong>
                                            <p>{{ $tableFeedback['text'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="bp-action-row">
                                        <button type="button"
                                            class="bp-btn bp-view"
                                            data-open-drawer="{{ $b->id }}"
                                            data-booking-subtitle="{{ $code }}">
                                            <i data-lucide="eye"></i>
                                            <span>Detail</span>
                                        </button>

                                        @if($b->status === 'Perlu Revisi')
                                        <a href="{{ $editUrl }}" class="bp-btn bp-edit">
                                            <i data-lucide="pencil"></i>
                                            <span>Edit</span>
                                        </a>
                                        @endif

                                        @if($b->status === 'Pending')
                                        <button type="button"
                                            class="bp-btn bp-reject"
                                            data-cancel-url="{{ $cancelUrl }}"
                                            data-booking-code="{{ $code }}"
                                            data-event-name="{{ $b->event_name }}">
                                            <i data-lucide="x"></i>
                                            <span>Batalkan</span>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Paginasi --}}
                <div class="bp-pagination" id="borrowerPagination">
                    <span class="bp-pagination-info" id="borrowerPaginationInfo"></span>
                    <div class="bp-pagination-nav" id="borrowerPaginationNav"></div>
                </div>
            </div>

            {{-- TEMPLATE PANEL DETAIL PENGAJUAN (DISAMAKAN DENGAN LAPORAN ADMIN) --}}
            <div id="bpDrawerTemplates">
                @foreach($allUserBookings as $item)
                @php
                $itemStatusClass = $statusClasses[$item->status] ?? 'st-pending';
                $itemCode = $formatBookingCode($item);
                $itemSession = $formatSessionRange($item);
                $dateShortText = $item->booking_date ? \Carbon\Carbon::parse($item->booking_date)->translatedFormat('d M Y') : '-';
                $dateFullText = $item->booking_date ? \Carbon\Carbon::parse($item->booking_date)->translatedFormat('d F Y') : '—';
                $submittedAtFull = $item->created_at
                ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i')
                : '—';
                $submittedAtShort = $item->created_at
                ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
                : '—';

                /* Snapshot lengkap data peminjam saat submit pengajuan (fallback ke profil user) */
                $borrowerName = trim((string) (
                data_get($item, 'applicant_name')
                ?: data_get($item, 'borrower_name')
                ?: data_get($item, 'nama_peminjam')
                ?: data_get($user, 'name', '—')
                )) ?: '—';

                $borrowerEmail = trim((string) (
                data_get($item, 'applicant_email')
                ?: data_get($item, 'borrower_email')
                ?: data_get($item, 'email')
                ?: data_get($user, 'email', '—')
                )) ?: '—';

                $borrowerIdentity = trim((string) (
                data_get($item, 'nim')
                ?: data_get($item, 'nip')
                ?: data_get($item, 'nim_nip')
                ?: data_get($item, 'identity_number')
                ?: data_get($user, 'nim')
                ?: data_get($user, 'nip')
                ?: data_get($user, 'nim_nip')
                ?: data_get($user, 'identity_number', '—')
                )) ?: '—';

                $borrowerPhone = trim((string) (
                data_get($item, 'phone')
                ?: data_get($item, 'phone_number')
                ?: data_get($item, 'no_telepon')
                ?: data_get($item, 'no_hp')
                ?: $applicantPhoneDefault
                )) ?: '—';

                $borrowerFaculty = trim((string) (
                data_get($item, 'faculty')
                ?: data_get($item, 'fakultas')
                ?: data_get($item, 'unit')
                ?: data_get($item, 'unit_kerja')
                ?: data_get($user, 'faculty')
                ?: data_get($user, 'fakultas')
                ?: data_get($user, 'unit')
                ?: data_get($user, 'unit_kerja', '—')
                )) ?: '—';

                $borrowerProdi = trim((string) (
                data_get($item, 'study_program')
                ?: data_get($item, 'program_studi')
                ?: data_get($item, 'prodi')
                ?: data_get($user, 'study_program')
                ?: data_get($user, 'program_studi')
                ?: data_get($user, 'prodi', '—')
                )) ?: '—';

                $borrowerOrg = trim((string) ($item->organization ?? '')) ?: '—';

                $letterUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.letter")
                ? route("{$bookingRoutePrefix}.booking.letter", $item)
                : url("/{$bookingRoutePrefix}/pengajuan/{$item->id}/surat");

                $proposalUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.proposal")
                ? route("{$bookingRoutePrefix}.booking.proposal", $item)
                : url("/{$bookingRoutePrefix}/pengajuan/{$item->id}/proposal");

                $editUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.edit")
                ? route("{$bookingRoutePrefix}.booking.edit", $item)
                : url("/{$bookingRoutePrefix}/pengajuan/{$item->id}/edit");

                $cancelUrl = \Illuminate\Support\Facades\Route::has("{$bookingRoutePrefix}.booking.cancel")
                ? route("{$bookingRoutePrefix}.booking.cancel", $item)
                : url("/{$bookingRoutePrefix}/pengajuan/{$item->id}/batal");

                $adminNoteHistories = $collectFeedbacks($item);
                $orderedHistories = $item->relationLoaded('histories')
                ? $item->histories->sortBy([['created_at', 'asc'], ['id', 'asc']])->values()
                : collect();

                $firstHistory = $orderedHistories->first();
                $hasInitialPending = $firstHistory && strtolower(trim((string) ($firstHistory->to_status ?? ''))) === 'pending';

                $pendingTimeFormatted = ($hasInitialPending && $firstHistory->created_at)
                ? \Carbon\Carbon::parse($firstHistory->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
                : $submittedAtShort;

                $pendingNoteFormatted = ($hasInitialPending && !empty($firstHistory->note))
                ? $simplifyAutoNote((string) $firstHistory->note)
                : '';

                $adminDecisionHistories = $hasInitialPending ? $orderedHistories->slice(1)->values() : $orderedHistories;
                $isCurrentOngoing = in_array($item->status, ['Pending', 'Perlu Revisi'], true);
                $isPendingOngoing = $item->status === 'Pending' && $adminDecisionHistories->isEmpty();
                @endphp

                <template id="booking-drawer-{{ $item->id }}">
                    <div class="bp-drawer-scroll">
                        <div class="bp-drawer-summary {{ $item->status === 'Pending' ? 'is-pending' : '' }}">
                            <div class="bp-drawer-summary-top">
                                <span class="bp-code">{{ $itemCode }}</span>
                                <span class="bp-status {{ $itemStatusClass }}">
                                    <span class="bp-status-dot"></span>
                                    <span>{{ $item->status }}</span>
                                </span>
                            </div>

                            <h3>{{ $item->event_name }}</h3>
                            <p class="bp-drawer-date">{{ $dateShortText }} / {{ $itemSession }}</p>

                            <div class="bp-request-detail-list">
                                {{-- 1 Kartu Utuh Data Peminjam (Nama & NIM/NIP di atas, Email, No. Telp, Fakultas, Prodi 2x2) --}}
                                <div class="bp-request-detail-row is-full">
                                    <small>Data Peminjam</small>
                                    <strong>{{ $borrowerName }}</strong>
                                    <span class="bp-detail-secondary">{{ $borrowerIdentity }}</span>

                                    <div class="bp-applicant-meta-grid">
                                        <div class="bp-applicant-meta-item">
                                            <span>Email</span>
                                            <b class="bp-email-nowrap">{{ $borrowerEmail }}</b>
                                        </div>
                                        <div class="bp-applicant-meta-item">
                                            <span>Nomor Telepon</span>
                                            <b>{{ $borrowerPhone }}</b>
                                        </div>
                                        <div class="bp-applicant-meta-item">
                                            <span>{{ $isEmployee ? 'Fakultas / Unit Kerja' : 'Fakultas' }}</span>
                                            <b>{{ $borrowerFaculty }}</b>
                                        </div>
                                        <div class="bp-applicant-meta-item">
                                            <span>{{ $isEmployee ? 'Jabatan / Peran' : 'Program Studi' }}</span>
                                            <b>{{ $isEmployee ? 'Dosen / Tendik' : $borrowerProdi }}</b>
                                        </div>
                                    </div>
                                </div>

                                {{-- Field Terpisah Ormawa / Unit Penyelenggara --}}
                                <div class="bp-request-detail-row is-full">
                                    <small>{{ $isEmployee ? 'Unit Penyelenggara' : 'Ormawa Penyelenggara' }}</small>
                                    <strong>{{ $borrowerOrg }}</strong>
                                </div>

                                <div class="bp-request-detail-row"><small>Auditorium</small><strong>{{ $item->auditorium->name ?? '—' }}</strong></div>
                                <div class="bp-request-detail-row"><small>Nama Kegiatan</small><strong>{{ $item->event_name ?: '—' }}</strong></div>
                                <div class="bp-request-detail-row"><small>Tanggal Kegiatan</small><strong>{{ $dateFullText }}</strong></div>
                                <div class="bp-request-detail-row"><small>Sesi Peminjaman</small><strong>{{ $itemSession }}</strong></div>
                                <div class="bp-request-detail-row is-full"><small>Deskripsi Kegiatan</small>
                                    <p>{{ $item->event_description ?: 'Tidak ada deskripsi kegiatan.' }}</p>
                                </div>
                                <div class="bp-request-detail-row"><small>Nomor Surat</small><strong>{{ $item->surat_number ?: '—' }}</strong></div>
                                <div class="bp-request-detail-row"><small>Tanggal Surat</small><strong>{{ $item->surat_date ? \Carbon\Carbon::parse($item->surat_date)->translatedFormat('d F Y') : '—' }}</strong></div>
                                <div class="bp-request-detail-row is-full"><small>Tanggal Pengajuan</small><strong>{{ $submittedAtFull }}</strong></div>
                            </div>

                            <div class="bp-request-documents">
                                <div class="bp-request-document">
                                    <small>Surat Permohonan</small>
                                    @if(!empty($item->surat_path))
                                    <button type="button" data-preview-pdf="{{ $letterUrl }}" data-pdf-title="Pratinjau Surat Permohonan · {{ $itemCode }}">
                                        <i data-lucide="file-text"></i> Pratinjau surat
                                    </button>
                                    @else
                                    <span class="bp-document-empty">Belum dilampirkan</span>
                                    @endif
                                </div>
                                <div class="bp-request-document">
                                    <small>Proposal Kegiatan</small>
                                    @if(!empty($item->proposal_path))
                                    <button type="button" data-preview-pdf="{{ $proposalUrl }}" data-pdf-title="Pratinjau Proposal Kegiatan · {{ $itemCode }}">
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
                                    <strong>Riwayat Catatan Admin</strong>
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
                                        <small>{{ $submittedAtShort }}</small>
                                        <p>[Pengajuan peminjaman dikirim]</p>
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
                                $rawNote = trim((string) ($history->note ?? ''));
                                $isResubmit = $rawNote !== '' && str_contains(mb_strtolower($rawNote), 'revisi pengajuan dikirim peminjam');
                                $stepStatus = strtolower(trim((string) ($history->to_status ?? '')));
                                $cleanHistoryNote = $isResubmit
                                ? '[Revisi pengajuan dikirim peminjam]'
                                : ($rawNote !== '' ? $simplifyAutoNote($rawNote) : '');

                                if ($cleanHistoryNote === '') {
                                $cleanHistoryNote = $defaultStatusNote($history->to_status ?? null);
                                }

                                $stepClass = match (true) {
                                $isResubmit => 'is-resubmit',
                                $isLastHistory && $isCurrentOngoing => 'is-ongoing',
                                in_array($stepStatus, ['ditolak', 'rejected'], true) => 'is-rejected',
                                in_array($stepStatus, ['disetujui', 'approved', 'dibatalkan', 'cancelled', 'canceled'], true) => 'is-final',
                                default => 'is-completed',
                                };
                                @endphp
                                <div class="bp-history-step {{ $stepClass }}">
                                    <div class="bp-history-step-circle">{{ $stepNumber }}</div>
                                    <div class="bp-history-step-content">
                                        <span>{{ $isResubmit ? 'Revisi Dikirim' : ($history->to_status ?: 'Proses') }}</span>
                                        <small>{{ $history->created_at ? \Carbon\Carbon::parse($history->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i') : '—' }}</small>
                                        <p>{{ $cleanHistoryNote }}</p>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @if($item->status === 'Perlu Revisi' || $item->status === 'Pending')
                    <div class="bp-drawer-footer">
                        @if($item->status === 'Perlu Revisi')
                        <a href="{{ $editUrl }}" class="bp-btn bp-edit">
                            <i data-lucide="pencil"></i>
                            <span>Edit &amp; Kirim Revisi Pengajuan</span>
                        </a>
                        @endif
                        @if($item->status === 'Pending')
                        <button type="button"
                            class="bp-btn bp-reject"
                            data-cancel-url="{{ $cancelUrl }}"
                            data-booking-code="{{ $itemCode }}"
                            data-event-name="{{ $item->event_name }}">
                            <i data-lucide="x"></i>
                            <span>Batalkan Pengajuan</span>
                        </button>
                        @endif
                    </div>
                    @endif
                </template>
                @endforeach
            </div>
        </div>

        {{-- ==========================================================================
     FLOATING LAYERS: DRAWER DETAIL, PREVIEW PDF & MODAL KONFIRMASI
     ========================================================================== --}}
        <div class="sipadu-booking-overlay" id="bookingOverlay"></div>

        <aside class="sipadu-booking-panel" id="bookingPanel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="bookingDrawerTitle">
            <header class="sipadu-booking-panel-header">
                <div>
                    <h2 id="bookingDrawerTitle">Detail Pengajuan</h2>
                    <p id="bookingDrawerSubtitle">Informasi lengkap pengajuan, {{ $isEmployee ? 'data pegawai' : 'data mahasiswa' }}, dan riwayat catatan</p>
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

        <div class="sipadu-pdf-backdrop" id="pdfPreviewModal">
            <div class="sipadu-pdf-window" role="dialog" aria-modal="true">
                <header class="sipadu-pdf-header">
                    <strong id="sipaduPdfTitle">Pratinjau Dokumen</strong>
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

        <div class="sipadu-booking-delete-backdrop" id="sipaduCancelBackdrop" aria-hidden="true">
            <div class="sipadu-booking-delete-modal" role="dialog" aria-modal="true" aria-labelledby="sipaduCancelTitle">
                <div class="sipadu-booking-delete-icon"><i data-lucide="alert-triangle"></i></div>
                <h3 id="sipaduCancelTitle">Batalkan Pengajuan?</h3>
                <p id="sipaduCancelDesc">Pengajuan peminjaman yang dibatalkan tidak akan diproses oleh admin. Tindakan ini tidak dapat dikembalikan.</p>
                <div class="sipadu-booking-delete-target">
                    <strong id="sipaduCancelEventName">-</strong>
                    <span id="sipaduCancelCode">-</span>
                </div>
                <div class="sipadu-booking-delete-actions">
                    <button type="button" class="bp-btn secondary" id="sipaduCancelDismissBtn">Kembali</button>
                    <button type="button" class="bp-btn danger-solid" id="sipaduCancelConfirmBtn">Ya, Batalkan</button>
                </div>
            </div>
        </div>

        <script>
            /* ==========================================================================
1. PENGUNCI SCROLL HALAMAN & KONTROL PANEL DETAIL (IDENTIK LAPORAN ADMIN)
       ========================================================================== */
            let isBookingScrollLocked = false;
            let lockedWindowX = 0;
            let lockedWindowY = 0;
            let prevHtmlOverflow = '';
            let prevBodyOverflow = '';
            let prevBodyPaddingRight = '';
            let compensatedFixedBars = [];
            let lockedScrollParents = [];

            function getScrollableAncestors(el) {
                const parents = [];
                let current = el ? el.parentElement : null;
                while (current && current !== document.body && current !== document.documentElement) {
                    const style = window.getComputedStyle(current);
                    if (/(auto|scroll)/.test(style.overflowY)) {
                        const sbWidth = Math.max(0, current.offsetWidth - current.clientWidth);
                        parents.push({
                            el: current,
                            top: current.scrollTop,
                            left: current.scrollLeft,
                            prevOverflowY: current.style.overflowY,
                            prevPaddingRight: current.style.paddingRight,
                            sbWidth: sbWidth
                        });
                    }
                    current = current.parentElement;
                }
                return parents;
            }

            function getBookingFixedOrStickyBars() {
                const bars = [];
                document.querySelectorAll('header, nav, .topbar, .navbar, .panel-topbar, .app-topbar, [data-topbar]').forEach(function(el) {
                    if (el.closest('#bookingPanel, #bookingOverlay, #pdfPreviewModal, #sipaduCancelBackdrop')) return;
                    const style = window.getComputedStyle(el);
                    if (style.position === 'fixed' || style.position === 'sticky') {
                        bars.push({
                            el: el,
                            prevPaddingRight: el.style.paddingRight,
                            computedPaddingRight: parseFloat(style.paddingRight) || 0
                        });
                    }
                });
                return bars;
            }

            function getAllowedScrollContainer(target) {
                if (!(target instanceof Element)) return null;
                return target.closest('.bp-drawer-scroll, .sipadu-booking-delete-modal, .bp-history-steps');
            }

            function handleLockedBookingWheel(e) {
                if (!isBookingScrollLocked) return;
                const allowed = getAllowedScrollContainer(e.target);
                if (!allowed) {
                    e.preventDefault();
                    return;
                }
                const atTop = allowed.scrollTop <= 0 && e.deltaY < 0;
                const atBottom = Math.ceil(allowed.scrollTop + allowed.clientHeight) >= allowed.scrollHeight && e.deltaY > 0;
                if (atTop || atBottom) {
                    e.preventDefault();
                }
            }

            function handleLockedBookingTouchMove(e) {
                if (!isBookingScrollLocked) return;
                if (!getAllowedScrollContainer(e.target)) {
                    e.preventDefault();
                }
            }

            function handleLockedBookingScroll() {
                if (!isBookingScrollLocked) return;
                if (window.scrollX !== lockedWindowX || window.scrollY !== lockedWindowY) {
                    window.scrollTo({
                        left: lockedWindowX,
                        top: lockedWindowY,
                        behavior: 'instant'
                    });
                }
                lockedScrollParents.forEach(function(item) {
                    if (item.el.scrollTop !== item.top) item.el.scrollTop = item.top;
                    if (item.el.scrollLeft !== item.left) item.el.scrollLeft = item.left;
                });
            }

            function handleLockedBookingKeydown(e) {
                if (!isBookingScrollLocked) return;
                const scrollKeys = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
                if (!scrollKeys.includes(e.key)) return;
                if (getAllowedScrollContainer(e.target)) return;
                e.preventDefault();
            }

            function lockPageScroll() {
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
                    document.body.style.paddingRight = (bodyComputedPR + winScrollbarWidth) + 'px';
                    compensatedFixedBars.forEach(function(bar) {
                        bar.el.style.paddingRight = (bar.computedPaddingRight + winScrollbarWidth) + 'px';
                    });
                }

                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';

                lockedScrollParents.forEach(function(item) {
                    const computedPR = parseFloat(window.getComputedStyle(item.el).paddingRight) || 0;
                    if (item.sbWidth > 0) {
                        item.el.style.paddingRight = (computedPR + item.sbWidth) + 'px';
                    }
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
            }

            function unlockPageScroll() {
                const isPanelOpen = document.getElementById('bookingPanel')?.classList.contains('is-open');
                const isPdfOpen = document.getElementById('pdfPreviewModal')?.classList.contains('is-open');
                const isCancelOpen = document.getElementById('sipaduCancelBackdrop')?.classList.contains('is-open');
                if (isPanelOpen || isPdfOpen || isCancelOpen) return;

                if (!isBookingScrollLocked) return;
                isBookingScrollLocked = false;

                document.documentElement.style.overflow = prevHtmlOverflow;
                document.body.style.overflow = prevBodyOverflow;
                document.body.style.paddingRight = prevBodyPaddingRight;

                compensatedFixedBars.forEach(function(bar) {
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
                lockedScrollParents.forEach(function(item) {
                    item.el.removeEventListener('scroll', handleLockedBookingScroll);
                    item.el.style.overflowY = item.prevOverflowY;
                    item.el.style.paddingRight = item.prevPaddingRight;
                    item.el.scrollTop = item.top;
                });
                lockedScrollParents = [];
                document.removeEventListener('keydown', handleLockedBookingKeydown);
            }

            function openBookingDrawer(id, button) {
                const template = document.getElementById('booking-drawer-' + id);
                const overlay = document.getElementById('bookingOverlay');
                const panel = document.getElementById('bookingPanel');
                const body = document.getElementById('bookingDrawerBody');
                const subtitle = document.getElementById('bookingDrawerSubtitle');

                if (!template || !overlay || !panel || !body) return;

                if (button && typeof button.blur === 'function') {
                    button.blur();
                }

                body.innerHTML = template.innerHTML;
                const scrollArea = body.querySelector('.bp-drawer-scroll');
                if (scrollArea) {
                    scrollArea.scrollTop = 0;
                } else {
                    body.scrollTop = 0;
                }

                if (subtitle) {
                    subtitle.textContent = (button && button.dataset.bookingSubtitle) ?
                        button.dataset.bookingSubtitle :
                        'Informasi lengkap pengajuan dan riwayat keputusan';
                }

                if (window.lucide) {
                    window.lucide.createIcons();
                }

                lockPageScroll();
                overlay.classList.add('is-open');
                panel.classList.add('is-open');
                panel.focus({
                    preventScroll: true
                });
            }

            function closeBookingDrawer() {
                const overlay = document.getElementById('bookingOverlay');
                const panel = document.getElementById('bookingPanel');

                overlay?.classList.remove('is-open');
                panel?.classList.remove('is-open');
                unlockPageScroll();
            }

            function openPdfPreview(url, title) {
                const modal = document.getElementById('pdfPreviewModal');
                const frame = document.getElementById('pdfPreviewFrame');
                const titleEl = document.getElementById('sipaduPdfTitle');

                if (!url || !modal || !frame) return;

                if (document.activeElement instanceof HTMLElement) {
                    document.activeElement.blur();
                }

                if (titleEl) {
                    titleEl.textContent = title || 'Pratinjau Dokumen';
                }

                lockPageScroll();
                frame.src = url;
                modal.classList.add('is-open');
            }

            function closePdfPreview() {
                const modal = document.getElementById('pdfPreviewModal');
                const frame = document.getElementById('pdfPreviewFrame');

                modal?.classList.remove('is-open');
                if (frame) frame.src = 'about:blank';
                unlockPageScroll();
            }

            /* ==========================================================================
2. LOGIKA DRAFT, FILTER, PAGINASI & MODAL KONFIRMASI PEMINJAM
       ========================================================================== */
            (() => {
                const root = document.getElementById('borrowerBookingsRoot');
                if (!root) return;

                const CURRENT_USER_ID = root.dataset.userId || 'guest';
                const CREATE_URL = root.dataset.createUrl || '/mahasiswa/pengajuan/baru';
                const CSRF_TOKEN = root.dataset.csrfToken || '';
                const DELETE_DRAFT_TEMPLATE = root.dataset.deleteDraftTemplate || '/mahasiswa/pengajuan/draft/__DRAFT_KEY__';
                const DRAFT_STORAGE_KEY = `sipadu_booking_drafts_user_${CURRENT_USER_ID}`;
                const DELETED_DRAFT_IDS_KEY = `sipadu_deleted_draft_ids_user_${CURRENT_USER_ID}`;
                const DRAFT_TTL_MS = 7 * 24 * 60 * 60 * 1000;

                const parseJsonSafe = (raw, fallback) => {
                    try {
                        return JSON.parse(raw || '') ?? fallback;
                    } catch {
                        return fallback;
                    }
                };

                const escapeHtml = val => String(val ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');

                const getDeletedDraftIdSet = () => {
                    try {
                        const raw = JSON.parse(localStorage.getItem(DELETED_DRAFT_IDS_KEY) || '[]');
                        return new Set(Array.isArray(raw) ? raw.map(String) : []);
                    } catch {
                        return new Set();
                    }
                };

                const markDraftIdDeleted = draftId => {
                    if (!draftId) return;
                    const set = getDeletedDraftIdSet();
                    set.add(String(draftId));
                    try {
                        localStorage.setItem(DELETED_DRAFT_IDS_KEY, JSON.stringify(Array.from(set)));
                    } catch {}
                };

                const unmarkDraftIdDeleted = draftId => {
                    if (!draftId) return;
                    const set = getDeletedDraftIdSet();
                    if (!set.has(String(draftId))) return;
                    set.delete(String(draftId));
                    try {
                        localStorage.setItem(DELETED_DRAFT_IDS_KEY, JSON.stringify(Array.from(set)));
                    } catch {}
                };

                const hasAnyDraftData = draft => {
                    if (!draft || typeof draft !== 'object') return false;
                    const fields = [
                        draft.auditorium_id,
                        draft.auditorium_name,
                        draft.booking_date,
                        draft.start_time,
                        draft.end_time,
                        draft.event_name,
                        draft.organization,
                        draft.event_description,
                        draft.surat_number,
                        draft.surat_date,
                    ];
                    return fields.some(val => String(val ?? '').trim() !== '');
                };

                const deletedIdsInit = getDeletedDraftIdSet();
                const parsedServerDrafts = parseJsonSafe(root.dataset.serverDrafts, []);
                let SERVER_DRAFTS = Array.isArray(parsedServerDrafts) ?
                    parsedServerDrafts.filter(d => d?.id && hasAnyDraftData(d) && !deletedIdsInit.has(String(d.id))) : [];

                const parsedAud = parseJsonSafe(root.dataset.auditoriums, {});
                const AUDITORIUM_MAP = parsedAud && typeof parsedAud === 'object' ? parsedAud : {};

                const cancelBackdrop = document.getElementById('sipaduCancelBackdrop');
                const cancelTitleEl = document.getElementById('sipaduCancelTitle');
                const cancelDescEl = document.getElementById('sipaduCancelDesc');
                const cancelEventNameEl = document.getElementById('sipaduCancelEventName');
                const cancelCodeEl = document.getElementById('sipaduCancelCode');
                const cancelDismissBtn = document.getElementById('sipaduCancelDismissBtn');
                const cancelConfirmBtn = document.getElementById('sipaduCancelConfirmBtn');

                const draftBox = document.getElementById('borrowerDraftBox');
                const draftToggle = document.getElementById('borrowerDraftToggle');
                const draftListEl = document.getElementById('borrowerDraftList');
                const draftBoxCountEl = document.getElementById('draftBoxCount');
                const draftToggleLabelEl = document.getElementById('draftToggleLabel');

                const searchInput = document.getElementById('borrowerSearchInput');
                const clearSearchBtn = document.getElementById('clearBorrowerSearch');
                const auditoriumInput = document.getElementById('borrowerAuditoriumFilter');
                const dateInput = document.getElementById('borrowerDateFilter');
                const resetBtn = document.getElementById('resetBorrowerFilter');
                const perPageInput = document.getElementById('borrowerPerPage');
                const topControls = document.getElementById('borrowerTopControls');
                const tabs = Array.from(document.querySelectorAll('.bp-tab'));
                const tbody = document.querySelector('#borrowerBookingsTable tbody');
                const paginationWrap = document.getElementById('borrowerPagination');
                const paginationInfo = document.getElementById('borrowerPaginationInfo');
                const paginationNav = document.getElementById('borrowerPaginationNav');

                let activeTab = 'all';
                let currentPage = 1;
                let pendingCancelUrl = '';
                let pendingDeleteDraftId = '';
                let isDraftExpanded = false;

                /* Custom Glass Select */
                const allGlassSelects = Array.from(root.querySelectorAll('[data-glass-select]'));
                const glassSelectApis = {};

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
                    const selectSearch = selectEl.querySelector('[data-glass-search]');
                    const emptyEl = selectEl.querySelector('[data-glass-empty]');
                    const placeholderText = trigger?.dataset.placeholder || 'Pilih';

                    const filterOptions = () => {
                        if (!selectSearch) return;
                        const q = selectSearch.value.trim().toLowerCase();
                        let visible = 0;
                        options.forEach(opt => {
                            const hay = (opt.dataset.searchText || opt.dataset.name || opt.textContent || '').toLowerCase();
                            const match = q === '' || hay.includes(q);
                            opt.style.display = match ? '' : 'none';
                            if (match) visible++;
                        });
                        if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
                    };

                    const setValue = (val, silent = false) => {
                        const targetVal = String(val ?? '');
                        const matched = options.find(opt => opt.dataset.value === targetVal) || options[0] || null;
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
                            trigger.classList.toggle('is-placeholder', !matched || matched.dataset.value === '');
                        }

                        if (!silent) {
                            currentPage = 1;
                            applyFilters();
                        }
                    };

                    trigger?.addEventListener('click', e => {
                        e.preventDefault();
                        e.stopPropagation();
                        const willOpen = !selectEl.classList.contains('is-open');
                        closeAllGlassSelects(willOpen ? selectEl : null);
                        selectEl.classList.toggle('is-open', willOpen);
                        trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                        if (willOpen && selectSearch) {
                            selectSearch.value = '';
                            filterOptions();
                            setTimeout(() => selectSearch.focus({
                                preventScroll: true
                            }), 40);
                        }
                    });

                    selectSearch?.addEventListener('click', e => e.stopPropagation());
                    selectSearch?.addEventListener('input', filterOptions);

                    options.forEach(opt => {
                        opt.addEventListener('click', e => {
                            e.preventDefault();
                            e.stopPropagation();
                            setValue(opt.dataset.value, false);
                            selectEl.classList.remove('is-open');
                            trigger?.setAttribute('aria-expanded', 'false');
                        });
                    });

                    if (key) glassSelectApis[key] = {
                        setValue
                    };
                });

                document.addEventListener('click', () => closeAllGlassSelects(null));

                /* Manajemen & Render Draft */
                const isDraftExpired = (draft, nowMs = Date.now()) => {
                    if (!draft || typeof draft !== 'object') return true;
                    let ts = draft.updated_at ? Date.parse(String(draft.updated_at).replace(' ', 'T')) : NaN;
                    if (Number.isNaN(ts) && typeof draft.id === 'string') {
                        const m = draft.id.match(/^draft_(\d+)$/);
                        if (m) {
                            const raw = Number(m[1]);
                            ts = raw > 9999999999 ? raw : raw * 1000;
                        }
                    }
                    return Number.isNaN(ts) ? true : (nowMs - ts) > DRAFT_TTL_MS;
                };

                const getLocalDrafts = () => {
                    const nowMs = Date.now();
                    const deletedSet = getDeletedDraftIdSet();
                    try {
                        const parsed = JSON.parse(localStorage.getItem(DRAFT_STORAGE_KEY) || '[]');
                        if (!Array.isArray(parsed)) return [];
                        const valid = parsed.filter(d => d?.id && !isDraftExpired(d, nowMs) && hasAnyDraftData(d) && !deletedSet.has(String(d.id)));
                        if (valid.length !== parsed.length) {
                            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(valid));
                        }
                        return valid;
                    } catch {
                        return [];
                    }
                };

                const setLocalDrafts = list => {
                    const deletedSet = getDeletedDraftIdSet();
                    try {
                        const nonEmptyList = (Array.isArray(list) ? list : [])
                            .filter(d => d?.id && hasAnyDraftData(d) && !deletedSet.has(String(d.id)));
                        localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(nonEmptyList));
                    } catch {}
                };

                const getMergedDrafts = () => {
                    const nowMs = Date.now();
                    const deletedSet = getDeletedDraftIdSet();
                    const map = new Map();

                    (Array.isArray(SERVER_DRAFTS) ? SERVER_DRAFTS : []).forEach(sd => {
                        if (sd?.id && !isDraftExpired(sd, nowMs) && hasAnyDraftData(sd) && !deletedSet.has(String(sd.id))) {
                            map.set(String(sd.id), sd);
                        }
                    });

                    getLocalDrafts().forEach(ld => {
                        if (!ld?.id || isDraftExpired(ld, nowMs) || !hasAnyDraftData(ld) || deletedSet.has(String(ld.id))) return;
                        const key = String(ld.id);
                        const existing = map.get(key);
                        if (!existing) {
                            map.set(key, ld);
                        } else {
                            const lTs = ld.updated_at ? Date.parse(String(ld.updated_at).replace(' ', 'T')) : 0;
                            const sTs = existing.updated_at ? Date.parse(String(existing.updated_at).replace(' ', 'T')) : 0;
                            if (lTs > sTs) map.set(key, ld);
                        }
                    });

                    const valid = Array.from(map.values()).sort((a, b) => {
                        const ta = a.updated_at ? Date.parse(String(a.updated_at).replace(' ', 'T')) : 0;
                        const tb = b.updated_at ? Date.parse(String(b.updated_at).replace(' ', 'T')) : 0;
                        return tb - ta;
                    });

                    setLocalDrafts(valid);
                    return valid;
                };

                const formatDraftTime = iso => {
                    if (!iso) return 'Baru saja';
                    const d = new Date(iso);
                    if (Number.isNaN(d.getTime())) return 'Tersimpan';
                    return d.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    }) + ', ' + d.toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                    });
                };

                const formatDraftDate = isoDate => {
                    if (!isoDate) return 'Tanggal belum diisi';
                    const [y, m, day] = String(isoDate).split('-').map(Number);
                    if (!y || !m || !day) return isoDate;
                    return new Date(y, m - 1, day).toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    });
                };

                const resolveDraftCode = (draft, fallbackIdx) => {
                    const match = String(draft?.draft_code || '').trim().match(/(\d+)$/);
                    const num = match ? parseInt(match[1], 10) : (fallbackIdx + 1);
                    const safeNum = Number.isFinite(num) && num > 0 ? num : (fallbackIdx + 1);
                    return 'DRAFT-' + String(safeNum).padStart(4, '0');
                };

                const setDraftExpanded = expanded => {
                    isDraftExpanded = Boolean(expanded);
                    draftBox?.classList.toggle('is-expanded', isDraftExpanded);
                    draftToggle?.setAttribute('aria-expanded', isDraftExpanded ? 'true' : 'false');
                    if (draftToggleLabelEl) {
                        draftToggleLabelEl.textContent = isDraftExpanded ? 'Tutup Draft' : 'Lihat Draft';
                    }
                };

                const deleteBookingDraft = draftId => {
                    if (!draftId) return;
                    const targetId = String(draftId);

                    markDraftIdDeleted(targetId);
                    SERVER_DRAFTS = SERVER_DRAFTS.filter(d => String(d.id) !== targetId);
                    setLocalDrafts(getLocalDrafts().filter(d => String(d.id) !== targetId));

                    renderDraftSectionAndRows();
                    applyFilters();

                    if (CSRF_TOKEN && navigator.onLine) {
                        const delUrl = DELETE_DRAFT_TEMPLATE.replace('__DRAFT_KEY__', encodeURIComponent(targetId));
                        fetch(delUrl, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                            },
                            keepalive: true,
                        }).then(res => {
                            if (res.ok) unmarkDraftIdDeleted(targetId);
                        }).catch(() => {});
                    }
                };

                const renderDraftSectionAndRows = () => {
                    const drafts = getMergedDrafts();
                    if (draftBoxCountEl) draftBoxCountEl.textContent = String(drafts.length);
                    const tabDraftCountEl = document.getElementById('count-Draft');
                    if (tabDraftCountEl) tabDraftCountEl.textContent = String(drafts.length);

                    tbody?.querySelectorAll('.borrower-draft-table-row').forEach(el => el.remove());

                    if (!drafts.length) {
                        draftBox?.classList.remove('has-drafts');
                        setDraftExpanded(false);
                        if (draftListEl) draftListEl.innerHTML = '';
                        return;
                    }

                    draftBox?.classList.add('has-drafts');

                    const orderedForCode = [...drafts].reverse();
                    const codeById = new Map();
                    orderedForCode.forEach((d, i) => {
                        codeById.set(String(d.id), resolveDraftCode(d, i));
                    });

                    const mapDraftViewData = (d, idx) => {
                        const id = String(d.id);
                        const draftCode = codeById.get(id) || resolveDraftCode(d, idx);
                        const audName = (d.auditorium_id ? AUDITORIUM_MAP[d.auditorium_id] : '') || d.auditorium_name || 'Auditorium belum dipilih';
                        const title = (d.event_name || '').trim() || 'Pengajuan Belum Berjudul';
                        const dateLabel = d.booking_date ? formatDraftDate(d.booking_date) : 'Tanggal belum diisi';
                        const sessionPart = (d.start_time && d.end_time) ? ` · ${d.start_time}–${d.end_time}` : '';
                        const continueUrl = `${CREATE_URL}${CREATE_URL.includes('?') ? '&' : '?'}draft_id=${encodeURIComponent(id)}`;
                        const draftMeta = `${draftCode} · ${audName} (${dateLabel}${sessionPart})`;

                        return {
                            id,
                            draftCode,
                            audName,
                            title,
                            dateLabel,
                            sessionPart,
                            continueUrl,
                            draftMeta
                        };
                    };

                    if (draftListEl) {
                        draftListEl.innerHTML = drafts.map((d, idx) => {
                            const {
                                id,
                                draftCode,
                                audName,
                                title,
                                dateLabel,
                                sessionPart,
                                continueUrl,
                                draftMeta
                            } = mapDraftViewData(d, idx);
                            return `
                <div class="bp-draft-item" data-draft-id="${escapeHtml(id)}">
                    <div>
                        <div class="bp-draft-item-top">
                            <span class="bp-status st-draft">
                                <span class="bp-status-dot"></span>
                                <span>Draft Otomatis</span>
                            </span>
                            <span class="bp-code">${escapeHtml(draftCode)}</span>
                        </div>
                        <h3 class="bp-draft-item-title">${escapeHtml(title)}</h3>
                        <div class="bp-draft-item-meta">
                            <div>${escapeHtml(audName)}</div>
                            <div>${escapeHtml(dateLabel + sessionPart)}</div>
                        </div>
                    </div>
                    <div class="bp-draft-item-footer">
                        <span class="bp-draft-time">Disimpan ${escapeHtml(formatDraftTime(d.updated_at))}</span>
                        <div class="bp-draft-actions">
                            <a href="${escapeHtml(continueUrl)}" class="bp-btn bp-btn-continue">Lanjutkan</a>
                            <button type="button"
                                class="bp-btn bp-btn-draft-del js-open-delete-draft"
                                data-draft-id="${escapeHtml(id)}"
                                data-draft-title="${escapeHtml(title)}"
                                data-draft-meta="${escapeHtml(draftMeta)}"
                                title="Hapus draft">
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
                        drafts.forEach((d, idx) => {
                            const {
                                id,
                                draftCode,
                                audName,
                                title,
                                sessionPart,
                                continueUrl,
                                draftMeta
                            } = mapDraftViewData(d, idx);
                            const rawDateText = d.booking_date ? formatDraftDate(d.booking_date) : '-';
                            const searchBlob = [draftCode, title, d.organization || '', audName, rawDateText, 'draft'].join(' ').toLowerCase();

                            const tr = document.createElement('tr');
                            tr.className = 'borrower-booking-row borrower-draft-table-row';
                            tr.dataset.status = 'Draft';
                            tr.dataset.auditorium = d.auditorium_id || '';
                            tr.dataset.date = d.booking_date || '';
                            tr.dataset.code = draftCode.toLowerCase();
                            tr.dataset.search = searchBlob;

                            tr.innerHTML = `
                <td>
                    <span class="bp-code">${escapeHtml(draftCode)}</span>
                    <span class="bp-sub">${escapeHtml(formatDraftTime(d.updated_at))}</span>
                </td>
                <td>
                    <span class="bp-primary">${escapeHtml(title)}</span>
                    ${d.organization ? `<span class="bp-sub">${escapeHtml(d.organization)}</span>` : ''}
                </td>
                <td>
                    <span class="bp-primary">${escapeHtml(audName)}</span>
                    <span class="bp-sub">${escapeHtml(rawDateText + sessionPart)}</span>
                </td>
                <td>
                    <span class="bp-status st-draft">
                        <span class="bp-status-dot"></span>
                        <span>Draft</span>
                    </span>
                </td>
                <td><span class="bp-sub">[Draft tersimpan]</span></td>
                <td>
                    <div class="bp-action-row">
                        <a href="${escapeHtml(continueUrl)}" class="bp-btn bp-view">
                            <i data-lucide="edit-3"></i>
                            <span>Lanjutkan</span>
                        </a>
                        <button type="button"
                            class="bp-btn bp-reject js-open-delete-draft"
                            data-draft-id="${escapeHtml(id)}"
                            data-draft-title="${escapeHtml(title)}"
                            data-draft-meta="${escapeHtml(draftMeta)}">
                            <i data-lucide="trash-2"></i>
                            <span>Hapus</span>
                        </button>
                    </div>
                </td>
            `;
                            fragment.appendChild(tr);
                        });
                        tbody.prepend(fragment);
                    }

                    window.lucide?.createIcons();
                };

                window.handleBorrowerBookingCreate = (event, href) => {
                    if (event) event.preventDefault();
                    const baseCreateUrl = href || CREATE_URL;
                    window.location.href = `${baseCreateUrl}${baseCreateUrl.includes('?') ? '&' : '?'}new_draft=1`;
                    return false;
                };

                draftToggle?.addEventListener('click', () => setDraftExpanded(!isDraftExpanded));
                renderDraftSectionAndRows();

                /* Filter & Paginasi */
                const getAllTableRows = () => Array.from(tbody?.querySelectorAll('tr.borrower-booking-row') || []);

                const updateTabCounts = () => {
                    const q = (searchInput?.value || '').trim().toLowerCase();
                    const aud = auditoriumInput?.value || '';
                    const dt = dateInput?.value || '';

                    const counts = {
                        all: 0,
                        Draft: 0,
                        Pending: 0,
                        Disetujui: 0,
                        'Perlu Revisi': 0,
                        Ditolak: 0,
                        Dibatalkan: 0,
                    };

                    getAllTableRows().forEach(tr => {
                        const matchSearch = !q || (tr.dataset.search || '').includes(q);
                        const matchAud = !aud || tr.dataset.auditorium === aud;
                        const matchDate = !dt || tr.dataset.date === dt;

                        if (matchSearch && matchAud && matchDate) {
                            const st = tr.dataset.status;
                            if (st !== 'Draft') counts.all++;
                            if (Object.prototype.hasOwnProperty.call(counts, st)) counts[st]++;
                        }
                    });

                    Object.entries(counts).forEach(([key, val]) => {
                        const el = document.getElementById(`count-${key}`);
                        if (el) el.textContent = val;
                    });
                };

                const getMatchingRows = () => {
                    const q = (searchInput?.value || '').trim().toLowerCase();
                    const aud = auditoriumInput?.value || '';
                    const dt = dateInput?.value || '';

                    return getAllTableRows().filter(tr => {
                        const matchTab = activeTab === 'all' ? true : tr.dataset.status === activeTab;
                        const matchSearch = !q || (tr.dataset.search || '').includes(q);
                        const matchAud = !aud || tr.dataset.auditorium === aud;
                        const matchDate = !dt || tr.dataset.date === dt;
                        return matchTab && matchSearch && matchAud && matchDate;
                    });
                };

                const buildPaginationPages = (totalPages, page) => {
                    if (totalPages <= 5) {
                        return Array.from({
                            length: Math.max(1, totalPages)
                        }, (_, i) => i + 1);
                    }
                    const pages = [1];
                    if (page > 3) pages.push('...');
                    const start = page <= 3 ? 2 : Math.max(2, page - 1);
                    const end = page <= 3 ? 3 : Math.min(totalPages - 1, page + 1);
                    for (let p = start; p <= end; p++) pages.push(p);
                    if (page < totalPages - 2) pages.push('...');
                    pages.push(totalPages);
                    return pages;
                };

                const renderPagination = (totalFiltered, perPage, page) => {
                    if (!paginationWrap || !paginationInfo || !paginationNav) return;

                    if (totalFiltered === 0) {
                        paginationWrap.style.display = 'none';
                        paginationInfo.textContent = '';
                        paginationNav.innerHTML = '';
                        return;
                    }

                    const totalPages = Math.max(1, Math.ceil(totalFiltered / perPage));
                    const safePage = Math.min(Math.max(1, page), totalPages);
                    const startIdx = (safePage - 1) * perPage;
                    const endIdx = Math.min(startIdx + perPage, totalFiltered);

                    paginationWrap.style.display = 'flex';
                    paginationInfo.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${totalFiltered} data`;

                    let html = '';
                    if (safePage <= 1) {
                        html += `<button type="button" class="bp-page-btn is-disabled" disabled aria-label="Halaman sebelumnya"><i data-lucide="chevron-left"></i></button>`;
                    } else {
                        html += `<button type="button" class="bp-page-btn" data-page="${safePage - 1}" aria-label="Halaman sebelumnya"><i data-lucide="chevron-left"></i></button>`;
                    }

                    buildPaginationPages(totalPages, safePage).forEach(p => {
                        if (p === '...') {
                            html += `<span class="bp-page-btn is-dots" aria-hidden="true">...</span>`;
                        } else if (p === safePage) {
                            html += `<button type="button" class="bp-page-btn is-active" aria-current="page">${p}</button>`;
                        } else {
                            html += `<button type="button" class="bp-page-btn" data-page="${p}">${p}</button>`;
                        }
                    });

                    if (safePage >= totalPages) {
                        html += `<button type="button" class="bp-page-btn is-disabled" disabled aria-label="Halaman berikutnya"><i data-lucide="chevron-right"></i></button>`;
                    } else {
                        html += `<button type="button" class="bp-page-btn" data-page="${safePage + 1}" aria-label="Halaman berikutnya"><i data-lucide="chevron-right"></i></button>`;
                    }

                    paginationNav.innerHTML = html;
                    window.lucide?.createIcons();
                };

                const applyFilters = () => {
                    updateTabCounts();

                    const allRows = getAllTableRows();
                    const matching = getMatchingRows();
                    const perPage = Math.max(1, parseInt(perPageInput?.value || '10', 10) || 10);
                    const totalPages = Math.max(1, Math.ceil(matching.length / perPage));
                    if (currentPage > totalPages) currentPage = totalPages;

                    const startIdx = (currentPage - 1) * perPage;
                    const endIdx = startIdx + perPage;
                    const visibleSet = new Set(matching.slice(startIdx, endIdx));

                    allRows.forEach(tr => {
                        tr.style.display = visibleSet.has(tr) ? '' : 'none';
                    });

                    tbody?.querySelectorAll('.bp-dynamic-empty-row').forEach(el => el.remove());

                    if (matching.length === 0) {
                        const q = (searchInput?.value || '').trim();
                        const aud = (auditoriumInput?.value || '').trim();
                        const dt = (dateInput?.value || '').trim();
                        const hasFilter = Boolean(q || aud || dt);

                        let emptySubHtml = 'Klik tombol <strong>Ajukan Peminjaman</strong> untuk membuat pengajuan baru.';
                        if (hasFilter) {
                            emptySubHtml = activeTab !== 'all' ?
                                `Belum ada data peminjaman pada tab ${escapeHtml(activeTab)} yang sesuai filter.` :
                                'Belum ada data peminjaman yang sesuai filter.';
                        } else if (activeTab !== 'all') {
                            emptySubHtml = `Belum ada data peminjaman pada tab ${escapeHtml(activeTab)}.`;
                        }

                        const emptyTr = document.createElement('tr');
                        emptyTr.className = 'bp-dynamic-empty-row';
                        emptyTr.innerHTML = `
                    <td colspan="6" class="bp-empty-cell">
                        <div class="bp-empty">
                            <div class="bp-empty-icon"><i data-lucide="inbox"></i></div>
                            <strong>Belum ada data peminjaman</strong>
                            <div class="bp-empty-sub">${emptySubHtml}</div>
                        </div>
                    </td>
                `;
                        tbody?.appendChild(emptyTr);
                        window.lucide?.createIcons();
                    }

                    if (topControls) {
                        topControls.classList.toggle('is-hidden', allRows.length === 0);
                        topControls.style.display = allRows.length > 0 ? 'flex' : 'none';
                    }

                    renderPagination(matching.length, perPage, currentPage);
                };

                const syncClearSearchBtn = () => {
                    clearSearchBtn?.classList.toggle('show', Boolean((searchInput?.value || '').trim().length > 0));
                };

                /* Modal Konfirmasi Batal / Hapus Draft */
                const openDeleteDraftModal = (draftId, title, meta) => {
                    if (!draftId || !cancelBackdrop) return;
                    closeBookingDrawer();
                    pendingCancelUrl = '';
                    pendingDeleteDraftId = draftId;
                    if (cancelTitleEl) cancelTitleEl.textContent = 'Hapus Draft Pengajuan?';
                    if (cancelDescEl) cancelDescEl.textContent = 'Tindakan ini bersifat permanen dan data draft tidak dapat dipulihkan setelah dihapus.';
                    if (cancelEventNameEl) cancelEventNameEl.textContent = title || 'Draft Pengajuan';
                    if (cancelCodeEl) cancelCodeEl.textContent = meta || '-';
                    if (cancelConfirmBtn) cancelConfirmBtn.textContent = 'Ya, Hapus';
                    lockPageScroll();
                    cancelBackdrop.classList.add('is-open');
                    cancelBackdrop.setAttribute('aria-hidden', 'false');
                };

                const openCancelModal = (url, code, eventName) => {
                    if (!url || !cancelBackdrop) return;
                    closeBookingDrawer();
                    pendingDeleteDraftId = '';
                    pendingCancelUrl = url;
                    if (cancelTitleEl) cancelTitleEl.textContent = 'Batalkan Pengajuan?';
                    if (cancelDescEl) cancelDescEl.textContent = 'Pengajuan peminjaman yang dibatalkan tidak akan diproses oleh admin. Tindakan ini tidak dapat dikembalikan.';
                    if (cancelEventNameEl) cancelEventNameEl.textContent = eventName || '-';
                    if (cancelCodeEl) cancelCodeEl.textContent = code || '-';
                    if (cancelConfirmBtn) cancelConfirmBtn.textContent = 'Ya, Batalkan';
                    lockPageScroll();
                    cancelBackdrop.classList.add('is-open');
                    cancelBackdrop.setAttribute('aria-hidden', 'false');
                };

                const closeCancelModal = () => {
                    if (!cancelBackdrop) return;
                    cancelBackdrop.classList.remove('is-open');
                    cancelBackdrop.setAttribute('aria-hidden', 'true');
                    pendingCancelUrl = '';
                    pendingDeleteDraftId = '';
                    unlockPageScroll();
                };

                /* Event Listeners Filter & Modal */
                searchInput?.addEventListener('input', () => {
                    syncClearSearchBtn();
                    currentPage = 1;
                    applyFilters();
                });

                clearSearchBtn?.addEventListener('click', () => {
                    if (!searchInput) return;
                    searchInput.value = '';
                    syncClearSearchBtn();
                    currentPage = 1;
                    applyFilters();
                    searchInput.focus({
                        preventScroll: true
                    });
                });

                dateInput?.addEventListener('click', function() {
                    if (typeof this.showPicker === 'function') {
                        try {
                            this.showPicker();
                        } catch {}
                    }
                });

                dateInput?.addEventListener('change', () => {
                    currentPage = 1;
                    applyFilters();
                });

                resetBtn?.addEventListener('click', () => {
                    if (searchInput) searchInput.value = '';
                    syncClearSearchBtn();
                    glassSelectApis.auditoriumFilter?.setValue('', true);
                    if (dateInput) dateInput.value = '';
                    activeTab = 'all';
                    tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === 'all'));
                    document.querySelectorAll('.borrower-booking-row.is-deep-linked')
                        .forEach(tr => tr.classList.remove('is-deep-linked'));
                    currentPage = 1;
                    applyFilters();
                });

                tabs.forEach(tab => {
                    tab.addEventListener('click', () => {
                        tabs.forEach(t => t.classList.remove('active'));
                        tab.classList.add('active');
                        activeTab = tab.dataset.tab || 'all';
                        currentPage = 1;
                        applyFilters();
                    });
                });

                paginationNav?.addEventListener('click', e => {
                    const btn = e.target.closest('button[data-page]');
                    if (!btn || btn.disabled || btn.classList.contains('is-disabled')) return;
                    const nextPage = parseInt(btn.dataset.page || '1', 10);
                    if (Number.isFinite(nextPage) && nextPage >= 1 && nextPage !== currentPage) {
                        currentPage = nextPage;
                        applyFilters();
                    }
                });

                cancelDismissBtn?.addEventListener('click', closeCancelModal);
                cancelBackdrop?.addEventListener('click', e => {
                    if (e.target === cancelBackdrop) closeCancelModal();
                });

                cancelConfirmBtn?.addEventListener('click', () => {
                    if (pendingDeleteDraftId) {
                        const draftIdToDelete = pendingDeleteDraftId;
                        closeCancelModal();
                        deleteBookingDraft(draftIdToDelete);
                        return;
                    }

                    if (!pendingCancelUrl) return;
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = pendingCancelUrl;
                    form.style.display = 'none';

                    if (CSRF_TOKEN) {
                        const tokenInput = document.createElement('input');
                        tokenInput.type = 'hidden';
                        tokenInput.name = '_token';
                        tokenInput.value = CSRF_TOKEN;
                        form.appendChild(tokenInput);
                    }

                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'PATCH';
                    form.appendChild(methodInput);

                    document.body.appendChild(form);
                    form.submit();
                });

                window.addEventListener('storage', e => {
                    if (e.key === DRAFT_STORAGE_KEY || e.key === DELETED_DRAFT_IDS_KEY) {
                        const deletedSet = getDeletedDraftIdSet();
                        SERVER_DRAFTS = SERVER_DRAFTS.filter(d => d?.id && !deletedSet.has(String(d.id)));
                        renderDraftSectionAndRows();
                        applyFilters();
                    }
                });

                /* Global Click & Escape Handler (Identik Laporan Admin) */
                document.addEventListener('DOMContentLoaded', function() {
                    ['bookingOverlay', 'bookingPanel', 'pdfPreviewModal', 'sipaduCancelBackdrop'].forEach(function(id) {
                        const el = document.getElementById(id);
                        if (el && el.parentElement !== document.body) {
                            document.body.appendChild(el);
                        }
                    });

                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                });

                document.addEventListener('click', function(event) {
                    const detailButton = event.target.closest('[data-open-drawer]');
                    if (detailButton) {
                        openBookingDrawer(detailButton.dataset.openDrawer, detailButton);
                        return;
                    }

                    const pdfButton = event.target.closest('[data-preview-pdf]');
                    if (pdfButton) {
                        openPdfPreview(pdfButton.dataset.previewPdf, pdfButton.dataset.pdfTitle);
                        return;
                    }

                    if (event.target.closest('#closeBookingDrawer')) {
                        closeBookingDrawer();
                        return;
                    }

                    if (event.target.closest('#closePdfPreview')) {
                        closePdfPreview();
                        return;
                    }

                    const cancelBtn = event.target.closest('[data-cancel-url]');
                    if (cancelBtn) {
                        openCancelModal(
                            cancelBtn.dataset.cancelUrl,
                            cancelBtn.dataset.bookingCode,
                            cancelBtn.dataset.eventName
                        );
                        return;
                    }

                    const deleteDraftBtn = event.target.closest('.js-open-delete-draft');
                    if (deleteDraftBtn) {
                        event.preventDefault();
                        openDeleteDraftModal(
                            deleteDraftBtn.dataset.draftId,
                            deleteDraftBtn.dataset.draftTitle,
                            deleteDraftBtn.dataset.draftMeta
                        );
                        return;
                    }

                    if (event.target.id === 'bookingOverlay') {
                        closeBookingDrawer();
                    }

                    if (event.target.id === 'pdfPreviewModal') {
                        closePdfPreview();
                    }
                });

                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        if (cancelBackdrop?.classList.contains('is-open')) {
                            closeCancelModal();
                            return;
                        }
                        if (document.getElementById('pdfPreviewModal')?.classList.contains('is-open')) {
                            closePdfPreview();
                            return;
                        }
                        if (document.getElementById('bookingPanel')?.classList.contains('is-open')) {
                            closeBookingDrawer();
                            return;
                        }
                        closeAllGlassSelects(null);
                    }
                });

                /* Inisialisasi Awal & Deep-Link Pencarian */
                syncClearSearchBtn();
                applyFilters();

                const targetSearch = (searchInput?.value || '').trim().toLowerCase();
                if (targetSearch) {
                    const matchedRows = getMatchingRows();
                    const matchedRow = matchedRows.find(
                        tr => (tr.dataset.code || '').includes(targetSearch) || (tr.dataset.search || '').includes(targetSearch)
                    );
                    if (matchedRow) {
                        const perPage = Math.max(1, parseInt(perPageInput?.value || '10', 10) || 10);
                        const rowIndex = matchedRows.indexOf(matchedRow);
                        if (rowIndex >= 0) {
                            currentPage = Math.floor(rowIndex / perPage) + 1;
                            applyFilters();
                        }
                        matchedRow.classList.add('is-deep-linked');
                        matchedRow.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center',
                        });
                    }
                }
            })();
        </script>
        @endsection
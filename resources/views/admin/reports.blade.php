@extends('layouts.panel')

@section('panel')
@php
$isReport = true;
$statusOptions = [
'Disetujui' => 'Disetujui',
'Ditolak' => 'Ditolak',
'Perlu Revisi' => 'Perlu Revisi',
'Dibatalkan' => 'Dibatalkan',
];

$statusClasses = [
'Pending' => 'st-pending',
'Disetujui' => 'st-approved',
'Ditolak' => 'st-rejected',
'Perlu Revisi' => 'st-revision',
'Dibatalkan' => 'st-cancelled',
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

        $drawerItems = $bookings->getCollection()
        ->concat($extraDrawerBookings ?? collect())
        ->where('status', '!=', 'Pending')
        ->unique('id');

        $activeStatus = request('status') && request('status') !== 'Pending' ? request('status') : '';
        @endphp

        <style>
            .booking-page,
            .booking-page *,
            .booking-page *::before,
            .booking-page *::after,
            .sipadu-booking-panel,
            .sipadu-booking-panel *,
            .sipadu-booking-modal,
            .sipadu-booking-modal *,
            .sipadu-pdf-window,
            .sipadu-pdf-window * {
                box-sizing: border-box;
                font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            }

            .booking-page {
                --bp-ink: #163626;
                --bp-muted: #4c6456;
                --bp-subtle: #64786c;
                --bp-line: rgba(22, 54, 38, .09);
                --bp-green: #1f7a49;
                --bp-green-mid: #237c4d;
                --bp-ease: cubic-bezier(.22, 1, .36, 1);
                --bp-glass-bg: linear-gradient(145deg,
                        rgba(255, 255, 255, .68) 0%,
                        rgba(255, 255, 255, .42) 100%);
                --bp-glass-border: 1px solid rgba(255, 255, 255, .55);
                --bp-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
                color: var(--bp-ink);
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }

            .booking-page button,
            .booking-page input,
            .booking-page select,
            .booking-page textarea,
            .sipadu-booking-panel button,
            .sipadu-booking-panel input,
            .sipadu-booking-panel select,
            .sipadu-booking-panel textarea,
            .sipadu-booking-modal button,
            .sipadu-booking-modal input,
            .sipadu-booking-modal select,
            .sipadu-booking-modal textarea,
            .sipadu-pdf-window button {
                font-family: inherit;
            }

            .booking-page svg {
                max-width: 100%;
                max-height: 100%;
            }

            /* PAGE HEADER */
            .booking-page .bp-heading {
                display: flex;
                justify-content: space-between;
                align-items: flex-end;
                gap: 18px;
                margin: 0 0 22px;
                min-width: 0;
            }

            .booking-page .bp-heading h1 {
                font-size: 25px;
                font-weight: 800;
                letter-spacing: -.03em;
                margin: 0;
                color: var(--bp-ink);
                line-height: 1.2;
            }

            .booking-page .bp-heading p {
                margin: 6px 0 0;
                color: var(--bp-muted);
                font-size: 13px;
                line-height: 1.55;
            }

            /* KONTAINER RENTANG TANGGAL, RESET & UNDUH FILE */
            .booking-page .reports-top-bar {
                background: var(--bp-glass-bg);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                border: var(--bp-glass-border);
                box-shadow: var(--bp-glass-shadow);
                border-radius: 16px;
                padding: 16px 18px;
                margin-bottom: 18px;
                display: flex;
                align-items: flex-end;
                justify-content: space-between;
                gap: 14px;
                flex-wrap: wrap;
                min-width: 0;
            }

            .booking-page .reports-date-controls {
                display: flex;
                align-items: flex-end;
                gap: 12px;
                flex-wrap: wrap;
                flex: 1 1 auto;
                min-width: 0;
            }

            .booking-page .reports-date-field {
                display: flex;
                flex-direction: column;
                gap: 5px;
                flex: 0 0 176px;
                min-width: 0;
            }

            .booking-page .reports-date-field label {
                font-size: 10.5px;
                font-weight: 700;
                color: var(--bp-muted);
                padding-left: 2px;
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
                width: 100%;
                min-width: 0;
                transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
            }

            .booking-page .bp-filter:focus,
            .booking-page .reports-search-field input:focus {
                background: #fff;
                border-color: var(--bp-green);
                box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
                outline: none;
            }

            .booking-page .bp-reset-btn {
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
                cursor: pointer;
                transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
            }

            .booking-page .bp-reset-btn svg {
                width: 14px;
                height: 14px;
                flex-shrink: 0;
            }

            .booking-page .bp-reset-btn:hover {
                background: #ffffff;
                border-color: rgba(31, 122, 73, .32);
                color: var(--bp-green);
                transform: translateY(-1px);
            }

            .booking-page .reports-download-actions {
                display: flex;
                align-items: center;
                gap: 10px;
                flex-shrink: 0;
                flex-wrap: wrap;
            }

            .booking-page .bp-download-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                height: 40px;
                padding: 0 15px;
                border-radius: 12px;
                background: #1f7a49;
                color: #ffffff !important;
                font-size: 12.5px;
                font-weight: 700;
                text-decoration: none !important;
                border: 1px solid rgba(255, 255, 255, .28);
                box-shadow: none;
                white-space: nowrap;
                flex-shrink: 0;
                transition: background .18s ease, transform .18s ease;
            }

            .booking-page .bp-download-btn:hover {
                background: #176139;
                transform: translateY(-1px);
            }

            .booking-page .bp-download-btn svg {
                width: 15px;
                height: 15px;
                flex-shrink: 0;
            }

            .booking-page .reports-download-actions .reports-pdf-btn {
                background: #b83232;
            }

            .booking-page .reports-download-actions .reports-pdf-btn:hover {
                background: #992727;
            }

            /* ALERT BANNERS */
            .booking-page .bp-alert {
                border-radius: 14px;
                padding: 13px 16px;
                margin-bottom: 16px;
                font-size: 12.5px;
            }

            .booking-page .bp-alert.is-error {
                background: rgba(254, 226, 226, .88);
                color: #991b1b;
                border: 1px solid rgba(248, 113, 113, .35);
            }

            .booking-page .bp-alert.is-success {
                background: rgba(220, 252, 231, .88);
                color: #166534;
                border: 1px solid rgba(74, 222, 128, .35);
                font-weight: 600;
            }

            /* MAIN TABLE CARD */
            .booking-page .bp-card {
                background: var(--bp-glass-bg);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                border: var(--bp-glass-border);
                box-shadow: var(--bp-glass-shadow);
                border-radius: 16px;
                overflow: hidden;
                min-width: 0;
                max-width: 100%;
            }

            .booking-page #resetBookingFilter,
            .booking-page .reports-inline-reset {
                border: 1px solid rgba(31, 122, 73, .24);
                background: rgba(255, 255, 255, .88);
                color: #1f7a49;
            }

            .booking-page #resetBookingFilter svg,
            .booking-page #resetBookingFilter span,
            .booking-page .reports-inline-reset svg,
            .booking-page .reports-inline-reset span {
                color: #1f7a49;
            }

            .booking-page #resetBookingFilter:hover,
            .booking-page .reports-inline-reset:hover {
                background: #fff;
                border-color: rgba(31, 122, 73, .32);
                color: #1f7a49;
                transform: translateY(-1px);
            }

            /* TOOLBAR SEARCHBAR & TANGGAL DI DALAM CARD */
            .booking-page .reports-filter-toolbar {
                padding: 16px 18px;
                display: flex;
                align-items: center;
                gap: 12px;
                flex-wrap: wrap;
                border-bottom: 1px solid var(--bp-line);
                background: rgba(255, 255, 255, .25);
                min-width: 0;
            }

            .booking-page .reports-search-field {
                position: relative;
                flex: 1 1 280px;
                min-width: 0;
            }

            .booking-page .reports-inline-date-field {
                flex: 0 0 185px;
                min-width: 0;
            }

            .booking-page .reports-inline-date-field .bp-filter {
                cursor: pointer;
            }

            .booking-page .reports-search-input-wrap {
                position: relative;
            }

            .booking-page .reports-search-field input {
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
                transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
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
                box-shadow: none !important;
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

            /* STATUS FILTER TABS */
            .booking-page .bp-tabs {
                position: relative;
                display: flex;
                align-items: center;
                gap: 8px;
                overflow-x: auto;
                padding: 0 18px;
                border-bottom: 1px solid rgba(22, 54, 38, .12);
                background: rgba(255, 255, 255, .18);
                scrollbar-width: none;
                -webkit-overflow-scrolling: touch;
            }

            .booking-page .bp-tabs::-webkit-scrollbar {
                display: none;
            }

            .booking-page .bp-tab-indicator {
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

            .booking-page .bp-tab {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
                padding: 14px 16px;
                margin: 0;
                border: 0 !important;
                border-bottom: 2.5px solid transparent !important;
                border-radius: 0 !important;
                background: transparent !important;
                box-shadow: none !important;
                font-size: 13px;
                font-weight: 500;
                color: var(--bp-muted) !important;
                white-space: nowrap;
                flex-shrink: 0;
                text-decoration: none;
                cursor: pointer;
                transition: color .22s ease, opacity .2s ease;
            }

            .booking-page .bp-tab:hover:not(.active) {
                background: transparent !important;
                color: var(--bp-ink) !important;
                transform: none !important;
            }

            .booking-page .bp-tab.active {
                background: transparent !important;
                color: var(--bp-ink) !important;
                font-weight: 700;
                border-bottom-color: transparent !important;
            }

            .booking-page .bp-tabs:not(.has-indicator) .bp-tab.active {
                border-bottom: 2.5px solid #237c4d !important;
            }

            .booking-page .bp-tab span {
                font-size: 12px;
                font-weight: 600;
                color: var(--bp-subtle);
                transition: color .22s ease;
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

            @keyframes bpTableSmoothIn {
                from {
                    opacity: 0;
                    transform: translateY(4px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .booking-page tbody.is-switching {
                animation: bpTableSmoothIn .24s cubic-bezier(.22, 1, .36, 1);
            }

            .booking-page .bp-table-top-controls {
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

            /* WRAPPER TABEL */
            .booking-page .bp-table-wrap {
                width: 100%;
                min-width: 0;
                max-width: 100%;
                overflow-x: auto;
                overflow-y: visible;
                -webkit-overflow-scrolling: touch;
                scrollbar-gutter: stable;
            }

            .booking-page table {
                width: 100%;
                min-width: 960px;
                border-collapse: collapse;
                table-layout: fixed;
                font-size: 13px;
            }

            .booking-page th {
                padding: 13px 16px;
                text-align: left;
                background: rgba(255, 255, 255, .44);
                border-bottom: 1px solid var(--bp-line);
                font-size: 10.5px;
                font-weight: 800;
                letter-spacing: .07em;
                text-transform: uppercase;
                color: var(--bp-muted);
                white-space: nowrap;
            }

            .booking-page td {
                padding: 14px 16px;
                border-bottom: 1px solid rgba(22, 54, 38, .06);
                vertical-align: middle;
                font-size: 12.5px;
                line-height: 1.5;
                color: var(--bp-ink);
                overflow-wrap: break-word;
                transition: background .18s ease;
            }

            .booking-page th:nth-child(1),
            .booking-page td:nth-child(1) {
                width: 24%;
            }

            .booking-page th:nth-child(2),
            .booking-page td:nth-child(2) {
                width: 20%;
            }

            .booking-page th:nth-child(3),
            .booking-page td:nth-child(3) {
                width: 24%;
            }

            .booking-page th:nth-child(4),
            .booking-page td:nth-child(4) {
                width: 16%;
                text-align: left;
                white-space: nowrap;
            }

            .booking-page th:last-child,
            .booking-page td:last-child {
                width: 16%;
                white-space: nowrap;
                text-align: left;
                padding: 14px 16px;
            }

            .booking-page td.bp-empty-cell {
                text-align: center !important;
                white-space: nowrap !important;
                padding: 16px;
            }

            .booking-page tbody tr:hover td {
                background: rgba(255, 255, 255, .52);
            }

            .booking-page tbody tr:last-child td {
                border-bottom: 0;
            }

            .booking-page .bp-code,
            .sipadu-booking-panel .bp-code {
                font-size: 11px;
                font-weight: 800;
                color: #1f7a49;
                letter-spacing: .02em;
            }

            .booking-page .bp-primary {
                font-weight: 700;
                color: var(--bp-ink);
                display: block;
                max-width: 100%;
                white-space: normal;
                line-height: 1.45;
                margin-top: 3px;
            }

            .booking-page .bp-sub {
                display: block;
                color: var(--bp-subtle);
                font-size: 11px;
                font-weight: 500;
                margin-top: 2px;
                line-height: 1.4;
            }

            /* PASTEL STATUS PILLS */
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

            /* BUTTONS */
            .bp-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                border: 1px solid transparent;
                border-radius: 11px;
                padding: 9px 14px;
                font-size: 12px;
                font-weight: 700;
                white-space: nowrap;
                flex-shrink: 0;
                cursor: pointer;
                text-decoration: none;
                transition: transform .18s ease, background .18s ease, box-shadow .18s ease;
            }

            .bp-btn svg {
                width: 15px;
                height: 15px;
                flex-shrink: 0;
            }

            .bp-btn:hover {
                transform: translateY(-1px);
            }

            .bp-btn:disabled {
                cursor: not-allowed;
                transform: none;
                opacity: .55;
            }

            .bp-view {
                background: #e3f5ea;
                border-color: rgba(31, 122, 73, .22);
                color: #1f7a49;
            }

            .bp-view:hover {
                background: #d1eedc;
                border-color: rgba(31, 122, 73, .34);
                color: #155934;
            }

            .bp-approve {
                background: #1f7a49;
                color: #fff;
            }

            .bp-approve:hover {
                background: #176139;
            }

            .bp-reject {
                background: #fee2e2;
                border-color: rgba(220, 38, 38, .22);
                color: #b91c1c;
            }

            .bp-reject:hover {
                background: #fecaca;
            }

            .bp-revision {
                background: #fef3c7;
                border-color: rgba(217, 119, 6, .24);
                color: #92400e;
            }

            .bp-revision:hover {
                background: #fde68a;
            }

            .booking-page .bp-empty {
                padding: 46px 20px;
                text-align: center;
                color: var(--bp-muted);
                font-size: 13px;
                white-space: normal;
            }

            .booking-page .bp-empty-icon {
                width: 46px;
                height: 46px;
                margin: 0 auto 10px;
                border-radius: 14px;
                display: grid;
                place-items: center;
                background: rgba(33, 128, 77, .12);
                color: var(--bp-green);
            }

            /* PAGINATION */
            .booking-page .bp-pagination {
                padding: 14px 18px;
                border-top: 1px solid var(--bp-line);
                background: rgba(255, 255, 255, .25);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: wrap;
                min-width: 0;
            }

            .booking-page .bp-per-page {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                font-size: 12.5px;
                font-weight: 600;
                color: var(--bp-muted);
            }

            .booking-page .bp-per-page select {
                height: 32px;
                padding: 0 28px 0 10px;
                border-radius: 9px;
                border: 1px solid rgba(22, 54, 38, .14);
                background-color: #ffffff;
                color: var(--bp-ink);
                font-size: 12px;
                font-weight: 700;
                cursor: pointer;
                outline: none;
                appearance: none;
                -webkit-appearance: none;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%234c6456' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
                background-repeat: no-repeat;
                background-position: right 8px center;
                background-size: 13px 13px;
                transition: border-color .18s ease, box-shadow .18s ease;
            }

            .booking-page .bp-per-page select:hover,
            .booking-page .bp-per-page select:focus {
                border-color: var(--bp-green);
                box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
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
                flex-wrap: wrap;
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
                box-shadow: none !important;
                cursor: pointer;
                transition: background .18s ease, color .18s ease, border-color .18s ease;
                user-select: none;
            }

            .booking-page .bp-page-btn svg {
                width: 14px;
                height: 14px;
            }

            .booking-page a.bp-page-btn:hover,
            .booking-page button.bp-page-btn:hover:not(.is-active):not(.is-disabled) {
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

            .booking-page .bp-page-btn.is-disabled {
                opacity: .42;
                cursor: not-allowed;
                background: rgba(255, 255, 255, .65);
            }

            .booking-page .bp-page-btn.is-dots {
                cursor: default;
                color: var(--bp-muted);
            }

            .booking-page .bp-conflict-chip {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                margin-left: 6px;
                padding: 2px 8px;
                border-radius: 999px;
                background: #fef3c7;
                color: #92400e;
                font-size: 10px;
                font-weight: 800;
            }

            .booking-page .bp-conflict-chip svg {
                width: 11px;
                height: 11px;
            }

            /* ==========================================================================
   DETAIL SLIDE-OVER PANEL & TIMELINE (DISAMAKAN DENGAN PEMINJAMAN SAYA)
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

            .bp-conflict-section {
                margin-top: 20px;
            }

            .bp-conflict-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                margin-bottom: 10px;
            }

            .bp-conflict-title {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                color: #9a5818;
                font-size: 12.5px;
                font-weight: 800;
            }

            .bp-conflict-hint {
                color: #64786c;
                font-size: 11px;
                font-weight: 600;
            }

            .bp-conflict-list {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .bp-conflict-card {
                padding: 15px 16px;
                border: 1px solid rgba(22, 54, 38, .10);
                border-radius: 14px;
                background: #ffffff;
                transition: border-color .2s ease, box-shadow .2s ease;
            }

            .bp-conflict-card:hover {
                border-color: rgba(31, 122, 73, .38);
                box-shadow: 0 4px 14px rgba(22, 54, 38, .06);
            }

            .bp-conflict-card-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
            }

            .bp-conflict-code {
                color: #4c6456;
                font-size: 11.5px;
                font-weight: 800;
            }

            .bp-conflict-card h4 {
                margin: 10px 0 4px;
                color: #163626;
                font-size: 14px;
                font-weight: 800;
                line-height: 1.4;
            }

            .bp-conflict-meta {
                margin: 0;
                color: #64786c;
                font-size: 12px;
            }

            .bp-conflict-tags {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 10px;
            }

            .bp-conflict-tags span {
                padding: 4px 9px;
                border: 1px solid rgba(22, 54, 38, .10);
                border-radius: 7px;
                background: #f8fbf9;
                color: #4c6456;
                font-size: 10.5px;
                font-weight: 700;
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

            .sipadu-pdf-backdrop {
                position: fixed;
                inset: 0;
                z-index: 99997;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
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

            .sipadu-pdf-backdrop.is-open {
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

            .sipadu-decision-backdrop {
                position: fixed;
                inset: 0;
                background: rgba(12, 28, 19, .36);
                backdrop-filter: blur(2px);
                -webkit-backdrop-filter: blur(2px);
                z-index: 99999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 18px;
                touch-action: none;
                overscroll-behavior: none;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity .28s ease, visibility .28s ease;
            }

            .sipadu-decision-backdrop.is-open {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            .sipadu-booking-modal {
                width: min(520px, 100%);
                max-height: 90vh;
                overflow-y: auto;
                overscroll-behavior: contain;
                background: #fff;
                border-radius: 18px;
                padding: 24px;
                box-shadow: 0 25px 70px rgba(7, 27, 16, .25);
                color: #163626;
                transform: translateY(8px) scale(0.97);
                opacity: 0;
                transition: transform .28s cubic-bezier(.22, 1, .36, 1), opacity .24s ease;
            }

            .sipadu-decision-backdrop.is-open .sipadu-booking-modal {
                transform: translateY(0) scale(1);
                opacity: 1;
            }

            .sipadu-booking-modal h3 {
                font-size: 17px;
                font-weight: 800;
                margin: 0 0 8px;
                color: #163626;
            }

            .sipadu-booking-modal p {
                font-size: 12.5px;
                color: #4c6456;
                line-height: 1.6;
            }

            .sipadu-booking-modal label {
                display: block;
                font-size: 11.5px;
                font-weight: 700;
                margin: 14px 0 6px;
                color: #163626;
            }

            .sipadu-booking-modal textarea {
                width: 100%;
                border: 1px solid rgba(22, 54, 38, .15);
                border-radius: 12px;
                padding: 11px 12px;
                font-size: 12.5px;
                min-height: 86px;
                resize: vertical;
                outline: none;
            }

            .sipadu-booking-modal textarea:focus {
                border-color: #1f7a49;
                box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
            }

            .bp-modal-actions {
                display: flex;
                justify-content: flex-end;
                gap: 10px;
                margin-top: 18px;
                flex-wrap: wrap;
            }

            .sipadu-booking-modal .bp-confirm {
                background: #1f7a49;
                color: #fff;
            }

            .sipadu-booking-modal .bp-confirm:hover {
                background: #176139;
            }

            .sipadu-booking-modal .bp-cancel {
                background: #eef2ef;
                color: #3c5446;
            }

            .booking-page .bp-detail-open {
                display: inline-flex;
                align-items: center;
                justify-content: flex-start;
                gap: 7px;
                margin: 0;
                width: max-content;
                min-width: max-content;
                min-height: 34px;
                padding: 8px 13px;
                border: 1px solid rgba(22, 163, 74, .24);
                border-radius: 10px;
                background: #dcfce7;
                color: #166534;
                font-size: 12px;
                font-weight: 700;
                white-space: nowrap;
                cursor: pointer;
                box-shadow: none !important;
                transition: background .18s ease, color .18s ease;
            }

            .booking-page .bp-detail-open:hover {
                background: #bbf7d0;
                color: #14532d;
                transform: none;
                box-shadow: none !important;
            }

            .booking-page .bp-detail-open svg {
                width: 15px;
                height: 15px;
                flex-shrink: 0;
            }

            @media (max-width: 960px) {
                .booking-page .reports-top-bar {
                    align-items: stretch;
                }

                .booking-page .reports-date-controls {
                    flex: 1 1 100%;
                }

                .booking-page .reports-date-field {
                    flex: 1 1 160px;
                }

                .booking-page .reports-download-actions {
                    width: 100%;
                    justify-content: flex-end;
                }
            }

            @media (max-width: 768px) {
                .booking-page .bp-heading {
                    flex-direction: column;
                    align-items: flex-start;
                    margin-bottom: 16px;
                }

                .booking-page .reports-top-bar,
                .booking-page .reports-filter-toolbar,
                .booking-page .bp-table-top-controls,
                .booking-page .bp-pagination {
                    padding-left: 14px;
                    padding-right: 14px;
                }

                .booking-page .bp-tabs {
                    padding-left: 14px;
                    padding-right: 14px;
                }

                .booking-page .bp-pagination {
                    flex-direction: column;
                    align-items: flex-start;
                }

                .booking-page .bp-pagination-nav {
                    margin-left: 0;
                    width: 100%;
                    justify-content: flex-start;
                }
            }

            @media (max-width: 650px) {
                .booking-page .reports-date-field {
                    flex: 1 1 calc(50% - 6px);
                }

                .booking-page .bp-reset-btn {
                    flex: 1 1 100%;
                }

                .booking-page .reports-download-actions {
                    width: 100%;
                }

                .booking-page .reports-download-actions .bp-download-btn {
                    flex: 1 1 calc(50% - 5px);
                    justify-content: center;
                }

                .booking-page .reports-search-field,
                .booking-page .reports-inline-date-field {
                    flex: 1 1 100%;
                }
            }

            @media (max-width: 640px) {
                .bp-history-step {
                    flex-basis: 114px;
                    min-width: 114px;
                }
            }

            @media (max-width: 600px) {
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

                .sipadu-booking-modal {
                    padding: 18px;
                    border-radius: 16px;
                }

                .bp-modal-actions .bp-btn {
                    flex: 1 1 auto;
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

            @media (max-width: 520px) {
                .booking-page .bp-heading h1 {
                    font-size: 21px;
                }

                .booking-page .bp-tab {
                    padding: 12px 12px;
                    font-size: 12.5px;
                }
            }
        </style>

        <div class="booking-page">

            {{-- HEADER --}}
            <div class="bp-heading">
                <div>
                    <h1>Laporan Riwayat Peminjaman</h1>
                    <p>Riwayat peminjaman auditorium yang telah diproses (Disetujui, Ditolak, Perlu Revisi, dan Dibatalkan).</p>
                </div>
            </div>

            {{-- KONTAINER RENTANG TANGGAL, RESET, UNDUH CSV & UNDUH PDF --}}
            <form method="GET" action="{{ route('admin.reports') }}" class="reports-top-bar" id="bookingFilterForm">
                @if($activeStatus !== '')
                <input type="hidden" name="status" id="reportStatusInput" value="{{ $activeStatus }}">
                @endif

                <div class="reports-date-controls">
                    <div class="reports-date-field">
                        <label for="reportStartDate">Tanggal Awal</label>
                        <input class="bp-filter" type="date" name="start_date" id="reportStartDate" value="{{ request('start_date') }}" aria-label="Tanggal awal peminjaman">
                    </div>

                    <div class="reports-date-field">
                        <label for="reportEndDate">Tanggal Akhir</label>
                        <input class="bp-filter" type="date" name="end_date" id="reportEndDate" value="{{ request('end_date') }}" aria-label="Tanggal akhir peminjaman">
                    </div>

                    <a class="bp-reset-btn" href="{{ route('admin.reports') }}" id="resetBookingFilter" title="Reset filter tanggal dan pencarian">
                        <i data-lucide="rotate-ccw"></i>
                        <span>Reset</span>
                    </a>
                </div>

                <div class="reports-download-actions" id="reportsExportBar">
                    <a href="{{ route('admin.reports.export', request()->query()) }}" class="bp-download-btn" id="exportBookingBtn" title="Unduh file CSV sesuai filter">
                        <i data-lucide="file-spreadsheet"></i>
                        <span>Unduh CSV</span>
                    </a>
                    <a href="{{ route('admin.reports.pdf', request()->query()) }}" class="bp-download-btn reports-pdf-btn" id="exportBookingPdfBtn" title="Unduh file PDF sesuai filter">
                        <i data-lucide="file-text"></i>
                        <span>Unduh PDF</span>
                    </a>
                </div>
            </form>

            {{-- PESAN VALIDASI --}}
            @if($errors->any())
            <div class="bp-alert is-error">
                <strong>Pengajuan belum dapat diproses.</strong>
                <ul style="margin:6px 0 0 18px">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(session('success'))
            <div class="bp-alert is-success">
                {{ session('success') }}
            </div>
            @endif

            {{-- KARTU LAPORAN --}}
            <div class="bp-card">

                {{-- FILTER PENCARIAN & TANGGAL --}}
                <div class="reports-filter-toolbar">
                    <div class="reports-search-field">
                        <div class="reports-search-input-wrap">
                            <span class="bp-search-icon"><i data-lucide="search"></i></span>
                            <input type="text" name="q" form="bookingFilterForm" id="bookingSearchInput" value="{{ request('q') }}"
                                placeholder="Cari..." autocomplete="off">
                            <button type="button" class="bp-search-clear {{ request('q') ? 'show' : '' }}"
                                id="clearBookingSearch" aria-label="Hapus pencarian">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 6 6 18" />
                                    <path d="m6 6 12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="reports-inline-date-field">
                        <input
                            class="bp-filter"
                            type="date"
                            name="date"
                            form="bookingFilterForm"
                            id="bookingDateInput"
                            value="{{ request('date', (request('start_date') && request('start_date') === request('end_date')) ? request('start_date') : '') }}"
                            aria-label="Filter tanggal peminjaman"
                            title="Pilih tanggal untuk langsung menampilkan data">
                    </div>

                    <a class="bp-reset-btn reports-inline-reset" href="{{ route('admin.reports', request()->except('q', 'date', 'page')) }}" id="resetReportSearchDate" title="Reset pencarian dan tanggal">
                        <i data-lucide="rotate-ccw"></i>
                        <span>Reset</span>
                    </a>
                </div>

                {{-- TAB STATUS DENGAN SLIDING INDICATOR SMOOTH --}}
                @php
                $historyTotal = ($stats['approved'] ?? 0)
                + ($stats['rejected'] ?? 0)
                + ($stats['revision'] ?? 0)
                + ($stats['cancelled'] ?? 0);
                @endphp
                <div class="bp-tabs" id="bookingStatusTabs" data-active-status="{{ $activeStatus }}">
                    <button
                        type="button"
                        class="bp-tab {{ $activeStatus === '' ? 'active' : '' }}"
                        data-status-tab="">
                        Semua <span id="statusCountAll">{{ $historyTotal }}</span>
                    </button>

                    <button
                        type="button"
                        class="bp-tab {{ $activeStatus === 'Disetujui' ? 'active' : '' }}"
                        data-status-tab="Disetujui">
                        Disetujui <span id="statusCountApproved">{{ $stats['approved'] ?? 0 }}</span>
                    </button>

                    <button
                        type="button"
                        class="bp-tab {{ $activeStatus === 'Ditolak' ? 'active' : '' }}"
                        data-status-tab="Ditolak">
                        Ditolak <span id="statusCountRejected">{{ $stats['rejected'] ?? 0 }}</span>
                    </button>

                    <button
                        type="button"
                        class="bp-tab {{ $activeStatus === 'Perlu Revisi' ? 'active' : '' }}"
                        data-status-tab="Perlu Revisi">
                        Perlu Revisi <span id="statusCountRevision">{{ $stats['revision'] ?? 0 }}</span>
                    </button>

                    <button
                        type="button"
                        class="bp-tab {{ $activeStatus === 'Dibatalkan' ? 'active' : '' }}"
                        data-status-tab="Dibatalkan">
                        Dibatalkan <span id="statusCountCancelled">{{ $stats['cancelled'] ?? 0 }}</span>
                    </button>

                    <span class="bp-tab-indicator" id="bookingTabIndicator" aria-hidden="true"></span>
                </div>

                {{-- DROPDOWN TAMPILKAN X DATA DI ATAS HEADER TABEL --}}
                <div class="bp-table-top-controls" id="bookingTableTopControls">
                    @if($bookings->total() > 0)
                    <div class="bp-per-page">
                        <label for="bookingPerPageSelect">Tampilkan</label>
                        <select id="bookingPerPageSelect" name="per_page" aria-label="Jumlah data per halaman">
                            @foreach([5, 10, 15, 25, 50, 100] as $opt)
                            <option value="{{ $opt }}" {{ (int) request('per_page', $bookings->perPage()) === $opt ? 'selected' : '' }}>
                                {{ $opt }}
                            </option>
                            @endforeach
                        </select>
                        <span>data</span>
                    </div>
                    @endif
                </div>

                {{-- DAFTAR PENGAJUAN --}}
                <div class="bp-table-wrap" id="bookingTableWrap" data-total-records="{{ $bookings->total() }}">
                    <table>
                        <thead>
                            <tr>
                                <th>Pengajuan</th>
                                <th>Peminjam</th>
                                <th>Auditorium & Jadwal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="bookingsTableBody">
                            @forelse($bookings as $b)
                            @php
                            $statusClass = $statusClasses[$b->status] ?? 'st-cancelled';
                            $bookingCode = $formatBookingCode($b);
                            $currentTableFeedback = $resolveTableCurrentFeedback($b);
                            $conflicts = $b->relationLoaded('conflicts') ? $b->conflicts : collect();
                            $conflictCount = $conflicts->count();
                            $searchIndex = strtolower(trim(
                            $bookingCode . ' ' .
                            ($b->event_name ?? '') . ' ' .
                            ($b->user->name ?? '') . ' ' .
                            ($b->user->email ?? '') . ' ' .
                            ($b->organization ?? '') . ' ' .
                            ($b->auditorium->name ?? '') . ' ' .
                            ($b->status ?? '') . ' ' .
                            ($currentTableFeedback['text'] ?? '')
                            ));
                            @endphp

                            <tr
                                class="booking-data-row"
                                data-status="{{ $b->status }}"
                                data-date="{{ optional($b->booking_date)->format('Y-m-d') }}"
                                data-search="{{ $searchIndex }}">
                                <td>
                                    <span class="bp-code">{{ $bookingCode }}</span>
                                    @if($conflictCount > 0)
                                    <span class="bp-conflict-chip">
                                        <i data-lucide="alert-triangle"></i>
                                        {{ $conflictCount + 1 }} Bentrok
                                    </span>
                                    @endif
                                    <span class="bp-sub">
                                        {{ $b->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                    </span>
                                    <span class="bp-primary">{{ $b->event_name }}</span>
                                </td>

                                <td>
                                    <span class="bp-primary">{{ $b->user->name }}</span>
                                    <span class="bp-sub">{{ $b->organization }}</span>
                                </td>

                                <td>
                                    <span class="bp-primary">{{ $b->auditorium->name }}</span>
                                    <span class="bp-sub">
                                        {{ $b->booking_date->translatedFormat('d M Y') }},
                                        {{ $formatSessionRange($b) }}
                                    </span>
                                </td>

                                <td>
                                    <span class="bp-status {{ $statusClass }}">
                                        <span class="bp-status-dot"></span>
                                        <span>{{ $b->status }}</span>
                                    </span>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="up-btn detail bp-detail-open"
                                        data-open-drawer="{{ $b->id }}"
                                        data-booking-subtitle="{{ $bookingCode }}">
                                        <i data-lucide="eye"></i>
                                        Detail
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="bp-empty-cell">
                                    <div class="bp-empty">
                                        <div class="bp-empty-icon">
                                            <i data-lucide="inbox"></i>
                                        </div>
                                        <strong>Tidak ada riwayat laporan ditemukan</strong>
                                        <div style="margin-top:5px">
                                            Coba ubah kata kunci atau rentang tanggal pencarian.
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforelse

                            @if($bookings->count() > 0)
                            <tr id="bookingClientEmptyRow" style="display: none;">
                                <td colspan="5" class="bp-empty-cell">
                                    <div class="bp-empty">
                                        <div class="bp-empty-icon">
                                            <i data-lucide="inbox"></i>
                                        </div>
                                        <strong>Tidak ada pengajuan ditemukan</strong>
                                        <div style="margin-top:5px">
                                            Coba ubah kata kunci atau pilih tab status lainnya.
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- PAGINATION --}}
                @php
                $paginator = $bookings->withQueryString();
                $currentPage = $paginator->currentPage();
                $lastPage = $paginator->lastPage();
                $pageItems = [];

                if ($lastPage <= 5) {
                    $pageItems=range(1, max(1, $lastPage));
                    } else {
                    $pageItems[]=1;
                    if ($currentPage> 3) {
                    $pageItems[] = '...';
                    }

                    $startPage = $currentPage <= 3 ? 2 : max(2, $currentPage - 1);
                        $endPage=$currentPage <=3 ? 3 : min($lastPage - 1, $currentPage + 1);

                        for ($p=$startPage; $p <=$endPage; $p++) {
                        $pageItems[]=$p;
                        }

                        if ($currentPage < $lastPage - 2) {
                        $pageItems[]='...' ;
                        }
                        $pageItems[]=$lastPage;
                        }
                        @endphp

                        <div class="bp-pagination" id="bookingPagination">
                        @if($paginator->total() > 0)
                        <div class="bp-pagination-info" id="bookingPaginationInfo">
                            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
                        </div>

                        <nav class="bp-pagination-nav" id="bookingPaginationNav" aria-label="Navigasi Halaman">
                            @if($paginator->onFirstPage())
                            <span class="bp-page-btn is-disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m15 18-6-6 6-6" />
                                </svg>
                            </span>
                            @else
                            <a class="bp-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m15 18-6-6 6-6" />
                                </svg>
                            </a>
                            @endif

                            @foreach($pageItems as $itemPage)
                            @if($itemPage === '...')
                            <span class="bp-page-btn is-dots">...</span>
                            @elseif($itemPage === $currentPage)
                            <span class="bp-page-btn is-active" aria-current="page">{{ $itemPage }}</span>
                            @else
                            <a class="bp-page-btn" href="{{ $paginator->url($itemPage) }}">{{ $itemPage }}</a>
                            @endif
                            @endforeach

                            @if($paginator->hasMorePages())
                            <a class="bp-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" />
                                </svg>
                            </a>
                            @else
                            <span class="bp-page-btn is-disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" />
                                </svg>
                            </span>
                            @endif
                        </nav>
                        @endif
            </div>
        </div>

        {{-- TEMPLATE PANEL DETAIL PENGAJUAN (IDENTIK DENGAN PEMINJAMAN SAYA) --}}
        <div id="bpDrawerTemplates">
            @foreach($drawerItems as $item)
            @php
            $itemStatusClass = $statusClasses[$item->status] ?? 'st-cancelled';
            $itemCode = $formatBookingCode($item);
            $itemSession = $formatSessionRange($item);
            $itemConflicts = $item->relationLoaded('conflicts') ? $item->conflicts : collect();
            $totalConflicts = $itemConflicts->count();

            $dateShortText = $item->booking_date ? \Carbon\Carbon::parse($item->booking_date)->translatedFormat('d M Y') : '-';
            $dateFullText = $item->booking_date ? \Carbon\Carbon::parse($item->booking_date)->translatedFormat('d F Y') : '—';
            $submittedAtFull = $item->created_at
            ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i')
            : '—';
            $submittedAtShort = $item->created_at
            ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
            : '—';

            $applicantUser = $item->user;
            $applicantRole = mb_strtolower(trim((string) data_get($applicantUser, 'role', 'mahasiswa')));
            $isApplicantEmployee = in_array($applicantRole, ['pegawai', 'dosen', 'tendik', 'dosen_tendik', 'dosen & tendik', 'staff'], true);

            $borrowerName = trim((string) (
            data_get($item, 'applicant_name')
            ?: data_get($item, 'borrower_name')
            ?: data_get($item, 'nama_peminjam')
            ?: data_get($applicantUser, 'name', '—')
            )) ?: '—';

            $borrowerEmail = trim((string) (
            data_get($item, 'applicant_email')
            ?: data_get($item, 'borrower_email')
            ?: data_get($item, 'email')
            ?: data_get($applicantUser, 'email', '—')
            )) ?: '—';

            $borrowerIdentity = trim((string) (
            data_get($item, 'nim')
            ?: data_get($item, 'nip')
            ?: data_get($item, 'nim_nip')
            ?: data_get($item, 'identity_number')
            ?: data_get($applicantUser, 'nim')
            ?: data_get($applicantUser, 'nip')
            ?: data_get($applicantUser, 'nim_nip')
            ?: data_get($applicantUser, 'identity_number', '—')
            )) ?: '—';

            $borrowerPhone = trim((string) (
            data_get($item, 'phone')
            ?: data_get($item, 'phone_number')
            ?: data_get($item, 'no_telepon')
            ?: data_get($item, 'no_hp')
            ?: data_get($applicantUser, 'phone')
            ?: data_get($applicantUser, 'phone_number')
            ?: data_get($applicantUser, 'no_telepon')
            ?: data_get($applicantUser, 'no_hp', '—')
            )) ?: '—';

            $borrowerFaculty = trim((string) (
            data_get($item, 'faculty')
            ?: data_get($item, 'fakultas')
            ?: data_get($item, 'unit')
            ?: data_get($item, 'unit_kerja')
            ?: data_get($applicantUser, 'faculty')
            ?: data_get($applicantUser, 'fakultas')
            ?: data_get($applicantUser, 'unit')
            ?: data_get($applicantUser, 'unit_kerja', '—')
            )) ?: '—';

            $borrowerProdi = trim((string) (
            data_get($item, 'study_program')
            ?: data_get($item, 'program_studi')
            ?: data_get($item, 'prodi')
            ?: data_get($applicantUser, 'study_program')
            ?: data_get($applicantUser, 'program_studi')
            ?: data_get($applicantUser, 'prodi', '—')
            )) ?: '—';

            $borrowerOrg = trim((string) ($item->organization ?? '')) ?: '—';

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
                                        <span>{{ $isApplicantEmployee ? 'Fakultas / Unit Kerja' : 'Fakultas' }}</span>
                                        <b>{{ $borrowerFaculty }}</b>
                                    </div>
                                    <div class="bp-applicant-meta-item">
                                        <span>{{ $isApplicantEmployee ? 'Jabatan / Peran' : 'Program Studi' }}</span>
                                        <b>{{ $isApplicantEmployee ? 'Dosen / Tendik' : $borrowerProdi }}</b>
                                    </div>
                                </div>
                            </div>

                            {{-- Field Terpisah Ormawa / Unit Penyelenggara --}}
                            <div class="bp-request-detail-row is-full">
                                <small>{{ $isApplicantEmployee ? 'Unit Penyelenggara' : 'Ormawa Penyelenggara' }}</small>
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
                                <button type="button" data-preview-pdf="{{ route('admin.booking.letter', $item) }}" data-pdf-title="Pratinjau Surat Permohonan · {{ $itemCode }}">
                                    <i data-lucide="file-text"></i> Pratinjau surat
                                </button>
                                @else
                                <span class="bp-document-empty">Belum dilampirkan</span>
                                @endif
                            </div>
                            <div class="bp-request-document">
                                <small>Proposal Kegiatan</small>
                                @if(!empty($item->proposal_path))
                                <button type="button" data-preview-pdf="{{ route('admin.booking.proposal', $item) }}" data-pdf-title="Pratinjau Proposal Kegiatan · {{ $itemCode }}">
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

                    @if($totalConflicts > 0)
                    <div class="bp-conflict-section">
                        <div class="bp-conflict-header">
                            <span class="bp-conflict-title">
                                <i data-lucide="alert-triangle"></i> Total Pengajuan Bentrok di Slot Ini ({{ $totalConflicts + 1 }})
                            </span>
                            <span class="bp-conflict-hint">Pilih yang diprioritaskan</span>
                        </div>

                        <div class="bp-conflict-list">
                            @foreach($itemConflicts as $conflict)
                            @php
                            $conflictCode = $formatBookingCode($conflict);
                            $conflictSession = $formatSessionRange($conflict);
                            @endphp
                            <div class="bp-conflict-card">
                                <div class="bp-conflict-card-top">
                                    <span class="bp-conflict-code">{{ $conflictCode }}</span>

                                    @if($conflict->status === 'Disetujui')
                                    <span class="bp-status st-approved">
                                        <span class="bp-status-dot"></span>
                                        <span>Sudah Disetujui</span>
                                    </span>
                                    @endif
                                </div>

                                <h4>{{ $conflict->event_name }}</h4>
                                <p class="bp-conflict-meta">
                                    {{ $conflict->organization }} • {{ $conflictSession }}
                                </p>

                                <div class="bp-conflict-tags">
                                    <span>{{ $conflict->organization }}</span>
                                    <span>{{ $conflict->auditorium->name }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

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
            </template>
            @endforeach
        </div>
        </div>

        {{-- PANEL DETAIL DARI SISI KANAN --}}
        <div class="sipadu-booking-overlay" id="bookingOverlay"></div>
        <aside class="sipadu-booking-panel" id="bookingPanel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="bookingDrawerTitle">
            <header class="sipadu-booking-panel-header">
                <div>
                    <h2 id="bookingDrawerTitle">Detail Pengajuan</h2>
                    <p id="bookingDrawerSubtitle">Informasi lengkap pengajuan, data peminjam, dan riwayat catatan</p>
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

        {{-- MODAL KEPUTUSAN --}}
        <div class="sipadu-decision-backdrop" id="decisionModal" role="dialog" aria-modal="true" aria-labelledby="decisionTitle">
            <div class="sipadu-booking-modal">
                <h3 id="decisionTitle">Konfirmasi Keputusan</h3>

                <p id="decisionDescription">
                    Pastikan data pengajuan telah diperiksa sebelum keputusan disimpan.
                </p>

                <form
                    method="POST"
                    id="decisionForm"
                    data-action-base="{{ url('/admin/pengajuan') }}">
                    @csrf
                    @method('PATCH')

                    <input type="hidden" name="status" id="decisionStatus">

                    <div id="normalNote">
                        <label for="adminNote">Catatan Admin (opsional)</label>
                        <textarea
                            name="admin_note"
                            id="adminNote"
                            placeholder="Tambahkan catatan untuk peminjam..."></textarea>
                    </div>

                    <div id="conflictReason" style="display:none">
                        <label for="conflictNote">
                            Alasan penolakan otomatis pengajuan yang bentrok (wajib)
                        </label>

                        <textarea
                            name="conflict_rejection_reason"
                            id="conflictNote"
                            placeholder="Jelaskan alasan prioritas atau keputusan BUK..."></textarea>

                        <p style="margin-top:6px">
                            Pengajuan lain yang menggunakan auditorium dan waktu yang beririsan
                            akan ditolak otomatis setelah pengajuan ini disetujui.
                            Pastikan pertimbangan prioritas sudah dilakukan.
                        </p>
                    </div>

                    <div class="bp-modal-actions">
                        <button
                            type="button"
                            class="bp-btn bp-cancel"
                            onclick="closeDecisionModal()">
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="bp-btn bp-confirm"
                            id="decisionSubmit">
                            Simpan Keputusan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function hideDuplicateTopPagination() {
                document.querySelectorAll('div, nav, section, footer').forEach(function(el) {
                    if (el.id === 'bookingPagination' || el.closest('#bookingPagination')) return;
                    if (el.classList.contains('booking-page') || el.classList.contains('bp-card')) return;
                    const text = (el.textContent || '').trim();
                    if (/^Menampilkan\s+\d+\s*-\s*\d+\s+dari\s+\d+\s+data/i.test(text) && el.querySelectorAll('a, button, span').length <= 8) {
                        el.style.display = 'none';
                    }
                });
            }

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
                    if (el.closest('#bookingPanel, #bookingOverlay, #pdfPreviewModal, #decisionModal')) return;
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
                return target.closest('.bp-drawer-scroll, .sipadu-booking-modal, .bp-history-steps');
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
                const isDecisionOpen = document.getElementById('decisionModal')?.classList.contains('is-open');
                if (isPanelOpen || isPdfOpen || isDecisionOpen) return;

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
                        'Informasi lengkap pengajuan, data peminjam, dan riwayat catatan';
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

            function openDecisionModal(id, status, approvedConflicts, pendingConflicts) {
                const modal = document.getElementById('decisionModal');
                const form = document.getElementById('decisionForm');

                if (document.activeElement instanceof HTMLElement) {
                    document.activeElement.blur();
                }

                const isApprove = status === 'Disetujui';
                const isRevision = status === 'Perlu Revisi';
                const slotLocked = approvedConflicts > 0;

                form.action = form.dataset.actionBase + '/' + id + '/keputusan';

                document.getElementById('decisionStatus').value = status;

                document.getElementById('decisionTitle').textContent = isApprove ?
                    (pendingConflicts > 0 ? 'Setujui & Tolak Otomatis (' + pendingConflicts + ' Pengajuan Lain)' : 'Setujui Pengajuan') :
                    (isRevision ? 'Minta Revisi Pengajuan' : 'Tolak Pengajuan');

                document.getElementById('decisionDescription').textContent = isRevision ?
                    'Pengajuan akan dikembalikan kepada peminjam untuk diperbaiki. Tuliskan bagian yang perlu direvisi pada catatan admin.' :
                    (!isApprove ?
                        'Pengajuan akan ditetapkan sebagai Ditolak. Tambahkan catatan agar peminjam memahami keputusan BUK.' :
                        (slotLocked ?
                            'Pengajuan tidak dapat disetujui karena terdapat peminjaman yang sudah disetujui pada waktu yang beririsan.' :
                            (pendingConflicts > 0 ?
                                'Ada ' + pendingConflicts + ' pengajuan lain yang jadwalnya beririsan. Jika dilanjutkan, pengajuan lain tersebut akan ditolak otomatis.' :
                                'Pengajuan akan ditetapkan sebagai Disetujui dan jadwal auditorium dikunci.')));

                const conflictReason = document.getElementById('conflictReason');
                const conflictNote = document.getElementById('conflictNote');
                const decisionSubmit = document.getElementById('decisionSubmit');

                document.getElementById('normalNote').style.display = 'block';
                document.getElementById('adminNote').required = isRevision;

                conflictReason.style.display = isApprove && pendingConflicts > 0 && !slotLocked ? 'block' : 'none';
                conflictNote.required = isApprove && pendingConflicts > 0 && !slotLocked;

                decisionSubmit.disabled = slotLocked;
                decisionSubmit.style.opacity = slotLocked ? '.45' : '1';

                decisionSubmit.textContent = slotLocked ?
                    'Jadwal Sudah Terkunci' :
                    (isRevision ? 'Kirim Permintaan Revisi' : 'Simpan Keputusan');

                document.getElementById('adminNote').value = '';
                conflictNote.value = '';

                lockPageScroll();
                modal.classList.add('is-open');
            }

            function closeDecisionModal() {
                document.getElementById('decisionModal').classList.remove('is-open');
                unlockPageScroll();
            }

            (function() {
                const form = document.getElementById('bookingFilterForm');
                const searchInput = document.getElementById('bookingSearchInput');
                const clearBtn = document.getElementById('clearBookingSearch');
                const inlineDateInput = document.getElementById('bookingDateInput');
                const startDateInput = document.getElementById('reportStartDate');
                const endDateInput = document.getElementById('reportEndDate');
                const resetBtn = document.getElementById('resetBookingFilter');
                const inlineResetBtn = document.getElementById('resetReportSearchDate');
                const tableWrap = document.getElementById('bookingTableWrap');
                const tabsWrap = document.getElementById('bookingStatusTabs');
                const tabIndicator = document.getElementById('bookingTabIndicator');
                const exportBar = document.getElementById('reportsExportBar');
                const paginationWrap = document.getElementById('bookingPagination');
                const templatesWrap = document.getElementById('bpDrawerTemplates');
                const exportBtn = document.getElementById('exportBookingBtn');

                if (!form || !searchInput || !tableWrap) return;

                let debounceTimer = null;
                let activeRequestUrl = null;
                const responseCache = new Map();
                const inFlightRequests = new Map();

                let activeStatus = (tabsWrap?.dataset.activeStatus || '').trim();
                let clientCurrentPage = 1;

                function canFilterPurelyInMemory() {
                    const totalServer = parseInt(tableWrap.dataset.totalRecords || '0', 10);
                    const domRows = document.querySelectorAll('#bookingsTableBody .booking-data-row').length;
                    return activeStatus === '' &&
                        !searchInput.value.trim() &&
                        !(inlineDateInput && inlineDateInput.value) &&
                        !(startDateInput && startDateInput.value) &&
                        !(endDateInput && endDateInput.value) &&
                        totalServer > 0 &&
                        totalServer === domRows;
                }

                let allRowsLoadedInMemory = canFilterPurelyInMemory();

                function animateTableBody() {
                    const tbody = document.getElementById('bookingsTableBody');
                    if (!tbody) return;
                    tbody.classList.remove('is-switching');
                    void tbody.offsetWidth;
                    tbody.classList.add('is-switching');
                }

                function moveTabIndicator(activeBtn, immediate = false) {
                    if (!tabsWrap || !tabIndicator || !activeBtn) return;
                    tabsWrap.classList.add('has-indicator');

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

                function toggleClearButton() {
                    if (!clearBtn) return;
                    clearBtn.classList.toggle('show', searchInput.value.trim().length > 0);
                }

                function setHiddenStatusInput(statusVal) {
                    let statusInput = document.getElementById('reportStatusInput');
                    if (statusVal && statusVal !== 'Pending') {
                        if (!statusInput) {
                            statusInput = document.createElement('input');
                            statusInput.type = 'hidden';
                            statusInput.name = 'status';
                            statusInput.id = 'reportStatusInput';
                            form.appendChild(statusInput);
                        }
                        statusInput.value = statusVal;
                    } else if (statusInput) {
                        statusInput.remove();
                    }
                }

                function syncActiveTabUI(statusVal, immediate = false) {
                    if (!tabsWrap) return;
                    tabsWrap.dataset.activeStatus = statusVal;
                    let activeBtn = null;

                    tabsWrap.querySelectorAll('[data-status-tab]').forEach(function(tab) {
                        const tabStatus = (tab.dataset.statusTab || '').trim();
                        const isMatch = tabStatus === statusVal;
                        tab.classList.toggle('active', isMatch);
                        if (isMatch) activeBtn = tab;
                    });

                    if (activeBtn) {
                        moveTabIndicator(activeBtn, immediate);
                        activeBtn.scrollIntoView({
                            behavior: immediate ? 'auto' : 'smooth',
                            block: 'nearest',
                            inline: 'nearest'
                        });
                    }
                }

                function syncTabCountsFromDoc(doc) {
                    const countIds = [
                        'statusCountAll',
                        'statusCountApproved',
                        'statusCountRejected',
                        'statusCountRevision',
                        'statusCountCancelled'
                    ];
                    countIds.forEach(function(id) {
                        const currentEl = document.getElementById(id);
                        const nextEl = doc.getElementById(id);
                        if (currentEl && nextEl) {
                            currentEl.textContent = nextEl.textContent;
                        }
                    });
                }

                function updateExportLinks(searchString) {
                    const latestExportBtn = document.getElementById('exportBookingBtn') || exportBtn;
                    const latestPdfBtn = document.getElementById('exportBookingPdfBtn');
                    if (latestExportBtn) latestExportBtn.href = "{{ route('admin.reports.export') }}" + searchString;
                    if (latestPdfBtn) latestPdfBtn.href = "{{ route('admin.reports.pdf') }}" + searchString;
                }

                function buildFilterUrl(options = {}) {
                    const url = new URL(form.action, window.location.origin);
                    const searchValue = options.clearSearchAndDate ? '' : searchInput.value.trim();
                    const inlineDateValue = options.clearSearchAndDate ? '' : (inlineDateInput ? inlineDateInput.value : '');
                    const startDateValue = options.clearAll ? '' : (inlineDateValue || (startDateInput ? startDateInput.value : ''));
                    const endDateValue = options.clearAll ? '' : (inlineDateValue || (endDateInput ? endDateInput.value : ''));
                    const statusValue = options.ignoreStatus ?
                        '' :
                        (options.overrideStatus !== undefined ? options.overrideStatus : activeStatus);
                    const perPageSelect = document.getElementById('bookingPerPageSelect');
                    const perPageValue = perPageSelect ? perPageSelect.value : '';

                    if (searchValue) url.searchParams.set('q', searchValue);
                    if (inlineDateValue) url.searchParams.set('date', inlineDateValue);
                    if (startDateValue) url.searchParams.set('start_date', startDateValue);
                    if (endDateValue) url.searchParams.set('end_date', endDateValue);
                    if (statusValue) url.searchParams.set('status', statusValue);
                    if (perPageValue) url.searchParams.set('per_page', perPageValue);
                    if (options.page && Number(options.page) > 1) {
                        url.searchParams.set('page', String(options.page));
                    }

                    return url.toString();
                }

                function applyInMemoryFilter() {
                    const query = searchInput.value.trim().toLowerCase();
                    const singleDate = inlineDateInput ? inlineDateInput.value : '';
                    const startDate = singleDate || (startDateInput ? startDateInput.value : '');
                    const endDate = singleDate || (endDateInput ? endDateInput.value : '');
                    const perPageSelect = document.getElementById('bookingPerPageSelect');
                    const perPage = parseInt(perPageSelect?.value || '10', 10) || 10;

                    const rows = Array.from(document.querySelectorAll('#bookingsTableBody .booking-data-row'));
                    const emptyRow = document.getElementById('bookingClientEmptyRow');

                    let countAll = 0;
                    let countApproved = 0;
                    let countRejected = 0;
                    let countRevision = 0;
                    let countCancelled = 0;
                    const matchedRows = [];

                    rows.forEach(function(row) {
                        const rowStatus = (row.dataset.status || '').trim();
                        const rowDate = (row.dataset.date || '').trim();
                        const rowSearch = (row.dataset.search || '').toLowerCase();

                        const matchesSearch = query === '' || rowSearch.includes(query);
                        const matchesStart = !startDate || (rowDate && rowDate >= startDate);
                        const matchesEnd = !endDate || (rowDate && rowDate <= endDate);

                        if (matchesSearch && matchesStart && matchesEnd) {
                            countAll++;
                            if (rowStatus === 'Disetujui') countApproved++;
                            if (rowStatus === 'Ditolak') countRejected++;
                            if (rowStatus === 'Perlu Revisi') countRevision++;
                            if (rowStatus === 'Dibatalkan') countCancelled++;

                            if (activeStatus === '' || rowStatus === activeStatus) {
                                matchedRows.push(row);
                            }
                        }
                        row.style.display = 'none';
                    });

                    const elAll = document.getElementById('statusCountAll');
                    const elApp = document.getElementById('statusCountApproved');
                    const elRej = document.getElementById('statusCountRejected');
                    const elRev = document.getElementById('statusCountRevision');
                    const elCan = document.getElementById('statusCountCancelled');
                    if (elAll) elAll.textContent = countAll;
                    if (elApp) elApp.textContent = countApproved;
                    if (elRej) elRej.textContent = countRejected;
                    if (elRev) elRev.textContent = countRevision;
                    if (elCan) elCan.textContent = countCancelled;

                    const total = matchedRows.length;
                    const totalPages = Math.max(1, Math.ceil(total / perPage));
                    clientCurrentPage = Math.min(Math.max(1, clientCurrentPage), totalPages);
                    const startIdx = (clientCurrentPage - 1) * perPage;
                    const endIdx = Math.min(startIdx + perPage, total);

                    matchedRows.forEach(function(row, idx) {
                        row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
                    });

                    if (emptyRow) {
                        emptyRow.style.display = total === 0 ? '' : 'none';
                    }

                    animateTableBody();

                    if (paginationWrap) {
                        if (total === 0) {
                            paginationWrap.innerHTML = '';
                        } else {
                            let navHtml = `<div class="bp-pagination-info" id="bookingPaginationInfo">Menampilkan ${startIdx + 1}–${endIdx} dari ${total} data</div>`;
                            navHtml += `<nav class="bp-pagination-nav" id="bookingPaginationNav" aria-label="Navigasi Halaman">`;
                            navHtml += `<button type="button" class="bp-page-btn ${clientCurrentPage <= 1 ? 'is-disabled' : ''}" data-client-page="${clientCurrentPage - 1}" ${clientCurrentPage <= 1 ? 'disabled' : ''}>‹</button>`;
                            for (let p = 1; p <= totalPages; p++) {
                                navHtml += `<button type="button" class="bp-page-btn ${p === clientCurrentPage ? 'is-active' : ''}" data-client-page="${p}">${p}</button>`;
                            }
                            navHtml += `<button type="button" class="bp-page-btn ${clientCurrentPage >= totalPages ? 'is-disabled' : ''}" data-client-page="${clientCurrentPage + 1}" ${clientCurrentPage >= totalPages ? 'disabled' : ''}>›</button>`;
                            navHtml += `</nav>`;
                            paginationWrap.innerHTML = navHtml;
                        }
                    }

                    const targetUrl = buildFilterUrl({
                        page: clientCurrentPage
                    });
                    window.history.replaceState({}, '', targetUrl);
                    updateExportLinks(new URL(targetUrl).search);
                }

                function applyParsedDocument(doc, targetUrl) {
                    const nextTable = doc.getElementById('bookingTableWrap');
                    const nextExportBar = doc.getElementById('reportsExportBar');
                    const nextPagination = doc.getElementById('bookingPagination');
                    const nextTemplates = doc.getElementById('bpDrawerTemplates');

                    syncTabCountsFromDoc(doc);

                    if (nextTable) {
                        tableWrap.innerHTML = nextTable.innerHTML;
                        tableWrap.dataset.totalRecords = nextTable.dataset.totalRecords || '0';
                        animateTableBody();
                    }
                    if (nextExportBar && exportBar) exportBar.innerHTML = nextExportBar.innerHTML;
                    if (nextPagination && paginationWrap) paginationWrap.innerHTML = nextPagination.innerHTML;
                    if (nextTemplates && templatesWrap) templatesWrap.innerHTML = nextTemplates.innerHTML;

                    hideDuplicateTopPagination();
                    window.history.replaceState({}, '', targetUrl);
                    updateExportLinks(new URL(targetUrl, window.location.origin).search);

                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                }

                function requestDocument(targetUrl) {
                    if (responseCache.has(targetUrl)) {
                        return Promise.resolve(responseCache.get(targetUrl));
                    }
                    if (inFlightRequests.has(targetUrl)) {
                        return inFlightRequests.get(targetUrl);
                    }

                    const promise = fetch(targetUrl, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html'
                            }
                        })
                        .then(function(response) {
                            if (!response.ok) throw new Error('Network error');
                            return response.text();
                        })
                        .then(function(html) {
                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            responseCache.set(targetUrl, doc);
                            inFlightRequests.delete(targetUrl);
                            return doc;
                        })
                        .catch(function(err) {
                            inFlightRequests.delete(targetUrl);
                            throw err;
                        });

                    inFlightRequests.set(targetUrl, promise);
                    return promise;
                }

                async function fetchFilteredBookings(targetUrl, silentPrefetch = false) {
                    if (!silentPrefetch) {
                        activeRequestUrl = targetUrl;
                    }

                    if (responseCache.has(targetUrl)) {
                        if (!silentPrefetch && activeRequestUrl === targetUrl) {
                            applyParsedDocument(responseCache.get(targetUrl), targetUrl);
                            prefetchSiblingStatusTabs();
                        }
                        return;
                    }

                    try {
                        const doc = await requestDocument(targetUrl);
                        if (!silentPrefetch && activeRequestUrl === targetUrl) {
                            applyParsedDocument(doc, targetUrl);
                            prefetchSiblingStatusTabs();
                        }
                    } catch (error) {
                        if (!silentPrefetch && activeRequestUrl === targetUrl) {
                            window.location.href = targetUrl;
                        }
                    }
                }

                function prefetchSiblingStatusTabs() {
                    if (allRowsLoadedInMemory || !tabsWrap) return;
                    const statuses = ['', 'Disetujui', 'Ditolak', 'Perlu Revisi', 'Dibatalkan'];
                    statuses.forEach(function(st) {
                        if (st === activeStatus) return;
                        const url = buildFilterUrl({
                            overrideStatus: st,
                            page: 1
                        });
                        if (!responseCache.has(url) && !inFlightRequests.has(url)) {
                            fetchFilteredBookings(url, true);
                        }
                    });
                }

                function triggerFilter(options = {}) {
                    if (allRowsLoadedInMemory) {
                        clientCurrentPage = options.page || 1;
                        applyInMemoryFilter();
                        return;
                    }
                    fetchFilteredBookings(buildFilterUrl(options));
                }

                tabsWrap?.addEventListener('click', function(event) {
                    const tabBtn = event.target.closest('[data-status-tab]');
                    if (!tabBtn) return;

                    const nextStatus = (tabBtn.dataset.statusTab || '').trim();
                    if (nextStatus === activeStatus) return;

                    activeStatus = nextStatus;
                    setHiddenStatusInput(activeStatus);
                    syncActiveTabUI(activeStatus, false);
                    triggerFilter({
                        page: 1
                    });
                });

                window.addEventListener('resize', function() {
                    const currentTab = tabsWrap?.querySelector('.bp-tab.active');
                    if (currentTab) moveTabIndicator(currentTab, true);
                });

                paginationWrap?.addEventListener('click', function(event) {
                    const clientBtn = event.target.closest('[data-client-page]');
                    if (clientBtn && !clientBtn.disabled) {
                        event.preventDefault();
                        clientCurrentPage = parseInt(clientBtn.dataset.clientPage, 10) || 1;
                        applyInMemoryFilter();
                        return;
                    }

                    const pageLink = event.target.closest('a.bp-page-btn');
                    if (pageLink) {
                        event.preventDefault();
                        fetchFilteredBookings(pageLink.href);
                    }
                });

                document.addEventListener('change', function(event) {
                    if (event.target && event.target.id === 'bookingPerPageSelect') {
                        clearTimeout(debounceTimer);
                        triggerFilter({
                            page: 1
                        });
                    }
                });

                searchInput.addEventListener('input', function() {
                    toggleClearButton();
                    clearTimeout(debounceTimer);
                    if (allRowsLoadedInMemory) {
                        triggerFilter({
                            page: 1
                        });
                        return;
                    }
                    debounceTimer = setTimeout(function() {
                        triggerFilter({
                            page: 1
                        });
                    }, 220);
                });

                clearBtn?.addEventListener('click', function() {
                    searchInput.value = '';
                    toggleClearButton();
                    searchInput.focus();
                    triggerFilter({
                        page: 1
                    });
                });

                if (inlineDateInput) {
                    inlineDateInput.addEventListener('click', function() {
                        if (typeof this.showPicker === 'function') {
                            try {
                                this.showPicker();
                            } catch (e) {}
                        }
                    });

                    inlineDateInput.addEventListener('change', function() {
                        clearTimeout(debounceTimer);
                        if (startDateInput) startDateInput.value = this.value;
                        if (endDateInput) endDateInput.value = this.value;
                        triggerFilter({
                            page: 1
                        });
                    });
                }

                startDateInput?.addEventListener('change', function() {
                    clearTimeout(debounceTimer);
                    if (inlineDateInput) {
                        inlineDateInput.value = (this.value && endDateInput && this.value === endDateInput.value) ?
                            this.value :
                            '';
                    }
                    triggerFilter({
                        page: 1
                    });
                });

                endDateInput?.addEventListener('change', function() {
                    clearTimeout(debounceTimer);
                    if (inlineDateInput) {
                        inlineDateInput.value = (this.value && startDateInput && this.value === startDateInput.value) ?
                            this.value :
                            '';
                    }
                    triggerFilter({
                        page: 1
                    });
                });

                resetBtn?.addEventListener('click', function(event) {
                    event.preventDefault();
                    clearTimeout(debounceTimer);
                    if (inlineDateInput) inlineDateInput.value = '';
                    if (startDateInput) startDateInput.value = '';
                    if (endDateInput) endDateInput.value = '';
                    searchInput.value = '';
                    toggleClearButton();
                    activeStatus = '';
                    setHiddenStatusInput('');
                    syncActiveTabUI('', false);
                    triggerFilter({
                        clearAll: true,
                        ignoreStatus: true,
                        page: 1
                    });
                });

                inlineResetBtn?.addEventListener('click', function(event) {
                    event.preventDefault();
                    clearTimeout(debounceTimer);
                    if (inlineDateInput) inlineDateInput.value = '';
                    if (startDateInput) startDateInput.value = '';
                    if (endDateInput) endDateInput.value = '';
                    searchInput.value = '';
                    toggleClearButton();
                    triggerFilter({
                        clearSearchAndDate: true,
                        page: 1
                    });
                });

                form.addEventListener('submit', function(event) {
                    event.preventDefault();
                    clearTimeout(debounceTimer);
                    triggerFilter({
                        page: 1
                    });
                });

                toggleClearButton();
                requestAnimationFrame(function() {
                    syncActiveTabUI(activeStatus, true);
                });

                if (allRowsLoadedInMemory) {
                    applyInMemoryFilter();
                } else {
                    responseCache.set(window.location.href, document.cloneNode(true));
                    prefetchSiblingStatusTabs();
                }
            })();

            document.addEventListener('DOMContentLoaded', function() {
                hideDuplicateTopPagination();

                ['bookingOverlay', 'bookingPanel', 'pdfPreviewModal', 'decisionModal'].forEach(function(id) {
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

                const decisionButton = event.target.closest('[data-decision-id]');
                if (decisionButton && !decisionButton.disabled) {
                    openDecisionModal(
                        Number(decisionButton.dataset.decisionId),
                        decisionButton.dataset.decisionStatus,
                        Number(decisionButton.dataset.approvedConflicts || 0),
                        Number(decisionButton.dataset.pendingConflicts || 0)
                    );
                    return;
                }

                if (event.target.id === 'bookingOverlay') {
                    closeBookingDrawer();
                }

                if (event.target.id === 'pdfPreviewModal') {
                    closePdfPreview();
                }

                if (event.target.id === 'decisionModal') {
                    closeDecisionModal();
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    if (document.getElementById('decisionModal')?.classList.contains('is-open')) {
                        closeDecisionModal();
                        return;
                    }
                    if (document.getElementById('pdfPreviewModal')?.classList.contains('is-open')) {
                        closePdfPreview();
                        return;
                    }
                    if (document.getElementById('bookingPanel')?.classList.contains('is-open')) {
                        closeBookingDrawer();
                    }
                }
            });
        </script>
        @endsection
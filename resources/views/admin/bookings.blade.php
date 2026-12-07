@extends('layouts.panel')

@section('panel')
@php
$statusClasses = [
'Pending' => 'st-pending',
'Disetujui' => 'st-approved',
'Ditolak' => 'st-rejected',
'Perlu Revisi' => 'st-revision',
'Dibatalkan' => 'st-cancelled',
];

$formatBookingCode = function ($booking): string {
if (!empty($booking->submission_code)) {
return (string) $booking->submission_code;
}
return 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
};

$formatSessionRange = function ($booking): string {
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

$wrapBracketTag = function (string $tag): string {
$clean = trim($tag, "[] \t\n\r\0\x0B.");
if ($clean === '') return '';
$normalized = mb_strtolower($clean);
$canonical = [
'menunggu verifikasi admin' => 'Pengajuan menunggu verifikasi admin',
'pengajuan menunggu verifikasi admin' => 'Pengajuan menunggu verifikasi admin',
'disetujui admin' => 'Pengajuan disetujui admin',
'pengajuan disetujui admin' => 'Pengajuan disetujui admin',
'ditolak oleh admin' => 'Pengajuan ditolak admin',
'ditolak admin' => 'Pengajuan ditolak admin',
'pengajuan ditolak admin' => 'Pengajuan ditolak admin',
'ditolak otomatis karena bentrok' => 'Pengajuan ditolak otomatis karena bentrok',
'pengajuan ditolak otomatis karena bentrok' => 'Pengajuan ditolak otomatis karena bentrok',
'perlu revisi' => 'Pengajuan perlu revisi',
'pengajuan perlu revisi' => 'Pengajuan perlu revisi',
'dibatalkan oleh peminjam' => 'Pengajuan dibatalkan peminjam',
'pengajuan dibatalkan peminjam' => 'Pengajuan dibatalkan peminjam',
];
$clean = $canonical[$normalized] ?? $clean;
return "[{$clean}]";
};

$simplifyAutoNote = function (string $text) use ($wrapBracketTag): string {
$raw = trim($text);
if ($raw === '') {
return '';
}

$systemPhrases = [
'/^(?:Pengajuan peminjaman dikirim oleh peminjam|Menunggu verifikasi admin|Pengajuan menunggu verifikasi admin)\.?$/iu',
'/^(?:Pengajuan disetujui oleh admin|Disetujui admin|Pengajuan disetujui admin)\.?$/iu',
'/^Disetujui admin\.?$/iu',
'/^(?:Pengajuan ditolak otomatis karena jadwal bentrok dengan pengajuan lain yang diprioritaskan|Ditolak otomatis karena bentrok|Pengajuan ditolak otomatis karena bentrok)\.?$/iu',
'/^Ditolak otomatis karena bentrok\.?$/iu',
'/^(?:Pengajuan ditolak oleh admin|Ditolak oleh admin|Ditolak admin|Pengajuan ditolak admin)\.?$/iu',
'/^Ditolak oleh admin\.?$/iu',
'/^Ditolak admin\.?$/iu',
'/^(?:Pengajuan dikembalikan untuk direvisi|Perlu revisi|Pengajuan perlu revisi)\.?$/iu',
'/^Perlu revisi\.?$/iu',
'/^(?:Pengajuan dibatalkan oleh peminjam|Dibatalkan oleh peminjam|Pengajuan dibatalkan peminjam)\.?$/iu',
'/^Dibatalkan oleh peminjam\.?$/iu',
];

$isOnlySystemText = function (string $val) use ($systemPhrases): bool {
$clean = trim($val, " \t\n\r\0\x0B[]");
$clean = preg_replace('/^(?:dan|serta)\s+/iu', '', $clean);
$clean = preg_replace('/\s+(?:dan|serta)\s+(?=(?:menunggu verifikasi admin|disetujui admin|ditolak oleh admin|ditolak admin|perlu revisi|dibatalkan oleh peminjam)\b)/iu', ' ', $clean);
$clean = trim($clean, " \t\n\r\0\x0B.[]");

if ($clean === '') {
return true;
}
foreach ($systemPhrases as $rx) {
if (preg_match($rx, $clean)) {
return true;
}
}
return false;
};

if (preg_match('/^\[Ditolak otomatis karena bentrok\s*:\s*(.+?)\]$/su', $raw, $mBentrok)) {
$alasan = trim($mBentrok[1]);
return $alasan !== ''
? "[Pengajuan ditolak otomatis karena bentrok] {$alasan}"
: "[Pengajuan ditolak otomatis karena bentrok]";
}

if (preg_match('/^\[([^\]]+)\]\s*(.*)$/su', $raw, $m)) {
$bracketTag = $wrapBracketTag($m[1]);
$rest = preg_replace('/^(Alasan|Catatan)\s*:\s*/iu', '', trim($m[2]));

if ($rest === '' || $isOnlySystemText($rest) || mb_strtolower(trim($rest, " \t\n\r\0\x0B.[]")) === mb_strtolower(trim($m[1], " \t\n\r\0\x0B.[]"))) {
return $bracketTag;
}
return "{$bracketTag} " . trim($rest);
}

$patterns = [
'/^(?:Pengajuan peminjaman dikirim oleh peminjam|Menunggu verifikasi admin|Pengajuan menunggu verifikasi admin)\.?\s*(.*)$/iu' => 'Pengajuan menunggu verifikasi admin',
'/^(?:Pengajuan disetujui oleh admin|Disetujui admin|Pengajuan disetujui admin)\.?\s*(.*)$/iu' => 'Pengajuan disetujui admin',
'/^Disetujui admin\.?\s*(.*)$/iu' => 'Pengajuan disetujui admin',
'/^(?:Pengajuan ditolak otomatis karena jadwal bentrok dengan pengajuan lain yang diprioritaskan|Ditolak otomatis karena bentrok|Pengajuan ditolak otomatis karena bentrok)\.?\s*(.*)$/iu' => 'Pengajuan ditolak otomatis karena bentrok',
'/^Ditolak otomatis karena bentrok\s*:?\s*(.*)$/iu' => 'Pengajuan ditolak otomatis karena bentrok',
'/^(?:Pengajuan ditolak oleh admin|Ditolak oleh admin|Ditolak admin|Pengajuan ditolak admin)\.?\s*(.*)$/iu' => 'Pengajuan ditolak admin',
'/^Ditolak admin\s*:?\s*(.*)$/iu' => 'Pengajuan ditolak admin',
'/^(?:Pengajuan dikembalikan untuk direvisi|Perlu revisi|Pengajuan perlu revisi)\.?\s*(.*)$/iu' => 'Pengajuan perlu revisi',
'/^Perlu revisi\s*:?\s*(.*)$/iu' => 'Pengajuan perlu revisi',
'/^(?:Pengajuan dibatalkan oleh peminjam|Dibatalkan oleh peminjam|Pengajuan dibatalkan peminjam)\.?\s*(.*)$/iu' => 'Pengajuan dibatalkan peminjam',
'/^Dibatalkan oleh peminjam\.?\s*(.*)$/iu' => 'Dibatalkan oleh peminjam',
];

foreach ($patterns as $regex => $sysLabel) {
if (preg_match($regex, $raw, $matches)) {
$bracketTag = $wrapBracketTag($sysLabel);
$adminNote = preg_replace('/^(Alasan|Catatan)\s*:\s*/iu', '', trim($matches[1] ?? ''));

if ($adminNote === '' || $isOnlySystemText($adminNote)) {
return $bracketTag;
}
return "{$bracketTag} " . trim($adminNote);
}
}

$trimmedPlain = trim($raw, " \t\n\r\0\x0B:");
return $isOnlySystemText($trimmedPlain) ? $wrapBracketTag($trimmedPlain) : $trimmedPlain;
};

$defaultStatusNote = function (?string $status): string {
return match (strtolower(trim((string) $status))) {
'pending' => '[Pengajuan menunggu verifikasi admin]',
'disetujui', 'approved' => '[Pengajuan disetujui admin]',
'ditolak', 'rejected' => '[Pengajuan ditolak admin]',
'perlu revisi', 'revision' => '[Pengajuan perlu revisi]',
'dibatalkan', 'cancelled', 'canceled' => '[Pengajuan dibatalkan peminjam]',
default => '[Pengajuan menunggu verifikasi admin]',
};
};

$statusMeta = function (?string $toStatus, bool $isConflict = false): array {
return match (true) {
$toStatus === 'Disetujui' => ['is-approved', 'Disetujui', 'Disetujui'],
$toStatus === 'Perlu Revisi' => ['is-revision', 'Perlu Revisi', 'Perlu Revisi'],
$toStatus === 'Ditolak' || $isConflict => ['is-rejected', $isConflict ? 'Ditolak (Bentrok)' : 'Ditolak', 'Ditolak'],
$toStatus === 'Dibatalkan' => ['is-cancelled', 'Dibatalkan', 'Dibatalkan'],
$toStatus === 'Pending' => ['is-general', 'Pending', 'Pending'],
default => ['is-general', 'Catatan Admin', $toStatus ?: 'Catatan'],
};
};

$collectFeedbacks = function ($booking) use ($simplifyAutoNote, $defaultStatusNote, $statusMeta): array {
$items = [];
$seen = [];

$pushFeedback = function (string $noteText, ?string $toStatus, $createdAt = null, int $sortOrder = 0, bool $allowFallback = false) use (&$items, &$seen, $simplifyAutoNote, $defaultStatusNote, $statusMeta): void {
$trimmed = trim($noteText);
if ($trimmed === '' && !$allowFallback) {
return;
}

$isConflict = $trimmed !== '' && (
str_contains(mb_strtolower($trimmed), 'ditolak otomatis karena bentrok')
|| str_contains(mb_strtolower($trimmed), 'bentrok')
);

$cleanText = strtolower(trim((string) $toStatus)) === 'pending'
? $defaultStatusNote($toStatus)
: ($trimmed !== '' ? $simplifyAutoNote($trimmed) : '');
if ($cleanText === '') {
if (!$allowFallback) {
return;
}
$cleanText = $defaultStatusNote($toStatus);
}

$dedupKey = mb_strtolower(($toStatus ?? '') . '|' . $cleanText);
if (isset($seen[$dedupKey])) {
return;
}
$seen[$dedupKey] = true;

$ts = $createdAt ? \Carbon\Carbon::parse($createdAt)->timestamp : 0;
$timeLabel = $createdAt
? \Carbon\Carbon::parse($createdAt)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
: null;

$meta = $statusMeta($toStatus, $isConflict);

$items[] = [
'type' => $meta[0],
'title' => $meta[1],
'status' => $meta[2],
'time' => $timeLabel,
'text' => $cleanText,
'ts' => $ts,
'sort_order' => $sortOrder,
];
};

$orderCounter = 0;
if ($booking->relationLoaded('histories') && $booking->histories->isNotEmpty()) {
foreach ($booking->histories->sortBy([['created_at', 'asc'], ['id', 'asc']]) as $h) {
$orderCounter++;
$pushFeedback(
(string) ($h->note ?? ''),
$h->to_status ?? null,
$h->created_at ?? null,
$orderCounter,
true
);
}
}

if (!empty($booking->admin_note)) {
$parts = preg_split("/\r\n\r\n|\n\n/", trim((string) $booking->admin_note)) ?: [];
foreach ($parts as $part) {
$orderCounter++;
$pushFeedback((string) $part, $booking->status ?? null, $booking->updated_at ?? null, $orderCounter, false);
}
}

if (empty($items) && !empty($booking->status)) {
$pushFeedback('', $booking->status, $booking->updated_at ?? $booking->created_at ?? null, ++$orderCounter, true);
}

usort($items, fn ($a, $b) => ($a['ts'] <=> $b['ts']) ?: ($a['sort_order'] <=> $b['sort_order']));

        return $items;
        };

        $drawerItems = $bookings->getCollection()
        ->concat($extraDrawerBookings ?? collect())
        ->unique('id');

        $todayStartUtc = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay()->timezone(config('app.timezone'));
        $todayEndUtc = \Carbon\Carbon::now('Asia/Jakarta')->endOfDay()->timezone(config('app.timezone'));

        $scorecardTotal = $stats['total'] ?? ($bookings->total() ?? 0);
        $scorecardPending = $stats['pending'] ?? 0;
        $scorecardToday = $stats['today'] ?? \App\Models\Booking::whereBetween('created_at', [$todayStartUtc, $todayEndUtc])->count();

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

                <style>
                .booking-page,
                .sipadu-booking-panel,
                .sipadu-decision-backdrop {
                --bp-ink: #163626;
                --bp-muted: #4c6456;
                --bp-subtle: #64786c;
                --bp-line: rgba(22, 54, 38, .09);
                --bp-green: #1f7a49;
                --bp-green-mid: #237c4d;
                --bp-glass-bg: linear-gradient(145deg, rgba(255, 255, 255, .68) 0%, rgba(255, 255, 255, .42) 100%);
                --bp-glass-border: 1px solid rgba(255, 255, 255, .55);
                --bp-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
                }

                .booking-page,
                .booking-page *,
                .booking-page *::before,
                .booking-page *::after,
                .sipadu-booking-panel,
                .sipadu-booking-panel *,
                .sipadu-decision-backdrop,
                .sipadu-decision-backdrop * {
                box-sizing: border-box;
                }

                .booking-page {
                color: var(--bp-ink);
                width: 100%;
                max-width: 100%;
                overflow-x: hidden;
                }

                .booking-page,
                .booking-page button,
                .booking-page input,
                .booking-page select,
                .booking-page textarea,
                .sipadu-booking-panel,
                .sipadu-booking-panel button,
                .sipadu-booking-modal,
                .sipadu-booking-modal button,
                .sipadu-booking-modal textarea {
                font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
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
                }

                .booking-page .bp-heading > div {
                min-width: 0;
                }

                .booking-page .bp-heading h1 {
                font-size: 25px;
                font-weight: 800;
                letter-spacing: -.03em;
                margin: 0;
                color: var(--bp-ink);
                }

                .booking-page .bp-heading p {
                margin: 6px 0 0;
                color: var(--bp-muted);
                font-size: 13px;
                line-height: 1.55;
                }

                /* SCORECARDS */
                .booking-page .bp-stats-scorecard {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 16px;
                margin: 0 0 20px;
                }

                .booking-page .bp-stats-scorecard .bp-stat {
                display: block;
                min-width: 0;
                padding: 17px 18px;
                background: var(--bp-glass-bg);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                border: var(--bp-glass-border);
                border-radius: 16px;
                box-shadow: var(--bp-glass-shadow);
                }

                .booking-page .bp-stats-scorecard .bp-stat-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                margin-bottom: 8px;
                min-width: 0;
                }

                .booking-page .bp-stats-scorecard .bp-stat-top small {
                color: #324a3c;
                font-size: 12.5px;
                font-weight: 600;
                min-width: 0;
                }

                .booking-page .bp-stats-scorecard .bp-stat-icon {
                width: 32px;
                height: 32px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 9px;
                background: rgba(33, 128, 77, .16);
                color: var(--bp-green);
                flex-shrink: 0;
                }

                .booking-page .bp-stats-scorecard .bp-stat-icon svg {
                width: 16px;
                height: 16px;
                }

                .booking-page .bp-stats-scorecard .bp-stat-icon.is-warning {
                background: rgba(217, 119, 6, .16);
                color: #d97706;
                }

                .booking-page .bp-stats-scorecard .bp-stat-icon.is-green {
                background: rgba(22, 128, 74, .18);
                color: #16804a;
                }

                .booking-page .bp-stats-scorecard .bp-stat strong {
                display: block;
                font-size: 26px;
                font-weight: 800;
                color: var(--bp-ink);
                line-height: 1.2;
                }

                .booking-page .bp-stats-scorecard .bp-stat p {
                margin: 6px 0 0;
                color: var(--bp-muted);
                font-size: 11px;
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

                .booking-page .bp-alert.is-error ul {
                margin: 6px 0 0 18px;
                }

                .booking-page .bp-alert.is-success {
                background: rgba(220, 252, 231, .88);
                color: #166534;
                border: 1px solid rgba(74, 222, 128, .35);
                font-weight: 600;
                }

                /* MAIN TABLE CARD & TOOLBAR */
                .booking-page .bp-card {
                background: var(--bp-glass-bg);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                border: var(--bp-glass-border);
                box-shadow: var(--bp-glass-shadow);
                border-radius: 16px;
                overflow: hidden;
                max-width: 100%;
                }

                .booking-page .bp-table-top-controls {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px 16px;
                padding: 12px 18px;
                background: rgba(255, 255, 255, .25);
                border-bottom: 1px solid var(--bp-line);
                }

                .booking-page .bp-per-page {
                display: inline-flex;
                align-items: center;
                gap: 9px;
                font-size: 13px;
                font-weight: 600;
                color: var(--bp-muted);
                white-space: nowrap;
                }

                .booking-page .bp-per-page label,
                .booking-page .bp-per-page span {
                margin: 0;
                font-size: 13px;
                font-weight: 600;
                color: var(--bp-muted);
                line-height: 1.4;
                }

                .booking-page .bp-per-page select {
                width: auto;
                min-width: 74px;
                height: 36px;
                padding: 0 32px 0 13px;
                border-radius: 10px;
                border: 1px solid rgba(22, 54, 38, .15);
                background-color: #ffffff;
                color: var(--bp-ink);
                font-size: 13px;
                font-weight: 700;
                line-height: 34px;
                cursor: pointer;
                outline: none;
                appearance: none;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%234c6456' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
                background-repeat: no-repeat;
                background-position: right 10px center;
                background-size: 14px 14px;
                transition: border-color .18s ease, box-shadow .18s ease;
                }

                .booking-page .bp-per-page select:hover,
                .booking-page .bp-per-page select:focus {
                border-color: var(--bp-green);
                box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
                }

                .booking-page .bp-toolbar {
                margin-left: auto;
                display: flex;
                gap: 10px;
                align-items: center;
                flex-wrap: wrap;
                min-width: 0;
                }

                .booking-page .bp-search {
                position: relative;
                flex: 0 1 280px;
                width: 280px;
                min-width: 180px;
                }

                .booking-page .bp-search input {
                width: 100%;
                height: 40px;
                padding: 0 34px 0 38px;
                border: 1px solid rgba(22, 54, 38, .12);
                border-radius: 12px;
                background: rgba(255, 255, 255, .78);
                color: var(--bp-ink);
                font-size: 12.5px;
                font-weight: 500;
                outline: none;
                transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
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
                }

                .booking-page .bp-search-clear:hover {
                background: rgba(31, 122, 73, .16);
                color: var(--bp-green);
                }

                .booking-page .bp-filter {
                height: 40px;
                padding: 0 12px;
                border: 1px solid rgba(22, 54, 38, .12);
                border-radius: 12px;
                background: rgba(255, 255, 255, .78);
                color: var(--bp-ink);
                font-size: 12.5px;
                font-weight: 600;
                width: 160px;
                min-width: 145px;
                flex: 0 0 160px;
                cursor: pointer;
                transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
                }

                .booking-page .bp-filter:focus,
                .booking-page .bp-search input:focus {
                background: #fff;
                border-color: var(--bp-green);
                box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
                outline: none;
                }

                .booking-page .bp-reset-btn {
                height: 40px;
                padding: 0 14px;
                border-radius: 12px;
                border: 1px solid rgba(31, 122, 73, .24);
                background: rgba(255, 255, 255, .88);
                color: var(--bp-green);
                font-size: 12.5px;
                font-weight: 700;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                white-space: nowrap;
                flex-shrink: 0;
                transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
                }

                .booking-page .bp-reset-btn svg {
                width: 14px;
                height: 14px;
                }

                .booking-page .bp-reset-btn:hover {
                background: #f2f9f5;
                border-color: rgba(31, 122, 73, .38);
                color: #155934;
                transform: translateY(-1px);
                }

                /* TABLE STYLING */
                .booking-page .bp-table-wrap {
                width: 100%;
                max-width: 100%;
                min-width: 0;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                transition: opacity .15s ease;
                }

                .booking-page .bp-table-wrap.is-loading {
                opacity: .55;
                }

                .booking-page table {
                width: 100%;
                max-width: 100%;
                border-collapse: collapse;
                min-width: 780px;
                font-size: 13px;
                }

                .booking-page table.is-empty {
                min-width: 0;
                table-layout: fixed;
                }

                .booking-page th {
                padding: 13px 20px;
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
                padding: 16px 20px;
                border-bottom: 1px solid rgba(22, 54, 38, .06);
                vertical-align: middle;
                font-size: 12.5px;
                line-height: 1.5;
                color: var(--bp-ink);
                transition: background .18s ease;
                }

                .booking-page table:not(.is-empty) th:nth-child(1),
                .booking-page table:not(.is-empty) td:nth-child(1) {
                width: 24%;
                }

                .booking-page table:not(.is-empty) th:nth-child(2),
                .booking-page table:not(.is-empty) td:nth-child(2) {
                width: 24%;
                }

                .booking-page table:not(.is-empty) th:nth-child(3),
                .booking-page table:not(.is-empty) td:nth-child(3) {
                width: 30%;
                }

                .booking-page table:not(.is-empty) th:nth-child(4),
                .booking-page table:not(.is-empty) td:nth-child(4) {
                width: 12%;
                text-align: left;
                white-space: nowrap;
                }

                .booking-page table:not(.is-empty) th:last-child,
                .booking-page table:not(.is-empty) td:last-child {
                width: 1%;
                white-space: nowrap;
                text-align: right;
                padding-right: 18px;
                }

                .booking-page td.bp-empty-cell {
                width: 100%;
                text-align: center;
                white-space: normal;
                padding: 0;
                border-bottom: 0;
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
                max-width: 240px;
                white-space: normal;
                line-height: 1.45;
                margin-top: 2px;
                }

                .booking-page .bp-sub {
                display: block;
                color: var(--bp-subtle);
                font-size: 11px;
                font-weight: 500;
                margin-top: 2px;
                line-height: 1.4;
                }

                /* STATUS PILLS */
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

                .bp-status > span:not(.bp-status-dot) {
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
                border: 1px solid rgba(217, 119, 6, .2);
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
                opacity: 1;
                visibility: visible;
                transition: transform .18s ease, background .18s ease;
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

                .bp-approve {
                background: #1f7a49 !important;
                border-color: #1f7a49 !important;
                color: #ffffff !important;
                opacity: 1 !important;
                visibility: visible !important;
                }

                .bp-approve:hover:not(:disabled) {
                background: #176139 !important;
                border-color: #176139 !important;
                color: #ffffff !important;
                }

                .bp-reject {
                background: #fee2e2 !important;
                border-color: rgba(220, 38, 38, .22) !important;
                color: #b91c1c !important;
                opacity: 1 !important;
                visibility: visible !important;
                }

                .bp-reject:hover {
                background: #fecaca !important;
                }

                .bp-revision {
                background: #fef3c7 !important;
                border-color: rgba(217, 119, 6, .24) !important;
                color: #92400e !important;
                opacity: 1 !important;
                visibility: visible !important;
                }

                .bp-revision:hover {
                background: #fde68a !important;
                }

                .booking-page .bp-detail-open {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                width: max-content;
                min-height: 34px;
                padding: 8px 13px;
                border: 1px solid rgba(22, 163, 74, .24);
                border-radius: 9px;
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
                }

                .booking-page .bp-detail-open svg {
                width: 15px;
                height: 15px;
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
                white-space: nowrap;
                }

                .booking-page .bp-conflict-chip svg {
                width: 11px;
                height: 11px;
                }

                /* EMPTY STATE & PAGINATION */
                .booking-page .bp-empty {
                padding: 46px 20px;
                text-align: center;
                color: var(--bp-muted);
                font-size: 13px;
                max-width: 100%;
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

                .booking-page .bp-empty-sub {
                margin-top: 5px;
                }

                .booking-page .bp-pagination {
                padding: 14px 18px;
                border-top: 1px solid var(--bp-line);
                background: rgba(255, 255, 255, .25);
                display: flex;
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
                display: inline-flex;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                transition: background .18s ease, color .18s ease, border-color .18s ease;
                user-select: none;
                }

                .booking-page .bp-page-btn svg {
                width: 14px;
                height: 14px;
                }

                .booking-page a.bp-page-btn:hover {
                background: #f2f8f4;
                border-color: rgba(31, 122, 73, .32);
                color: var(--bp-green);
                }

                .booking-page .bp-page-btn.is-active {
                background: var(--bp-green);
                border-color: var(--bp-green);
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

                /* ==========================================================================
                DRAWER TINJAU PENGAJUAN & PRIORITAS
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
                position: relative;
                z-index: 25;
                touch-action: none;
                }

                .sipadu-booking-panel-header > div {
                min-width: 0;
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
                position: relative;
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
                }

                .bp-request-detail-row.is-full,
                .bp-request-detail-row:nth-child(7) {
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
                overflow-wrap: anywhere;
                white-space: pre-wrap;
                }

                .bp-request-detail-row .bp-detail-secondary {
                display: block;
                margin-top: 4px;
                color: #5c7265;
                font-size: 12px;
                font-weight: 500;
                overflow-wrap: anywhere;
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
                max-width: 100%;
                border: 0;
                background: transparent;
                color: #237c4d;
                padding: 0;
                font-size: 12px;
                font-weight: 700;
                cursor: pointer;
                box-shadow: none !important;
                }

                .bp-request-document button svg {
                width: 14px;
                height: 14px;
                flex-shrink: 0;
                }

                .bp-document-empty {
                color: #839187;
                font-size: 11px;
                }

                /* RIWAYAT CATATAN ADMIN */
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
                flex-wrap: wrap;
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

                /* PENGAJUAN BENTROK */
                .bp-conflict-section {
                margin-top: 20px;
                }

                .bp-conflict-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 6px 10px;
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

                .bp-conflict-title svg {
                width: 15px;
                height: 15px;
                flex-shrink: 0;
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
                flex-wrap: wrap;
                gap: 10px;
                }

                .bp-conflict-code {
                color: #4c6456;
                font-size: 11.5px;
                font-weight: 800;
                }

                .bp-prioritize-btn {
                border: 0;
                border-radius: 9px;
                background: #1f7a49;
                color: #fff;
                padding: 6px 12px;
                font-size: 11.5px;
                font-weight: 700;
                cursor: pointer;
                transition: background .2s ease;
                }

                .bp-prioritize-btn:hover {
                background: #176139;
                }

                .bp-conflict-card h4 {
                margin: 10px 0 4px;
                color: #163626;
                font-size: 14px;
                font-weight: 800;
                line-height: 1.4;
                overflow-wrap: anywhere;
                }

                .bp-conflict-meta {
                margin: 0;
                color: #64786c;
                font-size: 12px;
                overflow-wrap: anywhere;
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
                overflow-wrap: anywhere;
                }

                /* RIWAYAT KEPUTUSAN */
                .bp-drawer-history {
                margin-top: 18px;
                padding-top: 14px;
                border-top: 1px solid rgba(22, 54, 38, .08);
                position: relative;
                z-index: 1;
                }

                .bp-drawer-history > strong {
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

                /* FOOTER TOMBOL KEPUTUSAN DRAWER */
                .bp-drawer-actions {
                position: sticky;
                bottom: 0;
                z-index: 25;
                margin: 0;
                padding: 14px 22px 18px;
                border-top: 1px solid rgba(22, 54, 38, .08);
                background: rgba(255, 255, 255, .94);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                box-shadow: 0 -6px 18px rgba(22, 54, 38, .04);
                flex-shrink: 0;
                }

                .bp-drawer-actions > .bp-btn {
                width: 100%;
                min-height: 42px;
                border-radius: 12px;
                font-size: 12.5px;
                font-weight: 700;
                white-space: normal;
                line-height: 1.35;
                }

                .bp-drawer-actions-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 9px;
                margin-top: 9px;
                }

                .bp-drawer-actions-row .bp-btn {
                min-height: 40px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 700;
                }

                /* PENAMPIL PDF + BLUR */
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
                gap: 12px;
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

                /* MODAL KEPUTUSAN + BLUR */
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

                .bp-conflict-reason {
                display: none;
                }

                .bp-conflict-reason p {
                margin-top: 6px;
                }

                .bp-modal-actions {
                display: flex;
                justify-content: flex-end;
                flex-wrap: wrap;
                gap: 10px;
                margin-top: 18px;
                }

                .sipadu-booking-modal .bp-confirm {
                background: #1f7a49 !important;
                color: #ffffff !important;
                }

                .sipadu-booking-modal .bp-confirm:hover:not(:disabled) {
                background: #176139 !important;
                }

                .sipadu-booking-modal .bp-cancel {
                background: #eef2ef !important;
                color: #3c5446 !important;
                }

                /* RESPONSIVE */
                @media (max-width: 900px) {
                .booking-page .bp-stats-scorecard {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                }
                }

                @media (max-width: 768px) {
                .booking-page .bp-heading {
                flex-direction: column;
                align-items: flex-start;
                }
                }

                @media (max-width: 640px) {
                .bp-history-step {
                flex-basis: 114px;
                min-width: 114px;
                }
                }

                @media (max-width: 600px) {
                .booking-page .bp-empty {
                padding: 34px 16px;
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

                .bp-drawer-actions {
                padding: 13px 16px 18px;
                }

                .bp-drawer-actions-row {
                grid-template-columns: 1fr;
                }

                .bp-request-documents,
                .bp-request-detail-list {
                grid-template-columns: 1fr;
                }

                .bp-request-detail-row.is-full,
                .bp-request-detail-row:nth-child(7) {
                grid-column: auto;
                min-height: 0;
                height: auto;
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
                }
                }

                @media (max-width: 520px) {
                .booking-page .bp-stats-scorecard {
                grid-template-columns: 1fr;
                gap: 10px;
                }

                .booking-page .bp-stats-scorecard .bp-stat {
                padding: 13px;
                }

                .booking-page .bp-stats-scorecard .bp-stat strong {
                font-size: 22px;
                }

                .booking-page .bp-heading h1 {
                font-size: 21px;
                }

                .booking-page .bp-table-top-controls {
                align-items: stretch;
                flex-direction: column;
                gap: 12px;
                padding: 12px;
                }

                .booking-page .bp-toolbar {
                width: 100%;
                margin-left: 0;
                flex-wrap: wrap;
                }

                .booking-page .bp-search {
                flex: 1 1 100%;
                width: 100%;
                min-width: 0;
                }

                .booking-page .bp-filter {
                flex: 1 1 140px;
                width: auto;
                min-width: 0;
                }

                .booking-page .bp-reset-btn {
                flex: 0 0 auto;
                }

                .booking-page .bp-pagination {
                padding: 12px;
                }

                .booking-page .bp-pagination-nav {
                margin-left: 0;
                width: 100%;
                justify-content: center;
                }

                .bp-modal-actions .bp-btn {
                flex: 1 1 auto;
                }
                }
                </style>

                <div class="booking-page">
                    <div class="bp-heading">
                        <div>
                            <h1>Kelola Peminjaman Auditorium</h1>
                            <p>Kelola pengajuan peminjaman, periksa jadwal, dan tentukan keputusan untuk setiap permohonan.</p>
                        </div>
                    </div>

                    <section class="bp-scorecard" aria-label="Ringkasan pengajuan">
                        <div class="bp-stats-scorecard">
                            <article class="bp-stat">
                                <div class="bp-stat-top">
                                    <small>Total Pengajuan</small>
                                    <span class="bp-stat-icon"><i data-lucide="clipboard-list"></i></span>
                                </div>
                                <strong>{{ $scorecardTotal }}</strong>
                                <p>Seluruh pengajuan masuk</p>
                            </article>
                            <article class="bp-stat">
                                <div class="bp-stat-top">
                                    <small>Pending</small>
                                    <span class="bp-stat-icon is-warning"><i data-lucide="clock"></i></span>
                                </div>
                                <strong>{{ $scorecardPending }}</strong>
                                <p>Menunggu verifikasi Admin</p>
                            </article>
                            <article class="bp-stat">
                                <div class="bp-stat-top">
                                    <small>Pengajuan Hari Ini</small>
                                    <span class="bp-stat-icon is-green"><i data-lucide="calendar-days"></i></span>
                                </div>
                                <strong>{{ $scorecardToday }}</strong>
                                <p>Pengajuan masuk hari ini</p>
                            </article>
                        </div>
                    </section>

                    @if($errors->any())
                    <div class="bp-alert is-error">
                        <strong>Pengajuan belum dapat diproses.</strong>
                        <ul>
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

                    <div class="bp-card">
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

                            <form method="GET" action="{{ route('admin.bookings') }}" class="bp-toolbar" id="bookingFilterForm">
                                <div class="bp-search">
                                    <span class="bp-search-icon">
                                        <i data-lucide="search"></i>
                                    </span>
                                    <input
                                        type="text"
                                        name="q"
                                        id="bookingSearchInput"
                                        value="{{ request('q') }}"
                                        placeholder="Cari..."
                                        autocomplete="off">
                                    <button
                                        type="button"
                                        class="bp-search-clear {{ request('q') ? 'show' : '' }}"
                                        id="clearBookingSearch"
                                        aria-label="Hapus pencarian">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M18 6 6 18" />
                                            <path d="m6 6 12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <input
                                    class="bp-filter"
                                    type="date"
                                    name="date"
                                    id="bookingDateInput"
                                    value="{{ request('date') }}"
                                    aria-label="Filter tanggal"
                                    title="Pilih tanggal untuk langsung menampilkan data">

                                <a class="bp-reset-btn" href="{{ route('admin.bookings') }}" id="resetBookingFilter" title="Reset filter tanggal dan pencarian">
                                    <i data-lucide="rotate-ccw"></i>
                                    <span>Reset</span>
                                </a>
                            </form>
                        </div>

                        <div class="bp-table-wrap" id="bookingTableWrap">
                            <table class="{{ $bookings->isEmpty() ? 'is-empty' : '' }}">
                                <thead>
                                    <tr>
                                        <th>Pengajuan</th>
                                        <th>Peminjam</th>
                                        <th>Auditorium & Jadwal</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($bookings as $b)
                                    @php
                                    $statusClass = $statusClasses[$b->status] ?? 'st-cancelled';
                                    $bookingCode = $formatBookingCode($b);
                                    $conflicts = $b->relationLoaded('conflicts') ? $b->conflicts : collect();
                                    $conflictCount = $conflicts->count();
                                    @endphp
                                    <tr>
                                        <td>
                                            <span class="bp-code">{{ $bookingCode }}</span>
                                            @if($conflictCount > 0)
                                            <span class="bp-conflict-chip">
                                                <i data-lucide="alert-triangle"></i>
                                                {{ $conflictCount + 1 }} Bentrok
                                            </span>
                                            @endif
                                            <span class="bp-sub">{{ $b->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</span>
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
                                                {{ $b->status }}
                                            </span>
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                class="bp-detail-open"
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
                                                <strong>Tidak ada pengajuan ditemukan</strong>
                                                <div class="bp-empty-sub">Coba ubah kata kunci atau filter pencarian.</div>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="bp-pagination" id="bookingPagination">
                            @if($paginator->total() > 0)
                            <div class="bp-pagination-info">
                                Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
                            </div>

                            <nav class="bp-pagination-nav" aria-label="Navigasi Halaman">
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

                    {{-- TEMPLATE PANEL TINJAUAN & PRIORITAS --}}
                    <div id="bpDrawerTemplates">
                        @foreach($drawerItems as $item)
                        @php
                        $itemStatusClass = $statusClasses[$item->status] ?? 'st-cancelled';
                        $itemCode = $formatBookingCode($item);
                        $itemSession = $formatSessionRange($item);
                        $itemConflicts = $item->relationLoaded('conflicts') ? $item->conflicts : collect();
                        $approvedConflicts = $itemConflicts->where('status', 'Disetujui')->count();
                        $pendingConflicts = $itemConflicts->where('status', 'Pending')->count();
                        $totalConflicts = $itemConflicts->count();

                        $submittedAtFormatted = $item->created_at
                        ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
                        : '—';

                        $adminNoteHistories = $collectFeedbacks($item);
                        $orderedHistories = $item->histories->sortBy([['created_at', 'asc'], ['id', 'asc']])->values();
                        $firstHistory = $orderedHistories->first();
                        $hasInitialPending = $firstHistory && strtolower(trim((string) ($firstHistory->to_status ?? ''))) === 'pending';

                        $pendingTimeFormatted = ($hasInitialPending && $firstHistory->created_at)
                        ? \Carbon\Carbon::parse($firstHistory->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i')
                        : $submittedAtFormatted;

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
                                            {{ $item->status === 'Pending' ? 'Pending' : $item->status }}
                                        </span>
                                    </div>

                                    <h3>{{ $item->event_name }}</h3>
                                    <p class="bp-drawer-date">
                                        {{ $item->booking_date->translatedFormat('d M Y') }} / {{ $itemSession }}
                                    </p>

                                    <div class="bp-request-detail-list">
                                        <div class="bp-request-detail-row"><small>Nama Peminjam</small><strong>{{ $item->user->name ?? '—' }}</strong><span class="bp-detail-secondary">{{ $item->user->email ?? '—' }}</span></div>
                                        <div class="bp-request-detail-row"><small>Nomor Telepon</small><strong>{{ $item->user->phone ?? '—' }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Organisasi</small><strong>{{ $item->organization ?: '—' }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Auditorium</small><strong>{{ $item->auditorium->name ?? '—' }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Nama Kegiatan</small><strong>{{ $item->event_name ?: '—' }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Tanggal Kegiatan</small><strong>{{ $item->booking_date ? $item->booking_date->translatedFormat('d F Y') : '—' }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Deskripsi Kegiatan</small>
                                            <p>{{ $item->event_description ?: 'Tidak ada deskripsi kegiatan.' }}</p>
                                        </div>
                                        <div class="bp-request-detail-row"><small>Sesi Peminjaman</small><strong>{{ $itemSession }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Nomor Surat</small><strong>{{ $item->surat_number ?: '—' }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Tanggal Pengajuan</small><strong>{{ $item->created_at ? $item->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') : '—' }}</strong></div>
                                        <div class="bp-request-detail-row"><small>Tanggal Surat</small><strong>{{ $item->surat_date ? \Carbon\Carbon::parse($item->surat_date)->translatedFormat('d F Y') : '—' }}</strong></div>
                                    </div>

                                    <div class="bp-request-documents">
                                        <div class="bp-request-document">
                                            <small>Surat Permohonan</small>
                                            @if($item->surat_path)
                                            <button type="button" data-preview-pdf="{{ route('admin.booking.letter', $item) }}"><i data-lucide="file-text"></i> Pratinjau surat</button>
                                            @else
                                            <span class="bp-document-empty">Belum dilampirkan</span>
                                            @endif
                                        </div>
                                        <div class="bp-request-document">
                                            <small>Proposal Kegiatan</small>
                                            @if($item->proposal_path)
                                            <button type="button" data-preview-pdf="{{ route('admin.booking.proposal', $item) }}"><i data-lucide="file-text"></i> Pratinjau proposal</button>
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
                                                    Sudah Disetujui
                                                </span>
                                                @else
                                                <button
                                                    type="button"
                                                    class="bp-prioritize-btn"
                                                    data-open-drawer="{{ $conflict->id }}"
                                                    data-booking-subtitle="{{ $conflictCode }}">
                                                    Prioritaskan Ini
                                                </button>
                                                @endif
                                            </div>

                                            <h4>{{ $conflict->event_name }}</h4>
                                            <p class="bp-conflict-meta">
                                                {{ $conflict->organization }} • {{ $conflictSession }}
                                            </p>

                                            <div class="bp-conflict-tags">
                                                <span>{{ $conflict->organization }}</span>
                                                <span>{{ $conflict->auditorium->name ?? '—' }}</span>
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
                                                <small>{{ $submittedAtFormatted }}</small>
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
                                        $stepStatus = strtolower(trim((string) ($history->to_status ?? '')));
                                        $cleanHistoryNote = $history->note ? $simplifyAutoNote((string) $history->note) : '';

                                        if ($cleanHistoryNote === '') {
                                        $cleanHistoryNote = $defaultStatusNote($history->to_status ?? null);
                                        }

                                        $stepClass = match (true) {
                                        $isLastHistory && $isCurrentOngoing => 'is-ongoing',
                                        in_array($stepStatus, ['ditolak', 'rejected'], true) => 'is-rejected',
                                        in_array($stepStatus, ['disetujui', 'approved', 'dibatalkan', 'cancelled', 'canceled'], true) => 'is-final',
                                        default => 'is-completed',
                                        };
                                        @endphp
                                        <div class="bp-history-step {{ $stepClass }}">
                                            <div class="bp-history-step-circle">{{ $stepNumber }}</div>
                                            <div class="bp-history-step-content">
                                                <span>{{ $history->to_status }}</span>
                                                <small>{{ $history->created_at ? \Carbon\Carbon::parse($history->created_at)->timezone('Asia/Jakarta')->format('d/m/Y · H:i') : '—' }}</small>
                                                <p>{{ $cleanHistoryNote }}</p>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            @if($item->status === 'Pending')
                            <div class="bp-drawer-actions">
                                <button
                                    type="button"
                                    class="bp-btn bp-approve"
                                    data-decision-id="{{ $item->id }}"
                                    data-decision-status="Disetujui"
                                    data-approved-conflicts="{{ $approvedConflicts }}"
                                    data-pending-conflicts="{{ $pendingConflicts }}"
                                    @disabled($approvedConflicts> 0)>
                                    @if($approvedConflicts > 0)
                                    Jadwal Sudah Terkunci ({{ $approvedConflicts }} Disetujui)
                                    @elseif($pendingConflicts > 0)
                                    Setujui & Tolak Otomatis ({{ $pendingConflicts }} Pengajuan Lain)
                                    @else
                                    Setujui Pengajuan
                                    @endif
                                </button>

                                <div class="bp-drawer-actions-row">
                                    <button
                                        type="button"
                                        class="bp-btn bp-revision"
                                        data-decision-id="{{ $item->id }}"
                                        data-decision-status="Perlu Revisi"
                                        data-approved-conflicts="0"
                                        data-pending-conflicts="0">
                                        Minta Revisi
                                    </button>
                                    <button
                                        type="button"
                                        class="bp-btn bp-reject"
                                        data-decision-id="{{ $item->id }}"
                                        data-decision-status="Ditolak"
                                        data-approved-conflicts="0"
                                        data-pending-conflicts="0">
                                        Tolak Pengajuan
                                    </button>
                                </div>
                            </div>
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
                            <h2 id="bookingDrawerTitle">Tinjau Pengajuan & Prioritas</h2>
                            <p id="bookingDrawerSubtitle">Periksa detail pengajuan sebelum mengambil keputusan.</p>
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
                            <strong>Pratinjau Surat Permohonan</strong>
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
                        <p id="decisionDescription">Pastikan data pengajuan telah diperiksa sebelum keputusan disimpan.</p>

                        <form method="POST" id="decisionForm" data-action-base="{{ url('/admin/pengajuan') }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" id="decisionStatus">

                            <div id="normalNote">
                                <label for="adminNote" id="adminNoteLabel">Catatan Admin (opsional)</label>
                                <textarea name="admin_note" id="adminNote" placeholder="Tambahkan catatan untuk peminjam..."></textarea>
                            </div>

                            <div id="conflictReason" class="bp-conflict-reason">
                                <label for="conflictNote">Alasan penolakan otomatis pengajuan yang bentrok (wajib)</label>
                                <textarea
                                    name="conflict_rejection_reason"
                                    id="conflictNote"
                                    placeholder="Jelaskan alasan prioritas atau keputusan BUK..."></textarea>
                                <p>
                                    Pengajuan lain yang menggunakan auditorium dan waktu yang beririsan akan ditolak otomatis setelah pengajuan ini disetujui. Pastikan pertimbangan prioritas sudah dilakukan.
                                </p>
                            </div>

                            <div class="bp-modal-actions">
                                <button type="button" class="bp-btn bp-cancel" onclick="closeDecisionModal()">Batal</button>
                                <button type="submit" class="bp-btn bp-confirm" id="decisionSubmit">Simpan Keputusan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                    function hoistFloatingLayers() {
                        ['bookingOverlay', 'bookingPanel', 'pdfPreviewModal', 'decisionModal'].forEach(function(id) {
                            const matches = document.querySelectorAll('#' + id);
                            if (!matches.length) return;
                            const activeEl = matches[matches.length - 1];
                            matches.forEach(function(el) {
                                if (el !== activeEl) el.remove();
                            });
                            if (activeEl.parentElement !== document.body) {
                                document.body.appendChild(activeEl);
                            }
                        });
                    }

                    hoistFloatingLayers();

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
                        hoistFloatingLayers();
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

                        subtitle.textContent = (button && button.dataset.bookingSubtitle) ?
                            button.dataset.bookingSubtitle :
                            'Periksa detail pengajuan sebelum mengambil keputusan.';

                        if (window.lucide) window.lucide.createIcons();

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

                    function openPdfPreview(url) {
                        hoistFloatingLayers();
                        const modal = document.getElementById('pdfPreviewModal');
                        const frame = document.getElementById('pdfPreviewFrame');

                        if (document.activeElement instanceof HTMLElement) {
                            document.activeElement.blur();
                        }

                        lockPageScroll();
                        frame.src = url;
                        modal.classList.add('is-open');
                    }

                    function closePdfPreview() {
                        const modal = document.getElementById('pdfPreviewModal');
                        const frame = document.getElementById('pdfPreviewFrame');

                        modal.classList.remove('is-open');
                        frame.src = 'about:blank';
                        unlockPageScroll();
                    }

                    function openDecisionModal(id, status, approvedConflicts, pendingConflicts) {
                        hoistFloatingLayers();
                        const modal = document.getElementById('decisionModal');
                        const form = document.getElementById('decisionForm');

                        if (document.activeElement instanceof HTMLElement) {
                            document.activeElement.blur();
                        }

                        const isApprove = status === 'Disetujui';
                        const isRevision = status === 'Perlu Revisi';
                        const isReject = status === 'Ditolak';
                        const requiresNote = isRevision || isReject;
                        const slotLocked = approvedConflicts > 0;

                        form.action = form.dataset.actionBase + '/' + id + '/keputusan';
                        document.getElementById('decisionStatus').value = status;

                        document.getElementById('decisionTitle').textContent = isApprove ?
                            (pendingConflicts > 0 ? 'Setujui & Tolak Otomatis (' + pendingConflicts + ' Pengajuan Lain)' : 'Setujui Pengajuan') :
                            (isRevision ? 'Minta Revisi Pengajuan' : 'Tolak Pengajuan');

                        document.getElementById('decisionDescription').textContent = isRevision ?
                            'Pengajuan akan dikembalikan kepada peminjam untuk diperbaiki. Tuliskan bagian yang perlu direvisi pada catatan admin.' :
                            (isReject ?
                                'Pengajuan akan ditetapkan sebagai Ditolak. Tuliskan alasan penolakan pada catatan admin agar peminjam memahami keputusan BUK.' :
                                (slotLocked ?
                                    'Pengajuan tidak dapat disetujui karena terdapat peminjaman yang sudah disetujui pada waktu yang beririsan.' :
                                    (pendingConflicts > 0 ?
                                        'Ada ' + pendingConflicts + ' pengajuan lain yang jadwalnya beririsan. Jika dilanjutkan, pengajuan lain tersebut akan ditolak otomatis.' :
                                        'Pengajuan akan ditetapkan sebagai Disetujui dan jadwal auditorium dikunci.'
                                    )
                                )
                            );

                        const conflictReason = document.getElementById('conflictReason');
                        const conflictNote = document.getElementById('conflictNote');
                        const decisionSubmit = document.getElementById('decisionSubmit');
                        const adminNoteLabel = document.getElementById('adminNoteLabel');
                        const adminNote = document.getElementById('adminNote');

                        document.getElementById('normalNote').style.display = 'block';
                        adminNote.required = requiresNote;
                        adminNote.setCustomValidity('');

                        if (adminNoteLabel) {
                            adminNoteLabel.textContent = requiresNote ? 'Catatan Admin (wajib)' : 'Catatan Admin (opsional)';
                        }

                        adminNote.placeholder = isRevision ?
                            'Jelaskan bagian pengajuan atau dokumen yang perlu direvisi...' :
                            (isReject ? 'Jelaskan alasan penolakan pengajuan...' : 'Tambahkan catatan untuk peminjam...');

                        const showConflict = isApprove && pendingConflicts > 0 && !slotLocked;
                        conflictReason.style.display = showConflict ? 'block' : 'none';
                        conflictNote.required = showConflict;

                        decisionSubmit.disabled = slotLocked;
                        decisionSubmit.style.opacity = slotLocked ? '.45' : '1';
                        decisionSubmit.textContent = slotLocked ?
                            'Jadwal Sudah Terkunci' :
                            (isRevision ? 'Kirim Permintaan Revisi' : 'Simpan Keputusan');

                        adminNote.value = '';
                        conflictNote.value = '';

                        lockPageScroll();
                        modal.classList.add('is-open');
                    }

                    function closeDecisionModal() {
                        document.getElementById('decisionModal').classList.remove('is-open');
                        unlockPageScroll();
                    }

                    (function() {
                        const topControlsWrap = document.getElementById('bookingTableTopControls');
                        const tableWrap = document.getElementById('bookingTableWrap');
                        const paginationWrap = document.getElementById('bookingPagination');
                        const templatesWrap = document.getElementById('bpDrawerTemplates');
                        const exportBtn = document.getElementById('exportBookingBtn');

                        if (!topControlsWrap || !tableWrap) return;

                        let debounceTimer = null;
                        let activeController = null;

                        const getSearchInput = () => document.getElementById('bookingSearchInput');
                        const getDateInput = () => document.getElementById('bookingDateInput');
                        const getFilterForm = () => document.getElementById('bookingFilterForm');

                        function toggleClearButton() {
                            const searchInput = getSearchInput();
                            const clearBtn = document.getElementById('clearBookingSearch');
                            if (!clearBtn || !searchInput) return;
                            clearBtn.classList.toggle('show', searchInput.value.trim().length > 0);
                        }

                        function buildFilterUrl() {
                            const form = getFilterForm();
                            const searchInput = getSearchInput();
                            const dateInput = getDateInput();
                            const baseAction = form ? form.action : window.location.pathname;
                            const url = new URL(baseAction, window.location.origin);
                            const searchValue = searchInput ? searchInput.value.trim() : '';
                            const auditoriumValue = form?.elements.auditorium ? form.elements.auditorium.value : '';
                            const dateValue = dateInput ? dateInput.value : '';
                            const perPageSelect = document.getElementById('bookingPerPageSelect');
                            const perPageValue = perPageSelect ? perPageSelect.value : '';

                            if (searchValue) url.searchParams.set('q', searchValue);
                            if (auditoriumValue) url.searchParams.set('auditorium', auditoriumValue);
                            if (dateValue) url.searchParams.set('date', dateValue);
                            if (perPageValue) url.searchParams.set('per_page', perPageValue);

                            return url.toString();
                        }

                        async function fetchFilteredBookings(targetUrl) {
                            if (activeController) activeController.abort();

                            activeController = new AbortController();
                            tableWrap.classList.add('is-loading');

                            try {
                                const response = await fetch(targetUrl, {
                                    signal: activeController.signal,
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'text/html'
                                    }
                                });

                                if (!response.ok) return;

                                const html = await response.text();
                                const doc = new DOMParser().parseFromString(html, 'text/html');

                                const nextTopControls = doc.getElementById('bookingTableTopControls');
                                const nextTable = doc.getElementById('bookingTableWrap');
                                const nextPagination = doc.getElementById('bookingPagination');
                                const nextTemplates = doc.getElementById('bpDrawerTemplates');

                                if (nextTopControls && topControlsWrap) topControlsWrap.innerHTML = nextTopControls.innerHTML;
                                if (nextTable) tableWrap.innerHTML = nextTable.innerHTML;
                                if (nextPagination && paginationWrap) paginationWrap.innerHTML = nextPagination.innerHTML;
                                if (nextTemplates && templatesWrap) templatesWrap.innerHTML = nextTemplates.innerHTML;

                                toggleClearButton();
                                hideDuplicateTopPagination();
                                window.history.replaceState({}, '', targetUrl);

                                if (exportBtn) {
                                    const parsedUrl = new URL(targetUrl, window.location.origin);
                                    exportBtn.href = "{{ route('admin.bookings.export') }}" + parsedUrl.search;
                                }

                                if (window.lucide) window.lucide.createIcons();
                            } catch (error) {
                                if (error.name !== 'AbortError') {
                                    window.location.href = targetUrl;
                                }
                            } finally {
                                tableWrap.classList.remove('is-loading');
                            }
                        }

                        document.addEventListener('input', function(event) {
                            if (event.target?.id === 'bookingSearchInput') {
                                toggleClearButton();
                                clearTimeout(debounceTimer);
                                debounceTimer = setTimeout(function() {
                                    fetchFilteredBookings(buildFilterUrl());
                                }, 250);
                            }
                        });

                        document.addEventListener('click', function(event) {
                            if (event.target.closest('#clearBookingSearch')) {
                                event.preventDefault();
                                const searchInput = getSearchInput();
                                clearTimeout(debounceTimer);
                                if (searchInput) {
                                    searchInput.value = '';
                                    toggleClearButton();
                                    searchInput.focus();
                                }
                                fetchFilteredBookings(buildFilterUrl());
                                return;
                            }

                            const dateInput = event.target.closest('#bookingDateInput');
                            if (dateInput && typeof dateInput.showPicker === 'function') {
                                try {
                                    dateInput.showPicker();
                                } catch (e) {}
                                return;
                            }

                            if (event.target.closest('#resetBookingFilter')) {
                                event.preventDefault();
                                const searchInput = getSearchInput();
                                const dateInputEl = getDateInput();
                                clearTimeout(debounceTimer);
                                if (dateInputEl) dateInputEl.value = '';
                                if (searchInput) searchInput.value = '';
                                toggleClearButton();
                                fetchFilteredBookings(buildFilterUrl());
                            }
                        });

                        document.addEventListener('change', function(event) {
                            if (event.target?.id === 'bookingPerPageSelect' || event.target?.id === 'bookingDateInput') {
                                clearTimeout(debounceTimer);
                                fetchFilteredBookings(buildFilterUrl());
                            }
                        });

                        document.addEventListener('submit', function(event) {
                            if (event.target?.id === 'bookingFilterForm') {
                                event.preventDefault();
                                clearTimeout(debounceTimer);
                                fetchFilteredBookings(buildFilterUrl());
                            }
                        });

                        toggleClearButton();
                    })();

                    document.addEventListener('click', function(event) {
                        const detailButton = event.target.closest('[data-open-drawer]');
                        if (detailButton) {
                            openBookingDrawer(detailButton.dataset.openDrawer, detailButton);
                            return;
                        }

                        const pdfButton = event.target.closest('[data-preview-pdf]');
                        if (pdfButton) {
                            openPdfPreview(pdfButton.dataset.previewPdf);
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

                        if (event.target.id === 'bookingOverlay') closeBookingDrawer();
                        if (event.target.id === 'pdfPreviewModal') closePdfPreview();
                        if (event.target.id === 'decisionModal') closeDecisionModal();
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

                    document.getElementById('adminNote')?.addEventListener('input', function() {
                        this.setCustomValidity('');
                    });

                    document.getElementById('decisionForm')?.addEventListener('submit', function(event) {
                        const status = document.getElementById('decisionStatus')?.value;
                        const adminNote = document.getElementById('adminNote');
                        if ((status === 'Perlu Revisi' || status === 'Ditolak') && adminNote && !adminNote.value.trim()) {
                            event.preventDefault();
                            adminNote.value = '';
                            adminNote.setCustomValidity(
                                status === 'Perlu Revisi' ?
                                'Catatan admin wajib diisi saat meminta revisi.' :
                                'Catatan admin wajib diisi saat menolak pengajuan.'
                            );
                            adminNote.reportValidity();
                        }
                    });

                    document.addEventListener('DOMContentLoaded', function() {
                        hoistFloatingLayers();
                        hideDuplicateTopPagination();
                        if (window.lucide) window.lucide.createIcons();
                    });
                </script>
                @endsection
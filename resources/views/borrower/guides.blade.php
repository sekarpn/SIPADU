@extends('layouts.panel')

@section('title', 'SIPADU')

@section('panel')

@php
$isPegawai = request()->routeIs('pegawai.*');
$createRoute = $isPegawai ? route('pegawai.booking.create') : route('borrower.booking.create');

// Ambil data langsung dari tabel site_contents (sumber yang sama dengan halaman Konten Informasi Admin)
$allContents = (isset($contents) && $contents instanceof \Illuminate\Support\Collection && $contents->isNotEmpty())
? $contents->sortBy('sort_order')
: \App\Models\SiteContent::orderBy('sort_order')->get();

$dbContents = $allContents->keyBy('key');
$alurRow = $dbContents->get('alur');
$sopRow = $dbContents->get('sop');
$faqRow = $dbContents->get('faq');
$contactRow = $dbContents->get('contact');

$decodeJson = function ($row) {
$raw = trim((string) data_get($row, 'body', ''));
if ($raw === '') {
return null;
}
$decoded = json_decode($raw, true);
return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : null;
};

// =========================================================================
// 1. PARSING ALUR PENGAJUAN (100% DARI KONTEN ADMIN)
// =========================================================================
$flowSteps = [];
$alurJson = $decodeJson($alurRow);
$alurRaw = trim((string) data_get($alurRow, 'body', ''));

if (is_array($alurJson)) {
$items = isset($alurJson['items']) && is_array($alurJson['items']) ? $alurJson['items'] : $alurJson;
foreach ($items as $item) {
if (!is_array($item)) {
continue;
}
$itemTitle = trim((string) ($item['title'] ?? $item['label'] ?? $item['heading'] ?? ''));
$desc = trim((string) ($item['description'] ?? $item['desc'] ?? $item['content'] ?? $item['body'] ?? ''));
$actor = trim((string) ($item['actor'] ?? $item['badge'] ?? $item['subtitle'] ?? ''));

if ($itemTitle !== '' || $desc !== '') {
$flowSteps[] = [
'code' => 'TAHAP ' . str_pad(count($flowSteps) + 1, 2, '0', STR_PAD_LEFT),
'title' => $itemTitle !== '' ? $itemTitle : 'Tahap ' . (count($flowSteps) + 1),
'desc' => $desc,
'actor' => $actor,
];
}
}
} elseif ($alurRaw !== '') {
$lines = preg_match('/(?:^|\s)\d+\.\s/', $alurRaw)
? preg_split('/(?:^|\s+)(?=\d+\.\s)/', $alurRaw, -1, PREG_SPLIT_NO_EMPTY)
: preg_split('/\r\n|\r|\n/', $alurRaw, -1, PREG_SPLIT_NO_EMPTY);

foreach ($lines as $line) {
$clean = trim(preg_replace('/^\d+\.\s*/', '', $line));
if ($clean === '') {
continue;
}

$stepTitle = 'Tahap ' . (count($flowSteps) + 1);
$stepDesc = $clean;

if (str_contains($clean, ':')) {
[$t, $d] = explode(':', $clean, 2);
if (mb_strlen(trim($t)) <= 55 && trim($d) !=='' ) {
    $stepTitle=trim($t);
    $stepDesc=trim($d);
    }
    }

    $flowSteps[]=[ 'code'=> 'TAHAP ' . str_pad(count($flowSteps) + 1, 2, '0', STR_PAD_LEFT),
    'title' => $stepTitle,
    'desc' => $stepDesc,
    'actor' => '',
    ];
    }
    }

    $hasFlowCarousel = count($flowSteps) > 4;

    // =========================================================================
    // 2. PARSING SOP & KETENTUAN (100% DARI KONTEN ADMIN)
    // =========================================================================
    $sopRules = [];
    $sopJson = $decodeJson($sopRow);
    $sopRaw = trim((string) data_get($sopRow, 'body', ''));

    if (is_array($sopJson)) {
    $items = isset($sopJson['items']) && is_array($sopJson['items']) ? $sopJson['items'] : $sopJson;
    foreach ($items as $item) {
    if (!is_array($item)) {
    continue;
    }
    $itemTitle = trim((string) ($item['title'] ?? $item['label'] ?? $item['heading'] ?? ''));
    $desc = trim((string) ($item['description'] ?? $item['desc'] ?? $item['content'] ?? $item['body'] ?? ''));
    $badge = trim((string) ($item['badge'] ?? $item['tag'] ?? ''));

    if ($itemTitle !== '' || $desc !== '') {
    $sopRules[] = [
    'title' => $itemTitle !== '' ? $itemTitle : 'Ketentuan ' . str_pad(count($sopRules) + 1, 2, '0', STR_PAD_LEFT),
    'desc' => $desc,
    'badge' => $badge,
    ];
    }
    }
    } elseif ($sopRaw !== '') {
    $lines = preg_match('/(?:^|\s)\d+\.\s/', $sopRaw)
    ? preg_split('/(?:^|\s+)(?=\d+\.\s)/', $sopRaw, -1, PREG_SPLIT_NO_EMPTY)
    : preg_split('/\r\n|\r|\n/', $sopRaw, -1, PREG_SPLIT_NO_EMPTY);

    foreach ($lines as $line) {
    $clean = trim(preg_replace('/^\d+\.\s*/', '', $line));
    if ($clean === '') {
    continue;
    }

    $ruleTitle = 'Ketentuan ' . str_pad(count($sopRules) + 1, 2, '0', STR_PAD_LEFT);
    $ruleDesc = $clean;

    if (str_contains($clean, ':')) {
    [$t, $d] = explode(':', $clean, 2);
    if (mb_strlen(trim($t)) <= 60 && trim($d) !=='' ) {
        $ruleTitle=trim($t);
        $ruleDesc=trim($d);
        }
        }

        $sopRules[]=[ 'title'=> $ruleTitle,
        'desc' => $ruleDesc,
        'badge' => '',
        ];
        }
        }

        // =========================================================================
        // 3. PARSING FAQ (100% DARI KONTEN ADMIN)
        // =========================================================================
        $faqItems = [];
        $faqJson = $decodeJson($faqRow);
        $faqRaw = trim((string) data_get($faqRow, 'body', ''));

        if (is_array($faqJson)) {
        $items = isset($faqJson['items']) && is_array($faqJson['items']) ? $faqJson['items'] : $faqJson;
        foreach ($items as $item) {
        if (!is_array($item)) {
        continue;
        }
        $question = trim((string) ($item['question'] ?? $item['q'] ?? $item['title'] ?? ''));
        $answer = trim((string) ($item['answer'] ?? $item['a'] ?? $item['description'] ?? $item['desc'] ?? ''));
        if ($question !== '' && $answer !== '') {
        $faqItems[] = [
        'question' => $question,
        'answer' => $answer,
        ];
        }
        }
        } elseif ($faqRaw !== '') {
        preg_match_all('/([^?\r\n]+\?)\s*([^?]+(?=(?:\s+[^?\r\n]+\?|$)))/u', $faqRaw, $matches, PREG_SET_ORDER);
        if (count($matches) > 0) {
        foreach ($matches as $m) {
        $q = trim(preg_replace('/^\d+\.\s*/', '', $m[1]));
        $a = trim($m[2]);
        if ($q !== '' && $a !== '') {
        $faqItems[] = [
        'question' => $q,
        'answer' => $a,
        ];
        }
        }
        }
        }

        // =========================================================================
        // 4. PARSING INFORMASI KONTAK DAN LAYANAN (100% SELARAS DENGAN FORMAT ADMIN)
        // =========================================================================
        $contactItems = [];
        $contactJson = $decodeJson($contactRow);
        $contactRaw = trim((string) data_get($contactRow, 'body', ''));

        $buildContactEntry = function (string $label, string $value, string $sub = '', string $typeHint = ''): array {
        $combined = strtolower($label . ' ' . $typeHint . ' ' . $value);
        $icon = 'phone';
        $href = null;

        if ($typeHint === 'whatsapp' || str_contains($combined, 'whatsapp') || str_contains($combined, 'wa')) {
        $icon = 'message-circle';
        $digits = preg_replace('/\D+/', '', $value);
        if ($digits !== '') {
        if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
        }
        $href = 'https://wa.me/' . $digits;
        }
        } elseif ($typeHint === 'email' || str_contains($combined, 'email') || str_contains($combined, 'mail') || filter_var($value, FILTER_VALIDATE_EMAIL)) {
        $icon = 'mail';
        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
        $href = 'mailto:' . $value;
        }
        } elseif ($typeHint === 'instagram' || str_contains($combined, 'instagram') || str_contains($combined, 'ig')) {
        $icon = 'at-sign';
        if (str_starts_with($value, 'http')) {
        $href = $value;
        } elseif (str_starts_with($value, '@')) {
        $href = 'https://instagram.com/' . ltrim($value, '@');
        }
        } elseif ($typeHint === 'website' || str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
        $icon = 'globe';
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
        $href = $value;
        } elseif ($typeHint === 'website') {
        $href = 'https://' . ltrim($value, '/');
        }
        } elseif ($typeHint === 'hours' || str_contains($combined, 'jam') || str_contains($combined, 'operasional') || str_contains($combined, 'waktu')) {
        $icon = 'clock';
        } elseif ($typeHint === 'address' || str_contains($combined, 'lokasi') || str_contains($combined, 'alamat') || str_contains($combined, 'gedung') || str_contains($combined, 'biro')) {
        $icon = 'map-pin';
        } elseif ($typeHint === 'phone' || str_contains($combined, 'telepon') || str_contains($combined, 'telp')) {
        $icon = 'phone';
        $telDigits = preg_replace('/[^\d+]/', '', $value);
        if ($telDigits !== '') {
        $href = 'tel:' . $telDigits;
        }
        } else {
        $icon = 'link';
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
        $href = $value;
        }
        }

        return [
        'label' => $label !== '' ? $label : 'Informasi Kontak',
        'value' => $value,
        'sub' => $sub,
        'icon' => $icon,
        'href' => $href,
        ];
        };

        $contactFieldLabels = [
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'website' => 'Website',
        'phone' => 'Telepon Kantor',
        'instagram' => 'Instagram',
        'address' => 'Lokasi Ruang / Gedung',
        'hours' => 'Jam Layanan',
        ];

        if (is_array($contactJson) && (($contactJson['type'] ?? '') === 'contact' || array_key_exists('whatsapp', $contactJson) || array_key_exists('email', $contactJson) || array_key_exists('others', $contactJson))) {
        $defaultOrder = array_keys($contactFieldLabels);
        $savedOrder = isset($contactJson['order']) && is_array($contactJson['order']) ? $contactJson['order'] : [];
        $orderedKeys = array_values(array_unique(array_merge($savedOrder, $defaultOrder)));

        foreach ($orderedKeys as $cKey) {
        if (!isset($contactFieldLabels[$cKey])) {
        continue;
        }
        $val = trim((string) ($contactJson[$cKey] ?? ''));
        if ($val !== '') {
        $contactItems[] = $buildContactEntry($contactFieldLabels[$cKey], $val, '', $cKey);
        }
        }

        if (!empty($contactJson['others']) && is_array($contactJson['others'])) {
        foreach ($contactJson['others'] as $other) {
        if (!is_array($other)) {
        continue;
        }
        $oLabel = trim((string) ($other['label'] ?? ''));
        $oValue = trim((string) ($other['value'] ?? ''));
        if ($oValue !== '') {
        $contactItems[] = $buildContactEntry(
        $oLabel !== '' ? $oLabel : 'Kontak Lainnya',
        $oValue,
        '',
        'other'
        );
        }
        }
        }
        } elseif (is_array($contactJson)) {
        $items = isset($contactJson['items']) && is_array($contactJson['items']) ? $contactJson['items'] : null;
        if ($items !== null) {
        foreach ($items as $item) {
        if (!is_array($item)) {
        continue;
        }
        $label = trim((string) ($item['label'] ?? $item['name'] ?? $item['title'] ?? $item['platform'] ?? $item['type'] ?? ''));
        $value = trim((string) ($item['value'] ?? $item['contact'] ?? $item['number'] ?? $item['phone'] ?? $item['email'] ?? $item['url'] ?? $item['description'] ?? ''));
        $sub = trim((string) ($item['role'] ?? $item['position'] ?? $item['note'] ?? $item['description'] ?? ''));
        if ($sub === $value) {
        $sub = '';
        }
        $type = trim((string) ($item['type'] ?? $item['platform'] ?? ''));

        if ($value !== '' || $label !== '') {
        $contactItems[] = $buildContactEntry($label, $value !== '' ? $value : $label, $sub, $type);
        }
        }
        } else {
        foreach ($contactJson as $k => $v) {
        if (in_array((string) $k, ['type', 'order'], true)) {
        continue;
        }
        if (is_scalar($v) && trim((string) $v) !== '') {
        $niceLabel = $contactFieldLabels[$k] ?? ucwords(str_replace(['_', '-'], ' ', (string) $k));
        $contactItems[] = $buildContactEntry($niceLabel, trim((string) $v), '', (string) $k);
        }
        }
        }
        } elseif ($contactRaw !== '') {
        $lines = preg_split('/\r\n|\r|\n/', $contactRaw, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($lines as $line) {
        $clean = trim(preg_replace('/^[\-\*\•\d\.]+\s*/', '', $line));
        if ($clean === '') {
        continue;
        }
        if (str_contains($clean, ':') && !str_starts_with($clean, 'http')) {
        [$lbl, $val] = explode(':', $clean, 2);
        if (trim($val) !== '') {
        $contactItems[] = $buildContactEntry(trim($lbl), trim($val));
        continue;
        }
        }
        $contactItems[] = $buildContactEntry('Informasi Kontak', $clean);
        }
        }

        // Konten tambahan selain 4 key utama jika admin menambahkan key baru di site_contents
        $extraContents = $allContents->filter(function ($row) {
        return !in_array((string) $row->key, ['alur', 'sop', 'faq', 'contact'], true)
        && trim((string) $row->body) !== '';
        });

        // Kunci judul tab browser tetap SIPADU
        $title = 'SIPADU';
        @endphp

        <style>
            /* PALET & GLASSMORPHISM RESMI SIPADU */
            .guides-shell {
                --gd-ink: #172b20;
                --gd-text: #324a3c;
                --gd-muted: #556b5f;
                --gd-subtle: #68736c;
                --gd-line: rgba(22, 54, 38, .09);
                --gd-green: #1f7a49;
                --gd-green-mid: #2f7d58;
                --gd-green-dark: #276b4c;
                --gd-green-soft: rgba(47, 125, 88, .12);
                --gd-green-tint: #eaf4ef;
                --gd-green-border: rgba(47, 125, 88, .26);
                --gd-green-border-hover: rgba(47, 125, 88, .48);
                --gd-glass: rgba(255, 255, 255, .56);
                --gd-card-glass: rgba(255, 255, 255, .88);
                --gd-shadow: 0 4px 16px rgba(15, 23, 42, .045);

                width: 100%;
                max-width: 100%;
                min-width: 0;
                padding: 0 0 36px;
                margin: 0;
                box-sizing: border-box;
                color: var(--gd-ink);
                font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif !important;
            }

            .guides-shell,
            .guides-shell *,
            .guides-shell *::before,
            .guides-shell *::after {
                box-sizing: border-box;
                font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif !important;
            }

            /* HEADER HALAMAN */
            .guides-hero {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 18px;
                margin-bottom: 22px;
                flex-wrap: wrap;
                min-width: 0;
            }

            .guides-hero-copy {
                min-width: 0;
                flex: 1 1 260px;
            }

            .guides-hero-copy h1 {
                margin: 0;
                font-size: clamp(21px, 2.4vw, 25px);
                font-weight: 800;
                letter-spacing: -.03em;
                color: var(--gd-ink);
                line-height: 1.25;
                overflow-wrap: anywhere;
            }

            .guides-hero-copy p {
                margin: 5px 0 0;
                font-size: 13px;
                color: var(--gd-muted);
                line-height: 1.5;
                overflow-wrap: anywhere;
            }

            .btn-guides-cta {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                height: 42px;
                padding: 0 18px;
                border-radius: 10px;
                background: var(--gd-green-mid);
                border: 1px solid var(--gd-green-dark);
                color: #ffffff;
                text-decoration: none;
                font-size: 12.5px;
                font-weight: 700;
                box-shadow: 0 4px 12px rgba(47, 125, 88, .22);
                transition: background-color .18s ease, transform .18s ease, box-shadow .18s ease;
                white-space: nowrap;
                flex-shrink: 0;
            }

            .btn-guides-cta:hover {
                background: var(--gd-green-dark);
                color: #ffffff;
                transform: translateY(-1px);
                box-shadow: 0 6px 16px rgba(47, 125, 88, .28);
            }

            .btn-guides-cta svg {
                width: 16px;
                height: 16px;
                flex-shrink: 0;
            }

            /* STACK KONTAINER UTAMA */
            .guides-stack {
                display: flex;
                flex-direction: column;
                gap: 20px;
                min-width: 0;
            }

            /* KONTAINER GLASS UTAMA */
            .guides-surface {
                width: 100%;
                min-width: 0;
                background: var(--gd-glass);
                backdrop-filter: blur(18px) saturate(150%);
                -webkit-backdrop-filter: blur(18px) saturate(150%);
                border: none;
                border-radius: 20px;
                padding: 24px;
                box-shadow: var(--gd-shadow);
            }

            .guides-section-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 14px;
                margin-bottom: 20px;
                padding-bottom: 16px;
                border-bottom: 1px solid var(--gd-line);
                flex-wrap: wrap;
                min-width: 0;
                transition: margin-bottom .28s cubic-bezier(0.22, 1, 0.36, 1), padding-bottom .28s cubic-bezier(0.22, 1, 0.36, 1), border-color .28s ease;
            }

            .guides-title-group {
                display: flex;
                align-items: center;
                gap: 13px;
                min-width: 0;
                flex: 1 1 220px;
            }

            .guides-title-group>div {
                min-width: 0;
            }

            .guides-title-icon {
                width: 42px;
                height: 42px;
                border-radius: 12px;
                background: var(--gd-green-soft);
                border: 1px solid rgba(47, 125, 88, .18);
                color: var(--gd-green);
                display: grid;
                place-items: center;
                flex-shrink: 0;
            }

            .guides-title-icon svg {
                width: 19px;
                height: 19px;
            }

            .guides-title-group h2 {
                margin: 0 0 2px;
                font-size: 17px;
                font-weight: 800;
                letter-spacing: -.02em;
                color: var(--gd-ink);
                line-height: 1.3;
                overflow-wrap: anywhere;
            }

            .guides-title-group p {
                margin: 0;
                font-size: 12px;
                color: var(--gd-subtle);
                line-height: 1.45;
                overflow-wrap: anywhere;
            }

            .guides-head-actions {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                flex-shrink: 0;
            }

            .guides-count-pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 5px 12px;
                border-radius: 999px;
                background: rgba(255, 255, 255, .9);
                border: 1px solid var(--gd-green-border);
                color: var(--gd-green);
                font-size: 11px;
                font-weight: 800;
                letter-spacing: .03em;
                white-space: nowrap;
            }

            /* TOMBOL DROPDOWN KONTEN (HANYA TAMPIL DI HP) */
            .mobile-guides-toggle {
                display: none;
                align-items: center;
                justify-content: center;
                width: 30px;
                height: 30px;
                padding: 0;
                border-radius: 9px;
                border: 1px solid var(--gd-green-border);
                background: rgba(255, 255, 255, .9);
                color: var(--gd-ink);
                cursor: pointer;
                flex-shrink: 0;
                transition: background .2s ease, border-color .2s ease, color .2s ease;
            }

            .mobile-guides-toggle:hover {
                background: #e6f2ea;
                border-color: var(--gd-green-border-hover);
                color: var(--gd-green);
            }

            .mobile-guides-toggle svg {
                width: 16px;
                height: 16px;
                transition: transform .32s cubic-bezier(0.22, 1, 0.36, 1);
            }

            .guides-surface.is-mobile-open .mobile-guides-toggle {
                background: #e6f2ea;
                border-color: var(--gd-green-border-hover);
                color: var(--gd-green);
            }

            .guides-surface.is-mobile-open .mobile-guides-toggle svg {
                transform: rotate(180deg);
            }

            .guides-collapsible {
                min-width: 0;
            }

            .guides-collapsible-inner {
                min-width: 0;
            }

            /* 1. ALUR PENGAJUAN */
            .flow-carousel-controls {
                display: flex;
                align-items: center;
                gap: 7px;
            }

            .flow-arrow {
                width: 34px;
                height: 34px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border: 1px solid var(--gd-green-border);
                border-radius: 50%;
                background: rgba(255, 255, 255, .88);
                color: #237c4d;
                cursor: pointer;
                transition: background-color .18s ease, transform .18s ease;
            }

            .flow-arrow:hover {
                background: #e5f3e9;
            }

            .flow-arrow svg {
                width: 17px;
                height: 17px;
            }

            .flow-carousel-wrap {
                position: relative;
                min-width: 0;
            }

            .flow-grid-static {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 16px;
                align-items: stretch;
            }

            .flow-carousel-track {
                display: flex;
                gap: 16px;
                overflow-x: auto;
                scroll-behavior: smooth;
                scrollbar-width: thin;
                scrollbar-color: rgba(22, 54, 38, .18) transparent;
                padding: 4px 2px 12px;
                align-items: stretch;
            }

            .flow-carousel-track::-webkit-scrollbar {
                height: 5px;
            }

            .flow-carousel-track::-webkit-scrollbar-thumb {
                background: rgba(22, 54, 38, .18);
                border-radius: 999px;
            }

            .flow-carousel-track>.flow-card {
                flex: 0 0 calc((100% - 48px) / 4);
                min-width: 220px;
            }

            .flow-card {
                background: var(--gd-card-glass);
                border: 1px solid var(--gd-green-border);
                border-radius: 16px;
                padding: 20px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                min-width: 0;
                box-shadow: 0 3px 12px rgba(15, 23, 42, .03);
                transition: transform .18s ease, border-color .18s ease, background .18s ease;
            }

            .flow-card:hover {
                background: #ffffff;
                border-color: var(--gd-green-border-hover);
                transform: translateY(-2px);
            }

            .flow-card-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 12px;
            }

            .flow-code-badge {
                display: inline-block;
                padding: 4px 10px;
                border-radius: 999px;
                background: var(--gd-green-mid);
                color: #ffffff;
                font-size: 10.5px;
                font-weight: 800;
                letter-spacing: .05em;
                font-variant-numeric: tabular-nums;
            }

            .flow-card-title {
                margin: 0 0 8px;
                font-size: 14.5px;
                font-weight: 800;
                color: var(--gd-ink);
                line-height: 1.35;
                overflow-wrap: anywhere;
            }

            .flow-card-desc {
                margin: 0;
                padding-top: 9px;
                border-top: 1px solid var(--gd-line);
                font-size: 12.4px;
                line-height: 1.6;
                color: var(--gd-text);
                white-space: pre-line;
                overflow-wrap: anywhere;
            }

            .flow-actor-tag {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                width: fit-content;
                max-width: 100%;
                margin-top: 14px;
                padding: 4px 10px;
                border-radius: 8px;
                background: var(--gd-green-tint);
                border: 1px solid rgba(47, 125, 88, .22);
                color: var(--gd-green);
                font-size: 11px;
                font-weight: 700;
                overflow-wrap: anywhere;
            }

            /* 2. BARIS SOP & INFORMASI KONTAK DAN LAYANAN */
            .sop-contact-row {
                display: grid;
                grid-template-columns: minmax(0, 1.55fr) minmax(280px, 1fr);
                gap: 16px;
                align-items: stretch;
                min-width: 0;
            }

            .sop-contact-row>.guides-surface {
                display: flex;
                flex-direction: column;
            }

            .sop-list-card {
                background: var(--gd-card-glass);
                border: 1px solid var(--gd-green-border);
                border-radius: 16px;
                padding: 20px 22px;
                flex: 1;
                min-width: 0;
            }

            .sop-item {
                display: grid;
                grid-template-columns: 32px minmax(0, 1fr);
                gap: 12px;
                align-items: flex-start;
                padding: 14px 0;
                border-bottom: 1px solid var(--gd-line);
            }

            .sop-item:first-child {
                padding-top: 2px;
            }

            .sop-item:last-child {
                padding-bottom: 2px;
                border-bottom: none;
            }

            .sop-num {
                width: 30px;
                height: 30px;
                border-radius: 9px;
                background: var(--gd-green-soft);
                color: var(--gd-green);
                display: grid;
                place-items: center;
                font-size: 12px;
                font-weight: 800;
                font-variant-numeric: tabular-nums;
                margin-top: 1px;
            }

            .sop-item-head {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
                margin-bottom: 4px;
                min-width: 0;
            }

            .sop-item-head strong {
                font-size: 14px;
                font-weight: 800;
                color: var(--gd-ink);
                overflow-wrap: anywhere;
            }

            .sop-chip {
                padding: 2px 8px;
                border-radius: 999px;
                font-size: 10px;
                font-weight: 800;
                letter-spacing: .03em;
                text-transform: uppercase;
                background: var(--gd-green-tint);
                color: var(--gd-green);
                border: 1px solid rgba(47, 125, 88, .22);
            }

            .sop-item p {
                margin: 0;
                font-size: 12.5px;
                line-height: 1.62;
                color: var(--gd-text);
                white-space: pre-line;
                overflow-wrap: anywhere;
            }

            /* KONTAINER INFORMASI KONTAK DAN LAYANAN */
            .cp-list {
                display: flex;
                flex-direction: column;
                gap: 10px;
                flex: 1;
                min-width: 0;
            }

            .cp-item {
                display: flex;
                align-items: flex-start;
                gap: 12px;
                padding: 13px 14px;
                border-radius: 13px;
                background: var(--gd-card-glass);
                border: 1px solid var(--gd-green-border);
                text-decoration: none;
                color: inherit;
                min-width: 0;
                transition: background-color .18s ease, border-color .18s ease, transform .18s ease;
            }

            a.cp-item:hover {
                background: #ffffff;
                border-color: var(--gd-green-border-hover);
                transform: translateY(-1px);
            }

            .cp-item-icon {
                width: 34px;
                height: 34px;
                border-radius: 9px;
                background: var(--gd-green-tint);
                color: var(--gd-green);
                display: grid;
                place-items: center;
                flex-shrink: 0;
                margin-top: 1px;
            }

            .cp-item-icon svg {
                width: 16px;
                height: 16px;
            }

            .cp-item-body {
                min-width: 0;
                flex: 1;
            }

            .cp-item-label {
                display: block;
                font-size: 10.5px;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: .04em;
                color: var(--gd-green);
                margin-bottom: 2px;
                overflow-wrap: anywhere;
            }

            .cp-item-value {
                display: block;
                font-size: 12.8px;
                font-weight: 700;
                color: var(--gd-ink);
                overflow-wrap: anywhere;
                word-break: break-word;
            }

            .cp-item-sub {
                display: block;
                margin-top: 2px;
                font-size: 11.5px;
                color: var(--gd-muted);
                overflow-wrap: anywhere;
            }

            /* 3. SECTION FAQ MANDIRI */
            .faq-body-wrap {
                display: flex;
                flex-direction: column;
                gap: 14px;
                min-width: 0;
            }

            .faq-search-box {
                position: relative;
                width: 100%;
            }

            .faq-search-box input {
                width: 100%;
                max-width: 100%;
                height: 42px;
                padding: 0 14px 0 38px;
                border-radius: 11px;
                border: 1px solid var(--gd-green-border);
                background: rgba(255, 255, 255, .94);
                font-family: inherit;
                font-size: 12.5px;
                color: var(--gd-ink);
                outline: none;
                transition: border-color .18s ease, box-shadow .18s ease;
            }

            .faq-search-box input:focus {
                border-color: var(--gd-green-mid);
                box-shadow: 0 0 0 3px rgba(47, 125, 88, .14);
            }

            .faq-search-box svg {
                position: absolute;
                left: 12px;
                top: 50%;
                transform: translateY(-50%);
                width: 15px;
                height: 15px;
                color: var(--gd-subtle);
                pointer-events: none;
            }

            .faq-stack {
                display: flex;
                flex-direction: column;
                gap: 10px;
                min-width: 0;
            }

            .faq-card {
                width: 100%;
                max-width: 100%;
                min-width: 0;
                text-align: left;
                padding: 16px 18px;
                border-radius: 14px;
                background: var(--gd-card-glass);
                border: 1px solid var(--gd-green-border);
                box-shadow: 0 3px 10px rgba(15, 23, 42, .025);
                cursor: pointer;
                font-family: inherit;
                transition: background-color .18s ease, border-color .18s ease, box-shadow .18s ease;
            }

            .faq-card:hover:not(.is-open) {
                background: #ffffff;
                border-color: var(--gd-green-border-hover);
            }

            .faq-card.is-open {
                background: #ffffff;
                border-color: var(--gd-green-mid);
                box-shadow: 0 8px 20px rgba(15, 23, 42, .055);
            }

            .faq-card-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 14px;
                min-width: 0;
            }

            .faq-question {
                font-size: 14px;
                font-weight: 750;
                color: var(--gd-ink);
                line-height: 1.45;
                overflow-wrap: anywhere;
                min-width: 0;
                flex: 1;
            }

            .faq-chevron {
                width: 24px;
                height: 24px;
                flex-shrink: 0;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: var(--gd-green-mid);
                transition: transform .22s ease;
            }

            .faq-chevron svg {
                width: 17px;
                height: 17px;
            }

            .faq-card.is-open .faq-chevron {
                transform: rotate(180deg);
            }

            .faq-answer-wrap {
                display: grid;
                grid-template-rows: 0fr;
                opacity: 0;
                margin-top: 0;
                transition: grid-template-rows .26s cubic-bezier(.22, 1, .36, 1), opacity .2s ease, margin-top .22s ease;
            }

            .faq-card.is-open .faq-answer-wrap {
                grid-template-rows: 1fr;
                opacity: 1;
                margin-top: 10px;
            }

            .faq-answer-inner {
                overflow: hidden;
                min-height: 0;
            }

            .faq-answer {
                margin: 0;
                padding-top: 10px;
                border-top: 1px solid var(--gd-line);
                font-size: 12.6px;
                line-height: 1.65;
                color: var(--gd-text);
                white-space: pre-line;
                overflow-wrap: anywhere;
            }

            .guides-empty-box {
                padding: 22px;
                border-radius: 14px;
                background: var(--gd-card-glass);
                border: 1px dashed var(--gd-green-border);
                text-align: center;
                font-size: 12.5px;
                color: var(--gd-muted);
                overflow-wrap: anywhere;
            }

            .faq-no-result {
                display: none;
                padding: 22px;
                border-radius: 14px;
                background: var(--gd-card-glass);
                border: 1px dashed var(--gd-green-border);
                text-align: center;
                font-size: 12.5px;
                color: var(--gd-muted);
            }

            /* RESPONSIVE */
            @media (max-width: 1100px) {
                .flow-grid-static {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }

                .flow-carousel-track>.flow-card {
                    flex-basis: calc((100% - 16px) / 2);
                }
            }

            @media (max-width: 900px) {
                .sop-contact-row {
                    grid-template-columns: 1fr;
                }
            }

            @media (max-width: 640px) {
                .guides-shell {
                    padding: 0 0 28px;
                }

                .guides-hero {
                    align-items: stretch;
                    gap: 12px;
                    margin-bottom: 16px;
                }

                .guides-stack {
                    gap: 14px;
                }

                .guides-surface {
                    padding: 16px;
                    border-radius: 16px;
                }

                .guides-section-head {
                    align-items: center;
                    gap: 10px;
                    margin-bottom: 0;
                    padding-bottom: 0;
                    border-bottom-color: transparent;
                }

                .guides-surface.is-mobile-open .guides-section-head {
                    margin-bottom: 16px;
                    padding-bottom: 14px;
                    border-bottom-color: var(--gd-line);
                }

                .guides-head-actions {
                    gap: 6px;
                }

                .guides-count-pill {
                    padding: 4px 10px;
                    font-size: 10.5px;
                }

                .mobile-guides-toggle {
                    display: inline-flex;
                }

                /* Animasi dropdown mulus seperti konten admin saat layar mengecil */
                .guides-collapsible {
                    display: grid;
                    grid-template-rows: 0fr;
                    opacity: 0;
                    visibility: hidden;
                    transition:
                        grid-template-rows 0.34s cubic-bezier(0.22, 1, 0.36, 1),
                        opacity 0.24s ease,
                        visibility 0s linear 0.34s;
                }

                .guides-collapsible-inner {
                    overflow: hidden;
                    min-height: 0;
                }

                .guides-surface.is-mobile-open .guides-collapsible {
                    grid-template-rows: 1fr;
                    opacity: 1;
                    visibility: visible;
                    transition:
                        grid-template-rows 0.34s cubic-bezier(0.22, 1, 0.36, 1),
                        opacity 0.26s ease 0.05s,
                        visibility 0s linear 0s;
                }

                .guides-hero-copy h1 {
                    font-size: 21px;
                }

                .btn-guides-cta {
                    width: 100%;
                }

                .flow-grid-static {
                    grid-template-columns: 1fr;
                }

                .flow-carousel-track>.flow-card {
                    flex-basis: 85%;
                    min-width: 220px;
                }

                .flow-card,
                .sop-list-card {
                    padding: 16px;
                }

                .faq-card {
                    padding: 14px 15px;
                }
            }

            @media (prefers-reduced-motion: reduce) {

                .guides-surface,
                .guides-section-head,
                .guides-collapsible,
                .mobile-guides-toggle,
                .mobile-guides-toggle svg,
                .btn-guides-cta,
                .flow-card,
                .cp-item,
                .faq-card,
                .faq-chevron,
                .faq-answer-wrap {
                    transition: none !important;
                    animation: none !important;
                }
            }
        </style>

        <div class="guides-shell">

            {{-- HEADER --}}
            <div class="guides-hero">
                <div class="guides-hero-copy">
                    <h1>SOP &amp; FAQ Peminjaman</h1>
                    <p>Alur pengajuan, ketentuan penggunaan ruangan, dan informasi bantuan peminjaman auditorium UPNVJ.</p>
                </div>

                <a href="{{ $createRoute }}" class="btn-guides-cta">
                    <i data-lucide="plus"></i>
                    <span>Ajukan Peminjaman</span>
                </a>
            </div>

            <div class="guides-stack">

                {{-- 1. ALUR PENGAJUAN PEMINJAMAN --}}
                <section class="guides-surface" id="guidesSectionAlur">
                    <div class="guides-section-head">
                        <div class="guides-title-group">
                            <div class="guides-title-icon">
                                <i data-lucide="route"></i>
                            </div>
                            <div>
                                <h2>{{ data_get($alurRow, 'title') ?: 'Alur Pengajuan Peminjaman' }}</h2>
                                <p>{{ $hasFlowCarousel ? 'Geser untuk melihat tahapan proses perizinan dan verifikasi peminjaman ruang auditorium' : 'Tahapan proses perizinan dan verifikasi peminjaman ruang auditorium' }}</p>
                            </div>
                        </div>

                        <div class="guides-head-actions">
                            @if(count($flowSteps) > 0)
                            <span class="guides-count-pill">{{ count($flowSteps) }} Tahapan</span>
                            @endif

                            @if($hasFlowCarousel)
                            <div class="flow-carousel-controls">
                                <button type="button" class="flow-arrow" aria-label="Tahap sebelumnya" onclick="scrollFlowSteps(-1)">
                                    <i data-lucide="chevron-left"></i>
                                </button>
                                <button type="button" class="flow-arrow" aria-label="Tahap berikutnya" onclick="scrollFlowSteps(1)">
                                    <i data-lucide="chevron-right"></i>
                                </button>
                            </div>
                            @endif

                            <button
                                type="button"
                                class="mobile-guides-toggle"
                                aria-expanded="false"
                                aria-controls="guidesBodyAlur"
                                aria-label="Buka atau tutup {{ data_get($alurRow, 'title') ?: 'Alur Pengajuan Peminjaman' }}"
                                onclick="toggleMobileGuidesSection(this)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="guides-collapsible" id="guidesBodyAlur">
                        <div class="guides-collapsible-inner">
                            @if(count($flowSteps) > 0)
                            <div class="flow-carousel-wrap">
                                <div class="{{ $hasFlowCarousel ? 'flow-carousel-track' : 'flow-grid-static' }}" id="flowCarouselTrack">
                                    @foreach($flowSteps as $step)
                                    <article class="flow-card">
                                        <div>
                                            <div class="flow-card-top">
                                                <span class="flow-code-badge">{{ $step['code'] }}</span>
                                            </div>
                                            <h3 class="flow-card-title">{{ $step['title'] }}</h3>
                                            @if($step['desc'] !== '')
                                            <p class="flow-card-desc">{{ $step['desc'] }}</p>
                                            @endif
                                        </div>

                                        @if($step['actor'] !== '')
                                        <span class="flow-actor-tag">{{ $step['actor'] }}</span>
                                        @endif
                                    </article>
                                    @endforeach
                                </div>
                            </div>
                            @else
                            <div class="guides-empty-box">
                                Data alur pengajuan belum diisi oleh Admin pada halaman Konten Informasi.
                            </div>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- 2. BARIS SOP & INFORMASI KONTAK DAN LAYANAN --}}
                <div class="sop-contact-row">

                    {{-- KONTAINER SOP --}}
                    <section class="guides-surface" id="guidesSectionSop">
                        <div class="guides-section-head">
                            <div class="guides-title-group">
                                <div class="guides-title-icon">
                                    <i data-lucide="scale"></i>
                                </div>
                                <div>
                                    <h2>{{ data_get($sopRow, 'title') ?: 'SOP Peminjaman Auditorium' }}</h2>
                                    <p>Ketentuan dan tata tertib peminjaman ruang auditorium UPN Veteran Jakarta</p>
                                </div>
                            </div>

                            <div class="guides-head-actions">
                                @if(count($sopRules) > 0)
                                <span class="guides-count-pill">{{ count($sopRules) }} Ketentuan</span>
                                @endif

                                <button
                                    type="button"
                                    class="mobile-guides-toggle"
                                    aria-expanded="false"
                                    aria-controls="guidesBodySop"
                                    aria-label="Buka atau tutup {{ data_get($sopRow, 'title') ?: 'SOP Peminjaman Auditorium' }}"
                                    onclick="toggleMobileGuidesSection(this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="guides-collapsible" id="guidesBodySop">
                            <div class="guides-collapsible-inner">
                                <div class="sop-list-card">
                                    @if(count($sopRules) > 0)
                                    @foreach($sopRules as $index => $rule)
                                    <div class="sop-item">
                                        <span class="sop-num">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <div>
                                            <div class="sop-item-head">
                                                <strong>{{ $rule['title'] }}</strong>
                                                @if($rule['badge'] !== '')
                                                <span class="sop-chip">{{ $rule['badge'] }}</span>
                                                @endif
                                            </div>
                                            @if($rule['desc'] !== '')
                                            <p>{{ $rule['desc'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    @endforeach
                                    @else
                                    <div class="guides-empty-box">
                                        Data SOP peminjaman belum diisi oleh Admin pada halaman Konten Informasi.
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- KONTAINER INFORMASI KONTAK DAN LAYANAN --}}
                    <section class="guides-surface" id="guidesSectionContact">
                        <div class="guides-section-head">
                            <div class="guides-title-group">
                                <div class="guides-title-icon">
                                    <i data-lucide="headset"></i>
                                </div>
                                <div>
                                    <h2>{{ data_get($contactRow, 'title') ?: 'Informasi Kontak dan Layanan' }}</h2>
                                    <p>Hubungi kami melalui kontak dan layanan berikut</p>
                                </div>
                            </div>

                            <div class="guides-head-actions">
                                @if(count($contactItems) > 0)
                                <span class="guides-count-pill">{{ count($contactItems) }} Kontak dan Layanan Informasi</span>
                                @endif

                                <button
                                    type="button"
                                    class="mobile-guides-toggle"
                                    aria-expanded="false"
                                    aria-controls="guidesBodyContact"
                                    aria-label="Buka atau tutup {{ data_get($contactRow, 'title') ?: 'Informasi Kontak dan Layanan' }}"
                                    onclick="toggleMobileGuidesSection(this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="guides-collapsible" id="guidesBodyContact">
                            <div class="guides-collapsible-inner">
                                @if(count($contactItems) > 0)
                                <div class="cp-list">
                                    @foreach($contactItems as $cp)
                                    @if($cp['href'])
                                    <a href="{{ $cp['href'] }}" target="_blank" rel="noopener noreferrer" class="cp-item">
                                        <span class="cp-item-icon"><i data-lucide="{{ $cp['icon'] }}"></i></span>
                                        <span class="cp-item-body">
                                            <span class="cp-item-label">{{ $cp['label'] }}</span>
                                            <span class="cp-item-value">{{ $cp['value'] }}</span>
                                            @if($cp['sub'] !== '')
                                            <span class="cp-item-sub">{{ $cp['sub'] }}</span>
                                            @endif
                                        </span>
                                    </a>
                                    @else
                                    <div class="cp-item">
                                        <span class="cp-item-icon"><i data-lucide="{{ $cp['icon'] }}"></i></span>
                                        <div class="cp-item-body">
                                            <span class="cp-item-label">{{ $cp['label'] }}</span>
                                            <span class="cp-item-value">{{ $cp['value'] }}</span>
                                            @if($cp['sub'] !== '')
                                            <span class="cp-item-sub">{{ $cp['sub'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    @endif
                                    @endforeach
                                </div>
                                @else
                                <div class="guides-empty-box">
                                    Kontak layanan dan informasi belum diisi oleh Admin pada halaman Konten Informasi.
                                </div>
                                @endif
                            </div>
                        </div>
                    </section>

                </div>

                {{-- 3. FAQ MANDIRI (DARI KONTEN INFORMASI ADMIN) --}}
                <section class="guides-surface" id="guidesSectionFaq">
                    <div class="guides-section-head">
                        <div class="guides-title-group">
                            <div class="guides-title-icon">
                                <i data-lucide="help-circle"></i>
                            </div>
                            <div>
                                <h2>{{ data_get($faqRow, 'title') ?: 'Frequently Asked Questions (FAQ)' }}</h2>
                                <p>Pertanyaan yang sering diajukan seputar peminjaman ruang auditorium</p>
                            </div>
                        </div>

                        <div class="guides-head-actions">
                            @if(count($faqItems) > 0)
                            <span class="guides-count-pill">{{ count($faqItems) }} Pertanyaan</span>
                            @endif

                            <button
                                type="button"
                                class="mobile-guides-toggle"
                                aria-expanded="false"
                                aria-controls="guidesBodyFaq"
                                aria-label="Buka atau tutup {{ data_get($faqRow, 'title') ?: 'Frequently Asked Questions (FAQ)' }}"
                                onclick="toggleMobileGuidesSection(this)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="guides-collapsible" id="guidesBodyFaq">
                        <div class="guides-collapsible-inner">
                            <div class="faq-body-wrap">
                                @if(count($faqItems) > 0)
                                <div class="faq-search-box">
                                    <i data-lucide="search"></i>
                                    <input type="text" id="faqSearchInput" placeholder="Cari pertanyaan FAQ..." aria-label="Cari pertanyaan FAQ">
                                </div>

                                <div class="faq-stack" id="faqPillStack">
                                    @foreach($faqItems as $faq)
                                    <button type="button" class="faq-card" aria-expanded="false">
                                        <div class="faq-card-head">
                                            <span class="faq-question">{{ $faq['question'] }}</span>
                                            <span class="faq-chevron" aria-hidden="true"><i data-lucide="chevron-down"></i></span>
                                        </div>
                                        <div class="faq-answer-wrap">
                                            <div class="faq-answer-inner">
                                                <p class="faq-answer">{{ $faq['answer'] }}</p>
                                            </div>
                                        </div>
                                    </button>
                                    @endforeach
                                </div>

                                <div class="faq-no-result" id="faqEmptyMsg">
                                    Tidak ada pertanyaan yang cocok dengan kata kunci pencarian Anda.
                                </div>
                                @else
                                <div class="guides-empty-box">
                                    Daftar FAQ belum diisi oleh Admin pada halaman Konten Informasi.
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                {{-- KONTEN TAMBAHAN JIKA ADMIN MENAMBAHKAN SECTION BARU --}}
                @foreach($extraContents as $extra)
                <section class="guides-surface" id="guidesSectionExtra-{{ $extra->id ?? $loop->index }}">
                    <div class="guides-section-head">
                        <div class="guides-title-group">
                            <div class="guides-title-icon">
                                <i data-lucide="info"></i>
                            </div>
                            <div>
                                <h2>{{ $extra->title ?: ucfirst((string) $extra->key) }}</h2>
                                <p>Informasi tambahan pengelola SIPADU UPNVJ</p>
                            </div>
                        </div>

                        <div class="guides-head-actions">
                            <button
                                type="button"
                                class="mobile-guides-toggle"
                                aria-expanded="false"
                                aria-controls="guidesBodyExtra-{{ $extra->id ?? $loop->index }}"
                                aria-label="Buka atau tutup {{ $extra->title ?: ucfirst((string) $extra->key) }}"
                                onclick="toggleMobileGuidesSection(this)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="guides-collapsible" id="guidesBodyExtra-{{ $extra->id ?? $loop->index }}">
                        <div class="guides-collapsible-inner">
                            <div class="sop-list-card">
                                <p style="margin:0;font-size:13px;line-height:1.65;color:var(--gd-text);white-space:pre-line;overflow-wrap:anywhere;">{{ $extra->body }}</p>
                            </div>
                        </div>
                    </div>
                </section>
                @endforeach

            </div>
        </div>

        <script>
            function toggleMobileGuidesSection(btn) {
                const section = btn ? btn.closest('.guides-surface') : null;
                if (!section) return;
                const isOpen = section.classList.toggle('is-mobile-open');
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }

            function scrollFlowSteps(direction) {
                const track = document.getElementById('flowCarouselTrack');
                if (!track) return;
                const card = track.querySelector('.flow-card');
                const distance = card ? card.getBoundingClientRect().width + 16 : track.clientWidth * 0.8;
                track.scrollBy({
                    left: distance * direction,
                    behavior: 'smooth'
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                if (window.lucide) {
                    window.lucide.createIcons();
                }

                // 1. Single-open accordion FAQ
                const faqCards = document.querySelectorAll('#faqPillStack .faq-card');
                faqCards.forEach(function(card) {
                    card.addEventListener('click', function() {
                        const willOpen = !this.classList.contains('is-open');

                        faqCards.forEach(function(otherCard) {
                            otherCard.classList.remove('is-open');
                            otherCard.setAttribute('aria-expanded', 'false');
                        });

                        if (willOpen) {
                            this.classList.add('is-open');
                            this.setAttribute('aria-expanded', 'true');
                        }
                    });
                });

                // 2. Pencarian Live FAQ
                const searchInput = document.getElementById('faqSearchInput');
                const emptyMsg = document.getElementById('faqEmptyMsg');

                if (searchInput && faqCards.length > 0) {
                    searchInput.addEventListener('input', function() {
                        const keyword = this.value.toLowerCase().trim();
                        let visibleCount = 0;
                        let firstMatched = null;

                        faqCards.forEach(function(card) {
                            const text = card.textContent.toLowerCase();
                            const matched = keyword === '' || text.includes(keyword);
                            card.style.display = matched ? '' : 'none';

                            if (matched) {
                                visibleCount++;
                                if (!firstMatched) {
                                    firstMatched = card;
                                }
                            }

                            card.classList.remove('is-open');
                            card.setAttribute('aria-expanded', 'false');
                        });

                        if (keyword !== '' && firstMatched) {
                            firstMatched.classList.add('is-open');
                            firstMatched.setAttribute('aria-expanded', 'true');
                        }

                        if (emptyMsg) {
                            emptyMsg.style.display = visibleCount === 0 ? 'block' : 'none';
                        }
                    });
                }
            });
        </script>

        @endsection
@extends('layouts.app')

@section('content')
@php
$alur = $contents->get('alur');
$sop = $contents->get('sop');
$faq = $contents->get('faq');
$contact = $contents->get('contact');

$decodeStructured = static function ($model): array {
if (!$model || empty($model->body)) {
return ['decoded' => null, 'raw' => ''];
}

$raw = (string) $model->body;
$trimmed = trim($raw);
$decoded = null;

if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
$temp = json_decode($trimmed, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($temp)) {
$decoded = $temp;
}
}

return ['decoded' => $decoded, 'raw' => $raw];
};

$alurData = $decodeStructured($alur);
$sopData = $decodeStructured($sop);
$faqData = $decodeStructured($faq);
$contactData = $decodeStructured($contact);

// 1. Alur Pengajuan
$alurSteps = [];
if (is_array($alurData['decoded']) && !empty($alurData['decoded']['items']) && is_array($alurData['decoded']['items'])) {
foreach ($alurData['decoded']['items'] as $idx => $item) {
$alurSteps[] = [
'num' => $idx + 1,
'title' => $item['title'] ?? ('Langkah ' . ($idx + 1)),
'desc' => $item['description'] ?? '',
];
}
} elseif (!empty($alurData['raw']) && !$alurData['decoded']) {
foreach (preg_split('/\r?\n/', trim($alurData['raw'])) as $idx => $line) {
$clean = trim(preg_replace('/^\d+[\.\)]\s*/', '', $line));
if ($clean !== '') {
$alurSteps[] = [
'num' => $idx + 1,
'title' => 'Tahap ' . ($idx + 1),
'desc' => $clean,
];
}
}
}

if (empty($alurSteps)) {
$alurSteps = [
['num' => 1, 'title' => 'Peminjam Mengajukan', 'desc' => 'Peminjam mengisi dan mengirim formulir pengajuan peminjaman auditorium.'],
['num' => 2, 'title' => 'Verifikasi Admin', 'desc' => 'Admin memeriksa pengajuan dan memberikan keputusan persetujuan.'],
['num' => 3, 'title' => 'Auditorium Siap Digunakan', 'desc' => 'Auditorium dapat digunakan sesuai jadwal setelah pengajuan disetujui.'],
];
}

// 2. SOP
$sopItems = [];
if (is_array($sopData['decoded']) && !empty($sopData['decoded']['items']) && is_array($sopData['decoded']['items'])) {
foreach ($sopData['decoded']['items'] as $item) {
$sopItemTitle = trim((string) ($item['title'] ?? ''));
$desc = trim((string) ($item['description'] ?? ''));
if ($sopItemTitle !== '' || $desc !== '') {
$sopItems[] = ['title' => $sopItemTitle, 'desc' => $desc];
}
}
} elseif (!empty($sopData['raw']) && !$sopData['decoded']) {
foreach (preg_split('/\r?\n/', trim($sopData['raw'])) as $line) {
$clean = trim(preg_replace('/^(\d+[\.\)]|-|\*)\s*/', '', $line));
if ($clean !== '') {
$sopItems[] = ['title' => '', 'desc' => $clean];
}
}
}

if (empty($sopItems)) {
$sopItems = [
['title' => '', 'desc' => 'UKM, BEM, atau Himpunan mengajukan proposal dan surat peminjaman kepada Koordinator Bidang Kemahasiswaan.'],
['title' => '', 'desc' => 'Apabila terdapat jadwal bersamaan dengan kegiatan pihak rektorat, kegiatan rektorat diprioritaskan.'],
['title' => '', 'desc' => 'Jika pengajuan BEM dan Himpunan memiliki jadwal yang sama, tingkat urgensi dan kepentingan kegiatan menjadi pertimbangan.'],
['title' => '', 'desc' => 'Pengajuan kegiatan eksternal dan internal UPN dinilai berdasarkan tujuan kegiatan serta asal narasumber.'],
['title' => '', 'desc' => 'Lihat panduan lengkap melalui tautan SOP peminjaman ruangan.'],
];
}

// 3. FAQ
$faqItems = [];
if (is_array($faqData['decoded']) && !empty($faqData['decoded']['items']) && is_array($faqData['decoded']['items'])) {
foreach ($faqData['decoded']['items'] as $item) {
$q = trim((string) ($item['question'] ?? ''));
$a = trim((string) ($item['answer'] ?? ''));
if ($q !== '' || $a !== '') {
$faqItems[] = ['question' => $q, 'answer' => $a];
}
}
} elseif (!empty($faqData['raw']) && !$faqData['decoded']) {
$faqItems[] = ['question' => 'Informasi Umum', 'answer' => trim($faqData['raw'])];
}

if (empty($faqItems)) {
$faqItems = [
['question' => 'Siapa saja yang dapat mengajukan peminjaman auditorium?', 'answer' => 'UKM, BEM, dan Himpunan dapat mengajukan peminjaman auditorium sesuai prosedur yang berlaku.'],
['question' => 'Bagaimana cara mengajukan peminjaman auditorium?', 'answer' => 'Peminjam mengajukan proposal dan surat peminjaman kepada Admin Biro Umum & Keuangan sesuai prosedur peminjaman.'],
['question' => 'Bagaimana jika terdapat jadwal peminjaman yang bersamaan?', 'answer' => 'Pengajuan akan dipertimbangkan berdasarkan prioritas, tingkat urgensi, dan kepentingan kegiatan.'],
];
}

// 4. Kontak
$contactEntries = [];
$contactLabels = [
'whatsapp' => 'WhatsApp',
'email' => 'Email',
'website' => 'Website',
'phone' => 'Telepon Kantor',
'instagram' => 'Instagram',
'address' => 'Lokasi / Sekretariat',
'hours' => 'Jam Layanan',
];
$defaultContactOrder = array_keys($contactLabels);

if (is_array($contactData['decoded']) && (($contactData['decoded']['type'] ?? '') === 'contact')) {
$cBody = $contactData['decoded'];
$savedOrder = isset($cBody['order']) && is_array($cBody['order']) ? $cBody['order'] : [];
$orderedKeys = array_values(array_unique(array_merge($savedOrder, $defaultContactOrder)));

foreach ($orderedKeys as $cKey) {
$val = trim((string) ($cBody[$cKey] ?? ''));
if ($val === '') {
continue;
}

$href = null;
$isExternal = false;

switch ($cKey) {
case 'whatsapp':
$digits = preg_replace('/\D+/', '', $val);
if ($digits !== '') {
$digits = str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;
$href = 'https://wa.me/' . $digits;
$isExternal = true;
}
break;
case 'email':
$href = 'mailto:' . $val;
break;
case 'phone':
$telClean = preg_replace('/[^\d+]/', '', $val);
$href = $telClean !== '' ? 'tel:' . $telClean : null;
break;
case 'website':
$href = preg_match('/^https?:\/\//i', $val) ? $val : 'https://' . $val;
$isExternal = true;
break;
case 'instagram':
$handle = ltrim($val, '@');
if ($handle !== '') {
$href = preg_match('/^https?:\/\//i', $val) ? $val : 'https://instagram.com/' . $handle;
$isExternal = true;
}
break;
}

$contactEntries[] = [
'icon' => $cKey,
'label' => $contactLabels[$cKey] ?? ucfirst($cKey),
'value' => $val,
'href' => $href,
'external' => $isExternal,
];
}

if (!empty($cBody['others']) && is_array($cBody['others'])) {
foreach ($cBody['others'] as $other) {
$oVal = trim((string) ($other['value'] ?? ''));
$oLabel = trim((string) ($other['label'] ?? ''));
if ($oVal === '') {
continue;
}

$oHref = null;
$oExt = false;
if (preg_match('/^https?:\/\//i', $oVal)) {
$oHref = $oVal;
$oExt = true;
} elseif (filter_var($oVal, FILTER_VALIDATE_EMAIL)) {
$oHref = 'mailto:' . $oVal;
}

$contactEntries[] = [
'icon' => 'link',
'label' => $oLabel !== '' ? $oLabel : 'Kontak Lainnya',
'value' => $oVal,
'href' => $oHref,
'external' => $oExt,
];
}
}
} elseif (!empty($contactData['raw']) && !$contactData['decoded']) {
$contactEntries[] = [
'icon' => 'link',
'label' => 'Informasi Kontak',
'value' => trim($contactData['raw']),
'href' => null,
'external' => false,
];
}

// Helper ikon SVG tunggal agar tidak duplikat di CTA dan Footer
$contactIcons = [
'whatsapp' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
    <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.82 14.01c-.24.68-1.41 1.3-1.95 1.38-.5.07-1.14.1-1.84-.12-.43-.14-.98-.32-1.68-.62-2.96-1.28-4.89-4.26-5.04-4.46-.15-.2-1.2-1.6-1.2-3.05 0-1.45.76-2.16 1.03-2.46.27-.3.59-.37.79-.37.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.59.83 2.03.9 2.18.07.15.12.32.02.52-.1.2-.15.32-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.76 1.25 1.63 2.03 1.12 1 2.06 1.31 2.36 1.46.3.15.47.12.64-.07.17-.2.74-.86.94-1.16.2-.3.39-.25.66-.15.27.1 1.72.81 2.02.96.3.15.49.22.56.34.07.12.07.71-.17 1.39z" />
</svg>',
'email' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <rect width="20" height="16" x="2" y="4" rx="2" />
    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
</svg>',
'website' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <circle cx="12" cy="12" r="10" />
    <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
    <path d="M2 12h20" />
</svg>',
'phone' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
</svg>',
'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
    <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
</svg>',
'address' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
    <circle cx="12" cy="10" r="3" />
</svg>',
'hours' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <circle cx="12" cy="12" r="10" />
    <polyline points="12 6 12 12 16 14" />
</svg>',
'link' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
</svg>',
];
@endphp

<style>
    :root {
        --lp-ink: #163626;
        --lp-muted: #4c6456;
        --lp-green: #237c4d;
        --lp-green-dark: #1f6b43;
        --lp-mint: #eaf4ef;
        --lp-line: rgba(22, 54, 38, .10);
        --lp-glass: linear-gradient(145deg, rgba(255, 255, 255, .74) 0%, rgba(255, 255, 255, .52) 100%);
        --nav-offset: clamp(82px, 10vh, 102px);
    }

    *,
    *::before,
    *::after {
        box-sizing: border-box;
    }

    html {
        scroll-behavior: smooth;
        scroll-padding-top: var(--nav-offset);
        max-width: 100%;
        overflow-x: hidden;
        overflow-x: clip;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    html::-webkit-scrollbar,
    body::-webkit-scrollbar {
        width: 5px;
        height: 5px;
    }

    html::-webkit-scrollbar-thumb,
    body::-webkit-scrollbar-thumb {
        background: rgba(22, 54, 38, 0.18);
        border-radius: 999px;
    }

    html::-webkit-scrollbar-track,
    body::-webkit-scrollbar-track {
        background: transparent;
    }

    body {
        margin: 0;
        padding-top: var(--nav-offset);
        min-height: 100vh;
        max-width: 100%;
        overflow-x: hidden;
        overflow-x: clip;
        color: var(--lp-ink);
        font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
        background-color: #e8f1eb !important;
        background-image: linear-gradient(135deg, #f1f6f2 0%, #e8f1eb 52%, #dcebe1 100%) !important;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
    }

    .landing-shell {
        width: min(1480px, calc(100% - clamp(16px, 4vw, 72px)));
        margin: 6px auto 24px;
        border-radius: clamp(16px, 1.8vw, 24px);
        overflow: hidden;
        overflow: clip;
        background: linear-gradient(145deg, rgba(255, 255, 255, .82) 0%, rgba(255, 255, 255, .64) 100%);
        border: 1px solid rgba(255, 255, 255, .68);
        box-shadow: 0 18px 48px rgba(22, 54, 38, .08);
    }

    /* FLOATING GLASS TOPBAR */
    .lnav {
        position: fixed;
        top: 14px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 9999;
        isolation: isolate;
        width: min(1360px, calc(100% - clamp(20px, 6vw, 110px)));
        min-height: 62px;
        padding: 10px clamp(14px, 3vw, 36px);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: linear-gradient(145deg, rgba(255, 255, 255, .66) 0%, rgba(255, 255, 255, .42) 100%);
        border: 1px solid rgba(255, 255, 255, .48);
        border-radius: 16px;
        box-shadow: 0 8px 28px rgba(22, 54, 38, .06);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
    }

    .brand {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: var(--lp-green);
        font-weight: 800;
        flex-shrink: 0;
    }

    .brand img {
        width: clamp(26px, 2.4vw, 34px);
        height: clamp(26px, 2.4vw, 34px);
        object-fit: contain;
    }

    .brand span {
        font-size: clamp(15px, 1.3vw, 18px);
        color: var(--lp-green);
    }

    .lnav-links {
        display: flex;
        align-items: center;
        gap: clamp(16px, 2.4vw, 32px);
    }

    .lnav-links a {
        font-size: 12.5px;
        font-weight: 700;
        color: #324a3c;
        text-decoration: none;
        white-space: nowrap;
        transition: color .2s ease;
    }

    .lnav-links a:hover,
    .lnav-links a.active,
    .lnav-links a[aria-current="location"] {
        color: var(--lp-green) !important;
    }

    .lnav-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .lnav-toggle {
        display: none;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        padding: 0;
        border-radius: 10px;
        border: 1px solid rgba(22, 54, 38, .16);
        background: rgba(255, 255, 255, .85);
        color: var(--lp-ink);
        cursor: pointer;
        transition: background-color .2s ease, border-color .2s ease, transform .2s ease;
    }

    .lnav-toggle:hover {
        background: #fff;
        border-color: rgba(35, 124, 77, .4);
        color: var(--lp-green);
    }

    .lnav-toggle svg {
        width: 18px;
        height: 18px;
    }

    .lnav-drawer {
        display: none;
        position: fixed;
        top: 82px;
        left: 50%;
        transform: translate3d(-50%, -8px, 0) scale(.98);
        transform-origin: top center;
        z-index: 9998;
        width: calc(100% - 20px);
        max-height: calc(100dvh - 96px);
        overflow-y: auto;
        padding: 12px;
        border-radius: 16px;
        background: rgba(255, 255, 255, .96);
        border: 1px solid rgba(22, 54, 38, .12);
        box-shadow: 0 16px 36px rgba(22, 54, 38, .12);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        flex-direction: column;
        gap: 4px;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        will-change: transform, opacity;
        transition:
            transform .26s cubic-bezier(.22, 1, .36, 1),
            opacity .2s ease,
            visibility 0s linear .26s;
    }

    .lnav-drawer.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translate3d(-50%, 0, 0) scale(1);
        transition:
            transform .26s cubic-bezier(.22, 1, .36, 1),
            opacity .2s ease,
            visibility 0s linear 0s;
    }

    .lnav-drawer a {
        padding: 10px 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        color: #324a3c;
        text-decoration: none;
        transition: background-color .18s ease, color .18s ease;
    }

    .lnav-drawer a:hover,
    .lnav-drawer a.active {
        background: var(--lp-mint);
        color: var(--lp-green);
    }

    .lbtn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 11px;
        padding: 8px 16px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
        box-shadow: none !important;
        transition: transform .2s ease, background-color .2s ease, border-color .2s ease;
    }

    .lbtn:hover {
        transform: translateY(-2px);
    }

    .login {
        border: 1px solid rgba(22, 54, 38, .18);
        background: rgba(255, 255, 255, .86);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        color: var(--lp-ink);
    }

    .login:hover {
        background: #ffffff;
        border-color: rgba(35, 124, 77, .42);
        color: var(--lp-green);
    }

    .primary {
        background: var(--lp-green);
        color: #fff;
    }

    .primary:hover {
        background: var(--lp-green-dark);
        color: #fff;
    }

    /* HERO */
    .hero {
        position: relative;
        min-height: clamp(460px, calc(100svh - var(--nav-offset) - 24px), 740px);
        margin: 10px;
        padding: clamp(36px, 6vh, 72px) clamp(18px, 4vw, 48px);
        border-radius: 22px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        background: radial-gradient(circle at 50% 42%,
                rgba(255, 255, 255, .94) 0%,
                rgba(255, 255, 255, .78) 42%,
                rgba(232, 241, 235, .65) 100%);
    }

    .hero::before {
        content: "";
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(22, 54, 38, .16) .75px, transparent .75px);
        background-size: 7px 7px;
        opacity: .34;
        pointer-events: none;
    }

    .hero-copy {
        position: relative;
        z-index: 5;
        display: flex;
        flex-direction: column;
        align-items: center;
        width: min(760px, 100%);
        margin: 0 auto;
        text-align: center;
    }

    .eyebrow {
        display: inline-flex;
        align-items: center;
        padding: 6px 13px;
        border-radius: 999px;
        background: rgba(255, 255, 255, .86);
        border: 1px solid var(--lp-line);
        color: var(--lp-green);
        font-size: 10px;
        font-weight: 850;
        letter-spacing: .07em;
        text-transform: uppercase;
    }

    .hero h1 {
        width: 100%;
        margin: clamp(14px, 2.2vh, 24px) auto clamp(12px, 2vh, 20px);
        font-size: clamp(20px, 3.2vw, 52px);
        line-height: 1.18;
        letter-spacing: -0.03em;
        text-align: center;
    }

    .hero h1 .lead,
    .hero h1 .soft {
        display: block;
        width: 100%;
        text-align: center;
        white-space: nowrap;
    }

    .hero h1 .soft {
        color: #788e82;
        font-weight: 500;
        margin-top: 4px;
    }

    .hero p {
        max-width: min(560px, 100%);
        margin: 0 auto;
        color: var(--lp-muted);
        font-size: clamp(12.5px, 1.05vw, 14.5px);
        line-height: 1.7;
        text-align: center;
    }

    .hero-actions {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: clamp(20px, 3vh, 28px);
    }

    .hero-actions .lbtn {
        padding: 11px 20px;
    }

    /* FLOATING CARDS */
    .float-card {
        position: absolute;
        z-index: 4;
        background: var(--lp-glass);
        border: 1px solid rgba(255, 255, 255, .68);
        box-shadow: 0 8px 28px rgba(22, 54, 38, .08);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        border-radius: 16px;
        text-align: left;
        transition: transform .3s ease;
    }

    .note {
        left: clamp(16px, 2.6vw, 44px);
        top: clamp(24px, 8%, 68px);
        width: clamp(185px, 15.5vw, 230px);
        padding: clamp(14px, 1.4vw, 20px);
        transform: rotate(-4deg);
    }

    .note b {
        font-size: clamp(11.5px, 0.95vw, 13px);
    }

    .note p {
        font-size: clamp(10px, 0.82vw, 11px);
        line-height: 1.55;
        margin: 8px 0 0;
        color: var(--lp-muted);
        max-width: 100%;
        text-align: left;
    }

    .status-card {
        right: clamp(16px, 2.6vw, 44px);
        top: clamp(24px, 8%, 68px);
        width: clamp(185px, 15.5vw, 230px);
        padding: clamp(14px, 1.3vw, 18px);
        transform: rotate(4deg);
    }

    .status-card strong {
        display: block;
        font-size: clamp(11px, 0.9vw, 12px);
        margin-bottom: 8px;
    }

    .status-row {
        padding: 8px 10px;
        border-radius: 10px;
        background: rgba(255, 255, 255, .75);
        margin-top: 6px;
        font-size: 10px;
        color: var(--lp-muted);
    }

    .status-row b {
        display: block;
        color: var(--lp-ink);
        font-size: 10.5px;
    }

    .task-card {
        left: clamp(20px, 3.2vw, 56px);
        bottom: clamp(24px, 8%, 68px);
        width: clamp(205px, 17.5vw, 265px);
        padding: clamp(14px, 1.3vw, 18px);
        transform: rotate(2deg);
    }

    .task-card h4 {
        margin: 0 0 10px;
        font-size: clamp(11px, 0.9vw, 12px);
    }

    .task {
        padding: 8px 10px;
        border-radius: 10px;
        background: rgba(255, 255, 255, .82);
        margin: 6px 0;
        font-size: 10px;
    }

    .task i {
        display: block;
        height: 5px;
        border-radius: 99px;
        background: linear-gradient(90deg, var(--lp-green) 62%, #dfe8e3 62%);
        margin-top: 6px;
    }

    .task i.is-secondary {
        background: linear-gradient(90deg, var(--lp-green) 42%, #dfe8e3 42%);
    }

    .integration-card {
        right: clamp(20px, 3.2vw, 56px);
        bottom: clamp(24px, 8%, 68px);
        width: clamp(195px, 16.5vw, 245px);
        padding: clamp(14px, 1.4vw, 20px);
        transform: rotate(-3deg);
    }

    .integration-card b {
        font-size: 13px;
    }

    .bubbles {
        display: flex;
        gap: 8px;
        margin-top: 12px;
    }

    .bubble {
        width: clamp(34px, 2.8vw, 42px);
        height: clamp(34px, 2.8vw, 42px);
        border-radius: 11px;
        background: #fff;
        display: grid;
        place-items: center;
        font-weight: 850;
        color: var(--lp-green);
        box-shadow: 0 5px 15px rgba(0, 0, 0, .06);
    }

    /* SECTIONS */
    .section {
        padding: clamp(44px, 6vw, 84px) clamp(16px, 5vw, 70px);
        scroll-margin-top: var(--nav-offset);
    }

    .section#alur {
        padding-top: clamp(44px, 5.5vw, 72px);
        padding-bottom: clamp(44px, 5.5vw, 72px);
    }

    .section-title {
        text-align: center;
        max-width: 760px;
        margin: 0 auto clamp(24px, 3.5vw, 40px);
    }

    .section-title h2 {
        font-size: clamp(24px, 3.4vw, 48px);
        line-height: 1.15;
        letter-spacing: -.04em;
        margin: 12px 0;
        text-wrap: balance;
    }

    .section-title p {
        font-size: clamp(12px, 1.05vw, 13.5px);
        line-height: 1.75;
        color: var(--lp-muted);
        margin: 0;
    }

    /* ALUR PENGAJUAN */
    .alur-steps-track {
        display: flex;
        align-items: stretch;
        gap: 16px;
        width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        scroll-behavior: smooth;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 54, 38, 0.18) transparent;
        padding: 4px 2px 12px;
        cursor: grab;
    }

    .alur-steps-track::-webkit-scrollbar {
        width: 5px;
        height: 5px;
    }

    .alur-steps-track::-webkit-scrollbar-thumb {
        background: rgba(22, 54, 38, 0.18);
        border-radius: 999px;
    }

    .alur-steps-track::-webkit-scrollbar-track {
        background: transparent;
    }

    .alur-steps-track:active {
        cursor: grabbing;
    }

    .alur-step-node {
        display: flex;
        flex-direction: column;
        flex: 0 0 calc((100% - 48px) / 4);
        min-width: 0;
        margin: 0;
        padding: 20px;
        border-radius: 16px;
        background: var(--lp-glass);
        border: 1px solid rgba(255, 255, 255, .68);
        box-shadow: 0 8px 28px rgba(22, 54, 38, .06);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        text-align: left;
    }

    .alur-step-top {
        display: flex;
        align-items: center;
        margin-bottom: 14px;
    }

    .alur-step-node .num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--lp-mint);
        color: var(--lp-green);
        font-size: 15px;
        line-height: 1;
        font-weight: 850;
        flex-shrink: 0;
    }

    .alur-step-node h3 {
        margin: 0 0 8px;
        color: var(--lp-ink);
        font-size: 15px;
        font-weight: 800;
        letter-spacing: -.02em;
        line-height: 1.35;
    }

    .alur-step-node p {
        margin: 0;
        color: var(--lp-muted);
        font-size: 12px;
        line-height: 1.65;
    }

    /* DARK SECTION */
    .dark-section {
        padding: clamp(48px, 6vw, 78px) clamp(16px, 5vw, 70px);
        background: linear-gradient(135deg, #163626, #1f5c3d);
        color: #fff;
        scroll-margin-top: var(--nav-offset);
    }

    .dark-section .eyebrow {
        color: #a7e5c6;
        background: rgba(255, 255, 255, .08);
        border-color: rgba(255, 255, 255, .12);
    }

    .dark-section h2 {
        max-width: 680px;
        font-size: clamp(24px, 3.5vw, 46px);
        line-height: 1.15;
        letter-spacing: -.04em;
        margin: 14px 0 0;
        text-wrap: balance;
    }

    .steps {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-top: 28px;
    }

    .step {
        padding: 24px;
        border-radius: 16px;
        background: rgba(255, 255, 255, .08);
        border: 1px solid rgba(255, 255, 255, .12);
    }

    .step b {
        font-size: 36px;
        color: rgba(255, 255, 255, .42);
        line-height: 1;
        display: block;
    }

    .step h3 {
        margin: 12px 0 8px;
        font-size: 15.5px;
    }

    .step p {
        margin: 0;
        color: #c8ded3;
        font-size: 12px;
        line-height: 1.7;
    }

    /* SOP & FAQ */
    .panduan-content {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        align-items: start;
    }

    .panduan-card {
        padding: clamp(16px, 2vw, 26px);
        background: var(--lp-glass);
        border: 1px solid rgba(255, 255, 255, .68);
        border-radius: 18px;
        box-shadow: 0 8px 28px rgba(22, 54, 38, .06);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        min-width: 0;
    }

    /* Hindari recalculation backdrop-filter berlapis saat kartu FAQ berubah tinggi */
    .panduan-card.faq-card {
        background: linear-gradient(145deg, rgba(255, 255, 255, .88) 0%, rgba(255, 255, 255, .74) 100%);
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
        contain: layout style;
    }

    .panduan-heading {
        font-size: clamp(17px, 1.5vw, 20px);
        margin: 0 0 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(22, 54, 38, .09);
        color: var(--lp-ink);
    }

    .sop-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .sop-item {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .sop-symbol {
        width: 28px;
        height: 28px;
        min-width: 28px;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        line-height: 1;
        background: #dceee3;
        color: var(--lp-green);
        border: 1px solid #cce4d5;
        border-radius: 8px;
    }

    .sop-symbol svg {
        display: block;
        width: 13px;
        height: 13px;
    }

    .sop-detail {
        flex: 1;
        min-width: 0;
        padding: 10px 13px;
        background: rgba(255, 255, 255, .72);
        border: 1px solid rgba(22, 54, 38, .08);
        border-radius: 11px;
        transition: background-color .2s ease, border-color .2s ease;
    }

    .sop-detail:hover {
        background: rgba(255, 255, 255, .92);
        border-color: rgba(35, 124, 77, .22);
    }

    .sop-detail .sop-item-title {
        display: block;
        margin: 0 0 2px;
        color: var(--lp-ink);
        font-size: 12px;
        font-weight: 800;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .sop-detail p {
        margin: 0;
        color: var(--lp-muted);
        font-size: 11.5px;
        line-height: 1.55;
        overflow-wrap: anywhere;
    }

    /* FAQ ACCORDION (Smooth CSS Grid Track + GPU Transform/Opacity) */
    .faq-pill-stack {
        display: flex;
        flex-direction: column;
        gap: 11px;
        overflow-anchor: none;
    }

    .faq-pill-card {
        width: 100%;
        display: block;
        text-align: left;
        padding: 0;
        border-radius: 15px;
        background: rgba(255, 255, 255, .92);
        border: 1px solid rgba(22, 54, 38, .08);
        box-shadow: 0 3px 12px rgba(22, 54, 38, .03);
        contain: layout style;
        transition: background-color .2s ease, border-color .2s ease;
    }

    @media (hover: hover) {
        .faq-pill-card:hover:not(.is-pinned) {
            background: #ffffff;
            border-color: rgba(35, 124, 77, .22);
        }
    }

    .faq-pill-card.is-pinned {
        background: #ffffff;
        border-color: rgba(35, 124, 77, .34);
        box-shadow: 0 8px 20px rgba(22, 54, 38, .06);
    }

    .faq-pill-header {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 17px 20px;
        margin: 0;
        border: 0;
        background: none;
        text-align: left;
        font: inherit;
        color: inherit;
        cursor: pointer;
        border-radius: 15px;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    .faq-pill-header:focus-visible {
        outline: 2px solid var(--lp-green);
        outline-offset: 2px;
    }

    .faq-pill-question {
        font-size: 13px;
        font-weight: 750;
        color: var(--lp-ink);
        line-height: 1.45;
    }

    .faq-pill-symbol {
        width: 24px;
        height: 24px;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--lp-green);
        transform: translate3d(0, 0, 0) rotate(0deg);
        transition: transform .28s cubic-bezier(.22, 1, .36, 1);
    }

    .faq-pill-symbol svg {
        width: 17px;
        height: 17px;
    }

    .faq-pill-card.is-pinned .faq-pill-symbol {
        transform: translate3d(0, 0, 0) rotate(180deg);
    }

    /* Tinggi dianimasikan lewat Web Animations API (px, bukan grid track) agar mulus & tidak patah-patah */
    .faq-pill-reveal {
        height: 0;
        overflow: hidden;
        visibility: hidden;
        contain: layout style;
    }

    .faq-pill-reveal.is-open {
        height: auto;
        visibility: visible;
    }

    .faq-pill-reveal-inner {
        min-height: 0;
    }

    .faq-pill-body {
        margin: 0 20px 17px;
        padding-top: 10px;
        border-top: 1px solid rgba(22, 54, 38, .08);
    }

    .faq-pill-answer {
        margin: 0;
        font-size: 12px;
        line-height: 1.65;
        color: var(--lp-muted);
        overflow-wrap: anywhere;
    }

    @media (prefers-reduced-motion: reduce) {

        .lnav-drawer,
        .faq-pill-symbol,
        .faq-pill-card {
            transition: none !important;
        }
    }

    /* CTA & KONTAK */
    .cta {
        margin: 0 clamp(16px, 5vw, 70px) clamp(28px, 5vw, 60px);
        padding: clamp(24px, 4vw, 52px);
        border-radius: 20px;
        background: linear-gradient(135deg, #163626, #1f5c3d);
        color: #fff;
        display: flex;
        flex-direction: column;
        gap: 24px;
        scroll-margin-top: var(--nav-offset);
    }

    .cta-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .cta-copy {
        flex: 1 1 320px;
        min-width: 0;
    }

    .cta .eyebrow {
        color: #a7e5c6;
        background: rgba(255, 255, 255, .08);
        border-color: rgba(255, 255, 255, .12);
    }

    .cta h2 {
        font-size: clamp(22px, 2.8vw, 40px);
        line-height: 1.15;
        letter-spacing: -.04em;
        margin: 12px 0 8px;
        text-wrap: balance;
    }

    .cta p {
        max-width: 600px;
        margin: 0;
        color: #cde0d5;
        font-size: 12.5px;
        line-height: 1.75;
    }

    .cta-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .cta-actions .lbtn {
        padding: 11px 20px;
    }

    /* Tombol "Ajukan Sekarang": kontras cerah di atas background gelap */
    .cta .primary {
        background: #ffffff !important;
        color: #163626 !important;
        border: 1px solid #ffffff !important;
    }

    .cta .primary:hover {
        background: #eaf4ef !important;
        color: #163626 !important;
        border-color: #eaf4ef !important;
    }

    /* Tombol "Daftar Akun": outline putih jelas dengan teks terang */
    .cta .login {
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, .45) !important;
        background: rgba(255, 255, 255, .12) !important;
    }

    .cta .login:hover {
        background: rgba(255, 255, 255, .22) !important;
        border-color: rgba(255, 255, 255, .75) !important;
        color: #ffffff !important;
    }

    .cta-contact-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
        padding-top: 20px;
        border-top: 1px solid rgba(255, 255, 255, .14);
    }

    .cta-contact-card {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 15px;
        background: rgba(255, 255, 255, .08);
        border: 1px solid rgba(255, 255, 255, .12);
        color: #fff;
        text-decoration: none;
        min-width: 0;
        transition: background-color .2s ease, transform .2s ease, border-color .2s ease;
    }

    a.cta-contact-card:hover {
        background: rgba(255, 255, 255, .15);
        border-color: rgba(167, 229, 198, .45);
        transform: translateY(-2px);
    }

    .cta-contact-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(167, 229, 198, .16);
        color: #a7e5c6;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .cta-contact-icon svg {
        width: 17px;
        height: 17px;
    }

    .cta-contact-meta {
        min-width: 0;
        flex: 1;
    }

    .cta-contact-meta small {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        color: #a7e5c6;
        letter-spacing: .02em;
        line-height: 1.2;
    }

    .cta-contact-meta span {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #ffffff;
        margin-top: 3px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* FOOTER */
    .footer {
        padding: clamp(36px, 5vw, 52px) clamp(18px, 5vw, 70px) 22px;
        background: rgba(255, 255, 255, .42);
        border-top: 1px solid var(--lp-line);
    }

    .footer-grid {
        display: grid;
        grid-template-columns: 1.6fr repeat(3, minmax(0, 1fr));
        gap: 28px;
    }

    .footer-grid>div {
        min-width: 0;
    }

    .footer h4 {
        font-size: 12px;
        margin: 0 0 10px;
    }

    .footer p,
    .footer a {
        font-size: 11px;
        color: var(--lp-muted);
        line-height: 1.75;
        text-decoration: none;
    }

    .footer a {
        display: block;
        margin: 4px 0;
    }

    .footer a:hover {
        color: var(--lp-green);
    }

    /* Logo + tulisan SIPADU sejajar tepat di tengah secara vertikal */
    .footer .brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 6px;
        line-height: 1;
    }

    .footer .brand span {
        display: block;
        font-size: 18px;
        line-height: 1;
        padding-top: 1px;
    }

    .footer .brand img {
        display: block;
        width: 32px;
        height: 32px;
        flex-shrink: 0;
    }

    .footer-contact-list {
        margin-top: 10px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .footer-contact-row {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        color: var(--lp-muted);
        min-width: 0;
        max-width: 100%;
    }

    .footer-contact-row svg {
        width: 13px;
        height: 13px;
        color: var(--lp-green);
        flex-shrink: 0;
    }

    .footer-contact-row span,
    .footer-contact-row a {
        display: inline;
        margin: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .footer-bottom {
        text-align: center;
        border-top: 1px solid var(--lp-line);
        padding-top: 18px;
        margin-top: 28px;
        font-size: 10px;
        color: var(--lp-muted);
    }

    /* REVEAL ANIMATION */
    .reveal {
        opacity: 0;
        transform: translateY(20px);
        transition: opacity .55s ease, transform .55s cubic-bezier(.2, .75, .2, 1);
    }

    .reveal.in-view {
        opacity: 1;
        transform: none;
    }

    /* DESKTOP & LAPTOP MENENGAH (<= 1320px) */
    @media (max-width: 1320px) {
        .hero-copy {
            width: min(520px, calc(100% - 390px));
        }

        .hero h1 {
            font-size: clamp(20px, 2.75vw, 40px);
        }

        .note,
        .status-card,
        .task-card,
        .integration-card {
            width: 170px;
            padding: 13px;
        }
    }

    /* SMALL LAPTOP & TABLET LANDSCAPE (<= 1100px) */
    @media (max-width: 1100px) {
        .hero-copy {
            width: min(680px, 100%);
        }

        .hero h1 {
            font-size: clamp(24px, 3.8vw, 44px);
        }

        .float-card {
            display: none;
        }
    }

    /* TABLET (<= 940px) */
    @media (max-width: 940px) {
        :root {
            --nav-offset: 80px;
        }

        .lnav {
            width: calc(100% - 20px);
            min-height: 56px;
            padding: 8px 14px;
            top: 14px;
        }

        .lnav-links {
            display: none;
        }

        .lnav-toggle {
            display: inline-flex;
        }

        .lnav-drawer {
            display: flex;
        }

        .hero {
            margin: 8px;
            min-height: auto;
            padding: 44px 20px;
            border-radius: 18px;
        }

        .hero-copy {
            width: 100%;
        }

        .hero h1 {
            font-size: clamp(22px, 4.4vw, 38px);
        }

        .section,
        .dark-section {
            padding: 48px 20px;
        }

        .alur-steps-track {
            scroll-snap-type: x proximity;
        }

        .alur-step-node {
            flex: 0 0 calc((100% - 24px) / 2.3);
            scroll-snap-align: start;
        }

        .steps,
        .panduan-content {
            grid-template-columns: 1fr;
        }

        .cta {
            margin: 0 14px 28px;
            padding: 28px 22px;
        }

        .footer {
            padding: 36px 20px 20px;
        }

        .footer-grid {
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .footer-grid>div:first-child {
            grid-column: 1 / -1;
        }
    }

    /* HANDPHONE (<= 600px) */
    @media (max-width: 600px) {
        :root {
            --nav-offset: 74px;
        }

        .landing-shell {
            width: calc(100% - 12px);
            margin: 4px auto 16px;
            border-radius: 16px;
        }

        .lnav {
            width: calc(100% - 12px);
            top: 10px;
            min-height: 54px;
            padding: 6px 10px;
            border-radius: 14px;
            gap: 6px;
        }

        .lnav-drawer {
            top: 72px;
            width: calc(100% - 12px);
            max-height: calc(100dvh - 84px);
        }

        .brand span {
            font-size: 14px;
        }

        .lbtn {
            padding: 7px 11px;
            font-size: 11px;
            border-radius: 9px;
        }

        .hero {
            margin: 6px;
            padding: 34px 14px;
            border-radius: 14px;
        }

        .hero h1 {
            font-size: clamp(18px, 5.4vw, 26px);
            line-height: 1.24;
        }

        .hero h1 .lead,
        .hero h1 .soft {
            white-space: normal;
            text-wrap: balance;
        }

        .hero p {
            font-size: 12px;
            line-height: 1.65;
        }

        .hero-actions,
        .cta-actions {
            flex-direction: column;
            width: 100%;
            gap: 8px;
        }

        .hero-actions .lbtn,
        .cta-actions .lbtn {
            width: 100%;
            padding: 10px 16px;
        }

        .section,
        .dark-section {
            padding: 36px 14px;
        }

        .alur-steps-track {
            gap: 12px;
            padding: 4px 1px 12px;
        }

        .alur-step-node {
            flex: 0 0 min(84%, 300px);
            padding: 16px;
            border-radius: 14px;
        }

        .step {
            padding: 18px;
            border-radius: 14px;
        }

        .step b {
            font-size: 30px;
        }

        .panduan-card {
            padding: 14px;
            border-radius: 16px;
        }

        .sop-detail {
            padding: 9px 11px;
        }

        .faq-pill-card {
            border-radius: 14px;
        }

        .faq-pill-header {
            gap: 10px;
            padding: 14px 15px;
            border-radius: 14px;
        }

        .faq-pill-body {
            margin: 0 15px 14px;
        }

        .faq-pill-question {
            font-size: 12.5px;
        }

        .faq-pill-answer {
            font-size: 12px;
            padding-right: 4px;
        }

        .cta {
            margin: 0 10px 20px;
            padding: 22px 16px;
            border-radius: 16px;
            gap: 18px;
        }

        .cta-contact-grid {
            grid-template-columns: 1fr;
            gap: 10px;
            padding-top: 16px;
        }

        .cta-contact-card {
            align-items: flex-start;
        }

        .cta-contact-meta span {
            white-space: normal;
            overflow-wrap: anywhere;
            line-height: 1.4;
        }

        .footer {
            padding: 28px 14px 18px;
        }

        .footer-grid {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .footer-grid>div:first-child {
            grid-column: auto;
        }

        .footer a {
            padding: 2px 0;
        }

        .footer-contact-row {
            align-items: flex-start;
        }

        .footer-contact-row span,
        .footer-contact-row a {
            white-space: normal;
            overflow-wrap: anywhere;
            line-height: 1.45;
        }
    }

    /* HANDPHONE LAYAR SANGAT SEMPIT (<= 380px) */
    @media (max-width: 380px) {
        .lnav {
            padding: 6px 8px;
            gap: 4px;
        }

        .brand {
            gap: 6px;
        }

        .brand img {
            width: 24px;
            height: 24px;
        }

        .brand span {
            font-size: 13px;
        }

        .lnav-actions {
            gap: 4px;
        }

        .lbtn {
            padding: 6px 8px;
            font-size: 10.5px;
        }

        .lnav-toggle {
            width: 32px;
            height: 32px;
        }

        .hero h1 {
            font-size: clamp(16.5px, 5.2vw, 20px);
        }

        .alur-step-node {
            flex: 0 0 min(86%, 260px);
        }
    }
</style>

<nav class="lnav" aria-label="Navigasi Utama">
    <a class="brand" href="#top">
        <img src="{{ asset('images/logosipadu.png') }}" alt="Logo SIPADU">
        <span>SIPADU</span>
    </a>

    <div class="lnav-links">
        <a href="#alur">Alur Pengajuan</a>
        <a href="#informasi">Informasi</a>
        <a href="#panduan">SOP & FAQ</a>
        <a href="#contact">Kontak</a>
    </div>

    <div class="lnav-actions">
        <a class="lbtn login" href="{{ route('login') }}">Login</a>
        <a class="lbtn primary" href="{{ route('register') }}">Register</a>
        <button
            type="button"
            class="lnav-toggle"
            id="lnavToggle"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="lnavDrawer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="4" y1="7" x2="20" y2="7" />
                <line x1="4" y1="12" x2="20" y2="12" />
                <line x1="4" y1="17" x2="20" y2="17" />
            </svg>
        </button>
    </div>
</nav>

<div class="lnav-drawer" id="lnavDrawer" aria-label="Navigasi Mobile">
    <a href="#alur">Alur Pengajuan</a>
    <a href="#informasi">Informasi</a>
    <a href="#panduan">SOP & FAQ</a>
    <a href="#contact">Kontak</a>
</div>

<main class="landing-shell">
    <section class="hero" id="top">
        <div class="float-card note" aria-hidden="true">
            <b>Ajukan dengan lebih teratur.</b>
            <p>
                Isi kebutuhan peminjaman, pilih jadwal, lalu pantau prosesnya
                dalam satu sistem.
            </p>
        </div>

        <div class="float-card status-card" aria-hidden="true">
            <strong>Status Pengajuan</strong>

            <div class="status-row">
                <b>Menunggu Persetujuan</b>
                Pengajuan sedang diproses
            </div>

            <div class="status-row">
                <b>Disetujui</b>
                Jadwal berhasil diamankan
            </div>
        </div>

        <div class="hero-copy">
            <span class="eyebrow">Sistem Peminjaman Auditorium</span>

            <h1>
                <span class="lead">Ajukan, pantau, dan kelola</span>
                <span class="soft">peminjaman auditorium</span>
            </h1>

            <p>
                Satu portal untuk memudahkan proses pengajuan peminjaman dan memperoleh informasi auditorium di lingkungan Universitas Pembangunan Nasional "Veteran" Jakarta.
            </p>

            <div class="hero-actions">
                <a class="lbtn primary" href="{{ route('login') }}">Ajukan Sekarang</a>
                <a class="lbtn login" href="#alur">Lihat Alur</a>
            </div>
        </div>

        <div class="float-card task-card" aria-hidden="true">
            <h4>Pengajuan Hari Ini</h4>

            <div class="task">
                Peminjaman Auditorium
                <i></i>
            </div>

            <div class="task">
                Verifikasi Jadwal
                <i class="is-secondary"></i>
            </div>
        </div>

        <div class="float-card integration-card" aria-hidden="true">
            <b>Satu Sistem, Satu Alur</b>

            <div class="bubbles">
                <div class="bubble">S</div>
                <div class="bubble">✓</div>
                <div class="bubble">⌂</div>
            </div>
        </div>
    </section>

    <section class="section reveal" id="alur">
        <div class="section-title">
            <span class="eyebrow">Alur Pengajuan</span>
            <h2>{{ $alur?->title ?: 'Alur peminjaman auditorium yang mudah dan terarah.' }}</h2>
            <p>
                Peminjam mengajukan permohonan peminjaman auditorium, kemudian admin melakukan verifikasi. Setelah pengajuan disetujui, auditorium siap digunakan sesuai jadwal.
            </p>
        </div>

        <div class="alur-steps-track" aria-label="Tahapan pengajuan peminjaman" tabindex="0">
            @foreach($alurSteps as $step)
            <article class="alur-step-node">
                <div class="alur-step-top">
                    <div class="num">{{ $step['num'] }}</div>
                </div>
                <h3>{{ $step['title'] }}</h3>
                <p>{{ $step['desc'] }}</p>
            </article>
            @endforeach
        </div>
    </section>

    <section class="dark-section reveal" id="informasi">
        <span class="eyebrow">Mengapa SIPADU</span>
        <h2>Proses peminjaman yang lebih tertata dan mudah dipantau.</h2>

        <div class="steps">
            <article class="step">
                <b>1</b>
                <h3>Data Terpusat</h3>
                <p>Informasi pengajuan dan proses peminjaman tersimpan dalam satu sistem.</p>
            </article>

            <article class="step">
                <b>2</b>
                <h3>Verifikasi Terarah</h3>
                <p>Administrator dapat memproses pengajuan berdasarkan informasi yang tersedia.</p>
            </article>

            <article class="step">
                <b>3</b>
                <h3>Status Transparan</h3>
                <p>Pengguna dapat melihat perkembangan pengajuan dengan lebih mudah.</p>
            </article>
        </div>
    </section>

    <section class="section reveal" id="panduan">
        <div class="section-title">
            <span class="eyebrow">Panduan</span>
            <h2>{{ $sop?->title ?: 'SOP dan FAQ Peminjaman Auditorium SIPADU' }}</h2>
            <p>
                Pelajari prosedur peminjaman dan temukan jawaban
                atas pertanyaan umum sebelum mengajukan auditorium.
            </p>
        </div>

        <div class="panduan-content">
            <div class="panduan-card">
                <h3 class="panduan-heading">{{ $sop?->title ?: 'SOP Peminjaman' }}</h3>

                <div class="sop-list">
                    @foreach($sopItems as $sItem)
                    <div class="sop-item">
                        <div class="sop-symbol">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="m12.14 8.753-5.482 4.796c-.646.566-1.658.106-1.658-.753V3.204a1 1 0 0 1 1.659-.753l5.48 4.796a1 1 0 0 1 0 1.506z" />
                            </svg>
                        </div>
                        <div class="sop-detail">
                            @if(!empty($sItem['title']))
                            <span class="sop-item-title">{{ $sItem['title'] }}</span>
                            @endif
                            <p>{{ $sItem['desc'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="panduan-card faq-card">
                <h3 class="panduan-heading">{{ $faq?->title ?: 'Frequently Asked Questions (FAQ)' }}</h3>

                <div class="faq-pill-stack" id="landingFaqList">
                    @foreach($faqItems as $fItem)
                    <div class="faq-pill-card">
                        <button type="button" class="faq-pill-header" aria-expanded="false" aria-controls="faq-panel-{{ $loop->index }}" id="faq-btn-{{ $loop->index }}">
                            <span class="faq-pill-question">{{ $fItem['question'] }}</span>
                            <span class="faq-pill-symbol" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M6 9L12 15L18 9" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </button>
                        <div class="faq-pill-reveal" id="faq-panel-{{ $loop->index }}" role="region" aria-labelledby="faq-btn-{{ $loop->index }}">
                            <div class="faq-pill-reveal-inner">
                                <div class="faq-pill-body">
                                    <p class="faq-pill-answer">{{ $fItem['answer'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="cta reveal" id="contact">
        <div class="cta-top">
            <div class="cta-copy">
                <span class="eyebrow">Kontak & Layanan</span>
                <h2>{{ $contact?->title ?: 'Siap mengajukan peminjaman auditorium?' }}</h2>
                <p>
                    Masuk ke SIPADU untuk memulai pengajuan atau hubungi layanan informasi auditorium di bawah ini.
                </p>
            </div>

            <div class="cta-actions">
                <a class="lbtn primary" href="{{ route('login') }}">Ajukan Sekarang</a>
                <a class="lbtn login" href="{{ route('register') }}">Daftar Akun</a>
            </div>
        </div>

        @if(count($contactEntries) > 0)
        <div class="cta-contact-grid">
            @foreach($contactEntries as $entry)
            @php
            $hasHref = !empty($entry['href']);
            $tag = $hasHref ? 'a' : 'div';
            $iconSvg = $contactIcons[$entry['icon']] ?? $contactIcons['link'];
            @endphp
            <{{ $tag }}
                @if($hasHref)
                href="{{ $entry['href'] }}"
                @if($entry['external']) target="_blank" rel="noopener noreferrer" @endif
                @endif
                class="cta-contact-card">
                <span class="cta-contact-icon">{!! $iconSvg !!}</span>
                <div class="cta-contact-meta">
                    <small>{{ $entry['label'] }}</small>
                    <span>{{ $entry['value'] }}</span>
                </div>
            </{{ $tag }}>
            @endforeach
        </div>
        @endif
    </section>

    <footer class="footer">
        <div class="footer-grid">
            <div>
                <a class="brand" href="#top" aria-label="Kembali ke atas">
                    <img src="{{ asset('images/logosipadu.png') }}" alt="Logo SIPADU">
                    <span>SIPADU</span>
                </a>

                <p>
                    Sistem informasi untuk mendukung proses peminjaman auditorium
                    UPN Veteran Jakarta.
                </p>

                @if(count($contactEntries) > 0)
                <div class="footer-contact-list">
                    @foreach($contactEntries as $entry)
                    @php $iconSvg = $contactIcons[$entry['icon']] ?? $contactIcons['link']; @endphp
                    <div class="footer-contact-row">
                        {!! $iconSvg !!}
                        @if(!empty($entry['href']))
                        <a href="{{ $entry['href'] }}" @if($entry['external']) target="_blank" rel="noopener noreferrer" @endif>
                            {{ $entry['value'] }}
                        </a>
                        @else
                        <span>{{ $entry['value'] }}</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <div>
                <h4>Informasi</h4>
                <a href="#alur">Alur Pengajuan</a>
                <a href="#informasi">Informasi</a>
            </div>

            <div>
                <h4>Panduan</h4>
                <a href="#panduan">SOP</a>
                <a href="#panduan">FAQ</a>
            </div>

            <div>
                <h4>Akses</h4>
                <a href="{{ route('login') }}">Login SIPADU</a>
                <a href="https://upnvj.ac.id" target="_blank" rel="noopener noreferrer">
                    UPN Veteran Jakarta
                </a>
            </div>
        </div>

        <div class="footer-bottom">
            © {{ date('Y') }} SIPADU
        </div>
    </footer>
</main>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Mobile Navigation Drawer
        const navToggle = document.getElementById('lnavToggle');
        const navDrawer = document.getElementById('lnavDrawer');

        const closeDrawer = () => {
            if (!navToggle || !navDrawer) return;
            navDrawer.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        };

        if (navToggle && navDrawer) {
            navToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = navDrawer.classList.toggle('is-open');
                navToggle.setAttribute('aria-expanded', String(isOpen));
            });

            document.addEventListener('click', (e) => {
                if (!navDrawer.contains(e.target) && !navToggle.contains(e.target)) {
                    closeDrawer();
                }
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth > 940) closeDrawer();
            }, {
                passive: true
            });
        }

        // 2. Single-open FAQ Accordion (animasi tinggi px via Web Animations API, tanpa transisi grid)
        const faqList = document.getElementById('landingFaqList');
        if (faqList) {
            let openCard = null;
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const DURATION = 260;
            const EASING = 'cubic-bezier(.22, 1, .36, 1)';
            const running = new WeakMap();

            const animateReveal = (reveal, open) => {
                const prev = running.get(reveal);
                const fromHeight = reveal.getBoundingClientRect().height;
                if (prev) prev.cancel();

                const canAnimate = !reduceMotion && typeof reveal.animate === 'function';

                if (open) {
                    reveal.classList.add('is-open');
                    if (!canAnimate) return;
                    const toHeight = reveal.scrollHeight;
                    reveal.style.willChange = 'height';
                    const anim = reveal.animate(
                        [{ height: fromHeight + 'px' }, { height: toHeight + 'px' }],
                        { duration: DURATION, easing: EASING }
                    );
                    running.set(reveal, anim);
                    anim.onfinish = () => { reveal.style.willChange = ''; running.delete(reveal); };
                    anim.oncancel = () => { reveal.style.willChange = ''; };
                    return;
                }

                if (!canAnimate || fromHeight === 0) {
                    reveal.classList.remove('is-open');
                    return;
                }

                reveal.style.willChange = 'height';
                const anim = reveal.animate(
                    [{ height: fromHeight + 'px' }, { height: '0px' }],
                    { duration: DURATION, easing: EASING }
                );
                running.set(reveal, anim);
                anim.onfinish = () => {
                    reveal.classList.remove('is-open');
                    reveal.style.willChange = '';
                    running.delete(reveal);
                };
                anim.oncancel = () => { reveal.style.willChange = ''; };
            };

            const setCardState = (card, isOpen) => {
                if (!card) return;
                card.classList.toggle('is-pinned', isOpen);
                const header = card.querySelector('.faq-pill-header');
                header?.setAttribute('aria-expanded', String(isOpen));
                const reveal = card.querySelector('.faq-pill-reveal');
                if (reveal) animateReveal(reveal, isOpen);
            };

            faqList.addEventListener('click', (e) => {
                const header = e.target.closest('.faq-pill-header');
                if (!header || !faqList.contains(header)) return;

                const card = header.closest('.faq-pill-card');
                if (!card) return;

                const willOpen = card !== openCard;
                const previous = openCard;
                openCard = willOpen ? card : null;

                if (previous) setCardState(previous, false);
                if (willOpen) setCardState(card, true);
            });
        }

        // 3. Drag-to-Scroll Alur Pengajuan
        const alurTrack = document.querySelector('#alur .alur-steps-track');
        if (alurTrack) {
            let isDragging = false;
            let startX = 0;
            let scrollStart = 0;

            alurTrack.addEventListener('mousedown', (e) => {
                if (e.button !== 0 || e.target.closest('a, button')) return;
                isDragging = true;
                startX = e.pageX;
                scrollStart = alurTrack.scrollLeft;
            });

            window.addEventListener('mouseup', () => {
                isDragging = false;
            });

            alurTrack.addEventListener('mousemove', (e) => {
                if (!isDragging) return;
                e.preventDefault();
                alurTrack.scrollLeft = scrollStart - ((e.pageX - startX) * 1.15);
            });
        }

        // 4. Smooth Scroll & Scroll-Spy (Desktop + Mobile)
        const allNavLinks = Array.from(
            document.querySelectorAll('.lnav-links a[href^="#"], .lnav-drawer a[href^="#"]')
        );
        const sectionIds = [...new Set(allNavLinks.map((link) => link.getAttribute('href')))];
        const navSections = sectionIds
            .map((id) => document.querySelector(id))
            .filter(Boolean);

        let isNavScrolling = false;
        let navScrollTimer = null;

        const setActiveNav = (sectionId) => {
            allNavLinks.forEach((link) => {
                const isActive = Boolean(sectionId) && link.getAttribute('href') === `#${sectionId}`;
                link.classList.toggle('active', isActive);
                if (isActive) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        const updateActiveNav = () => {
            if (isNavScrolling) return;

            const scrollPosition = window.scrollY + window.innerHeight;
            const pageHeight = document.documentElement.scrollHeight;

            if (scrollPosition >= pageHeight - 5) {
                setActiveNav('contact');
                return;
            }

            const marker = Math.min(300, Math.max(150, window.innerHeight * 0.38));
            let currentSection = null;

            navSections.forEach((section) => {
                if (section.getBoundingClientRect().top <= marker) {
                    currentSection = section;
                }
            });

            setActiveNav(currentSection ? currentSection.id : null);
        };

        allNavLinks.forEach((link) => {
            link.addEventListener('click', (e) => {
                const targetId = link.getAttribute('href');
                const target = document.querySelector(targetId);
                if (!target) return;

                e.preventDefault();
                closeDrawer();
                isNavScrolling = true;
                setActiveNav(target.id);
                clearTimeout(navScrollTimer);

                const navEl = document.querySelector('.lnav');
                const navClearance = navEl ? (navEl.offsetTop + navEl.offsetHeight + 16) : 100;
                const targetPosition = target.getBoundingClientRect().top + window.pageYOffset - navClearance;

                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
                history.replaceState(null, '', targetId);

                navScrollTimer = setTimeout(() => {
                    isNavScrolling = false;
                    updateActiveNav();
                }, 1000);
            });
        });

        // Logo SIPADU (topbar & footer): gulir mulus ke atas tanpa memuat ulang halaman
        document.querySelectorAll('a.brand[href="#top"]').forEach((brandLink) => {
            brandLink.addEventListener('click', (e) => {
                e.preventDefault();
                closeDrawer();
                isNavScrolling = true;
                setActiveNav(null);
                clearTimeout(navScrollTimer);
                window.scrollTo({ top: 0, behavior: 'smooth' });
                history.replaceState(null, '', window.location.pathname + window.location.search);
                navScrollTimer = setTimeout(() => {
                    isNavScrolling = false;
                    updateActiveNav();
                }, 900);
            });
        });

        let navTicking = false;
        window.addEventListener('scroll', () => {
            if (navTicking) return;
            navTicking = true;
            requestAnimationFrame(() => {
                updateActiveNav();
                navTicking = false;
            });
        }, {
            passive: true
        });
        window.addEventListener('resize', updateActiveNav, {
            passive: true
        });
        updateActiveNav();

        // 5. IntersectionObserver Reveal
        const revealItems = document.querySelectorAll('.reveal');
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('in-view');
                        obs.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.12
            });

            revealItems.forEach((el) => observer.observe(el));
        } else {
            revealItems.forEach((el) => el.classList.add('in-view'));
        }
    });
</script>
@endsection
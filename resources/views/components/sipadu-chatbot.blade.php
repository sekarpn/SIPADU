<style>
    /* KONTAINER UTAMA: MENYATUKAN KOTAK CHAT & TOMBOL ROBOT DALAM SATU WADAH */
    .sipadu-bot-dock {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 99985;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 12px;
        font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
        color: #163626;
        pointer-events: none;
    }

    /* JIKA MENEMPEL DI SISI KIRI LAYAR, RATA KIRI */
    .sipadu-bot-dock.is-left {
        align-items: flex-start;
    }

    /* JIKA DI POSISI ATAS LAYAR, TOMBOL DI ATAS & KOTAK CHAT DI BAWAHNYA */
    .sipadu-bot-dock.is-top {
        flex-direction: column-reverse;
    }

    .sipadu-bot-dock.is-snapping {
        transition: left .28s cubic-bezier(0.22, 1, 0.36, 1), top .28s cubic-bezier(0.22, 1, 0.36, 1) !important;
    }

    /* TOMBOL FLOATING ROBOT MINIMALIS (DRAGGABLE) */
    .sipadu-bot-launcher {
        pointer-events: auto;
        display: inline-flex;
        align-items: center;
        gap: 11px;
        padding: 10px 20px 10px 12px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, .28);
        background: #237c4d;
        color: #ffffff;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        cursor: grab;
        user-select: none;
        touch-action: none;
        box-shadow: 0 10px 26px rgba(22, 54, 38, .22);
        transition: background .2s ease, box-shadow .22s ease;
    }

    .sipadu-bot-launcher:hover {
        background: #1b663f;
        box-shadow: 0 14px 30px rgba(22, 54, 38, .28);
    }

    .sipadu-bot-dock.is-dragging .sipadu-bot-launcher {
        cursor: grabbing;
        opacity: .95;
        box-shadow: 0 18px 38px rgba(22, 54, 38, .35);
    }

    .sipadu-bot-launcher-icon {
        position: relative;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .18);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        pointer-events: none;
    }

    .sipadu-bot-launcher span {
        pointer-events: none;
    }

    /* CINCIN RADAR HALUS DI BELAKANG ROBOT */
    .sipadu-bot-launcher-icon::after {
        content: "";
        position: absolute;
        inset: -3px;
        border-radius: 50%;
        border: 2px solid rgba(134, 239, 172, .55);
        animation: sipaduRadarRing 2.6s ease-out infinite;
        pointer-events: none;
    }

    @keyframes sipaduRadarRing {
        0% { transform: scale(.92); opacity: .85; }
        75% { transform: scale(1.22); opacity: 0; }
        100% { transform: scale(1.22); opacity: 0; }
    }

    /* ANIMASI ROBOT INTERAKTIF */
    .sipadu-robot-svg {
        width: 34px;
        height: 34px;
        overflow: visible;
        transform-origin: 16px 26px;
        animation: sipaduRobotBob 2.4s ease-in-out infinite;
    }

    .sipadu-robot-head {
        transform-origin: 16px 17px;
        animation: sipaduHeadTilt 4s ease-in-out infinite;
    }

    .sipadu-robot-arm {
        transform-origin: 27px 21px;
        animation: sipaduArmWaveIdle 3.2s ease-in-out infinite;
    }

    .sipadu-bot-launcher:hover .sipadu-robot-arm {
        animation: sipaduArmWaveActive .42s ease-in-out infinite alternate;
    }

    .sipadu-bot-launcher:hover .sipadu-robot-svg {
        animation: sipaduRobotBounce .5s ease-in-out infinite alternate;
    }

    .sipadu-robot-eyes {
        transform-origin: 16px 16px;
        animation: sipaduEyeLook 5s ease-in-out infinite;
    }

    .sipadu-robot-eye {
        transform-origin: center;
        transform-box: fill-box;
        animation: sipaduRobotBlink 3.6s infinite;
    }

    .sipadu-robot-antenna-dot {
        transform-origin: center;
        transform-box: fill-box;
        animation: sipaduAntennaPulse 1.5s ease-in-out infinite;
    }

    .sipadu-bot-window.is-thinking .sipadu-robot-head {
        animation: sipaduHeadThink .45s ease-in-out infinite alternate;
    }

    .sipadu-bot-window.is-thinking .sipadu-robot-eyes {
        animation: sipaduEyeScan .5s ease-in-out infinite alternate;
    }

    .sipadu-bot-window.is-thinking .sipadu-robot-antenna-dot {
        fill: #fde047;
        animation: sipaduAntennaFast .35s ease-in-out infinite alternate;
    }

    @keyframes sipaduRobotBob {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-3.5px); }
    }

    @keyframes sipaduRobotBounce {
        0% { transform: translateY(0) scale(1.03); }
        100% { transform: translateY(-4px) scale(1.08); }
    }

    @keyframes sipaduHeadTilt {
        0%, 100% { transform: rotate(0deg); }
        25% { transform: rotate(-6deg); }
        75% { transform: rotate(6deg); }
    }

    @keyframes sipaduHeadThink {
        0% { transform: rotate(-8deg) translateY(-1px); }
        100% { transform: rotate(8deg) translateY(-1px); }
    }

    @keyframes sipaduArmWaveIdle {
        0%, 55%, 100% { transform: rotate(0deg); }
        65% { transform: rotate(-32deg); }
        75% { transform: rotate(10deg); }
        85% { transform: rotate(-28deg); }
        93% { transform: rotate(6deg); }
    }

    @keyframes sipaduArmWaveActive {
        0% { transform: rotate(-38deg); }
        100% { transform: rotate(14deg); }
    }

    @keyframes sipaduEyeLook {
        0%, 40%, 100% { transform: translateX(0); }
        48%, 58% { transform: translateX(-1.5px); }
        68%, 78% { transform: translateX(1.5px); }
    }

    @keyframes sipaduEyeScan {
        0% { transform: translateX(-2px); }
        100% { transform: translateX(2px); }
    }

    @keyframes sipaduRobotBlink {
        0%, 44%, 49%, 92%, 100% { transform: scaleY(1); }
        46.5%, 94.5% { transform: scaleY(0.1); }
    }

    @keyframes sipaduAntennaPulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: .6; transform: scale(1.38); }
    }

    @keyframes sipaduAntennaFast {
        from { transform: scale(0.95); opacity: .75; }
        to { transform: scale(1.5); opacity: 1; }
    }

    /* JENDELA POPUP CHATBOT: MENYATU DI DALAM DOCK BERSAMA TOMBOL ROBOT */
    .sipadu-bot-window {
        pointer-events: auto;
        width: min(390px, calc(100vw - 32px));
        height: 500px;
        max-height: calc(100vh - 124px);
        display: none;
        flex-direction: column;
        border-radius: 18px;
        background: #ffffff;
        border: 1px solid #d7e5dc;
        box-shadow: 0 18px 44px rgba(22, 54, 38, .18);
        overflow: hidden;
    }

    .sipadu-bot-window.is-open {
        display: flex;
        animation: sipaduBotPop .22s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .sipadu-bot-dock.is-dragging .sipadu-bot-window {
        box-shadow: 0 24px 56px rgba(22, 54, 38, .28);
        user-select: none;
    }

    @keyframes sipaduBotPop {
        from { opacity: 0; transform: translateY(10px) scale(.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    /* HEADER SOLID HIJAU (PEGANGAN GESER SELURUH WIDGET) */
    .sipadu-bot-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 18px;
        background: #237c4d;
        color: #ffffff;
        flex-shrink: 0;
        cursor: grab;
        user-select: none;
        touch-action: none;
    }

    .sipadu-bot-dock.is-dragging .sipadu-bot-header {
        cursor: grabbing;
    }

    .sipadu-bot-header-info {
        display: flex;
        align-items: center;
        gap: 11px;
        pointer-events: none;
    }

    .sipadu-bot-avatar {
        width: 44px;
        height: 44px;
        border-radius: 13px;
        background: rgba(255, 255, 255, .18);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sipadu-bot-header h4 {
        margin: 0;
        font-size: 14px;
        font-weight: 800;
        letter-spacing: -.01em;
    }

    .sipadu-bot-header span {
        display: block;
        font-size: 11px;
        color: #dcfce7;
        margin-top: 1px;
    }

    .sipadu-bot-header-actions {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .sipadu-bot-icon-btn {
        height: 30px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, .25);
        background: rgba(255, 255, 255, .12);
        color: #ffffff;
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background .18s ease;
    }

    .sipadu-bot-icon-btn:hover {
        background: rgba(255, 255, 255, .24);
    }

    /* AREA PESAN MINIMALIS */
    .sipadu-bot-messages {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
        background: #f6faf7;
        display: flex;
        flex-direction: column;
        gap: 11px;
    }

    .sipadu-msg {
        max-width: 85%;
        padding: 11px 14px;
        border-radius: 14px;
        font-size: 12.8px;
        line-height: 1.56;
        white-space: pre-line;
        word-break: break-word;
        animation: sipaduMsgIn .2s ease-out;
    }

    @keyframes sipaduMsgIn {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .sipadu-msg.bot {
        align-self: flex-start;
        background: #ffffff;
        color: #163626;
        border: 1px solid #e1ece5;
        border-bottom-left-radius: 4px;
    }

    .sipadu-msg.user {
        align-self: flex-end;
        background: #237c4d;
        color: #ffffff;
        border-bottom-right-radius: 4px;
    }

    /* INDIKATOR MENGETIK (TYPING DOTS) */
    .sipadu-typing {
        align-self: flex-start;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 12px 15px;
        border-radius: 14px;
        border-bottom-left-radius: 4px;
        background: #ffffff;
        border: 1px solid #e1ece5;
    }

    .sipadu-typing span {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #237c4d;
        animation: sipaduTypingBounce 1.1s infinite ease-in-out;
    }

    .sipadu-typing span:nth-child(2) { animation-delay: .18s; }
    .sipadu-typing span:nth-child(3) { animation-delay: .36s; }

    @keyframes sipaduTypingBounce {
        0%, 80%, 100% { transform: translateY(0); opacity: .45; }
        40% { transform: translateY(-4px); opacity: 1; }
    }

    /* QUICK REPLY CHIPS MINIMALIS */
    .sipadu-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 2px;
    }

    .sipadu-chip {
        padding: 7px 12px;
        border-radius: 999px;
        border: 1px solid #bfe3cc;
        background: #ffffff;
        color: #1e6b42;
        font-family: inherit;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        transition: background .18s ease, color .18s ease, border-color .18s ease, transform .15s ease;
    }

    .sipadu-chip:hover {
        background: #237c4d;
        border-color: #237c4d;
        color: #ffffff;
        transform: translateY(-1px);
    }

    .sipadu-date-card {
        display: flex;
        gap: 8px;
        align-items: center;
        background: #ffffff;
        padding: 10px;
        border-radius: 12px;
        border: 1px solid #d7e5dc;
    }

    .sipadu-date-card input[type="date"] {
        flex: 1;
        padding: 7px 10px;
        border-radius: 8px;
        border: 1px solid #cbdcd1;
        font-family: inherit;
        font-size: 12.5px;
        color: #163626;
        background: #ffffff;
    }

    .sipadu-date-card button {
        padding: 8px 12px;
        border-radius: 8px;
        border: 0;
        background: #237c4d;
        color: #ffffff;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    /* INPUT BAR SOLID */
    .sipadu-bot-input-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 14px;
        background: #ffffff;
        border-top: 1px solid #e1ece5;
        flex-shrink: 0;
    }

    .sipadu-bot-input-bar input {
        flex: 1;
        padding: 10px 13px;
        border-radius: 10px;
        border: 1px solid #d3e2d8;
        background: #f9fcfa;
        font-family: inherit;
        font-size: 12.8px;
        color: #163626;
        outline: none;
        transition: border-color .18s ease, background .18s ease;
    }

    .sipadu-bot-input-bar input:focus {
        background: #ffffff;
        border-color: #237c4d;
        box-shadow: 0 0 0 3px rgba(35, 124, 77, .12);
    }

    .sipadu-bot-send {
        padding: 10px 15px;
        border-radius: 10px;
        border: 0;
        background: #237c4d;
        color: #ffffff;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: background .18s ease;
    }

    .sipadu-bot-send:hover {
        background: #1b663f;
    }

    @media (max-width: 480px) {
        .sipadu-bot-dock {
            right: 16px;
            bottom: 16px;
        }
        .sipadu-bot-launcher {
            padding: 9px 16px 9px 11px;
        }
        .sipadu-bot-window {
            width: calc(100vw - 32px);
        }
    }
</style>

{{-- SATU KESATUAN KONTAINER WIDGET (KOTAK CHAT + TOMBOL ROBOT SELALU MENYATU) --}}
<div class="sipadu-bot-dock" id="sipaduBotDock">
    {{-- JENDELA CHATBOT MINIMALIS --}}
    <div class="sipadu-bot-window" id="sipaduBotWindow" role="dialog" aria-label="Asisten Virtual SIPADU">
        <div class="sipadu-bot-header" id="sipaduBotHeader" title="Geser ke pinggir kiri/kanan layar">
            <div class="sipadu-bot-header-info">
                <div class="sipadu-bot-avatar">
                    <svg class="sipadu-robot-svg" viewBox="0 0 34 34" fill="none" aria-hidden="true">
                        <g class="sipadu-robot-arm">
                            <path d="M27 21L31.5 16.5" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>
                            <circle cx="31.8" cy="16.2" r="1.8" fill="#86efac"/>
                        </g>
                        <g class="sipadu-robot-head">
                            <line x1="16" y1="3" x2="16" y2="8" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round"/>
                            <circle class="sipadu-robot-antenna-dot" cx="16" cy="3" r="2.4" fill="#86efac"/>
                            <rect x="3.5" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac"/>
                            <rect x="26" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac"/>
                            <rect x="6" y="8" width="20" height="16" rx="6" fill="#ffffff"/>
                            <rect x="8.8" y="11.8" width="14.4" height="8.4" rx="3.8" fill="#163626"/>
                            <g class="sipadu-robot-eyes">
                                <circle class="sipadu-robot-eye" cx="12.8" cy="15.5" r="1.8" fill="#86efac"/>
                                <circle class="sipadu-robot-eye" cx="19.2" cy="15.5" r="1.8" fill="#86efac"/>
                                <path d="M14.3 18.2Q16 19.4 17.7 18.2" stroke="#86efac" stroke-width="1.3" stroke-linecap="round" fill="none"/>
                            </g>
                        </g>
                        <path d="M11 26.5H21" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>
                    </svg>
                </div>
                <div>
                    <h4>Asisten SIPADU</h4>
                    <span id="sipaduBotStatus">● Siap membantu Anda</span>
                </div>
            </div>
            <div class="sipadu-bot-header-actions">
                <button type="button" class="sipadu-bot-icon-btn" id="sipaduBotReset" title="Mulai ulang chat">Reset</button>
                <button type="button" class="sipadu-bot-icon-btn" id="sipaduBotClose" title="Tutup">✕</button>
            </div>
        </div>

        <div class="sipadu-bot-messages" id="sipaduBotMessages"></div>

        <form class="sipadu-bot-input-bar" id="sipaduBotForm">
            <input type="text" id="sipaduBotInput" placeholder="Ketik pertanyaan atau jumlah peserta..." autocomplete="off">
            <button type="submit" class="sipadu-bot-send">Kirim</button>
        </form>
    </div>

    {{-- TOMBOL ROBOT INTERAKTIF --}}
    <button type="button" class="sipadu-bot-launcher" id="sipaduBotLauncher" aria-label="Buka Asisten SIPADU" title="Klik untuk membuka, atau geser ke pinggir kiri/kanan layar">
        <span class="sipadu-bot-launcher-icon">
            <svg class="sipadu-robot-svg" viewBox="0 0 34 34" fill="none" aria-hidden="true">
                <g class="sipadu-robot-arm">
                    <path d="M27 21L31.5 16.5" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>
                    <circle cx="31.8" cy="16.2" r="1.8" fill="#86efac"/>
                </g>
                <g class="sipadu-robot-head">
                    <line x1="16" y1="3" x2="16" y2="8" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round"/>
                    <circle class="sipadu-robot-antenna-dot" cx="16" cy="3" r="2.4" fill="#86efac"/>
                    <rect x="3.5" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac"/>
                    <rect x="26" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac"/>
                    <rect x="6" y="8" width="20" height="16" rx="6" fill="#ffffff"/>
                    <rect x="8.8" y="11.8" width="14.4" height="8.4" rx="3.8" fill="#163626"/>
                    <g class="sipadu-robot-eyes">
                        <circle class="sipadu-robot-eye" cx="12.8" cy="15.5" r="1.8" fill="#86efac"/>
                        <circle class="sipadu-robot-eye" cx="19.2" cy="15.5" r="1.8" fill="#86efac"/>
                        <path d="M14.3 18.2Q16 19.4 17.7 18.2" stroke="#86efac" stroke-width="1.3" stroke-linecap="round" fill="none"/>
                    </g>
                </g>
                <path d="M11 26.5H21" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>
            </svg>
        </span>
        <span>Tanya SIPADU</span>
    </button>
</div>

<script>
<?php

namespace App\Http\Controllers;

use App\Models\Auditorium;
use App\Models\SiteContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ChatbotController extends Controller
{
    public function reply(Request $request)
    {
        $rawMessage = trim((string) $request->input('message', ''));
        $message    = strtolower($rawMessage);
        $action     = (string) $request->input('action', '');

        $auditoriums = Auditorium::where('is_active', true)->orderBy('name')->get();

        // 1. AKSI INTERAKTIF UI (DATE PICKER & CEK JADWAL LANGSUNG)
        if ($action === 'ask_date') {
            $audId   = $request->input('auditorium_id');
            $audName = $request->input('auditorium_name', 'Auditorium');

            return response()->json([
                'reply' => "Silakan pilih tanggal rencana penggunaan untuk **{$audName}**:",
                'show_date_picker' => true,
                'auditorium_id' => $audId,
                'auditorium_name' => $audName,
            ]);
        }

        if ($action === 'check_availability') {
            return $this->handleCheckAvailability(
                (int) $request->input('auditorium_id'),
                (string) $request->input('date')
            );
        }

        if ($action === 'recommend_room' && !$request->filled('participants')) {
            return response()->json([
                'reply' => 'Berapa perkiraan jumlah peserta acara Anda? Ketik langsung (contoh: **"200 orang di Pondok Labu"**) atau pilih rentang di bawah ini:',
                'quick_replies' => [
                    ['label' => '≤ 100 Peserta', 'action' => 'recommend_room', 'participants' => 100],
                    ['label' => '101 - 250 Peserta', 'action' => 'recommend_room', 'participants' => 250],
                    ['label' => '> 250 Peserta', 'action' => 'recommend_room', 'participants' => 400],
                ],
            ]);
        }

        // 2. MODE AI RAG (MENCARI INFO OTOMATIS DARI FAKTA DATABASE & ALUR TERBARU SIPADU)
        $apiKey = config('services.gemini.key');
        if (!empty($apiKey) && $rawMessage !== '' && !in_array($message, ['halo', 'hai', 'hi', 'menu', 'mulai', 'start', 'p'])) {
            $aiResponse = $this->askAiWithDatabaseFacts($rawMessage, $auditoriums, $request->input('participants'));
            if ($aiResponse !== null) {
                return response()->json($aiResponse);
            }
        }

        // 3. FALLBACK LOKAL (JIKA SAPAAN AWAL / API KEY BELUM DIISI / OFFLINE)
        return $this->localRuleFallback($message, $action, $auditoriums, $request->input('participants'));
    }

    /**
     * Mengumpulkan fakta database real-time lalu meminta AI menjawab strictly berdasarkan fakta tersebut.
     */
    private function askAiWithDatabaseFacts(string $userQuestion, Collection $auditoriums, $explicitParticipants = null): ?array
    {
        $factsContext = $this->buildDatabaseFacts($auditoriums);
        $today = now()->format('Y-m-d (l)');

        $systemPrompt = <<<PROMPT
Anda adalah **Asisten SIPADU** (Sistem Peminjaman Auditorium UPN Veteran Jakarta).
Hari ini tanggal: {$today}.

TUGAS ANDA:
Jawab pertanyaan pengguna secara ramah, ringkas, dan akurat HANYA berdasarkan **FAKTA SISTEM & DATABASE SIPADU** di bawah ini.

ATURAN KETAT:
1. DILARANG mengarang fakta, kapasitas, fasilitas, lokasi, syarat, atau jadwal di luar data yang diberikan.
2. Jika informasi belum terisi di database (misalnya tertulis "Belum diisi" atau "Informasi menyusul"), sampaikan apa adanya sesuai database.
3. Gunakan format Markdown tebal (**teks**) untuk nama auditorium, lokasi, atau angka penting agar mudah dibaca di bubble chat.
4. Jawab singkat dan langsung ke inti pertanyaan (maksimal 6-8 baris).
5. Jika pengguna menanyakan auditorium tertentu, sebutkan juga bahwa mereka bisa langsung mengecek jadwalnya lewat tombol di bawah.

=== FAKTA SISTEM & DATABASE SIPADU ===
{$factsContext}
=== AKHIR FAKTA ===
PROMPT;

        if ($explicitParticipants) {
            $userQuestion .= " (Jumlah peserta yang dipilih: {$explicitParticipants} orang)";
        }

        try {
            $model = config('services.gemini.model', 'gemini-2.5-flash');
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . config('services.gemini.key');

            $response = Http::timeout(12)->post($url, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userQuestion]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 550,
                ],
            ]);

            if (!$response->successful()) {
                return null;
            }

            $replyText = data_get($response->json(), 'candidates.0.content.parts.0.text');
            if (empty($replyText)) {
                return null;
            }

            return [
                'reply' => trim($replyText),
                'quick_replies' => $this->buildSmartQuickReplies($userQuestion, $replyText, $auditoriums),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Helper menyatukan format lokasi kampus & gedung sesuai skema terbaru.
     */
    private function formatAuditoriumLocation(Auditorium $aud): string
    {
        $campus = trim((string) ($aud->campus_location ?? $aud->location ?? ''));
        $building = trim((string) ($aud->building_location ?? ''));

        if ($campus !== '' && $building !== '') {
            return "{$campus} — {$building}";
        }

        return $campus !== '' ? $campus : ($building !== '' ? $building : 'UPN Veteran Jakarta');
    }

    /**
     * Menyusun seluruh fakta aktual dari database & alur aplikasi SIPADU terbaru.
     */
    private function buildDatabaseFacts(Collection $auditoriums): string
    {
        $sections = [];

        // A. Fakta Alur Aplikasi & Aturan Sistem Terbaru
        $user = Auth::user();
        $userInfo = $user
            ? "Pengguna sedang login sebagai **{$user->name}** (Role: {$user->role})."
            : "Pengguna belum login.";

        $sections[] = <<<RULES
[ATURAN & ALUR APLIKASI SIPADU TERBARU]
- {$userInfo}
- Syarat Profil Lengkap (Profile Guard): Peminjam wajib melengkapi seluruh data di menu **Pengaturan** (Nama Lengkap, NIM/NIP, Email, Nomor Telepon, Fakultas/Unit, Program Studi/Jabatan) sebelum dapat mengakses formulir Ajukan Peminjaman.
- Langkah Pengajuan Online (5 Langkah dengan Auto-Draft):
  1. Informasi Peminjaman (pilih auditorium aktif, tanggal kegiatan, dan sesi waktu).
  2. Data Peminjam (otomatis terisi dari profil).
  3. Informasi Kegiatan (nama kegiatan, deskripsi, dan organisasi/unit penyelenggara).
  4. Upload Dokumen (Surat Permohonan peminjaman dan Proposal Kegiatan).
  5. Ringkasan Pengajuan (pengecekan ulang sebelum kirim).
- Pelacakan & Pembatalan: Status pengajuan (**Draft**, **Pending**, **Perlu Revisi**, **Disetujui**, **Ditolak**, **Dibatalkan**) serta **Catatan Admin** dapat dipantau di menu **Peminjaman Saya**. Pengajuan berstatus Pending dapat dibatalkan langsung oleh peminjam.
RULES;

        // B. Fakta Auditorium Aktif
        $audLines = ["[DAFTAR AUDITORIUM AKTIF]"];
        if ($auditoriums->isEmpty()) {
            $audLines[] = "- Belum ada auditorium aktif.";
        } else {
            foreach ($auditoriums as $aud) {
                $facilities = is_array($aud->facilities)
                    ? implode(', ', $aud->facilities)
                    : ($aud->facilities ?: 'Informasi menyusul');
                $cap = $aud->capacity ? "{$aud->capacity} orang" : 'Belum diisi';
                $loc = $this->formatAuditoriumLocation($aud);
                $hours = $aud->operational_hours ?: '07:00 - 17:00';
                $desc = $aud->description ?: '-';

                $audLines[] = "- ID: {$aud->id} | Nama: {$aud->name} | Lokasi: {$loc} | Jam Operasional: {$hours} | Kapasitas: {$cap} | Fasilitas: {$facilities} | Deskripsi: {$desc}";
            }
        }
        $sections[] = implode("\n", $audLines);

        // C. Fakta Konten Informasi (Alur, SOP, FAQ, Kontak)
        $contents = SiteContent::all();
        if ($contents->isNotEmpty()) {
            $contentLines = ["[INFORMASI PANDUAN, SOP, ALUR & KONTAK]"];
            foreach ($contents as $item) {
                $bodyClean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $item->body)));
                $contentLines[] = "- [{$item->key}] {$item->title}: {$bodyClean}";
            }
            $sections[] = implode("\n", $contentLines);
        }

        // D. Fakta Jadwal Terpakai (seluruh jadwal mendatang dari hari ini)
        if (Schema::hasTable('bookings')) {
            $dateCol = Schema::hasColumn('bookings', 'booking_date') ? 'booking_date' : 'start_date';
            $sessionCol = Schema::hasColumn('bookings', 'session') ? 'session' : null;

            $upcoming = DB::table('bookings')
                ->whereDate($dateCol, '>=', now()->toDateString())
                ->whereIn('status', ['pending', 'approved', 'menunggu', 'disetujui'])
                ->orderBy($dateCol)
                ->limit(60)
                ->get();

            $bookLines = ["[JADWAL YANG SUDAH TERISI / DIBOOKING]"];
            if ($upcoming->isEmpty()) {
                $bookLines[] = "- Belum ada jadwal yang terisi mulai hari ini (semua tanggal masih kosong).";
            } else {
                $audMap = $auditoriums->pluck('name', 'id');
                foreach ($upcoming as $b) {
                    $rName = $audMap[$b->auditorium_id] ?? "Auditorium #{$b->auditorium_id}";
                    $sesi = $sessionCol && !empty($b->{$sessionCol}) ? strtoupper($b->{$sessionCol}) : 'FULL DAY';
                    $bookLines[] = "- Tanggal {$b->{$dateCol}} | {$rName} | Sesi: {$sesi} (Status: {$b->status})";
                }
            }
            $sections[] = implode("\n", $bookLines);
        }

        return implode("\n\n", $sections);
    }

    /**
     * Menambahkan tombol cepat (Cek Jadwal) secara otomatis jika jawaban AI menyebut nama auditorium.
     */
    private function buildSmartQuickReplies(string $userQuestion, string $aiReply, Collection $auditoriums): array
    {
        $combined = strtolower($userQuestion . ' ' . $aiReply);
        $replies = [];

        foreach ($auditoriums as $aud) {
            if (str_contains($combined, strtolower($aud->name))) {
                $replies[] = [
                    'label' => "Cek Jadwal {$aud->name}",
                    'action' => 'ask_date',
                    'auditorium_id' => $aud->id,
                    'auditorium_name' => $aud->name,
                ];
            }
        }

        if (empty($replies)) {
            return $this->defaultQuickReplies();
        }

        $replies[] = ['label' => 'Menu Utama', 'message' => 'menu'];
        return array_slice($replies, 0, 4);
    }

    private function handleCheckAvailability(int $audId, string $date)
    {
        $room = Auditorium::find($audId);

        if (!$room || !$date) {
            return response()->json([
                'reply' => 'Data auditorium atau tanggal belum lengkap. Silakan pilih ulang.',
                'quick_replies' => [
                    ['label' => 'Rekomendasi Ruangan', 'action' => 'recommend_room'],
                ],
            ]);
        }

        $bookedSessions = $this->getBookedSessions($audId, $date);
        $isFullDayBlocked = in_array('full_day', $bookedSessions)
            || (in_array('pagi', $bookedSessions) && in_array('siang', $bookedSessions));

        $formattedDate = date('d M Y', strtotime($date));
        $bookingUrl = $this->resolveBookingUrl($room->id, $date);

        $sessionTimes = config('booking_sessions.sessions', []);
        $lines = ["Status ketersediaan **{$room->name}** pada **{$formattedDate}**:"];

        if (isset($sessionTimes['pagi'])) {
            $pagiStatus = ($isFullDayBlocked || in_array('pagi', $bookedSessions)) ? '❌ Terisi' : '✅ Tersedia';
            $lines[] = "• {$sessionTimes['pagi']['label']} ({$sessionTimes['pagi']['start']} - {$sessionTimes['pagi']['end']}): **{$pagiStatus}**";
        }

        if (isset($sessionTimes['siang'])) {
            $siangStatus = ($isFullDayBlocked || in_array('siang', $bookedSessions)) ? '❌ Terisi' : '✅ Tersedia';
            $lines[] = "• {$sessionTimes['siang']['label']} ({$sessionTimes['siang']['start']} - {$sessionTimes['siang']['end']}): **{$siangStatus}**";
        }

        $fullStatus = (!empty($bookedSessions)) ? '❌ Tidak Tersedia' : '✅ Tersedia';
        $fullLabel  = $sessionTimes['full_day']['label'] ?? 'Full Day';
        $fullStart  = $sessionTimes['full_day']['start'] ?? '07:00';
        $fullEnd    = $sessionTimes['full_day']['end'] ?? ($room->operational_hours ? trim(explode('-', $room->operational_hours)[1] ?? '17:00') : '17:00');
        $lines[]    = "• {$fullLabel} ({$fullStart} - {$fullEnd}): **{$fullStatus}**";

        $quickReplies = [];
        if (!$isFullDayBlocked) {
            $quickReplies[] = [
                'label' => 'Ajukan Peminjaman Sekarang →',
                'redirect_url' => $bookingUrl,
            ];
        }
        $quickReplies[] = [
            'label' => 'Cek Tanggal Lain',
            'action' => 'ask_date',
            'auditorium_id' => $room->id,
            'auditorium_name' => $room->name,
        ];
        $quickReplies[] = ['label' => 'Menu Utama', 'message' => 'menu'];

        return response()->json([
            'reply' => implode("\n", $lines),
            'quick_replies' => $quickReplies,
        ]);
    }

    /**
     * Fallback aturan lokal jika Gemini API offline / belum dikonfigurasi / sapaan awal.
     */
    private function localRuleFallback(string $message, string $action, Collection $auditoriums, $explicitParticipants = null)
    {
        $matchedLocation = $this->detectLocationFilter($message, $auditoriums);

        preg_match('/(\d+)\s*(orang|peserta|tamu|mahasiswa|kursi|kapasitas)/i', $message, $matches);
        $participants = (int) ($explicitParticipants ?: ($matches[1] ?? 0));

        // 1. Rekomendasi berdasarkan jumlah peserta (+ opsional lokasi)
        if ($action === 'recommend_room' || $participants > 0) {
            $filtered = $auditoriums->filter(function ($room) use ($participants, $matchedLocation) {
                $fullLoc = strtolower($this->formatAuditoriumLocation($room));
                $fitCap = is_null($room->capacity) || (int) $room->capacity >= $participants;
                $fitLoc = !$matchedLocation || str_contains($fullLoc, $matchedLocation);
                return $fitCap && $fitLoc;
            })->sortBy('capacity')->values();

            if ($filtered->isEmpty()) {
                $locLabel = $matchedLocation ? " di area **" . ucwords($matchedLocation) . "**" : "";
                $maxRoom = $auditoriums->sortByDesc('capacity')->first();

                return response()->json([
                    'reply' => $maxRoom
                        ? "Belum ada auditorium aktif{$locLabel} yang memuat **{$participants} peserta**. Kapasitas terbesar saat ini adalah **{$maxRoom->name}** ({$maxRoom->capacity} orang — " . $this->formatAuditoriumLocation($maxRoom) . ")."
                        : "Belum ada data auditorium aktif yang memenuhi kapasitas {$participants} peserta.",
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }

            $locSuffix = $matchedLocation ? " di **" . ucwords($matchedLocation) . "**" : "";
            $lines = ["Berikut rekomendasi auditorium{$locSuffix} yang muat untuk **{$participants} peserta**:\n"];
            $quickReplies = [];

            foreach ($filtered as $room) {
                $cap = $room->capacity ? "{$room->capacity} orang" : 'Kapasitas fleksibel';
                $loc = $this->formatAuditoriumLocation($room);
                $lines[] = "• **{$room->name}** ({$cap} — {$loc})";

                $quickReplies[] = [
                    'label' => "Cek Jadwal {$room->name}",
                    'action' => 'ask_date',
                    'auditorium_id' => $room->id,
                    'auditorium_name' => $room->name,
                ];
            }

            return response()->json([
                'reply' => implode("\n", $lines),
                'quick_replies' => $quickReplies,
            ]);
        }

        // 2. Filter lokasi spesifik
        if ($matchedLocation) {
            $locRooms = $auditoriums->filter(
                fn ($aud) => str_contains(strtolower($this->formatAuditoriumLocation($aud)), $matchedLocation)
            )->values();

            $locTitle = ucwords($matchedLocation);

            if ($locRooms->isEmpty()) {
                return response()->json([
                    'reply' => "Saat ini belum ada auditorium aktif yang terdaftar di lokasi **{$locTitle}**.",
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }

            $lines = ["Berikut daftar auditorium yang berlokasi di **{$locTitle}** ({$locRooms->count()} ruangan):\n"];
            $quickReplies = [];

            foreach ($locRooms as $aud) {
                $cap = $aud->capacity ? "{$aud->capacity} orang" : 'Kapasitas fleksibel';
                $loc = $this->formatAuditoriumLocation($aud);
                $lines[] = "• **{$aud->name}**\n  Lokasi: {$loc} | Kapasitas: {$cap}";

                $quickReplies[] = [
                    'label' => "Cek Jadwal {$aud->name}",
                    'action' => 'ask_date',
                    'auditorium_id' => $aud->id,
                    'auditorium_name' => $aud->name,
                ];
            }

            $quickReplies[] = ['label' => 'Menu Utama', 'message' => 'menu'];

            return response()->json([
                'reply' => implode("\n", $lines),
                'quick_replies' => $quickReplies,
            ]);
        }

        // 3. Pencocokan nama auditorium spesifik
        $matchedAud = $this->findAuditoriumByKeyword($message, $auditoriums);
        if ($matchedAud) {
            $facilities = is_array($matchedAud->facilities)
                ? implode(', ', $matchedAud->facilities)
                : ($matchedAud->facilities ?: 'Informasi menyusul');
            $cap = $matchedAud->capacity ? "{$matchedAud->capacity} orang" : 'Belum ditentukan';
            $hours = $matchedAud->operational_hours ?: '07:00 - 17:00';

            return response()->json([
                'reply' => "**{$matchedAud->name}**\n"
                         . "• **Lokasi:** " . $this->formatAuditoriumLocation($matchedAud) . "\n"
                         . "• **Jam Operasional:** {$hours}\n"
                         . "• **Kapasitas:** {$cap}\n"
                         . "• **Fasilitas:** {$facilities}\n"
                         . "• **Deskripsi:** " . ($matchedAud->description ?: '-'),
                'quick_replies' => [
                    [
                        'label' => "Cek Jadwal {$matchedAud->name}",
                        'action' => 'ask_date',
                        'auditorium_id' => $matchedAud->id,
                        'auditorium_name' => $matchedAud->name,
                    ],
                    ['label' => 'Menu Utama', 'message' => 'menu'],
                ],
            ]);
        }

        // 4. Sapaan / Menu Utama
        if (in_array($message, ['halo', 'hai', 'hi', 'menu', 'mulai', 'start', 'p'])) {
            return response()->json([
                'reply' => "Halo! Saya **Asisten SIPADU**. Silakan tanyakan informasi auditorium, lokasi kampus (Limo / Pondok Labu), kapasitas peserta, syarat peminjaman, atau cek jadwal.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        // 5. Konten SOP / Alur / Kontak dari DB
        $contents = SiteContent::all()->keyBy('key');
        if (str_contains($message, 'alur') || str_contains($message, 'cara pinjam')) {
            $item = $contents->get('alur');
            return response()->json([
                'reply' => $item ? "**{$item->title}**\n\n{$item->body}" : "Alur pengajuan: 1) Lengkapi profil di Pengaturan, 2) Pilih auditorium & tanggal, 3) Isi 5 langkah formulir & unggah dokumen, 4) Pantau verifikasi di menu Peminjaman Saya.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if (str_contains($message, 'sop') || str_contains($message, 'syarat')) {
            $item = $contents->get('sop');
            return response()->json([
                'reply' => $item ? "**{$item->title}**\n\n{$item->body}" : "Pastikan profil akun sudah lengkap, pengajuan sesuai jam operasional kampus, dan melampirkan surat permohonan serta proposal kegiatan.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        // 6. Default daftar semua auditorium
        $list = ["Daftar Auditorium Aktif di SIPADU:\n"];
        foreach ($auditoriums as $aud) {
            $cap = $aud->capacity ? "{$aud->capacity} orang" : '-';
            $loc = $this->formatAuditoriumLocation($aud);
            $list[] = "• **{$aud->name}** ({$loc} — {$cap})";
        }

        return response()->json([
            'reply' => implode("\n", $list),
            'quick_replies' => $this->defaultQuickReplies(),
        ]);
    }

    private function detectLocationFilter(string $message, Collection $auditoriums): ?string
    {
        $knownAreas = ['pondok labu', 'limo', 'depok', 'jakarta selatan', 'cinere'];

        foreach ($auditoriums as $aud) {
            $loc = strtolower($this->formatAuditoriumLocation($aud));
            if ($loc !== '' && preg_match('/(?:kampus|-|–|—)\s*([a-z0-9\s]+)$/i', $loc, $m)) {
                $area = trim(strtolower($m[1]));
                if ($area !== '' && !in_array($area, $knownAreas, true)) {
                    $knownAreas[] = $area;
                }
            }
        }

        usort($knownAreas, fn ($a, $b) => strlen($b) <=> strlen($a));

        foreach ($knownAreas as $area) {
            if (str_contains($message, $area)) {
                return $area;
            }
        }

        return null;
    }

    private function findAuditoriumByKeyword(string $message, Collection $auditoriums): ?Auditorium
    {
        $stopWords = ['auditorium', 'gedung', 'gd', 'dr', 'prof', 'ruang', 'aula', 'dan', 'di', 'yang'];

        foreach ($auditoriums as $aud) {
            $fullName = strtolower((string) $aud->name);

            if (str_contains($message, $fullName)) {
                return $aud;
            }

            if (preg_match('/\(([^)]+)\)/', $fullName, $m)) {
                $abbr = trim($m[1]);
                if ($abbr !== '' && preg_match('/\b' . preg_quote($abbr, '/') . '\b/i', $message)) {
                    return $aud;
                }
            }

            $cleanName = preg_replace('/[^a-z0-9\s]/', ' ', $fullName);
            $tokens = array_filter(explode(' ', $cleanName), fn ($w) => strlen($w) >= 4 && !in_array($w, $stopWords, true));

            foreach ($tokens as $token) {
                if (preg_match('/\b' . preg_quote($token, '/') . '\b/i', $message)) {
                    return $aud;
                }
            }
        }

        return null;
    }

    private function defaultQuickReplies(): array
    {
        return [
            ['label' => 'Cari Ruangan & Cek Jadwal', 'action' => 'recommend_room'],
            ['label' => 'Auditorium di Limo', 'message' => 'Auditorium apa saja yang ada di Limo?'],
            ['label' => 'Auditorium di Pondok Labu', 'message' => 'Auditorium apa saja yang ada di Pondok Labu?'],
            ['label' => 'Alur Pengajuan', 'message' => 'Bagaimana alur pengajuan peminjaman auditorium?'],
            ['label' => 'SOP & Syarat', 'message' => 'Apa saja SOP dan syarat peminjaman?'],
        ];
    }

    private function getBookedSessions(int $auditoriumId, string $date): array
    {
        if (!Schema::hasTable('bookings')) {
            return [];
        }

        $dateCol = Schema::hasColumn('bookings', 'booking_date') ? 'booking_date' : 'start_date';
        $sessionCol = Schema::hasColumn('bookings', 'session') ? 'session' : null;

        $query = DB::table('bookings')
            ->where('auditorium_id', $auditoriumId)
            ->whereDate($dateCol, $date)
            ->whereIn('status', ['pending', 'approved', 'menunggu', 'disetujui']);

        if ($sessionCol) {
            return $query->pluck($sessionCol)->map(fn ($s) => strtolower((string) $s))->toArray();
        }

        return $query->exists() ? ['full_day'] : [];
    }

    private function resolveBookingUrl(int $auditoriumId, string $date): string
    {
        $params = ['auditorium_id' => $auditoriumId, 'date' => $date];
        $role = Auth::check() ? (Auth::user()->role ?? null) : null;

        if ($role === 'pegawai') {
            return route('pegawai.booking.create', $params);
        }

        if ($role === 'mahasiswa') {
            return route('borrower.booking.create', $params);
        }

        if ($role === 'admin') {
            return route('admin.bookings');
        }

        return route('login');
    }
}
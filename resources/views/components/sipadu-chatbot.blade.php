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
        justify-content: center;
        gap: 0;
        padding: 6px;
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
        0% {
            transform: scale(.92);
            opacity: .85;
        }

        75% {
            transform: scale(1.22);
            opacity: 0;
        }

        100% {
            transform: scale(1.22);
            opacity: 0;
        }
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

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-3.5px);
        }
    }

    @keyframes sipaduRobotBounce {
        0% {
            transform: translateY(0) scale(1.03);
        }

        100% {
            transform: translateY(-4px) scale(1.08);
        }
    }

    @keyframes sipaduHeadTilt {

        0%,
        100% {
            transform: rotate(0deg);
        }

        25% {
            transform: rotate(-6deg);
        }

        75% {
            transform: rotate(6deg);
        }
    }

    @keyframes sipaduHeadThink {
        0% {
            transform: rotate(-8deg) translateY(-1px);
        }

        100% {
            transform: rotate(8deg) translateY(-1px);
        }
    }

    @keyframes sipaduArmWaveIdle {

        0%,
        55%,
        100% {
            transform: rotate(0deg);
        }

        65% {
            transform: rotate(-32deg);
        }

        75% {
            transform: rotate(10deg);
        }

        85% {
            transform: rotate(-28deg);
        }

        93% {
            transform: rotate(6deg);
        }
    }

    @keyframes sipaduArmWaveActive {
        0% {
            transform: rotate(-38deg);
        }

        100% {
            transform: rotate(14deg);
        }
    }

    @keyframes sipaduEyeLook {

        0%,
        40%,
        100% {
            transform: translateX(0);
        }

        48%,
        58% {
            transform: translateX(-1.5px);
        }

        68%,
        78% {
            transform: translateX(1.5px);
        }
    }

    @keyframes sipaduEyeScan {
        0% {
            transform: translateX(-2px);
        }

        100% {
            transform: translateX(2px);
        }
    }

    @keyframes sipaduRobotBlink {

        0%,
        44%,
        49%,
        92%,
        100% {
            transform: scaleY(1);
        }

        46.5%,
        94.5% {
            transform: scaleY(0.1);
        }
    }

    @keyframes sipaduAntennaPulse {

        0%,
        100% {
            opacity: 1;
            transform: scale(1);
        }

        50% {
            opacity: .6;
            transform: scale(1.38);
        }
    }

    @keyframes sipaduAntennaFast {
        from {
            transform: scale(0.95);
            opacity: .75;
        }

        to {
            transform: scale(1.5);
            opacity: 1;
        }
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
        from {
            opacity: 0;
            transform: translateY(10px) scale(.97);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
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
        max-width: 90%;
        padding: 12px 15px;
        border-radius: 14px;
        font-size: 12.8px;
        line-height: 1.56;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: normal;
        animation: sipaduMsgIn .2s ease-out;
    }

    @keyframes sipaduMsgIn {
        from {
            opacity: 0;
            transform: translateY(6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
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

    .sipadu-msg p {
        margin: 0 0 8px;
    }

    .sipadu-msg p:last-child {
        margin-bottom: 0;
    }

    .sipadu-msg ul,
    .sipadu-msg ol {
        margin: 5px 0 8px;
        padding-left: 20px;
    }

    .sipadu-msg ol {
        list-style-type: decimal;
    }

    .sipadu-msg ul {
        list-style-type: disc;
    }

    .sipadu-msg li {
        margin: 4px 0;
    }

    .sipadu-msg li .sipadu-li-sub {
        display: block;
        margin-top: 2px;
        color: #2f5441;
    }

    .sipadu-msg strong {
        font-weight: 800;
    }

    .sipadu-msg h4 {
        margin: 2px 0 7px;
        font-size: 1em;
        line-height: 1.45;
        font-weight: 800;
    }

    .sipadu-msg code {
        padding: 1px 4px;
        border-radius: 4px;
        background: rgba(35, 124, 77, .09);
        font-family: monospace;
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

    .sipadu-typing span:nth-child(2) {
        animation-delay: .18s;
    }

    .sipadu-typing span:nth-child(3) {
        animation-delay: .36s;
    }

    @keyframes sipaduTypingBounce {

        0%,
        80%,
        100% {
            transform: translateY(0);
            opacity: .45;
        }

        40% {
            transform: translateY(-4px);
            opacity: 1;
        }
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

    .sipadu-bot-send:disabled {
        opacity: .55;
        cursor: wait;
    }

    .sipadu-bot-launcher-label {
        padding: 0 14px 0 10px;
        white-space: nowrap;
    }

    /* LAYAR KECIL: hanya robot; teks muncul (melebar halus) setelah diketuk */
    @media (max-width: 768px) {
        .sipadu-bot-launcher {
            position: relative;
            z-index: 2;
            /* tombol tetap di atas panel chat */
            -webkit-tap-highlight-color: transparent;
        }

        .sipadu-bot-launcher-label {
            display: inline-block;
            max-width: 0;
            padding: 0;
            opacity: 0;
            overflow: hidden;
            transition: max-width .28s cubic-bezier(0.22, 1, 0.36, 1), padding .28s cubic-bezier(0.22, 1, 0.36, 1), opacity .2s ease;
        }

        .sipadu-bot-launcher.is-expanded .sipadu-bot-launcher-label {
            max-width: 160px;
            padding: 0 14px 0 10px;
            opacity: 1;
        }

        /* PANEL CHAT = bottom sheet. Ia keluar dari alur dock (position: fixed) sehingga tombol robot
           tidak bergeser/melompat saat panel dibuka. Panel selalu ter-render lalu di-fade & di-slide
           (bukan display:none -> flex) supaya animasinya mulus, baik saat dibuka maupun ditutup. */
        .sipadu-bot-window,
        .sipadu-bot-window.is-open {
            display: flex;
            position: fixed;
            left: 16px;
            right: 16px;
            top: auto;
            bottom: calc(env(safe-area-inset-bottom, 0px) + 88px);
            width: auto;
            max-width: 420px;
            margin-left: auto;
            margin-right: auto;
            height: min(500px, calc(100vh - 116px));
            height: min(500px, calc(100dvh - 116px - env(safe-area-inset-bottom, 0px)));
            max-height: none;
            animation: none;
            transform-origin: bottom center;
            will-change: transform, opacity;
        }

        .sipadu-bot-window {
            visibility: hidden;
            opacity: 0;
            pointer-events: none;
            transform: translateY(28px) scale(.97);
            transition:
                opacity .2s ease,
                transform .3s cubic-bezier(0.22, 1, 0.36, 1),
                visibility 0s linear .3s;
        }

        .sipadu-bot-window.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
            transform: translateY(0) scale(1);
            transition-delay: 0s;
        }

        /* Di layar kecil panel tidak digeser; hanya tombol robot yang bisa diseret. */
        .sipadu-bot-header {
            cursor: default;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .sipadu-bot-window,
        .sipadu-bot-launcher-label {
            transition: none !important;
        }
    }

    @media (max-width: 480px) {
        .sipadu-bot-dock {
            right: 16px;
            bottom: 16px;
        }

        .sipadu-bot-launcher {
            padding: 5px;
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
                            <path d="M27 21L31.5 16.5" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" />
                            <circle cx="31.8" cy="16.2" r="1.8" fill="#86efac" />
                        </g>
                        <g class="sipadu-robot-head">
                            <line x1="16" y1="3" x2="16" y2="8" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round" />
                            <circle class="sipadu-robot-antenna-dot" cx="16" cy="3" r="2.4" fill="#86efac" />
                            <rect x="3.5" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac" />
                            <rect x="26" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac" />
                            <rect x="6" y="8" width="20" height="16" rx="6" fill="#ffffff" />
                            <rect x="8.8" y="11.8" width="14.4" height="8.4" rx="3.8" fill="#163626" />
                            <g class="sipadu-robot-eyes">
                                <circle class="sipadu-robot-eye" cx="12.8" cy="15.5" r="1.8" fill="#86efac" />
                                <circle class="sipadu-robot-eye" cx="19.2" cy="15.5" r="1.8" fill="#86efac" />
                                <path d="M14.3 18.2Q16 19.4 17.7 18.2" stroke="#86efac" stroke-width="1.3" stroke-linecap="round" fill="none" />
                            </g>
                        </g>
                        <path d="M11 26.5H21" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" />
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

        <form class="sipadu-bot-input-bar" id="sipaduBotForm" autocomplete="off">
            <input type="text" id="sipaduBotInput" placeholder="Tulis pertanyaan, misalnya: 200 peserta di Limo" aria-label="Tulis pertanyaan untuk Asisten SIPADU" maxlength="2000" autocomplete="off">
            <button type="submit" class="sipadu-bot-send">Kirim</button>
        </form>
    </div>

    {{-- TOMBOL ROBOT INTERAKTIF --}}
    <button type="button" class="sipadu-bot-launcher" id="sipaduBotLauncher" aria-label="Buka Asisten SIPADU" title="Klik untuk membuka, atau geser ke pinggir kiri/kanan layar">
        <span class="sipadu-bot-launcher-icon">
            <svg class="sipadu-robot-svg" viewBox="0 0 34 34" fill="none" aria-hidden="true">
                <g class="sipadu-robot-arm">
                    <path d="M27 21L31.5 16.5" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" />
                    <circle cx="31.8" cy="16.2" r="1.8" fill="#86efac" />
                </g>
                <g class="sipadu-robot-head">
                    <line x1="16" y1="3" x2="16" y2="8" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round" />
                    <circle class="sipadu-robot-antenna-dot" cx="16" cy="3" r="2.4" fill="#86efac" />
                    <rect x="3.5" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac" />
                    <rect x="26" y="13.5" width="2.5" height="5" rx="1.2" fill="#86efac" />
                    <rect x="6" y="8" width="20" height="16" rx="6" fill="#ffffff" />
                    <rect x="8.8" y="11.8" width="14.4" height="8.4" rx="3.8" fill="#163626" />
                    <g class="sipadu-robot-eyes">
                        <circle class="sipadu-robot-eye" cx="12.8" cy="15.5" r="1.8" fill="#86efac" />
                        <circle class="sipadu-robot-eye" cx="19.2" cy="15.5" r="1.8" fill="#86efac" />
                        <path d="M14.3 18.2Q16 19.4 17.7 18.2" stroke="#86efac" stroke-width="1.3" stroke-linecap="round" fill="none" />
                    </g>
                </g>
                <path d="M11 26.5H21" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" />
            </svg>
        </span>
        <span class="sipadu-bot-launcher-label">Tanya Sipadu</span>
    </button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const dock = document.getElementById('sipaduBotDock');
        const launcher = document.getElementById('sipaduBotLauncher');
        const win = document.getElementById('sipaduBotWindow');
        const headerHandle = document.getElementById('sipaduBotHeader');
        const closeBtn = document.getElementById('sipaduBotClose');
        const resetBtn = document.getElementById('sipaduBotReset');
        const statusText = document.getElementById('sipaduBotStatus');
        const messagesBox = document.getElementById('sipaduBotMessages');
        const form = document.getElementById('sipaduBotForm');
        const input = document.getElementById('sipaduBotInput');
        const endpoint = "{{ route('chatbot.reply', [], false) }}";
        const csrfToken = "{{ csrf_token() }}";

        const STORAGE_KEY_HISTORY = 'sipadu_bot_history_v3';
        const STORAGE_KEY_OPEN = 'sipadu_bot_open_v2';
        const STORAGE_KEY_DOCK = 'sipadu_bot_dock_state_v1';
        const MIN_ADVANCE_DAYS = 7;

        const EDGE_MARGIN = window.innerWidth <= 480 ? 16 : 24;

        function getMinAllowedDateStr() {
            const minDate = new Date();
            minDate.setHours(0, 0, 0, 0);
            minDate.setDate(minDate.getDate() + MIN_ADVANCE_DAYS);
            return [
                minDate.getFullYear(),
                String(minDate.getMonth() + 1).padStart(2, '0'),
                String(minDate.getDate()).padStart(2, '0')
            ].join('-');
        }

        /* ==========================================================
           SATU KONTAINER DOCK: MENYATUKAN KOTAK CHAT & TOMBOL ROBOT
           ========================================================== */
        function clampDockPosition(left, top) {
            const maxLeft = Math.max(EDGE_MARGIN, window.innerWidth - dock.offsetWidth - EDGE_MARGIN);
            const maxTop = Math.max(EDGE_MARGIN, window.innerHeight - dock.offsetHeight - EDGE_MARGIN);
            return {
                left: Math.min(Math.max(EDGE_MARGIN, left), maxLeft),
                top: Math.min(Math.max(EDGE_MARGIN, top), maxTop),
            };
        }

        function updateDockOrientation(centerX, centerY) {
            const isLeft = centerX < (window.innerWidth / 2);
            const isTop = centerY < (window.innerHeight * 0.35);
            dock.classList.toggle('is-left', isLeft);
            dock.classList.toggle('is-top', isTop);
        }

        function snapDockToEdge(animate = true) {
            const rect = dock.getBoundingClientRect();
            const centerX = rect.left + (rect.width / 2);
            const centerY = rect.top + (rect.height / 2);
            const isLeft = centerX < (window.innerWidth / 2);

            updateDockOrientation(centerX, centerY);

            const updatedRect = dock.getBoundingClientRect();
            const targetLeft = isLeft ?
                EDGE_MARGIN :
                Math.max(EDGE_MARGIN, window.innerWidth - updatedRect.width - EDGE_MARGIN);
            const targetTop = clampDockPosition(targetLeft, updatedRect.top).top;

            dock.classList.toggle('is-snapping', animate);
            dock.style.right = 'auto';
            dock.style.bottom = 'auto';
            dock.style.left = targetLeft + 'px';
            dock.style.top = targetTop + 'px';

            if (animate) {
                setTimeout(() => dock.classList.remove('is-snapping'), 300);
            }

            try {
                sessionStorage.setItem(STORAGE_KEY_DOCK, JSON.stringify({
                    side: isLeft ? 'left' : 'right',
                    topRatio: targetTop / Math.max(1, window.innerHeight),
                }));
            } catch (e) {}
        }

        function applySavedDockState() {
            try {
                const raw = sessionStorage.getItem(STORAGE_KEY_DOCK);
                if (!raw) return;
                const state = JSON.parse(raw);
                if (!state) return;

                const isLeft = state.side === 'left';
                dock.classList.toggle('is-left', isLeft);

                const desiredTop = (typeof state.topRatio === 'number') ?
                    state.topRatio * window.innerHeight :
                    (window.innerHeight - dock.offsetHeight - EDGE_MARGIN);

                updateDockOrientation(isLeft ? 0 : window.innerWidth, desiredTop + dock.offsetHeight / 2);

                const targetLeft = isLeft ?
                    EDGE_MARGIN :
                    Math.max(EDGE_MARGIN, window.innerWidth - dock.offsetWidth - EDGE_MARGIN);
                const clamped = clampDockPosition(targetLeft, desiredTop);

                dock.style.right = 'auto';
                dock.style.bottom = 'auto';
                dock.style.left = clamped.left + 'px';
                dock.style.top = clamped.top + 'px';
            } catch (e) {}
        }

        function attachDockDrag(handleEl, onClickCallback) {
            let isPointerDown = false;
            let hasMoved = false;
            let startX = 0;
            let startY = 0;
            let origLeft = 0;
            let origTop = 0;

            handleEl.addEventListener('pointerdown', function(e) {
                if (e.button !== 0 && e.pointerType === 'mouse') return;
                if (e.target.closest('button, a, input') && handleEl !== launcher) return;
                // Layar kecil: panel berupa bottom sheet tetap, header tidak untuk menyeret.
                if (handleEl === headerHandle && smallScreen.matches) return;

                isPointerDown = true;
                hasMoved = false;
                startX = e.clientX;
                startY = e.clientY;

                const rect = dock.getBoundingClientRect();
                origLeft = rect.left;
                origTop = rect.top;

                dock.classList.remove('is-snapping');
                handleEl.setPointerCapture(e.pointerId);
            });

            handleEl.addEventListener('pointermove', function(e) {
                if (!isPointerDown) return;
                const dx = e.clientX - startX;
                const dy = e.clientY - startY;

                if (!hasMoved && Math.hypot(dx, dy) > 5) {
                    hasMoved = true;
                    dock.classList.add('is-dragging');
                    dock.style.right = 'auto';
                    dock.style.bottom = 'auto';
                }

                if (hasMoved) {
                    const clamped = clampDockPosition(origLeft + dx, origTop + dy);
                    dock.style.left = clamped.left + 'px';
                    dock.style.top = clamped.top + 'px';
                }
            });

            function finishDrag(e) {
                if (!isPointerDown) return;
                isPointerDown = false;
                dock.classList.remove('is-dragging');

                try {
                    handleEl.releasePointerCapture(e.pointerId);
                } catch (err) {}

                if (hasMoved) {
                    snapDockToEdge(true);
                } else if (typeof onClickCallback === 'function') {
                    onClickCallback();
                }
            }

            handleEl.addEventListener('pointerup', finishDrag);
            handleEl.addEventListener('pointercancel', finishDrag);
        }

        /* Layar kecil: satu ketukan langsung membuka panel chat, dan tulisan "Tanya Sipadu"
           tampil selama panel terbuka (hilang lagi saat panel ditutup). */
        const smallScreen = window.matchMedia('(max-width: 768px)');

        // Selama label melebar/menyempit (transisi CSS), jaga dock tetap menempel di tepi layar
        // frame demi frame agar tombol tidak keluar layar lalu melompat di akhir.
        function keepDockOnEdge(durationMs) {
            const startedAt = performance.now();
            (function step(now) {
                if (dock.style.left) {
                    const isLeft = dock.classList.contains('is-left');
                    const width = dock.getBoundingClientRect().width;
                    const target = isLeft ?
                        EDGE_MARGIN :
                        Math.max(EDGE_MARGIN, window.innerWidth - width - EDGE_MARGIN);
                    dock.style.left = target + 'px';
                }
                if (now - startedAt < durationMs) requestAnimationFrame(step);
            })(startedAt);
        }

        function setLauncherExpanded(expanded) {
            if (launcher.classList.contains('is-expanded') === expanded) return;
            launcher.classList.toggle('is-expanded', expanded);
            if (dock.style.left) {
                keepDockOnEdge(340);
                setTimeout(() => snapDockToEdge(false), 360);
            }
        }

        function syncLauncherLabel() {
            setLauncherExpanded(smallScreen.matches && win.classList.contains('is-open'));
        }

        // Label mengikuti status panel apa pun cara bukanya (ketuk robot, tombol tutup, dll.)
        new MutationObserver(syncLauncherLabel).observe(win, {
            attributes: true,
            attributeFilter: ['class']
        });
        if (smallScreen.addEventListener) smallScreen.addEventListener('change', syncLauncherLabel);

        syncLauncherLabel();

        attachDockDrag(launcher, () => {
            toggleChat();
        });
        attachDockDrag(headerHandle, null);

        window.addEventListener('resize', function() {
            if (dock.style.left) {
                snapDockToEdge(false);
            }
        });

        /* ==========================================================
           LOGIKA CHATBOT
           ========================================================== */
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>\"']/g, char => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [char]));
        }

        function formatChatText(value) {
            const lines = escapeHtml(value).replace(/\r/g, '').split('\n');
            const output = [];
            let listType = null;
            let liOpen = false;
            let olCounter = 0;

            const closeLi = () => {
                if (liOpen) {
                    output.push('</li>');
                    liOpen = false;
                }
            };

            const closeList = () => {
                closeLi();
                if (listType) {
                    output.push(`</${listType}>`);
                    listType = null;
                    olCounter = 0;
                }
            };

            const inline = line => line
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/(^|[\s(])\*(?!\s)([^*]+?)\*(?=[\s).,!?:;]|$)/g, '$1<em>$2</em>')
                .replace(/`([^`]+)`/g, '<code>$1</code>');

            const getListItem = line => {
                const numbered = line.match(/^\s*(\d+)[.)]\s+(.+)$/);
                if (numbered) return {
                    type: 'ol',
                    num: parseInt(numbered[1], 10),
                    content: numbered[2]
                };
                const bullet = line.match(/^\s*[-•*]\s+(.+)$/);
                if (bullet) return {
                    type: 'ul',
                    content: bullet[1]
                };
                return null;
            };

            for (let i = 0; i < lines.length; i++) {
                const rawLine = lines[i].trim();

                if (!rawLine) {
                    let next = i + 1;
                    while (next < lines.length && !lines[next].trim()) next++;
                    const nextLine = next < lines.length ? lines[next].trim() : '';
                    const nextItem = nextLine ? getListItem(nextLine) : null;

                    if (listType === 'ol' && nextLine && !nextLine.match(/^#{1,3}\s+/)) {
                        if (nextItem && nextItem.type === 'ol') continue;
                        if (!nextItem && liOpen) continue;
                    }
                    if (listType && nextItem && nextItem.type === listType) continue;

                    closeList();
                    continue;
                }

                const item = getListItem(rawLine);
                if (item) {
                    if (listType !== item.type) {
                        closeList();
                        if (item.type === 'ol') {
                            olCounter = item.num > 1 ? item.num : 1;
                            output.push(olCounter > 1 ? `<ol start="${olCounter}">` : '<ol>');
                        } else {
                            output.push('<ul>');
                        }
                        listType = item.type;
                    } else {
                        closeLi();
                        if (item.type === 'ol') olCounter++;
                    }
                    output.push(`<li>${inline(item.content)}`);
                    liOpen = true;
                    continue;
                }

                const heading = rawLine.match(/^#{1,3}\s+(.+)$/);
                if (heading) {
                    closeList();
                    output.push(`<h4>${inline(heading[1])}</h4>`);
                    continue;
                }

                if (listType === 'ol' && liOpen) {
                    output.push(`<span class="sipadu-li-sub">${inline(rawLine)}</span>`);
                    continue;
                }

                closeList();
                output.push(`<p>${inline(rawLine)}</p>`);
            }

            closeList();
            return output.join('');
        }

        function saveHistory() {
            try {
                sessionStorage.setItem(STORAGE_KEY_HISTORY, messagesBox.innerHTML);
            } catch (e) {}
        }

        function setThinkingState(isThinking) {
            win.classList.toggle('is-thinking', isThinking);
            if (statusText) {
                statusText.textContent = isThinking ? '● Sedang mengetik...' : '● Siap membantu Anda';
            }

            const existingTyping = messagesBox.querySelector('.sipadu-typing');
            if (isThinking && !existingTyping) {
                const typing = document.createElement('div');
                typing.className = 'sipadu-typing';
                typing.innerHTML = '<span></span><span></span><span></span>';
                messagesBox.appendChild(typing);
                messagesBox.scrollTop = messagesBox.scrollHeight;
            } else if (!isThinking && existingTyping) {
                existingTyping.remove();
            }
        }

        function appendMessage(text, sender = 'bot') {
            const div = document.createElement('div');
            div.className = 'sipadu-msg ' + sender;
            div.innerHTML = formatChatText(text);
            messagesBox.appendChild(div);
            messagesBox.scrollTop = messagesBox.scrollHeight;
            saveHistory();
        }

        function appendQuickReplies(replies) {
            if (!Array.isArray(replies) || replies.length === 0) return;
            const wrap = document.createElement('div');
            wrap.className = 'sipadu-chips';

            replies.forEach(item => {
                if (item.redirect_url) {
                    const link = document.createElement('a');
                    link.className = 'sipadu-chip';
                    link.href = item.redirect_url;
                    link.textContent = item.label;
                    wrap.appendChild(link);
                    return;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sipadu-chip';
                btn.textContent = item.label;
                btn.dataset.payload = JSON.stringify(item);
                wrap.appendChild(btn);
            });

            messagesBox.appendChild(wrap);
            messagesBox.scrollTop = messagesBox.scrollHeight;
            saveHistory();
        }

        function appendDatePicker(audId, audName, minDateFromServer = null) {
            const card = document.createElement('div');
            card.className = 'sipadu-date-card';
            card.dataset.audId = audId || '';
            card.dataset.audName = audName || 'Auditorium';

            const dateInput = document.createElement('input');
            dateInput.type = 'date';
            const effectiveMin = minDateFromServer || getMinAllowedDateStr();
            dateInput.min = effectiveMin;
            dateInput.value = effectiveMin;

            const checkBtn = document.createElement('button');
            checkBtn.type = 'button';
            checkBtn.className = 'sipadu-date-check-btn';
            checkBtn.textContent = 'Cek Jadwal';

            card.appendChild(dateInput);
            card.appendChild(checkBtn);
            messagesBox.appendChild(card);
            messagesBox.scrollTop = messagesBox.scrollHeight;
            saveHistory();
        }

        messagesBox.addEventListener('click', function(e) {
            const chipBtn = e.target.closest('button.sipadu-chip');
            if (chipBtn && chipBtn.dataset.payload) {
                const item = JSON.parse(chipBtn.dataset.payload);
                appendMessage(item.label, 'user');
                sendBotPayload({
                    message: item.message || item.label,
                    action: item.action || '',
                    participants: item.participants || null,
                    auditorium_id: item.auditorium_id || null,
                    auditorium_name: item.auditorium_name || null,
                    content_key: item.content_key || null,
                });
                return;
            }

            const dateBtn = e.target.closest('.sipadu-date-check-btn');
            if (dateBtn) {
                const card = dateBtn.closest('.sipadu-date-card');
                const dateInput = card?.querySelector('input[type="date"]');
                if (!dateInput || !dateInput.value) {
                    dateInput?.focus();
                    return;
                }
                const minAllowed = dateInput.min || getMinAllowedDateStr();
                if (dateInput.value < minAllowed) {
                    dateInput.value = minAllowed;
                    dateInput.focus();
                    return;
                }
                appendMessage('Cek tanggal ' + dateInput.value, 'user');
                sendBotPayload({
                    action: 'check_availability',
                    auditorium_id: card.dataset.audId,
                    auditorium_name: card.dataset.audName,
                    date: dateInput.value,
                });
            }
        });

        let requestInProgress = false;

        async function sendBotPayload(payload) {
            if (requestInProgress) return;
            requestInProgress = true;
            if (form) {
                form.querySelector('button[type="submit"]')?.setAttribute('disabled', 'disabled');
                input?.setAttribute('disabled', 'disabled');
            }
            setThinkingState(true);
            try {
                const [res] = await Promise.all([
                    fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(payload),
                    }),
                    new Promise(resolve => setTimeout(resolve, 350))
                ]);

                const data = await res.json();
                if (!res.ok) {
                    const validationMessage = data.errors ?
                        Object.values(data.errors).flat().join(' ') :
                        '';
                    throw new Error(validationMessage || data.message || 'Permintaan tidak dapat diproses.');
                }
                setThinkingState(false);

                if (data.reply) appendMessage(data.reply, 'bot');
                if (data.show_date_picker) appendDatePicker(data.auditorium_id, data.auditorium_name, data.min_date || null);
                if (data.quick_replies) appendQuickReplies(data.quick_replies);
            } catch (err) {
                setThinkingState(false);
                appendMessage(err.message && err.message !== 'Failed to fetch' && err.message !== 'Load failed' ? err.message : 'Koneksi sedang terganggu. Periksa jaringan lalu coba kirim kembali.', 'bot');
            } finally {
                requestInProgress = false;
                if (form) {
                    form.querySelector('button[type="submit"]')?.removeAttribute('disabled');
                    input?.removeAttribute('disabled');
                }
            }
        }

        function resetConversation() {
            messagesBox.innerHTML = '';
            sessionStorage.removeItem(STORAGE_KEY_HISTORY);
            sendBotPayload({
                message: 'halo'
            });
        }

        function toggleChat(openState) {
            const shouldOpen = typeof openState === 'boolean' ? openState : !win.classList.contains('is-open');

            const prevLauncherRect = launcher.getBoundingClientRect();

            win.classList.toggle('is-open', shouldOpen);
            sessionStorage.setItem(STORAGE_KEY_OPEN, shouldOpen ? '1' : '0');

            // Layar kecil: panel position:fixed, tinggi dock tidak berubah -> tidak perlu menggeser dock.
            if (dock.style.left && !smallScreen.matches) {
                const newLauncherRect = launcher.getBoundingClientRect();
                const deltaY = prevLauncherRect.top - newLauncherRect.top;
                const currentTop = parseFloat(dock.style.top || '0') + deltaY;
                const clamped = clampDockPosition(parseFloat(dock.style.left), currentTop);
                dock.style.left = clamped.left + 'px';
                dock.style.top = clamped.top + 'px';
                snapDockToEdge(false);
            }

            if (shouldOpen) {
                if (messagesBox.innerHTML.trim() === '') {
                    sendBotPayload({
                        message: 'halo'
                    });
                }
                // Layar kecil: tunggu animasi panel selesai sebelum fokus, agar keyboard tidak
                // muncul di tengah animasi dan membuat layar tersentak.
                setTimeout(() => input.focus({
                    preventScroll: true
                }), smallScreen.matches ? 340 : 180);
            }
        }

        const savedHistory = sessionStorage.getItem(STORAGE_KEY_HISTORY);
        if (savedHistory) {
            messagesBox.innerHTML = savedHistory;
            messagesBox.querySelector('.sipadu-typing')?.remove();
            messagesBox.scrollTop = messagesBox.scrollHeight;
        }

        applySavedDockState();

        if (sessionStorage.getItem(STORAGE_KEY_OPEN) === '1') {
            // Pulihkan status terbuka tanpa animasi (transisi hanya untuk ketukan pengguna).
            win.style.transition = 'none';
            win.classList.add('is-open');
            void win.offsetWidth;
            requestAnimationFrame(() => {
                win.style.transition = '';
            });
            if (dock.style.left) {
                snapDockToEdge(false);
            }
        }

        closeBtn?.addEventListener('click', () => toggleChat(false));
        resetBtn?.addEventListener('click', resetConversation);

        form?.addEventListener('submit', function(e) {
            e.preventDefault();
            const text = (input.value || '').trim();
            if (!text) return;
            input.value = '';
            appendMessage(text, 'user');
            sendBotPayload({
                message: text
            });
        });
    });
</script>
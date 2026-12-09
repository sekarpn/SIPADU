<?php

namespace App\Http\Controllers;

use App\Models\Auditorium;
use App\Models\SiteContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ChatbotController extends Controller
{
    private const CAMPUS_LIMO = 'UPNVJ-Kampus Limo';
    private const CAMPUS_PONLAB = 'UPNVJ-Kampus Pondok Labu';
    private const MIN_ADVANCE_DAYS = 7;

    public function reply(Request $request)
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'string', 'max:40'],
            'content_key' => ['nullable', 'in:alur,sop,faq'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'auditorium_id' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $rawMessage = trim((string) ($validated['message'] ?? ''));
        $message    = mb_strtolower($rawMessage);
        $action     = (string) ($validated['action'] ?? '');

        $allAuditoriums    = Auditorium::orderByDesc('is_active')->orderBy('name')->get();
        $activeAuditoriums = $allAuditoriums->where('is_active', true)->values();

        // Input manual untuk cek jadwal (toleran typo pada kata 'cek/jadwal/tersedia' maupun nama auditorium)
        if ($rawMessage !== '' && $this->messageHasFuzzyKeyword($message, ['cek', 'lihat', 'jadwal', 'tersedia', 'ketersediaan', 'booking', 'kosong'])) {
            $matchedRoom = $this->findAuditoriumByKeyword($message, $allAuditoriums);
            $manualDate = null;
            if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $rawMessage, $dateMatch)) {
                try {
                    $manualDate = Carbon::createFromFormat('!Y-m-d', $dateMatch[1])->format('Y-m-d');
                } catch (\Throwable $e) {
                }
            } elseif (preg_match('/\b(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})\b/', $rawMessage, $dateMatch)) {
                try {
                    $manualDate = Carbon::createFromFormat('!d/m/Y', str_replace(['.', '-'], '/', $dateMatch[0]))->format('Y-m-d');
                } catch (\Throwable $e) {
                }
            }
            if ($matchedRoom && $manualDate) {
                if (!$matchedRoom->is_active) {
                    $reason = !empty($matchedRoom->deactivation_reason) ? " ({$matchedRoom->deactivation_reason})" : '';
                    return response()->json([
                        'reply' => "**{$matchedRoom->name}** saat ini berstatus **Nonaktif**{$reason}, sehingga belum dapat dipinjam atau dicek jadwalnya.",
                        'quick_replies' => $this->defaultQuickReplies(),
                    ]);
                }
                return $this->handleCheckAvailability($matchedRoom->id, $manualDate);
            }
        }

        // 1. AKSI INTERAKTIF UI (DATE PICKER & CEK JADWAL LANGSUNG — MINIMAL H-7 SEJAK HARI INI)
        if ($action === 'ask_date') {
            $room = Auditorium::find((int) $request->input('auditorium_id'));
            if (!$room) {
                return response()->json([
                    'reply' => 'Auditorium tidak ditemukan. Silakan pilih auditorium lain.',
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }
            if (!$room->is_active) {
                $reason = !empty($room->deactivation_reason) ? " ({$room->deactivation_reason})" : '';
                return response()->json([
                    'reply' => "**{$room->name}** saat ini berstatus **Nonaktif**{$reason}, sehingga tidak tersedia untuk peminjaman.",
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }

            $minDate = $this->minBookableDate();
            $minDateFormatted = $minDate->locale('id')->translatedFormat('d F Y');

            return response()->json([
                'reply' => "Silakan pilih tanggal rencana penggunaan untuk **{$room->name}** (minimal H-7 sebelum kegiatan):",
                'show_date_picker' => true,
                'min_date' => $minDate->format('Y-m-d'),
                'auditorium_id' => $room->id,
                'auditorium_name' => $room->name,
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
                'reply' => 'Berapa perkiraan jumlah peserta acara Anda? Ketik langsung (contoh: **"200 orang di Limo"**) atau pilih rentang di bawah ini:',
                'quick_replies' => [
                    ['label' => '≤ 100 Peserta', 'action' => 'recommend_room', 'participants' => 100],
                    ['label' => '101 - 250 Peserta', 'action' => 'recommend_room', 'participants' => 250],
                    ['label' => '> 250 Peserta', 'action' => 'recommend_room', 'participants' => 400],
                ],
            ]);
        }

        // Menu panduan memakai action khusus agar selalu mengambil konten yang tepat dari database,
        // tanpa diterjemahkan ulang oleh AI sebagai pertanyaan tentang auditorium.
        if ($action === 'show_content') {
            $contentKey = (string) $request->input('content_key', '');
            $contentTitles = [
                'alur' => 'Alur Pengajuan',
                'sop' => 'SOP & Syarat',
                'faq' => 'FAQ',
            ];

            if (isset($contentTitles[$contentKey])) {
                $content = SiteContent::where('key', $contentKey)->first();
                $fallback = [
                    'alur' => 'Informasi alur pengajuan belum tersedia di konten SIPADU.',
                    'sop' => 'Informasi SOP dan syarat belum tersedia di konten SIPADU.',
                    'faq' => 'Konten FAQ belum tersedia di SIPADU.',
                ];

                return response()->json([
                    'reply' => $content ? $this->formatSiteContent($content) : $fallback[$contentKey],
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }
        }

        // 2. PERTANYAAN NATURAL KE GEMINI AI DENGAN DETEKSI TYPO & FAKTA DATABASE TERKELOMPOK PER LOKASI KAMPUS
        $isGreeting = in_array($message, ['halo', 'hai', 'hi', 'menu', 'mulai', 'start', 'p', 'hallo', 'helo'], true);
        $apiKey = config('services.gemini.key');

        if (!$isGreeting && $rawMessage !== '' && !empty($apiKey)) {
            $aiResponse = $this->askAiWithDatabaseFacts(
                $rawMessage,
                $allAuditoriums,
                $activeAuditoriums,
                $request->input('participants')
            );

            if ($aiResponse !== null) {
                return response()->json($aiResponse);
            }
        }

        // 3. FALLBACK LOKAL DENGAN FUZZY TYPO DETECTION
        return $this->localRuleFallback($message, $action, $allAuditoriums, $activeAuditoriums, $request->input('participants'));
    }

    /**
     * Tanggal paling awal yang dapat dicek & diajukan peminjamannya (H+7 sejak hari ini).
     */
    private function minBookableDate(): Carbon
    {
        return now()->startOfDay()->addDays(self::MIN_ADVANCE_DAYS);
    }

    /**
     * Mengumpulkan fakta database real-time lalu meminta AI menjawab strictly berdasarkan fakta tersebut.
     */
    private function askAiWithDatabaseFacts(
        string $userQuestion,
        Collection $allAuditoriums,
        Collection $activeAuditoriums,
        $explicitParticipants = null
    ): ?array {
        $factsContext = $this->buildDatabaseFacts($allAuditoriums);
        $today = now()->locale('id')->translatedFormat('d F Y');
        $minDate = $this->minBookableDate();
        $minDateFormatted = $minDate->locale('id')->translatedFormat('d F Y');
        $minDateIso = $minDate->format('Y-m-d');

        $systemPrompt = <<<PROMPT
Anda adalah **Asisten SIPADU**, asisten informasi untuk Sistem Peminjaman Auditorium UPN Veteran Jakarta.
Tanggal hari ini: {$today}.
Tanggal paling awal yang dapat dicek/diajukan peminjamannya (aturan H-7 sebelum kegiatan berlangsung): {$minDateFormatted} ({$minDateIso}).

TUJUAN & DETEKSI TYPO:
Pahami kebutuhan pengguna dari kalimat bebas yang mereka ketik sendiri, meskipun terdapat **typo / salah ketik** (misalnya: "auditorum", "auditrium", "lmo", "limoo", "ponlb", "pondk labu", "bti", "wahdin", "jadwl", "syrat", "alr", "kapasits", "pesrta", huruf tertukar, huruf ganda, atau huruf hilang), bahasa santai, maupun singkatan ("ponlab" = UPNVJ-Kampus Pondok Labu, "limo" = UPNVJ-Kampus Limo).
Cocokkan kata yang typo tersebut ke istilah, lokasi kampus, atau nama auditorium yang paling mendekati di dalam FAKTA DATABASE SIPADU tanpa menyalahkan atau menegur pengguna atas typo-nya.

CARA MENJAWAB:
1. Identifikasi maksud pengguna terlebih dahulu (termasuk setelah mengoreksi typo secara mental), lalu jawab langsung sesuai fakta database. Jangan sekadar mengulang daftar menu atau quick reply.
2. Pengelompokan lokasi kampus auditorium di SIPADU ditentukan strictly oleh nilai kolom `location` pada database:
   - **UPNVJ-Kampus Limo** untuk area Limo.
   - **UPNVJ-Kampus Pondok Labu** untuk area Pondok Labu / Ponlab.
   JANGAN memindahkan atau mencampur auditorium antar lokasi tersebut.
3. Jika pengguna menanyakan auditorium di **Limo dan Pondok Labu** (keduanya), sajikan dalam dua kelompok jelas: **UPNVJ-Kampus Limo** dan **UPNVJ-Kampus Pondok Labu**, tampilkan semua auditorium di masing-masing lokasi (baik **Aktif** maupun **Nonaktif**).
4. Saat menyebutkan auditorium, WAJIB sertakan statusnya secara eksplisit (**Status: Aktif** atau **Status: Nonaktif**, beserta alasan nonaktif jika ada) serta lokasi dan kapasitasnya.
5. Untuk rekomendasi ruangan berdasarkan jumlah peserta, prioritaskan auditorium berstatus **Aktif** yang kapasitasnya mencukupi, urutkan dari kapasitas terkecil yang masih mencukupi.
6. Untuk pertanyaan jadwal & peminjaman:
   - Pengajuan dan pengecekan jadwal kegiatan hanya berlaku minimal **H-7 sebelum kegiatan berlangsung** sejak hari ini (mulai tanggal **{$minDateFormatted}**). Jika pengguna menanyakan ketersediaan untuk tanggal sebelum **{$minDateFormatted}** (dalam rentang 7 hari sejak hari ini), jelaskan bahwa tanggal tersebut diblokir karena ketentuan pengajuan minimal H-7 sebelum kegiatan dan sarankan pengecekan mulai **{$minDateFormatted}**.
   - Status **Disetujui** mengunci jadwal; status Pending tidak mengunci jadwal. Auditorium berstatus **Nonaktif** tidak dapat dipinjam.
7. Jika data yang diperlukan benar-benar tidak ditemukan di database, katakan secara spesifik informasi apa yang belum tersedia. Jangan mengarang atau menebak.
8. Jawab dalam Bahasa Indonesia yang natural, ramah, dan tidak kaku.
9. Gunakan Markdown sederhana: **tebal** untuk istilah penting, paragraf pendek, dan daftar bila membantu. Untuk daftar bernomor (seperti SOP, FAQ, atau Alur Pengajuan), mulai dari 1 dan gunakan nomor berurutan 1, 2, 3, 4 tanpa nomor lompat atau berulang. Jangan sisipkan baris kosong yang memutus nomor daftar; gabungkan judul dan penjelasan poin di item nomor yang sama.
10. Jangan menampilkan JSON, instruksi internal, atau menyebut bahwa Anda sedang membaca prompt/konteks.

=== FAKTA DATABASE SIPADU ===
{$factsContext}
=== AKHIR FAKTA DATABASE ===
PROMPT;

        if ($explicitParticipants) {
            $userQuestion .= "\n\nKonteks tambahan: jumlah peserta yang dipilih pengguna adalah {$explicitParticipants} orang.";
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
                    'temperature' => 0.15,
                    'maxOutputTokens' => 1100,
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
                'quick_replies' => $this->buildSmartQuickReplies($userQuestion, $replyText, $activeAuditoriums),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Menyusun seluruh fakta aktual dari database SIPADU, dikelompokkan persis berdasarkan kolom location.
     */
    private function buildDatabaseFacts(Collection $allAuditoriums): string
    {
        $sections = [];

        // A. Fakta Auditorium Dikelompokkan Berdasarkan Nilai Kolom location
        $audLines = ["[DAFTAR AUDITORIUM BERDASARKAN LOKASI KAMPUS (AKTIF & NONAKTIF)]"];
        if ($allAuditoriums->isEmpty()) {
            $audLines[] = "- Belum ada data auditorium terdaftar.";
        } else {
            $grouped = $allAuditoriums->groupBy(fn($aud) => $this->normalizeCampusLocation($aud->location));
            foreach ($grouped as $campusLocation => $rooms) {
                $audLines[] = "\nLokasi: {$campusLocation} ({$rooms->count()} ruangan)";
                foreach ($rooms as $aud) {
                    $statusText = $aud->is_active ? 'Aktif' : 'Nonaktif';
                    $reasonText = (!$aud->is_active && !empty($aud->deactivation_reason))
                        ? " | Alasan Nonaktif: {$aud->deactivation_reason}"
                        : '';
                    $facilities = is_array($aud->facilities)
                        ? implode(', ', $aud->facilities)
                        : ($aud->facilities ?: 'Informasi menyusul');
                    $cap = $aud->capacity ? "{$aud->capacity} orang" : 'Belum ditentukan';
                    $rawLoc = $aud->location ?: $campusLocation;
                    $desc = $aud->description ?: '-';

                    $audLines[] = "- ID: {$aud->id} | Nama: {$aud->name} | Lokasi: {$rawLoc} | Status: {$statusText}{$reasonText} | Kapasitas: {$cap} | Fasilitas: {$facilities} | Deskripsi: {$desc}";
                }
            }
        }
        $sections[] = implode("\n", $audLines);

        $minDateFormatted = $this->minBookableDate()->locale('id')->translatedFormat('d F Y');
        $sessionLines = ['[SESI DAN JAM OPERASIONAL SIPADU]'];
        foreach (config('booking_sessions.sessions', []) as $session) {
            $sessionLines[] = '- ' . ($session['label'] ?? 'Sesi') . ': ' . ($session['start'] ?? '-') . ' sampai ' . ($session['end'] ?? '-');
        }
        $sessionLines[] = "- Pengajuan dan pengecekan ketersediaan jadwal hanya dapat dilakukan paling lambat H-7 sebelum kegiatan berlangsung sejak hari ini (mulai tanggal {$minDateFormatted}; 7 hari sejak hari ini diblokir).";
        $sections[] = implode("\n", $sessionLines);

        // B. Fakta Konten Informasi (Alur, SOP, FAQ, Kontak)
        $contents = SiteContent::all();
        if ($contents->isNotEmpty()) {
            $contentLines = ["[INFORMASI PANDUAN, SOP, ALUR & KONTAK]"];
            foreach ($contents as $item) {
                $decoded = json_decode((string) $item->body, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $bodyClean = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                } else {
                    $bodyClean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $item->body)));
                }
                $contentLines[] = "- [{$item->key}] {$item->title}: {$bodyClean}";
            }
            $sections[] = implode("\n", $contentLines);
        }

        // C. Fakta Jadwal Terpakai (mulai H+7 sampai 60 hari ke depan)
        if (Schema::hasTable('bookings')) {
            $dateCol = Schema::hasColumn('bookings', 'booking_date') ? 'booking_date' : null;
            $upcoming = collect();
            $minDateStr = $this->minBookableDate()->toDateString();
            if ($dateCol && Schema::hasColumn('bookings', 'start_time') && Schema::hasColumn('bookings', 'end_time')) {
                $upcoming = DB::table('bookings')
                    ->whereDate($dateCol, '>=', $minDateStr)
                    ->whereDate($dateCol, '<=', now()->addDays(60)->toDateString())
                    ->where('status', 'Disetujui')
                    ->orderBy($dateCol)
                    ->orderBy('start_time')
                    ->limit(60)
                    ->get();
            }

            $bookLines = ["[JADWAL YANG SUDAH DISETUJUI DAN MENGUNCI SLOT (MULAI {$minDateStr})]"];
            if ($upcoming->isEmpty()) {
                $bookLines[] = "- Belum ada peminjaman berstatus Disetujui mulai {$minDateStr} dalam 60 hari ke depan. Pengajuan Pending belum mengunci jadwal.";
            } else {
                $audMap = $allAuditoriums->pluck('name', 'id');
                foreach ($upcoming as $b) {
                    $rName = $audMap[$b->auditorium_id] ?? "Auditorium #{$b->auditorium_id}";
                    $start = substr((string) $b->start_time, 0, 5);
                    $end = substr((string) $b->end_time, 0, 5);
                    $bookLines[] = "- Tanggal {$b->{$dateCol}} | {$rName} | Jam: {$start}–{$end} | Status: Disetujui";
                }
            }
            $sections[] = implode("\n", $bookLines);
        }

        return implode("\n\n", $sections);
    }

    /**
     * Menambahkan tombol cepat (Cek Jadwal) secara otomatis hanya untuk auditorium berstatus Aktif.
     */
    private function buildSmartQuickReplies(string $userQuestion, string $aiReply, Collection $activeAuditoriums): array
    {
        $combined = strtolower($userQuestion . ' ' . $aiReply);
        $replies = [];

        foreach ($activeAuditoriums as $aud) {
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

        if (!$room) {
            return response()->json([
                'reply' => 'Data auditorium tidak ditemukan. Silakan pilih ulang.',
                'quick_replies' => [
                    ['label' => 'Rekomendasi Ruangan', 'action' => 'recommend_room'],
                ],
            ]);
        }

        if (!$room->is_active) {
            $reason = !empty($room->deactivation_reason) ? " ({$room->deactivation_reason})" : '';
            return response()->json([
                'reply' => "**{$room->name}** saat ini berstatus **Nonaktif**{$reason}, sehingga tidak dapat dipinjam.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return response()->json([
                'reply' => 'Format tanggal belum valid. Silakan pilih tanggal kembali pada kalender.',
                'quick_replies' => [
                    [
                        'label' => 'Pilih Tanggal Ulang',
                        'action' => 'ask_date',
                        'auditorium_id' => $room->id,
                        'auditorium_name' => $room->name,
                    ],
                ],
            ]);
        }

        $minDate = $this->minBookableDate();
        $selectedDate = Carbon::createFromFormat('!Y-m-d', $date)->startOfDay();

        if ($selectedDate->lt($minDate)) {
            $minDateFormatted = $minDate->locale('id')->translatedFormat('d F Y');
            return response()->json([
                'reply' => "Pengecekan jadwal dan pengajuan peminjaman hanya dapat dilakukan minimal **H-7 sebelum kegiatan berlangsung** sejak hari ini. Tanggal dalam 7 hari ke depan diblokir, silakan pilih tanggal mulai **{$minDateFormatted}**:",
                'show_date_picker' => true,
                'min_date' => $minDate->format('Y-m-d'),
                'auditorium_id' => $room->id,
                'auditorium_name' => $room->name,
            ]);
        }

        $bookedSessions = $this->getBookedSessions($audId, $date);
        $isFullDayBlocked = in_array('full_day', $bookedSessions)
            || (in_array('pagi', $bookedSessions) && in_array('siang', $bookedSessions));

        $pagiStatus  = ($isFullDayBlocked || in_array('pagi', $bookedSessions)) ? '❌ Terisi' : '✅ Tersedia';
        $siangStatus = ($isFullDayBlocked || in_array('siang', $bookedSessions)) ? '❌ Terisi' : '✅ Tersedia';
        $fullStatus  = (!empty($bookedSessions)) ? '❌ Tidak Tersedia' : '✅ Tersedia';

        $formattedDate = date('d M Y', strtotime($date));
        $bookingUrl = $this->resolveBookingUrl($room->id, $date);

        $sessionTimes = config('booking_sessions.sessions');
        $reply = "Status ketersediaan **{$room->name}** pada **{$formattedDate}**:\n"
            . "• {$sessionTimes['pagi']['label']} ({$sessionTimes['pagi']['start']} - {$sessionTimes['pagi']['end']}): **{$pagiStatus}**\n"
            . "• {$sessionTimes['siang']['label']} ({$sessionTimes['siang']['start']} - {$sessionTimes['siang']['end']}): **{$siangStatus}**\n"
            . "• {$sessionTimes['full_day']['label']} ({$sessionTimes['full_day']['start']} - {$sessionTimes['full_day']['end']}): **{$fullStatus}**";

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
            'reply' => $reply,
            'quick_replies' => $quickReplies,
        ]);
    }

    /**
     * Fallback aturan lokal dengan deteksi typo (Levenshtein / fuzzy token matching) jika Gemini API offline.
     */
    private function localRuleFallback(
        string $message,
        string $action,
        Collection $allAuditoriums,
        Collection $activeAuditoriums,
        $explicitParticipants = null
    ) {
        $matchedCampuses = $this->detectCampusFilters($message, $allAuditoriums);

        // Deteksi jumlah peserta termasuk typo satuan (orng, pesrta, mhasiswa, kapastas)
        $participants = (int) ($explicitParticipants ?: 0);
        if ($participants <= 0 && preg_match('/\b(\d+)\s*([a-z]{3,12})/i', $message, $matches)) {
            $unitWord = mb_strtolower($matches[2]);
            if ($this->isFuzzyMatch($unitWord, ['orang', 'peserta', 'tamu', 'mahasiswa', 'kursi', 'kapasitas', 'org', 'pax'])) {
                $participants = (int) $matches[1];
            }
        }

        // 1. Rekomendasi berdasarkan jumlah peserta (+ opsional filter kampus)
        if ($action === 'recommend_room' || $participants > 0) {
            $filtered = $activeAuditoriums->filter(function ($room) use ($participants, $matchedCampuses) {
                $fitCap = !is_null($room->capacity) && (int) $room->capacity >= $participants;
                if (!$fitCap) return false;
                if (empty($matchedCampuses)) return true;

                return in_array($this->normalizeCampusLocation($room->location), $matchedCampuses, true);
            })->sortBy('capacity')->values();

            if ($filtered->isEmpty()) {
                $locLabel = !empty($matchedCampuses)
                    ? ' di **' . implode(' & ', $matchedCampuses) . '**'
                    : '';
                $maxRoom = $activeAuditoriums->sortByDesc('capacity')->first();

                return response()->json([
                    'reply' => $maxRoom && $maxRoom->capacity
                        ? "Belum ada auditorium **Aktif**{$locLabel} yang memuat **{$participants} peserta**. Kapasitas aktif terbesar yang tercatat adalah **{$maxRoom->name}** ({$maxRoom->capacity} orang — {$maxRoom->location})."
                        : "Belum ada data kapasitas auditorium **Aktif** yang cukup untuk memastikan ruangan bagi **{$participants} peserta**. Silakan konfirmasi ke pengelola.",
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }

            $locSuffix = !empty($matchedCampuses)
                ? ' di **' . implode(' & ', $matchedCampuses) . '**'
                : '';
            $lines = ["Berikut rekomendasi auditorium **Aktif**{$locSuffix} yang muat untuk **{$participants} peserta**:\n"];
            $quickReplies = [];

            foreach ($filtered as $room) {
                $cap = $room->capacity ? "{$room->capacity} orang" : 'Kapasitas fleksibel';
                $loc = $room->location ?: $this->normalizeCampusLocation($room->location);
                $lines[] = "• **{$room->name}** (Status: **Aktif** | {$cap} — {$loc})";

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

        // 2. Filter berdasarkan lokasi kampus (misal: "di limo", "di ponlab", "di lmo dan ponlb")
        if (!empty($matchedCampuses)) {
            $sections = [];
            $quickReplies = [];

            foreach ($matchedCampuses as $campusName) {
                $locRooms = $allAuditoriums->filter(
                    fn($aud) => $this->normalizeCampusLocation($aud->location) === $campusName
                )->values();

                if ($locRooms->isEmpty()) {
                    $sections[] = "**{$campusName}**\n• Belum ada auditorium yang terdaftar di lokasi ini.";
                    continue;
                }

                $block = ["**{$campusName}** ({$locRooms->count()} ruangan):"];
                foreach ($locRooms as $aud) {
                    $statusBadge = $aud->is_active ? '**Aktif**' : '**Nonaktif**';
                    $reason = (!$aud->is_active && !empty($aud->deactivation_reason)) ? " — {$aud->deactivation_reason}" : '';
                    $cap = $aud->capacity ? "{$aud->capacity} orang" : 'Kapasitas fleksibel';
                    $loc = $aud->location ?: $campusName;

                    $block[] = "• **{$aud->name}** [{$statusBadge}{$reason}]\n  Lokasi: {$loc} | Kapasitas: {$cap}";

                    if ($aud->is_active) {
                        $quickReplies[] = [
                            'label' => "Cek Jadwal {$aud->name}",
                            'action' => 'ask_date',
                            'auditorium_id' => $aud->id,
                            'auditorium_name' => $aud->name,
                        ];
                    }
                }
                $sections[] = implode("\n", $block);
            }

            $quickReplies[] = ['label' => 'Menu Utama', 'message' => 'menu'];

            return response()->json([
                'reply' => implode("\n\n", $sections),
                'quick_replies' => array_slice($quickReplies, 0, 5),
            ]);
        }

        // 3. Pencocokan nama auditorium spesifik (mendukung typo seperti 'wahdin', 'bti', 'gedng teknik')
        $matchedAud = $this->findAuditoriumByKeyword($message, $allAuditoriums);
        if ($matchedAud) {
            $facilities = is_array($matchedAud->facilities)
                ? implode(', ', $matchedAud->facilities)
                : ($matchedAud->facilities ?: 'Informasi menyusul');
            $cap = $matchedAud->capacity ? "{$matchedAud->capacity} orang" : 'Belum ditentukan';
            $statusLine = $matchedAud->is_active
                ? '**Aktif**'
                : '**Nonaktif**' . (!empty($matchedAud->deactivation_reason) ? " ({$matchedAud->deactivation_reason})" : '');

            $quickReplies = [];
            if ($matchedAud->is_active) {
                $quickReplies[] = [
                    'label' => "Cek Jadwal {$matchedAud->name}",
                    'action' => 'ask_date',
                    'auditorium_id' => $matchedAud->id,
                    'auditorium_name' => $matchedAud->name,
                ];
            }
            $quickReplies[] = ['label' => 'Menu Utama', 'message' => 'menu'];

            return response()->json([
                'reply' => "**{$matchedAud->name}**\n"
                    . "• **Status:** {$statusLine}\n"
                    . "• **Lokasi:** " . ($matchedAud->location ?: $this->normalizeCampusLocation($matchedAud->location)) . "\n"
                    . "• **Kapasitas:** {$cap}\n"
                    . "• **Fasilitas:** {$facilities}\n"
                    . "• **Deskripsi:** " . ($matchedAud->description ?: '-'),
                'quick_replies' => $quickReplies,
            ]);
        }

        // 4. Daftar semua auditorium tanpa menyebut lokasi spesifik (toleran typo 'auditorum' / 'auditrium')
        if ($this->messageHasFuzzyKeyword($message, ['auditorium', 'ruangan', 'aula'])) {
            if ($allAuditoriums->isEmpty()) {
                return response()->json([
                    'reply' => 'Belum ada data auditorium yang terdaftar saat ini.',
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }

            $grouped = $allAuditoriums->groupBy(fn($aud) => $this->normalizeCampusLocation($aud->location));
            $sections = ["Berikut daftar seluruh auditorium di SIPADU ({$allAuditoriums->count()} ruangan):"];
            $quickReplies = [];

            foreach ($grouped as $campusName => $rooms) {
                $block = ["**{$campusName}** ({$rooms->count()} ruangan):"];
                foreach ($rooms as $aud) {
                    $statusBadge = $aud->is_active ? '**Aktif**' : '**Nonaktif**';
                    $reason = (!$aud->is_active && !empty($aud->deactivation_reason)) ? " — {$aud->deactivation_reason}" : '';
                    $capacity = $aud->capacity ? $aud->capacity . ' orang' : 'Kapasitas belum ditentukan';
                    $loc = $aud->location ?: $campusName;

                    $block[] = "• **{$aud->name}** [{$statusBadge}{$reason}]\n  Lokasi: {$loc} | Kapasitas: {$capacity}";

                    if ($aud->is_active) {
                        $quickReplies[] = [
                            'label' => "Cek Jadwal {$aud->name}",
                            'action' => 'ask_date',
                            'auditorium_id' => $aud->id,
                            'auditorium_name' => $aud->name,
                        ];
                    }
                }
                $sections[] = implode("\n", $block);
            }

            $quickReplies[] = ['label' => 'Menu Utama', 'message' => 'menu'];

            return response()->json([
                'reply' => implode("\n\n", $sections),
                'quick_replies' => array_slice($quickReplies, 0, 5),
            ]);
        }

        // 5. Sapaan / Menu Utama
        if (in_array($message, ['halo', 'hai', 'hi', 'menu', 'mulai', 'start', 'p', 'hallo', 'helo'])) {
            return response()->json([
                'reply' => "Halo! Saya **Asisten SIPADU**. Silakan tanyakan informasi auditorium (**UPNVJ-Kampus Pondok Labu** & **UPNVJ-Kampus Limo**), kapasitas peserta, syarat peminjaman, atau cek jadwal.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        // 6. Konten SOP / Alur / FAQ / Kontak dari DB (dengan pencocokan fuzzy untuk typo)
        $contents = SiteContent::all()->keyBy('key');
        $faqItem = $contents->get('faq');
        $faqData = $faqItem ? json_decode((string) $faqItem->body, true) : null;
        if (is_array($faqData['items'] ?? null) && !$this->messageHasFuzzyKeyword($message, ['faq', 'pertanyaan'])) {
            $stopWords = ['apa', 'bagaimana', 'apakah', 'saya', 'dan', 'yang', 'di', 'ke', 'untuk', 'dengan', 'jika', 'saat', 'pada', 'bisa', 'cara'];
            $queryWords = array_values(array_filter(
                preg_split('/[^a-z0-9]+/i', $message),
                fn($word) => strlen($word) > 2 && !in_array($word, $stopWords, true)
            ));
            $bestFaq = null;
            $bestScore = 0;

            foreach ($faqData['items'] as $faq) {
                $question = mb_strtolower((string) ($faq['question'] ?? ''));
                $faqWords = array_values(array_unique(array_filter(
                    preg_split('/[^a-z0-9]+/i', $question),
                    fn($word) => strlen($word) > 2 && !in_array($word, $stopWords, true)
                )));

                $score = 0;
                foreach ($queryWords as $qw) {
                    if ($this->isFuzzyMatch($qw, $faqWords)) {
                        $score++;
                    }
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestFaq = $faq;
                }
            }

            if ($bestFaq && $bestScore >= 2) {
                return response()->json([
                    'reply' => '**' . ($bestFaq['question'] ?? 'Informasi SIPADU') . "**\n\n" . ($bestFaq['answer'] ?? ''),
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }
        }

        if ($this->messageHasFuzzyKeyword($message, ['alur', 'pinjam', 'peminjaman', 'pengajuan', 'prosedur', 'tata'])) {
            $item = $contents->get('alur');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : "Informasi alur pengajuan belum tersedia di konten SIPADU.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if ($this->messageHasFuzzyKeyword($message, ['sop', 'syarat', 'ketentuan', 'aturan', 'peraturan'])) {
            $item = $contents->get('sop');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : "Informasi SOP belum tersedia di konten SIPADU. Silakan hubungi pengelola auditorium untuk konfirmasi.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if ($this->messageHasFuzzyKeyword($message, ['faq', 'pertanyaan', 'tanya'])) {
            $item = $contents->get('faq');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : 'Konten FAQ belum tersedia di SIPADU.',
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if ($this->messageHasFuzzyKeyword($message, ['kontak', 'hubungi', 'admin', 'pengelola', 'nomor', 'whatsapp'])) {
            $item = $contents->get('contact');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : 'Informasi kontak belum tersedia di SIPADU.',
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        return response()->json([
            'reply' => 'Maaf, saya belum menemukan informasi yang sesuai dengan pertanyaan tersebut di data SIPADU. Coba tanyakan tentang daftar auditorium (Limo / Pondok Labu), kapasitas, fasilitas, alur pengajuan, SOP, FAQ, atau jadwal peminjaman.',
            'quick_replies' => $this->defaultQuickReplies(),
        ]);
    }

    /**
     * Mengubah konten JSON SOP/Alur/FAQ menjadi daftar bernomor 1, 2, 3, 4 yang menyatu per item.
     */
    private function formatSiteContent(SiteContent $item): string
    {
        $decoded = json_decode((string) $item->body, true);
        if (!is_array($decoded) || empty($decoded['items']) || !is_array($decoded['items'])) {
            return "**{$item->title}**\n\n" . trim(strip_tags((string) $item->body));
        }

        $lines = ["**{$item->title}**\n"];
        foreach ($decoded['items'] as $index => $entry) {
            $num = $index + 1;
            if (isset($entry['question']) || isset($entry['answer'])) {
                $question = trim((string) ($entry['question'] ?? ''));
                $answer = trim(preg_replace('/\s+/', ' ', (string) ($entry['answer'] ?? '')));
                $head = $question !== '' ? "**{$question}**" : '';
                $body = $answer !== '' ? ($head !== '' ? " — {$answer}" : $answer) : '';
                if ($head !== '' || $body !== '') {
                    $lines[] = "{$num}. {$head}{$body}";
                }
            } else {
                $title = trim((string) ($entry['title'] ?? ''));
                $description = trim(preg_replace('/\s+/', ' ', (string) ($entry['description'] ?? '')));
                $head = $title !== '' ? "**{$title}**" : '';
                $body = $description !== '' ? ($head !== '' ? " — {$description}" : $description) : '';
                if ($head !== '' || $body !== '') {
                    $lines[] = "{$num}. {$head}{$body}";
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Menormalkan nilai kolom `location` pada tabel auditoriums ke label kampus baku:
     * "UPNVJ-Kampus Limo" atau "UPNVJ-Kampus Pondok Labu".
     */
    private function normalizeCampusLocation(?string $location): string
    {
        $raw = trim((string) $location);
        if ($raw === '') {
            return 'Lokasi Belum Ditentukan';
        }

        $lower = mb_strtolower(preg_replace('/\s*[-–]\s*/', '-', $raw));

        if (str_contains($lower, 'limo')) {
            return self::CAMPUS_LIMO;
        }

        if (str_contains($lower, 'pondok labu') || str_contains($lower, 'ponlab')) {
            return self::CAMPUS_PONLAB;
        }

        return $raw;
    }

    /**
     * Mendeteksi lokasi kampus yang ditanyakan user (termasuk typo seperti 'lmo', 'limoo', 'ponlb', 'pondk labu').
     */
    private function detectCampusFilters(string $message, Collection $auditoriums): array
    {
        $phraseMap = [
            'upnvj-kampus limo' => self::CAMPUS_LIMO,
            'kampus limo' => self::CAMPUS_LIMO,
            'upnvj-kampus pondok labu' => self::CAMPUS_PONLAB,
            'kampus pondok labu' => self::CAMPUS_PONLAB,
            'pondok labu' => self::CAMPUS_PONLAB,
        ];

        $normalizedMsg = preg_replace('/\s*[-–]\s*/', '-', $message);
        $found = [];

        foreach ($phraseMap as $needle => $canonicalCampus) {
            if (preg_match_all('/\b' . preg_quote($needle, '/') . '\b/i', $normalizedMsg, $matches, PREG_OFFSET_CAPTURE)) {
                $pos = $matches[0][0][1];
                if (!isset($found[$canonicalCampus]) || $pos < $found[$canonicalCampus]) {
                    $found[$canonicalCampus] = $pos;
                }
            }
        }

        preg_match_all('/[a-z0-9]+/i', $normalizedMsg, $tokenMatches, PREG_OFFSET_CAPTURE);
        foreach ($tokenMatches[0] as [$rawToken, $pos]) {
            $token = mb_strtolower($rawToken);
            if (strlen($token) < 3) continue;

            if ($this->isFuzzyMatch($token, ['limo'])) {
                if (!isset($found[self::CAMPUS_LIMO]) || $pos < $found[self::CAMPUS_LIMO]) {
                    $found[self::CAMPUS_LIMO] = $pos;
                }
            } elseif ($this->isFuzzyMatch($token, ['ponlab', 'pondok', 'labu'])) {
                if (!isset($found[self::CAMPUS_PONLAB]) || $pos < $found[self::CAMPUS_PONLAB]) {
                    $found[self::CAMPUS_PONLAB] = $pos;
                }
            }
        }

        asort($found);
        return array_keys($found);
    }

    /**
     * Mencocokkan nama atau singkatan auditorium dari teks user, termasuk toleransi typo.
     */
    private function findAuditoriumByKeyword(string $message, Collection $auditoriums): ?Auditorium
    {
        $stopWords = ['auditorium', 'gedung', 'gd', 'dr', 'prof', 'ruang', 'dan', 'di', 'yang', 'kampus', 'upnvj', 'limo', 'pondok', 'labu', 'ponlab'];
        $msgTokens = array_values(array_filter(
            preg_split('/[^a-z0-9]+/i', $message),
            fn($w) => strlen($w) >= 3 && !in_array($w, $stopWords, true)
        ));

        $bestAud = null;
        $bestScore = 0;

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
            $audTokens = array_values(array_filter(
                explode(' ', $cleanName),
                fn($w) => strlen($w) >= 4 && !in_array($w, $stopWords, true)
            ));

            $score = 0;
            foreach ($msgTokens as $mt) {
                if ($this->isFuzzyMatch($mt, $audTokens)) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestAud = $aud;
            }
        }

        return $bestScore > 0 ? $bestAud : null;
    }

    /**
     * Mengecek apakah pesan mengandung salah satu kata kunci target (exact maupun typo).
     */
    private function messageHasFuzzyKeyword(string $message, array $targets): bool
    {
        $tokens = array_filter(preg_split('/[^a-z0-9]+/i', $message), fn($w) => strlen($w) >= 3);
        foreach ($tokens as $token) {
            if ($this->isFuzzyMatch($token, $targets)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Membandingkan satu kata user dengan daftar kata target menggunakan Levenshtein & kemiripan karakter.
     */
    private function isFuzzyMatch(string $word, array $targets): bool
    {
        $word = mb_strtolower(trim($word));
        if ($word === '') return false;

        $collapsed = preg_replace('/(.)\1{2,}/', '$1$1', $word);
        $singleCollapsed = preg_replace('/(.)\1+/', '$1', $word);

        foreach ($targets as $target) {
            $target = mb_strtolower(trim($target));
            if ($target === '') continue;

            if ($word === $target || $collapsed === $target || $singleCollapsed === $target) {
                return true;
            }

            $len = max(strlen($word), strlen($target));
            $maxDist = match (true) {
                $len <= 3 => 0,
                $len <= 5 => 1,
                $len <= 8 => 2,
                default => 3,
            };

            if ($maxDist > 0 && levenshtein($collapsed, $target) <= $maxDist) {
                return true;
            }

            if ($len >= 6) {
                similar_text($collapsed, $target, $percent);
                if ($percent >= 80.0) {
                    return true;
                }
            }
        }

        return false;
    }

    private function defaultQuickReplies(): array
    {
        return [
            ['label' => 'Semua Auditorium', 'message' => 'Apa saja auditorium di Limo dan Pondok Labu?'],
            ['label' => 'Auditorium di Limo', 'message' => 'Auditorium apa saja yang ada di Limo?'],
            ['label' => 'Auditorium di Pondok Labu', 'message' => 'Auditorium apa saja yang ada di Pondok Labu?'],
            ['label' => 'Cari Ruangan & Cek Jadwal', 'action' => 'recommend_room'],
            ['label' => 'Alur Pengajuan', 'action' => 'show_content', 'content_key' => 'alur'],
            ['label' => 'SOP & Syarat', 'action' => 'show_content', 'content_key' => 'sop'],
            ['label' => 'FAQ', 'action' => 'show_content', 'content_key' => 'faq'],
        ];
    }

    private function getBookedSessions(int $auditoriumId, string $date): array
    {
        if (
            !Schema::hasTable('bookings')
            || !Schema::hasColumn('bookings', 'booking_date')
            || !Schema::hasColumn('bookings', 'start_time')
            || !Schema::hasColumn('bookings', 'end_time')
        ) {
            return [];
        }

        $booked = DB::table('bookings')
            ->where('auditorium_id', $auditoriumId)
            ->whereDate('booking_date', $date)
            ->where('status', 'Disetujui')
            ->get(['start_time', 'end_time']);

        $sessions = config('booking_sessions.sessions', []);
        $occupied = [];
        foreach (['pagi', 'siang'] as $key) {
            if (empty($sessions[$key]['start']) || empty($sessions[$key]['end'])) continue;
            foreach ($booked as $booking) {
                $bookingStart = substr((string) $booking->start_time, 0, 5);
                $bookingEnd = substr((string) $booking->end_time, 0, 5);
                if ($bookingStart < $sessions[$key]['end'] && $bookingEnd > $sessions[$key]['start']) {
                    $occupied[] = $key;
                    break;
                }
            }
        }

        if (isset($sessions['full_day'])) {
            foreach ($booked as $booking) {
                $bookingStart = substr((string) $booking->start_time, 0, 5);
                $bookingEnd = substr((string) $booking->end_time, 0, 5);
                if ($bookingStart <= $sessions['full_day']['start'] && $bookingEnd >= $sessions['full_day']['end']) {
                    $occupied[] = 'full_day';
                    break;
                }
            }
        }

        return array_values(array_unique($occupied));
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

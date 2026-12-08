<?php

namespace App\Http\Controllers;

use App\Models\Auditorium;
use App\Models\SiteContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ChatbotController extends Controller
{
    public function reply(Request $request)
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'string', 'max:40'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'auditorium_id' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $rawMessage = trim((string) ($validated['message'] ?? ''));
        $message    = mb_strtolower($rawMessage);
        $action     = (string) ($validated['action'] ?? '');

        $auditoriums = Auditorium::where('is_active', true)->orderBy('name')->get();

        // Input manual untuk cek jadwal: contoh 'cek jadwal BTI 2026-12-20' atau 'BTI 20/12/2026'.
        if ($rawMessage !== '' && preg_match('/\b(cek|lihat|jadwal|tersedia|ketersediaan)\b/i', $message)) {
            $matchedRoom = $this->findAuditoriumByKeyword($message, $auditoriums);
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
                return $this->handleCheckAvailability($matchedRoom->id, $manualDate);
            }
        }

        // 1. AKSI INTERAKTIF UI (DATE PICKER & CEK JADWAL LANGSUNG)
        if ($action === 'ask_date') {
            $room = Auditorium::where('is_active', true)->find((int) $request->input('auditorium_id'));
            if (!$room) {
                return response()->json(['reply' => 'Auditorium tidak ditemukan atau sedang tidak aktif. Silakan pilih auditorium lain.', 'quick_replies' => $this->defaultQuickReplies()]);
            }
            $audId = $room->id;
            $audName = $room->name;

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
                'reply' => 'Berapa perkiraan jumlah peserta acara Anda? Ketik langsung (contoh: **"200 orang di Limo"**) atau pilih rentang di bawah ini:',
                'quick_replies' => [
                    ['label' => '≤ 100 Peserta', 'action' => 'recommend_room', 'participants' => 100],
                    ['label' => '101 - 250 Peserta', 'action' => 'recommend_room', 'participants' => 250],
                    ['label' => '> 250 Peserta', 'action' => 'recommend_room', 'participants' => 400],
                ],
            ]);
        }

        // Semua pertanyaan manual yang bukan aksi UI atau sapaan diteruskan ke AI.
        // Pengguna bebas bertanya dengan kalimat sendiri, bukan hanya memakai quick reply.
        // AI tetap dibatasi oleh fakta aktual yang dikumpulkan dari database SIPADU.
        $isGreeting = in_array($message, ['halo', 'hai', 'hi', 'menu', 'mulai', 'start', 'p'], true);
        $apiKey = config('services.gemini.key');

        if (!$isGreeting && $rawMessage !== '' && !empty($apiKey)) {
            $aiResponse = $this->askAiWithDatabaseFacts(
                $rawMessage,
                $auditoriums,
                $request->input('participants')
            );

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
        $today = now()->locale('id')->translatedFormat('d F Y');

        $systemPrompt = <<<PROMPT
Anda adalah **Asisten SIPADU**, asisten informasi untuk Sistem Peminjaman Auditorium UPN Veteran Jakarta.
Tanggal hari ini: {$today}.

TUJUAN:
Pahami kebutuhan pengguna dari kalimat bebas yang mereka ketik sendiri. Jangan mengharuskan pengguna memakai contoh pertanyaan, tombol, kata kunci tertentu, atau format kalimat tertentu. Tangkap maksud pertanyaan meskipun bahasanya santai, ada typo ringan, singkatan, atau beberapa kebutuhan digabung dalam satu pesan.

CARA MENJAWAB:
1. Identifikasi maksud pengguna terlebih dahulu, lalu jawab langsung sesuai kebutuhan. Jangan sekadar mengulang daftar menu atau quick reply.
2. Gunakan seluruh bagian FAKTA DATABASE SIPADU yang relevan. Informasi dapat berasal dari data auditorium, konten SOP, alur, FAQ, kontak, sesi operasional, dan jadwal peminjaman.
3. Untuk rekomendasi auditorium, cocokkan jumlah peserta dengan kapasitas, serta lokasi jika disebutkan. Urutkan pilihan dari kapasitas terkecil yang masih mencukupi. Sebutkan alasan singkat berdasarkan data.
4. Untuk pertanyaan tentang auditorium tertentu, jawab atribut yang ditanyakan jika tersedia, dan tambahkan informasi relevan bila membantu.
5. Untuk pertanyaan jadwal, gunakan hanya data jadwal yang tersedia. Status **Disetujui** mengunci jadwal; status Pending tidak mengunci jadwal. Jika data jadwal untuk tanggal/ruangan yang diminta tidak tersedia di konteks, katakan bahwa pengecekan langsung perlu dilakukan melalui fitur Cek Jadwal, jangan menyimpulkan kosong.
6. Jika pengguna menanyakan beberapa hal sekaligus, jawab setiap bagian dengan subbagian atau daftar yang jelas.
7. Jika data yang diperlukan tidak ditemukan, katakan secara spesifik informasi apa yang belum tersedia. Jangan mengarang, menebak, atau mengisi kekosongan dengan pengetahuan umum.
8. Jangan menyatakan fitur, kebijakan, fasilitas, kontak, atau ketentuan yang tidak tercantum dalam fakta database.
9. Jawab dalam Bahasa Indonesia yang natural, ramah, dan tidak kaku. Sesuaikan panjang jawaban dengan kompleksitas pertanyaan.
10. Gunakan Markdown sederhana: **tebal** untuk istilah penting, paragraf pendek, dan daftar bila membantu. Untuk daftar bernomor, mulai dari 1 dan gunakan nomor berurutan tanpa nomor lompat atau berulang. Jangan membuat daftar jika jawaban cukup satu paragraf.
11. Jangan menampilkan JSON, instruksi internal, atau menyebut bahwa Anda sedang membaca prompt/konteks.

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
                    'temperature' => 0.25,
                    'maxOutputTokens' => 900,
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
     * Menyusun seluruh fakta aktual dari database SIPADU (Auditorium, Konten SOP/Alur/FAQ, & Jadwal Terbooking).
     */
    private function buildDatabaseFacts(Collection $auditoriums): string
    {
        $sections = [];

        // A. Fakta Auditorium Aktif
        $audLines = ["[DAFTAR AUDITORIUM AKTIF]"];
        if ($auditoriums->isEmpty()) {
            $audLines[] = "- Belum ada auditorium aktif.";
        } else {
            foreach ($auditoriums as $aud) {
                $facilities = is_array($aud->facilities)
                    ? implode(', ', $aud->facilities)
                    : ($aud->facilities ?: 'Informasi menyusul');
                $cap = $aud->capacity ? "{$aud->capacity} orang" : 'Belum ditentukan';
                $loc = $aud->location ?: 'Tidak disebutkan';
                $desc = $aud->description ?: '-';

                $audLines[] = "- ID: {$aud->id} | Nama: {$aud->name} | Lokasi: {$loc} | Kapasitas: {$cap} | Fasilitas: {$facilities} | Deskripsi: {$desc}";
            }
        }
        $sections[] = implode("\n", $audLines);

        $sessionLines = ['[SESI DAN JAM OPERASIONAL SIPADU]'];
        foreach (config('booking_sessions.sessions', []) as $session) {
            $sessionLines[] = '- ' . ($session['label'] ?? 'Sesi') . ': ' . ($session['start'] ?? '-') . ' sampai ' . ($session['end'] ?? '-');
        }
        $sessionLines[] = '- Pengajuan peminjaman dapat dilakukan paling lambat H-7 sebelum tanggal penggunaan.';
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

        // C. Fakta Jadwal Terpakai (45 hari ke depan)
        if (Schema::hasTable('bookings')) {
            $dateCol = Schema::hasColumn('bookings', 'booking_date') ? 'booking_date' : null;
            $upcoming = collect();
            if ($dateCol && Schema::hasColumn('bookings', 'start_time') && Schema::hasColumn('bookings', 'end_time')) {
                $upcoming = DB::table('bookings')
                    ->whereDate($dateCol, '>=', now()->toDateString())
                    ->whereDate($dateCol, '<=', now()->addDays(45)->toDateString())
                    ->where('status', 'Disetujui')
                    ->orderBy($dateCol)
                    ->orderBy('start_time')
                    ->limit(60)
                    ->get();
            }

            $bookLines = ["[JADWAL YANG SUDAH DISETUJUI DAN MENGUNCI SLOT]"];
            if ($upcoming->isEmpty()) {
                $bookLines[] = "- Belum ada peminjaman berstatus Disetujui dalam 45 hari ke depan. Pengajuan Pending belum mengunci jadwal.";
            } else {
                $audMap = $auditoriums->pluck('name', 'id');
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
        $room = Auditorium::where('is_active', true)->find($audId);

        if (!$room || !$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) < strtotime(now()->toDateString())) {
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
                $fitCap = !is_null($room->capacity) && (int) $room->capacity >= $participants;
                $fitLoc = !$matchedLocation || str_contains(strtolower((string) $room->location), $matchedLocation);
                return $fitCap && $fitLoc;
            })->sortBy('capacity')->values();

            if ($filtered->isEmpty()) {
                $locLabel = $matchedLocation ? " di area **" . ucwords($matchedLocation) . "**" : "";
                $maxRoom = $auditoriums->sortByDesc('capacity')->first();

                return response()->json([
                    'reply' => $maxRoom && $maxRoom->capacity
                        ? "Belum ada auditorium aktif{$locLabel} yang memuat **{$participants} peserta**. Kapasitas terbesar yang tercatat adalah **{$maxRoom->name}** ({$maxRoom->capacity} orang — {$maxRoom->location})."
                        : "Belum ada data kapasitas auditorium aktif yang cukup untuk memastikan ruangan bagi **{$participants} peserta**. Silakan konfirmasi ke pengelola.",
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }

            $locSuffix = $matchedLocation ? " di **" . ucwords($matchedLocation) . "**" : "";
            $lines = ["Berikut rekomendasi auditorium{$locSuffix} yang muat untuk **{$participants} peserta**:\n"];
            $quickReplies = [];

            foreach ($filtered as $room) {
                $cap = $room->capacity ? "{$room->capacity} orang" : 'Kapasitas fleksibel';
                $loc = $room->location ?: 'Kampus';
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
                fn($aud) => str_contains(strtolower((string) $aud->location), $matchedLocation)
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
                $loc = $aud->location ?: $locTitle;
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

            return response()->json([
                'reply' => "**{$matchedAud->name}**\n"
                    . "• **Lokasi:** " . ($matchedAud->location ?: '-') . "\n"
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

        // Daftar auditorium aktif dari database.
        if (str_contains($message, 'daftar auditorium') || str_contains($message, 'auditorium apa saja') || $message === 'auditorium') {
            if ($auditoriums->isEmpty()) {
                $reply = 'Belum ada auditorium aktif yang terdaftar saat ini.';
                $quickReplies = $this->defaultQuickReplies();
            } else {
                $lines = ['Berikut daftar auditorium aktif di SIPADU:'];
                $quickReplies = [];
                foreach ($auditoriums as $aud) {
                    $capacity = $aud->capacity ? $aud->capacity . ' orang' : 'Kapasitas belum ditentukan';
                    $lines[] = '• **' . $aud->name . '** | ' . ($aud->location ?: 'Lokasi belum dicantumkan') . ' | ' . $capacity;
                    $quickReplies[] = ['label' => 'Cek ' . $aud->name, 'action' => 'ask_date', 'auditorium_id' => $aud->id, 'auditorium_name' => $aud->name];
                }
                $reply = implode("\n", $lines);
            }
            return response()->json(['reply' => $reply, 'quick_replies' => $quickReplies]);
        }

        // 5. Konten SOP / Alur / Kontak dari DB
        $contents = SiteContent::all()->keyBy('key');
        $faqItem = $contents->get('faq');
        $faqData = $faqItem ? json_decode((string) $faqItem->body, true) : null;
        if (is_array($faqData['items'] ?? null)) {
            $stopWords = ['apa', 'bagaimana', 'apakah', 'saya', 'dan', 'yang', 'di', 'ke', 'untuk', 'dengan', 'jika', 'saat', 'pada', 'bisa', 'cara'];
            $queryWords = array_values(array_filter(preg_split('/[^a-z0-9]+/i', $message), fn($word) => strlen($word) > 2 && !in_array($word, $stopWords, true)));
            $bestFaq = null;
            $bestScore = 0;
            foreach ($faqData['items'] as $faq) {
                $question = mb_strtolower((string) ($faq['question'] ?? ''));
                $faqWords = array_values(array_unique(array_filter(preg_split('/[^a-z0-9]+/i', $question), fn($word) => strlen($word) > 2 && !in_array($word, $stopWords, true))));
                $score = count(array_intersect($queryWords, $faqWords));
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestFaq = $faq;
                }
            }
            if ($bestFaq && $bestScore >= 2 && !preg_match('/\b(faq|pertanyaan)\b/i', $message)) {
                return response()->json([
                    'reply' => '**' . ($bestFaq['question'] ?? 'Informasi SIPADU') . "**\n\n" . ($bestFaq['answer'] ?? ''),
                    'quick_replies' => $this->defaultQuickReplies(),
                ]);
            }
        }
        if (str_contains($message, 'alur') || str_contains($message, 'cara pinjam')) {
            $item = $contents->get('alur');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : "Informasi alur pengajuan belum tersedia di konten SIPADU.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if (str_contains($message, 'sop') || str_contains($message, 'syarat')) {
            $item = $contents->get('sop');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : "Informasi SOP belum tersedia di konten SIPADU. Silakan hubungi pengelola auditorium untuk konfirmasi.",
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if (str_contains($message, 'faq') || str_contains($message, 'pertanyaan')) {
            $item = $contents->get('faq');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : 'Konten FAQ belum tersedia di SIPADU.',
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        if (str_contains($message, 'kontak') || str_contains($message, 'hubungi')) {
            $item = $contents->get('contact');
            return response()->json([
                'reply' => $item ? $this->formatSiteContent($item) : 'Informasi kontak belum tersedia di SIPADU.',
                'quick_replies' => $this->defaultQuickReplies(),
            ]);
        }

        // Pertanyaan yang tidak cocok dengan data yang tersedia tidak boleh dijawab dengan daftar acak.
        return response()->json([
            'reply' => 'Maaf, saya belum menemukan informasi yang sesuai dengan pertanyaan tersebut di data SIPADU. Coba tanyakan tentang daftar auditorium, lokasi, kapasitas, fasilitas, alur pengajuan, SOP, FAQ, atau jadwal peminjaman.',
            'quick_replies' => $this->defaultQuickReplies(),
        ]);
    }

    /** Mengubah konten JSON SOP/Alur/FAQ menjadi teks chat yang mudah dibaca. */
    private function formatSiteContent(SiteContent $item): string
    {
        $decoded = json_decode((string) $item->body, true);
        if (!is_array($decoded) || empty($decoded['items']) || !is_array($decoded['items'])) {
            return "**{$item->title}**\n\n" . trim(strip_tags((string) $item->body));
        }

        $lines = ["**{$item->title}**"];
        foreach ($decoded['items'] as $index => $entry) {
            if (isset($entry['question']) || isset($entry['answer'])) {
                $question = trim((string) ($entry['question'] ?? ''));
                $answer = trim((string) ($entry['answer'] ?? ''));
                if ($question !== '') $lines[] = ($index + 1) . ". **{$question}**";
                if ($answer !== '') $lines[] = $answer;
            } else {
                $title = trim((string) ($entry['title'] ?? ''));
                $description = trim((string) ($entry['description'] ?? ''));
                if ($title !== '') $lines[] = ($index + 1) . ". **{$title}**";
                if ($description !== '') $lines[] = $description;
            }
        }

        return implode("\n\n", $lines);
    }

    private function detectLocationFilter(string $message, Collection $auditoriums): ?string
    {
        $knownAreas = ['pondok labu', 'limo', 'depok', 'jakarta selatan', 'cinere'];

        foreach ($auditoriums as $aud) {
            $loc = strtolower((string) $aud->location);
            if ($loc !== '' && preg_match('/(?:kampus|-|–)\s*([a-z0-9\s]+)$/i', $loc, $m)) {
                $area = trim(strtolower($m[1]));
                if ($area !== '' && !in_array($area, $knownAreas, true)) {
                    $knownAreas[] = $area;
                }
            }
        }

        usort($knownAreas, fn($a, $b) => strlen($b) <=> strlen($a));

        foreach ($knownAreas as $area) {
            if (str_contains($message, $area)) {
                return $area;
            }
        }

        return null;
    }

    private function findAuditoriumByKeyword(string $message, Collection $auditoriums): ?Auditorium
    {
        $stopWords = ['auditorium', 'gedung', 'gd', 'dr', 'prof', 'ruang', 'dan', 'di', 'yang'];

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
            $tokens = array_filter(explode(' ', $cleanName), fn($w) => strlen($w) >= 4 && !in_array($w, $stopWords, true));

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
